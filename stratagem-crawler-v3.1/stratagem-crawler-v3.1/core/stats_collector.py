#!/usr/bin/env python3
"""
Crawler Stats Collector
Collects and aggregates statistics from crawler executions and sends them to Laravel API
"""

import json
import os
import logging
import asyncio
from datetime import datetime, timedelta
from typing import Dict, Any, List, Optional
from dataclasses import dataclass, asdict
from collections import defaultdict, deque

logger = logging.getLogger(__name__)

@dataclass
class CrawlExecutionStats:
    """Stats for a single crawl execution"""
    execution_id: str
    start_time: datetime
    end_time: Optional[datetime] = None
    duration_seconds: float = 0.0
    status: str = "running"  # running, completed, failed
    results_found: int = 0
    results_saved: int = 0
    memory_usage_mb: float = 0.0
    cpu_usage_percent: float = 0.0
    error_message: Optional[str] = None
    crawler_type: str = "unknown"  # web, playwright, rss, etc.
    target_type: str = "unknown"  # keyword, competitor
    target_id: Optional[str] = None

@dataclass
class AggregatedStats:
    """Aggregated statistics over time periods"""
    # Time period
    period_start: datetime
    period_end: datetime
    
    # Captured data counts
    captured_today: int = 0
    captured_yesterday: int = 0
    captured_this_week: int = 0
    captured_last_week: int = 0
    captured_this_month: int = 0
    captured_last_month: int = 0
    captured_total: int = 0
    
    # Performance metrics
    total_web_crawls: int = 0
    successful_web_crawls: int = 0
    failed_web_crawls: int = 0
    web_crawl_success_rate: float = 0.0
    
    total_rss_items: int = 0
    total_rss_matches: int = 0
    rss_match_rate: float = 0.0
    
    total_continuous_crawls: int = 0
    continuous_crawl_success_rate: float = 0.0
    
    # Crawler usage breakdown
    web_crawler_usage: int = 0
    playwright_crawler_usage: int = 0
    fallback_crawler_usage: int = 0
    rss_crawler_usage: int = 0
    
    # RSS feeds stats
    rss_feeds_active: int = 0
    rss_feeds_unstable: int = 0
    rss_feeds_inactive: int = 0
    rss_feeds_total: int = 0
    
    # System performance
    avg_crawl_duration: float = 0.0
    avg_response_time: float = 0.0
    concurrent_crawls: int = 0
    queue_size: int = 0
    
    # Error tracking
    timeout_errors: int = 0
    connection_errors: int = 0
    parsing_errors: int = 0
    rate_limit_hits: int = 0
    total_errors: int = 0
    
    # Recent activity
    recent_crawls: List[Dict[str, Any]] = None
    recent_errors: List[Dict[str, Any]] = None
    top_performing_keywords: List[Dict[str, Any]] = None
    top_performing_competitors: List[Dict[str, Any]] = None
    
    # Metadata
    crawler_config: Dict[str, Any] = None
    system_info: Dict[str, Any] = None
    
    def __post_init__(self):
        """Initialize default values for mutable fields"""
        if self.recent_crawls is None:
            self.recent_crawls = []
        if self.recent_errors is None:
            self.recent_errors = []
        if self.top_performing_keywords is None:
            self.top_performing_keywords = []
        if self.top_performing_competitors is None:
            self.top_performing_competitors = []
        if self.crawler_config is None:
            self.crawler_config = {}
        if self.system_info is None:
            self.system_info = {}

