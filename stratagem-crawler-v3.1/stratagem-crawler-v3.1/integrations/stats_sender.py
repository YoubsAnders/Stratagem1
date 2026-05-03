#!/usr/bin/env python3
"""
Stats Sender Service
Automatically sends crawler statistics to Laravel API at regular intervals
"""

import asyncio
import logging
from datetime import datetime, timedelta
from typing import Dict, Any, Optional
import aiohttp

from core.stats_collector import stats_collector, get_crawler_stats
from core.config import LaravelAPIConfig

logger = logging.getLogger(__name__)

class StatsSenderService:
    """Service for sending crawler stats to Laravel API"""
    
    def __init__(self, config: LaravelAPIConfig):
        self.config = config
        self.session: Optional[aiohttp.ClientSession] = None
        self.is_running = False
        self.send_interval = 60  # Send stats every 60 seconds
        self.last_send_time = None
        
        # Headers for Laravel API
        self.headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': f'Bearer {self.config.bearer_token}'
        }
    
    async def start(self):
        """Start the stats sender service"""
        if self.is_running:
            logger.warning("Stats sender service is already running")
            return
        
        self.is_running = True
        logger.info("Starting stats sender service")
        
        # Initialize HTTP session
        timeout = aiohttp.ClientTimeout(total=self.config.timeout)
        self.session = aiohttp.ClientSession(
            timeout=timeout,
            headers=self.headers
        )
        
        # Start the background task
        asyncio.create_task(self._stats_sender_loop())
    
    async def stop(self):
        """Stop the stats sender service"""
        if not self.is_running:
            return
        
        self.is_running = False
        logger.info("Stopping stats sender service")
        
        if self.session:
            await self.session.close()
            self.session = None
    
    async def _stats_sender_loop(self):
        """Background loop for sending stats"""
        while self.is_running:
            try:
                await self._send_stats_to_laravel()
                await asyncio.sleep(self.send_interval)
            except Exception as e:
                logger.error(f"Error in stats sender loop: {e}")
                await asyncio.sleep(30)  # Wait 30 seconds before retrying
    
    async def _send_stats_to_laravel(self):
        """Send current stats to Laravel API"""
        try:
            if not self.session:
                logger.error("HTTP session not initialized")
                return
            
            # Get current stats
            stats_data = get_crawler_stats()
            
            # Prepare the payload for Laravel API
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
            
            # Send to Laravel API
            url = f"{self.config.base_url.rstrip('/')}/crawler-stats/realtime"
            
            logger.debug(f"Sending stats to Laravel API: {url}")
            logger.debug(f"Stats payload: {payload}")
            
            async with self.session.post(url, json=payload) as response:
                if response.status == 200:
                    result = await response.json()
                    if result.get('status') == 'success':
                        self.last_send_time = datetime.now()
                        logger.info("Successfully sent crawler stats to Laravel")
                        logger.debug(f"Laravel response: {result}")
                    else:
                        logger.error(f"Laravel API returned error: {result}")
                else:
                    response_text = await response.text()
                    logger.error(f"Failed to send stats to Laravel API. Status: {response.status}, Response: {response_text}")
                    
        except Exception as e:
            logger.error(f"Error sending stats to Laravel: {e}")
    
    async def send_stats_now(self) -> bool:
        """Send stats immediately (for testing or manual triggers)"""
        try:
            await self._send_stats_to_laravel()
            return True
        except Exception as e:
            logger.error(f"Failed to send stats immediately: {e}")
            return False
    
    def get_last_send_time(self) -> Optional[datetime]:
        """Get the last time stats were sent"""
        return self.last_send_time
    
    def is_healthy(self) -> bool:
        """Check if the service is healthy"""
        if not self.is_running:
            return False
        
        if not self.last_send_time:
            return True  # Haven't sent yet, but service is running
        
        # Check if last send was within reasonable time (2x interval)
        time_since_last_send = datetime.now() - self.last_send_time
        return time_since_last_send.total_seconds() < (self.send_interval * 2)

# Global stats sender instance
stats_sender: Optional[StatsSenderService] = None

def initialize_stats_sender(config: LaravelAPIConfig) -> StatsSenderService:
    """Initialize the global stats sender service"""
    global stats_sender
    stats_sender = StatsSenderService(config)
    return stats_sender

async def start_stats_sender():
    """Start the global stats sender service"""
    global stats_sender
    if stats_sender:
        await stats_sender.start()

async def stop_stats_sender():
    """Stop the global stats sender service"""
    global stats_sender
    if stats_sender:
        await stats_sender.stop()

# Convenience functions for integration
async def send_stats_immediately() -> bool:
    """Send stats immediately"""
    global stats_sender
    if stats_sender:
        return await stats_sender.send_stats_now()
    return False

def is_stats_sender_healthy() -> bool:
    """Check if stats sender is healthy"""
    global stats_sender
    return stats_sender.is_healthy() if stats_sender else False

# Example usage
if __name__ == "__main__":
    import sys
    import os
    
    # Add project root to path
    sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
    
    from core.config import LaravelAPIConfig
    
    async def main():
        # Example configuration
        config = LaravelAPIConfig(
            base_url="http://localhost:8000",
            bearer_token="your-bearer-token",
            timeout=30,
            max_retries=3,
            retry_delay=1
        )
        
        api_key = "your-secret-api-key"
        
        # Initialize and start stats sender
        sender = initialize_stats_sender(config, api_key)
        await sender.start()
        
        try:
            # Run for a while
            await asyncio.sleep(300)  # Run for 5 minutes
        finally:
            await sender.stop()
    
    # Run the example
    asyncio.run(main())
