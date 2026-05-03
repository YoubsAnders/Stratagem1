#!/usr/bin/env python3
"""
Unified Crawler API
Provides endpoints for both crawl job management and crawler statistics
Combines functionality from crawl_api.py and crawler_stats.py
"""

import json
import os
import sys
import logging
import hashlib
import hmac
import uuid
import threading
import time
import asyncio
import re
from typing import Dict, Any, Optional, List
from datetime import datetime, timedelta
from flask import Flask, jsonify, request, g, Response, stream_template
from functools import wraps
from dataclasses import dataclass, asdict
from enum import Enum

# Add project root to path
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

try:
    from production_main import ProductionNewsCrawler
    from core.models import Keyword, Competitor
    from integrations.crawler_integration_service import CrawlerIntegrationService
    from core.crawler_selector import DynamicCrawlerSelector
    from integrations.laravel_client import LaravelAPIClient
    from core.config import LaravelAPIConfig
    from integrations.stats_sender import initialize_stats_sender, start_stats_sender, stop_stats_sender
except ImportError as e:
    print(f"Warning: Could not import crawler modules: {e}")
    ProductionNewsCrawler = None
    CrawlerIntegrationService = None
    DynamicCrawlerSelector = None
    LaravelAPIClient = None
    LaravelAPIConfig = None
    initialize_stats_sender = None
    start_stats_sender = None
    stop_stats_sender = None

# Setup logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

app = Flask(__name__)

# Global instances
crawler: Optional[ProductionNewsCrawler] = None
selector: Optional[DynamicCrawlerSelector] = None
laravel_client: Optional[LaravelAPIClient] = None
active_integration_services: Dict[str, CrawlerIntegrationService] = {}
active_jobs: Dict[str, Dict[str, Any]] = {}
job_lock = threading.Lock()

# File paths
rss_stats_file = 'data/rss_performance.json'

# Job retention settings
JOB_RETENTION_HOURS = 125  # Keep completed jobs for 125 hours

# Authentication configuration
from dotenv import load_dotenv
load_dotenv()
API_KEY = os.getenv('CRAWLER_API_KEY', 'your-secret-api-key-change-this')
API_SECRET = os.getenv('CRAWLER_API_SECRET', 'your-secret-api-secret-change-this')

class JobStatus(Enum):
    PENDING = "pending"
    RUNNING = "running"
    COMPLETED = "completed"
    FAILED = "failed"
    CANCELLED = "cancelled"

@dataclass
class CrawlJob:
    job_id: str
    status: JobStatus
    created_at: datetime
    started_at: Optional[datetime] = None
    completed_at: Optional[datetime] = None
    keywords: List[Dict[str, Any]] = None
    competitors: List[Dict[str, Any]] = None
    progress: Dict[str, Any] = None
    results: Dict[str, Any] = None
    error_message: Optional[str] = None
    
    def __post_init__(self):
        if self.keywords is None:
            self.keywords = []
        if self.competitors is None:
            self.competitors = []
        if self.progress is None:
            self.progress = {
                'stage': 'initializing',
                'keywords_processed': 0,
                'competitors_processed': 0,
                'articles_found': 0,
                'urls_crawled': 0,
                'results_saved': 0,
                'current_keyword': None,
                'current_competitor': None
            }
        if self.results is None:
            self.results = {
                'total_articles_found': 0,
                'total_results_saved': 0,
                'processing_time_seconds': 0,
                'success_rate': 0.0
            }

def cleanup_old_jobs():
    """Remove jobs older than retention period"""
    try:
        from datetime import datetime, timedelta
        cutoff_time = datetime.now() - timedelta(hours=JOB_RETENTION_HOURS)
        
        with job_lock:
            jobs_to_remove = []
            for job_id, job_data in active_jobs.items():
                # Only remove completed/failed/cancelled jobs that are old
                if job_data.get('status') in ['completed', 'failed', 'cancelled']:
                    completed_at = job_data.get('completed_at')
                    if completed_at:
                        try:
                            job_completion_time = datetime.fromisoformat(completed_at.replace('Z', '+00:00'))
                            if job_completion_time < cutoff_time:
                                jobs_to_remove.append(job_id)
                        except (ValueError, TypeError):
                            # If we can't parse the date, keep the job
                            continue
            
            for job_id in jobs_to_remove:
                active_jobs.pop(job_id, None)
                logger.info(f"🗑️ Cleaned up old job: {job_id}")
                
    except Exception as e:
        logger.error(f"Error during job cleanup: {e}")

def init_crawler(config_path: str = "config.yaml"):
    """Initialize the crawler"""
    global crawler, laravel_client
    if ProductionNewsCrawler:
        try:
            crawler = ProductionNewsCrawler(config_path)
            logger.info("🎯 Crawler initialized for API")
        except Exception as e:
            logger.error(f"Failed to initialize crawler: {e}")
            crawler = None
    else:
        logger.warning("⚠️ ProductionNewsCrawler not available - running in limited mode")
    
    # Initialize Laravel API client for persistent job storage
    if LaravelAPIClient and LaravelAPIConfig:
        try:
            # Load config from YAML file
            import yaml
            with open(config_path, 'r') as f:
                config_data = yaml.safe_load(f)
            
            laravel_config = LaravelAPIConfig(
                base_url=config_data.get('laravel_api', {}).get('base_url', 'http://localhost:8000'),
                bearer_token=config_data.get('laravel_api', {}).get('bearer_token', 'your-secret-api-key-change-this'),
                timeout=config_data.get('laravel_api', {}).get('timeout', 30),
                max_retries=config_data.get('laravel_api', {}).get('max_retries', 3),
                retry_delay=config_data.get('laravel_api', {}).get('retry_delay', 1)
            )
            
            laravel_client = LaravelAPIClient(laravel_config)
            logger.info("✅ LaravelAPIClient initialized for persistent job storage")
        except Exception as e:
            logger.error(f"Failed to initialize Laravel client: {e}")
            laravel_client = None

