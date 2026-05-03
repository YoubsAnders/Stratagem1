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
from datetime import datetime
from typing import List, Dict, Any, Optional
from urllib.parse import urlparse

from core.config import Config
from utils.memory_optimizer import RedisMemoryOptimizer, optimize_memory_usage
from core.models import Source, Keyword, Competitor, CrawlTarget, CrawlResult, SourceType, CrawlStatus
from integrations.laravel_client import LaravelAPIClient
from integrations.nlp_constants_api import NLPConstantsHybrid
from integrations.crawler_stats_integration import CrawlerExecutionTracker, track_crawl_start, track_crawl_update, track_crawl_complete
from utils.logging_config import setup_logging
# ContentFreshnessProcessor removed - freshness filtering now handled at RSS level
from crawlers.google_news_rss import GoogleNewsRSSCollector
# from crawlers.multi_source_news_collector import MultiSourceNewsCollector  # File deleted
from crawlers.targeted_crawler import TargetedCrawler, TargetedCrawlResult
from crawlers.competitor_social_media_crawler import CompetitorSocialMediaCrawler
from utils.anti_ban import AntiBanManager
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
    logger.warning(f"Some processors could not be imported: {e}")
    # Set to None for now
    ContentAnalyzer = None
    QualityScorer = None
    DuplicateFilter = None
    SentimentAnalyzer = None
    TopicExtractor = None
    EntityExtractor = None
    GeographicFocusProcessor = None


