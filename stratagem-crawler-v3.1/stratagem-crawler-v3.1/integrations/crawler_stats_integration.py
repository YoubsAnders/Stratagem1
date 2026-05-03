#!/usr/bin/env python3
"""
Crawler Stats Integration
Integrates stats collection with existing crawler execution flow
"""

import logging
import uuid
from typing import Dict, Any, Optional
from datetime import datetime

from core.stats_collector import (
    start_crawl_execution, 
    update_crawl_execution, 
    complete_crawl_execution,
    stats_collector
)

logger = logging.getLogger(__name__)

class CrawlerStatsIntegration:
    """Integration class for adding stats collection to existing crawler code"""
    
    def __init__(self):
        self.active_executions: Dict[str, str] = {}  # execution_id -> crawler_type mapping
    
    def start_execution(self, crawler_type: str, target_type: str, target_id: str = None) -> str:
        """
        Start tracking a new execution
        
        Args:
            crawler_type: Type of crawler (web, playwright, rss, continuous)
            target_type: Type of target (keyword, competitor)
            target_id: ID of the target being crawled
            
        Returns:
            execution_id: Unique ID for this execution
        """
        execution_id = str(uuid.uuid4())
        
        # Start tracking
        start_crawl_execution(execution_id, crawler_type, target_type, target_id)
        
        # Store for later reference
        self.active_executions[execution_id] = crawler_type
        
        logger.debug(f"Started stats tracking for execution {execution_id} ({crawler_type}, {target_type})")
        return execution_id
    
    def update_execution(self, execution_id: str, **kwargs):
        """
        Update execution stats during crawling
        
        Args:
            execution_id: ID of the execution to update
            **kwargs: Stats to update (results_found, results_saved, memory_usage_mb, etc.)
        """
        if execution_id in self.active_executions:
            update_crawl_execution(execution_id, **kwargs)
            logger.debug(f"Updated execution {execution_id}: {kwargs}")
        else:
            logger.warning(f"Execution {execution_id} not found in active executions")
    
    def complete_execution(self, execution_id: str, status: str = "completed", **kwargs):
        """
        Complete an execution
        
        Args:
            execution_id: ID of the execution to complete
            status: Final status (completed, failed)
            **kwargs: Final stats to record
        """
        if execution_id in self.active_executions:
            complete_crawl_execution(execution_id, status, **kwargs)
            
            # Remove from active executions
            del self.active_executions[execution_id]
            
            logger.info(f"Completed execution {execution_id}: {status}")
        else:
            logger.warning(f"Execution {execution_id} not found in active executions")
    
    def get_current_stats(self) -> Dict[str, Any]:
        """Get current aggregated stats"""
        return stats_collector.get_stats_for_laravel()
    
    def get_active_executions_count(self) -> int:
        """Get number of currently active executions"""
        return len(self.active_executions)

# Global integration instance
stats_integration = CrawlerStatsIntegration()

# Convenience functions for easy integration
def track_crawl_start(crawler_type: str, target_type: str, target_id: str = None) -> str:
    """Start tracking a crawl execution"""
    return stats_integration.start_execution(crawler_type, target_type, target_id)

def track_crawl_update(execution_id: str, **kwargs):
    """Update crawl execution stats"""
    stats_integration.update_execution(execution_id, **kwargs)

def track_crawl_complete(execution_id: str, status: str = "completed", **kwargs):
    """Complete crawl execution tracking"""
    stats_integration.complete_execution(execution_id, status, **kwargs)

def get_current_crawler_stats() -> Dict[str, Any]:
    """Get current crawler stats"""
    return stats_integration.get_current_stats()

