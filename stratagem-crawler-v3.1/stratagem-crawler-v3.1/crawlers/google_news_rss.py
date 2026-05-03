#!/usr/bin/env python3
"""
Google News RSS Collector for African Countries
Collects news from Google News RSS feeds for all African countries
"""

import feedparser
import logging
import re
import time
import urllib.parse
import hashlib
import asyncio
from typing import List, Optional, Tuple
from dataclasses import dataclass
from urllib.parse import urlencode, urlparse, parse_qs
import requests
from requests.adapters import HTTPAdapter
from urllib3.util.retry import Retry
import ssl
from urllib3.util.ssl_ import create_urllib3_context

# Configure logging
logger = logging.getLogger(__name__)

@dataclass
class NewsEntry:
    """Represents a news entry from RSS feed"""
    title: str
    url: str
    summary: str
    source: str
    published: str
    relevance_score: float = 0.0

class GoogleNewsRSSCollector:
    """Collects news from Google News RSS feeds for African countries"""
    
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
    
    # Simplified base URLs - using only the main Google News RSS
    BASE_URLS = [
        'https://news.google.com/rss'
    ]
    
    # Default languages for African context
    DEFAULT_LANGUAGES = ['fr', 'en']
    
    def __init__(self, config=None, **kwargs):
        """Initialize the collector with config object or individual parameters for backward compatibility"""
        if config is not None:
            # Use config object (preferred method)
            self.max_entries = config.google_news_rss.max_entries
            self.timeout = config.google_news_rss.timeout
            self.max_resolve_urls = config.google_news_rss.max_resolve_urls
            self.use_date_optimization = config.google_news_rss.use_date_optimization
            self.max_age_days = 7  # Legacy parameter, kept for compatibility
            
            # Initialize freshness configuration from config
            self._init_freshness_config_from_config(config.google_news_rss.freshness_config)
        else:
            # Backward compatibility: use individual parameters
            self.max_entries = kwargs.get('max_entries', 50)
            self.timeout = kwargs.get('timeout', 15)
            self.max_resolve_urls = kwargs.get('max_resolve_urls', 30)
            self.max_age_days = kwargs.get('max_age_days', 7)
            self.use_date_optimization = kwargs.get('use_date_optimization', True)
            
            # Initialize freshness configuration from dict
            self._init_freshness_config(kwargs.get('freshness_config'))
        
        self.session = self._create_session()
        
        # Statistics tracking
        self.stats = {
            'rss_entries_processed': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0
        }
    
    def _init_freshness_config_from_config(self, freshness_config):
        """Initialize freshness configuration from config object"""
        self.freshness_enabled = freshness_config.enabled
        self.freshness_max_age_months = freshness_config.max_age_months
        self.freshness_fallback_to_current_date = freshness_config.fallback_to_current_date
        self.freshness_strict_mode = freshness_config.strict_mode
        
        # Calculate the cutoff date
        from datetime import datetime
        from dateutil.relativedelta import relativedelta
        self.freshness_cutoff_date = datetime.now() - relativedelta(months=self.freshness_max_age_months)
        
        logger.info(f"📅 RSS Freshness Filter initialized from config:")
        logger.info(f"   Enabled: {self.freshness_enabled}")
        logger.info(f"   Max age: {self.freshness_max_age_months} months")
        logger.info(f"   Cutoff date: {self.freshness_cutoff_date.strftime('%Y-%m-%d')}")
        logger.info(f"   Fallback to current date: {self.freshness_fallback_to_current_date}")
        logger.info(f"   Strict mode: {self.freshness_strict_mode}")
        logger.info(f"   Date optimization: {self.use_date_optimization}")

    def _init_freshness_config(self, freshness_config: dict = None):
        """Initialize freshness configuration similar to ContentFreshnessProcessor (legacy method)"""
        if freshness_config:
            self.freshness_enabled = freshness_config.get('enabled', True)
            self.freshness_max_age_months = freshness_config.get('max_age_months', 6)
            self.freshness_fallback_to_current_date = freshness_config.get('fallback_to_current_date', True)
            self.freshness_strict_mode = freshness_config.get('strict_mode', False)
        else:
            # Default freshness configuration (6 months like ContentFreshnessProcessor)
            self.freshness_enabled = True
            self.freshness_max_age_months = 6
            self.freshness_fallback_to_current_date = True
            self.freshness_strict_mode = False
        
        # Calculate the cutoff date
        from datetime import datetime
        from dateutil.relativedelta import relativedelta
        self.freshness_cutoff_date = datetime.now() - relativedelta(months=self.freshness_max_age_months)
        
        logger.info(f"📅 RSS Freshness Filter initialized:")
        logger.info(f"   Enabled: {self.freshness_enabled}")
        logger.info(f"   Max age: {self.freshness_max_age_months} months")
        logger.info(f"   Cutoff date: {self.freshness_cutoff_date.strftime('%Y-%m-%d')}")
        logger.info(f"   Fallback to current date: {self.freshness_fallback_to_current_date}")
        logger.info(f"   Strict mode: {self.freshness_strict_mode}")
        
    def _create_session(self) -> requests.Session:
        """Create a session with SSL handling and retry strategy"""
        session = requests.Session()
        
        # Configure retry strategy
        retry_strategy = Retry(
            total=3,
            backoff_factor=1,
            status_forcelist=[429, 500, 502, 503, 504],
        )
        
        # Create SSL context that's more permissive
        ssl_context = create_urllib3_context()
        ssl_context.check_hostname = False
        ssl_context.verify_mode = ssl.CERT_NONE
        
        # Mount adapter with SSL context
        adapter = HTTPAdapter(max_retries=retry_strategy)
        session.mount('https://', adapter)
        session.mount('http://', adapter)
        
        # Set SSL context for the session
        session.verify = False
        import urllib3
        urllib3.disable_warnings(urllib3.exceptions.InsecureRequestWarning)
        
        # Set headers
        session.headers.update({
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
            'Accept': 'application/rss+xml, application/xml, text/xml, */*',
            'Accept-Language': 'fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7',
            'Accept-Encoding': 'gzip, deflate, br',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
        })
        
        return session
    
    def build_rss_url(self, query: str, language: str = 'en,fr', country: str = 'CM', date_range: bool = None) -> str:
        """Build Google News RSS URL for a specific query, language, and country with optional date range optimization"""
        # Use instance variable if date_range not specified
        if date_range is None:
            date_range = self.use_date_optimization
            
        # URL encode the query
        encoded_query = urllib.parse.quote_plus(query)
        
        # Add date range parameters for freshness optimization if enabled
        # Check freshness_enabled first, then use date_range for optimization control
        if self.freshness_enabled and date_range:
            from datetime import datetime
            from dateutil.relativedelta import relativedelta
            
            # Calculate date range based on freshness configuration
            end_date = datetime.now()
            start_date = end_date - relativedelta(months=self.freshness_max_age_months)
            
            # Format dates for Google News (YYYY-MM-DD)
            start_date_str = start_date.strftime('%Y-%m-%d')
            end_date_str = end_date.strftime('%Y-%m-%d')
            
            # Add date range to query for server-side filtering
            date_optimized_query = f"{query}+after:{start_date_str}+before:{end_date_str}"
            encoded_query = urllib.parse.quote_plus(date_optimized_query)
            
            logger.debug(f"📅 Using date-optimized RSS query: '{date_optimized_query}' (range: {start_date_str} to {end_date_str})")
        
        # Handle combined language strings (e.g., 'en,fr' -> use first language for URL)
        if ',' in language:
            primary_language = language.split(',')[0]
            logger.debug(f"📝 Combined language '{language}' detected, using primary language '{primary_language}' for RSS URL")
        else:
            primary_language = language
        
        # Build the RSS URL
        rss_url = f"https://news.google.com/rss/search?q={encoded_query}&hl={primary_language}&gl={country}&ceid={country}:{primary_language}"
        
        return rss_url
    
    
    def _calculate_content_hash(self, title: str, content: str) -> str:
        """Calculate a hash of the content for duplicate detection (from rss_crawler.py)"""
        # Normalize content for better duplicate detection
        normalized_content = re.sub(r'\s+', ' ', f"{title} {content}".strip().lower())
        return hashlib.sha256(normalized_content.encode()).hexdigest()
    
    def _clean_content(self, content: str) -> str:
        """Clean and normalize content"""
        if not content:
            return ''
        
        content = re.sub(r'<[^>]+>', '', content)
        content = ' '.join(content.split())
        content = content.replace('&nbsp;', ' ')
        content = content.replace('&amp;', '&')
        content = content.replace('&lt;', '<')
        content = content.replace('&gt;', '>')
        
        return content.strip()
    
    def _normalize_url(self, url: str) -> str:
        """Normalize URL for duplicate detection (from rss_crawler.py)"""
        if not url:
            return ""
        
        # Remove common tracking parameters
        tracking_params = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid']
        try:
            from urllib.parse import urlparse, parse_qs, urlunparse
            parsed = urlparse(url)
            query_params = parse_qs(parsed.query)
            
            # Remove tracking parameters
            for param in tracking_params:
                query_params.pop(param, None)
            
            # Rebuild URL
            new_query = '&'.join([f"{k}={v[0]}" for k, v in query_params.items()])
            normalized = urlunparse((parsed.scheme, parsed.netloc, parsed.path, parsed.params, new_query, parsed.fragment))
            return normalized.lower()
        except Exception:
            return url.lower()
    
    def _is_relevant_to_keywords(self, title: str, content: str, keywords: List[str]) -> bool:
        """Light keyword relevance check as secondary filter (lighter than rss_crawler.py)"""
        if not keywords:
            return True  # If no keywords, consider everything relevant
        
        # Normalize text for comparison
        text_to_check = f"{title} {content}".lower()
        
        for keyword in keywords:
            keyword_lower = keyword.lower()
            
            # Check for exact keyword match
            if keyword_lower in text_to_check:
                logger.debug(f"Found exact keyword match: '{keyword}' in content")
                return True
            
            # Check for individual word matches (for multi-word keywords)
            keyword_words = keyword_lower.split()
            if len(keyword_words) > 1:
                # For multi-word keywords, check if at least 1 word matches
                matches = sum(1 for word in keyword_words if word in text_to_check)
                if matches >= 1:
                    logger.debug(f"Found partial keyword match: {matches}/{len(keyword_words)} words from '{keyword}'")
                    return True
            else:
                # For single words, check for partial matches
                if keyword_lower in text_to_check:
                    logger.debug(f"Found partial keyword match: '{keyword}' in content")
                    return True
        
        # If no keyword matches found, be more lenient - check if any significant word appears
        for keyword in keywords:
            keyword_lower = keyword.lower()
            keyword_words = keyword_lower.split()
            
            # Check if any significant word (3+ chars) from the keyword appears
            for word in keyword_words:
                if len(word) >= 3 and word in text_to_check:
                    logger.debug(f"Found significant word match: '{word}' from '{keyword}' in content")
                    return True
        
        return False
    
    def _calculate_relevance_score(self, title: str, content: str, keywords: List[str]) -> float:
        """Calculate relevance score for an entry based on keywords"""
        if not keywords:
            return 0.8  # Default high score if no keywords
        
        text = f"{title} {content}".lower()
        total_score = 0.0
        
        for keyword in keywords:
            keyword_lower = keyword.lower()
            
            # Exact match gets highest score
            if keyword_lower in text:
                total_score += 1.0
            
            # Partial match gets lower score
            elif any(word in text for word in keyword_lower.split()):
                total_score += 0.5
        
        # Normalize score but ensure minimum of 0.3 for any match
        if total_score > 0:
            return max(total_score / len(keywords), 0.3)
        else:
            return 0.8  # Default high score since Google already filtered
    
    async def parse_rss_feed(self, rss_url: str, keywords: List[str] = None) -> List[NewsEntry]:
        """Parse RSS feed and extract news entries with advanced filtering"""
        try:
            logger.info(f"Fetching RSS feed: {rss_url}")
            response = self.session.get(rss_url, timeout=self.timeout)
            response.raise_for_status()
            
            # Parse with feedparser (much more reliable than manual XML parsing)
            feed = feedparser.parse(response.content)
            
            if not feed or not feed.entries:
                logger.warning(f"No entries found in RSS feed: {rss_url}")
                return []
            
            # Limit entries upfront to prevent performance issues
            max_entries = min(len(feed.entries), self.max_entries)
            logger.info(f"Processing {max_entries} RSS entries from {rss_url}")
            
            entries = []
            resolved_count = 0
            processed_content_hashes = set()
            processed_urls = set()
            
            for i, entry in enumerate(feed.entries[:max_entries]):
                self.stats['rss_entries_processed'] += 1
                try:
                    # Extract basic information
                    title = getattr(entry, 'title', 'Untitled')
                    if not title or title.strip() == '':
                        logger.debug(f"Skipping entry {i+1} with empty title")
                        continue
                    
                    link = getattr(entry, 'link', '')
                    description = getattr(entry, 'summary', '') or getattr(entry, 'description', '')
                    pub_date = getattr(entry, 'published', '')
                    source = getattr(entry, 'source', 'Unknown')
                    
                    # Clean content
                    clean_title = self._clean_content(title)
                    clean_description = self._clean_content(description)
                    
                    # Check if article is recent enough
                    if not self._is_recent_article(pub_date):
                        self.stats['freshness_filtered'] += 1
                        logger.debug(f"Skipping old entry {i+1}: {clean_title[:50]}... (published: {pub_date})")
                        continue
                    
                    # Secondary keyword relevance check (lighter than before)
                    if keywords and not self._is_relevant_to_keywords(clean_title, clean_description, keywords):
                        self.stats['relevance_filtered'] += 1
                        logger.debug(f"Skipping non-relevant entry {i+1}: {clean_title[:50]}...")
                        continue
                    
                    # Check for duplicates using both content hash and URL normalization
                    content_hash = self._calculate_content_hash(clean_title, clean_description)
                    normalized_url = self._normalize_url(link)
                    
                    if content_hash in processed_content_hashes or normalized_url in processed_urls:
                        self.stats['duplicate_filtered'] += 1
                        logger.debug(f"Skipping duplicate entry {i+1}: {clean_title[:50]}...")
                        continue
                    
                    # Add to processed sets
                    processed_content_hashes.add(content_hash)
                    processed_urls.add(normalized_url)
                    
                    # Only resolve URLs for the first few entries to save time
                    if resolved_count < self.max_resolve_urls:
                        # Clean the Google News URL to get the actual article URL
                        clean_url = await self._clean_google_news_url(link)
                        
                        # Skip entries that couldn't be resolved to real URLs
                        if 'news.google.com' in clean_url:
                            self.stats['url_resolution_failed'] += 1
                            logger.debug(f"Skipping unresolved Google News URL: {clean_url}")
                            continue
                        
                        resolved_count += 1
                    else:
                        # For remaining entries, skip them entirely to avoid Google News URLs
                        logger.debug(f"Skipping entry {i+1} to avoid unresolved Google News URLs")
                        continue
                    
                    # Calculate relevance score based on keyword matching
                    relevance_score = self._calculate_relevance_score(clean_title, clean_description, keywords) if keywords else 0.8
                    
                    news_entry = NewsEntry(
                        title=clean_title,
                        url=clean_url,
                        summary=clean_description,
                        source=source,
                        published=pub_date,
                        relevance_score=relevance_score
                    )
                    
                    entries.append(news_entry)
                    self.stats['successful_entries'] += 1
                    logger.debug(f"Processed RSS entry {i+1}/{max_entries} - Added to results (relevance: {relevance_score:.2f})")
                    
                except Exception as e:
                    logger.warning(f"Error parsing RSS item: {e}")
                    continue
            
            logger.info(f"Successfully parsed {len(entries)} relevant entries from RSS feed")
            logger.info(f"📊 RSS Statistics: {self.stats['rss_entries_processed']} processed, "
                       f"{self.stats['freshness_filtered']} freshness filtered, "
                       f"{self.stats['relevance_filtered']} relevance filtered, "
                       f"{self.stats['duplicate_filtered']} duplicate filtered, "
                       f"{self.stats['url_resolution_failed']} URL resolution failed, "
                       f"{self.stats['successful_entries']} successful")
            return entries
            
        except Exception as e:
            logger.error(f"Error fetching RSS feed: {e}")
            return []
    
    def get_statistics(self) -> dict:
        """Get RSS processing statistics"""
        stats = self.stats.copy()
        
        # Add optimization metrics
        total_processed = stats['rss_entries_processed']
        freshness_filtered = stats['freshness_filtered']
        
        if total_processed > 0:
            optimization_efficiency = (freshness_filtered / total_processed) * 100
            stats['optimization_efficiency'] = round(optimization_efficiency, 2)
            stats['server_side_filtering_benefit'] = f"{freshness_filtered} articles filtered server-side"
        
        return stats
    
    def reset_statistics(self):
        """Reset RSS processing statistics"""
        self.stats = {
            'rss_entries_processed': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0
        }
    
    async def _clean_google_news_url(self, google_url: str) -> str:
        """Clean Google News URL to get the actual article URL using async Playwright"""
        try:
            from .google_news_resolver_async import resolve_google_news_url_async
            resolved_url = await resolve_google_news_url_async(google_url)
            if resolved_url:
                logger.debug(f"Resolved Google News URL: {google_url} -> {resolved_url}")
                return resolved_url
            else:
                logger.warning(f"Could not resolve Google News URL: {google_url}")
                return google_url
        except Exception as e:
            logger.warning(f"Error resolving Google News URL {google_url}: {e}")
            return google_url
    
    def _is_valid_news_url(self, url: str) -> bool:
        """Check if URL is a valid news URL"""
        try:
            parsed = urlparse(url)
            if not parsed.scheme or not parsed.netloc:
                return False
            
            # Skip Google News URLs as they should be resolved first
            if 'news.google.com' in url:
                return False
            
            # Check if it's a news domain
            news_domains = [
                'bbc.com', 'cnn.com', 'reuters.com', 'ap.org', 'afp.com',
                'lemonde.fr', 'france24.com', 'rfi.fr', 'jeuneafrique.com',
                'allafrica.com', 'africanbusinesscentral.com', 'africanbusinessmagazine.com',
                'challenges.fr', 'off-investigation.com', 'lemarin.fr',
                'edition.cnn.com', 'www.challenges.fr', 'www.lemonde.fr',
                'www.france24.com', 'www.rfi.fr', 'www.jeuneafrique.com'
            ]
            
            domain = parsed.netloc.lower()
            return any(news_domain in domain for news_domain in news_domains)
            
        except Exception:
            return False
    
    
    
    async def collect_news(self, query: str, language: str = 'en,fr', country: str = 'CM', use_date_optimization: bool = None) -> List[NewsEntry]:
        """Collect news for a specific query, language, and country with optional date range optimization"""
        try:
            # Set current keywords for filtering
            self.current_keywords = [query]
            
            # Use instance configuration if parameter not specified
            if use_date_optimization is None:
                use_date_optimization = self.use_date_optimization
            
            logger.debug(f"📅 Google News RSS collection: freshness_enabled={self.freshness_enabled}, use_date_optimization={use_date_optimization}")
            
            # Handle multiple languages by making separate requests
            if ',' in language:
                languages = [lang.strip() for lang in language.split(',')]
                logger.info(f"🌍 Multiple languages detected: {languages}, making separate requests for each")
                
                all_entries = []
                for lang in languages:
                    logger.debug(f"📰 Collecting news in {lang} for {query}")
                    rss_url = self.build_rss_url(query, lang, country, date_range=use_date_optimization)
                    entries = await self.parse_rss_feed(rss_url, [query])
                    all_entries.extend(entries)
                    
                    # Small delay between language requests
                    if len(languages) > 1:
                        await asyncio.sleep(0.5)
                
                # Remove duplicates based on URL
                seen_urls = set()
                unique_entries = []
                for entry in all_entries:
                    if entry.url not in seen_urls:
                        seen_urls.add(entry.url)
                        unique_entries.append(entry)
                
                entries = unique_entries
                logger.info(f"🔄 Combined {len(all_entries)} entries from {len(languages)} languages, {len(unique_entries)} unique after deduplication")
            else:
                # Single language request
                rss_url = self.build_rss_url(query, language, country, date_range=use_date_optimization)
                entries = await self.parse_rss_feed(rss_url, [query])
            
            if not entries:
                logger.warning(f"No relevant entries found for query: {query}")
                return []
            
            logger.info(f"Found {len(entries)} relevant entries for query: {query}")
            return entries
            
        except Exception as e:
            logger.error(f"Error collecting news for query '{query}': {e}")
            return []
    
    def collect_news_multiple_countries(self, query: str, languages: List[str] = None, countries: List[str] = None) -> List[NewsEntry]:
        """Collect news from multiple countries and languages"""
        if languages is None:
            languages = self.DEFAULT_LANGUAGES
        
        if countries is None:
            countries = list(self.AFRICAN_COUNTRIES.keys())
        
        all_entries = []
        
        for country in countries:
            for language in languages:
                try:
                    logger.info(f"Collecting news for {query} in {language} for {self.AFRICAN_COUNTRIES.get(country, country)}")
                    entries = self.collect_news(query, language, country)
                    all_entries.extend(entries)
                    
                    # Small delay to avoid rate limiting
                    time.sleep(0.5)
                    
                except Exception as e:
                    logger.error(f"Error collecting news for {country}-{language}: {e}")
                    continue
        
        # Remove duplicates based on URL
        seen_urls = set()
        unique_entries = []
        for entry in all_entries:
            if entry.url not in seen_urls:
                seen_urls.add(entry.url)
                unique_entries.append(entry)
        
        logger.info(f"Collected {len(unique_entries)} unique entries from {len(all_entries)} total")
        return unique_entries
    
    def _is_recent_article(self, published_date: str) -> bool:
        """Check if an article is recent enough based on freshness configuration"""
        if not self.freshness_enabled:
            return True  # If freshness filter is disabled, include all articles
        
        if not published_date:
            # Handle missing publication date
            if self.freshness_strict_mode:
                logger.debug("No published date found, strict mode enabled - excluding article")
                return False
            elif self.freshness_fallback_to_current_date:
                logger.debug("No published date found, using current date - including article")
                return True
            else:
                logger.debug("No published date found, fallback disabled - excluding article")
                return False
        
        try:
            from dateutil import parser
            from datetime import datetime
            
            article_date = parser.parse(published_date)
            
            # Make sure both dates are timezone-aware or both are naive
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
    