class ProductionNewsCrawler:
    """Production crawler with Laravel API integration"""
    
    def __init__(self, config_path: str = "config.yaml", mode: str = 'both', config_source: str = 'laravel', laravel_url: str = None, laravel_token: str = None):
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
        
        # Initialize components
        self.api_client = LaravelAPIClient(self.config.laravel_api)
        
        # Initialize Google News RSS collector with config object
        self.google_news_collector = GoogleNewsRSSCollector(config=self.config)
        # self.multi_source_collector = MultiSourceNewsCollector(max_entries_per_source=10)  # File deleted
        self.targeted_crawler = TargetedCrawler(use_nlp_api=True, max_concurrent=5)
        
        # Initialize anti-ban manager and social media crawler
        self.anti_ban_manager = AntiBanManager(self.config)
        self.social_media_crawler = CompetitorSocialMediaCrawler(self.config, self.anti_ban_manager)
        
        # Initialize NLP pipeline processors (only if available)
        self.content_analyzer = ContentAnalyzer(self.config) if ContentAnalyzer is not None else None
        self.quality_scorer = QualityScorer(self.config) if QualityScorer is not None else None
        self.duplicate_filter = DuplicateFilter(self.config, self.api_client, use_api=True) if DuplicateFilter is not None else None
        self.sentiment_analyzer = SentimentAnalyzer(self.config) if SentimentAnalyzer is not None else None
        self.topic_extractor = TopicExtractor(self.config) if TopicExtractor is not None else None
        self.entity_extractor = EntityExtractor(self.config) if EntityExtractor is not None else None
        self.geographic_processor = GeographicFocusProcessor(self.config) if GeographicFocusProcessor is not None else None
        self.source_location_extractor = SourceLocationExtractor(self.config) if SourceLocationExtractor is not None else None
        # Initialize memory optimizer
        self.memory_optimizer = RedisMemoryOptimizer()
        self.batch_size = 50  # Process in smaller batches
        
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
        
        try:
            async with self.api_client as api:
                # Fetch targets from Laravel API
                targets = await self._fetch_targets(api)
                
                if not targets:
                    logger.warning("No targets found from Laravel API")
                    return
                
                logger.info(f"📋 Found {len(targets)} targets to process")
                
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
                
                # Send results back to Laravel API
                if all_results:
                    await self._send_results_to_api(api, all_results)
                
                # Log final statistics
                self._log_statistics()
                
        except Exception as e:
            logger.error(f"Fatal error in production crawler: {e}")
            raise

    async def run_with_execution_tracking(self, execution_id: str, specific_targets: Optional[List[Dict]] = None) -> Dict[str, Any]:
        """Run crawler with execution tracking for continuous crawler service"""
        logger.info(f"🎯 Starting execution {execution_id} with tracking")
        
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
                    targets = await self._fetch_targets(api)
                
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
            
            return {
                'execution_id': execution_id,
                'status': 'failed',
                'total_articles_found': 0,
                'total_results_saved': 0,
                'total_runtime_seconds': execution_time,
                'targets_processed': targets_processed,
                'error': str(e)
            }

    async def _create_targets_from_specific(self, specific_targets: List[Dict]) -> List[CrawlTarget]:
        """Create CrawlTarget objects from specific targets provided by continuous crawler"""
        targets = []
        
        for target_data in specific_targets:
            target_type = target_data.get('type')
            target_id = target_data.get('id')
            
            if target_type == 'keyword':
                # Create keyword target
                keyword = Keyword(
                    id=target_id,
                    phrase=target_data.get('phrase', ''),
                    primary_language_code=target_data.get('primary_language_code', 'fr'),
                    primary_country_code=target_data.get('primary_country_code', 'CM'),
                    crawl_priority=target_data.get('priority', 1)
                )
                
                source = Source(
                    name=f"News Search for {keyword.phrase}",
                    type=SourceType.NEWS,
                    is_active=True
                )
                
                target = CrawlTarget(
                    source=source,
                    keywords=[keyword],
                    competitors=[],
                    priority=keyword.crawl_priority
                )
                targets.append(target)
                
            elif target_type == 'competitor':
                # Create competitor target
                competitor = Competitor(
                    id=target_id,
                    name=target_data.get('name', ''),
                    primary_language_code=target_data.get('primary_language_code', 'fr'),
                    primary_country_code=target_data.get('primary_country_code', 'CM'),
                    crawl_priority=target_data.get('priority', 1)
                )
                
                source = Source(
                    name=f"News Search for {competitor.name}",
                    type=SourceType.NEWS,
                    is_active=True
                )
                
                target = CrawlTarget(
                    source=source,
                    keywords=[],
                    competitors=[competitor],
                    priority=competitor.crawl_priority
                )
                targets.append(target)
        
        return targets

    async def _fetch_targets(self, api: LaravelAPIClient) -> List[CrawlTarget]:
        """Fetch keywords and competitors from Laravel API"""
        targets = []
        
        try:
            if self.mode in ['keywords', 'both']:
                keywords = await api.get_keywords()
                logger.info(f"📝 Fetched {len(keywords)} keywords from API")
                
                for keyword in keywords:
                    # Create a simple source for the target
                    source = Source(
                        name=f"News Search for {keyword.phrase}",
                        type=SourceType.NEWS,
                        is_active=True
                    )
                    
                    target = CrawlTarget(
                        source=source,
                        keywords=[keyword],
                        competitors=[],
                        priority=keyword.priority
                    )
                    targets.append(target)
                    self.stats['keywords_processed'] += 1
            
            if self.mode in ['competitors', 'both']:
                competitors = await api.get_competitors()
                logger.info(f"🏢 Fetched {len(competitors)} competitors from API")
                
                for competitor in competitors:
                    # Create a simple source for the target
                    source = Source(
                        name=f"News Search for {competitor.name}",
                        type=SourceType.NEWS,
                        is_active=True
                    )
                    
                    target = CrawlTarget(
                        source=source,
                        keywords=[],
                        competitors=[competitor],
                        priority=competitor.crawl_priority
                    )
                    targets.append(target)
                    self.stats['competitors_processed'] += 1
                    
        except Exception as e:
            logger.error(f"Error fetching targets from API: {e}")
            self.stats['api_errors'] += 1
        
        return targets


    async def _process_target(self, api: LaravelAPIClient, target: CrawlTarget) -> List[CrawlResult]:
        """Process a single target using sequential keyword/competitor processing"""
        target_name = f"News Search for {target.keywords[0].phrase if target.keywords else 'Unknown'}"
        logger.info(f"🎯 Processing target: {target_name}")
        
        all_results = []
        
        # Process keywords one by one (end-to-end for each keyword)
        if target.keywords:
            for keyword in target.keywords:
                try:
                    logger.info(f"🔄 Processing keyword: {keyword.phrase}")
                    
                    # Get language and country from keyword, default to African settings
                    language = getattr(keyword, 'primary_language_code', 'fr')  # Default to French
                    country = getattr(keyword, 'primary_country_code', 'CM')    # Default to Cameroon
                    
                    logger.info(f"🔍 Searching for keyword '{keyword.phrase}' in language: {language}, country: {country}")
                    
                    # Get news entries from Google News RSS (with URL resolution)
                    entries = await self.google_news_collector.collect_news(
                        keyword.phrase, language=language, country=country
                    )
                    
                    # Collect RSS statistics
                    rss_stats = self.google_news_collector.get_statistics()
                    self.stats['filtering_stats']['rss_freshness_filtered'] += rss_stats['freshness_filtered']
                    self.stats['processing_stats']['rss_entries_processed'] += rss_stats['rss_entries_processed']
                    
                    # Convert to articles format and filter out Google News URLs
                    articles = []
                    for entry in entries:
                        # Skip any Google News URLs that might have slipped through
                        if 'news.google.com' in entry.url:
                            logger.debug(f"Skipping Google News URL in production: {entry.url}")
                            continue
                            
                        article = {
                            'title': entry.title,
                            'url': entry.url,
                            'summary': entry.summary,
                            'published': entry.published,
                            'source': entry.source,
                            'relevance_score': entry.relevance_score
                        }
                        articles.append(article)
                    
                    logger.info(f"📰 Found {len(articles)} articles for keyword: {keyword.phrase}")
                    self.stats['articles_found'] += len(articles)
                    
                    if not articles:
                        logger.warning(f"No articles found for keyword: {keyword.phrase}")
                        continue
                    
                    
                    # Process this keyword's articles end-to-end
                    keyword_results = await self._process_keyword_articles(
                        api, articles, keyword, target.competitors, target_name
                    )
                    all_results.extend(keyword_results)
                    
                except Exception as e:
                    logger.error(f"Error processing keyword {keyword.phrase}: {e}")
                    continue
        
        # Process competitors one by one (end-to-end for each competitor)
        if target.competitors:
            for competitor in target.competitors:
                try:
                    logger.info(f"🔄 Processing competitor: {competitor.name}")
                    
                    # Competitors don't have language settings, use African defaults
                    language = 'fr'  # Default to French for competitors
                    country = 'CM'   # Default to Cameroon for competitors
                    
                    logger.info(f"🔍 Searching for competitor '{competitor.name}' in language: {language}, country: {country}")
                    
                    # Get news entries from Google News RSS (with URL resolution)
                    entries = await self.google_news_collector.collect_news(
                        competitor.name, language=language, country=country
                    )
                    
                    # Collect RSS statistics
                    rss_stats = self.google_news_collector.get_statistics()
                    self.stats['filtering_stats']['rss_freshness_filtered'] += rss_stats['freshness_filtered']
                    self.stats['processing_stats']['rss_entries_processed'] += rss_stats['rss_entries_processed']
                    
                    # Convert to articles format and filter out Google News URLs
                    articles = []
                    for entry in entries:
                        # Skip any Google News URLs that might have slipped through
                        if 'news.google.com' in entry.url:
                            logger.debug(f"Skipping Google News URL in production: {entry.url}")
                            continue
                            
                        article = {
                            'title': entry.title,
                            'url': entry.url,
                            'summary': entry.summary,
                            'published': entry.published,
                            'source': entry.source,
                            'relevance_score': entry.relevance_score
                        }
                        articles.append(article)
                    
                    logger.info(f"📰 Found {len(articles)} articles for competitor: {competitor.name}")
                    self.stats['articles_found'] += len(articles)
                    
                    if not articles:
                        logger.warning(f"No articles found for competitor: {competitor.name}")
                        continue
                    
                    
                    # Process this competitor's articles end-to-end
                    competitor_results = await self._process_competitor_articles(
                        api, articles, competitor, target.keywords, target_name
                    )
                    all_results.extend(competitor_results)
                    
                    # ADDITIONAL: Process competitor social media (if handles available)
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

    async def _process_keyword_articles(self, api: LaravelAPIClient, articles: List[dict], keyword, competitors: List, target_name: str) -> List[CrawlResult]:
        """Process articles for a single keyword end-to-end"""
        logger.info(f"🔄 Processing {len(articles)} articles for keyword: {keyword.phrase}")
        
        if not articles:
            return []
        
        # Create CrawlTarget objects from the URLs we found
        url_targets = []
        for article in articles:
            # Double-check: Skip any Google News URLs that might have slipped through
            if 'news.google.com' in article['url']:
                logger.debug(f"Skipping Google News URL in crawl target creation: {article['url']}")
                continue
                
            # Create a source for each URL
            source = Source(
                name=f"News: {article['title'][:50]}..." if article['title'] else "News Article",
                type=SourceType.NEWS,
                url=article['url'],
                is_active=True
            )
            
            # Create a CrawlTarget for this URL
            url_target = CrawlTarget(
                source=source,
                keywords=[keyword],  # Only this keyword
                competitors=competitors,
                priority=1
            )
            url_targets.append(url_target)
        
        logger.info(f"🕷️ Created {len(url_targets)} crawl targets from news articles")
        
        # Now use the existing crawler infrastructure to crawl these targets
        results = []
        for url_target in url_targets:
            try:
                # Use the existing crawler selection and crawling logic
                domain = urlparse(url_target.source.url).netloc
                crawler_type = self.targeted_crawler.crawler_selector.select_crawler(
                    url_target.source.url, domain
                )
                
                # Track crawl attempt
                self.stats['processing_stats']['crawl_attempts'] += 1
                
                # Crawl using the appropriate crawler
                if crawler_type == "web":
                    crawl_result = await self.targeted_crawler._crawl_with_web(url_target.source.url)
                else:
                    crawl_result = await self.targeted_crawler._crawl_with_playwright(url_target.source.url)
                
                if crawl_result and crawl_result.get('content'):
                    self.stats['processing_stats']['crawl_successes'] += 1
                    
                    # Create CrawlResult
                    crawl_result_obj = CrawlResult(
                        source_id=None,  # Will be set by Laravel
                        source_name=url_target.source.name,
                        source_type=url_target.source.type,
                        source_url=url_target.source.url,
                        title=crawl_result.get('title', ''),
                        content=crawl_result.get('content', ''),
                        url=url_target.source.url,
                        published_at=crawl_result.get('published_at'),
                        language=crawl_result.get('language', 'fr'),
                        crawl_status=CrawlStatus.COMPLETED,
                        captured_at=datetime.now()
                    )
                    
                    # Add keyword and competitor associations
                    if url_target.keywords:
                        crawl_result_obj.keyword_ids = [kw.id for kw in url_target.keywords if kw.id]
                    if url_target.competitors:
                        crawl_result_obj.competitor_ids = [comp.id for comp in url_target.competitors if comp.id]
                    
                    results.append(crawl_result_obj)
                    self.stats['urls_crawled'] += 1
                    
            except Exception as e:
                self.stats['processing_stats']['crawl_failures'] += 1
                logger.error(f"Error crawling URL {url_target.source.url}: {e}")
                continue
        
        # Process through NLP pipeline
        processed_results = []
        if results:
            processed_results = await self._process_through_pipeline(results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=[keyword],
                competitors=competitors,
                priority=1
            ))
            
            # Send results to API
            await self._send_results_to_api(api, processed_results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=[keyword],
                competitors=competitors,
                priority=1
            ))
            
            logger.info(f"✅ Completed processing keyword '{keyword.phrase}': {len(processed_results)} results")
        else:
            logger.warning(f"No results to process for keyword: {keyword.phrase}")
        
        return processed_results

    async def _process_competitor_articles(self, api: LaravelAPIClient, articles: List[dict], competitor, keywords: List, target_name: str) -> List[CrawlResult]:
        """Process articles for a single competitor end-to-end"""
        logger.info(f"🔄 Processing {len(articles)} articles for competitor: {competitor.name}")
        
        if not articles:
            return []
        
        # Create CrawlTarget objects from the URLs we found
        url_targets = []
        for article in articles:
            # Double-check: Skip any Google News URLs that might have slipped through
            if 'news.google.com' in article['url']:
                logger.debug(f"Skipping Google News URL in crawl target creation: {article['url']}")
                continue
                
            # Create a source for each URL
            source = Source(
                name=f"News: {article['title'][:50]}..." if article['title'] else "News Article",
                type=SourceType.NEWS,
                url=article['url'],
                is_active=True
            )
            
            # Create a CrawlTarget for this URL
            url_target = CrawlTarget(
                source=source,
                keywords=keywords,
                competitors=[competitor],  # Only this competitor
                priority=1
            )
            url_targets.append(url_target)
        
        logger.info(f"🕷️ Created {len(url_targets)} crawl targets from news articles")
        
        # Now use the existing crawler infrastructure to crawl these targets
        results = []
        for url_target in url_targets:
            try:
                # Use the existing crawler selection and crawling logic
                domain = urlparse(url_target.source.url).netloc
                crawler_type = self.targeted_crawler.crawler_selector.select_crawler(
                    url_target.source.url, domain
                )
                
                # Track crawl attempt
                self.stats['processing_stats']['crawl_attempts'] += 1
                
                # Crawl using the appropriate crawler
                if crawler_type == "web":
                    crawl_result = await self.targeted_crawler._crawl_with_web(url_target.source.url)
                else:
                    crawl_result = await self.targeted_crawler._crawl_with_playwright(url_target.source.url)
                
                if crawl_result and crawl_result.get('content'):
                    self.stats['processing_stats']['crawl_successes'] += 1
                    
                    # Create CrawlResult
                    crawl_result_obj = CrawlResult(
                        source_id=None,  # Will be set by Laravel
                        source_name=url_target.source.name,
                        source_type=url_target.source.type,
                        source_url=url_target.source.url,
                        title=crawl_result.get('title', ''),
                        content=crawl_result.get('content', ''),
                        url=url_target.source.url,
                        published_at=crawl_result.get('published_at'),
                        language=crawl_result.get('language', 'fr'),
                        crawl_status=CrawlStatus.COMPLETED,
                        captured_at=datetime.now()
                    )
                    
                    # Add keyword and competitor associations
                    if url_target.keywords:
                        crawl_result_obj.keyword_ids = [kw.id for kw in url_target.keywords if kw.id]
                    if url_target.competitors:
                        crawl_result_obj.competitor_ids = [comp.id for comp in url_target.competitors if comp.id]
                    
                    results.append(crawl_result_obj)
                    self.stats['urls_crawled'] += 1
                    
            except Exception as e:
                self.stats['processing_stats']['crawl_failures'] += 1
                logger.error(f"Error crawling URL {url_target.source.url}: {e}")
                continue
        
        # Process through NLP pipeline
        processed_results = []
        if results:
            processed_results = await self._process_through_pipeline(results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
            
            # Send results to API
            await self._send_results_to_api(api, processed_results, CrawlTarget(
                source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
            
            logger.info(f"✅ Completed processing competitor '{competitor.name}': {len(processed_results)} results")
        else:
            logger.warning(f"No results to process for competitor: {competitor.name}")
        
        return processed_results

    async def _process_competitor_social_media(self, api: LaravelAPIClient, competitor, keywords: List, target_name: str) -> List[CrawlResult]:
        """Process competitor social media end-to-end"""
        logger.info(f"📱 Processing social media for competitor: {competitor.name}")
        
        try:
            # Create a social media source
            social_source = Source(
                name=f"Social Media for {competitor.name}",
                type=SourceType.COMPETITOR_SOCIAL,
                is_active=True
            )
            
            # Use the social media crawler
            social_results = await self.social_media_crawler.crawl(
                source=social_source,
                keywords=[competitor.name],
                competitor=competitor
            )
            
            logger.info(f"📱 Found {len(social_results)} social media posts for competitor: {competitor.name}")
            
            if not social_results:
                logger.warning(f"No social media posts found for competitor: {competitor.name}")
                return []
            
            # Process results through the NLP pipeline
            processed_results = await self._process_through_pipeline(social_results, CrawlTarget(
                source=social_source,
                keywords=keywords,
                competitors=[competitor],
                priority=1
            ))
            
            # Send results to API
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

    async def _process_through_pipeline(self, results: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        """Process results through the NLP pipeline (excluding semantic matcher)"""
        if not results:
            return []
        
        logger.info(f"🧠 Processing {len(results)} results through NLP pipeline")
        
        processed_results = []
        for result in results:
            try:
                # Content Analysis
                if self.content_analyzer:
                    result = await self.content_analyzer.analyze_content(result, target)
                    if result and hasattr(result, 'analysis_metadata') and result.analysis_metadata:
                        detected_language = result.analysis_metadata.get('language_detected', result.language)
                        # Truncate language to max 5 chars for Laravel validation
                        result.language = detected_language[:5] if detected_language else 'fr'
                
                # Skip processing if result is None after content analysis
                if result is None:
                    logger.debug("Skipping result processing - result is None after content analysis")
                    continue
                
                # Quality Scoring
                if self.quality_scorer:
                    try:
                        quality_score = await self.quality_scorer.score_quality(result)
                        if quality_score is not None:
                            result.metadata['quality_score'] = quality_score
                    except Exception as e:
                        logger.error(f"Error in quality scoring: {e}")
                        logger.debug(f"Result type: {type(result)}")
                        logger.debug(f"Result content: {getattr(result, 'content', 'No content attribute')}")
                
                # Sentiment Analysis
                if self.sentiment_analyzer:
                    try:
                        sentiment = await self.sentiment_analyzer.analyze_sentiment(result)
                        if sentiment:
                            result.sentiment = sentiment
                    except Exception as e:
                        logger.error(f"Error in sentiment analysis: {e}")
                        logger.debug(f"SentimentAnalyzer type: {type(self.sentiment_analyzer)}")
                        logger.debug(f"SentimentAnalyzer methods: {[method for method in dir(self.sentiment_analyzer) if not method.startswith('_')]}")
                
                # Topic Extraction
                if self.topic_extractor:
                    topics = await self.topic_extractor.extract_topics(result)
                    if topics:
                        result.topics = topics
                
                # Entity Extraction
                if self.entity_extractor:
                    entities = self.entity_extractor.extract_entities_sync(result)
                    if entities:
                        result.entities = entities
                
                # Geographic Focus
                if self.geographic_processor:
                    geo_focus = self.geographic_processor.analyze_geographic_relevance_sync(result)
                    if geo_focus:
                        result.metadata['geographic_focus'] = geo_focus
                
                # Source Location Extraction
                if self.source_location_extractor:
                    source_location = self.source_location_extractor.get_source_location_sync(result)
                    if source_location:
                        result.metadata['source_location_analysis'] = source_location
                
                # Freshness filtering now handled at RSS level - no need for pipeline filtering
                processed_results.append(result)
                
            except Exception as e:
                logger.error(f"Error processing result {result.url} through pipeline: {e}")
                # Still include the result even if pipeline processing fails
                # Freshness filtering already handled at RSS level
                processed_results.append(result)
                continue
        
        # Duplicate Filtering (process all results together)
        if self.duplicate_filter:
            try:
                filtered_results = []
                duplicate_filtered_count = 0
                for result in processed_results:
                    filtered_result = await self.duplicate_filter.filter_duplicates(result)
                    if filtered_result:
                        filtered_results.append(filtered_result)
                    else:
                        duplicate_filtered_count += 1
                
                # Track duplicate filtering statistics
                self.stats['filtering_stats']['duplicate_filtered'] += duplicate_filtered_count
                logger.info(f"📊 Pipeline processing complete: {len(filtered_results)} results after filtering")
                return filtered_results
            except Exception as e:
                logger.error(f"Error in duplicate filtering: {e}")
                return processed_results
        else:
            logger.warning("Duplicate filter not available, skipping duplicate filtering")
            return processed_results

    async def _send_results_to_api(self, api: LaravelAPIClient, results: List[CrawlResult], target: CrawlTarget = None):
        """Send results back to Laravel API using the fixed laravel_client methods"""
        logger.info(f"📤 Sending {len(results)} results to Laravel API")
        
        try:
            # Use the fixed laravel_client methods for each result
            success_count = 0
            for result in results:
                try:
                    # Create a temporary target if none provided
                    if target is None:
                        temp_target = CrawlTarget(
                            source=Source(name="temp", type=SourceType.NEWS, url="temp", is_active=True),
                            keywords=[],
                            competitors=[],
                            priority=1
                        )
                    else:
                        temp_target = target
                        
                    success = await api.save_captured_information(result, temp_target)
                    if success:
                        success_count += 1
                        self.stats['results_saved'] += 1
                except Exception as e:
                    logger.error(f"Error sending individual result to API: {e}")
                    self.stats['api_errors'] += 1
            
            logger.info(f"✅ Successfully sent {success_count}/{len(results)} results to API")
            
        except Exception as e:
            logger.error(f"Error sending results to API: {e}")
            self.stats['api_errors'] += 1

    def _log_statistics(self):
        """Log final statistics with detailed breakdown"""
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
        
        # Detailed filtering statistics
        logger.info("📊 Detailed Filtering Statistics:")
        logger.info(f"   RSS entries processed: {self.stats['processing_stats']['rss_entries_processed']}")
        logger.info(f"   RSS freshness filtered: {self.stats['filtering_stats']['rss_freshness_filtered']}")
        logger.info(f"   Duplicate filtered: {self.stats['filtering_stats']['duplicate_filtered']}")
        logger.info(f"   Quality filtered: {self.stats['filtering_stats']['quality_filtered']}")
        logger.info(f"   Content analyzer filtered: {self.stats['filtering_stats']['content_analyzer_filtered']}")
        logger.info(f"   Sentiment filtered: {self.stats['filtering_stats']['sentiment_filtered']}")
        logger.info(f"   Geographic filtered: {self.stats['filtering_stats']['geographic_filtered']}")
        logger.info(f"   Other filtered: {self.stats['filtering_stats']['other_filtered']}")
        
        # Processing statistics
        logger.info("📊 Processing Statistics:")
        logger.info(f"   Crawl attempts: {self.stats['processing_stats']['crawl_attempts']}")
        logger.info(f"   Crawl successes: {self.stats['processing_stats']['crawl_successes']}")
        logger.info(f"   Crawl failures: {self.stats['processing_stats']['crawl_failures']}")
        if self.stats['processing_stats']['crawl_attempts'] > 0:
            crawl_success_rate = (self.stats['processing_stats']['crawl_successes'] / self.stats['processing_stats']['crawl_attempts']) * 100
            logger.info(f"   Crawl success rate: {crawl_success_rate:.1f}%")
    
    def get_enhanced_statistics(self) -> dict:
        """Get enhanced statistics for API consumption"""
        stats = self.stats.copy()
        
        # Calculate derived metrics
        if stats['articles_found'] > 0:
            stats['overall_success_rate'] = (stats['results_saved'] / stats['articles_found']) * 100
        else:
            stats['overall_success_rate'] = 0
            
        if stats['processing_stats']['crawl_attempts'] > 0:
            stats['crawl_success_rate'] = (stats['processing_stats']['crawl_successes'] / stats['processing_stats']['crawl_attempts']) * 100
        else:
            stats['crawl_success_rate'] = 0
            
        # Calculate total filtered
        stats['filtering_stats']['total_filtered'] = (
            stats['filtering_stats']['rss_freshness_filtered'] +
            stats['filtering_stats']['duplicate_filtered'] +
            stats['filtering_stats']['quality_filtered'] +
            stats['filtering_stats']['content_analyzer_filtered'] +
            stats['filtering_stats']['sentiment_filtered'] +
            stats['filtering_stats']['geographic_filtered'] +
            stats['filtering_stats']['other_filtered']
        )
        
        # Add timing information
        if stats['start_time'] and stats['end_time']:
            stats['total_runtime_seconds'] = (stats['end_time'] - stats['start_time']).total_seconds()
        else:
            stats['total_runtime_seconds'] = 0
            
        return stats


async def main():
    """Main entry point"""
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
    
    args = parser.parse_args()
    
    # Initialize and run crawler
    crawler = ProductionNewsCrawler(
        config_path=args.config,
        mode=args.mode,
        config_source=args.config_source,
        laravel_url=args.laravel_url,
        laravel_token=args.laravel_token
    )
    
    # If execution ID is provided, this is a continuous crawler execution
    if args.execution_id:
        logger.info(f"🎯 Starting execution {args.execution_id}")
        
        # Parse specific targets if provided
        specific_targets = None
        if args.targets:
            try:
                specific_targets = json.loads(args.targets)
                logger.info(f"📋 Processing {len(specific_targets)} specific targets")
            except json.JSONDecodeError as e:
                logger.error(f"Invalid targets JSON: {e}")
                return
        
        # Run with execution tracking
        result = await crawler.run_with_execution_tracking(args.execution_id, specific_targets)
        
        # Output structured results for continuous crawler service
        print(json.dumps({
            'execution_id': args.execution_id,
            'status': 'completed',
            'results_found': result.get('total_articles_found', 0),
            'results_saved': result.get('total_results_saved', 0),
            'execution_time_seconds': result.get('total_runtime_seconds', 0),
            'targets_processed': result.get('targets_processed', 0)
        }))
    else:
        # Regular execution
        await crawler.run()


if __name__ == "__main__":
    asyncio.run(main())
