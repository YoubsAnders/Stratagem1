#!/usr/bin/env python3
"""
Optimized Generic News Resolver with Performance Improvements
- Parallel crawler execution
- Smart caching
- Reduced delays
- Better error handling
"""

import logging
import asyncio
import random
from typing import List, Optional, Dict, Any
from dataclasses import dataclass
from concurrent.futures import ThreadPoolExecutor
import time

# Import individual crawlers
from .google_news_rss import GoogleNewsRSSCrawler
from .newsapi_crawler import NewsAPICrawler

logger = logging.getLogger(__name__)

@dataclass
class NewsEntry:
    """Unified news entry structure"""
    title: str
    url: str
    summary: str
    source: str
    published: str
    relevance_score: float = 0.0
    source_type: str = "unknown"
    original_data: Dict[str, Any] = None

@dataclass
class NewsSearchParams:
    """Parameters for news search"""
    query: str
    country: str = "CM"
    language: str = "fr,en"
    max_results: int = 50
    date_from: Optional[str] = None
    date_to: Optional[str] = None
    sort_by: str = "publishedAt"
    # Keyword/Competitor context for RSS entry linking
    keyword_id: Optional[str] = None
    competitor_id: Optional[str] = None
    trigger_type: Optional[str] = None

class OptimizedGenericNewsResolver:
    """Optimized generic news resolver with parallel execution and smart caching"""
    
    def __init__(self, config, laravel_client=None):
        # Handle both Config objects and dictionaries
        if hasattr(config, '__dict__'):
            # Store the full config object to pass to individual crawlers
            self.config = config
        else:
            self.config = config
        
        # Store Laravel client for RSS duplicate checking
        self.laravel_client = laravel_client
        self.crawlers = {}
        
        # Priority order: Free sources first, then paid
        # Yahoo RSS removed due to poor relevance filtering
        # Bing News API retired as of August 11, 2025
        self.crawler_priority = [
            ('google_news_rss', GoogleNewsRSSCrawler),
            ('newsapi', NewsAPICrawler)
        ]
        
        # Initialize crawlers based on available config
        self._initialize_crawlers()
        
        # Performance optimization settings
        self.max_concurrent_sources = 2  # Run sources in parallel
        self.min_delay_between_sources = 0.5  # Reduced delay
        self.max_delay_between_sources = 1.0  # Reduced delay
        self.enable_parallel_execution = True
        
        # Simple in-memory cache for recent queries
        self.query_cache = {}
        self.cache_ttl = 300  # 5 minutes cache
        
        # Statistics
        self.stats = {
            'total_requests': 0,
            'successful_requests': 0,
            'fallback_used': 0,
            'total_articles': 0,
            'free_sources_used': 0,
            'paid_sources_used': 0,
            'cache_hits': 0,
            'cache_misses': 0,
            'parallel_executions': 0,
            'sequential_executions': 0,
            'avg_response_time': 0.0
        }
    
    def _initialize_crawlers(self):
        """Initialize available news crawlers based on configuration"""
        
        # Google News RSS (Free - Priority 1) - WITH RSS DUPLICATE CHECKING
        if hasattr(self.config, 'google_news_rss'):
            google_news_config = self.config.google_news_rss
            is_enabled = getattr(google_news_config, 'enabled', True)
        else:
            google_news_config = self.config.get('google_news_rss', {})
            is_enabled = google_news_config.get('enabled', True)
            
        if is_enabled:
            self.crawlers['google_news_rss'] = GoogleNewsRSSCrawler(
                config=self.config,  # Pass full config object
                laravel_client=self.laravel_client  # Pass Laravel client for RSS duplicate checking
            )
            logger.info("✅ Google News RSS crawler initialized (Free) with RSS duplicate checking enabled" if self.laravel_client else "✅ Google News RSS crawler initialized (Free)")
        
        # NewsAPI.org (Paid - Priority 2)
        if hasattr(self.config, 'news_api'):
            newsapi_config = self.config.news_api
            is_enabled = newsapi_config.get('enabled', True)
            api_key = newsapi_config.get('api_key')
        else:
            newsapi_config = self.config.get('news_api', {})
            is_enabled = newsapi_config.get('enabled', True)
            api_key = newsapi_config.get('api_key')
            
        if is_enabled and api_key:
            # Create a mock config object for NewsAPI
            from types import SimpleNamespace
            from utils.anti_ban import AntiBanManager
            
            newsapi_crawler_config = SimpleNamespace()
            if hasattr(self.config, 'news_api'):
                newsapi_crawler_config.news_api = self.config.news_api
            else:
                newsapi_crawler_config.news_api = self.config.get('news_api', {})
            newsapi_crawler_config.anti_ban = SimpleNamespace()
            newsapi_crawler_config.anti_ban.rate_limit_ms = 1000
            
            # Add crawler config that base crawler expects
            newsapi_crawler_config.crawler = SimpleNamespace()
            newsapi_crawler_config.crawler.request_timeout = newsapi_config.get('timeout', 30)
            
            # Create anti-ban manager
            anti_ban_manager = AntiBanManager(newsapi_crawler_config)
            
            self.crawlers['newsapi'] = NewsAPICrawler(newsapi_crawler_config, anti_ban_manager)
            logger.info("✅ NewsAPI crawler initialized (Paid)")
        
        logger.info(f"📊 Initialized {len(self.crawlers)} news crawlers")
    
    async def search_news(self, params: NewsSearchParams, max_sources: int = 2) -> List[NewsEntry]:
        """Optimized news search with parallel execution and caching"""
        start_time = time.time()
        self.stats['total_requests'] += 1
        
        # Check cache first
        cache_key = f"{params.query}:{params.country}:{params.language}:{params.max_results}"
        if cache_key in self.query_cache:
            cache_time, cached_articles = self.query_cache[cache_key]
            if time.time() - cache_time < self.cache_ttl:
                logger.info(f"💾 Cache hit for query: {params.query}")
                self.stats['cache_hits'] += 1
                return cached_articles
        
        self.stats['cache_misses'] += 1
        
        # Get available crawlers
        available_crawlers = []
        for crawler_name, crawler_class in self.crawler_priority:
            if crawler_name in self.crawlers and len(available_crawlers) < max_sources:
                crawler = self.crawlers[crawler_name]
                if crawler.is_enabled:
                    available_crawlers.append((crawler_name, crawler))
        
        if not available_crawlers:
            logger.warning("⚠️ No available crawlers found")
            return []
        
        logger.info(f"🚀 Searching with {len(available_crawlers)} crawlers: {[name for name, _ in available_crawlers]}")
        
        # Use intelligent fallback strategy: try Google News RSS first, then NewsAPI only if needed
        # Always try primary source (Google News RSS) first, then fallback to NewsAPI if no results
        all_articles = await self._search_with_intelligent_fallback(available_crawlers, params)
        self.stats['sequential_executions'] += 1
        logger.info("🎯 Using intelligent fallback strategy (primary first, fallback only if needed)")
        
        # Process results
        unique_articles = self._remove_duplicates(all_articles)
        unique_articles.sort(key=lambda x: x.relevance_score, reverse=True)
        final_articles = unique_articles[:params.max_results]
        
        # Cache results
        self.query_cache[cache_key] = (time.time(), final_articles)
        
        # Update statistics
        response_time = time.time() - start_time
        self.stats['successful_requests'] += 1
        self.stats['total_articles'] += len(final_articles)
        self.stats['avg_response_time'] = (
            (self.stats['avg_response_time'] * (self.stats['successful_requests'] - 1) + response_time) 
            / self.stats['successful_requests']
        )
        
        logger.info(f"🎯 Found {len(final_articles)} articles in {response_time:.2f}s")
        return final_articles
    
    async def _search_parallel(self, crawlers: List[tuple], params: NewsSearchParams) -> List[NewsEntry]:
        """Execute crawlers in parallel for maximum performance"""
        logger.info("⚡ Executing crawlers in parallel")
        
        async def search_with_crawler(crawler_name: str, crawler):
            """Search with a single crawler"""
            try:
                logger.info(f"🔍 Parallel search: {crawler.get_source_name()}")
                async with crawler:
                    articles = await crawler.search_news(
                        params.query, 
                        params.country, 
                        params.language, 
                        params.max_results,
                        keyword_id=params.keyword_id,
                        competitor_id=params.competitor_id,
                        trigger_type=params.trigger_type
                    )
                
                logger.info(f"✅ {crawler.get_source_name()} found {len(articles)} articles")
                return articles, crawler_name
                
            except Exception as e:
                logger.error(f"❌ Error with {crawler_name}: {e}")
                return [], crawler_name
        
        # Execute all crawlers in parallel
        tasks = [search_with_crawler(name, crawler) for name, crawler in crawlers]
        results = await asyncio.gather(*tasks, return_exceptions=True)
        
        # Collect results
        all_articles = []
        used_sources = []
        free_sources_used = 0
        paid_sources_used = 0
        
        for result in results:
            if isinstance(result, Exception):
                logger.error(f"❌ Parallel execution error: {result}")
                continue
                
            articles, crawler_name = result
            if articles:
                # Convert dict articles to NewsEntry objects
                converted_articles = []
                for article in articles:
                    if isinstance(article, dict):
                        # Convert dict to NewsEntry object
                        news_entry = NewsEntry(
                            title=article.get('title', ''),
                            url=article.get('url', ''),
                            summary=article.get('summary', '') or article.get('description', ''),
                            source=article.get('source', ''),
                            published=article.get('published', '') or article.get('published_at', ''),
                            relevance_score=article.get('relevance_score', 1.0),
                            source_type=article.get('source_type', crawler_name),
                            original_data=article.get('original_data', {})
                        )
                        converted_articles.append(news_entry)
                    else:
                        # Already a NewsEntry object
                        converted_articles.append(article)
                
                all_articles.extend(converted_articles)
                used_sources.append(crawler_name)
                
                # Track free vs paid usage
                if crawler_name == 'google_news_rss':
                    free_sources_used += 1
                elif crawler_name == 'newsapi':
                    paid_sources_used += 1
        
        self.stats['free_sources_used'] += free_sources_used
        self.stats['paid_sources_used'] += paid_sources_used
        
        if len(used_sources) > 1:
            self.stats['fallback_used'] += 1
        
        logger.info(f"📊 Parallel execution: {len(used_sources)} sources, {len(all_articles)} total articles")
        return all_articles
    
    async def _search_sequential(self, crawlers: List[tuple], params: NewsSearchParams) -> List[NewsEntry]:
        """Execute crawlers sequentially (fallback method)"""
        logger.info("🔄 Executing crawlers sequentially")
        
        all_articles = []
        used_sources = []
        free_sources_used = 0
        paid_sources_used = 0
        
        for crawler_name, crawler in crawlers:
            try:
                logger.info(f"🔍 Sequential search: {crawler.get_source_name()}")
                
                async with crawler:
                    articles = await crawler.search_news(
                        params.query, 
                        params.country, 
                        params.language, 
                        params.max_results,
                        keyword_id=params.keyword_id,
                        competitor_id=params.competitor_id,
                        trigger_type=params.trigger_type
                    )
                
                if articles:
                    all_articles.extend(articles)
                    used_sources.append(crawler_name)
                    
                    # Track free vs paid usage
                    if crawler_name == 'google_news_rss':
                        free_sources_used += 1
                    elif crawler_name == 'newsapi':
                        paid_sources_used += 1
                    
                    logger.info(f"✅ {crawler.get_source_name()} found {len(articles)} articles")
                    
                    # If we have enough articles, we can stop early
                    if len(all_articles) >= params.max_results:
                        break
                else:
                    logger.warning(f"⚠️ {crawler.get_source_name()} returned no articles")
                
                # Reduced delay between sources
                if len(used_sources) < len(crawlers):
                    delay = random.uniform(self.min_delay_between_sources, self.max_delay_between_sources)
                    await asyncio.sleep(delay)
                    
            except Exception as e:
                logger.error(f"❌ Error with {crawler_name}: {e}")
                continue
        
        self.stats['free_sources_used'] += free_sources_used
        self.stats['paid_sources_used'] += paid_sources_used
        
        if len(used_sources) > 1:
            self.stats['fallback_used'] += 1
        
        logger.info(f"📊 Sequential execution: {len(used_sources)} sources, {len(all_articles)} total articles")
        return all_articles
    
    async def _search_with_fallback(self, primary_crawlers: List[tuple], params: NewsSearchParams) -> List[NewsEntry]:
        """Execute primary crawler with intelligent fallback to NewsAPI if needed"""
        logger.info("🎯 Using intelligent fallback strategy")
        
        all_articles = []
        used_sources = []
        free_sources_used = 0
        paid_sources_used = 0
        
        # Try primary crawler first (usually Google News RSS)
        for crawler_name, crawler in primary_crawlers:
            try:
                logger.info(f"🔍 Primary search: {crawler.get_source_name()}")
                
                async with crawler:
                    articles = await crawler.search_news(
                        params.query, 
                        params.country, 
                        params.language, 
                        params.max_results,
                        keyword_id=params.keyword_id,
                        competitor_id=params.competitor_id,
                        trigger_type=params.trigger_type
                    )
                
                if articles:
                    all_articles.extend(articles)
                    used_sources.append(crawler_name)
                    
                    if crawler_name == 'google_news_rss':
                        free_sources_used += 1
                    elif crawler_name == 'newsapi':
                        paid_sources_used += 1
                    
                    logger.info(f"✅ {crawler.get_source_name()} found {len(articles)} articles")
                    break  # Success - no need for fallback
                else:
                    logger.warning(f"⚠️ {crawler.get_source_name()} returned no articles, checking fallback...")
                    
            except Exception as e:
                logger.error(f"❌ Error with {crawler_name}: {e}")
                logger.info("🔄 Checking fallback options...")
        
        # If primary crawler failed or returned no results, try NewsAPI fallback
        if not all_articles and 'newsapi' not in [name for name, _ in primary_crawlers]:
            logger.info("🔄 Primary crawler failed/empty, trying NewsAPI fallback...")
            
            # Check if NewsAPI is available as fallback
            if hasattr(self.config, 'news_api'):
                newsapi_config = self.config.news_api
                is_enabled = newsapi_config.get('enabled', True)
                api_key = newsapi_config.get('api_key')
            else:
                newsapi_config = self.config.get('news_api', {})
                is_enabled = newsapi_config.get('enabled', True)
                api_key = newsapi_config.get('api_key')
                
            if is_enabled and api_key:
                try:
                    from types import SimpleNamespace
                    from utils.anti_ban import AntiBanManager
                    
                    # Create NewsAPI crawler on-demand
                    newsapi_config_obj = SimpleNamespace()
                    newsapi_config_obj.news_api = newsapi_config
                    newsapi_config_obj.anti_ban = SimpleNamespace()
                    newsapi_config_obj.anti_ban.rate_limit_ms = 1000
                    
                    anti_ban_manager = AntiBanManager(newsapi_config_obj)
                    newsapi_crawler = NewsAPICrawler(newsapi_config_obj, anti_ban_manager)
                    
                    logger.info("🆘 Fallback: Trying NewsAPI as backup crawler")
                    
                    async with newsapi_crawler:
                        fallback_articles = await newsapi_crawler.search_news(
                            params.query, 
                            params.country, 
                            params.language, 
                            params.max_results
                        )
                    
                    if fallback_articles:
                        all_articles.extend(fallback_articles)
                        used_sources.append('newsapi_fallback')
                        paid_sources_used += 1
                        logger.info(f"✅ NewsAPI fallback found {len(fallback_articles)} articles")
                    else:
                        logger.warning("⚠️ NewsAPI fallback also returned no articles")
                        
                except Exception as e:
                    logger.error(f"❌ NewsAPI fallback failed: {e}")
            else:
                logger.info("⚠️ NewsAPI fallback not available (no API key or disabled)")
        
        self.stats['free_sources_used'] += free_sources_used
        self.stats['paid_sources_used'] += paid_sources_used
        
        if len(used_sources) > 1:
            self.stats['fallback_used'] += 1
        
        logger.info(f"📊 Fallback execution: {len(used_sources)} sources, {len(all_articles)} total articles")
        return all_articles
    
    async def _search_with_intelligent_fallback(self, crawlers: List[tuple], params: NewsSearchParams) -> List[NewsEntry]:
        """Intelligent fallback: try Google News RSS first, only use NewsAPI if primary fails or returns no results"""
        logger.info("🎯 Using intelligent fallback strategy")
        
        all_articles = []
        used_sources = []
        free_sources_used = 0
        paid_sources_used = 0
        
        # Sort crawlers by priority (Google News RSS first, then NewsAPI)
        primary_crawlers = []
        fallback_crawlers = []
        
        for crawler_name, crawler in crawlers:
            if crawler_name == 'google_news_rss':
                primary_crawlers.append((crawler_name, crawler))
            elif crawler_name == 'newsapi':
                fallback_crawlers.append((crawler_name, crawler))
        
        # Try primary crawler first (Google News RSS)
        primary_success = False
        for crawler_name, crawler in primary_crawlers:
            try:
                logger.info(f"🔍 Primary search: {crawler.get_source_name()}")
                
                async with crawler:
                    articles = await crawler.search_news(
                        params.query, 
                        params.country, 
                        params.language, 
                        params.max_results,
                        keyword_id=params.keyword_id,
                        competitor_id=params.competitor_id,
                        trigger_type=params.trigger_type
                    )
                
                logger.info(f"🔍 After search_news call: {crawler.get_source_name()} returned {len(articles) if articles else 0} articles")
                if hasattr(crawler, 'last_processing_metadata'):
                    logger.info(f"🔍 Metadata immediately after search_news: {crawler.last_processing_metadata}")
                
                if articles and len(articles) > 0:
                    # Convert dict articles to NewsEntry objects if needed
                    converted_articles = []
                    for article in articles:
                        if isinstance(article, dict):
                            news_entry = NewsEntry(
                                title=article.get('title', ''),
                                url=article.get('url', ''),
                                summary=article.get('summary', '') or article.get('description', ''),
                                source=article.get('source', ''),
                                published=article.get('published', '') or article.get('published_at', ''),
                                relevance_score=article.get('relevance_score', 1.0),
                                source_type=article.get('source_type', crawler_name),
                                original_data=article.get('original_data', {})
                            )
                            converted_articles.append(news_entry)
                        else:
                            converted_articles.append(article)
                    
                    all_articles.extend(converted_articles)
                    used_sources.append(crawler_name)
                    free_sources_used += 1
                    primary_success = True
                    
                    logger.info(f"✅ {crawler.get_source_name()} found {len(articles)} articles - no fallback needed")
                    break  # Success with primary source - no need for fallback
                else:
                    # Check if Google News RSS had entries but they were all duplicates
                    if hasattr(crawler, 'last_processing_metadata'):
                        metadata = crawler.last_processing_metadata
                        logger.info(f"🔍 Checking {crawler.get_source_name()} metadata: {metadata}")
                        
                        if metadata.get('all_were_duplicates', False):
                            logger.info(f"🔄 {crawler.get_source_name()} found {metadata.get('total_rss_entries_found', 0)} RSS entries but all were duplicates - skipping NewsAPI fallback")
                            primary_success = True  # Consider this a success to skip fallback
                            break
                        elif metadata.get('had_rss_entries', False):
                            logger.info(f"🔍 {crawler.get_source_name()} found {metadata.get('total_rss_entries_found', 0)} RSS entries, {metadata.get('new_entries_after_duplicate_filter', 0)} after duplicate filtering")
                    else:
                        logger.info(f"🔍 {crawler.get_source_name()} has no metadata attribute")
                    
                    logger.warning(f"⚠️ {crawler.get_source_name()} returned no articles")
                    
            except Exception as e:
                logger.error(f"❌ Error with primary source {crawler_name}: {e}")
        
        # Only use fallback if primary failed or returned no results
        if not primary_success and fallback_crawlers:
            logger.info("🔄 Primary source failed/empty, trying NewsAPI fallback...")
            
            for crawler_name, crawler in fallback_crawlers:
                try:
                    logger.info(f"🆘 Fallback search: {crawler.get_source_name()}")
                    
                    async with crawler:
                        fallback_articles = await crawler.search_news(
                            params.query, 
                            params.country, 
                            params.language, 
                            params.max_results
                        )
                    
                    if fallback_articles and len(fallback_articles) > 0:
                        # Convert dict articles to NewsEntry objects if needed
                        converted_articles = []
                        for article in fallback_articles:
                            if isinstance(article, dict):
                                news_entry = NewsEntry(
                                    title=article.get('title', ''),
                                    url=article.get('url', ''),
                                    summary=article.get('summary', '') or article.get('description', ''),
                                    source=article.get('source', ''),
                                    published=article.get('published', '') or article.get('published_at', ''),
                                    relevance_score=article.get('relevance_score', 1.0),
                                    source_type=article.get('source_type', crawler_name),
                                    original_data=article.get('original_data', {})
                                )
                                converted_articles.append(news_entry)
                            else:
                                converted_articles.append(article)
                        
                        all_articles.extend(converted_articles)
                        used_sources.append(crawler_name)
                        paid_sources_used += 1
                        
                        logger.info(f"✅ NewsAPI fallback found {len(fallback_articles)} articles")
                        break  # Success with fallback
                    else:
                        logger.warning(f"⚠️ {crawler.get_source_name()} fallback also returned no articles")
                        
                except Exception as e:
                    logger.error(f"❌ Error with fallback source {crawler_name}: {e}")
        elif primary_success:
            logger.info("🎯 Primary source successful - fallback not needed")
        else:
            logger.warning("⚠️ No fallback sources available")
        
        # Update statistics
        self.stats['free_sources_used'] += free_sources_used
        self.stats['paid_sources_used'] += paid_sources_used
        
        if len(used_sources) > 1:
            self.stats['fallback_used'] += 1
        
        # Log the strategy used
        if primary_success:
            logger.info(f"📊 Intelligent fallback: Primary source successful, {len(all_articles)} articles")
        elif used_sources:
            logger.info(f"📊 Intelligent fallback: Fallback used, {len(used_sources)} sources, {len(all_articles)} articles")
        else:
            logger.warning(f"📊 Intelligent fallback: All sources failed, 0 articles")
        
        return all_articles
    
    def _remove_duplicates(self, articles: List[NewsEntry]) -> List[NewsEntry]:
        """Remove duplicate articles based on URL (optimized)"""
        seen_urls = set()
        unique_articles = []
        
        for article in articles:
            if article.url not in seen_urls:
                seen_urls.add(article.url)
                unique_articles.append(article)
        
        duplicates_removed = len(articles) - len(unique_articles)
        if duplicates_removed > 0:
            logger.info(f"🗑️ Removed {duplicates_removed} duplicate articles")
        
        return unique_articles
    
    def get_statistics(self) -> Dict[str, Any]:
        """Get comprehensive statistics"""
        stats = self.stats.copy()
        
        # Calculate derived metrics
        if stats['total_requests'] > 0:
            stats['success_rate'] = (stats['successful_requests'] / stats['total_requests']) * 100
        else:
            stats['success_rate'] = 0
            
        if stats['total_requests'] > 0:
            stats['cache_hit_rate'] = (stats['cache_hits'] / stats['total_requests']) * 100
        else:
            stats['cache_hit_rate'] = 0
            
        if stats['successful_requests'] > 0:
            stats['avg_articles_per_request'] = stats['total_articles'] / stats['successful_requests']
        else:
            stats['avg_articles_per_request'] = 0
        
        return stats
    
    def get_stats(self) -> Dict[str, Any]:
        """Alias for get_statistics for backward compatibility"""
        return self.get_statistics()
    
    def clear_cache(self):
        """Clear the query cache"""
        self.query_cache.clear()
        logger.info("🗑️ Query cache cleared")
    
    def get_cache_info(self) -> Dict[str, Any]:
        """Get cache information"""
        return {
            'cache_size': len(self.query_cache),
            'cache_ttl': self.cache_ttl,
            'cache_hits': self.stats['cache_hits'],
            'cache_misses': self.stats['cache_misses']
        }

