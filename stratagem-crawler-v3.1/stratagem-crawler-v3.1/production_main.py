#!/usr/bin/env python3
"""
Production Main Crawler with News Aggregation Integration
This script runs the complete flow:
1. Fetch keywords and competitors from Laravel API
2. Use news aggregation + targeted crawling
3. Send results back to Laravel API
"""
import asyncio
import logging
import argparse
import json
import math
from datetime import datetime, timezone
from typing import List, Dict, Any, Optional
from urllib.parse import urlparse
from core.config import Config
from core.models import Source, Keyword, Competitor, CrawlTarget, CrawlResult, SourceType, CrawlStatus, ContentType, SentimentType
from integrations.laravel_client import LaravelAPIClient
from integrations.nlp_constants_api import NLPConstantsHybrid
from integrations.crawler_stats_integration import CrawlerExecutionTracker, track_crawl_start, track_crawl_update, track_crawl_complete
from utils.logging_config import setup_logging
from utils.system_cooldown import SystemCooldownManager
# ContentFreshnessProcessor removed - freshness filtering now handled at RSS level
from crawlers.news_sources.enhanced_news_collector import EnhancedNewsCollector
# from crawlers.multi_source_news_collector import MultiSourceNewsCollector  # File deleted
from crawlers.targeted_crawler import TargetedCrawler, TargetedCrawlResult
from processors.rss_reprocessor import RSSReprocessor
from crawlers.competitor_social_media_crawler import CompetitorSocialMediaCrawler
from crawlers.social_media_crawler import SocialMediaCrawler
from utils.anti_ban import AntiBanManager
from utils.memory_optimizer import RedisMemoryOptimizer
import sys
sys.stdout.reconfigure(encoding='utf-8')
# Setup logging first
setup_logging("DEBUG")
logger = logging.getLogger(__name__)
# Import duplicate filter first - this is MANDATORY
try:
    from processors.duplicate_filter import DuplicateFilter
except ImportError as e:
    logger.critical(f"❌ CRITICAL: DuplicateFilter could not be imported: {e}")
    logger.critical("❌ Cannot proceed without duplicate filtering - this is a system requirement")
    raise RuntimeError(f"DuplicateFilter import failed: {e}") from e
# Import other processors individually to avoid import issues
try:
    from processors.content_analyzer import ContentAnalyzer
    from processors.quality_scorer import QualityScorer
    from processors.sentiment_analyzer import SentimentAnalyzer
    from processors.topic_extractor import TopicExtractor
    from processors.entity_extractor import EntityExtractor
    from processors.geographic_focus import GeographicFocusProcessor
    from processors.source_location_extractor import SourceLocationExtractor
except ImportError as e:
    logger.warning(f"Some optional processors could not be imported: {e}")
    # Set to None for now
    ContentAnalyzer = None
    QualityScorer = None
    SentimentAnalyzer = None
    TopicExtractor = None
    EntityExtractor = None
    GeographicFocusProcessor = None
    SourceLocationExtractor = None