class CrawlerStatsCollector:
    """Collects and aggregates crawler statistics"""
    
    def __init__(self, stats_file: str = "data/crawler_stats.json"):
        self.stats_file = stats_file
        self.executions: Dict[str, CrawlExecutionStats] = {}
        self.recent_executions = deque(maxlen=1000)  # Keep last 1000 executions
        self.error_log = deque(maxlen=500)  # Keep last 500 errors
        self.keyword_performance = defaultdict(lambda: {'total_crawls': 0, 'successful_crawls': 0})
        self.competitor_performance = defaultdict(lambda: {'total_crawls': 0, 'successful_crawls': 0})
        
        # Load existing stats
        self.load_stats()
    
    def load_stats(self):
        """Load existing stats from file"""
        try:
            if os.path.exists(self.stats_file):
                with open(self.stats_file, 'r') as f:
                    data = json.load(f)
                    self._deserialize_data(data)
                logger.info(f"Loaded stats from {self.stats_file}")
        except Exception as e:
            logger.error(f"Failed to load stats: {e}")
    
    def save_stats(self):
        """Save stats to file"""
        try:
            os.makedirs(os.path.dirname(self.stats_file), exist_ok=True)
            data = self._serialize_data()
            with open(self.stats_file, 'w') as f:
                json.dump(data, f, indent=2, default=str)
            logger.debug(f"Saved stats to {self.stats_file}")
        except Exception as e:
            logger.error(f"Failed to save stats: {e}")
    
    def _serialize_data(self) -> Dict[str, Any]:
        """Serialize data for JSON storage"""
        return {
            'executions': {k: asdict(v) for k, v in self.executions.items()},
            'recent_executions': [asdict(e) for e in self.recent_executions],
            'error_log': list(self.error_log),
            'keyword_performance': dict(self.keyword_performance),
            'competitor_performance': dict(self.competitor_performance),
            'last_updated': datetime.now().isoformat()
        }
    
    def _deserialize_data(self, data: Dict[str, Any]):
        """Deserialize data from JSON"""
        try:
            # Load executions
            for k, v in data.get('executions', {}).items():
                v['start_time'] = datetime.fromisoformat(v['start_time'])
                if v['end_time']:
                    v['end_time'] = datetime.fromisoformat(v['end_time'])
                self.executions[k] = CrawlExecutionStats(**v)
            
            # Load recent executions
            for e in data.get('recent_executions', []):
                e['start_time'] = datetime.fromisoformat(e['start_time'])
                if e['end_time']:
                    e['end_time'] = datetime.fromisoformat(e['end_time'])
                self.recent_executions.append(CrawlExecutionStats(**e))
            
            # Load error log
            self.error_log.extend(data.get('error_log', []))
            
            # Load performance data
            self.keyword_performance.update(data.get('keyword_performance', {}))
            self.competitor_performance.update(data.get('competitor_performance', {}))
            
        except Exception as e:
            logger.error(f"Failed to deserialize stats data: {e}")
    
    def start_execution(self, execution_id: str, crawler_type: str, target_type: str, target_id: str = None):
        """Record the start of a crawl execution"""
        execution = CrawlExecutionStats(
            execution_id=execution_id,
            start_time=datetime.now(),
            crawler_type=crawler_type,
            target_type=target_type,
            target_id=target_id
        )
        self.executions[execution_id] = execution
        logger.debug(f"Started execution {execution_id} ({crawler_type}, {target_type})")
    
    def update_execution(self, execution_id: str, **kwargs):
        """Update execution stats"""
        if execution_id in self.executions:
            execution = self.executions[execution_id]
            for key, value in kwargs.items():
                if hasattr(execution, key):
                    setattr(execution, key, value)
            logger.debug(f"Updated execution {execution_id}: {kwargs}")
    
    def complete_execution(self, execution_id: str, status: str = "completed", **kwargs):
        """Mark execution as completed"""
        if execution_id in self.executions:
            execution = self.executions[execution_id]
            execution.end_time = datetime.now()
            execution.duration_seconds = (execution.end_time - execution.start_time).total_seconds()
            execution.status = status
            
            # Update with any additional data
            for key, value in kwargs.items():
                if hasattr(execution, key):
                    setattr(execution, key, value)
            
            # Move to recent executions
            self.recent_executions.append(execution)
            
            # Update performance tracking
            if execution.target_type == "keyword" and execution.target_id:
                perf = self.keyword_performance[execution.target_id]
                perf['total_crawls'] += 1
                if status == "completed":
                    perf['successful_crawls'] += 1
            elif execution.target_type == "competitor" and execution.target_id:
                perf = self.competitor_performance[execution.target_id]
                perf['total_crawls'] += 1
                if status == "completed":
                    perf['successful_crawls'] += 1
            
            # Log errors
            if status == "failed" and execution.error_message:
                self.error_log.append({
                    'timestamp': execution.end_time.isoformat(),
                    'execution_id': execution_id,
                    'error': execution.error_message,
                    'crawler_type': execution.crawler_type,
                    'target_type': execution.target_type,
                    'target_id': execution.target_id
                })
            
            logger.info(f"Completed execution {execution_id}: {status}, duration: {execution.duration_seconds:.2f}s")
            
            # Clean up old executions (keep last 100)
            if len(self.executions) > 100:
                oldest_id = min(self.executions.keys(), key=lambda k: self.executions[k].start_time)
                del self.executions[oldest_id]
    
    def get_aggregated_stats(self) -> AggregatedStats:
        """Get aggregated statistics for the current time period"""
        now = datetime.now()
        today_start = now.replace(hour=0, minute=0, second=0, microsecond=0)
        yesterday_start = today_start - timedelta(days=1)
        week_start = today_start - timedelta(days=today_start.weekday())
        last_week_start = week_start - timedelta(weeks=1)
        month_start = today_start.replace(day=1)
        last_month_start = (month_start - timedelta(days=1)).replace(day=1)
        
        stats = AggregatedStats(
            period_start=today_start,
            period_end=now
        )
        
        # Count captured data by time periods
        for execution in self.recent_executions:
            if execution.end_time and execution.results_saved > 0:
                exec_date = execution.end_time.date()
                
                if exec_date == today_start.date():
                    stats.captured_today += execution.results_saved
                elif exec_date == yesterday_start.date():
                    stats.captured_yesterday += execution.results_saved
                elif exec_date >= week_start.date():
                    stats.captured_this_week += execution.results_saved
                elif last_week_start.date() <= exec_date < week_start.date():
                    stats.captured_last_week += execution.results_saved
                elif exec_date >= month_start.date():
                    stats.captured_this_month += execution.results_saved
                elif last_month_start.date() <= exec_date < month_start.date():
                    stats.captured_last_month += execution.results_saved
                
                stats.captured_total += execution.results_saved
        
        # Calculate performance metrics
        web_crawls = [e for e in self.recent_executions if e.crawler_type in ['web', 'playwright']]
        stats.total_web_crawls = len(web_crawls)
        stats.successful_web_crawls = len([e for e in web_crawls if e.status == 'completed'])
        stats.failed_web_crawls = len([e for e in web_crawls if e.status == 'failed'])
        stats.web_crawl_success_rate = (stats.successful_web_crawls / stats.total_web_crawls * 100) if stats.total_web_crawls > 0 else 0.0
        
        # RSS stats
        rss_crawls = [e for e in self.recent_executions if e.crawler_type == 'rss']
        stats.total_rss_items = sum(e.results_found for e in rss_crawls)
        stats.total_rss_matches = sum(e.results_saved for e in rss_crawls)
        stats.rss_match_rate = (stats.total_rss_matches / stats.total_rss_items * 100) if stats.total_rss_items > 0 else 0.0
        
        # Continuous crawls
        continuous_crawls = [e for e in self.recent_executions if e.crawler_type == 'continuous']
        stats.total_continuous_crawls = len(continuous_crawls)
        successful_continuous = len([e for e in continuous_crawls if e.status == 'completed'])
        stats.continuous_crawl_success_rate = (successful_continuous / stats.total_continuous_crawls * 100) if stats.total_continuous_crawls > 0 else 0.0
        
        # Crawler usage breakdown
        stats.web_crawler_usage = len([e for e in self.recent_executions if e.crawler_type == 'web'])
        stats.playwright_crawler_usage = len([e for e in self.recent_executions if e.crawler_type == 'playwright'])
        stats.fallback_crawler_usage = len([e for e in self.recent_executions if e.crawler_type == 'fallback'])
        stats.rss_crawler_usage = len([e for e in self.recent_executions if e.crawler_type == 'rss'])
        
        # System performance
        durations = [e.duration_seconds for e in self.recent_executions if e.duration_seconds > 0]
        stats.avg_crawl_duration = sum(durations) / len(durations) if durations else 0.0
        
        # Count active executions
        stats.concurrent_crawls = len([e for e in self.executions.values() if e.status == 'running'])
        
        # Error tracking
        stats.timeout_errors = len([e for e in self.error_log if 'timeout' in e.get('error', '').lower()])
        stats.connection_errors = len([e for e in self.error_log if 'connection' in e.get('error', '').lower()])
        stats.parsing_errors = len([e for e in self.error_log if 'parsing' in e.get('error', '').lower()])
        stats.rate_limit_hits = len([e for e in self.error_log if 'rate limit' in e.get('error', '').lower()])
        stats.total_errors = len(self.error_log)
        
        # Recent activity
        recent_executions_list = list(self.recent_executions)
        stats.recent_crawls = [
            {
                'execution_id': e.execution_id,
                'target_type': e.target_type,
                'target_id': e.target_id,
                'status': e.status,
                'results_saved': e.results_saved,
                'timestamp': e.end_time.isoformat() if e.end_time else e.start_time.isoformat()
            }
            for e in recent_executions_list[-10:] if len(recent_executions_list) > 0  # Last 10 executions
        ]
        
        error_log_list = list(self.error_log)
        stats.recent_errors = error_log_list[-5:] if len(error_log_list) > 0 else []  # Last 5 errors
        
        # Top performers
        stats.top_performing_keywords = [
            {
                'keyword_id': k,
                'success_rate': (v['successful_crawls'] / v['total_crawls'] * 100) if v['total_crawls'] > 0 else 0,
                'total_crawls': v['total_crawls']
            }
            for k, v in sorted(self.keyword_performance.items(), key=lambda x: x[1]['total_crawls'], reverse=True)[:5]
        ]
        
        stats.top_performing_competitors = [
            {
                'competitor_id': k,
                'success_rate': (v['successful_crawls'] / v['total_crawls'] * 100) if v['total_crawls'] > 0 else 0,
                'total_crawls': v['total_crawls']
            }
            for k, v in sorted(self.competitor_performance.items(), key=lambda x: x[1]['total_crawls'], reverse=True)[:5]
        ]
        
        # Metadata
        stats.crawler_config = {
            'max_concurrent_executions': 10,  # This should come from config
            'timeout_seconds': 300,
            'retry_attempts': 3
        }
        
        recent_executions_for_stats = list(self.recent_executions)[-10:] if len(self.recent_executions) > 0 else []
        stats.system_info = {
            'memory_usage_mb': sum(e.memory_usage_mb for e in recent_executions_for_stats) / len(recent_executions_for_stats) if recent_executions_for_stats else 0,
            'cpu_usage_percent': sum(e.cpu_usage_percent for e in recent_executions_for_stats) / len(recent_executions_for_stats) if recent_executions_for_stats else 0,
            'total_executions': len(self.recent_executions),
            'active_executions': stats.concurrent_crawls
        }
        
        return stats
    
    def get_stats_for_laravel(self) -> Dict[str, Any]:
        """Get stats in the format expected by Laravel API"""
        try:
            stats = self.get_aggregated_stats()
            # Manually create dict to avoid asdict issues
            return {
                'captured_today': stats.captured_today,
                'captured_yesterday': stats.captured_yesterday,
                'captured_this_week': stats.captured_this_week,
                'captured_last_week': stats.captured_last_week,
                'captured_this_month': stats.captured_this_month,
                'captured_last_month': stats.captured_last_month,
                'captured_total': stats.captured_total,
                'total_web_crawls': stats.total_web_crawls,
                'successful_web_crawls': stats.successful_web_crawls,
                'failed_web_crawls': stats.failed_web_crawls,
                'web_crawl_success_rate': stats.web_crawl_success_rate,
                'total_rss_items': stats.total_rss_items,
                'total_rss_matches': stats.total_rss_matches,
                'rss_match_rate': stats.rss_match_rate,
                'total_continuous_crawls': stats.total_continuous_crawls,
                'continuous_crawl_success_rate': stats.continuous_crawl_success_rate,
                'web_crawler_usage': stats.web_crawler_usage,
                'playwright_crawler_usage': stats.playwright_crawler_usage,
                'fallback_crawler_usage': stats.fallback_crawler_usage,
                'rss_crawler_usage': stats.rss_crawler_usage,
                'rss_feeds_active': stats.rss_feeds_active,
                'rss_feeds_unstable': stats.rss_feeds_unstable,
                'rss_feeds_inactive': stats.rss_feeds_inactive,
                'rss_feeds_total': stats.rss_feeds_total,
                'avg_crawl_duration': stats.avg_crawl_duration,
                'avg_response_time': stats.avg_response_time,
                'concurrent_crawls': stats.concurrent_crawls,
                'queue_size': stats.queue_size,
                'timeout_errors': stats.timeout_errors,
                'connection_errors': stats.connection_errors,
                'parsing_errors': stats.parsing_errors,
                'rate_limit_hits': stats.rate_limit_hits,
                'total_errors': stats.total_errors,
                'recent_crawls': stats.recent_crawls or [],
                'recent_errors': stats.recent_errors or [],
                'top_performing_keywords': stats.top_performing_keywords or [],
                'top_performing_competitors': stats.top_performing_competitors or [],
                'crawler_config': stats.crawler_config or {},
                'system_info': stats.system_info or {}
            }
        except Exception as e:
            logger.error(f"Error converting stats to dict: {e}")
            # Return a basic stats structure if conversion fails
            return {
                'captured_today': 0,
                'captured_yesterday': 0,
                'captured_this_week': 0,
                'captured_last_week': 0,
                'captured_this_month': 0,
                'captured_last_month': 0,
                'captured_total': 0,
                'total_web_crawls': 0,
                'successful_web_crawls': 0,
                'failed_web_crawls': 0,
                'web_crawl_success_rate': 0.0,
                'total_rss_items': 0,
                'total_rss_matches': 0,
                'rss_match_rate': 0.0,
                'total_continuous_crawls': 0,
                'continuous_crawl_success_rate': 0.0,
                'web_crawler_usage': 0,
                'playwright_crawler_usage': 0,
                'fallback_crawler_usage': 0,
                'rss_crawler_usage': 0,
                'rss_feeds_active': 0,
                'rss_feeds_unstable': 0,
                'rss_feeds_inactive': 0,
                'rss_feeds_total': 0,
                'avg_crawl_duration': 0.0,
                'avg_response_time': 0.0,
                'concurrent_crawls': 0,
                'queue_size': 0,
                'timeout_errors': 0,
                'connection_errors': 0,
                'parsing_errors': 0,
                'rate_limit_hits': 0,
                'total_errors': 0,
                'recent_crawls': [],
                'recent_errors': [],
                'top_performing_keywords': [],
                'top_performing_competitors': [],
                'crawler_config': {},
                'system_info': {}
            }

