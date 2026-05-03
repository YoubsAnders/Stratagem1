#!/usr/bin/env python3
"""
Persistent Job Manager
Manages crawler jobs using the Laravel database instead of in-memory storage
"""

import json
import requests
import logging
from typing import Dict, Any, Optional, List
from datetime import datetime
from dataclasses import dataclass, asdict

logger = logging.getLogger(__name__)

@dataclass
class JobData:
    job_id: str
    status: str = 'pending'
    keywords: List[Dict[str, Any]] = None
    competitors: List[Dict[str, Any]] = None
    progress: Dict[str, Any] = None
    created_at: str = None
    started_at: str = None
    completed_at: str = None
    error_message: str = None
    retry_count: int = 0
    metadata: Dict[str, Any] = None

    def __post_init__(self):
        if self.keywords is None:
            self.keywords = []
        if self.competitors is None:
            self.competitors = []
        if self.progress is None:
            self.progress = {
                'keywords_processed': 0,
                'competitors_processed': 0,
                'keywords_failed': 0,
                'competitors_failed': 0,
                'articles_found': 0,
                'results_saved': 0,
                'percentage': 0
            }
        if self.created_at is None:
            self.created_at = datetime.now().isoformat()
        if self.metadata is None:
            self.metadata = {}

class PersistentJobManager:
    """Manages crawler jobs using Laravel database via API"""
    
    def __init__(self, laravel_api_url: str, api_key: str):
        self.laravel_api_url = laravel_api_url.rstrip('/')
        self.api_key = api_key
        self.session = requests.Session()
        self.session.headers.update({
            'X-API-Key': api_key,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        })
    
    def _make_request(self, method: str, endpoint: str, data: Dict = None) -> Dict[str, Any]:
        """Make API request to Laravel"""
        url = f"{self.laravel_api_url}/api/v1/crawler-jobs{endpoint}"
        
        try:
            if method.upper() == 'GET':
                response = self.session.get(url, params=data)
            elif method.upper() == 'POST':
                response = self.session.post(url, json=data)
            elif method.upper() == 'PUT':
                response = self.session.put(url, json=data)
            else:
                raise ValueError(f"Unsupported HTTP method: {method}")
            
            response.raise_for_status()
            return response.json()
            
        except requests.exceptions.RequestException as e:
            logger.error(f"API request failed: {e}")
            return {'status': 'error', 'message': str(e)}
    
    def create_job(self, job_id: str, keywords: List[Dict], competitors: List[Dict], metadata: Dict = None) -> bool:
        """Create a new job in the database"""
        data = {
            'job_id': job_id,
            'keywords': keywords,
            'competitors': competitors,
            'metadata': metadata or {}
        }
        
        result = self._make_request('POST', '/', data)
        return result.get('status') == 'success'
    
    def get_job(self, job_id: str) -> Optional[JobData]:
        """Get job from database"""
        result = self._make_request('GET', f'/{job_id}')
        
        if result.get('status') == 'success':
            job_data = result.get('data', {})
            return JobData(**job_data)
        
        return None
    
    def update_job_progress(self, job_id: str, progress: Dict[str, Any]) -> bool:
        """Update job progress in database"""
        data = {'progress': progress}
        result = self._make_request('PUT', f'/{job_id}/progress', data)
        return result.get('status') == 'success'
    
    def mark_job_as_started(self, job_id: str) -> bool:
        """Mark job as started in database"""
        result = self._make_request('PUT', f'/{job_id}/start')
        return result.get('status') == 'success'
    
    def mark_job_as_completed(self, job_id: str) -> bool:
        """Mark job as completed in database"""
        result = self._make_request('PUT', f'/{job_id}/complete')
        return result.get('status') == 'success'
    
    def mark_job_as_failed(self, job_id: str, error_message: str = None) -> bool:
        """Mark job as failed in database"""
        data = {'error_message': error_message} if error_message else {}
        result = self._make_request('PUT', f'/{job_id}/fail', data)
        return result.get('status') == 'success'
    
    def mark_job_as_cancelled(self, job_id: str) -> bool:
        """Mark job as cancelled in database"""
        result = self._make_request('PUT', f'/{job_id}/cancel')
        return result.get('status') == 'success'
    
    def get_all_jobs(self, filters: Dict = None) -> List[JobData]:
        """Get all jobs from database"""
        result = self._make_request('GET', '/', filters or {})
        
        if result.get('status') == 'success':
            jobs_data = result.get('data', [])
            return [JobData(**job_data) for job_data in jobs_data]
        
        return []
    
    def get_active_jobs(self) -> List[JobData]:
        """Get active jobs from database"""
        return self.get_all_jobs({'status': 'running'})
    
    def get_job_stats(self) -> Dict[str, int]:
        """Get job statistics from database"""
        result = self._make_request('GET', '/stats')
        
        if result.get('status') == 'success':
            return result.get('data', {})
        
        return {
            'total': 0,
            'active': 0,
            'completed': 0,
            'failed': 0,
            'cancelled': 0
        }
    
    def cleanup_old_jobs(self, days_to_keep: int = 30) -> int:
        """Clean up old completed jobs"""
        # This would need to be implemented in the Laravel API
        # For now, we'll just return 0
        logger.info(f"Cleanup of jobs older than {days_to_keep} days requested")
        return 0
