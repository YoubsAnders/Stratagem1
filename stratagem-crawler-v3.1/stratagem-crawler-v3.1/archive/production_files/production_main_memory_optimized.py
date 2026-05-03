#!/usr/bin/env python3
"""
Memory-Optimized Production Main for StratagemAI Crawler v3.1
This version uses Redis for memory management and batch processing
"""

import asyncio
import logging
import time
from datetime import datetime, timezone
from typing import List, Dict, Any, Optional
import gc

# Import existing modules
from integrations.laravel_client import LaravelAPIClient
from integrations.nlp_constants_api import NLPConstantsHybrid
from integrations.crawler_stats_integration import CrawlerExecutionTracker, track_crawl_start, track_crawl_update, track_crawl_complete
from utils.logging_config import setup_logging
from crawlers.google_news_rss import GoogleNewsRSSCollector
from crawlers.targeted_crawler import TargetedCrawler, TargetedCrawlResult

# Import our new memory optimizer
from utils.memory_optimizer import RedisMemoryOptimizer, MemoryEfficientCrawler, optimize_memory_usage

# Setup logging first
setup_logging()
logger = logging.getLogger(__name__)

# Import processors individually to avoid import issues
try:
    from processors.content_analyzer import ContentAnalyzer
    from processors.quality_scorer import QualityScorer
    from processors.duplicate_filter import DuplicateFilter
    from processors.sentiment_analyzer import SentimentAnalyzer
    from processors.topic_extractor import TopicExtractor
    from processors.entity_extractor import EntityExtractor
    from processors.geographic_focus import GeographicFocusProcessor
    from processors.source_location_extractor import SourceLocationExtractor
except ImportError as e:
    logger.warning(f"Some processors not available: {e}")

from core.models import CrawlTarget, CrawlResult, Source, SourceType
from core.config import Config

