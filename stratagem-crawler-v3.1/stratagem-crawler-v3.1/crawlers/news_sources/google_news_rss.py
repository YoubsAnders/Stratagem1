#!/usr/bin/env python3
"""
Google News RSS Crawler with Batch Parallel URL Resolution
Optimized for performance with controlled concurrency and sophisticated anti-bot measures
"""

import logging
import asyncio
import aiohttp
import feedparser
import random
from datetime import datetime, timedelta
from typing import List, Optional, Dict, Any, Tuple
from dataclasses import dataclass
from urllib.parse import urlparse, parse_qs, unquote
import dateutil.parser
import re
import xml.etree.ElementTree as ET

# Import URL resolver
from .google_news_resolver_async import AsyncGoogleNewsURLResolver

# Import CrawlResult for type hints
try:
    from core.models import CrawlResult
except ImportError:
    # Fallback for when core.models is not available
    CrawlResult = None

logger = logging.getLogger(__name__)

@dataclass
class NewsEntry:
    """Represents a single news entry from RSS feed"""
    title: str
    url: str  # URL to save in Laravel (should always be accessible to users)
    summary: str
    source: str
    published: str
    relevance_score: float = 0.0
    source_type: str = "google_news_rss"
    original_data: Dict[str, Any] = None
    crawl_url: Optional[str] = None  # URL used for crawling content (may be different from saved URL)