# Global stats collector instance
stats_collector = CrawlerStatsCollector()

# Convenience functions for easy integration
def start_crawl_execution(execution_id: str, crawler_type: str, target_type: str, target_id: str = None):
    """Start tracking a crawl execution"""
    stats_collector.start_execution(execution_id, crawler_type, target_type, target_id)

def update_crawl_execution(execution_id: str, **kwargs):
    """Update crawl execution stats"""
    stats_collector.update_execution(execution_id, **kwargs)

def complete_crawl_execution(execution_id: str, status: str = "completed", **kwargs):
    """Complete a crawl execution"""
    stats_collector.complete_execution(execution_id, status, **kwargs)
    stats_collector.save_stats()  # Auto-save after completion

def get_crawler_stats() -> Dict[str, Any]:
    """Get current crawler stats for Laravel API"""
    return stats_collector.get_stats_for_laravel()

# Example usage
if __name__ == "__main__":
    # Example: Track a crawl execution
    execution_id = "test-execution-123"
    
    # Start execution
    start_crawl_execution(execution_id, "web", "keyword", "keyword-456")
    
    # Update during execution
    update_crawl_execution(execution_id, results_found=5, memory_usage_mb=150.5)
    
    # Complete execution
    complete_crawl_execution(execution_id, "completed", results_saved=3, cpu_usage_percent=25.0)
    
    # Get stats
    stats = get_crawler_stats()
    print(f"Captured today: {stats['captured_today']}")
    print(f"Web crawl success rate: {stats['web_crawl_success_rate']:.1f}%")
    print(f"Total errors: {stats['total_errors']}")
