#!/usr/bin/env python3
"""
Crawler Integration Service
Provides real-time progress tracking and resource management for crawl jobs
"""

import asyncio
import logging
import time
import psutil
import threading
from typing import List, Dict, Any, Optional, Callable
from datetime import datetime
from dataclasses import dataclass
from enum import Enum

from core.models import Keyword, Competitor
from production_main import ProductionNewsCrawler
from integrations.crawler_stats_integration import CrawlerExecutionTracker, track_crawl_start, track_crawl_update, track_crawl_complete

logger = logging.getLogger(__name__)

class JobStatus(Enum):
    PENDING = "pending"
    RUNNING = "running"
    COMPLETED = "completed"
    FAILED = "failed"
    CANCELLED = "cancelled"

@dataclass
class ResourceLimits:
    max_memory_mb: int = 8192  # 8GB memory limit (more reasonable)
    max_cpu_percent: float = 85.0  # 85% CPU limit
    max_concurrent_jobs: int = 1  # Max 1 concurrent crawl job (very conservative for stability)
    max_retries: int = 2  # Max 2 retries per keyword/competitor
    retry_delay_seconds: int = 5  # 5 second delay between retries

@dataclass
class JobProgress:
    job_id: str
    status: JobStatus
    total_keywords: int
    total_competitors: int
    keywords_processed: int
    competitors_processed: int
    keywords_failed: int
    competitors_failed: int
    articles_found: int
    results_saved: int
    current_keyword: Optional[str] = None
    current_competitor: Optional[str] = None
    current_stage: str = "initializing"
    error_message: Optional[str] = None
    created_at: datetime = None
    started_at: Optional[datetime] = None
    completed_at: Optional[datetime] = None

class ResourceManager:
    """Manages system resources and job concurrency"""
    
    def __init__(self, limits: ResourceLimits):
        self.limits = limits
        self.active_jobs: Dict[str, JobProgress] = {}
        self._lock = threading.Lock()
    
    def can_start_job(self) -> bool:
        """Check if we can start a new job based on resource limits"""
        with self._lock:
            # Check concurrent job limit
            if len(self.active_jobs) >= self.limits.max_concurrent_jobs:
                return False
            
            # Check system resources
            memory_percent = psutil.virtual_memory().percent
            cpu_percent = psutil.cpu_percent(interval=1)
            
            # Use percentage-based limits instead of absolute memory limits
            if memory_percent > 85.0:  # 85% memory usage limit
                logger.warning(f"Memory usage too high: {memory_percent:.1f}%")
                return False
            
            if cpu_percent > 90.0:  # 90% CPU usage limit
                logger.warning(f"CPU usage too high: {cpu_percent:.1f}%")
                return False
            
            return True
    
    def register_job(self, job_id: str, progress: JobProgress):
        """Register a new job"""
        with self._lock:
            self.active_jobs[job_id] = progress
    
    def unregister_job(self, job_id: str):
        """Unregister a completed job"""
        with self._lock:
            self.active_jobs.pop(job_id, None)
    
    def get_resource_status(self) -> Dict[str, Any]:
        """Get current resource usage"""
        memory = psutil.virtual_memory()
        cpu_percent = psutil.cpu_percent(interval=1)
        
        return {
            'memory_percent': memory.percent,
            'memory_used_mb': memory.used / 1024 / 1024,
            'memory_available_mb': memory.available / 1024 / 1024,
            'cpu_percent': cpu_percent,
            'active_jobs': len(self.active_jobs),
            'max_concurrent_jobs': self.limits.max_concurrent_jobs
        }