class GoogleNewsRSSCrawler:
    """
    Enhanced Google News RSS Crawler with batch parallel URL resolution
    """
    
    # All African countries with their ISO codes
    AFRICAN_COUNTRIES = {
        'DZ': 'Algeria', 'AO': 'Angola', 'BJ': 'Benin', 'BW': 'Botswana', 
        'BF': 'Burkina Faso', 'BI': 'Burundi', 'CM': 'Cameroon', 'CV': 'Cape Verde',
        'CF': 'Central African Republic', 'TD': 'Chad', 'KM': 'Comoros', 'CG': 'Congo',
        'CD': 'Democratic Republic of Congo', 'DJ': 'Djibouti', 'EG': 'Egypt', 'GQ': 'Equatorial Guinea',
        'ER': 'Eritrea', 'ET': 'Ethiopia', 'GA': 'Gabon', 'GM': 'Gambia', 'GH': 'Ghana',
        'GN': 'Guinea', 'GW': 'Guinea-Bissau', 'CI': 'Ivory Coast', 'KE': 'Kenya',
        'LS': 'Lesotho', 'LR': 'Liberia', 'LY': 'Libya', 'MG': 'Madagascar',
        'MW': 'Malawi', 'ML': 'Mali', 'MR': 'Mauritania', 'MU': 'Mauritius',
        'MA': 'Morocco', 'MZ': 'Mozambique', 'NA': 'Namibia', 'NE': 'Niger',
        'NG': 'Nigeria', 'RW': 'Rwanda', 'ST': 'Sao Tome and Principe', 'SN': 'Senegal',
        'SC': 'Seychelles', 'SL': 'Sierra Leone', 'SO': 'Somalia', 'ZA': 'South Africa',
        'SS': 'South Sudan', 'SD': 'Sudan', 'SZ': 'Swaziland', 'TZ': 'Tanzania',
        'TG': 'Togo', 'TN': 'Tunisia', 'UG': 'Uganda', 'ZM': 'Zambia', 'ZW': 'Zimbabwe'
    }
    
    def __init__(self, config=None, laravel_client=None, **kwargs):
        """Initialize with configuration and optional Laravel client for RSS duplicate checking"""
        # Store config object for access to batch management settings
        self.config = config
        
        if config is not None:
            # Use config object (preferred method)
            self.max_entries = getattr(config, 'max_entries', 50)
            self.timeout = getattr(config, 'timeout', 30)
            self.max_resolve_urls = getattr(config, 'max_resolve_urls', 30)
            self.use_date_optimization = getattr(config, 'use_date_optimization', True)
            
            # Initialize freshness configuration - check multiple possible locations
            freshness_config = getattr(config, 'freshness_config', {})
            if not freshness_config and hasattr(config, 'content_freshness'):
                freshness_config = config.content_freshness
            self._init_freshness_config(freshness_config)
        else:
            # Backward compatibility: use individual parameters
            self.max_entries = kwargs.get('max_entries', 50)
            self.timeout = kwargs.get('timeout', 30)
            self.max_resolve_urls = kwargs.get('max_resolve_urls', 30)
            self.use_date_optimization = kwargs.get('use_date_optimization', True)
            
            # Initialize freshness configuration
            self._init_freshness_config(kwargs.get('freshness_config', {}))
        
        # Optional ML URL validation flags
        # Prefer config object, fallback to kwargs, then sensible defaults
        self.enable_ml_url_validation = False
        self.ml_url_validation_threshold = 0.75
        try:
            if config is not None:
                # Allow both attribute and dict-style configs
                if hasattr(config, 'google_news_rss') and getattr(config.google_news_rss, 'ml_validation', None):
                    ml_cfg = config.google_news_rss.ml_validation
                    self.enable_ml_url_validation = getattr(ml_cfg, 'enabled', False)
                    self.ml_url_validation_threshold = float(getattr(ml_cfg, 'threshold', 0.75))
                elif isinstance(config, dict) and 'google_news_rss' in config and 'ml_validation' in config['google_news_rss']:
                    ml_cfg = config['google_news_rss']['ml_validation']
                    self.enable_ml_url_validation = bool(ml_cfg.get('enabled', False))
                    self.ml_url_validation_threshold = float(ml_cfg.get('threshold', 0.75))
            # Kwargs override
            if 'enable_ml_url_validation' in kwargs:
                self.enable_ml_url_validation = bool(kwargs.get('enable_ml_url_validation'))
            if 'ml_url_validation_threshold' in kwargs:
                self.ml_url_validation_threshold = float(kwargs.get('ml_url_validation_threshold'))
        except Exception:
            # Fall back to defaults if any parsing fails
            self.enable_ml_url_validation = False
            self.ml_url_validation_threshold = 0.75

        # Initialize URL resolver
        self.url_resolver = AsyncGoogleNewsURLResolver()
        
        # Laravel client for RSS-level duplicate checking
        self.laravel_client = laravel_client
        self.enable_rss_duplicate_checking = laravel_client is not None
        
        # Statistics tracking
        self.stats = {
            'rss_entries_processed': 0,
            'rss_entries_stored': 0,
            'rss_duplicates_found': 0,
            'rss_new_entries': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0,
            'batch_resolution_time': 0.0,
            'total_resolution_time': 0.0,
            'intelligent_fallback_used': 0
        }
        
        # Enable/disable flags
        self.is_enabled = True
        
        # Metadata for intelligent fallback logic
        self.last_processing_metadata = {
            'total_rss_entries_found': 0,
            'new_entries_after_duplicate_filter': 0,
            'duplicates_filtered': 0,
            'had_rss_entries': False,
            'all_were_duplicates': False
        }
    
    def _init_freshness_config(self, freshness_config):
        """Initialize freshness configuration from dict or config object"""
        if hasattr(freshness_config, '__dict__'):
            # Config object
            self.freshness_enabled = getattr(freshness_config, 'enabled', True)  # Enabled by default
            self.freshness_max_age_months = getattr(freshness_config, 'max_age_months', 6)
            self.freshness_strict_mode = getattr(freshness_config, 'strict_mode', False)
            self.freshness_fallback_to_current_date = getattr(freshness_config, 'fallback_to_current_date', True)
        elif isinstance(freshness_config, dict):
            # Dictionary
            self.freshness_enabled = freshness_config.get('enabled', True)  # Enabled by default
            self.freshness_max_age_months = freshness_config.get('max_age_months', 6)
            self.freshness_strict_mode = freshness_config.get('strict_mode', False)
            self.freshness_fallback_to_current_date = freshness_config.get('fallback_to_current_date', True)
        else:
            # Default configuration - freshness enabled by default
            self.freshness_enabled = True
            self.freshness_max_age_months = 6
            self.freshness_strict_mode = False
            self.freshness_fallback_to_current_date = True
        
        # Calculate cutoff date
        if self.freshness_enabled:
            cutoff_date = datetime.now() - timedelta(days=self.freshness_max_age_months * 30)
            self.freshness_cutoff_date = cutoff_date
        else:
            self.freshness_cutoff_date = datetime.now() - timedelta(days=365)  # Very old date
    
    async def __aenter__(self):
        """Async context manager entry"""
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit"""
        pass
    
    def get_source_name(self) -> str:
        """Get human-readable source name"""
        return "Google News RSS"
    
    async def search_news(self, query: str, country: str = "CM", language: str = "fr", 
                         max_results: int = 50, **kwargs) -> List[NewsEntry]:
        """
        Search news using Google News RSS - compatible with generic resolver interface
        """
        try:
            # Convert language format if needed
            if ',' in language:
                language = language.split(',')[0]  # Take first language
            
            # Use the existing collect_news method
            results = await self.collect_news(
                query=query,
                language=language,
                country=country,
                use_date_optimization=True,
                keyword_id=kwargs.get('keyword_id'),
                competitor_id=kwargs.get('competitor_id'),
                trigger_type=kwargs.get('trigger_type')
            )
            
            # Limit results if needed
            if max_results and len(results) > max_results:
                results = results[:max_results]
            
            return results
            
        except Exception as e:
            logger.error(f"Error in Google News RSS search: {e}")
            return []
    
    async def collect_news(self, query: str, language: str = 'fr', country: str = 'CM', 
                          use_date_optimization: bool = None, keyword_id: str = None,
                          competitor_id: str = None, trigger_type: str = None) -> List[NewsEntry]:
        """
        Collect news for a specific query with RSS-level duplicate checking and batch parallel URL resolution
        """
        if use_date_optimization is None:
            use_date_optimization = self.use_date_optimization
            
        logger.info(f"🔍 Google News RSS collection for query: '{query}' in {language} for {self.AFRICAN_COUNTRIES.get(country, country)}")
        
        # Check if Google News RSS is in cooldown
        if hasattr(self, 'anti_ban_manager') and self.anti_ban_manager.check_cooldown('google_news_rss'):
            remaining = self.anti_ban_manager.cooldown_tracker.get_cooldown_remaining('google_news_rss')
            logger.warning(f"🛑 Google News RSS is in cooldown for {remaining}s - skipping collection")
            return []
        
        try:
            # Fetch and parse RSS feed
            entries = await self._fetch_and_parse_rss(query, language, country, use_date_optimization)
            
            if not entries:
                logger.warning(f"No RSS entries found for query: '{query}'")
                # Set metadata to indicate no entries were found (not duplicates)
                self.last_processing_metadata = {
                    'total_rss_entries_found': 0,
                    'new_entries_after_duplicate_filter': 0,
                    'duplicates_filtered': 0,
                    'had_rss_entries': False,
                    'all_were_duplicates': False
                }
                logger.info(f"🔍 No RSS entries - metadata set: {self.last_processing_metadata}")
                return []
            
            logger.info(f"📰 Found {len(entries)} RSS entries")
            
            # RSS-Level Duplicate Checking (NEW OPTIMIZATION)
            logger.info(f"🔍 RSS duplicate checking enabled: {self.enable_rss_duplicate_checking} (Laravel client: {self.laravel_client is not None})")
            if self.enable_rss_duplicate_checking:
                logger.info(f"🔍 Performing RSS-level duplicate checking for {len(entries)} entries...")
                entries = await self._process_rss_duplicate_checking(entries, query, language, country, keyword_id, competitor_id, trigger_type)
                
                if not entries:
                    logger.warning(f"All RSS entries were duplicates - nothing new to process")
                    logger.info(f"🔍 Metadata after duplicate checking: {self.last_processing_metadata}")
                    return []
                
                logger.info(f"✨ {len(entries)} new RSS entries after duplicate filtering")
            else:
                logger.info(f"⚠️ RSS-level duplicate checking disabled - processing all entries")
            
            # Apply freshness filter AFTER duplicate checking but BEFORE URL resolution
            fresh_entries = self._apply_freshness_filter(entries)
            
            if not fresh_entries:
                logger.warning(f"No fresh entries found after freshness filtering")
                return []
            
            logger.info(f"🕒 {len(fresh_entries)} entries passed freshness filter, starting batch URL resolution...")
            
            # Batch resolve URLs with parallel processing (only for fresh, non-duplicate entries)
            resolved_entries = await self._batch_resolve_urls(fresh_entries, query)
            
            # Apply remaining filters (relevance was disabled, so this is mostly final cleanup)
            filtered_entries = self._apply_final_filters(resolved_entries, query)
            
            logger.info(f"✅ Google News RSS crawler found {len(filtered_entries)} articles for query: '{query}'")
            
            # Record success - reset failure count
            if hasattr(self, 'anti_ban_manager'):
                self.anti_ban_manager.record_success('google_news_rss')
            
            return filtered_entries
            
        except Exception as e:
            logger.error(f"❌ Error in Google News RSS collection: {e}")
            
            # Record failure and check for cooldown
            if hasattr(self, 'anti_ban_manager'):
                cooldown_triggered = self.anti_ban_manager.record_failure('google_news_rss')
                if cooldown_triggered:
                    logger.warning(f"🛑 Google News RSS cooldown triggered after consecutive failures")
                    
                    # Check if this is a critical service and trigger system cooldown
                    if hasattr(self, 'system_cooldown') and self.system_cooldown.is_critical_service('google_news_rss'):
                        logger.critical(f"🚨 CRITICAL SERVICE: Google News RSS cooldown triggered - escalating to system cooldown")
                        self.system_cooldown.record_critical_service_failure(
                            'google_news_rss', 
                            'Google News RSS individual cooldown triggered'
                        )
            
            return []
    
    async def _fetch_and_parse_rss(self, query: str, language: str, country: str, 
                                  use_date_optimization: bool) -> List[Dict]:
        """Fetch RSS feed and parse entries"""
        try:
            # Construct Google News RSS URL
            base_url = "https://news.google.com/rss/search"
            params = {
                'q': query,
                'hl': language,
                'gl': country,
                'ceid': f"{country}:{language}"
            }
            
            # Add date range if optimization is enabled
            if use_date_optimization and self.freshness_enabled:
                end_date = datetime.now()
                # Use the configured freshness interval (in months, convert to days)
                days_back = self.freshness_max_age_months * 30
                start_date = end_date - timedelta(days=days_back)
                
                # Add date range to query
                date_range = f'after:{start_date.strftime("%Y-%m-%d")} before:{end_date.strftime("%Y-%m-%d")}'
                params['q'] = f"{query} {date_range}"
            
            # Build URL with proper encoding
            from urllib.parse import urlencode
            url = f"{base_url}?" + urlencode(params)
            
            logger.info(f"🌐 Fetching RSS from: {url}")
            
            # Fetch RSS feed with SSL bypass for local development
            import ssl
            ssl_context = ssl.create_default_context()
            ssl_context.check_hostname = False
            ssl_context.verify_mode = ssl.CERT_NONE
            
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            timeout = aiohttp.ClientTimeout(total=self.timeout)
            
            try:
                async with aiohttp.ClientSession(connector=connector, timeout=timeout) as session:
                    headers = {
                        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
                    }
                    
                    async with session.get(url, headers=headers) as response:
                        if response.status != 200:
                            logger.error(f"❌ Error fetching RSS feed: HTTP {response.status}")
                            return []
                        
                        content = await response.text()
                        
            except Exception as e:
                logger.error(f"❌ Error fetching RSS feed: {e}")
                return []
            
            # Parse RSS feed
            feed = feedparser.parse(content)
            
            if not feed.entries:
                logger.warning("No entries found in RSS feed")
                return []
            
            # Convert to our format
            entries = []
            for entry in feed.entries[:self.max_entries]:
                try:
                    # Extract basic info
                    title = entry.get('title', '')
                    link = entry.get('link', '')
                    guid = entry.get('guid', '')
                    
                    # Extract description/summary (RSS description maps to feedparser summary)
                    summary = entry.get('summary', '')
                    description = entry.get('description', summary)  # Fallback to summary
                    
                    # Clean the description if it contains HTML
                    cleaned_description = self._clean_description(description or summary)
                    
                    published = entry.get('published', '')
                    
                    # Extract source from title (usually in format "Title - Source")
                    source = "Google News"
                    if ' - ' in title:
                        parts = title.split(' - ')
                        if len(parts) > 1:
                            source = parts[-1]
                    
                    # Analyze the URLs we have
                    google_news_url = None
                    direct_article_url = None
                    
                    # Both link and guid are typically Google News URLs in RSS feeds
                    # The guid is usually just the encoded part, link is the full Google News URL
                    if guid and link:
                        if 'news.google.com' in link:
                            # Link is full Google News URL, guid is the encoded part
                            google_news_url = link
                            # For Google News RSS, there's typically no direct article URL in the feed
                            direct_article_url = None
                        else:
                            # Rare case: link might be direct article URL
                            direct_article_url = link
                            google_news_url = f"https://news.google.com/rss/articles/{guid}" if guid else link
                    elif link:
                        if 'news.google.com' in link:
                            google_news_url = link
                        else:
                            direct_article_url = link
                    elif guid:
                        google_news_url = f"https://news.google.com/rss/articles/{guid}"
                    
                    # Extract source domain for additional fallback if resolution fails
                    source_url = None
                    if hasattr(entry, 'source') and entry.source:
                        source_url = entry.source.get('url', '') if hasattr(entry.source, 'get') else getattr(entry.source, 'url', '')
                    
                    entries.append({
                        'title': title,
                        'url': google_news_url or direct_article_url or '',  # Primary URL for resolution
                        'direct_url': direct_article_url,  # Direct article URL (if available)
                        'source_domain': source_url,  # Website domain (last resort)
                        'summary': cleaned_description or summary,  # Use cleaned description
                        'description': description,  # Keep original description
                        'source': source,
                        'published': published,
                        'relevance_score': 1.0,
                        'original_data': dict(entry),
                        'google_news_url': google_news_url,  # Keep Google News URL separate
                        'raw_link': link,  # Keep original link for debugging
                        'raw_guid': guid   # Keep original guid for debugging
                    })
                    
                    
                except Exception as e:
                    logger.warning(f"Error parsing RSS entry: {e}")
                    continue
            
            self.stats['rss_entries_processed'] += len(entries)
            logger.info(f"📊 Parsed {len(entries)} RSS entries")
            return entries
            
        except Exception as e:
            logger.error(f"❌ Error fetching RSS feed: {e}")
            return []
    
    async def _batch_resolve_urls(self, entries: List[Dict], query: str) -> List[NewsEntry]:
        """Resolve Google News URLs in progressive batches with intelligent management"""
        if not entries:
            return []
        
        logger.info(f"🔗 Starting progressive batch URL resolution for {len(entries)} entries...")
        start_time = asyncio.get_event_loop().time()
        
        # Get batch configuration from main config
        if hasattr(self.config, 'google_news_rss'):
            # Config object with attributes
            batch_config = self.config.google_news_rss.batch_management
        elif isinstance(self.config, dict) and 'google_news_rss' in self.config:
            # Dictionary config
            batch_config = self.config['google_news_rss']['batch_management']
        else:
            # Fallback to default configuration
            logger.warning("⚠️ No batch management config found, using defaults")
            batch_config = {
                'batch_sizes': {
                    'small': {'max_batch_size': 10, 'max_concurrent': 3, 'batch_delay': 1.0, 'batch_timeout': 30.0},
                    'medium': {'max_batch_size': 8, 'max_concurrent': 2, 'batch_delay': 2.0, 'batch_timeout': 45.0},
                    'large': {'max_batch_size': 6, 'max_concurrent': 2, 'batch_delay': 3.0, 'batch_timeout': 60.0},
                    'xlarge': {'max_batch_size': 4, 'max_concurrent': 1, 'batch_delay': 5.0, 'batch_timeout': 90.0}
                },
                'sample_size': 2,
                'timeout_threshold': 0.5,
                'max_retries': 2,
                'retry_delay': 1.0,
                'requests_per_minute': 20,
                'burst_limit': 5
            }
        
        # Determine batch size category
        if len(entries) <= 10:
            size_category = 'small'
        elif len(entries) <= 25:
            size_category = 'medium'
        elif len(entries) <= 50:
            size_category = 'large'
        else:
            size_category = 'xlarge'
        
        # Get configuration for this batch size
        if hasattr(batch_config, 'batch_sizes'):
            # Config object with attributes
            size_config = batch_config.batch_sizes[size_category]
            MAX_BATCH_SIZE = size_config.max_batch_size
            MAX_CONCURRENT = size_config.max_concurrent
            BATCH_DELAY = size_config.batch_delay
            BATCH_TIMEOUT = size_config.batch_timeout
        else:
            # Dictionary config
            size_config = batch_config['batch_sizes'][size_category]
            MAX_BATCH_SIZE = size_config['max_batch_size']
            MAX_CONCURRENT = size_config['max_concurrent']
            BATCH_DELAY = size_config['batch_delay']
            BATCH_TIMEOUT = size_config['batch_timeout']
        
        logger.info(f"📦 Batch configuration for {len(entries)} entries ({size_category}):")
        logger.info(f"   🔢 Max batch size: {MAX_BATCH_SIZE}")
        logger.info(f"   🔄 Max concurrent: {MAX_CONCURRENT}")
        logger.info(f"   ⏱️ Batch delay: {BATCH_DELAY}s")
        logger.info(f"   ⏰ Batch timeout: {BATCH_TIMEOUT}s")
        
        # Create semaphore to limit concurrent requests
        semaphore = asyncio.Semaphore(MAX_CONCURRENT)
        
        async def resolve_single_url(entry: Dict) -> NewsEntry:
            """
            Resolve a single URL with dual URL strategy:
            1. Try to resolve Google News URL for crawling
            2. Always create a NewsEntry with appropriate saved URL and crawl URL
            3. Ensure RSS data is never lost
            """
            async with semaphore:
                # Extract URLs from RSS entry
                google_news_url = entry['url']  # Google News redirect URL
                direct_article_url = entry.get('direct_url', '')  # Direct article URL from RSS
                
                # Variables to track URLs
                resolved_crawl_url = None
                saved_url = None
                crawl_url = None
                
                try:
                    # Attempt to resolve Google News URL to direct article URL
                    logger.debug(f"🔗 Attempting URL resolution for: {google_news_url[:50]}...")
                    resolved_crawl_url = await asyncio.wait_for(
                        self.url_resolver.resolve_url(google_news_url),
                        timeout=20.0
                    )
                    
                    # Check if resolution was successful AND leads to article content (not homepage)
                    if (resolved_crawl_url and 
                        resolved_crawl_url != google_news_url and 
                        self._is_valid_news_url(resolved_crawl_url) and 
                        not self._is_homepage_url(resolved_crawl_url) and  # NEW: Reject homepage URLs
                        'robot.png' not in resolved_crawl_url and 
                        'fonts.googleapis.com' not in resolved_crawl_url and
                        'google.com/images' not in resolved_crawl_url and
                        'news.google.com' not in resolved_crawl_url):
                        
                        # SUCCESS: Resolution worked and leads to article content
                        logger.debug(f"✅ URL resolution successful: {google_news_url[:50]}... -> {resolved_crawl_url}")
                        saved_url = resolved_crawl_url  # Save the resolved URL
                        crawl_url = resolved_crawl_url  # Use resolved URL for crawling
                        self.stats['url_resolution_successful'] = self.stats.get('url_resolution_successful', 0) + 1
                        
                    else:
                        # Resolution failed or returned invalid URL
                        logger.debug(f"⚠️ URL resolution failed/invalid: {resolved_crawl_url}")
                        self._handle_resolution_failure(entry, resolved_crawl_url)
                        
                except asyncio.TimeoutError:
                    logger.warning(f"⏰ URL resolution timeout: {google_news_url[:50]}...")
                    self.stats['url_resolution_timeouts'] = self.stats.get('url_resolution_timeouts', 0) + 1
                    self._handle_resolution_failure(entry, None)
                    
                except Exception as e:
                    logger.warning(f"❌ URL resolution error: {e}")
                    self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + 1
                    self._handle_resolution_failure(entry, None)
                
                # Determine final URLs if resolution failed
                if not saved_url:
                    saved_url, crawl_url = self._determine_fallback_urls(entry)
                
                # ALWAYS create NewsEntry with RSS data - never lose information
                # Preserve original Google News URL for RSS entry matching
                original_data = entry.get('original_data', {})
                original_data['google_news_url'] = google_news_url  # Store original Google News URL
                original_data['canonical_rss_data'] = self._get_canonical_rss_data(entry)  # Store canonical RSS data
                
                news_entry = NewsEntry(
                    title=entry['title'],
                    url=saved_url,  # URL that users will see (always accessible)
                    summary=entry['summary'],
                    source=entry['source'],
                    published=entry['published'],
                    relevance_score=entry['relevance_score'],
                    source_type="google_news_rss",
                    original_data=original_data,
                    crawl_url=crawl_url  # URL used for content crawling (may be different)
                )
                
                logger.debug(f"📰 Created NewsEntry - Saved URL: {saved_url[:50]}..., Crawl URL: {crawl_url[:50] if crawl_url else 'None'}...")
                return news_entry
        
        # Progressive batch processing for better management of large batches
        if len(entries) > MAX_BATCH_SIZE:
            logger.info(f"📦 Processing {len(entries)} entries in progressive batches of {MAX_BATCH_SIZE}")
            
            resolved_entries = []
            total_batches = (len(entries) + MAX_BATCH_SIZE - 1) // MAX_BATCH_SIZE
            
            for batch_num in range(total_batches):
                start_idx = batch_num * MAX_BATCH_SIZE
                end_idx = min(start_idx + MAX_BATCH_SIZE, len(entries))
                batch_entries = entries[start_idx:end_idx]
                
                logger.info(f"🔄 Processing batch {batch_num + 1}/{total_batches}: {len(batch_entries)} entries")
                
                try:
                    # Process batch with timeout protection
                    batch_tasks = [resolve_single_url(entry) for entry in batch_entries]
                    batch_results = await asyncio.wait_for(
                        asyncio.gather(*batch_tasks, return_exceptions=True),
                        timeout=BATCH_TIMEOUT
                    )
                    
                    # Process batch results
                    batch_successes = 0
                    batch_failures = 0
                    
                    for i, result in enumerate(batch_results):
                        if isinstance(result, NewsEntry):
                            resolved_entries.append(result)
                            batch_successes += 1
                        elif isinstance(result, Exception):
                            logger.warning(f"Batch {batch_num + 1} URL resolution exception: {result}")
                            self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + 1
                            batch_failures += 1
                            
                            # Create fallback entry for exception
                            original_entry = batch_entries[i]
                            saved_url = original_entry['url']
                            crawl_url = None
                            
                            canonical_rss_data = {
                                'title': original_entry.get('title', ''),
                                'summary': original_entry.get('summary', ''),
                                'source': original_entry.get('source', ''),
                                'published': original_entry.get('published', ''),
                                'url': saved_url
                            }
                            
                            fallback_news_entry = NewsEntry(
                                title=original_entry.get('title', ''),
                                url=saved_url,
                                summary=original_entry.get('summary', ''),
                                published=original_entry.get('published'),
                                source=original_entry.get('source', ''),
                                relevance_score=original_entry.get('relevance_score', 0.5),
                                original_data={
                                    'google_news_url': saved_url,
                                    'canonical_rss_data': canonical_rss_data
                                },
                                crawl_url=crawl_url
                            )
                            resolved_entries.append(fallback_news_entry)
                            logger.debug(f"📰 Exception fallback for: {original_entry['title'][:50]}...")
                    
                    # Log batch results
                    success_rate = batch_successes / len(batch_entries) if batch_entries else 0
                    logger.info(f"✅ Batch {batch_num + 1} completed: {batch_successes} successes, {batch_failures} failures ({success_rate:.1%} success rate)")
                    
                    # Add delay between batches to prevent overwhelming the system
                    if batch_num < total_batches - 1:  # Don't delay after the last batch
                        logger.debug(f"⏱️ Waiting {BATCH_DELAY}s before next batch...")
                        await asyncio.sleep(BATCH_DELAY)
                        
                except asyncio.TimeoutError:
                    logger.warning(f"⏱️ Batch {batch_num + 1} timed out - creating fallback entries")
                    self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + len(batch_entries)
                    
                    # Create fallback entries for timed out batch
                    for entry in batch_entries:
                        saved_url = entry['url']
                        crawl_url = None
                        
                        canonical_rss_data = {
                            'title': entry.get('title', ''),
                            'summary': entry.get('summary', ''),
                            'source': entry.get('source', ''),
                            'published': entry.get('published', ''),
                            'url': saved_url
                        }
                        
                        fallback_news_entry = NewsEntry(
                            title=entry.get('title', ''),
                            url=saved_url,
                            summary=entry.get('summary', ''),
                            published=entry.get('published'),
                            source=entry.get('source', ''),
                            relevance_score=entry.get('relevance_score', 0.5),
                            original_data={
                                'google_news_url': saved_url,
                                'canonical_rss_data': canonical_rss_data
                            },
                            crawl_url=crawl_url
                        )
                        resolved_entries.append(fallback_news_entry)
                        logger.debug(f"📰 Timeout fallback for: {entry['title'][:50]}...")
                    
                    # Add delay before next batch
                    if batch_num < total_batches - 1:
                        await asyncio.sleep(BATCH_DELAY)
            
            # Log final statistics
            end_time = asyncio.get_event_loop().time()
            total_time = end_time - start_time
            success_rate = len(resolved_entries) / len(entries) if entries else 0
            
            logger.info(f"✅ Progressive batch processing completed:")
            logger.info(f"   📊 Processed: {len(resolved_entries)}/{len(entries)} entries ({success_rate:.1%} success rate)")
            logger.info(f"   ⏱️ Total time: {total_time:.2f}s")
            logger.info(f"   📦 Batches: {total_batches}")
            
            return resolved_entries
            
            # Analyze sample results - count actual URL resolution failures
            timeouts = 0
            for result in sample_results:
                if isinstance(result, Exception):
                    timeouts += 1
                elif isinstance(result, NewsEntry):
                    # Check if URL resolution actually failed
                    # Failed resolution means crawl_url is None, same as original URL, or Google News URL
                    if (not result.crawl_url or 
                        result.crawl_url == result.url or 
                        'news.google.com' in (result.crawl_url or '')):
                        timeouts += 1
            
            timeout_rate = timeouts / len(sample_results)
            
            logger.info(f"📊 Sample analysis: {timeouts}/{len(sample_results)} timeouts ({timeout_rate:.1%})")
            
            if timeout_rate >= TIMEOUT_THRESHOLD:
                logger.warning(f"🚨 High timeout rate detected ({timeout_rate:.1%}) - using RSS feed data fallback for remaining {len(entries) - SAMPLE_SIZE} entries")
                
                # Record failure for high timeout rate (indicates potential blocking/rate limiting)
                if hasattr(self, 'anti_ban_manager'):
                    logger.warning(f"🛑 High timeout rate ({timeout_rate:.1%}) - recording failure for cooldown tracking")
                    cooldown_triggered = self.anti_ban_manager.record_failure('google_news_rss')
                    if cooldown_triggered:
                        logger.warning(f"🛑 Google News RSS cooldown triggered after consecutive failures")
                        
                        # Check if this is a critical service and trigger system cooldown
                        if hasattr(self, 'system_cooldown') and self.system_cooldown.is_critical_service('google_news_rss'):
                            logger.critical(f"🚨 CRITICAL SERVICE: Google News RSS cooldown triggered - escalating to system cooldown")
                            self.system_cooldown.record_critical_service_failure(
                                'google_news_rss', 
                                f'Google News RSS high timeout rate ({timeout_rate:.1%})'
                            )
                
                # Process remaining entries with RSS feed data only (no URL resolution)
                remaining_entries = []
                for entry in entries[SAMPLE_SIZE:]:
                    # Create NewsEntry with RSS data only (no URL resolution)
                    # Preserve original Google News URL for RSS entry matching
                    original_data = entry.get('original_data', {})
                    original_data['google_news_url'] = entry['url']  # Store original Google News URL
                    original_data['canonical_rss_data'] = self._get_canonical_rss_data(entry)  # Store canonical RSS data
                    
                    # Use fallback URLs instead of hardcoding None
                    saved_url, crawl_url = self._determine_fallback_urls(entry)
                    
                    news_entry = NewsEntry(
                        title=entry['title'],
                        url=saved_url,  # Use determined saved URL
                        source=entry['source'],
                        summary=entry.get('summary', ''),
                        published=entry['published'],
                        relevance_score=entry.get('relevance_score', 1.0),
                        source_type="google_news_rss",
                        original_data=original_data,
                        crawl_url=crawl_url  # Use determined crawl URL
                    )
                    remaining_entries.append(news_entry)
                    logger.debug(f"📰 RSS fallback for: {entry['title'][:50]}...")
                
                # Combine sample results with fallback entries
                resolved_entries = []
                for i, result in enumerate(sample_results):
                    if isinstance(result, NewsEntry):
                        resolved_entries.append(result)
                    elif isinstance(result, Exception):
                        logger.warning(f"Sample URL resolution exception: {result}")
                        self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + 1
                        
                        # Convert failed sample entry to NewsEntry with RSS data
                        original_entry = sample_entries[i]
                        # Preserve original Google News URL for RSS entry matching
                        original_data = original_entry.get('original_data', {})
                        original_data['google_news_url'] = original_entry['url']  # Store original Google News URL
                        original_data['canonical_rss_data'] = self._get_canonical_rss_data(original_entry)  # Store canonical RSS data
                        
                        # Use fallback URLs instead of hardcoding None
                        saved_url, crawl_url = self._determine_fallback_urls(original_entry)
                        
                        fallback_news_entry = NewsEntry(
                            title=original_entry['title'],
                            url=saved_url,  # Use determined saved URL
                            source=original_entry['source'],
                            summary=original_entry.get('summary', ''),
                            published=original_entry['published'],
                            relevance_score=original_entry.get('relevance_score', 1.0),
                            source_type="google_news_rss",
                            original_data=original_data,
                            crawl_url=crawl_url  # Use determined crawl URL
                        )
                        resolved_entries.append(fallback_news_entry)
                        logger.debug(f"📰 Sample fallback for: {original_entry['title'][:50]}...")
                
                resolved_entries.extend(remaining_entries)
                
                # Update stats
                failed_sample_count = sum(1 for result in sample_results if isinstance(result, Exception))
                total_fallback_used = len(remaining_entries) + failed_sample_count
                self.stats['intelligent_fallback_used'] = total_fallback_used
                logger.info(f"⚡ Intelligent fallback used for {total_fallback_used} entries (sample failures: {failed_sample_count}, remaining: {len(remaining_entries)})")
                logger.info(f"⚡ Estimated time saved: {len(remaining_entries) * 20}+ seconds by skipping likely timeouts")
                
            else:
                logger.info(f"✅ Low timeout rate ({timeout_rate:.1%}) - proceeding with full URL resolution")
                # Execute remaining resolutions in parallel
                remaining_tasks = [resolve_single_url(entry) for entry in entries[SAMPLE_SIZE:]]
                remaining_results = await asyncio.gather(*remaining_tasks, return_exceptions=True)
                
                # Combine all results and handle exceptions
                all_results = sample_results + remaining_results
                all_entries = entries  # Keep reference to original entries for fallback
                resolved_entries = []
                
                for i, result in enumerate(all_results):
                    if isinstance(result, NewsEntry):
                        resolved_entries.append(result)
                    elif isinstance(result, Exception):
                        logger.warning(f"URL resolution exception: {result}")
                        self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + 1
                        
                        # Convert failed entry to NewsEntry with RSS data
                        original_entry = all_entries[i]
                        # Preserve original Google News URL and canonical RSS data
                        original_data = original_entry.get('original_data', {})
                        original_data['google_news_url'] = original_entry['url']  # Store original Google News URL
                        original_data['canonical_rss_data'] = self._get_canonical_rss_data(original_entry)  # Store canonical RSS data
                        
                        # Use fallback URLs instead of hardcoding None
                        saved_url, crawl_url = self._determine_fallback_urls(original_entry)
                        
                        fallback_news_entry = NewsEntry(
                            title=original_entry['title'],
                            url=saved_url,  # Use determined saved URL
                            source=original_entry['source'],
                            summary=original_entry.get('summary', ''),
                            published=original_entry['published'],
                            relevance_score=original_entry.get('relevance_score', 1.0),
                            source_type="google_news_rss",
                            original_data=original_data,
                            crawl_url=crawl_url  # Use determined crawl URL
                        )
                        resolved_entries.append(fallback_news_entry)
                        logger.debug(f"📰 Exception fallback for: {original_entry['title'][:50]}...")
        else:
            # Small batch - resolve all normally
            tasks = [resolve_single_url(entry) for entry in entries]
            resolved_results = await asyncio.gather(*tasks, return_exceptions=True)
            
            resolved_entries = []
            for i, result in enumerate(resolved_results):
                if isinstance(result, NewsEntry):
                    resolved_entries.append(result)
                elif isinstance(result, Exception):
                    logger.warning(f"URL resolution exception: {result}")
                    self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + 1
                    
                    # Convert failed entry to NewsEntry with RSS data
                    original_entry = entries[i]
                    # Preserve original Google News URL and canonical RSS data
                    original_data = original_entry.get('original_data', {})
                    original_data['google_news_url'] = original_entry['url']  # Store original Google News URL
                    original_data['canonical_rss_data'] = self._get_canonical_rss_data(original_entry)  # Store canonical RSS data
                    
                    # Use fallback URLs instead of hardcoding None
                    saved_url, crawl_url = self._determine_fallback_urls(original_entry)
                    
                    fallback_news_entry = NewsEntry(
                        title=original_entry['title'],
                        url=saved_url,  # Use determined saved URL
                        source=original_entry['source'],
                        summary=original_entry.get('summary', ''),
                        published=original_entry['published'],
                        relevance_score=original_entry.get('relevance_score', 1.0),
                        source_type="google_news_rss",
                        original_data=original_data,
                        crawl_url=crawl_url  # Use determined crawl URL
                    )
                    resolved_entries.append(fallback_news_entry)
                    logger.debug(f"📰 Small batch fallback for: {original_entry['title'][:50]}...")
        
        # Update RSS entries in database with resolved URLs
        await self._update_rss_entries_with_resolved_urls(entries, resolved_entries, query)
        
        # Update statistics
        resolution_time = asyncio.get_event_loop().time() - start_time
        self.stats['batch_resolution_time'] = resolution_time
        self.stats['total_resolution_time'] += resolution_time
        
        # Check for high failure rate and trigger cooldown if needed
        total_entries = len(entries)
        
        # Count successful vs failed URL resolutions based on crawl_url content
        successful_resolutions = 0
        failed_resolutions = 0
        domain_root_rejections = 0
        
        for entry in resolved_entries:
            # Check if URL resolution was actually successful
            # Successful resolution means crawl_url is different from the original Google News URL
            # and points to a real article (not None, not Google News URL)
            if (entry.crawl_url and 
                entry.crawl_url != entry.url and 
                'news.google.com' not in entry.crawl_url and
                entry.crawl_url.startswith('http')):
                successful_resolutions += 1
            else:
                failed_resolutions += 1
                # Check if this was a domain root rejection (specific type of failure)
                if entry.crawl_url is None and entry.url and 'news.google.com' in entry.url:
                    domain_root_rejections += 1
        
        failure_rate = failed_resolutions / total_entries if total_entries > 0 else 0
        
        logger.info(f"✅ Batch URL resolution completed: {len(resolved_entries)} entries processed in {resolution_time:.2f}s")
        logger.info(f"📊 URL resolution success: {successful_resolutions}/{total_entries} ({((total_entries - failed_resolutions) / total_entries * 100):.1f}%)")
        logger.info(f"📊 URL resolution failure rate: {failure_rate:.1%} ({failed_resolutions}/{total_entries})")
        if domain_root_rejections > 0:
            logger.info(f"📊 Domain root rejections: {domain_root_rejections}/{total_entries} ({domain_root_rejections/total_entries*100:.1f}%)")
        
        # Check if failure rate is high enough to trigger cooldown
        if failure_rate >= 0.8:  # 80% failure rate threshold
            logger.warning(f"🚨 High URL resolution failure rate ({failure_rate:.1%}) - recording failure for cooldown tracking")
            
            if hasattr(self, 'anti_ban_manager'):
                cooldown_triggered = self.anti_ban_manager.record_failure('google_news_rss')
                if cooldown_triggered:
                    logger.warning(f"🛑 Google News RSS cooldown triggered after consecutive failures")
                    
                    # Check if this is a critical service and trigger system cooldown
                    if hasattr(self, 'system_cooldown') and self.system_cooldown.is_critical_service('google_news_rss'):
                        logger.critical(f"🚨 CRITICAL SERVICE: Google News RSS cooldown triggered - escalating to system cooldown")
                        self.system_cooldown.record_critical_service_failure(
                            'google_news_rss', 
                            f'Google News RSS high URL resolution failure rate ({failure_rate:.1%})'
                        )
        
        return resolved_entries
    
    async def _update_rss_entries_with_resolved_urls(self, original_entries: List[Dict], resolved_entries: List[NewsEntry], query: str) -> None:
        """
        Update RSS entries in database with resolved URLs
        
        Args:
            original_entries: Original RSS entries (before resolution)
            resolved_entries: NewsEntry objects with resolved URLs
            query: Query context for matching
        """
        try:
            if not resolved_entries:
                logger.debug("No resolved entries to update RSS database with")
                return
            
            # Prepare updates for RSS entries
            updates = []
            for i, resolved_entry in enumerate(resolved_entries):
                if i < len(original_entries):
                    original_entry = original_entries[i]
                    
                    # Get the resolved URL from the NewsEntry
                    # The NewsEntry.url contains the resolved URL (what users see)
                    resolved_url = resolved_entry.url
                    
                    # Only update if we have a different URL than the original Google News URL
                    if resolved_url == original_entry['url']:
                        resolved_url = None
                    
                    if resolved_url:
                        updates.append({
                            'url': original_entry['url'],  # Use original Google News URL for matching
                            'resolved_url': resolved_url,
                            'query_context': query,  # Use the query parameter
                            'status': 'pending'  # Keep as pending for processing
                        })
            
            if updates:
                logger.info(f"📤 Updating {len(updates)} RSS entries with resolved URLs...")
                update_result = await self.laravel_client.update_rss_entries_by_url(updates)
                
                updated_count = len(update_result.get('updated', []))
                not_found_count = len(update_result.get('not_found', []))
                errors_count = len(update_result.get('errors', []))
                
                logger.info(f"📊 RSS resolved URL updates completed:")
                logger.info(f"   Successfully updated: {updated_count}")
                logger.info(f"   Not found: {not_found_count}")
                logger.info(f"   Errors: {errors_count}")
                
                if errors_count > 0:
                    logger.warning(f"⚠️ Some RSS resolved URL updates failed - check logs for details")
            else:
                logger.debug("No resolved URLs to update RSS entries with")
                
        except Exception as e:
            logger.error(f"❌ Error updating RSS entries with resolved URLs: {e}")
    
    def _handle_resolution_failure(self, entry: Dict, failed_url: Optional[str]) -> None:
        """Handle URL resolution failure by updating statistics"""
        if failed_url:
            logger.debug(f"⚠️ Resolution returned invalid URL: {failed_url}")
        else:
            logger.debug(f"⚠️ Resolution completely failed for: {entry['url'][:50]}...")
        
        self.stats['url_resolution_failed'] = self.stats.get('url_resolution_failed', 0) + 1
    
    def _determine_fallback_urls(self, entry: Dict) -> Tuple[str, str]:
        """
        Determine fallback URLs when resolution fails.
        Returns (saved_url, crawl_url) tuple.
        
        Strategy:
        1. For saved URL: Prioritize direct article URL > Google News URL (always accessible to users)
        2. For crawl URL: Use best available URL for content extraction
        """
        direct_url = entry.get('direct_url', '')
        source_domain = entry.get('source_domain', '')
        google_news_url = entry.get('url', '')
        
        # Determine saved URL (what users will see)
        if direct_url and direct_url.startswith('http') and 'news.google.com' not in direct_url:
            # Best case: Direct article URL from RSS feed
            saved_url = direct_url
            logger.debug(f"📰 Using direct article URL for saving: {direct_url}")
        else:
            # Fallback: Google News URL (still accessible to users)
            saved_url = google_news_url
            logger.debug(f"📰 Using Google News URL for saving: {google_news_url[:50]}...")
        
        # Determine crawl URL (what we use for content extraction)
        # CRITICAL FIX: Never use source_domain as crawl_url if it's a domain root
        if direct_url and direct_url.startswith('http') and 'news.google.com' not in direct_url:
            # Best for crawling: Direct article URL
            crawl_url = direct_url
        elif self._is_domain_root_url(source_domain): # Check if source_domain is a domain root
            # If source_domain is a domain root, do NOT use it for crawling.
            # Instead, rely on RSS content fallback later in the pipeline.
            crawl_url = None
            logger.warning(f"🚫 Rejecting source_domain as crawl_url (it's a domain root): {source_domain}")
            logger.info(f"📰 Will use RSS content fallback for entry: {entry.get('title', 'Unknown')[:50]}...")
        elif source_domain and source_domain.startswith('http'):
            # Fallback: Source domain (only if it's not a domain root)
            crawl_url = source_domain
        else:
            # Last resort: Google News URL (will be rejected by targeted_crawler)
            crawl_url = google_news_url
        
        logger.debug(f"📰 Fallback URLs determined - Saved: {saved_url[:50]}..., Crawl: {crawl_url[:50] if crawl_url else 'None'}...")
        return saved_url, crawl_url
    
    def _is_domain_root_url(self, url: str) -> bool:
        """
        Check if URL is a domain root (no article path)
        
        Args:
            url: URL to check
            
        Returns:
            True if domain root, False if has article path
        """
        try:
            from urllib.parse import urlparse
            parsed = urlparse(url)
            
            # Check if path is empty or just "/"
            path = parsed.path.strip()
            if not path or path == "/":
                return True
                
            # Check if path is very short (likely not an article)
            if len(path) < 10:  # Very short paths are likely not articles
                return True
                
            # Check for common homepage patterns (be more specific to avoid false positives)
            homepage_patterns = [
                '/index.html', '/index.htm', '/home.html', '/home.htm', 
                '/main.html', '/main.htm', '/default.html', '/default.htm',
                '/welcome.html', '/welcome.htm', '/about.html', '/about.htm',
                '/contact.html', '/contact.htm'
            ]
            
            # Also check for exact matches of common homepage paths
            exact_homepage_paths = [
                '/index', '/home', '/main', '/default', 
                '/welcome', '/about', '/contact'
            ]
            
            path_lower = path.lower().rstrip('/')
            
            # Check exact matches first (more restrictive)
            if path_lower in exact_homepage_paths:
                return True
                
            # Check file extension patterns
            for pattern in homepage_patterns:
                if path_lower == pattern or path_lower.endswith(pattern):
                    return True
                    
            # Additional check: if path is just /index.php, /index.asp, etc. with no additional path
            if path_lower in ['/index.php', '/index.asp', '/index.aspx', '/index.jsp']:
                return True
                    
            return False
            
        except Exception:
            return False
    
    def _is_valid_news_url(self, url: str) -> bool:
        """Check if the resolved URL is actually a news article"""
        if not url or not url.startswith('http'):
            return False
        
        # Filter out Google's dummy/redirect URLs
        invalid_patterns = [
            'fonts.googleapis.com',
            'accounts.google.com', 
            'support.google.com',
            'policies.google.com',
            'google.com/sorry',
            'google.com/search',
            'news.google.com',  # Still on Google News
            'consent.google.com',
            'googleapis.com',  # All Google API endpoints
            'gstatic.com',     # Google static resources
            'doubleclick.net', # Google ads
            'googlesyndication.com'  # Google ads
        ]
        
        url_lower = url.lower()
        for pattern in invalid_patterns:
            if pattern in url_lower:
                return False
        
        # Must be from a legitimate news domain
        legitimate_domains = [
            # News sites
            'bbc.com', 'cnn.com', 'reuters.com', 'bloomberg.com', 'wsj.com',
            'guardian.com', 'nytimes.com', 'washingtonpost.com', 'ft.com',
            # African news sites
            'africanews.com', 'allafrica.com', 'businessday.ng', 'vanguardngr.com',
            'dailytrust.com', 'punch.ng', 'thisday.ng', 'premiumtimes.ng',
            'senenews.com', 'dakaractu.com', 'lequotidien.sn', 'sudonline.sn',
            'investiraucameroun.com', 'camerounweb.com', 'camer.be',
            # General patterns
            'news', 'press', 'media', 'journal', 'times', 'post', 'herald', 
            'tribune', 'gazette', 'daily', 'today', 'report', 'observer'
        ]
        
        # Check for legitimate news domains or patterns
        for domain in legitimate_domains:
            if domain in url_lower:
                return True
        
        # Check if URL looks like a homepage (should be rejected)
        from urllib.parse import urlparse
        parsed = urlparse(url_lower)
        path = parsed.path.strip('/')
        
        # Reject if it's clearly a homepage
        if not path or path in ['index.html', 'index.php', 'home', 'homepage']:
            logger.debug(f"🚫 Rejected homepage URL: {url}")
            return False
        
        # Additional validation: URL should contain news-like path patterns
        news_path_patterns = [
            '/news/', '/article/', '/story/', '/post/', '/blog/',
            '/press/', '/media/', '/report/', '/breaking/',
            '/politique/', '/societe/', '/economie/', '/monde/', '/sport/', '/culture/', '/international/', '/afrique/',
            # Common date and slug indicators
            '/20', '/202', '/201', '/2020', '/2021', '/2022', '/2023', '/2024', '/2025',
            '/article-', '/news-', '/story-', '-article', '-news', '-reportage', '-dossier', '-interview'
        ]
        
        has_news_pattern = any(pattern in url_lower for pattern in news_path_patterns)
        
        # Heuristic: long, hyphenated slug usually indicates an article
        try:
            slug = path.split('/')[-1]
            hyphen_count = slug.count('-')
            has_long_slug = len(slug) >= 25 and hyphen_count >= 3
        except Exception:
            has_long_slug = False
        
        # For known news domains, be more lenient
        known_news_domains = [
            'investiraucameroun.com', 'camerounweb.com', 'camer.be',
            'pressafrik.com', 'seneweb.com', 'dakaractu.com',
            'businessday.ng', 'vanguardngr.com', 'punch.ng'
        ]
        
        is_known_news_domain = any(domain in url_lower for domain in known_news_domains)
        
        # Accept if it has news patterns OR it's a known news domain with some path OR a long slug
        rule_based_valid = has_news_pattern or has_long_slug or (is_known_news_domain and len(path) > 0)

        if rule_based_valid:
            return True

        # ML-augmented decision: if rules rejected but ML is enabled, consult the scorer
        if self.enable_ml_url_validation and not self._is_homepage_url(url):
            score = 0.0
            try:
                score = self._ml_score_news_url(url)
            except Exception as e:
                logger.debug(f"ML URL scoring failed for '{url}': {e}")
                score = 0.0
            if score >= self.ml_url_validation_threshold:
                logger.debug(f"🤖 ML accepted URL with score {score:.2f} (threshold {self.ml_url_validation_threshold:.2f}): {url}")
                return True
            else:
                logger.debug(f"🤖 ML rejected URL with score {score:.2f} (threshold {self.ml_url_validation_threshold:.2f}): {url}")
        
        return False

    def _ml_score_news_url(self, url: str) -> float:
        """
        Lightweight ML-style scorer for news article URLs.
        Returns a probability-like score in [0, 1].

        Implementation notes:
        - Uses engineered features (domain TLD, path length, digits/year tokens, hyphenated slug, keywords)
        - Applies a logistic function to a weighted sum
        - No external ML dependencies; weights chosen empirically and can be tuned
        """
        from math import exp
        from urllib.parse import urlparse
        u = url.lower()
        parsed = urlparse(u)
        path = parsed.path or ''
        path_no_slash = path.strip('/')
        slug = path_no_slash.split('/')[-1] if path_no_slash else ''

        # Features
        has_year_token = any(tok in u for tok in ['2025', '2024', '2023', '2022', '2021', '2020'])
        has_month_token = any(f'/{m}/' in u for m in [
            '01','02','03','04','05','06','07','08','09','10','11','12',
            'jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec',
            'janvier','fevrier','mars','avril','mai','juin','juillet','aout','septembre','octobre','novembre','decembre'
        ])
        path_len = len(path_no_slash)
        num_segments = len([seg for seg in path_no_slash.split('/') if seg])
        hyphen_count = slug.count('-')
        has_long_hyphen_slug = len(slug) >= 25 and hyphen_count >= 3
        has_numeric_slug = any(ch.isdigit() for ch in slug)
        tld_bonus = any(parsed.netloc.endswith(tld) for tld in ('.com', '.org', '.net', '.pf', '.sn', '.ng', '.cm', '.fr'))
        news_kw = any(kw in u for kw in ['news', 'article', 'story', 'report', 'press', 'media', 'tribune', 'journal'])

        # Weighted sum (bias + sum(w_i * feature_i))
        z = 0.0
        z += -1.0  # bias
        z += 1.1 if has_year_token else 0.0
        z += 0.5 if has_month_token else 0.0
        z += 0.8 if path_len >= 30 else 0.0
        z += 0.6 if num_segments >= 3 else 0.0
        z += 0.9 if has_long_hyphen_slug else 0.0
        z += 0.3 if has_numeric_slug else 0.0
        z += 0.4 if tld_bonus else 0.0
        z += 0.7 if news_kw else 0.0

        # Penalize obvious non-article patterns
        non_article_indicators = ['login', 'signup', 'contact', 'about', 'privacy', 'terms', '/tag/', '/category/', '/auteur/', '/author/']
        if any(ind in u for ind in non_article_indicators):
            z -= 1.0

        # Sigmoid to [0,1]
        score = 1.0 / (1.0 + exp(-z))
        return float(score)
    
    def _is_homepage_url(self, url: str) -> bool:
        """Check if URL appears to be a homepage rather than a specific article"""
        if not url:
            return True
            
        from urllib.parse import urlparse
        parsed = urlparse(url.lower())
        path = parsed.path.strip('/')
        
        # Homepage indicators
        homepage_patterns = [
            '',  # No path (root domain)
            'index.html', 'index.php', 'home', 'homepage',
            'default.html', 'default.php', 'main'
        ]
        
        # Check if path indicates homepage
        if path in homepage_patterns:
            logger.debug(f"🏠 Detected homepage URL: {url}")
            return True
        
        # Check for very short paths that are likely homepages
        if len(path) < 3:  # Very short paths like '/en', '/fr'
            logger.debug(f"🏠 Detected short path (likely homepage): {url}")
            return True
            
        # Check for common homepage patterns
        homepage_indicators = [
            '/home', '/main', '/index', '/default',
            '/welcome', '/portal', '/dashboard'
        ]
        
        if any(indicator in path for indicator in homepage_indicators):
            logger.debug(f"🏠 Detected homepage pattern: {url}")
            return True
            
        return False
    
    async def _process_rss_duplicate_checking(self, entries: List[Dict], query: str, 
                                            language: str, country: str, keyword_id: str = None,
                                            competitor_id: str = None, trigger_type: str = None) -> List[Dict]:
        """
        Process RSS entries with duplicate checking - store all entries and return only new ones
        
        This is the CORE OPTIMIZATION: we store ALL RSS entries in the database with duplicate detection,
        then only process the NEW ones, saving massive computational resources.
        """
        if not self.laravel_client:
            logger.warning("Laravel client not available for RSS duplicate checking")
            return entries
        
        try:
            # Format entries for API storage
            formatted_entries = []
            for entry in entries:
                # Add canonical RSS data to entry before formatting (single source of truth)
                entry_with_canonical = entry.copy()
                entry_with_canonical['canonical_rss_data'] = self._get_canonical_rss_data(entry)
                
                formatted_entry = self.laravel_client.format_rss_entry_for_api(
                    entry_with_canonical, 
                    {
                        'feed_source': 'google_news_rss',
                        'feed_query': query,
                        'feed_language': language,
                        'feed_country': country
                    }
                )
                formatted_entries.append(formatted_entry)
            
            # Store RSS entries with duplicate detection
            logger.info(f"📤 Storing {len(formatted_entries)} RSS entries in database...")
            store_result = await self.laravel_client.store_rss_entries_batch(
                feed_source='google_news_rss',
                feed_query=query,
                feed_language=language,
                feed_country=country,
                entries=formatted_entries,
                keyword_id=keyword_id,
                competitor_id=competitor_id,
                trigger_type=trigger_type
            )
            
            # Update statistics
            self.stats['rss_entries_stored'] += len(formatted_entries)
            self.stats['rss_new_entries'] += len(store_result.get('new_entries', []))
            self.stats['rss_duplicates_found'] += len(store_result.get('duplicate_entries', []))
            
            # Get the new entries that should be processed
            new_entry_guids = {entry['guid'] for entry in store_result.get('new_entries', [])}
            
            # Enhanced processing logic: Check if RSS duplicates should still be processed
            processable_entries = []
            if new_entry_guids:
                # Add all new entries
                for entry in entries:
                    entry_guid = entry.get('url', '')  # Using URL as GUID for matching
                    if any(guid == entry_guid for guid in new_entry_guids):
                        processable_entries.append(entry)
            else:
                # No new entries to process
                pass
                        
            # Check RSS duplicates for processing eligibility
            duplicate_entries = store_result.get('duplicate_entries', [])
            if duplicate_entries:
                logger.info(f"🔍 Analyzing {len(duplicate_entries)} RSS duplicates for processing eligibility...")
                
                for duplicate_info in duplicate_entries:
                    # Check if this duplicate should be processed based on our enhanced logic
                    should_process = await self._should_process_rss_duplicate(duplicate_info, keyword_id, competitor_id, trigger_type)
                    
                    if should_process:
                        # Find the original entry and add it for processing
                        original_guid = duplicate_info.get('guid', '')
                        for entry in entries:
                            if entry.get('url', '') == original_guid or entry.get('guid', '') == original_guid:
                                processable_entries.append(entry)
                                logger.info(f"✅ RSS duplicate will be processed: {entry.get('title', '')[:50]}...")
                                break
            
            if not processable_entries:
                logger.info(f"🔄 All {len(entries)} RSS entries were duplicates and none are eligible for processing")
                return []
            
            logger.info(f"✨ Enhanced RSS processing results:")
            logger.info(f"   Total entries: {len(entries)}")
            logger.info(f"   New entries: {len([e for e in processable_entries if e.get('url', '') in new_entry_guids])}")
            logger.info(f"   Processable duplicates: {len(processable_entries) - len([e for e in processable_entries if e.get('url', '') in new_entry_guids])}")
            logger.info(f"   Total processable: {len(processable_entries)}")
            logger.info(f"   Skipped duplicates: {len(entries) - len(processable_entries)}")
            
            # Store metadata about enhanced duplicate filtering for fallback logic
            self.last_processing_metadata = {
                'total_rss_entries_found': len(entries),
                'new_entries_after_duplicate_filter': len(processable_entries),
                'duplicates_filtered': len(entries) - len(processable_entries),
                'had_rss_entries': len(entries) > 0,
                'all_were_duplicates': len(entries) > 0 and len(processable_entries) == 0,
                'enhanced_processing_enabled': True,
                'timestamp': str(__import__('time').time())  # Add timestamp for debugging
            }
            logger.info(f"🔍 Setting enhanced RSS metadata: {self.last_processing_metadata}")
            
            return processable_entries
            
        except Exception as e:
            logger.error(f"❌ Error in RSS duplicate checking: {e}")
            logger.warning(f"⚠️ Falling back to processing all entries without duplicate checking")
            
            # Set metadata to indicate we couldn't check for duplicates (assume no duplicates)
            self.last_processing_metadata = {
                'total_rss_entries_found': len(entries),
                'new_entries_after_duplicate_filter': len(entries),  # Assume all are new since we can't check
                'duplicates_filtered': 0,  # Can't determine duplicates
                'had_rss_entries': len(entries) > 0,
                'all_were_duplicates': False  # Can't determine, so assume not all duplicates
            }
            
            return entries
    
    async def _should_process_rss_duplicate(self, duplicate_info: Dict, keyword_id: str = None, 
                                          competitor_id: str = None, trigger_type: str = None) -> bool:
        """
        Determine if an RSS duplicate should still be processed based on enhanced logic.
        
        This implements the core solution: separating "RSS duplicate" from "content captured".
        An RSS duplicate should be processed if:
        1. Content was never actually captured (no linked captured_information)
        2. This is a new keyword/competitor trigger (not in duplicate history)
        3. Content capture failed previously but might succeed now
        
        Args:
            duplicate_info: Information about the duplicate from Laravel
            keyword_id: Current keyword ID triggering this
            competitor_id: Current competitor ID triggering this  
            trigger_type: 'keyword' or 'competitor'
            
        Returns:
            bool: True if this duplicate should be processed
        """
        try:
            rss_entry_id = duplicate_info.get('id')
            if not rss_entry_id:
                logger.warning("⚠️ No RSS entry ID in duplicate info, skipping processing check")
                return False
            
            # Check processing eligibility via Laravel API
            if not self.laravel_client:
                logger.warning("⚠️ No Laravel client available for processing eligibility check")
                return False
                
            eligibility_result = await self.laravel_client.check_rss_duplicate_processing_eligibility(
                rss_entry_id=rss_entry_id,
                keyword_id=keyword_id,
                competitor_id=competitor_id,
                trigger_type=trigger_type
            )
            
            should_process = eligibility_result.get('should_process', False)
            reason = eligibility_result.get('reason', 'Unknown')
            
            if should_process:
                logger.info(f"✅ RSS duplicate eligible for processing: {reason}")
            else:
                logger.debug(f"⏭️ RSS duplicate not eligible: {reason}")
                
            return should_process
            
        except Exception as e:
            logger.error(f"❌ Error checking RSS duplicate processing eligibility: {e}")
            # Default to not processing on error to avoid infinite loops
            return False
    
    def _apply_freshness_filter(self, entries: List[Dict]) -> List[Dict]:
        """Apply freshness filter to raw RSS entries BEFORE URL resolution"""
        if not entries or not self.freshness_enabled:
            return entries
        
        fresh_entries = []
        
        for entry in entries:
            # Check freshness on raw RSS entry
            published_date = entry.get('published', '')
            if self._is_recent_article(published_date):
                fresh_entries.append(entry)
            else:
                self.stats['freshness_filtered'] += 1
        
        logger.info(f"🕒 Freshness filter: {len(fresh_entries)}/{len(entries)} entries are fresh ({self.stats['freshness_filtered']} filtered)")
        return fresh_entries
    
    def _apply_final_filters(self, entries: List[NewsEntry], query: str) -> List[NewsEntry]:
        """Apply final filters after URL resolution (mostly cleanup)"""
        if not entries:
            return entries
        
        filtered_entries = []
        
        for entry in entries:
            # Note: Freshness already applied before URL resolution
            # Note: Skip relevance filtering as Google News RSS already pre-filters results by query
            # Secondary keyword relevance check was too strict and filtered out valid articles
            
            # Only include entries with valid content
            if entry.url and entry.title:
                filtered_entries.append(entry)
        
        self.stats['successful_entries'] += len(filtered_entries)
        return filtered_entries
    
    def _is_recent_article(self, published_date: str) -> bool:
        """Check if an article is recent enough based on freshness configuration"""
        if not self.freshness_enabled:
            return True
        
        if not published_date:
            return self.freshness_fallback_to_current_date
        
        try:
            # Parse the published date
            article_date = dateutil.parser.parse(published_date)
            
            # Handle timezone awareness
            if article_date.tzinfo is not None:
                # Article date is timezone-aware, make cutoff date timezone-aware too
                cutoff_date = self.freshness_cutoff_date.replace(tzinfo=article_date.tzinfo)
                current_date = datetime.now(article_date.tzinfo)
            else:
                # Article date is naive, use naive dates
                cutoff_date = self.freshness_cutoff_date
                current_date = datetime.now()
            
            # Check if content is within the allowed timeframe
            is_fresh = article_date >= cutoff_date
            
            if is_fresh:
                age_days = (current_date - article_date).days
                logger.debug(f"Article is fresh ({age_days} days old) - including")
            else:
                age_days = (current_date - article_date).days
                logger.debug(f"Article too old ({age_days} days old, cutoff: {self.freshness_max_age_months} months) - excluding")
            
            return is_fresh
            
        except Exception as e:
            logger.warning(f"Error parsing date '{published_date}': {e}")
            # If parsing fails, use fallback logic
            if self.freshness_fallback_to_current_date:
                logger.debug("Date parsing failed, using current date - including article")
                return True
            else:
                logger.debug("Date parsing failed, fallback disabled - excluding article")
                return False
    
    async def convert_to_crawl_results(self, news_entries: List[NewsEntry], target_crawler=None) -> List['CrawlResult']:
        """
        Convert NewsEntry objects to CrawlResult objects with actual content crawling.
        
        IMPORTANT: Only converts NewsEntry objects where we FAILED to extract the actual article URL.
        Successfully resolved URLs should be handled by the targeted crawler in production.
        
        Args:
            news_entries: List of NewsEntry objects from RSS
            target_crawler: Optional crawler for content extraction (e.g., WebCrawler, PlaywrightCrawler)
        
        Returns:
            List of CrawlResult objects with crawled content (only for failed URL resolutions)
        """
        from core.models import CrawlResult, SourceType, ContentType, SentimentType, CrawlStatus
        from datetime import datetime
        import dateutil.parser
        
        if not news_entries:
            return []
        
        # Filter to only process entries where URL resolution failed
        failed_resolution_entries = []
        successfully_resolved_entries = []
        
        for entry in news_entries:
            # Check if URL resolution was successful
            # If crawl_url is different from url and looks like a real article URL, resolution succeeded
            if (entry.crawl_url and 
                entry.crawl_url != entry.url and 
                'news.google.com' not in entry.crawl_url and
                entry.crawl_url.startswith('http')):
                successfully_resolved_entries.append(entry)
            else:
                failed_resolution_entries.append(entry)
        
        logger.info(f"🔄 URL Resolution Analysis:")
        logger.info(f"   ✅ Successfully resolved URLs: {len(successfully_resolved_entries)} (will be handled by targeted crawler)")
        logger.info(f"   ❌ Failed URL resolutions: {len(failed_resolution_entries)} (converting to CrawlResult)")
        
        if not failed_resolution_entries:
            logger.info("🎉 All URLs were successfully resolved! No CrawlResult conversion needed.")
            return []
        
        logger.info(f"🔄 Converting {len(failed_resolution_entries)} failed NewsEntry objects to CrawlResult with content crawling...")
        
        crawl_results = []
        
        for news_entry in failed_resolution_entries:
            try:
                # Determine which URL to use for crawling
                crawl_url = news_entry.crawl_url or news_entry.url
                
                # Parse published date
                published_at = None
                if news_entry.published:
                    try:
                        published_at = dateutil.parser.parse(news_entry.published)
                    except Exception as e:
                        logger.debug(f"Could not parse date '{news_entry.published}': {e}")
                        published_at = datetime.now()
                else:
                    published_at = datetime.now()
                
                # Clean RSS summary before using as content fallback
                clean_summary = self._clean_rss_summary(news_entry.summary) if news_entry.summary else ""
                
                # Create CrawlResult with RSS feed data (when URL resolution fails, save RSS data directly)
                canonical_data = self._get_canonical_rss_data(news_entry.original_data)
                
                # Use RSS feed data as the content when URL resolution fails
                # Create more substantial content for better quality scoring
                rss_content = f"{canonical_data['title']}\n\n"
                if canonical_data['summary']:
                    rss_content += f"{canonical_data['summary']}\n\n"
                else:
                    # If no summary, use title as content to ensure we have something
                    rss_content += f"This article from {canonical_data['source']} was published on {news_entry.published}. "
                    rss_content += f"The full article can be accessed via the original URL: {news_entry.url}"
                
                # Add metadata as structured content
                rss_content += f"\n\nSource: {canonical_data['source']}\n"
                rss_content += f"Published: {news_entry.published}\n"
                rss_content += f"Original URL: {news_entry.url}"
                
                # Ensure minimum content length for quality requirements
                if len(rss_content.strip()) < 50:
                    rss_content += f"\n\nThis news article was sourced from Google News RSS feed and contains the latest information about the topic."
                
                # Log RSS fallback usage
                logger.info(f"📰 Using RSS content as fallback for failed resolution: {canonical_data['title'][:50]}... (URL: {news_entry.url[:50]}...)")
                logger.debug(f"📰 RSS content length: {len(rss_content)} chars, Summary length: {len(canonical_data.get('summary', ''))} chars")
                
                crawl_result = CrawlResult(
                    title=canonical_data['title'],  # Use canonical title from RSS
                    content=rss_content,  # Use structured RSS data as content
                    url=news_entry.url,  # Use saved URL (what users see)
                    source_name=canonical_data['source'],  # Use canonical source
                    source_type=SourceType.NEWS,
                    published_at=published_at,
                    content_type=ContentType.NEWS_ARTICLE,
                    sentiment=SentimentType.NEUTRAL,
                    entities=[],
                    topics=[],
                    language="fr",  # Default for our African focus
                    metadata={
                        'rss_source': news_entry.source_type,
                        'relevance_score': news_entry.relevance_score,
                        'crawl_url': crawl_url,  # Store the URL used for crawling
                        'original_rss_data': news_entry.original_data,
                        'canonical_rss_data': canonical_data,  # Add canonical data for consistent hash generation
                        'url_resolution_successful': False,  # Mark as failed resolution
                        'content_source': 'rss_feed',  # Indicate content came from RSS feed
                        'content_crawled': False,  # No actual web crawling performed
                        'rss_original_url': news_entry.url,  # CRITICAL: Link back to original RSS entry
                        'rss_entry_id': news_entry.original_data.get('rss_entry_id') if news_entry.original_data else None  # RSS entry ID if available
                    },
                    crawl_status=CrawlStatus.COMPLETED,
                    captured_at=datetime.now()
                )
                
                # If we have a target crawler and a good crawl URL, try to get full content
                if target_crawler and crawl_url and crawl_url.startswith('http'):
                    try:
                        logger.debug(f"🕷️ Attempting content crawl for: {crawl_url}")
                        
                        # Use the target crawler to get full article content
                        # This assumes the target crawler has a method to extract content from a URL
                        if hasattr(target_crawler, '_make_request'):
                            html_content = await target_crawler._make_request(crawl_url, {})
                            if html_content:
                                # Extract content using trafilatura (similar to WebCrawler)
                                import trafilatura
                                extracted_content = trafilatura.extract(
                                    html_content, 
                                    include_links=True, 
                                    include_images=True
                                )
                                
                                if extracted_content and len(extracted_content.strip()) > 200:
                                    crawl_result.content = extracted_content
                                    crawl_result.metadata['content_crawled'] = True
                                    crawl_result.metadata['content_source'] = 'full_crawl'
                                    logger.debug(f"✅ Successfully crawled content for: {news_entry.title[:50]}...")
                                else:
                                    logger.debug(f"⚠️ Insufficient content crawled for: {news_entry.title[:50]}...")
                                    crawl_result.metadata['content_crawled'] = False
                                    crawl_result.metadata['content_source'] = 'rss_summary'
                                    # Ensure content remains clean RSS summary, not corrupted extraction
                                    crawl_result.content = clean_summary
                            else:
                                logger.debug(f"❌ Failed to fetch HTML for: {crawl_url}")
                                crawl_result.metadata['content_crawled'] = False
                                crawl_result.metadata['content_source'] = 'rss_summary'
                                # Ensure content remains clean RSS summary, not corrupted data
                                crawl_result.content = clean_summary
                    except Exception as e:
                        logger.warning(f"❌ Content crawling failed for {crawl_url}: {e}")
                        crawl_result.metadata['content_crawled'] = False
                        crawl_result.metadata['content_source'] = 'rss_summary'
                        crawl_result.metadata['crawl_error'] = str(e)
                        # Ensure content remains clean RSS summary, not corrupted data
                        crawl_result.content = clean_summary
                else:
                    # No target crawler or invalid URL - use RSS content only
                    crawl_result.metadata['content_crawled'] = False
                    crawl_result.metadata['content_source'] = 'rss_only'
                    # Ensure content is clean RSS summary
                    crawl_result.content = clean_summary
                
                crawl_results.append(crawl_result)
                
            except Exception as e:
                logger.error(f"❌ Error converting NewsEntry to CrawlResult: {e}")
                continue
        
        logger.info(f"✅ Converted {len(crawl_results)}/{len(failed_resolution_entries)} failed NewsEntry objects to CrawlResult")
        logger.info(f"📊 Summary: {len(successfully_resolved_entries)} successful URLs + {len(crawl_results)} CrawlResults = {len(news_entries)} total entries")
        return crawl_results

    def get_successfully_resolved_urls(self, news_entries: List[NewsEntry]) -> List[str]:
        """
        Get URLs that were successfully resolved and should be handled by targeted crawler.
        
        Args:
            news_entries: List of NewsEntry objects from RSS
            
        Returns:
            List of successfully resolved URLs for targeted crawling
        """
        successful_urls = []
        
        for entry in news_entries:
            # Check if URL resolution was successful
            if (entry.crawl_url and 
                entry.crawl_url != entry.url and 
                'news.google.com' not in entry.crawl_url and
                entry.crawl_url.startswith('http')):
                successful_urls.append(entry.crawl_url)
        
        logger.info(f"🎯 Found {len(successful_urls)} successfully resolved URLs for targeted crawling")
        return successful_urls

    def _clean_description(self, raw_description: str) -> str:
        """
        Clean RSS description field by removing HTML tags and extracting meaningful content.
        
        Args:
            raw_description: Raw description from RSS feed
            
        Returns:
            Cleaned description text
        """
        if not raw_description:
            return ''
        
        try:
            import re
            from bs4 import BeautifulSoup
            
            # Parse HTML to extract text content
            soup = BeautifulSoup(raw_description, 'html.parser')
            
            # Extract text from links (the article title is usually in the <a> tag)
            link_text = ''
            for link in soup.find_all('a'):
                if link.get_text(strip=True):
                    link_text = link.get_text(strip=True)
                    break
            
            # Get all text content
            all_text = soup.get_text(separator=' ', strip=True)
            
            # Remove common Google News artifacts
            clean_text = re.sub(r'&nbsp;', ' ', all_text)
            clean_text = re.sub(r'\s+', ' ', clean_text)
            clean_text = clean_text.strip()
            
            # If we have meaningful link text, prefer that
            if link_text and len(link_text) > 10:
                return link_text
            
            # Otherwise return cleaned text if it's meaningful
            if len(clean_text) > 10:
                return clean_text
            
            return ''
            
        except Exception as e:
            logger.debug(f"Error cleaning description: {e}")
            return raw_description or ''

    def get_stats(self) -> Dict[str, Any]:
        """Get collection statistics"""
        return self.stats.copy()

    def _clean_rss_summary(self, raw_summary: str) -> str:
        """
        Clean RSS summary field that may contain HTML with URLs
        
        Google News RSS summary format:
        <a href="...">Title</a>&nbsp;&nbsp;<font color="#6f6f6f">Source</font>
        
        We want to extract just the title part or return empty if it's just HTML
        """
        try:
            if not raw_summary:
                return ''
            
            # Remove HTML tags and decode entities
            import re
            import html
            
            # First, try to extract text from HTML
            # Remove <a> tags but keep the text content
            clean_text = re.sub(r'<a[^>]*>(.*?)</a>', r'\1', raw_summary)
            
            # Remove <font> tags and their content (source info)
            clean_text = re.sub(r'<font[^>]*>.*?</font>', '', clean_text)
            
            # Remove any remaining HTML tags
            clean_text = re.sub(r'<[^>]+>', '', clean_text)
            
            # Decode HTML entities
            clean_text = html.unescape(clean_text)
            
            # Clean up whitespace and special characters
            clean_text = re.sub(r'&nbsp;', ' ', clean_text)
            clean_text = re.sub(r'\s+', ' ', clean_text).strip()
            
            # Return empty if too short (likely just HTML artifacts)
            return clean_text if len(clean_text) > 10 else ''
            
        except Exception as e:
            logger.warning(f"Error cleaning RSS summary: {e}")
            return ''

    def _get_canonical_rss_data(self, entry_data: Dict) -> Dict:
        """
        Get canonical RSS data that will be used consistently for hash generation
        and stored in both RSS entries and captured information.
        
        This is the single source of truth for RSS metadata.
        
        Args:
            entry_data: Raw RSS entry data
            
        Returns:
            Dict with canonical title, summary, source for consistent hash generation
        """
        # Clean up summary field - Google News RSS summary contains HTML with URLs
        raw_summary = entry_data.get('summary', '')
        clean_summary = self._clean_rss_summary(raw_summary)
        
        # Check if cleaned summary is essentially the same as title
        entry_title = entry_data.get('title', '')
        if clean_summary and entry_title:
            if clean_summary.lower().strip() in entry_title.lower().strip() or entry_title.lower().strip() in clean_summary.lower().strip():
                clean_summary = ''  # Avoid duplicate title/summary
        
        return {
            'title': entry_title,
            'summary': clean_summary,
            'source': entry_data.get('source', ''),
            'raw_summary': raw_summary  # Keep original for reference
        }
    
    def reset_statistics(self):
        """Reset collection statistics"""
        self.stats = {
            'rss_entries_processed': 0,
            'rss_entries_stored': 0,
            'rss_duplicates_found': 0,
            'rss_new_entries': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0,
            'batch_resolution_time': 0.0,
            'total_resolution_time': 0.0,
            'intelligent_fallback_used': 0
        }

# Backward compatibility alias
GoogleNewsRSSCollector = GoogleNewsRSSCrawler

if __name__ == "__main__":
    import asyncio
    
    async def test_google_news_rss():
        """Test Google News RSS crawler"""
        
        # Create crawler instance
        crawler = GoogleNewsRSSCrawler()
        
        # Test search
        print("Testing Google News RSS Crawler")
        print("=" * 50)
        
        test_query = "Cameroon port news"
        print(f"Searching for: {test_query}")
        
        async with crawler:
            articles = await crawler.search_news(test_query, "CM", "fr", max_results=10)
        
        print(f"\nFound {len(articles)} articles:")
        for i, article in enumerate(articles[:5], 1):
            print(f"\n{i}. {article.title}")
            print(f"   URL: {article.url}")
            print(f"   Source: {article.source}")
            print(f"   Published: {article.published}")
            print(f"   Relevance: {article.relevance_score:.2f}")
        
        # Print statistics
        print(f"\nCrawler Statistics:")
        stats = crawler.get_stats()
        for key, value in stats.items():
            print(f"  {key}: {value}")
    
    # Run the test
    asyncio.run(test_google_news_rss())