def get_laravel_client_sync():
    """Get Laravel client for synchronous use"""
    if not laravel_client:
        return None
    return laravel_client

async def get_laravel_client():
    """Get properly initialized Laravel client with session"""
    if not laravel_client:
        return None
    
    # Create a new client instance for this request
    config = laravel_client.config
    client = LaravelAPIClient(config)
    await client.__aenter__()
    return client

def run_async_safely(coro):
    """Safely run async code from synchronous context"""
    try:
        # Try to get the current event loop
        loop = asyncio.get_event_loop()
        if loop.is_running():
            # If there's already a running loop, we need to use a different approach
            import concurrent.futures
            with concurrent.futures.ThreadPoolExecutor() as executor:
                future = executor.submit(asyncio.run, coro)
                return future.result()
        else:
            # No running loop, we can use asyncio.run
            return asyncio.run(coro)
    except RuntimeError:
        # No event loop exists, create a new one
        return asyncio.run(coro)

def init_selector(config: Dict[str, Any] = None):
    """Initialize the dynamic selector"""
    global selector
    if DynamicCrawlerSelector:
        if config is None:
            config = {
                'min_samples_for_decision': 5,
                'confidence_threshold': 0.7,
                'adaptation_rate': 0.1,
                'performance_window_hours': 24,
                'data_file': 'data/crawler_performance.json'
            }
        selector = DynamicCrawlerSelector(config)
        logger.info("🎯 Dynamic selector initialized for API")
    else:
        logger.warning("⚠️ DynamicCrawlerSelector not available - running in limited mode")

def require_auth(f):
    """Authentication decorator"""
    @wraps(f)
    def decorated_function(*args, **kwargs):
        # Check for API key in headers
        api_key = request.headers.get('X-API-Key')
        if not api_key:
            return jsonify({'error': 'API key required'}), 401
        
        # Check for signature in headers (optional for simple key-based auth)
        signature = request.headers.get('X-API-Signature')
        timestamp = request.headers.get('X-API-Timestamp')
        
        if signature and timestamp:
            # Verify signature
            expected_signature = hmac.new(
                API_SECRET.encode(),
                f"{api_key}{timestamp}".encode(),
                hashlib.sha256
            ).hexdigest()
            
            if not hmac.compare_digest(signature, expected_signature):
                return jsonify({'error': 'Invalid signature'}), 401
            
            # Check timestamp (prevent replay attacks)
            try:
                request_time = datetime.fromisoformat(timestamp)
                if datetime.now() - request_time > timedelta(minutes=5):
                    return jsonify({'error': 'Request expired'}), 401
            except ValueError:
                return jsonify({'error': 'Invalid timestamp'}), 401
        else:
            # Simple key-based authentication
            if api_key != API_KEY:
                return jsonify({'error': 'Invalid API key'}), 401
        
        g.authenticated = True
        return f(*args, **kwargs)
    return decorated_function

def update_job_progress(job_id: str, **updates):
    """Update job progress in persistent storage or in-memory fallback"""
    # Try Laravel API client first
    if laravel_client:
        try:
            async def update_progress():
                client = await get_laravel_client()
                if client:
                    try:
                        # Get current job data to calculate progress
                        job_data = await client.get_crawler_job(job_id)
                        if job_data:
                            # Update progress
                            if 'progress' in updates:
                                progress = job_data.get('progress', {})
                                progress.update(updates['progress'])
                                
                                # Calculate percentage
                                total_items = len(job_data.get('keywords', [])) + len(job_data.get('competitors', []))
                                processed_items = (progress.get('keywords_processed', 0) + 
                                                 progress.get('competitors_processed', 0))
                                
                                if total_items > 0:
                                    progress['percentage'] = round((processed_items / total_items) * 100)
                                else:
                                    progress['percentage'] = 0
                                
                                updates['progress'] = progress
                            
                            # Update in Laravel
                            progress_data = updates.get('progress', {})
                            if not progress_data:
                                progress_data = {'percentage': 0}
                            
                            logger.info(f"📊 Updating job {job_id} progress: {progress_data}")
                            success = await client.update_crawler_job_progress(job_id, progress_data)
                            return success
                        return False
                    finally:
                        await client.__aexit__(None, None, None)
                return False
            
            success = run_async_safely(update_progress())
            
            if success:
                return
        except Exception as e:
            logger.error(f"Error updating job progress in Laravel: {e}")
    
    # Fallback to in-memory storage
    with job_lock:
        if job_id in active_jobs:
            job_data = active_jobs[job_id]
            if 'progress' in updates:
                job_data['progress'].update(updates['progress'])
            else:
                job_data.update(updates)
            
            # Calculate and update progress percentage
            if 'progress' in job_data:
                total_items = len(job_data.get('keywords', [])) + len(job_data.get('competitors', []))
                processed_items = (job_data['progress'].get('keywords_processed', 0) + 
                                 job_data['progress'].get('competitors_processed', 0))
                
                if total_items > 0:
                    job_data['progress']['percentage'] = round((processed_items / total_items) * 100)
                else:
                    job_data['progress']['percentage'] = 0
            
            active_jobs[job_id] = job_data

def get_job_status(job_id: str) -> Optional[Dict[str, Any]]:
    """Get job status from persistent storage or in-memory fallback"""
    # Try Laravel API client first
    if laravel_client:
        try:
            async def get_job():
                client = await get_laravel_client()
                if client:
                    try:
                        job_data = await client.get_crawler_job(job_id)
                        return job_data
                    finally:
                        await client.__aexit__(None, None, None)
                return None
            
            job_data = run_async_safely(get_job())
            
            if job_data:
                return job_data
        except Exception as e:
            logger.error(f"Error getting job from Laravel: {e}")
    
    # Fallback to in-memory storage
    with job_lock:
        return active_jobs.get(job_id)

