#!/usr/bin/env python3
"""
Crawler Stats Client for Laravel API
Sends crawler statistics to Laravel via API instead of direct database access
"""

import requests
import json
import logging
from datetime import datetime, timedelta
from typing import Dict, Any, Optional

logger = logging.getLogger(__name__)

class CrawlerStatsClient:
    """Client for sending crawler stats to Laravel API"""
    
    def __init__(self, laravel_base_url: str, api_key: str, bearer_token: str):
        self.laravel_base_url = laravel_base_url.rstrip('/')
        self.api_key = api_key
        self.bearer_token = bearer_token
        self.session = requests.Session()
        
        # Set up session headers
        self.session.headers.update({
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-API-Key': self.api_key,
            'Authorization': f'Bearer {self.bearer_token}'
        })
    
    def send_realtime_stats(self, stats_data: Dict[str, Any]) -> bool:
        """
        Send realtime crawler stats to Laravel API
        
        Args:
            stats_data: Dictionary containing crawler statistics
            
        Returns:
            bool: True if successful, False otherwise
        """
        try:
            url = f"{self.laravel_base_url}/api/v1/crawler-stats/realtime"
            
            # Prepare the payload (Python only sends crawling-related stats)
            payload = {
                # Captured data stats (from Python)
                'captured': {
                    'today': stats_data.get('captured_today', 0),
                    'yesterday': stats_data.get('captured_yesterday', 0),
                    'this_week': stats_data.get('captured_this_week', 0),
                    'last_week': stats_data.get('captured_last_week', 0),
                    'this_month': stats_data.get('captured_this_month', 0),
                    'last_month': stats_data.get('captured_last_month', 0),
                    'total': stats_data.get('captured_total', 0)
                },
                
                # Performance stats (from Python)
                'performance': {
                    'web_crawls': stats_data.get('total_web_crawls', 0),
                    'successful_web_crawls': stats_data.get('successful_web_crawls', 0),
                    'failed_web_crawls': stats_data.get('failed_web_crawls', 0),
                    'web_success_rate': stats_data.get('web_crawl_success_rate', 0.0),
                    'rss_items': stats_data.get('total_rss_items', 0),
                    'rss_matches': stats_data.get('total_rss_matches', 0),
                    'rss_match_rate': stats_data.get('rss_match_rate', 0.0),
                    'continuous_crawls': stats_data.get('total_continuous_crawls', 0),
                    'continuous_success_rate': stats_data.get('continuous_crawl_success_rate', 0.0)
                },
                
                # Crawler usage breakdown (from Python)
                'crawler_usage': {
                    'web': stats_data.get('web_crawler_usage', 0),
                    'playwright': stats_data.get('playwright_crawler_usage', 0),
                    'fallback': stats_data.get('fallback_crawler_usage', 0),
                    'rss': stats_data.get('rss_crawler_usage', 0)
                },
                
                # RSS feeds stats (from Python)
                'rss_feeds': {
                    'active': stats_data.get('rss_feeds_active', 0),
                    'unstable': stats_data.get('rss_feeds_unstable', 0),
                    'inactive': stats_data.get('rss_feeds_inactive', 0),
                    'total': stats_data.get('rss_feeds_total', 0)
                },
                
                # System performance (from Python)
                'system': {
                    'avg_crawl_duration': stats_data.get('avg_crawl_duration', 0.0),
                    'avg_response_time': stats_data.get('avg_response_time', 0.0),
                    'concurrent_crawls': stats_data.get('concurrent_crawls', 0),
                    'queue_size': stats_data.get('queue_size', 0)
                },
                
                # Error tracking (from Python)
                'errors': {
                    'timeout': stats_data.get('timeout_errors', 0),
                    'connection': stats_data.get('connection_errors', 0),
                    'parsing': stats_data.get('parsing_errors', 0),
                    'rate_limit': stats_data.get('rate_limit_hits', 0),
                    'total': stats_data.get('total_errors', 0)
                },
                
                # Recent activity (from Python)
                'recent_activity': {
                    'crawls': stats_data.get('recent_crawls', []),
                    'errors': stats_data.get('recent_errors', []),
                    'top_keywords': stats_data.get('top_performing_keywords', []),
                    'top_competitors': stats_data.get('top_performing_competitors', [])
                },
                
                # Metadata (from Python)
                'metadata': {
                    'crawler_config': stats_data.get('crawler_config', {}),
                    'system_info': stats_data.get('system_info', {})
                }
            }
            
            logger.info(f"Sending crawler stats to Laravel API: {url}")
            logger.debug(f"Stats payload: {json.dumps(payload, indent=2)}")
            
            response = self.session.post(url, json=payload, timeout=10)
            
            if response.status_code == 200:
                result = response.json()
                if result.get('status') == 'success':
                    logger.info("Successfully sent crawler stats to Laravel")
                    logger.debug(f"Laravel response: {result}")
                    return True
                else:
                    logger.error(f"Laravel API returned error: {result}")
                    return False
            else:
                logger.error(f"Failed to send stats to Laravel API. Status: {response.status_code}, Response: {response.text}")
                return False
                
        except requests.exceptions.RequestException as e:
            logger.error(f"Network error sending stats to Laravel: {e}")
            return False
        except Exception as e:
            logger.error(f"Unexpected error sending stats to Laravel: {e}")
            return False
    
    def get_latest_stats(self) -> Optional[Dict[str, Any]]:
        """
        Get latest stats from Laravel API (for verification)
        
        Returns:
            Dict containing latest stats or None if failed
        """
        try:
            url = f"{self.laravel_base_url}/api/v1/crawler-stats/realtime"
            
            response = self.session.get(url, timeout=5)
            
            if response.status_code == 200:
                result = response.json()
                if result.get('status') == 'success':
                    return result.get('data')
                else:
                    logger.error(f"Laravel API returned error: {result}")
                    return None
            else:
                logger.error(f"Failed to get stats from Laravel API. Status: {response.status_code}")
                return None
                
        except Exception as e:
            logger.error(f"Error getting stats from Laravel: {e}")
            return None