# Example usage
if __name__ == "__main__":
    import asyncio
    
    # Setup logging
    logging.basicConfig(level=logging.INFO)
    
    async def test_optimization():
        # Test the collector with date optimization (using individual parameters)
        collector = GoogleNewsRSSCollector(max_entries=50, use_date_optimization=True)
        
        # Test with a simple query
        test_query = "artificial intelligence"
        
        print("🚀 Testing Google News RSS with date range optimization...")
        print(f"Query: '{test_query}'")
        print(f"Freshness config: {collector.freshness_max_age_months} months")
        print(f"Cutoff date: {collector.freshness_cutoff_date.strftime('%Y-%m-%d')}")
        
        # Test with optimization enabled
        print("\n📅 Testing WITH date range optimization:")
        entries_optimized = await collector.collect_news(test_query, language='en', country='US', use_date_optimization=True)
        
        # Reset stats and test without optimization
        collector.reset_statistics()
        print("\n📅 Testing WITHOUT date range optimization:")
        entries_unoptimized = await collector.collect_news(test_query, language='en', country='US', use_date_optimization=False)
        
        # Show results
        print(f"\n📊 Results:")
        print(f"With optimization: {len(entries_optimized)} entries")
        print(f"Without optimization: {len(entries_unoptimized)} entries")
        
        # Show statistics
        stats = collector.get_statistics()
        print(f"\n📈 Statistics:")
        for key, value in stats.items():
            print(f"  {key}: {value}")
        
        # Show sample entries
        print(f"\n📰 Sample entries (with optimization):")
        for i, entry in enumerate(entries_optimized[:3]):
            print(f"\n--- Entry {i+1} ---")
            print(f"Title: {entry.title}")
            print(f"URL: {entry.url}")
            print(f"Relevance: {entry.relevance_score:.2f}")
            print(f"Source: {entry.source}")
    
    # Run the test
    asyncio.run(test_optimization())