# Integration hooks for existing crawler code
class CrawlerExecutionTracker:
    """Context manager for tracking crawler executions"""
    
    def __init__(self, crawler_type: str, target_type: str, target_id: str = None):
        self.crawler_type = crawler_type
        self.target_type = target_type
        self.target_id = target_id
        self.execution_id = None
        self.start_time = None
    
    def __enter__(self):
        self.start_time = datetime.now()
        self.execution_id = track_crawl_start(self.crawler_type, self.target_type, self.target_id)
        return self
    
    def __exit__(self, exc_type, exc_val, exc_tb):
        if self.execution_id:
            # Calculate duration
            duration = (datetime.now() - self.start_time).total_seconds()
            
            # Determine status
            status = "failed" if exc_type else "completed"
            
            # Complete tracking
            track_crawl_complete(
                self.execution_id, 
                status, 
                duration_seconds=duration,
                error_message=str(exc_val) if exc_val else None
            )
    
    def update_results(self, results_found: int = 0, results_saved: int = 0):
        """Update results during execution"""
        if self.execution_id:
            track_crawl_update(
                self.execution_id,
                results_found=results_found,
                results_saved=results_saved
            )
    
    def update_performance(self, memory_usage_mb: float = 0.0, cpu_usage_percent: float = 0.0):
        """Update performance metrics during execution"""
        if self.execution_id:
            track_crawl_update(
                self.execution_id,
                memory_usage_mb=memory_usage_mb,
                cpu_usage_percent=cpu_usage_percent
            )

# Example usage and integration patterns
def example_integration_patterns():
    """Examples of how to integrate stats collection with existing code"""
    
    # Pattern 1: Context manager (recommended)
    def crawl_keyword_example(keyword_id: str):
        with CrawlerExecutionTracker("web", "keyword", keyword_id) as tracker:
            # Your existing crawling code here
            results_found = 5
            results_saved = 3
            
            # Update results
            tracker.update_results(results_found, results_saved)
            
            # Update performance
            tracker.update_performance(memory_usage_mb=150.5, cpu_usage_percent=25.0)
            
            return results_saved
    
    # Pattern 2: Manual tracking
    def crawl_competitor_example(competitor_id: str):
        execution_id = track_crawl_start("playwright", "competitor", competitor_id)
        
        try:
            # Your existing crawling code here
            results_found = 8
            results_saved = 6
            
            # Update during execution
            track_crawl_update(execution_id, results_found=results_found, results_saved=results_saved)
            
            # Complete successfully
            track_crawl_complete(execution_id, "completed", results_saved=results_saved)
            
            return results_saved
            
        except Exception as e:
            # Complete with error
            track_crawl_complete(execution_id, "failed", error_message=str(e))
            raise
    
    # Pattern 3: Integration with existing crawler classes
    class EnhancedWebCrawler:
        """Example of enhancing existing crawler with stats"""
        
        def __init__(self):
            self.execution_id = None
        
        def crawl_url(self, url: str, target_type: str, target_id: str):
            # Start tracking
            self.execution_id = track_crawl_start("web", target_type, target_id)
            
            try:
                # Your existing crawl logic
                results = self._perform_crawl(url)
                
                # Update stats
                track_crawl_update(
                    self.execution_id,
                    results_found=len(results),
                    results_saved=len([r for r in results if r.get('status') == 'success'])
                )
                
                # Complete successfully
                track_crawl_complete(self.execution_id, "completed")
                
                return results
                
            except Exception as e:
                # Complete with error
                track_crawl_complete(self.execution_id, "failed", error_message=str(e))
                raise
        
        def _perform_crawl(self, url: str):
            # Your existing crawl implementation
            return []

# Example usage
if __name__ == "__main__":
    # Example: Track a keyword crawl
    with CrawlerExecutionTracker("web", "keyword", "keyword-123") as tracker:
        # Simulate crawling
        import time
        time.sleep(1)
        
        # Update results
        tracker.update_results(results_found=5, results_saved=3)
        
        # Update performance
        tracker.update_performance(memory_usage_mb=150.5, cpu_usage_percent=25.0)
    
    # Get current stats
    stats = get_current_crawler_stats()
    print(f"Captured today: {stats['captured_today']}")
    print(f"Active executions: {stats_integration.get_active_executions_count()}")