class CrawlerIntegrationService:
    """Service for integrating crawler with real-time progress tracking"""
    
    def __init__(self, job_id: str, progress_callback: Callable[[str, Dict[str, Any]], None]):
        self.job_id = job_id
        self.progress_callback = progress_callback
        self.resource_manager = ResourceManager(ResourceLimits())
        self.progress = JobProgress(
            job_id=job_id,
            status=JobStatus.PENDING,
            total_keywords=0,
            total_competitors=0,
            keywords_processed=0,
            competitors_processed=0,
            keywords_failed=0,
            competitors_failed=0,
            articles_found=0,
            results_saved=0,
            created_at=datetime.now()
        )
        self._cancelled = False
    
    async def run_crawl(self, keywords: List[Dict[str, Any]], competitors: List[Dict[str, Any]]) -> Dict[str, Any]:
        """Run the actual crawler with progress tracking"""
        try:
            # Check if we can start the job
            if not self.resource_manager.can_start_job():
                raise Exception("Resource limits exceeded - cannot start new job")
            
            # Initialize progress
            self.progress.total_keywords = len(keywords)
            self.progress.total_competitors = len(competitors)
            self.progress.status = JobStatus.RUNNING
            self.progress.started_at = datetime.now()
            self.progress.current_stage = "initializing"
            
            # Start stats tracking for integration service execution
            stats_execution_id = track_crawl_start("integration", "job", self.job_id)
            
            # Register job
            self.resource_manager.register_job(self.job_id, self.progress)
            
            # Update progress
            self._update_progress()
            
            # Create crawler instance
            crawler = ProductionNewsCrawler("config.yaml")
            
            # Process keywords
            if keywords:
                await self._process_keywords(crawler, keywords)
            
            # Process competitors
            if competitors:
                await self._process_competitors(crawler, competitors)
            
            # Complete job
            if not self._cancelled:
                self.progress.status = JobStatus.COMPLETED
                self.progress.current_stage = "completed"
                self.progress.completed_at = datetime.now()
            
            # Unregister job
            self.resource_manager.unregister_job(self.job_id)
            
            # Cleanup memory
            self._cleanup_memory()
            
            # Final progress update
            self._update_progress()
            
            # Complete stats tracking
            track_crawl_complete(
                stats_execution_id,
                "completed",
                results_found=self.progress.articles_found,
                results_saved=self.progress.results_saved,
                duration_seconds=(self.progress.completed_at - self.progress.started_at).total_seconds() if self.progress.completed_at else 0,
                memory_usage_mb=0,  # Could be calculated if needed
                cpu_usage_percent=0  # Could be calculated if needed
            )
            
            return {
                'status': 'success',
                'total_articles_found': self.progress.articles_found,
                'total_results_saved': self.progress.results_saved,
                'keywords_processed': self.progress.keywords_processed,
                'competitors_processed': self.progress.competitors_processed,
                'keywords_failed': self.progress.keywords_failed,
                'competitors_failed': self.progress.competitors_failed,
                'processing_time_seconds': (self.progress.completed_at - self.progress.started_at).total_seconds() if self.progress.completed_at else 0
            }
            
        except Exception as e:
            logger.error(f"Error in crawl job {self.job_id}: {e}")
            self.progress.status = JobStatus.FAILED
            self.progress.error_message = str(e)
            self.progress.completed_at = datetime.now()
            self.resource_manager.unregister_job(self.job_id)
            self._cleanup_memory()
            self._update_progress()
            
            # Complete stats tracking with error
            track_crawl_complete(
                stats_execution_id,
                "failed",
                results_found=self.progress.articles_found,
                results_saved=self.progress.results_saved,
                duration_seconds=(self.progress.completed_at - self.progress.started_at).total_seconds() if self.progress.completed_at else 0,
                memory_usage_mb=0,
                cpu_usage_percent=0,
                error_message=str(e)
            )
            
            return {
                'status': 'error',
                'error_message': str(e)
            }
    
    async def _process_keywords(self, crawler: ProductionNewsCrawler, keywords: List[Dict[str, Any]]):
        """Process keywords with retry mechanism"""
        self.progress.current_stage = "processing_keywords"
        self._update_progress()
        
        for i, keyword_data in enumerate(keywords):
            if self._cancelled:
                break
                
            keyword = Keyword(
                id=keyword_data.get('id'),
                phrase=keyword_data.get('phrase', ''),
                primary_language_code=keyword_data.get('primary_language_code', 'fr'),
                primary_country_code=keyword_data.get('primary_country_code', 'CM')
            )
            
            self.progress.current_keyword = keyword.phrase
            self.progress.current_competitor = None
            self._update_progress()
            
            # Retry mechanism for keywords
            success = False
            for attempt in range(self.resource_manager.limits.max_retries + 1):
                try:
                    logger.info(f"Processing keyword '{keyword.phrase}' (attempt {attempt + 1})")
                    
                    # Process single keyword
                    results = await self._process_single_keyword(crawler, keyword)
                    
                    # Always count as processed, regardless of results
                    self.progress.keywords_processed += 1
                    
                    if results:
                        self.progress.articles_found += len(results)
                        self.progress.results_saved += len([r for r in results if r.status == 'success'])
                        logger.info(f"Found {len(results)} results for keyword '{keyword.phrase}'")
                    else:
                        logger.warning(f"No results for keyword '{keyword.phrase}'")
                    
                    success = True  # Processing completed successfully
                    break
                        
                except Exception as e:
                    logger.error(f"Attempt {attempt + 1} failed for keyword '{keyword.phrase}': {e}")
                    if attempt < self.resource_manager.limits.max_retries:
                        await asyncio.sleep(self.resource_manager.limits.retry_delay_seconds)
                    else:
                        logger.error(f"All attempts failed for keyword '{keyword.phrase}'")
                        self.progress.keywords_failed += 1
            
            # Update progress after each keyword
            self._update_progress()
            
            # Check resource usage
            if not self._check_resources():
                logger.warning("Resource limits exceeded, stopping keyword processing")
                break
    
    async def _process_competitors(self, crawler: ProductionNewsCrawler, competitors: List[Dict[str, Any]]):
        """Process competitors with retry mechanism"""
        self.progress.current_stage = "processing_competitors"
        self._update_progress()
        
        for i, competitor_data in enumerate(competitors):
            if self._cancelled:
                break
                
            competitor = Competitor(
                id=competitor_data.get('id'),
                name=competitor_data.get('name', ''),
                website_url=competitor_data.get('website_url', ''),
                website=competitor_data.get('website', competitor_data.get('website_url', '')),
                category_id=competitor_data.get('category_id'),
                service_id=competitor_data.get('service_id'),
                # Language and geographic data
                language_codes=competitor_data.get('language_codes', ['fr']),
                country_codes=competitor_data.get('country_codes', ['CM']),
                primary_language_code=competitor_data.get('primary_language_code', 'fr'),
                primary_country_code=competitor_data.get('primary_country_code', 'CM')
            )
            
            self.progress.current_keyword = None
            self.progress.current_competitor = competitor.name
            self._update_progress()
            
            # Retry mechanism for competitors
            success = False
            for attempt in range(self.resource_manager.limits.max_retries + 1):
                try:
                    logger.info(f"Processing competitor '{competitor.name}' (attempt {attempt + 1})")
                    
                    # Process single competitor
                    results = await self._process_single_competitor(crawler, competitor)
                    
                    # Always count as processed, regardless of results
                    self.progress.competitors_processed += 1
                    
                    if results:
                        self.progress.articles_found += len(results)
                        self.progress.results_saved += len([r for r in results if r.status == 'success'])
                        logger.info(f"Found {len(results)} results for competitor '{competitor.name}'")
                    else:
                        logger.warning(f"No results for competitor '{competitor.name}'")
                    
                    success = True  # Processing completed successfully
                    break
                        
                except Exception as e:
                    logger.error(f"Attempt {attempt + 1} failed for competitor '{competitor.name}': {e}")
                    if attempt < self.resource_manager.limits.max_retries:
                        await asyncio.sleep(self.resource_manager.limits.retry_delay_seconds)
                    else:
                        logger.error(f"All attempts failed for competitor '{competitor.name}'")
                        self.progress.competitors_failed += 1
            
            # Update progress after each competitor
            self._update_progress()
            
            # Check resource usage
            if not self._check_resources():
                logger.warning("Resource limits exceeded, stopping competitor processing")
                break
    
    async def _process_single_keyword(self, crawler: ProductionNewsCrawler, keyword: Keyword):
        """Process a single keyword using the existing crawler"""
        try:
            # Create a mock target for the keyword
            from core.models import CrawlTarget, Source, SourceType
            
            source = Source(
                name=f"News Search for {keyword.phrase}",
                type=SourceType.NEWS,
                is_active=True
            )
            
            target = CrawlTarget(
                source=source,
                keywords=[keyword],
                competitors=[],
                priority=1
            )
            
            # Process the target with API context
            async with crawler.api_client as api:
                results = await crawler._process_target(api, target)
                
                # Process through NLP pipeline
                processed_results = await crawler._process_through_pipeline(results, target)
                
                # Send results to API
                if processed_results:
                    await crawler._send_results_to_api(api, processed_results)
            
            return processed_results
            
        except Exception as e:
            logger.error(f"Error processing keyword '{keyword.phrase}': {e}")
            raise
    
    async def _process_single_competitor(self, crawler: ProductionNewsCrawler, competitor: Competitor):
        """Process a single competitor using the existing crawler"""
        try:
            # Create a mock target for the competitor
            from core.models import CrawlTarget, Source, SourceType
            
            source = Source(
                name=f"News Search for {competitor.name}",
                type=SourceType.NEWS,
                is_active=True
            )
            
            target = CrawlTarget(
                source=source,
                keywords=[],
                competitors=[competitor],
                priority=1
            )
            
            # Process the target with API context
            async with crawler.api_client as api:
                results = await crawler._process_target(api, target)
                
                # Process through NLP pipeline
                processed_results = await crawler._process_through_pipeline(results, target)
                
                # Send results to API
                if processed_results:
                    await crawler._send_results_to_api(api, processed_results)
            
            return processed_results
            
        except Exception as e:
            logger.error(f"Error processing competitor '{competitor.name}': {e}")
            raise
    
    def _check_resources(self) -> bool:
        """Check if we're within resource limits"""
        try:
            resource_status = self.resource_manager.get_resource_status()
            
            if resource_status['memory_percent'] > 85:
                logger.warning(f"Memory usage high: {resource_status['memory_percent']:.1f}%")
                return False
            
            if resource_status['cpu_percent'] > 90:
                logger.warning(f"CPU usage high: {resource_status['cpu_percent']:.1f}%")
                return False
            
            return True
            
        except Exception as e:
            logger.error(f"Error checking resources: {e}")
            return True  # Continue if we can't check
    
    def _update_progress(self):
        """Update progress via callback"""
        try:
            progress_data = {
                'status': self.progress.status.value,
                'stage': self.progress.current_stage,
                'keywords_processed': self.progress.keywords_processed,
                'competitors_processed': self.progress.competitors_processed,
                'keywords_failed': self.progress.keywords_failed,
                'competitors_failed': self.progress.competitors_failed,
                'articles_found': self.progress.articles_found,
                'results_saved': self.progress.results_saved,
                'current_keyword': self.progress.current_keyword,
                'current_competitor': self.progress.current_competitor,
                'error_message': self.progress.error_message,
                'created_at': self.progress.created_at.isoformat() if self.progress.created_at else None,
                'started_at': self.progress.started_at.isoformat() if self.progress.started_at else None,
                'completed_at': self.progress.completed_at.isoformat() if self.progress.completed_at else None
            }
            
            self.progress_callback(self.job_id, **progress_data)
            
        except Exception as e:
            logger.error(f"Error updating progress: {e}")
    
    def _cleanup_memory(self):
        """Clean up memory after job completion"""
        try:
            import gc
            gc.collect()
            logger.info(f"Memory cleanup completed for job {self.job_id}")
        except Exception as e:
            logger.error(f"Error during memory cleanup: {e}")
    
    def cancel(self):
        """Cancel the current job"""
        self._cancelled = True
        self.progress.status = JobStatus.CANCELLED
        self.progress.completed_at = datetime.now()
        self._update_progress()
        logger.info(f"Job {self.job_id} cancelled")