def create_crawl_job(keywords: List[Dict[str, Any]], competitors: List[Dict[str, Any]], job_id: str = None) -> str:
    """Create a new crawl job"""
    if not job_id:
        job_id = str(uuid.uuid4())
    
    # Use Laravel API client for persistent storage if available
    if laravel_client:
        try:
            async def create_job():
                client = await get_laravel_client()
                if client:
                    try:
                        success = await client.create_crawler_job(job_id, keywords, competitors)
                        return success
                    finally:
                        await client.__aexit__(None, None, None)
                return False
            
            success = run_async_safely(create_job())
            
            if success:
                logger.info(f"📋 Created persistent crawl job {job_id} with {len(keywords)} keywords and {len(competitors)} competitors")
                return job_id
            else:
                logger.error(f"Failed to create persistent job {job_id}")
                return None
        except Exception as e:
            logger.error(f"Error creating persistent job: {e}")
            # Fall back to in-memory storage
            pass
    
    # Fallback to in-memory storage
    job = CrawlJob(
        job_id=job_id,
        status=JobStatus.PENDING,
        created_at=datetime.now(),
        keywords=keywords,
        competitors=competitors
    )
    
    with job_lock:
        active_jobs[job_id] = asdict(job)
    
    logger.info(f"📋 Created in-memory crawl job {job_id} with {len(keywords)} keywords and {len(competitors)} competitors")
    return job_id

async def run_crawl_job(job_id: str):
    """Run a crawl job asynchronously"""
    job_data = get_job_status(job_id)
    if not job_data:
        logger.error(f"Job {job_id} not found")
        return
    
    try:
        # Update status to running
        update_job_progress(job_id, status=JobStatus.RUNNING.value, started_at=datetime.now().isoformat())
        
        # Mark as started in persistent storage
        if laravel_client:
            try:
                async def mark_started():
                    client = await get_laravel_client()
                    if client:
                        try:
                            success = await client.mark_crawler_job_as_started(job_id)
                            return success
                        finally:
                            await client.__aexit__(None, None, None)
                    return False
                
                run_async_safely(mark_started())
            except Exception as e:
                logger.error(f"Error marking job as started in Laravel: {e}")
        
        if CrawlerIntegrationService is None:
            raise Exception("Crawler integration service not available")
        
        # Get keywords and competitors data
        keywords_data = job_data.get('keywords', [])
        competitors_data = job_data.get('competitors', [])
        
        logger.info(f"🚀 Starting crawl job {job_id} with {len(keywords_data)} keywords and {len(competitors_data)} competitors")
        
        # Create crawler integration service
        integration_service = CrawlerIntegrationService(job_id, update_job_progress)
        
        # Store integration service for potential cancellation
        with job_lock:
            active_integration_services[job_id] = integration_service
        
        # Run the actual crawler
        results = await integration_service.run_crawl(keywords_data, competitors_data)
        
        # Remove integration service after completion
        with job_lock:
            active_integration_services.pop(job_id, None)
        
        # Update final results
        update_job_progress(job_id, 
            status=JobStatus.COMPLETED.value,
            completed_at=datetime.now().isoformat(),
            results=results
        )
        
        # Mark as completed in persistent storage
        if laravel_client:
            try:
                async def mark_completed():
                    client = await get_laravel_client()
                    if client:
                        try:
                            success = await client.mark_crawler_job_as_completed(job_id)
                            return success
                        finally:
                            await client.__aexit__(None, None, None)
                    return False
                
                run_async_safely(mark_completed())
            except Exception as e:
                logger.error(f"Error marking job as completed in Laravel: {e}")
        
        logger.info(f"✅ Completed crawl job {job_id}")
        
    except Exception as e:
        logger.error(f"❌ Crawl job {job_id} failed: {e}")
        update_job_progress(job_id,
            status=JobStatus.FAILED.value,
            completed_at=datetime.now().isoformat(),
            error_message=str(e)
        )
        
        # Mark as failed in persistent storage
        if laravel_client:
            try:
                async def mark_failed():
                    client = await get_laravel_client()
                    if client:
                        try:
                            success = await client.mark_crawler_job_as_failed(job_id, str(e))
                            return success
                        finally:
                            await client.__aexit__(None, None, None)
                    return False
                
                run_async_safely(mark_failed())
            except Exception as e2:
                logger.error(f"Error marking job as failed in Laravel: {e2}")

# =============================================================================
# CRAWL JOB MANAGEMENT ENDPOINTS
# =============================================================================

