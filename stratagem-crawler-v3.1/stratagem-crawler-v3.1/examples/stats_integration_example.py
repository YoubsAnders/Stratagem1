#!/usr/bin/env python3
"""
Stats Integration Example
Shows how to integrate stats collection with existing crawler code
"""

import asyncio
import logging
import time
import uuid
from datetime import datetime

# Import the stats integration
from integrations.crawler_stats_integration import (
    CrawlerExecutionTracker,
    track_crawl_start,
    track_crawl_update,
    track_crawl_complete,
    get_current_crawler_stats
)

# Import the stats sender
from integrations.stats_sender import initialize_stats_sender, start_stats_sender, stop_stats_sender
from core.config import LaravelAPIConfig

logger = logging.getLogger(__name__)

class ExampleCrawler:
    """Example crawler with stats integration"""
    
    def __init__(self):
        self.active_executions = {}
    
    def crawl_keyword(self, keyword_id: str, keyword_phrase: str) -> int:
        """Crawl a keyword with stats tracking"""
        
        # Method 1: Using context manager (recommended)
        with CrawlerExecutionTracker("web", "keyword", keyword_id) as tracker:
            logger.info(f"Crawling keyword: {keyword_phrase}")
            
            # Simulate crawling work
            time.sleep(2)
            
            # Simulate finding results
            results_found = 5
            results_saved = 3
            
            # Update stats during execution
            tracker.update_results(results_found, results_saved)
            tracker.update_performance(memory_usage_mb=150.5, cpu_usage_percent=25.0)
            
            logger.info(f"Keyword crawl completed: {results_saved} results saved")
            return results_saved
    
    def crawl_competitor(self, competitor_id: str, competitor_url: str) -> int:
        """Crawl a competitor with manual stats tracking"""
        
        # Method 2: Manual tracking
        execution_id = track_crawl_start("playwright", "competitor", competitor_id)
        
        try:
            logger.info(f"Crawling competitor: {competitor_url}")
            
            # Simulate crawling work
            time.sleep(3)
            
            # Simulate finding results
            results_found = 8
            results_saved = 6
            
            # Update stats during execution
            track_crawl_update(
                execution_id,
                results_found=results_found,
                results_saved=results_saved,
                memory_usage_mb=200.0,
                cpu_usage_percent=30.0
            )
            
            # Complete successfully
            track_crawl_complete(execution_id, "completed", results_saved=results_saved)
            
            logger.info(f"Competitor crawl completed: {results_saved} results saved")
            return results_saved
            
        except Exception as e:
            # Complete with error
            track_crawl_complete(execution_id, "failed", error_message=str(e))
            logger.error(f"Competitor crawl failed: {e}")
            raise
    
    def crawl_rss_feed(self, feed_id: str, feed_url: str) -> int:
        """Crawl RSS feed with stats tracking"""
        
        with CrawlerExecutionTracker("rss", "feed", feed_id) as tracker:
            logger.info(f"Crawling RSS feed: {feed_url}")
            
            # Simulate RSS crawling
            time.sleep(1)
            
            # Simulate RSS results
            items_found = 15
            items_saved = 12
            
            tracker.update_results(items_found, items_saved)
            tracker.update_performance(memory_usage_mb=100.0, cpu_usage_percent=15.0)
            
            logger.info(f"RSS crawl completed: {items_saved} items saved")
            return items_saved

class ExampleContinuousCrawler:
    """Example continuous crawler with stats integration"""
    
    def __init__(self):
        self.crawler = ExampleCrawler()
        self.is_running = False
    
    async def run_continuous_crawl(self, duration_minutes: int = 5):
        """Run continuous crawling with stats collection"""
        
        self.is_running = True
        start_time = datetime.now()
        end_time = start_time + timedelta(minutes=duration_minutes)
        
        logger.info(f"Starting continuous crawl for {duration_minutes} minutes")
        
        # Example targets to crawl
        keywords = [
            {"id": "keyword-1", "phrase": "AI technology"},
            {"id": "keyword-2", "phrase": "machine learning"},
            {"id": "keyword-3", "phrase": "data science"}
        ]
        
        competitors = [
            {"id": "competitor-1", "url": "https://techcrunch.com"},
            {"id": "competitor-2", "url": "https://venturebeat.com"}
        ]
        
        rss_feeds = [
            {"id": "feed-1", "url": "https://feeds.feedburner.com/techcrunch/startups"},
            {"id": "feed-2", "url": "https://venturebeat.com/feed/"}
        ]
        
        crawl_count = 0
        
        while self.is_running and datetime.now() < end_time:
            try:
                # Crawl a keyword
                if keywords:
                    keyword = keywords[crawl_count % len(keywords)]
                    self.crawler.crawl_keyword(keyword["id"], keyword["phrase"])
                    crawl_count += 1
                
                # Crawl a competitor
                if competitors and crawl_count % 2 == 0:
                    competitor = competitors[crawl_count % len(competitors)]
                    self.crawler.crawl_competitor(competitor["id"], competitor["url"])
                    crawl_count += 1
                
                # Crawl RSS feed
                if rss_feeds and crawl_count % 3 == 0:
                    feed = rss_feeds[crawl_count % len(rss_feeds)]
                    self.crawler.crawl_rss_feed(feed["id"], feed["url"])
                    crawl_count += 1
                
                # Wait before next crawl
                await asyncio.sleep(10)
                
                # Show current stats
                if crawl_count % 5 == 0:
                    stats = get_current_crawler_stats()
                    logger.info(f"Current stats - Captured today: {stats['captured_today']}, "
                              f"Web success rate: {stats['web_crawl_success_rate']:.1f}%")
                
            except Exception as e:
                logger.error(f"Error in continuous crawl: {e}")
                await asyncio.sleep(5)
        
        self.is_running = False
        logger.info(f"Continuous crawl completed. Total crawls: {crawl_count}")
        
        # Show final stats
        final_stats = get_current_crawler_stats()
        logger.info(f"Final stats: {final_stats}")

async def main():
    """Main example function"""
    
    # Initialize stats sender
    config = LaravelAPIConfig(
        base_url="http://localhost:8000",
        bearer_token="your-bearer-token",
        timeout=30,
        max_retries=3,
        retry_delay=1
    )
    
    api_key = "your-secret-api-key"
    
    # Initialize and start stats sender
    stats_sender = initialize_stats_sender(config, api_key)
    await stats_sender.start()
    
    try:
        # Create and run continuous crawler
        continuous_crawler = ExampleContinuousCrawler()
        await continuous_crawler.run_continuous_crawl(duration_minutes=2)
        
    finally:
        # Stop stats sender
        await stats_sender.stop()

if __name__ == "__main__":
    # Run the example
    asyncio.run(main())