# Example usage
if __name__ == "__main__":
    # Example configuration
    laravel_url = "http://localhost:8000"  # Laravel app URL
    api_key = "your-secret-api-key-change-this"
    bearer_token = "your-bearer-token"
    
    # Initialize client
    client = CrawlerStatsClient(laravel_url, api_key, bearer_token)
    
    # Example stats data (what Python crawler would send)
    example_stats = {
        # Captured data
        'captured_today': 150,
        'captured_yesterday': 120,
        'captured_this_week': 800,
        'captured_last_week': 750,
        'captured_this_month': 3200,
        'captured_last_month': 2800,
        'captured_total': 45000,
        
        # Performance
        'total_web_crawls': 5000,
        'successful_web_crawls': 4800,
        'failed_web_crawls': 200,
        'web_crawl_success_rate': 96.0,
        'total_rss_items': 1200,
        'total_rss_matches': 800,
        'rss_match_rate': 66.67,
        'total_continuous_crawls': 2000,
        'continuous_crawl_success_rate': 95.5,
        
        # Usage breakdown
        'web_crawler_usage': 3000,
        'playwright_crawler_usage': 1500,
        'fallback_crawler_usage': 500,
        'rss_crawler_usage': 1200,
        
        # RSS feeds
        'rss_feeds_active': 15,
        'rss_feeds_unstable': 2,
        'rss_feeds_inactive': 1,
        'rss_feeds_total': 18,
        
        # System performance
        'avg_crawl_duration': 2.5,
        'avg_response_time': 150.0,
        'concurrent_crawls': 5,
        'queue_size': 12,
        
        # Errors
        'timeout_errors': 50,
        'connection_errors': 30,
        'parsing_errors': 20,
        'rate_limit_hits': 10,
        'total_errors': 110,
        
        # Recent activity
        'recent_crawls': [
            {'keyword': 'example keyword', 'status': 'completed', 'timestamp': '2025-09-12T10:30:00Z'},
            {'competitor': 'example.com', 'status': 'completed', 'timestamp': '2025-09-12T10:25:00Z'}
        ],
        'recent_errors': [
            {'type': 'timeout', 'url': 'https://example.com', 'timestamp': '2025-09-12T10:20:00Z'}
        ],
        'top_performing_keywords': [
            {'keyword': 'AI technology', 'success_rate': 98.5, 'total_crawls': 150}
        ],
        'top_performing_competitors': [
            {'competitor': 'techcrunch.com', 'success_rate': 95.2, 'total_crawls': 200}
        ],
        
        # Metadata
        'crawler_config': {'max_concurrent': 10, 'timeout': 30},
        'system_info': {'memory_usage': 75.5, 'cpu_usage': 45.2}
    }
    
    # Send stats
    success = client.send_realtime_stats(example_stats)
    print(f"Stats sent successfully: {success}")
    
    # Verify by getting latest stats
    latest_stats = client.get_latest_stats()
    if latest_stats:
        print("Latest stats retrieved successfully")
        print(f"Total keywords: {latest_stats.get('keywords', {}).get('total', 'N/A')}")
        print(f"Captured today: {latest_stats.get('captured', {}).get('today', 'N/A')}")
    else:
        print("Failed to retrieve latest stats")