class ProductionNewsCrawler:
    """Production crawler with Laravel API integration"""
    def __init__(self, config_path: str = "config.yaml", mode: str = 'both', config_source: str = 'laravel', laravel_url: str = None, laravel_token: str = None, limit: Optional[int] = None):
        # Load configuration based on source preference
        if config_source == 'laravel':
            try:
                self.config = Config.from_laravel_api_sync(api_base_url=laravel_url, bearer_token=laravel_token)
                logger.info("Configuration loaded from Laravel API")
            except Exception as e:
                logger.warning(f"Failed to load config from Laravel API: {e}. Falling back to YAML.")
                self.config = Config.from_yaml(config_path)
        else:
            self.config = Config.from_yaml(config_path)
            logger.info("Configuration loaded from YAML")
        self.config.validate()
        self.mode = mode  # 'keywords', 'competitors', 'both'
        self.limit = limit  # Limit number of targets to process
        # Initialize components
        self.api_client = LaravelAPIClient(self.config.laravel_api)
        # Initialize enhanced news collector with config object and Laravel client for RSS duplicate checking
        self.news_resolver = EnhancedNewsCollector(news_sources_config=self.config, laravel_client=self.api_client)
        # self.multi_source_collector = MultiSourceNewsCollector(max_entries_per_source=10)  # File deleted
        # Initialize anti-ban manager first
        self.anti_ban_manager = AntiBanManager(self.config)
        # Initialize system cooldown manager
        self.system_cooldown = SystemCooldownManager(self.config.system_cooldown)
        # Initialize Redis memory optimizer
        try:
            self.memory_optimizer = RedisMemoryOptimizer(self.config.redis)
            logger.info("✅ Redis Memory Optimizer initialized successfully")
        except Exception as e:
            logger.warning(f"⚠️ Redis Memory Optimizer initialization failed: {e}. Continuing without Redis.")
            self.memory_optimizer = None
        # Initialize targeted crawler with required arguments
        self.targeted_crawler = TargetedCrawler(
            crawler_config=self.config,  # Pass the full config so crawlers can access config.crawler
            anti_ban_manager=self.anti_ban_manager,
            use_nlp_api=True, 
            max_concurrent=5,
            memory_optimizer=self.memory_optimizer
        )
        # Initialize social media crawlers
        self.social_media_crawler = CompetitorSocialMediaCrawler(self.config, self.anti_ban_manager)
        self.general_social_media_crawler = SocialMediaCrawler(self.config, self.anti_ban_manager)
        # Initialize NLP pipeline processors (only if available)
        self.content_analyzer = ContentAnalyzer(self.config) if ContentAnalyzer is not None else None
        self.quality_scorer = QualityScorer(self.config) if QualityScorer is not None else None
        self.duplicate_filter = DuplicateFilter(self.config, self.api_client, use_api=True) 
        self.sentiment_analyzer = SentimentAnalyzer(self.config) if SentimentAnalyzer is not None else None
        self.topic_extractor = TopicExtractor(self.config) if TopicExtractor is not None else None
        self.entity_extractor = EntityExtractor(self.config) if EntityExtractor is not None else None
        self.geographic_processor = GeographicFocusProcessor(self.config) if GeographicFocusProcessor is not None else None
        self.source_location_extractor = SourceLocationExtractor(self.config) if SourceLocationExtractor is not None else None
        
        # Initialize RSS reprocessor with pipeline components (after pipeline components are initialized)
        self.rss_reprocessor = RSSReprocessor(
            api_client=self.api_client,
            targeted_crawler=self.targeted_crawler,
            content_analyzer=self.content_analyzer,
            quality_scorer=self.quality_scorer,
            sentiment_analyzer=self.sentiment_analyzer,
            topic_extractor=self.topic_extractor,
            entity_extractor=self.entity_extractor,
            geographic_processor=self.geographic_processor,
            source_location_extractor=self.source_location_extractor,
            duplicate_filter=self.duplicate_filter
        )
        # ContentFreshnessProcessor removed - freshness filtering now handled at RSS level
        # Log which processors are available
        available_processors = []
        if self.content_analyzer: available_processors.append("ContentAnalyzer")
        if self.quality_scorer: available_processors.append("QualityScorer")
        if self.duplicate_filter: available_processors.append("DuplicateFilter")
        if self.sentiment_analyzer: available_processors.append("SentimentAnalyzer")
        if self.topic_extractor: available_processors.append("TopicExtractor")
        if self.entity_extractor: available_processors.append("EntityExtractor")
        if self.geographic_processor: available_processors.append("GeographicFocusProcessor")
        if self.source_location_extractor: available_processors.append("SourceLocationExtractor")
        logger.info(f"🧠 Available NLP processors: {', '.join(available_processors) if available_processors else 'None'}")
        # Enhanced Statistics with detailed filtering breakdown
        self.stats = {
            'keywords_processed': 0,
            'competitors_processed': 0,
            'articles_found': 0,
            'urls_crawled': 0,
            'results_saved': 0,
            'api_errors': 0,
            'start_time': None,
            'end_time': None,
            'filtering_stats': {
                'rss_freshness_filtered': 0,
                'rss_duplicates_found': 0,  # NEW: RSS-level duplicates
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
                'rss_entries_stored': 0,  # NEW: RSS entries stored in DB
                'rss_new_entries': 0,     # NEW: New RSS entries (not duplicates)
                'urls_resolved': 0,
                'crawl_attempts': 0,
                'crawl_successes': 0,
                'crawl_failures': 0,
                'nlp_processing_time_ms': 0,
                'api_call_time_ms': 0
            }
        }

    async def run(self):
        """Main execution method"""
        logger.info(f"🚀 Starting Production News Crawler in {self.mode} mode")
        if self.limit:
            logger.info(f"📊 Processing limit: {self.limit} targets per type")
        # Check system cooldown before starting
        if self.system_cooldown.should_skip_cycle():
            status = self.system_cooldown.get_cooldown_status()
            logger.warning(f"🛑 SYSTEM COOLDOWN ACTIVE - Skipping crawl cycle")
            logger.warning(f"   Reason: {status['cooldown_reason']}")
            logger.warning(f"   Remaining: {status['remaining_hours']:.1f} hours")
            logger.warning(f"   Service will resume at: {datetime.fromtimestamp(status['cooldown_end_time']).strftime('%Y-%m-%d %H:%M:%S')}")
            return
        # Record cycle start
        self.system_cooldown.record_cycle_start()
        self.system_cooldown.log_status()
        try:
            async with self.api_client as api:
                # Fetch targets from Laravel API
                targets = await self._fetch_targets(api, limit=self.limit)
                if not targets:
                    logger.warning("No targets found from Laravel API")
                    return
                logger.info(f"📋 Found {len(targets)} targets to process")
                # Cache targets in Redis for memory efficiency
                if self.memory_optimizer:
                    try:
                        cache_key = f"targets_{datetime.now().strftime('%Y%m%d_%H')}"
                        await asyncio.get_event_loop().run_in_executor(
                            None, self.memory_optimizer.cache_targets, cache_key, targets
                        )
                        logger.info(f"📦 Cached {len(targets)} targets in Redis")
                    except Exception as e:
                        logger.warning(f"⚠️ Failed to cache targets in Redis: {e}")
                # Process each target
                all_results = []
                for target in targets:
                    try:
                        # Get raw crawl results
                        raw_results = await self._process_target(api, target)
                        # Process through NLP pipeline
                        processed_results = await self._process_through_pipeline(raw_results, target)
                        all_results.extend(processed_results)
                    except Exception as e:
                        target_name = f"News Search for {target.keywords[0].phrase if target.keywords else 'Unknown'}"
                        logger.error(f"Error processing target {target_name}: {e}")
                        self.stats['api_errors'] += 1
                        continue
                # Cache results in Redis for backup/analysis
                if self.memory_optimizer and all_results:
                    try:
                        batch_key = f"results_{datetime.now().strftime('%Y%m%d_%H%M')}"
                        await asyncio.get_event_loop().run_in_executor(
                            None, self.memory_optimizer.cache_results_batch, batch_key, all_results
                        )
                        logger.info(f"📦 Cached {len(all_results)} results in Redis")
                    except Exception as e:
                        logger.warning(f"⚠️ Failed to cache results in Redis: {e}")
                # Send results back to Laravel API
                if all_results:
                    await self._send_results_to_api(api, all_results)
                    
                    # Update RSS entry statuses for all processed results
                    logger.info(f"📤 Updating RSS entry statuses for {len(all_results)} processed results...")
                    await self._update_rss_entry_statuses_after_processing(api, all_results, "batch_processing")
                # Log final statistics with Redis memory stats
                self._log_statistics()
                # Clean up Redis cache (optional - keep data for analysis)
                if self.memory_optimizer:
                    try:
                        # Only clean up old cache entries, keep recent ones
                        await asyncio.get_event_loop().run_in_executor(
                            None, self.memory_optimizer.clear_cache, "targets_*"
                        )
                        logger.info("🧹 Cleaned up old Redis cache entries")
                    except Exception as e:
                        logger.warning(f"⚠️ Redis cleanup warning: {e}")
                # Record successful cycle
                self.system_cooldown.record_cycle_success()
                logger.info("✅ Crawling cycle completed successfully")
        except Exception as e:
            logger.error(f"Fatal error in production crawler: {e}")
            # Record failed cycle
            self.system_cooldown.record_cycle_failure(f"Fatal error: {str(e)}")
            raise

    async def run_with_execution_tracking(self, execution_id: str, specific_targets: Optional[List[Dict]] = None) -> Dict[str, Any]:
        """Run crawler with execution tracking for continuous crawler service"""
        logger.info(f"🎯 Starting execution {execution_id} with tracking")
        # Check system cooldown before starting
        if self.system_cooldown.should_skip_cycle():
            status = self.system_cooldown.get_cooldown_status()
            logger.warning(f"🛑 SYSTEM COOLDOWN ACTIVE - Skipping execution {execution_id}")
            logger.warning(f"   Reason: {status['cooldown_reason']}")
            logger.warning(f"   Remaining: {status['remaining_hours']:.1f} hours")
            return {
                'execution_id': execution_id,
                'status': 'skipped',
                'reason': 'system_cooldown_active',
                'cooldown_reason': status['cooldown_reason'],
                'cooldown_remaining_hours': status['remaining_hours'],
                'total_articles_found': 0,
                'total_results_saved': 0,
                'total_runtime_seconds': 0,
                'targets_processed': 0
            }
        # Record cycle start
        self.system_cooldown.record_cycle_start()
        self.system_cooldown.log_status()
        start_time = datetime.now()
        targets_processed = 0
        # Start stats tracking for production crawler execution
        stats_execution_id = track_crawl_start("production", "batch", execution_id)
        try:
            async with self.api_client as api:
                # Use specific targets if provided, otherwise fetch from API
                if specific_targets:
                    targets = await self._create_targets_from_specific(specific_targets)
                else:
                    targets = await self._fetch_targets(api, limit=self.limit)
                if not targets:
                    logger.warning(f"No targets found for execution {execution_id}")
                    return {
                        'execution_id': execution_id,
                        'status': 'completed',
                        'total_articles_found': 0,
                        'total_results_saved': 0,
                        'total_runtime_seconds': 0,
                        'targets_processed': 0
                    }
                logger.info(f"📋 Processing {len(targets)} targets for execution {execution_id}")
                # Process each target
                all_results = []
                for target in targets:
                    try:
                        # Get raw crawl results
                        raw_results = await self._process_target(api, target)
                        # Process through NLP pipeline
                        processed_results = await self._process_through_pipeline(raw_results, target)
                        all_results.extend(processed_results)
                        targets_processed += 1
                    except Exception as e:
                        target_name = f"News Search for {target.keywords[0].phrase if target.keywords else 'Unknown'}"
                        logger.error(f"Error processing target {target_name} in execution {execution_id}: {e}")
                        self.stats['api_errors'] += 1
                        continue
                # Send results back to Laravel API
                results_saved = 0
                if all_results:
                    results_saved = await self._send_results_to_api(api, all_results)
                # Calculate execution time
                end_time = datetime.now()
                execution_time = (end_time - start_time).total_seconds()
                # Log execution statistics
                logger.info(f"✅ Execution {execution_id} completed:")
                logger.info(f"   📊 Targets processed: {targets_processed}")
                logger.info(f"   📰 Articles found: {len(all_results)}")
                logger.info(f"   💾 Results saved: {results_saved}")
                logger.info(f"   ⏱️  Execution time: {execution_time:.2f} seconds")
                # Complete stats tracking
                track_crawl_complete(
                    stats_execution_id,
                    "completed",
                    results_found=len(all_results),
                    results_saved=results_saved,
                    duration_seconds=execution_time,
                    memory_usage_mb=0,  # Could be calculated if needed
                    cpu_usage_percent=0  # Could be calculated if needed
                )
                # Record successful cycle
                self.system_cooldown.record_cycle_success()
                return {
                    'execution_id': execution_id,
                    'status': 'completed',
                    'total_articles_found': len(all_results),
                    'total_results_saved': results_saved,
                    'total_runtime_seconds': execution_time,
                    'targets_processed': targets_processed
                }
        except Exception as e:
            logger.error(f"💥 Fatal error in execution {execution_id}: {e}")
            self.stats['fatal_errors'] += 1
            end_time = datetime.now()
            execution_time = (end_time - start_time).total_seconds()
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
            # Record failed cycle
            self.system_cooldown.record_cycle_failure(f"Fatal error in execution {execution_id}: {str(e)}")
            return {
                'execution_id': execution_id,
                'status': 'failed',
                'total_articles_found': 0,
                'total_results_saved': 0,
                'total_runtime_seconds': execution_time,
                'targets_processed': targets_processed,
                'error': str(e)
            }

    async def run_rss_reprocessing(self, 
                                  execution_id: str,
                                  status_filter: str = 'pending',
                                  limit: int = 100,
                                  include_failed: bool = False) -> Dict[str, Any]:
        """
        Run RSS reprocessing using the dedicated RSSReprocessor module
        Args:
            execution_id: Execution ID for tracking
            status_filter: Status of entries to reprocess
            limit: Maximum number of entries to process
            include_failed: Whether to include failed entries
        Returns:
            Dictionary with processing results
        """
        logger.info(f"🔄 Starting RSS reprocessing execution {execution_id}")
        try:
            result = await self.rss_reprocessor.run_reprocessing(
                status_filter=status_filter,
                limit=limit,
                include_failed=include_failed
            )
            # Add execution ID to result
            result['execution_id'] = execution_id
            return result
        except Exception as e:
            logger.error(f"💥 Fatal error in RSS reprocessing execution {execution_id}: {e}")
            return {
                'execution_id': execution_id,
                'status': 'failed',
                'error': str(e),
                'entries_fetched': 0,
                'entries_processed': 0,
                'execution_time_seconds': 0
            }

    async def _create_targets_from_specific(self, specific_targets: List[Dict]) -> List[CrawlTarget]:
        """Create CrawlTarget objects from specific targets using Laravel API"""
        targets = []
        # Separate keywords and competitors
        keyword_ids = []
        competitor_ids = []
        for target_data in specific_targets:
            target_type = target_data.get('type')
            target_id = target_data.get('id')
            if target_type == 'keyword':
                keyword_ids.append(target_id)
            elif target_type == 'competitor':
                competitor_ids.append(target_id)
        # Fetch keywords from Laravel API
        if keyword_ids:
            logger.info(f"🔍 Fetching {len(keyword_ids)} specific keywords from Laravel API")
            keywords_data = await self.api_client.get_specific_keywords(keyword_ids)
            for keyword_data in keywords_data:
                keyword = Keyword(
                    id=keyword_data['id'],
                    phrase=keyword_data['phrase'],
                    phrase_en=keyword_data.get('phrase_en'),
                    phrase_fr=keyword_data.get('phrase_fr'),
                    primary_language_code=keyword_data.get('primary_language_code', 'fr'),
                    primary_country_code=keyword_data.get('primary_country_code', 'CM'),
                    crawl_priority=keyword_data.get('priority', 1),
                    language_codes=keyword_data.get('language_codes', ['fr']),
                    country_codes=keyword_data.get('country_codes', ['CM'])
                )
                
                # STEP 1: Always create the default NEWS target (existing behavior - backward compatibility)
                news_source = Source(
                    name=f"News Search for {keyword.phrase}",
                    type=SourceType.NEWS,
                    is_active=True
                )
                news_target = CrawlTarget(
                    source=news_source,
                    keywords=[keyword],
                    competitors=[],
                    priority=keyword.crawl_priority
                )
                targets.append(news_target)
                
                # STEP 2: ADDITIONALLY check for social media sources from Laravel
                social_media_sources = self._get_social_media_sources_for_item(keyword)
                if social_media_sources:
                    logger.info(f"✅ Found {len(social_media_sources)} social media source(s) for keyword '{keyword.phrase}'")
                    for social_source in social_media_sources:
                        if not social_source.is_active:
                            logger.debug(f"Skipping inactive social media source '{social_source.name}'")
                            continue
                        
                        # Create ADDITIONAL target for social media
                        social_target = CrawlTarget(
                            source=social_source,
                            keywords=[keyword],
                            competitors=[],
                            priority=keyword.crawl_priority
                        )
                        targets.append(social_target)
                        logger.info(f"🎯 Added social media target: '{social_source.name}' ({social_source.type.value}) for keyword '{keyword.phrase}'")
        # Fetch competitors from Laravel API
        if competitor_ids:
            logger.info(f"🔍 Fetching {len(competitor_ids)} specific competitors from Laravel API")
            competitors_data = await self.api_client.get_specific_competitors(competitor_ids)
            for competitor_data in competitors_data:
                competitor = Competitor(
                    id=competitor_data['id'],
                    name=competitor_data['name'],
                    name_en=competitor_data.get('name_en'),
                    name_fr=competitor_data.get('name_fr'),
                    primary_language_code=competitor_data.get('primary_language_code', 'fr'),
                    primary_country_code=competitor_data.get('primary_country_code', 'CM'),
                    crawl_priority=competitor_data.get('priority', 1),
                    language_codes=competitor_data.get('language_codes', ['fr']),
                    country_codes=competitor_data.get('country_codes', ['CM'])
                )
                
                # STEP 1: Always create the default NEWS target (existing behavior - backward compatibility)
                news_source = Source(
                    name=f"News Search for {competitor.name}",
                    type=SourceType.NEWS,
                    is_active=True
                )
                news_target = CrawlTarget(
                    source=news_source,
                    keywords=[],
                    competitors=[competitor],
                    priority=competitor.crawl_priority
                )
                targets.append(news_target)
                
                # STEP 2: ADDITIONALLY check for social media sources from Laravel
                social_media_sources = self._get_social_media_sources_for_item(competitor)
                if social_media_sources:
                    logger.info(f"✅ Found {len(social_media_sources)} social media source(s) for competitor '{competitor.name}'")
                    for social_source in social_media_sources:
                        if not social_source.is_active:
                            logger.debug(f"Skipping inactive social media source '{social_source.name}'")
                            continue
                        
                        # Create ADDITIONAL target for social media
                        social_target = CrawlTarget(
                            source=social_source,
                            keywords=[],
                            competitors=[competitor],
                            priority=competitor.crawl_priority
                        )
                        targets.append(social_target)
                        logger.info(f"🎯 Added social media target: '{social_source.name}' ({social_source.type.value}) for competitor '{competitor.name}'")
        logger.info(f"✅ Created {len(targets)} targets from Laravel API")
        return targets

    async def _fetch_targets(self, api: LaravelAPIClient, limit: Optional[int] = None) -> List[CrawlTarget]:
        """Fetch keywords and competitors from Laravel API with optional limit"""
        targets = []
        try:
            if self.mode in ['keywords', 'both']:
                keywords = await api.get_keywords(limit=limit, ready_for_crawling=False)
                logger.info(f"📝 Fetched {len(keywords)} keywords ready for crawling from API" + (f" (limited to {limit})" if limit else ""))
                for keyword in keywords:
                    # STEP 1: Always create the default NEWS target (existing behavior - backward compatibility)
                    news_source = Source(
                        name=f"News Search for {keyword.phrase}",
                        type=SourceType.NEWS,
                        is_active=True
                    )
                    news_target = CrawlTarget(
                        source=news_source,
                        keywords=[keyword],
                        competitors=[],
                        priority=keyword.priority
                    )
                    targets.append(news_target)
                    
                    # STEP 2: ADDITIONALLY check for social media sources from Laravel
                    social_media_sources = self._get_social_media_sources_for_item(keyword)
                    if social_media_sources:
                        logger.info(f"✅ Found {len(social_media_sources)} social media source(s) for keyword '{keyword.phrase}'")
                        for social_source in social_media_sources:
                            if not social_source.is_active:
                                logger.debug(f"Skipping inactive social media source '{social_source.name}'")
                                continue
                            
                            # Create ADDITIONAL target for social media
                            social_target = CrawlTarget(
                                source=social_source,
                                keywords=[keyword],
                                competitors=[],
                                priority=keyword.priority
                            )
                            targets.append(social_target)
                            logger.info(f"🎯 Added social media target: '{social_source.name}' ({social_source.type.value}) for keyword '{keyword.phrase}'")
                    
                    self.stats['keywords_processed'] += 1
            if self.mode in ['competitors', 'both']:
                competitors = await api.get_competitors(limit=limit, ready_for_crawling=False)
                logger.info(f"🏢 Fetched {len(competitors)} competitors ready for crawling from API" + (f" (limited to {limit})" if limit else ""))
                for competitor in competitors:
                    # STEP 1: Always create the default NEWS target (existing behavior - backward compatibility)
                    news_source = Source(
                        name=f"News Search for {competitor.name}",
                        type=SourceType.NEWS,
                        is_active=True
                    )
                    news_target = CrawlTarget(
                        source=news_source,
                        keywords=[],
                        competitors=[competitor],
                        priority=competitor.crawl_priority
                    )
                    targets.append(news_target)
                    
                    # STEP 2: ADDITIONALLY check for social media sources from Laravel
                    social_media_sources = self._get_social_media_sources_for_item(competitor)
                    if social_media_sources:
                        logger.info(f"✅ Found {len(social_media_sources)} social media source(s) for competitor '{competitor.name}'")
                        for social_source in social_media_sources:
                            if not social_source.is_active:
                                logger.debug(f"Skipping inactive social media source '{social_source.name}'")
                                continue
                            
                            # Create ADDITIONAL target for social media
                            social_target = CrawlTarget(
                                source=social_source,
                                keywords=[],
                                competitors=[competitor],
                                priority=competitor.crawl_priority
                            )
                            targets.append(social_target)
                            logger.info(f"🎯 Added social media target: '{social_source.name}' ({social_source.type.value}) for competitor '{competitor.name}'")
                    
                    self.stats['competitors_processed'] += 1
        except Exception as e:
            logger.error(f"Error fetching targets from API: {e}")
            self.stats['api_errors'] += 1
        return targets
    
    def _get_social_media_sources_for_item(self, item):
        """Extract ONLY social media sources from a keyword or competitor (direct or via category)
        
        This filters sources to return only those with type SOCIAL_MEDIA or SOCIAL
        """
        all_sources = []
        
        # Get sources from item directly
        if hasattr(item, 'sources') and item.sources:
            all_sources.extend(item.sources)
        
        # Get sources from category
        if hasattr(item, 'category') and item.category and hasattr(item.category, 'sources'):
            all_sources.extend(item.category.sources)
        
        # Filter to only social media sources
        social_media_sources = [
            source for source in all_sources 
            if source.type in [SourceType.SOCIAL_MEDIA, SourceType.SOCIAL, SourceType.SOCIAL_MEDIA_API]
        ]
        
        return social_media_sources
    
    async def _process_social_media_target(self, api: LaravelAPIClient, target: CrawlTarget) -> List[CrawlResult]:
        """Process social media crawl target using appropriate SocialMediaCrawler
        
        This method handles targets with SOCIAL_MEDIA or SOCIAL source types
        Uses SocialMediaCrawler for keyword-based searches
        """
        results = []
        
        try:
            # Determine if this is a keyword or competitor crawl
            if target.keywords:
                keywords_to_search = [kw.phrase for kw in target.keywords]
                logger.info(f"🐦 Processing SOCIAL MEDIA target for keywords: {keywords_to_search} via {target.source.name}")
                
                # Use general social media crawler for keyword searches
                async with self.general_social_media_crawler:
                    results = await self.general_social_media_crawler.crawl(target.source, keywords_to_search)
                
            elif target.competitors:
                keywords_to_search = [comp.name for comp in target.competitors]
                logger.info(f"🏢 Processing SOCIAL MEDIA target for competitors: {keywords_to_search} via {target.source.name}")
                
                # Use competitor social media crawler for competitor monitoring
                async with self.social_media_crawler:
                    results = await self.social_media_crawler.crawl(target.source, keywords_to_search)
            else:
                logger.warning(f"Social media target has no keywords or competitors, skipping")
                return []
            
            logger.info(f"✅ Social media crawl completed: {len(results)} results from {target.source.name}")
            
            return results
            
        except Exception as e:
            logger.error(f"❌ Error processing social media target: {e}")
            import traceback
            traceback.print_exc()
            return []

    async def _process_target(self, api: LaravelAPIClient, target: CrawlTarget) -> List[CrawlResult]:
        """Process a single target using sequential keyword/competitor processing
        
        Routes to appropriate crawler based on source type:
        - NEWS: Google News RSS (existing behavior)
        - SOCIAL_MEDIA/SOCIAL: Social media crawling (NEW)
        """
        # Check if this is a social media target
        if target.source.type in [SourceType.SOCIAL_MEDIA, SourceType.SOCIAL, SourceType.SOCIAL_MEDIA_API]:
            return await self._process_social_media_target(api, target)
        
        # Otherwise, use existing NEWS processing (Google News RSS)
        target_name = f"News Search for {target.keywords[0].phrase if target.keywords else 'Unknown'}"
        logger.info(f"🎯 Processing target: {target_name}")
        all_results = []
        
        # Process keywords one by one (end-to-end for each keyword)
        if target.keywords:
            for keyword in target.keywords:
                try:
                    logger.info(f"🔄 Processing keyword: {keyword.phrase}")
                    # Optimized language-country mapping: fr->CM, en->US
                    languages = getattr(keyword, 'language_codes', ['fr','en'])  # French and English
                    countries = getattr(keyword, 'country_codes', ['CM', 'US'])  # Use actual country codes
                    logger.info(f"🔍 Keyword '{keyword.phrase}' configured for languages: {languages}, countries: {countries}")

                    all_entries = []
                    for language in languages:
                        if language.startswith('fr'):
                            country = 'CM'
                        elif language.startswith('en'):
                            country = 'US'
                        else:
                            country = 'CM'
                    logger.info(f"🔍 Searching for keyword '{keyword.phrase}' in language: {language}, country: {country}")
                    search_phrase = keyword.get_phrase_for_language(language)
                    logger.info(f"🔍 Using language-appropriate phrase: '{search_phrase}' (language: {language})")
                    entries = await self.news_resolver.collect_news(
                        query=search_phrase,
                        language=language,
                        country=country,
                        keyword_id=keyword.id,
                        trigger_type='keyword'
                    )
                    all_entries.extend(entries)

                    entries = all_entries
                    rss_stats = self.news_resolver.get_stats()
                    self.stats['filtering_stats']['rss_freshness_filtered'] += rss_stats['freshness_filtered']
                    self.stats['filtering_stats']['rss_duplicates_found'] += rss_stats.get('rss_duplicates_found', 0)
                    self.stats['processing_stats']['rss_entries_processed'] += rss_stats['rss_entries_processed']
                    self.stats['processing_stats']['rss_entries_stored'] += rss_stats.get('rss_entries_stored', 0)
                    self.stats['processing_stats']['rss_new_entries'] += rss_stats.get('rss_new_entries', 0)
                    
                    articles = []
                    failed_resolution_entries = []
                    for entry in entries:
                        resolved_url = getattr(entry, 'resolved_url', None) or getattr(entry, 'crawl_url', None)
                        if resolved_url and 'news.google.com' not in resolved_url:
                            # Successfully resolved URL - can be crawled normally
                            article = {
                                'title': entry.title,
                                'url': resolved_url,
                                'summary': entry.summary,
                                'published': entry.published,
                                'source': entry.source,
                                'relevance_score': entry.relevance_score,
                                'google_news_url': entry.original_data.get('google_news_url', entry.url),
                                'canonical_rss_data': entry.original_data.get('canonical_rss_data')
                            }
                            articles.append(article)
                            logger.debug(f"✅ Successfully resolved URL for crawling: {entry.title[:50]}... -> {resolved_url}")
                        else:
                            failed_resolution_entries.append(entry)
                            reason = "no resolved_url" if not resolved_url else "Google News URL"
                            logger.info(f"❌ Failed URL resolution entry ({reason}): {entry.title[:50]}... - will use RSS fallback")
                    
                    logger.info(f"📰 Found {len(articles)} resolved articles + {len(failed_resolution_entries)} failed resolution entries for keyword: {keyword.phrase}")
                    self.stats['articles_found'] += len(articles)
                    
                    failed_crawl_results = []
                    if failed_resolution_entries:
                        logger.info(f"🔄 Converting {len(failed_resolution_entries)} failed resolution entries to CrawlResult objects...")
                        google_rss_crawler = None
                        for crawler_name, crawler_instance in self.news_resolver.resolver.crawlers.items():
                            if 'google_news_rss' in crawler_name:
                                google_rss_crawler = crawler_instance
                                break
                        if google_rss_crawler and hasattr(google_rss_crawler, 'convert_to_crawl_results'):
                            try:
                                failed_crawl_results = await google_rss_crawler.convert_to_crawl_results(
                                    failed_resolution_entries, 
                                    target_crawler=self.targeted_crawler
                                )
                                if failed_crawl_results is None:
                                    failed_crawl_results = []
                            except Exception as e:
                                logger.error(f"Error converting failed resolution entries: {e}")
                                failed_crawl_results = []
                            logger.info(f"✅ Converted {len(failed_crawl_results)} failed entries to CrawlResult objects")
                        else:
                            logger.warning("⚠️ Could not find Google News RSS crawler for CrawlResult conversion")

                    if not articles and not failed_crawl_results:
                        logger.warning(f"No articles or CrawlResults found for keyword: {keyword.phrase}")
                        continue
                    
                    keyword_results = []
                    if articles:
                        article_results = await self._process_keyword_articles(
                            api, articles, keyword, target.competitors, target_name
                        )
                        keyword_results.extend(article_results)

                    if failed_crawl_results:
                        logger.info(f"🔄 Processing {len(failed_crawl_results)} CrawlResults from failed URL resolutions...")
                        try:
                            processed_results = await self._process_through_pipeline(failed_crawl_results, target)
                            keyword_results.extend(processed_results)
                            logger.info(f"✅ Processed {len(processed_results)} CrawlResults through pipeline")
                            
                            # RSS fallback results will be sent to API with all_results at the end
                            # RSS entry status updates will happen after all processing is complete
                        except Exception as e:
                            logger.error(f"Error processing CrawlResults through pipeline: {e}")

                    all_results.extend(keyword_results)
                except Exception as e:
                    logger.error(f"Error processing keyword {keyword.phrase}: {e}")
                    continue
        
        # Process competitors one by one (end-to-end for each competitor)
        if target.competitors:
            for competitor in target.competitors:
                try:
                    logger.info(f"🔄 Processing competitor: {competitor.name}")
                    languages = getattr(competitor, 'language_codes', ['fr','en'])
                    countries = getattr(competitor, 'country_codes', ['CM', 'US'])
                    logger.info(f"🔍 Competitor '{competitor.name}' configured for languages: {languages}, countries: {countries}")

                    all_entries = []
                    for language in languages:
                        if language.startswith('fr'):
                            country = 'CM'
                        elif language.startswith('en'):
                            country = 'US'
                        else:
                            country = 'CM'
                    logger.info(f"🔍 Searching for competitor '{competitor.name}' in language: {language}, country: {country}")
                    search_name = competitor.get_name_for_language(language)
                    logger.info(f"🔍 Using language-appropriate name: '{search_name}' (language: {language})")
                    entries = await self.news_resolver.collect_news(
                        query=search_name,
                        language=language,
                        country=country,
                        competitor_id=competitor.id,
                        trigger_type='competitor'
                    )
                    all_entries.extend(entries)

                    entries = all_entries
                    rss_stats = self.news_resolver.get_stats()
                    self.stats['filtering_stats']['rss_freshness_filtered'] += rss_stats['freshness_filtered']
                    self.stats['filtering_stats']['rss_duplicates_found'] += rss_stats.get('rss_duplicates_found', 0)
                    self.stats['processing_stats']['rss_entries_processed'] += rss_stats['rss_entries_processed']
                    self.stats['processing_stats']['rss_entries_stored'] += rss_stats.get('rss_entries_stored', 0)
                    self.stats['processing_stats']['rss_new_entries'] += rss_stats.get('rss_new_entries', 0)
                    
                    articles = []
                    failed_resolution_entries = []
                    for entry in entries:
                        resolved_url = getattr(entry, 'resolved_url', None) or getattr(entry, 'crawl_url', None)
                        if resolved_url and 'news.google.com' not in resolved_url:
                            # Successfully resolved URL - can be crawled normally
                            article = {
                                'title': entry.title,
                                'url': resolved_url,
                                'summary': entry.summary,
                                'published': entry.published,
                                'source': entry.source,
                                'relevance_score': entry.relevance_score,
                                'google_news_url': entry.original_data.get('google_news_url', entry.url),
                                'canonical_rss_data': entry.original_data.get('canonical_rss_data')
                            }
                            articles.append(article)
                            logger.debug(f"✅ Successfully resolved URL for crawling: {entry.title[:50]}... -> {resolved_url}")
                        else:
                            failed_resolution_entries.append(entry)
                            reason = "no resolved_url" if not resolved_url else "Google News URL"
                            logger.info(f"❌ Failed URL resolution entry ({reason}): {entry.title[:50]}... - will use RSS fallback")
                    
                    logger.info(f"📰 Found {len(articles)} resolved articles + {len(failed_resolution_entries)} failed resolution entries for competitor: {competitor.name}")
                    self.stats['articles_found'] += len(articles)
                    
                    failed_crawl_results = []
                    if failed_resolution_entries:
                        logger.info(f"🔄 Converting {len(failed_resolution_entries)} failed resolution entries to CrawlResult objects...")
                        google_rss_crawler = None
                        for crawler_name, crawler_instance in self.news_resolver.resolver.crawlers.items():
                            if 'google_news_rss' in crawler_name:
                                google_rss_crawler = crawler_instance
                                break
                        if google_rss_crawler and hasattr(google_rss_crawler, 'convert_to_crawl_results'):
                            try:
                                failed_crawl_results = await google_rss_crawler.convert_to_crawl_results(
                                    failed_resolution_entries, 
                                    target_crawler=self.targeted_crawler
                                )
                                if failed_crawl_results is None:
                                    failed_crawl_results = []
                            except Exception as e:
                                logger.error(f"Error converting failed resolution entries: {e}")
                                failed_crawl_results = []
                            logger.info(f"✅ Converted {len(failed_crawl_results)} failed entries to CrawlResult objects")
                        else:
                            logger.warning("⚠️ Could not find Google News RSS crawler for CrawlResult conversion")

                    if not articles and not failed_crawl_results:
                        logger.warning(f"No articles or CrawlResults found for competitor: {competitor.name}")
                        continue
                    
                    competitor_results = []
                    if articles:
                        article_results = await self._process_competitor_articles(
                            api, articles, competitor, target.keywords, target_name
                        )
                        competitor_results.extend(article_results)

                    if failed_crawl_results:
                        logger.info(f"🔄 Processing {len(failed_crawl_results)} CrawlResults from failed URL resolutions...")
                        try:
                            processed_results = await self._process_through_pipeline(failed_crawl_results, target)
                            competitor_results.extend(processed_results)
                            logger.info(f"✅ Processed {len(processed_results)} CrawlResults through pipeline")
                            
                            # RSS fallback results will be sent to API with all_results at the end
                            # RSS entry status updates will happen after all processing is complete
                        except Exception as e:
                            logger.error(f"Error processing CrawlResults through pipeline: {e}")

                    all_results.extend(competitor_results)
                    
                    if competitor.social_media_handles:
                        logger.info(f"📱 Processing social media for competitor: {competitor.name}")
                        social_results = await self._process_competitor_social_media(
                            api, competitor, target.keywords, target_name
                        )
                        all_results.extend(social_results)
                except Exception as e:
                    logger.error(f"Error processing competitor {competitor.name}: {e}")
                    continue
        
        logger.info(f"✅ Completed processing target {target_name}: {len(all_results)} total results")
        return all_results

    # --- Remaining methods unchanged for brevity ---
    # (They were already correctly indented and not related to the reported error)
        
    async def _process_keyword_articles(self, api: LaravelAPIClient, articles: List[dict], keyword, competitors: List, target_name: str, batch_size: int = 5) -> List[CrawlResult]:
        logger.info(f"🔄 Processing {len(articles)} articles for keyword: {keyword.phrase} (batch size: {batch_size})")
        if not articles:
            return []
        url_targets = []
        for article in articles:
            if 'news.google.com' in article['url']:
                logger.debug(f"Skipping Google News URL in crawl target creation: {article['url']}")
                continue
            source = Source(
                name=f"News: {article['title'][:50]}..." if article['title'] else "News Article",
                type=SourceType.NEWS,
                url=article['url'],
                is_active=True
            )
            url_target = CrawlTarget(
                source=source,
                keywords=[keyword],
                competitors=competitors,
                priority=1,
                rss_original_url=article.get('google_news_url', article['url']),
                canonical_rss_data=article.get('canonical_rss_data')
            )
            url_targets.append(url_target)
        logger.info(f"🕷️ Created {len(url_targets)} crawl targets - processing in batches of {batch_size}")
        all_processed_results = []
        total_batches = math.ceil(len(url_targets) / batch_size)
        for batch_num in range(total_batches):
            start_idx = batch_num * batch_size
            end_idx = min(start_idx + batch_size, len(url_targets))
            batch_targets = url_targets[start_idx:end_idx]
            logger.info(f"🚀 Processing batch {batch_num + 1}/{total_batches}: {len(batch_targets)} URLs")
            try:
                batch_results = await self._process_article_batch(
                    api, batch_targets, keyword, competitors, batch_num + 1, total_batches
                )
                if batch_results is not None:
                    all_processed_results.extend(batch_results)
                else:
                    logger.warning(f"⚠️ Batch {batch_num + 1} returned None results, skipping")
                logger.info(f"✅ Completed batch {batch_num + 1}/{total_batches}: {len(batch_results) if batch_results else 0} results processed and saved")
            except Exception as e:
                logger.error(f"❌ Error processing batch {batch_num + 1}/{total_batches}: {e}")
                continue
        logger.info(f"🎯 Completed all batches for keyword '{keyword.phrase}': {len(all_processed_results)} total results")
        return all_processed_results

    async def _process_article_batch(self, api: LaravelAPIClient, batch_targets: List[CrawlTarget], keyword, competitors: List, batch_num: int, total_batches: int) -> List[CrawlResult]:
        urls_to_crawl = [target.source.url for target in batch_targets]
        rss_update_data = []
        for target in batch_targets:
            rss_url = target.rss_original_url or target.source.url
            rss_update_data.append({'url': rss_url})
        await self._update_rss_entries_status_batch(
            api, 
            rss_update_data, 
            'processing', 
            keyword.phrase
        )
        url_context = {}
        for target in batch_targets:
            if target.canonical_rss_data:
                url_context[target.source.url] = {
                    'canonical_rss_data': target.canonical_rss_data,
                    'rss_original_url': target.rss_original_url
                }
        targeted_results = []
        try:
            async with self.targeted_crawler:
                targeted_results = await self.targeted_crawler.crawl_urls(urls_to_crawl, url_context=url_context)
            logger.info(f"✅ Batch {batch_num} crawl completed: {len(targeted_results)} results")
            successful_crawls = sum(1 for result in targeted_results if result.crawl_success and result.content)
            logger.info(f"🔍 Batch {batch_num}: {successful_crawls} successful crawls, {len([r for r in targeted_results if r.content])} with content")
        except Exception as e:
            logger.error(f"❌ Batch {batch_num} crawl failed: {e}")
            targeted_results = []
        batch_crawl_results = []
        for i, targeted_result in enumerate(targeted_results):
            if targeted_result.crawl_success and targeted_result.content:
                try:
                    url_target = batch_targets[i] if i < len(batch_targets) else None
                    crawl_result_obj = CrawlResult(
                        source_id=None,
                        source_name=url_target.source.name if url_target else "News Article",
                        source_type=url_target.source.type if url_target else SourceType.NEWS,
                        source_url=targeted_result.url,
                        title=targeted_result.title,
                        content=targeted_result.content,
                        url=targeted_result.url,
                        published_at=targeted_result.published_at,
                        language=targeted_result.language or 'fr',
                        crawl_status=CrawlStatus.COMPLETED,
                        captured_at=datetime.now(),
                        metadata={
                            'rss_original_url': url_target.rss_original_url if url_target else None,
                            'canonical_rss_data': url_target.canonical_rss_data if url_target else None,
                            'keyword_name': keyword.phrase if keyword else None,
                            'competitor_name': None
                        }
                    )
                    if url_target:
                        if url_target.keywords:
                            crawl_result_obj.keyword_ids = [kw.id for kw in url_target.keywords if kw.id]
                        if url_target.competitors:
                            crawl_result_obj.competitor_ids = [comp.id for comp in url_target.competitors if comp.id]
                    batch_crawl_results.append(crawl_result_obj)
                    self.stats['urls_crawled'] += 1
                    self.stats['processing_stats']['crawl_successes'] += 1
                    logger.debug(f"✅ Batch {batch_num}: Successfully processed {targeted_result.url} ({len(targeted_result.content)} chars)")
                except Exception as e:
                    logger.error(f"Error converting crawl result for {targeted_result.url}: {e}")
                    self.stats['processing_stats']['crawl_failures'] += 1
            else:
                self.stats['processing_stats']['crawl_failures'] += 1
                if not targeted_result.crawl_success:
                    logger.error(f"❌ Batch {batch_num}: Failed to crawl {targeted_result.url} - {targeted_result.error_message}")
        self.stats['processing_stats']['crawl_attempts'] += len(urls_to_crawl)
        failed_urls = []
        for i, targeted_result in enumerate(targeted_results):
            if not targeted_result.crawl_success:
                corresponding_target = batch_targets[i] if i < len(batch_targets) else None
                rss_url = corresponding_target.rss_original_url if corresponding_target else targeted_result.url
                failed_urls.append({
                    'url': rss_url,
                    'error_message': targeted_result.error_message or 'Crawl failed'
                })
        if failed_urls:
            await self._update_rss_entries_status_batch(api, failed_urls, 'failed', keyword.phrase)
        failed_crawl_fallbacks = []
        for i, targeted_result in enumerate(targeted_results):
            if not targeted_result.crawl_success:
                corresponding_target = batch_targets[i] if i < len(batch_targets) else None
                if corresponding_target and corresponding_target.canonical_rss_data:
                    canonical_data = corresponding_target.canonical_rss_data
                    rss_content = f"Title: {canonical_data.get('title', '')}\n"
                    if canonical_data.get('summary'):
                        rss_content += f"Summary: {canonical_data.get('summary', '')}\n"
                    rss_content += f"Source: {canonical_data.get('source', '')}\n"
                    rss_content += f"Published: {canonical_data.get('published', '')}\n"
                    rss_content += f"Original URL: {targeted_result.url}\n"
                    rss_content += f"Crawl Error: {targeted_result.error_message or 'Unknown crawl failure'}"
                    fallback_crawl_result = CrawlResult(
                        title=canonical_data.get('title', 'RSS Content'),
                        content=rss_content,
                        url=targeted_result.url,
                        source_name=canonical_data.get('source', ''),
                        source_type=SourceType.NEWS,
                        published_at=datetime.now(),
                        content_type=ContentType.NEWS_ARTICLE,
                        sentiment=SentimentType.NEUTRAL,
                        entities=[],
                        topics=[],
                        language="fr",
                        crawl_status=CrawlStatus.COMPLETED,
                        captured_at=datetime.now(),
                        metadata={
                            'rss_original_url': corresponding_target.rss_original_url,
                            'canonical_rss_data': corresponding_target.canonical_rss_data,
                            'content_source': 'rss_feed_crawl_failed',
                            'crawl_failed': True,
                            'crawl_error': targeted_result.error_message or 'Unknown crawl failure',
                            'keyword_name': keyword.phrase if keyword else None,
                            'competitor_name': None
                        }
                    )
                    failed_crawl_fallbacks.append(fallback_crawl_result)
                    logger.info(f"📰 Created RSS fallback for failed crawl: {canonical_data.get('title', 'Unknown')[:50]}...")
        if failed_crawl_fallbacks:
            batch_crawl_results.extend(failed_crawl_fallbacks)
            logger.info(f"📰 Added {len(failed_crawl_fallbacks)} RSS fallback results for failed crawls")
        processed_batch_results = []
        if batch_crawl_results:
            processed_batch_results = await self._process_through_pipeline(batch_crawl_results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=[keyword],
                competitors=competitors,
                priority=1
            ))
            if processed_batch_results:
                await self._send_results_to_api(api, processed_batch_results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=[keyword],
                competitors=competitors,
                priority=1
            ))
                await self._update_rss_entry_statuses_after_processing(api, processed_batch_results, keyword.phrase)
                logger.info(f"💾 Batch {batch_num}: Saved {len(processed_batch_results)} results to database")
        return processed_batch_results if processed_batch_results is not None else []

    async def _process_competitor_articles(self, api: LaravelAPIClient, articles: List[dict], competitor, keywords: List, target_name: str, batch_size: int = 5) -> List[CrawlResult]:
        logger.info(f"🔄 Processing {len(articles)} articles for competitor: {competitor.name} (batch size: {batch_size})")
        if not articles:
            return []
        url_targets = []
        for article in articles:
            if 'news.google.com' in article['url']:
                logger.debug(f"Skipping Google News URL in crawl target creation: {article['url']}")
                continue
            source = Source(
                name=f"News: {article['title'][:50]}..." if article['title'] else "News Article",
                type=SourceType.NEWS,
                url=article['url'],
                is_active=True
            )
            url_target = CrawlTarget(
                source=source,
                keywords=keywords,
                competitors=[competitor],
                priority=1,
                rss_original_url=article.get('google_news_url', article['url']),
                canonical_rss_data=article.get('canonical_rss_data')
            )
            url_targets.append(url_target)
        logger.info(f"🕷️ Created {len(url_targets)} crawl targets - processing in batches of {batch_size}")
        all_processed_results = []
        total_batches = math.ceil(len(url_targets) / batch_size)
        for batch_num in range(total_batches):
            start_idx = batch_num * batch_size
            end_idx = min(start_idx + batch_size, len(url_targets))
            batch_targets = url_targets[start_idx:end_idx]
            logger.info(f"🚀 Processing batch {batch_num + 1}/{total_batches}: {len(batch_targets)} URLs")
            try:
                batch_results = await self._process_competitor_batch(
                    api, batch_targets, competitor, keywords, batch_num + 1, total_batches
                )
                if batch_results is not None:
                    all_processed_results.extend(batch_results)
                else:
                    logger.warning(f"⚠️ Batch {batch_num + 1} returned None results, skipping")
                logger.info(f"✅ Completed batch {batch_num + 1}/{total_batches}: {len(batch_results) if batch_results else 0} results processed and saved")
            except Exception as e:
                logger.error(f"❌ Error processing batch {batch_num + 1}/{total_batches}: {e}")
                continue
        logger.info(f"🎯 Completed all batches for competitor '{competitor.name}': {len(all_processed_results)} total results")
        return all_processed_results

    async def _process_competitor_batch(self, api: LaravelAPIClient, batch_targets: List[CrawlTarget], competitor, keywords: List, batch_num: int, total_batches: int) -> List[CrawlResult]:
        urls_to_crawl = [target.source.url for target in batch_targets]
        keyword_names = [competitor.name] if hasattr(competitor, 'name') else []
        rss_update_data = []
        for target in batch_targets:
            rss_url = target.rss_original_url or target.source.url
            rss_update_data.append({'url': rss_url})
        await self._update_rss_entries_status_batch(
            api, 
            rss_update_data, 
            'processing', 
            competitor.name
        )
        url_context = {}
        for target in batch_targets:
            if target.canonical_rss_data:
                url_context[target.source.url] = {
                    'canonical_rss_data': target.canonical_rss_data,
                    'rss_original_url': target.rss_original_url
                }
        crawl_results = []
        try:
            async with self.targeted_crawler:
                crawl_results = await self.targeted_crawler.crawl_urls(urls_to_crawl, keyword_names, url_context=url_context)
            logger.info(f"✅ Batch {batch_num} crawl completed: {len(crawl_results)} results")
            success_count = sum(1 for r in crawl_results if r.crawl_success)
            content_count = sum(1 for r in crawl_results if r.crawl_success and r.content and len(r.content.strip()) > 0)
            logger.info(f"🔍 Batch {batch_num}: {success_count} successful crawls, {content_count} with content")
        except Exception as e:
            logger.error(f"❌ Batch {batch_num} crawl failed: {e}")
            crawl_results = []
        batch_crawl_results = []
        for i, targeted_result in enumerate(crawl_results):
            try:
                url_target = batch_targets[i] if i < len(batch_targets) else None
                self.stats['processing_stats']['crawl_attempts'] += 1
                if url_target:
                    logger.debug(f"🔍 Batch {batch_num} Result {i+1}: URL={url_target.source.url[:50]}..., Success={targeted_result.crawl_success}, Content_len={len(targeted_result.content) if targeted_result.content else 0}")
                else:
                    logger.warning(f"⚠️ Batch {batch_num} Result {i+1}: No corresponding target found for result")
                if targeted_result.crawl_success and targeted_result.content and len(targeted_result.content.strip()) > 0:
                    self.stats['processing_stats']['crawl_successes'] += 1
                    crawl_result_obj = CrawlResult(
                        source_id=None,
                        source_name=url_target.source.name if url_target else "News Article",
                        source_type=url_target.source.type if url_target else SourceType.NEWS,
                        source_url=url_target.source.url if url_target else targeted_result.url,
                        content=targeted_result.content,
                        title=targeted_result.title,
                        summary=targeted_result.content[:500] + "..." if len(targeted_result.content) > 500 else targeted_result.content,
                        url=url_target.source.url if url_target else targeted_result.url,
                        published_at=targeted_result.published_at,
                        language=targeted_result.language,
                        metadata={
                            'relevance_score': targeted_result.relevance_score,
                            'analysis_result': targeted_result.analysis_result or {},
                            'content_length': len(targeted_result.content),
                            'extraction_method': 'targeted_crawler_enhanced',
                            'rss_original_url': url_target.rss_original_url if url_target else None,
                            'canonical_rss_data': url_target.canonical_rss_data if url_target else None,
                            'keyword_name': None,
                            'competitor_name': competitor.name if competitor else None
                        },
                        captured_at=datetime.now()
                    )
                    if url_target:
                        if url_target.keywords:
                            crawl_result_obj.keyword_ids = [kw.id for kw in url_target.keywords if kw.id]
                        if url_target.competitors:
                            crawl_result_obj.competitor_ids = [comp.id for comp in url_target.competitors if comp.id]
                    batch_crawl_results.append(crawl_result_obj)
                    self.stats['urls_crawled'] += 1
                    logger.debug(f"✅ Batch {batch_num}: Successfully processed {url_target.source.url if url_target else targeted_result.url} ({len(targeted_result.content)} chars)")
                else:
                    self.stats['processing_stats']['crawl_failures'] += 1
                    logger.debug(f"❌ Batch {batch_num}: Crawl failed for {url_target.source.url if url_target else targeted_result.url}: {targeted_result.error_message}")
            except Exception as e:
                logger.error(f"Error converting crawl result for batch {batch_num}: {e}")
                self.stats['processing_stats']['crawl_failures'] += 1
                continue
        failed_urls = []
        for targeted_result in crawl_results:
            if not targeted_result.crawl_success:
                failed_urls.append({
                    'url': targeted_result.url,
                    'error_message': targeted_result.error_message or 'Crawl failed'
                })
        if failed_urls:
            await self._update_rss_entries_status_batch(api, failed_urls, 'failed', competitor.name)
        failed_crawl_fallbacks = []
        for i, targeted_result in enumerate(crawl_results):
            if not targeted_result.crawl_success:
                corresponding_target = batch_targets[i] if i < len(batch_targets) else None
                if corresponding_target and corresponding_target.canonical_rss_data:
                    canonical_data = corresponding_target.canonical_rss_data
                    rss_content = f"Title: {canonical_data.get('title', '')}\n"
                    if canonical_data.get('summary'):
                        rss_content += f"Summary: {canonical_data.get('summary', '')}\n"
                    rss_content += f"Source: {canonical_data.get('source', '')}\n"
                    rss_content += f"Published: {canonical_data.get('published', '')}\n"
                    rss_content += f"Original URL: {targeted_result.url}\n"
                    rss_content += f"Crawl Error: {targeted_result.error_message or 'Unknown crawl failure'}"
                    fallback_crawl_result = CrawlResult(
                        title=canonical_data.get('title', 'RSS Content'),
                        content=rss_content,
                        url=targeted_result.url,
                        source_name=canonical_data.get('source', ''),
                        source_type=SourceType.NEWS,
                        published_at=datetime.now(),
                        content_type=ContentType.NEWS_ARTICLE,
                        sentiment=SentimentType.NEUTRAL,
                        entities=[],
                        topics=[],
                        language="fr",
                        crawl_status=CrawlStatus.COMPLETED,
                        captured_at=datetime.now(),
                        metadata={
                            'rss_original_url': corresponding_target.rss_original_url,
                            'canonical_rss_data': corresponding_target.canonical_rss_data,
                            'content_source': 'rss_feed_crawl_failed',
                            'crawl_failed': True,
                            'crawl_error': targeted_result.error_message or 'Unknown crawl failure',
                            'keyword_name': None,
                            'competitor_name': competitor.name if competitor else None
                        }
                    )
                    failed_crawl_fallbacks.append(fallback_crawl_result)
                    logger.info(f"📰 Created RSS fallback for failed crawl: {canonical_data.get('title', 'Unknown')[:50]}...")
        if failed_crawl_fallbacks:
            batch_crawl_results.extend(failed_crawl_fallbacks)
            logger.info(f"📰 Added {len(failed_crawl_fallbacks)} RSS fallback results for failed crawls")
        processed_batch_results = []
        if batch_crawl_results:
            processed_batch_results = await self._process_through_pipeline(batch_crawl_results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
            if processed_batch_results:
                await self._send_results_to_api(api, processed_batch_results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
                await self._update_rss_entry_statuses_after_processing(api, processed_batch_results, competitor.name)
                logger.info(f"💾 Batch {batch_num}: Saved {len(processed_batch_results)} results to database")
        return processed_batch_results if processed_batch_results is not None else []

    async def _process_competitor_social_media(self, api: LaravelAPIClient, competitor, keywords: List, target_name: str) -> List[CrawlResult]:
        logger.info(f"📱 Processing social media for competitor: {competitor.name}")
        try:
            social_source = Source(
                name=f"Social Media for {competitor.name}",
                type=SourceType.COMPETITOR_SOCIAL,
                is_active=True
            )
            try:
                social_results = await asyncio.wait_for(
                    self.social_media_crawler.crawl(
                        source=social_source,
                        keywords=[competitor.name],
                        competitor=competitor
                    ),
                    timeout=120
                )
            except asyncio.TimeoutError:
                logger.warning(f"⏱️ Social media crawling timed out for {competitor.name} (likely due to rate limits)")
                logger.info(f"⏭️ Skipping social media for {competitor.name} and continuing with other sources")
                return []
            logger.info(f"📱 Found {len(social_results)} social media posts for competitor: {competitor.name}")
            if not social_results:
                logger.warning(f"No social media posts found for competitor: {competitor.name}")
                return []
            processed_results = await self._process_through_pipeline(social_results, CrawlTarget(
                source=social_source,
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
            await self._send_results_to_api(api, processed_results, CrawlTarget(
                source=social_source,
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
            logger.info(f"✅ Completed processing social media for competitor '{competitor.name}': {len(processed_results)} results")
            return processed_results
        except Exception as e:
            logger.error(f"Error processing social media for competitor {competitor.name}: {e}")
            return []

    def _ensure_content_hashes(self, results: List[CrawlResult]) -> None:
        import hashlib
        for result in results:
            if 'content_hash' not in result.metadata:
                if result.content or result.title:
                    normalized_content = (result.content or "").strip().lower()
                    normalized_title = (result.title or "").strip().lower()
                    combined_text = f"{normalized_title}|{normalized_content}"
                    content_hash = hashlib.sha256(combined_text.encode('utf-8')).hexdigest()
                    result.metadata['content_hash'] = content_hash
                    logger.debug(f"🔑 Fallback content hash calculated: {content_hash[:8]}... for {result.title[:30] if result.title else 'No title'}...")
                else:
                    result.metadata['content_hash'] = ''
                    logger.warning(f"⚠️ No content or title for hash calculation: {result.url}")

    async def _process_through_pipeline(self, results: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        if not results or not isinstance(results, list):
            logger.warning("Received non-list or empty results in pipeline; returning empty list")
            return []
        logger.info(f"🧠 Processing {len(results)} results through NLP pipeline")
        processed_results = []
        for result in results:
            try:
                if self.content_analyzer:
                    original_result = result
                    result = await self.content_analyzer.analyze_content(result, target)
                    if result is None:
                        logger.warning(f"🚫 Content analyzer filtered out result: {original_result.title[:50] if original_result.title else 'No title'}...")
                        logger.warning(f"   URL: {original_result.url[:100] if original_result.url else 'No URL'}...")
                        logger.warning(f"   Content length: {len(original_result.content) if original_result.content else 0} chars")
                        self.stats['filtering_stats']['content_analyzer_filtered'] += 1
                        continue
                    if result and hasattr(result, 'analysis_metadata') and result.analysis_metadata:
                        detected_language = result.analysis_metadata.get('language_detected', result.language)
                        result.language = detected_language[:5] if detected_language else 'fr'
                if self.quality_scorer:
                    try:
                        quality_score = await self.quality_scorer.score_quality(result)
                        if quality_score is not None:
                            result.metadata['quality_score'] = quality_score
                    except Exception as e:
                        logger.error(f"Error in quality scoring: {e}")
                        logger.debug(f"Result type: {type(result)}")
                        logger.debug(f"Result content: {getattr(result, 'content', 'No content attribute')}")
                if self.sentiment_analyzer:
                    try:
                        sentiment = await self.sentiment_analyzer.analyze_sentiment(result)
                        if sentiment:
                            result.sentiment = sentiment
                    except Exception as e:
                        logger.error(f"Error in sentiment analysis: {e}")
                        logger.debug(f"SentimentAnalyzer type: {type(self.sentiment_analyzer)}")
                        logger.debug(f"SentimentAnalyzer methods: {[method for method in dir(self.sentiment_analyzer) if not method.startswith('_')]}")
                if self.topic_extractor:
                    topics = await self.topic_extractor.extract_topics(result)
                    if topics:
                        result.topics = topics
                if self.entity_extractor:
                    entities = self.entity_extractor.extract_entities_sync(result)
                    if entities:
                        result.entities = entities
                if self.geographic_processor:
                    geo_focus = self.geographic_processor.analyze_geographic_relevance_sync(result)
                    if geo_focus:
                        result.metadata['geographic_focus'] = geo_focus
                if self.source_location_extractor:
                    source_location = self.source_location_extractor.get_source_location_sync(result)
                    if source_location:
                        result.metadata['source_location_analysis'] = source_location
                processed_results.append(result)
            except Exception as e:
                logger.error(f"Error processing result {result.url} through pipeline: {e}")
                processed_results.append(result)
                continue
        if not self.duplicate_filter:
            logger.error("❌ CRITICAL: Duplicate filter is not available - cannot proceed without duplicate checking")
            raise RuntimeError("Duplicate filter is required but not available - this is a critical system error")
        
        try:
            filtered_results = []
            duplicate_filtered_count = 0
            logger.info(f"🔍 Starting duplicate filtering for {len(processed_results)} results...")
            if hasattr(self.duplicate_filter, '_batch_processing'):
                self.duplicate_filter._batch_processing = True
                logger.debug("🔄 Enabled batch processing mode for duplicate filter")
                for result in processed_results:
                    filtered_result = await self.duplicate_filter.filter_duplicates(result)
                    if filtered_result:
                        content_hash = filtered_result.metadata.get('content_hash', 'MISSING')
                        logger.debug(f"🔑 After duplicate filter - content_hash: {content_hash[:8] if content_hash != 'MISSING' else 'MISSING'}... for {filtered_result.title[:30] if filtered_result.title else 'No title'}...")
                        filtered_results.append(filtered_result)
                    else:
                        duplicate_filtered_count += 1
                    logger.debug(f"🗑️ Filtered out duplicate content")
            if hasattr(self.duplicate_filter, '_batch_processing'):
                self.duplicate_filter._batch_processing = False
                logger.debug("🔄 Disabled batch processing mode for duplicate filter")
                self.stats['filtering_stats']['duplicate_filtered'] += duplicate_filtered_count
            logger.info(f"📊 Duplicate filtering complete: {len(filtered_results)} unique results, {duplicate_filtered_count} duplicates filtered")
            return filtered_results
        except Exception as e:
            logger.error(f"❌ CRITICAL ERROR in duplicate filtering: {e}")
            logger.warning("⚠️ Attempting to continue with fallback content hash calculation...")
            self._ensure_content_hashes(processed_results)
            logger.error("🚨 WARNING: Results may contain duplicates due to duplicate filter failure")
            return processed_results

    async def _send_results_to_api(self, api: LaravelAPIClient, results: List[CrawlResult], target: CrawlTarget = None):
        logger.info(f"📤 Sending {len(results)} results to Laravel API")
        try:
            success_count = 0
            for result in results:
                try:
                    if target is None:
                        temp_target = CrawlTarget(
                            source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                            keywords=[],
                            competitors=[],
                            priority=1
                        )
                    else:
                        temp_target = target
                    captured_info_id = await api.save_captured_information(result, temp_target)
                    if captured_info_id:
                        success_count += 1
                        self.stats['results_saved'] += 1
                        if not result.metadata:
                            result.metadata = {}
                        result.metadata['captured_information_id'] = captured_info_id
                except Exception as e:
                    logger.error(f"Error sending individual result to API: {e}")
                    self.stats['api_errors'] += 1
            logger.info(f"✅ Successfully sent {success_count}/{len(results)} results to API")
        except Exception as e:
            logger.error(f"Error sending results to API: {e}")
            self.stats['api_errors'] += 1

    def _log_statistics(self):
        logger.info("📊 Production Crawler Statistics:")
        logger.info(f"   Keywords processed: {self.stats['keywords_processed']}")
        logger.info(f"   Competitors processed: {self.stats['competitors_processed']}")
        logger.info(f"   Articles found: {self.stats['articles_found']}")
        logger.info(f"   URLs crawled: {self.stats['urls_crawled']}")
        logger.info(f"   Results saved: {self.stats['results_saved']}")
        logger.info(f"   API errors: {self.stats['api_errors']}")
        if self.stats['articles_found'] > 0:
            success_rate = (self.stats['results_saved'] / self.stats['articles_found']) * 100
            logger.info(f"   Success rate: {success_rate:.1f}%")
        logger.info("📊 Detailed Filtering Statistics:")
        logger.info(f"   RSS entries processed: {self.stats['processing_stats']['rss_entries_processed']}")
        logger.info(f"   RSS entries stored: {self.stats['processing_stats']['rss_entries_stored']}")
        logger.info(f"   RSS new entries: {self.stats['processing_stats']['rss_new_entries']}")
        logger.info(f"   RSS duplicates found: {self.stats['filtering_stats']['rss_duplicates_found']}")
        logger.info(f"   RSS freshness filtered: {self.stats['filtering_stats']['rss_freshness_filtered']}")
        logger.info(f"   Content duplicate filtered: {self.stats['filtering_stats']['duplicate_filtered']}")
        logger.info(f"   Quality filtered: {self.stats['filtering_stats']['quality_filtered']}")
        logger.info(f"   Content analyzer filtered: {self.stats['filtering_stats']['content_analyzer_filtered']}")
        logger.info(f"   Sentiment filtered: {self.stats['filtering_stats']['sentiment_filtered']}")
        logger.info(f"   Geographic filtered: {self.stats['filtering_stats']['geographic_filtered']}")
        logger.info(f"   Other filtered: {self.stats['filtering_stats']['other_filtered']}")
        logger.info("📊 Processing Statistics:")
        logger.info(f"   Crawl attempts: {self.stats['processing_stats']['crawl_attempts']}")
        logger.info(f"   Crawl successes: {self.stats['processing_stats']['crawl_successes']}")
        logger.info(f"   Crawl failures: {self.stats['processing_stats']['crawl_failures']}")
        if self.stats['processing_stats']['crawl_attempts'] > 0:
            crawl_success_rate = (self.stats['processing_stats']['crawl_successes'] / self.stats['processing_stats']['crawl_attempts']) * 100
            logger.info(f"   Crawl success rate: {crawl_success_rate:.1f}%")
        if self.memory_optimizer:
            try:
                redis_stats = self.memory_optimizer.get_memory_stats()
                logger.info("📦 Redis Memory Statistics:")
                if 'redis_disabled' not in redis_stats:
                    logger.info(f"   Used memory: {redis_stats.get('used_memory_human', 'N/A')}")
                    logger.info(f"   Peak memory: {redis_stats.get('used_memory_peak_human', 'N/A')}")
                    logger.info(f"   Keys count: {redis_stats.get('keys_count', 0)}")
                    logger.info(f"   Memory efficiency: {redis_stats.get('memory_efficiency', 0):.1f}%")
                else:
                    logger.info("   Redis is disabled")
            except Exception as e:
                logger.warning(f"   ⚠️ Could not get Redis stats: {e}")
    
    def get_enhanced_statistics(self) -> dict:
        stats = self.stats.copy()
        if stats['articles_found'] > 0:
            stats['overall_success_rate'] = (stats['results_saved'] / stats['articles_found']) * 100
        else:
            stats['overall_success_rate'] = 0
        if stats['processing_stats']['crawl_attempts'] > 0:
            stats['crawl_success_rate'] = (stats['processing_stats']['crawl_successes'] / stats['processing_stats']['crawl_attempts']) * 100
        else:
            stats['crawl_success_rate'] = 0
        stats['filtering_stats']['total_filtered'] = (
            stats['filtering_stats']['rss_freshness_filtered'] +
            stats['filtering_stats']['rss_duplicates_found'] +
            stats['filtering_stats']['duplicate_filtered'] +
            stats['filtering_stats']['quality_filtered'] +
            stats['filtering_stats']['content_analyzer_filtered'] +
            stats['filtering_stats']['sentiment_filtered'] +
            stats['filtering_stats']['geographic_filtered'] +
            stats['filtering_stats']['other_filtered']
        )
        if stats['start_time'] and stats['end_time']:
            stats['total_runtime_seconds'] = (stats['end_time'] - stats['start_time']).total_seconds()
        else:
            stats['total_runtime_seconds'] = 0
        return stats

    async def _update_rss_entry_statuses_after_processing(self, api: LaravelAPIClient, 
                                                         processed_results: List[CrawlResult], 
                                                         query: str):
        try:
            if not processed_results:
                logger.info("📤 No processed results to update RSS statuses for")
                return
            logger.info(f"📤 Updating RSS entry statuses for {len(processed_results)} processed results")
            status_updates = []
            for result in processed_results:
                try:
                    rss_url = result.metadata.get('rss_original_url') if result.metadata else None
                    update_data = {
                        'url': rss_url or result.url,
                        'query_context': query,
                        'status': 'completed',
                        'resolved_url': result.url,
                        'processing_metadata': {
                            'completed_at': datetime.now(timezone.utc).isoformat(),
                            'content_length': len(result.content) if result.content else 0,
                            'title_processed': result.title,
                            'source_processed': result.source_name,
                            'language': result.language,
                            'relevance_score': result.metadata.get('relevance_score', 1.0) if result.metadata else 1.0,
                            'quality_score': result.metadata.get('quality_score') if result.metadata else None,
                            'processing_pipeline': 'production_main'
                        }
                    }
                    if result.metadata and result.metadata.get('captured_information_id'):
                        update_data['captured_information_id'] = result.metadata['captured_information_id']
                    if result.metadata and result.metadata.get('quality_score'):
                        update_data['quality_score'] = float(result.metadata['quality_score'])
                    status_updates.append(update_data)
                except Exception as e:
                    logger.warning(f"Error preparing RSS status update for {result.url}: {e}")
                    continue
            if status_updates:
                update_result = await api.update_rss_entries_by_url(status_updates)
                updated_count = len(update_result.get('updated', []))
                not_found_count = len(update_result.get('not_found', []))
                errors_count = len(update_result.get('errors', []))
                logger.info(f"📊 RSS entry status updates completed:")
                logger.info(f"   Successfully updated: {updated_count}")
                logger.info(f"   Not found (may be from other sources): {not_found_count}")
                logger.info(f"   Errors: {errors_count}")
                if errors_count > 0:
                    logger.warning(f"⚠️ Some RSS entry updates failed - check logs for details")
        except Exception as e:
            logger.error(f"❌ Error updating RSS entry statuses: {e}")

    async def _update_rss_entries_status_batch(self, api: LaravelAPIClient, 
                                              url_results: List[Dict], 
                                              status: str, query: str):
        try:
            if not url_results:
                return
            logger.info(f"📤 Batch updating {len(url_results)} RSS entries to status: {status}")
            status_updates = []
            for url_result in url_results:
                update_data = {
                    'url': url_result['url'],
                    'query_context': query,
                    'status': status,
                    'processing_metadata': {
                        f'{status}_at': datetime.now(timezone.utc).isoformat(),
                        'processing_stage': status
                    }
                }
                if url_result.get('resolved_url'):
                    update_data['resolved_url'] = url_result['resolved_url']
                if status == 'failed' and url_result.get('error_message'):
                    update_data['error_message'] = url_result['error_message']
                status_updates.append(update_data)
            if status_updates:
                await api.update_rss_entries_by_url(status_updates)
        except Exception as e:
            logger.error(f"❌ Error in batch RSS status update: {e}")


async def main():
    parser = argparse.ArgumentParser(description='Production News Crawler')
    parser.add_argument('--mode', choices=['keywords', 'competitors', 'both'], 
                       default='both', help='Crawling mode')
    parser.add_argument('--config', default='config.yaml', 
                       help='Configuration file path')
    parser.add_argument('--config-source', choices=['laravel', 'yaml'], default='laravel',
                       help='Configuration source: laravel API or YAML file')
    parser.add_argument('--laravel-url', help='Laravel API base URL')
    parser.add_argument('--laravel-token', help='Laravel API bearer token')
    parser.add_argument('--limit', type=int, default=5, 
                       help='Limit number of targets to process')
    parser.add_argument('--execution-id', help='Execution ID for continuous crawler')
    parser.add_argument('--targets', help='JSON string of specific targets to process')
    parser.add_argument('--reprocess-rss', action='store_true', 
                       help='Reprocess existing RSS entries from database instead of fetching new ones')
    parser.add_argument('--reprocess-status', choices=['pending', 'failed', 'processing', 'all'], 
                       default='pending', help='Status of RSS entries to reprocess')
    parser.add_argument('--reprocess-limit', type=int, default=100, 
                       help='Maximum number of RSS entries to reprocess per run')
    parser.add_argument('--include-failed', action='store_true', 
                       help='Include failed entries in reprocessing (when using --reprocess-rss)')
    args = parser.parse_args()
    
    crawler = ProductionNewsCrawler(
        config_path=args.config,
        mode=args.mode,
        config_source=args.config_source,
        laravel_url=args.laravel_url,
        laravel_token=args.laravel_token,
        limit=args.limit
    )

    if args.execution_id:
        logger.info(f"🎯 Starting execution {args.execution_id}")
        if args.reprocess_rss:
            logger.info(f"🔄 RSS Reprocessing Mode - Status: {args.reprocess_status}, Limit: {args.reprocess_limit}")
            result = await crawler.run_rss_reprocessing(
                execution_id=args.execution_id,
                status_filter=args.reprocess_status,
                limit=args.reprocess_limit,
                include_failed=args.include_failed
            )
        else:
            specific_targets = None
            if args.targets:
                try:
                    specific_targets = json.loads(args.targets)
                    logger.info(f"📋 Processing {len(specific_targets)} specific targets")
                except json.JSONDecodeError as e:
                    logger.error(f"Invalid targets JSON: {e}")
                    return
            result = await crawler.run_with_execution_tracking(args.execution_id, specific_targets)
        print(json.dumps({
            'execution_id': args.execution_id,
            'status': 'completed',
            'results_found': result.get('total_articles_found', 0),
            'results_saved': result.get('total_results_saved', 0),
            'execution_time_seconds': result.get('total_runtime_seconds', 0),
            'targets_processed': result.get('targets_processed', 0)
        }))
    else:
        if args.reprocess_rss:
            logger.info(f"🔄 RSS Reprocessing Mode - Status: {args.reprocess_status}, Limit: {args.reprocess_limit}")
            await crawler.run_rss_reprocessing(
                execution_id="manual-reprocess",
                status_filter=args.reprocess_status,
                limit=args.reprocess_limit,
                include_failed=args.include_failed
            )
        else:
            specific_targets = None
            if args.targets:
                try:
                    specific_targets = json.loads(args.targets)
                    logger.info(f"📋 Processing {len(specific_targets)} specific targets")
                except json.JSONDecodeError as e:
                    logger.error(f"Invalid targets JSON: {e}")
                    return
            if specific_targets:
                await crawler.run_with_execution_tracking("manual", specific_targets)
            else:
                await crawler.run()


if __name__ == "__main__":
    asyncio.run(main())