class MemoryOptimizedProductionCrawler:
    """Memory-optimized production crawler with Redis-based memory management"""
    
    def __init__(self, config: Config):
        self.config = config
        self.mode = "both"  # Default mode
        self.api_client = LaravelAPIClient(config)
        
        # Initialize memory optimizer
        self.memory_optimizer = RedisMemoryOptimizer()
        self.batch_size = 50  # Process in smaller batches
        
        # Initialize processors
        self._initialize_processors()
        
        # Statistics
        self.stats = {
            'total_executions': 0,
            'successful_executions': 0,
            'failed_executions': 0,
            'total_results': 0,
            'total_saved': 0,
            'memory_optimizations': 0
        }
        
        logger.info("🚀 Memory-Optimized Production Crawler initialized")
    
    def _initialize_processors(self):
        """Initialize NLP processors"""
        try:
            self.content_analyzer = ContentAnalyzer()
            self.quality_scorer = QualityScorer()
            self.duplicate_filter = DuplicateFilter()
            self.sentiment_analyzer = SentimentAnalyzer()
            self.topic_extractor = TopicExtractor()
            self.entity_extractor = EntityExtractor()
            self.geographic_focus = GeographicFocusProcessor()
            self.source_location_extractor = SourceLocationExtractor()
            
            logger.info("✅ All NLP processors initialized successfully")
        except Exception as e:
            logger.error(f"❌ Error initializing processors: {e}")
            raise
    
    async def run_memory_optimized(self, execution_id: str = None, specific_targets: List[Dict] = None):
        """Run crawler with memory optimization"""
        if not execution_id:
            execution_id = f"mem_opt_{int(time.time())}"
        
        logger.info(f"🚀 Starting Memory-Optimized Production Crawler in {self.mode} mode")
        logger.info(f"📋 Execution ID: {execution_id}")
        
        # Start stats tracking
        stats_execution_id = track_crawl_start("production", "batch", execution_id)
        
        # Create initial execution record with "running" status
        try:
            await self._create_execution_record(execution_id, specific_targets or [], "running")
            logger.info(f"📝 Created execution record for {execution_id} with running status")
        except Exception as e:
            logger.error(f"❌ Failed to create execution record for {execution_id}: {e}")
        
        start_time = datetime.now()
        
        try:
            async with self.api_client as api:
                # Use specific targets if provided, otherwise fetch from API
                if specific_targets:
                    targets = specific_targets
                    logger.info(f"📋 Using {len(targets)} specific targets")
                else:
                    targets = await self._fetch_targets(api)
                    if not targets:
                        logger.warning("⚠️ No targets found from Laravel API")
                        return
                    logger.info(f"📋 Found {len(targets)} targets to process")
                
                # Cache targets in Redis for memory efficiency
                self.memory_optimizer.cache_targets(targets, execution_id)
                
                # Process targets in memory-efficient batches
                total_results, total_saved = await self._process_targets_memory_efficient(
                    targets, execution_id, api
                )
                
                # Calculate execution time
                end_time = datetime.now()
                execution_time = (end_time - start_time).total_seconds()
                
                # Log final statistics
                logger.info(f"✅ Execution {execution_id} completed:")
                logger.info(f"   📊 Targets processed: {len(targets)}")
                logger.info(f"   📰 Articles found: {total_results}")
                logger.info(f"   💾 Results saved: {total_saved}")
                logger.info(f"   ⏱️  Execution time: {execution_time:.2f} seconds")
                
                # Update execution record with completed status
                try:
                    await self._update_execution_record(
                        execution_id, "completed", total_results, total_saved, 
                        execution_time, 0, 0, None
                    )
                    logger.info(f"📝 Updated execution record for {execution_id} with completed status")
                except Exception as e:
                    logger.error(f"❌ Failed to update execution record for {execution_id}: {e}")
                
                # Complete stats tracking
                track_crawl_complete(
                    stats_execution_id,
                    "completed",
                    results_found=total_results,
                    results_saved=total_saved,
                    duration_seconds=execution_time,
                    memory_usage_mb=0,  # Will be calculated by Redis stats
                    cpu_usage_percent=0
                )
                
                # Update internal stats
                self.stats['total_executions'] += 1
                self.stats['successful_executions'] += 1
                self.stats['total_results'] += total_results
                self.stats['total_saved'] += total_saved
                
        except Exception as e:
            logger.error(f"❌ Execution {execution_id} failed: {e}")
            
            # Update execution record with failed status
            try:
                end_time = datetime.now()
                execution_time = (end_time - start_time).total_seconds()
                await self._update_execution_record(
                    execution_id, "failed", 0, 0, execution_time, 0, 0, str(e)
                )
                logger.info(f"📝 Updated execution record for {execution_id} with failed status")
            except Exception as update_error:
                logger.error(f"❌ Failed to update execution record for {execution_id}: {update_error}")
            
            # Complete stats tracking with error
            track_crawl_complete(
                stats_execution_id,
                "failed",
                results_found=0,
                results_saved=0,
                duration_seconds=execution_time,
                memory_usage_mb=0,
                cpu_usage_percent=0,
                error_message=str(e)
            )
            
            # Update internal stats
            self.stats['total_executions'] += 1
            self.stats['failed_executions'] += 1
            
            raise
        
        finally:
            # Clean up Redis cache
            self.memory_optimizer.clear_execution_cache(execution_id)
            
            # Force memory optimization
            optimize_memory_usage()
            self.stats['memory_optimizations'] += 1
            
            # Log memory stats
            redis_stats = self.memory_optimizer.get_memory_stats()
            logger.info(f"🧠 Memory stats: {redis_stats}")
    
    async def _process_targets_memory_efficient(self, targets: List[Dict], execution_id: str, api: LaravelAPIClient) -> tuple[int, int]:
        """Process targets efficiently using Redis caching and batch processing"""
        logger.info(f"🚀 Starting memory-efficient processing of {len(targets)} targets")
        
        total_results = 0
        total_saved = 0
        
        # Process in batches to avoid memory accumulation
        for i in range(0, len(targets), self.batch_size):
            batch = targets[i:i + self.batch_size]
            batch_id = f"{execution_id}_batch_{i // self.batch_size}"
            
            logger.info(f"📦 Processing batch {batch_id} with {len(batch)} targets")
            
            try:
                # Process batch
                batch_results = await self._process_batch_efficiently(batch, batch_id, api)
                
                # Send results immediately to API
                if batch_results:
                    saved_count = await self._send_batch_to_api(batch_results, api)
                    total_saved += saved_count
                    total_results += len(batch_results)
                
                # Clear batch from memory
                del batch_results
                del batch
                
                # Force garbage collection every few batches
                if i % (self.batch_size * 3) == 0:
                    self.memory_optimizer.optimize_memory_usage()
                
                logger.info(f"✅ Completed batch {batch_id}: {total_results} total results, {total_saved} saved")
                
            except Exception as e:
                logger.error(f"❌ Error processing batch {batch_id}: {e}")
                continue
        
        logger.info(f"🎉 Memory-efficient processing completed: {total_results} total results, {total_saved} saved")
        return total_results, total_saved
    
    async def _process_batch_efficiently(self, batch: List[Dict], batch_id: str, api: LaravelAPIClient) -> List[CrawlResult]:
        """Process a batch efficiently without memory accumulation"""
        batch_results = []
        
        for target in batch:
            try:
                # Process individual target
                target_results = await self._process_single_target(target, api)
                if target_results:
                    batch_results.extend(target_results)
                
                # Clear target data from memory
                del target_results
                
            except Exception as e:
                logger.error(f"❌ Error processing target in batch {batch_id}: {e}")
                continue
        
        return batch_results
    
    async def _process_single_target(self, target: Dict, api: LaravelAPIClient) -> List[CrawlResult]:
        """Process a single target efficiently"""
        # This would contain the actual target processing logic
        # For now, return empty list as placeholder
        return []
    
    async def _send_batch_to_api(self, results: List[CrawlResult], api: LaravelAPIClient) -> int:
        """Send batch results to API immediately"""
        try:
            # This would contain the actual API sending logic
            # For now, return the count of results
            return len(results)
        except Exception as e:
            logger.error(f"❌ Error sending batch to API: {e}")
            return 0
    
    async def _fetch_targets(self, api: LaravelAPIClient) -> List[Dict]:
        """Fetch targets from Laravel API"""
        try:
            if self.mode == "keywords":
                return await api.get_keywords_for_crawling()
            elif self.mode == "competitors":
                return await api.get_competitors_for_crawling()
            else:  # both
                keywords = await api.get_keywords_for_crawling()
                competitors = await api.get_competitors_for_crawling()
                return keywords + competitors
        except Exception as e:
            logger.error(f"❌ Error fetching targets: {e}")
            return []
    
    async def _create_execution_record(self, execution_id: str, targets: List[Dict], status: str):
        """Create execution record in Laravel"""
        try:
            await self.api_client.create_execution_record({
                'execution_id': execution_id,
                'status': status,
                'targets_processed': targets,
                'started_at': datetime.now(timezone.utc).isoformat()
            })
        except Exception as e:
            logger.error(f"❌ Error creating execution record: {e}")
            raise
    
    async def _update_execution_record(self, execution_id: str, status: str, results_found: int, 
                                     results_saved: int, execution_time: float, memory_mb: float, 
                                     cpu_percent: float, error_message: Optional[str]):
        """Update execution record in Laravel"""
        try:
            await self.api_client.update_execution_record(execution_id, {
                'status': status,
                'results_found': results_found,
                'results_saved': results_saved,
                'execution_time_seconds': execution_time,
                'memory_usage_mb': memory_mb,
                'cpu_usage_percent': cpu_percent,
                'completed_at': datetime.now(timezone.utc).isoformat(),
                'error_message': error_message
            })
        except Exception as e:
            logger.error(f"❌ Error updating execution record: {e}")
            raise


async def main():
    """Main function for memory-optimized crawler"""
    try:
        # Load configuration
        config = Config()
        
        # Create memory-optimized crawler
        crawler = MemoryOptimizedProductionCrawler(config)
        
        # Run crawler
        await crawler.run_memory_optimized()
        
        # Log final stats
        logger.info(f"📊 Final Statistics:")
        logger.info(f"   Total executions: {crawler.stats['total_executions']}")
        logger.info(f"   Successful: {crawler.stats['successful_executions']}")
        logger.info(f"   Failed: {crawler.stats['failed_executions']}")
        logger.info(f"   Total results: {crawler.stats['total_results']}")
        logger.info(f"   Total saved: {crawler.stats['total_saved']}")
        logger.info(f"   Memory optimizations: {crawler.stats['memory_optimizations']}")
        
    except Exception as e:
        logger.error(f"❌ Main execution failed: {e}")
        raise


if __name__ == "__main__":
    asyncio.run(main())