@app.route('/api/crawl-batch', methods=['POST'])
@require_auth
def start_batch_crawl():
    """Start a batch crawl job"""
    try:
        data = request.get_json()
        if not data:
            return jsonify({'error': 'No data provided'}), 400
        
        # Convert keyword format from API to crawler format
        raw_keywords = data.get('keywords', [])
        keywords = []
        for kw in raw_keywords:
            if 'keyword' in kw:
                # Convert 'keyword' field to 'phrase' field for crawler compatibility
                kw_copy = kw.copy()
                kw_copy['phrase'] = kw_copy.pop('keyword')
                keywords.append(kw_copy)
            else:
                keywords.append(kw)
        
        competitors = data.get('competitors', [])
        job_id = data.get('job_id')  # Get job ID from Laravel
        retry_job_id = data.get('retry_job_id')
        
        # If retrying a job, get the original job data
        if retry_job_id:
            job_data = get_job_status(retry_job_id)
            if not job_data:
                return jsonify({'error': 'Job not found'}), 404
            
            keywords = job_data.get('keywords', [])
            competitors = job_data.get('competitors', [])
        
        if not keywords and not competitors:
            return jsonify({'error': 'At least one keyword or competitor is required'}), 400
        
        # Use provided job_id or create new one if not provided
        if not job_id:
            job_id = create_crawl_job(keywords, competitors)
        else:
            # Create/update job with the provided ID
            create_crawl_job(keywords, competitors, job_id)
            # Update job status to running
            update_job_progress(job_id, status='running', started_at=datetime.now().isoformat())
        
        # Start job in background
        def run_job():
            # Small delay to ensure job is stored before execution
            time.sleep(0.1)
            loop = asyncio.new_event_loop()
            asyncio.set_event_loop(loop)
            loop.run_until_complete(run_crawl_job(job_id))
            loop.close()
        
        thread = threading.Thread(target=run_job)
        thread.daemon = True
        thread.start()
        
        return jsonify({
            'status': 'success',
            'job_id': job_id,
            'message': f'Crawl job started with {len(keywords)} keywords and {len(competitors)} competitors',
            'estimated_time_minutes': (len(keywords) + len(competitors)) * 2
        })
        
    except Exception as e:
        logger.error(f"Error starting batch crawl: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawl-rerun/<job_id>', methods=['POST'])
@require_auth
def rerun_crawl_job(job_id: str):
    """Rerun a failed or stopped crawl job"""
    try:
        # Get the original job data
        job_data = get_job_status(job_id)
        if not job_data:
            return jsonify({'error': 'Job not found'}), 404
        
        # Check if job can be rerun
        if job_data.get('status') not in ['failed', 'stopped', 'completed']:
            return jsonify({'error': 'Job cannot be rerun in current status'}), 400
        
        # Get original parameters
        keywords = job_data.get('keywords', [])
        competitors = job_data.get('competitors', [])
        
        # Reset the existing job instead of creating a new one
        update_job_progress(job_id, 
            status='pending',
            started_at=None,
            completed_at=None,
            error_message=None,
            progress={'percentage': 0, 'keywords_processed': 0, 'competitors_processed': 0}
        )
        
        new_job_id = job_id  # Use the same job ID
        
        # Start job in background
        def run_job():
            # Small delay to ensure job is stored before execution
            time.sleep(0.1)
            loop = asyncio.new_event_loop()
            asyncio.set_event_loop(loop)
            loop.run_until_complete(run_crawl_job(new_job_id))
            loop.close()
        
        thread = threading.Thread(target=run_job)
        thread.daemon = True
        thread.start()
        
        return jsonify({
            'status': 'success',
            'message': 'Job rerun successfully',
            'data': {
                'job_id': job_id,
                'status': 'pending'
            }
        })
        
    except Exception as e:
        logger.error(f"Error rerunning crawl job: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawl-status/<job_id>', methods=['GET'])
@require_auth
def get_crawl_status(job_id: str):
    """Get the status of a crawl job"""
    try:
        job_data = get_job_status(job_id)
        if not job_data:
            return jsonify({'error': 'Job not found'}), 404
        
        return jsonify({
            'status': 'success',
            'job': job_data,
            'timestamp': datetime.now().isoformat()
        })
        
    except Exception as e:
        logger.error(f"Error getting crawl status: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawl-jobs', methods=['GET'])
@require_auth
def list_crawl_jobs():
    """List all crawl jobs"""
    try:
        # Try Laravel API client first
        if laravel_client:
            try:
                async def get_jobs():
                    client = await get_laravel_client()
                    if client:
                        try:
                            jobs = await client.get_crawler_jobs()
                            return jobs
                        finally:
                            await client.__aexit__(None, None, None)
                    return []
                
                jobs = run_async_safely(get_jobs())
                
                # Ensure each job has proper progress structure
                for job in jobs:
                    if 'progress' not in job:
                        job['progress'] = {}
                    
                    # Calculate progress percentage if not set
                    if 'percentage' not in job['progress']:
                        total_items = len(job.get('keywords', [])) + len(job.get('competitors', []))
                        processed_items = (job['progress'].get('keywords_processed', 0) + 
                                         job['progress'].get('competitors_processed', 0))
                        
                        if total_items > 0:
                            job['progress']['percentage'] = round((processed_items / total_items) * 100)
                        else:
                            job['progress']['percentage'] = 0
                
                # Sort by creation time (newest first)
                jobs.sort(key=lambda x: x.get('created_at', ''), reverse=True)
                
                return jsonify({
                    'status': 'success',
                    'jobs': jobs,
                    'total': len(jobs),
                    'timestamp': datetime.now().isoformat()
                })
            except Exception as e:
                logger.error(f"Error getting jobs from Laravel: {e}")
                # Fall back to in-memory storage
        
        # Fallback to in-memory storage
        cleanup_old_jobs()
        
        with job_lock:
            jobs = list(active_jobs.values())
        
        # Ensure each job has proper progress structure
        for job in jobs:
            if 'progress' not in job:
                job['progress'] = {}
            
            # Calculate progress percentage if not set
            if 'percentage' not in job['progress']:
                total_items = len(job.get('keywords', [])) + len(job.get('competitors', []))
                processed_items = (job['progress'].get('keywords_processed', 0) + 
                                 job['progress'].get('competitors_processed', 0))
                
                if total_items > 0:
                    job['progress']['percentage'] = round((processed_items / total_items) * 100)
                else:
                    job['progress']['percentage'] = 0
        
        # Sort by creation time (newest first)
        jobs.sort(key=lambda x: x['created_at'], reverse=True)
        
        return jsonify({
            'status': 'success',
            'jobs': jobs,
            'total': len(jobs),
            'timestamp': datetime.now().isoformat()
        })
        
    except Exception as e:
        logger.error(f"Error listing crawl jobs: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawl-cancel/<job_id>', methods=['POST'])
@require_auth
def cancel_crawl_job(job_id: str):
    """Cancel a crawl job"""
    try:
        job_data = get_job_status(job_id)
        if not job_data:
            return jsonify({'error': 'Job not found'}), 404
        
        if job_data['status'] in ['completed', 'failed', 'cancelled']:
            return jsonify({'error': 'Job cannot be cancelled'}), 400
        
        # Cancel the integration service if it exists
        with job_lock:
            integration_service = active_integration_services.get(job_id)
            if integration_service:
                integration_service.cancel()
                active_integration_services.pop(job_id, None)
        
        update_job_progress(job_id,
            status=JobStatus.CANCELLED.value,
            completed_at=datetime.now().isoformat()
        )
        
        return jsonify({
            'status': 'success',
            'message': 'Job cancelled successfully'
        })
        
    except Exception as e:
        logger.error(f"Error cancelling crawl job: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawl-stop/<job_id>', methods=['POST'])
@require_auth
def stop_crawl_job(job_id: str):
    """Stop a running crawl job"""
    try:
        job_data = get_job_status(job_id)
        if not job_data:
            return jsonify({'error': 'Job not found'}), 404
        
        if job_data['status'] != 'running':
            return jsonify({'error': 'Job is not running'}), 400
        
        # Stop the integration service if it exists
        with job_lock:
            integration_service = active_integration_services.get(job_id)
            if integration_service:
                integration_service.cancel()
                active_integration_services.pop(job_id, None)
        
        # Update job status to stopped
        update_job_progress(job_id,
            status='stopped',
            completed_at=datetime.now().isoformat(),
            error_message='Job stopped by user'
        )
        
        return jsonify({
            'status': 'success',
            'message': 'Job stopped successfully'
        })
        
    except Exception as e:
        logger.error(f"Error stopping crawl job: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawl-stream/<job_id>', methods=['GET'])
@require_auth
def stream_job_updates(job_id: str):
    """Stream job updates via Server-Sent Events"""
    def generate():
        last_update = None
        while True:
            try:
                job_data = get_job_status(job_id)
                if not job_data:
                    yield f"data: {json.dumps({'error': 'Job not found'})}\n\n"
                    break
                
                # Only send updates if something changed
                current_update = json.dumps(job_data)
                if current_update != last_update:
                    yield f"data: {current_update}\n\n"
                    last_update = current_update
                
                # Stop streaming if job is completed, failed, or cancelled
                if job_data['status'] in ['completed', 'failed', 'cancelled']:
                    yield f"data: {json.dumps({'status': 'stream_complete'})}\n\n"
                    break
                
                time.sleep(2)  # Update every 2 seconds
                
            except Exception as e:
                logger.error(f"Error in SSE stream for job {job_id}: {e}")
                yield f"data: {json.dumps({'error': str(e)})}\n\n"
                break
    
    return Response(generate(), mimetype='text/event-stream', headers={
        'Cache-Control': 'no-cache',
        'Connection': 'keep-alive',
        'Access-Control-Allow-Origin': '*',
        'Access-Control-Allow-Headers': 'Cache-Control'
    })

@app.route('/api/crawl-resources', methods=['GET'])
@require_auth
def get_resource_status():
    """Get current resource usage and limits"""
    try:
        import psutil
        
        memory = psutil.virtual_memory()
        cpu_percent = psutil.cpu_percent(interval=1)
        
        with job_lock:
            active_job_count = len(active_jobs)
            active_service_count = len(active_integration_services)
        
        return jsonify({
            'status': 'success',
            'resources': {
                'memory': {
                    'total_mb': memory.total / 1024 / 1024,
                    'used_mb': memory.used / 1024 / 1024,
                    'available_mb': memory.available / 1024 / 1024,
                    'percent': memory.percent
                },
                'cpu': {
                    'percent': cpu_percent
                },
                'jobs': {
                    'active_jobs': active_job_count,
                    'active_services': active_service_count,
                    'max_concurrent': 3  # From ResourceLimits
                }
            },
            'timestamp': datetime.now().isoformat()
        })
        
    except Exception as e:
        logger.error(f"Error getting resource status: {e}")
        return jsonify({'error': str(e)}), 500

# =============================================================================
# STATISTICS AND OVERVIEW ENDPOINTS
# =============================================================================

def get_rss_stats() -> Dict[str, Any]:
    """Get RSS crawler statistics"""
    try:
        if os.path.exists(rss_stats_file):
            with open(rss_stats_file, 'r') as f:
                rss_data = json.load(f)
        else:
            rss_data = {
                'feeds': {},
                'total_items': 0,
                'total_matches': 0,
                'last_update': None,
                'feed_performance': {}
            }
        
        return {
            'status': 'success',
            'data': rss_data,
            'timestamp': datetime.now().isoformat()
        }
    except Exception as e:
        logger.error(f"Error getting RSS stats: {e}")
        return {
            'status': 'error',
            'message': str(e),
            'timestamp': datetime.now().isoformat()
        }

def get_recent_crawls() -> Dict[str, Any]:
    """Get recent crawl activity from logs"""
    try:
        log_file = 'logs/crawler.log'
        recent_activity = []
        
        if os.path.exists(log_file):
            with open(log_file, 'r') as f:
                lines = f.readlines()
                # Get last 100 lines and filter for relevant entries
                for line in lines[-100:]:
                    if any(keyword in line.lower() for keyword in ['crawl', 'rss', 'playwright', 'web', 'error', 'success']):
                        # Parse log entry
                        parts = line.split(' - ', 2)
                        if len(parts) >= 3:
                            timestamp, level, message = parts[0], parts[1], parts[2].strip()
                            recent_activity.append({
                                'timestamp': timestamp,
                                'level': level,
                                'message': message,
                                'type': _classify_log_type(message)
                            })
        
        return {
            'status': 'success',
            'data': recent_activity[-50:],  # Last 50 relevant entries
            'timestamp': datetime.now().isoformat()
        }
    except Exception as e:
        logger.error(f"Error getting recent crawls: {e}")
        return {
            'status': 'error',
            'message': str(e),
            'timestamp': datetime.now().isoformat()
        }

def _classify_log_type(message: str) -> str:
    """Classify log entry type"""
    message_lower = message.lower()
    if 'rss' in message_lower:
        return 'rss'
    elif 'playwright' in message_lower:
        return 'playwright'
    elif 'web' in message_lower and 'crawl' in message_lower:
        return 'web'
    elif 'error' in message_lower or 'failed' in message_lower:
        return 'error'
    elif 'success' in message_lower or 'completed' in message_lower:
        return 'success'
    else:
        return 'info'

def get_detailed_statistics() -> Dict[str, Any]:
    """Get detailed statistics from production crawler logs"""
    try:
        # Look for the most recent crawler log file
        log_dir = 'logs'
        if not os.path.exists(log_dir):
            return {
                'status': 'error',
                'message': 'Logs directory not found',
                'timestamp': datetime.now().isoformat()
            }
        
        # Find the most recent log file
        log_files = [f for f in os.listdir(log_dir) if f.startswith('crawler_') and f.endswith('.log')]
        if not log_files:
            return {
                'status': 'error',
                'message': 'No crawler log files found',
                'timestamp': datetime.now().isoformat()
            }
        
        # Get the most recent log file
        latest_log = max(log_files, key=lambda f: os.path.getctime(os.path.join(log_dir, f)))
        log_path = os.path.join(log_dir, latest_log)
        
        # Parse the log file for statistics
        stats = parse_crawler_log_for_statistics(log_path)
        
        return {
            'status': 'success',
            'data': stats,
            'timestamp': datetime.now().isoformat(),
            'log_file': latest_log
        }
    except Exception as e:
        logger.error(f"Error getting detailed statistics: {e}")
        return {
            'status': 'error',
            'message': str(e),
            'timestamp': datetime.now().isoformat()
        }

def parse_crawler_log_for_statistics(log_path: str) -> Dict[str, Any]:
    """Parse crawler log file to extract detailed statistics"""
    stats = {
        'basic_stats': {
            'keywords_processed': 0,
            'competitors_processed': 0,
            'articles_found': 0,
            'urls_crawled': 0,
            'results_saved': 0,
            'api_errors': 0,
            'success_rate': 0
        },
        'filtering_stats': {
            'rss_freshness_filtered': 0,
            'duplicate_filtered': 0,
            'quality_filtered': 0,
            'content_analyzer_filtered': 0,
            'sentiment_filtered': 0,
            'geographic_filtered': 0,
            'other_filtered': 0,
            'total_filtered': 0
        },
        'processing_stats': {
            'rss_entries_processed': 0,
            'crawl_attempts': 0,
            'crawl_successes': 0,
            'crawl_failures': 0,
            'crawl_success_rate': 0
        },
        'rss_stats': {
            'rss_entries_processed': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0
        }
    }
    
    try:
        with open(log_path, 'r') as f:
            lines = f.readlines()
            
        # Parse the last occurrence of statistics (most recent run)
        for i, line in enumerate(lines):
            if 'Production Crawler Statistics:' in line:
                # Parse basic stats
                for j in range(i+1, min(i+20, len(lines))):
                    stat_line = lines[j].strip()
                    if 'Keywords processed:' in stat_line:
                        stats['basic_stats']['keywords_processed'] = extract_number(stat_line)
                    elif 'Competitors processed:' in stat_line:
                        stats['basic_stats']['competitors_processed'] = extract_number(stat_line)
                    elif 'Articles found:' in stat_line:
                        stats['basic_stats']['articles_found'] = extract_number(stat_line)
                    elif 'URLs crawled:' in stat_line:
                        stats['basic_stats']['urls_crawled'] = extract_number(stat_line)
                    elif 'Results saved:' in stat_line:
                        stats['basic_stats']['results_saved'] = extract_number(stat_line)
                    elif 'API errors:' in stat_line:
                        stats['basic_stats']['api_errors'] = extract_number(stat_line)
                    elif 'Success rate:' in stat_line:
                        stats['basic_stats']['success_rate'] = extract_percentage(stat_line)
                    elif 'Detailed Filtering Statistics:' in stat_line:
                        # Parse filtering stats
                        for k in range(j+1, min(j+20, len(lines))):
                            filter_line = lines[k].strip()
                            if 'RSS entries processed:' in filter_line:
                                stats['processing_stats']['rss_entries_processed'] = extract_number(filter_line)
                            elif 'RSS freshness filtered:' in filter_line:
                                stats['filtering_stats']['rss_freshness_filtered'] = extract_number(filter_line)
                            elif 'Duplicate filtered:' in filter_line:
                                stats['filtering_stats']['duplicate_filtered'] = extract_number(filter_line)
                            elif 'Quality filtered:' in filter_line:
                                stats['filtering_stats']['quality_filtered'] = extract_number(filter_line)
                            elif 'Content analyzer filtered:' in filter_line:
                                stats['filtering_stats']['content_analyzer_filtered'] = extract_number(filter_line)
                            elif 'Sentiment filtered:' in filter_line:
                                stats['filtering_stats']['sentiment_filtered'] = extract_number(filter_line)
                            elif 'Geographic filtered:' in filter_line:
                                stats['filtering_stats']['geographic_filtered'] = extract_number(filter_line)
                            elif 'Other filtered:' in filter_line:
                                stats['filtering_stats']['other_filtered'] = extract_number(filter_line)
                            elif 'Processing Statistics:' in filter_line:
                                # Parse processing stats
                                for l in range(k+1, min(k+20, len(lines))):
                                    proc_line = lines[l].strip()
                                    if 'Crawl attempts:' in proc_line:
                                        stats['processing_stats']['crawl_attempts'] = extract_number(proc_line)
                                    elif 'Crawl successes:' in proc_line:
                                        stats['processing_stats']['crawl_successes'] = extract_number(proc_line)
                                    elif 'Crawl failures:' in proc_line:
                                        stats['processing_stats']['crawl_failures'] = extract_number(proc_line)
                                    elif 'Crawl success rate:' in proc_line:
                                        stats['processing_stats']['crawl_success_rate'] = extract_percentage(proc_line)
                                    elif not proc_line.startswith('   '):
                                        break
                                break
                            elif not filter_line.startswith('   '):
                                break
                        break
                    elif not stat_line.startswith('   '):
                        break
            
            # Parse RSS statistics
            elif 'RSS Statistics:' in line:
                parts = line.split('RSS Statistics:')[1].strip()
                # Parse the statistics string
                for part in parts.split(','):
                    part = part.strip()
                    if 'processed' in part:
                        stats['rss_stats']['rss_entries_processed'] = extract_number(part)
                    elif 'freshness filtered' in part:
                        stats['rss_stats']['freshness_filtered'] = extract_number(part)
                    elif 'relevance filtered' in part:
                        stats['rss_stats']['relevance_filtered'] = extract_number(part)
                    elif 'duplicate filtered' in part:
                        stats['rss_stats']['duplicate_filtered'] = extract_number(part)
                    elif 'URL resolution failed' in part:
                        stats['rss_stats']['url_resolution_failed'] = extract_number(part)
                    elif 'successful' in part:
                        stats['rss_stats']['successful_entries'] = extract_number(part)
        
        # Calculate totals
        stats['filtering_stats']['total_filtered'] = sum([
            stats['filtering_stats']['rss_freshness_filtered'],
            stats['filtering_stats']['duplicate_filtered'],
            stats['filtering_stats']['quality_filtered'],
            stats['filtering_stats']['content_analyzer_filtered'],
            stats['filtering_stats']['sentiment_filtered'],
            stats['filtering_stats']['geographic_filtered'],
            stats['filtering_stats']['other_filtered']
        ])
        
        return stats
        
    except Exception as e:
        logger.error(f"Error parsing log file {log_path}: {e}")
        return stats

def extract_number(text: str) -> int:
    """Extract number from text"""
    match = re.search(r'(\d+)', text)
    return int(match.group(1)) if match else 0

def extract_percentage(text: str) -> float:
    """Extract percentage from text"""
    match = re.search(r'(\d+\.?\d*)%', text)
    return float(match.group(1)) if match else 0.0

# Statistics endpoints
@app.route('/api/crawler-stats', methods=['GET'])
@require_auth
def get_crawler_stats():
    """Get overall crawler statistics"""
    if not selector:
        return jsonify({'error': 'Selector not initialized'}), 500
    
    try:
        stats = selector.get_domain_stats()
        return jsonify({
            'status': 'success',
            'data': stats,
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error getting crawler stats: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawler-stats/domain/<domain>', methods=['GET'])
@require_auth
def get_domain_stats(domain: str):
    """Get statistics for a specific domain"""
    if not selector:
        return jsonify({'error': 'Selector not initialized'}), 500
    
    try:
        stats = selector.get_domain_stats(domain)
        return jsonify({
            'status': 'success',
            'data': stats,
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error getting domain stats for {domain}: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawler-stats/recommendations', methods=['GET'])
@require_auth
def get_recommendations():
    """Get optimization recommendations"""
    if not selector:
        return jsonify({'error': 'Selector not initialized'}), 500
    
    try:
        domain = request.args.get('domain')
        recommendations = selector.get_recommendations(domain)
        return jsonify({
            'status': 'success',
            'data': recommendations,
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error getting recommendations: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawler-stats/reset', methods=['POST'])
@require_auth
def reset_stats():
    """Reset performance data"""
    if not selector:
        return jsonify({'error': 'Selector not initialized'}), 500
    
    try:
        data = request.get_json() or {}
        domain = data.get('domain')
        
        selector.reset_domain_data(domain)
        
        message = f"Reset data for domain: {domain}" if domain else "Reset all performance data"
        
        return jsonify({
            'status': 'success',
            'message': message,
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error resetting stats: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawler-stats/select', methods=['POST'])
@require_auth
def test_crawler_selection():
    """Test crawler selection for a domain"""
    if not selector:
        return jsonify({'error': 'Selector not initialized'}), 500
    
    try:
        data = request.get_json()
        if not data or 'domain' not in data:
            return jsonify({'error': 'Domain is required'}), 400
        
        domain = data['domain']
        url = data.get('url', f'https://{domain}')
        context = data.get('context', {})
        
        crawler_choice, confidence = selector.select_crawler(domain, url, context)
        
        return jsonify({
            'status': 'success',
            'data': {
                'domain': domain,
                'selected_crawler': crawler_choice,
                'confidence': confidence,
                'url': url,
                'context': context
            },
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error testing crawler selection: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/crawler-stats/top-domains', methods=['GET'])
@require_auth
def get_top_domains():
    """Get top performing domains"""
    if not selector:
        return jsonify({'error': 'Selector not initialized'}), 500
    
    try:
        limit = int(request.args.get('limit', 10))
        stats = selector.get_domain_stats()
        top_domains = stats.get('top_performing_domains', [])[:limit]
        
        return jsonify({
            'status': 'success',
            'data': {
                'top_domains': top_domains,
                'limit': limit
            },
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error getting top domains: {e}")
        return jsonify({'error': str(e)}), 500

# RSS Crawler Endpoints
@app.route('/api/rss-stats', methods=['GET'])
@require_auth
def get_rss_stats_endpoint():
    """Get RSS crawler statistics"""
    return jsonify(get_rss_stats())

@app.route('/api/rss-stats/feeds', methods=['GET'])
@require_auth
def get_rss_feeds():
    """Get RSS feed performance data"""
    try:
        rss_data = get_rss_stats()
        if rss_data['status'] == 'success':
            feeds = rss_data['data'].get('feeds', {})
            return jsonify({
                'status': 'success',
                'data': {
                    'feeds': feeds,
                    'total_feeds': len(feeds),
                    'active_feeds': len([f for f in feeds.values() if f.get('status') == 'active'])
                },
                'timestamp': datetime.now().isoformat()
            })
        else:
            return jsonify(rss_data), 500
    except Exception as e:
        logger.error(f"Error getting RSS feeds: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/rss-stats/feed/<feed_url>', methods=['GET'])
@require_auth
def get_rss_feed_stats(feed_url: str):
    """Get statistics for a specific RSS feed"""
    try:
        rss_data = get_rss_stats()
        if rss_data['status'] == 'success':
            feeds = rss_data['data'].get('feeds', {})
            feed_data = feeds.get(feed_url)
            
            if feed_data:
                return jsonify({
                    'status': 'success',
                    'data': feed_data,
                    'timestamp': datetime.now().isoformat()
                })
            else:
                return jsonify({
                    'status': 'not_found',
                    'message': f'No data found for feed: {feed_url}'
                }), 404
        else:
            return jsonify(rss_data), 500
    except Exception as e:
        logger.error(f"Error getting RSS feed stats for {feed_url}: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/recent-crawls', methods=['GET'])
@require_auth
def get_recent_crawls_endpoint():
    """Get recent crawl activity"""
    return jsonify(get_recent_crawls())

@app.route('/api/overview', methods=['GET'])
@require_auth
def get_overview():
    """Get comprehensive overview of all crawler data"""
    try:
        # Get all data
        crawler_stats = selector.get_domain_stats() if selector else {}
        rss_stats = get_rss_stats()
        recent_crawls = get_recent_crawls()
        detailed_stats = get_detailed_statistics()
        
        # Calculate summary metrics
        total_crawls = crawler_stats.get('global_stats', {}).get('total_crawls', 0)
        rss_total_items = rss_stats['data'].get('total_items', 0) if rss_stats['status'] == 'success' else 0
        rss_total_matches = rss_stats['data'].get('total_matches', 0) if rss_stats['status'] == 'success' else 0
        
        return jsonify({
            'status': 'success',
            'data': {
                'summary': {
                    'total_web_crawls': total_crawls,
                    'total_rss_items': rss_total_items,
                    'total_rss_matches': rss_total_matches,
                    'rss_match_rate': (rss_total_matches / rss_total_items * 100) if rss_total_items > 0 else 0
                },
                'crawler_stats': crawler_stats,
                'rss_stats': rss_stats['data'] if rss_stats['status'] == 'success' else {},
                'recent_activity': recent_crawls['data'] if recent_crawls['status'] == 'success' else [],
                'detailed_statistics': detailed_stats['data'] if detailed_stats['status'] == 'success' else {}
            },
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        logger.error(f"Error getting overview: {e}")
        return jsonify({'error': str(e)}), 500

@app.route('/api/detailed-statistics', methods=['GET'])
@require_auth
def get_detailed_statistics_endpoint():
    """Get detailed crawler statistics with filtering breakdown"""
    return jsonify(get_detailed_statistics())

# =============================================================================
# HEALTH CHECK ENDPOINTS
# =============================================================================

@app.route('/api/health', methods=['GET'])
def health_check():
    """Health check endpoint (no auth required)"""
    # Get active jobs count from Laravel if available
    active_jobs_count = 0
    if laravel_client:
        try:
            async def get_running_jobs():
                client = await get_laravel_client()
                if client:
                    try:
                        jobs = await client.get_crawler_jobs({'status': 'running'})
                        return jobs
                    finally:
                        await client.__aexit__(None, None, None)
                return []
            
            jobs = run_async_safely(get_running_jobs())
            active_jobs_count = len(jobs)
        except Exception as e:
            logger.error(f"Error getting active jobs count: {e}")
    
    return jsonify({
        'status': 'healthy',
        'crawler_initialized': crawler is not None,
        'selector_initialized': selector is not None,
        'active_jobs': active_jobs_count,
        'timestamp': datetime.now().isoformat()
    })

@app.route('/api/crawl-health', methods=['GET'])
def crawl_health_check():
    """Crawl-specific health check endpoint (no auth required)"""
    # Get active jobs count from Laravel if available
    active_jobs_count = 0
    if laravel_client:
        try:
            async def get_running_jobs():
                client = await get_laravel_client()
                if client:
                    try:
                        jobs = await client.get_crawler_jobs({'status': 'running'})
                        return jobs
                    finally:
                        await client.__aexit__(None, None, None)
                return []
            
            jobs = run_async_safely(get_running_jobs())
            active_jobs_count = len(jobs)
        except Exception as e:
            logger.error(f"Error getting active jobs count: {e}")
    
    return jsonify({
        'status': 'healthy',
        'crawler_initialized': crawler is not None,
        'active_jobs': active_jobs_count,
        'timestamp': datetime.now().isoformat()
    })

if __name__ == '__main__':
    # Initialize both crawler and selector
    init_crawler()
    init_selector()
    
    # Initialize stats sender if available
    stats_sender = None
    if initialize_stats_sender and LaravelAPIConfig:
        try:
            # Load config for stats sender
            from core.config import Config
            config = Config.from_yaml('config.yaml')
            api_key = getattr(config.laravel_api, 'api_key', 'default-api-key')
            stats_sender = initialize_stats_sender(config.laravel_api, api_key)
            logger.info("📊 Stats sender initialized")
        except Exception as e:
            logger.warning(f"Failed to initialize stats sender: {e}")
    
    logger.info("🚀 Starting Unified Crawler API on http://localhost:5002")
    logger.info("📊 Available endpoints:")
    logger.info("   - /api/crawl-* (job management)")
    logger.info("   - /api/crawler-stats/* (statistics)")
    logger.info("   - /api/rss-stats/* (RSS data)")
    logger.info("   - /api/overview (comprehensive overview)")
    logger.info("   - /api/health (health check)")
    
    # Start stats sender if available
    if stats_sender and start_stats_sender:
        try:
            asyncio.create_task(start_stats_sender())
            logger.info("📊 Stats sender started")
        except Exception as e:
            logger.warning(f"Failed to start stats sender: {e}")
    
    app.run(host='0.0.0.0', port=5002, debug=True)
