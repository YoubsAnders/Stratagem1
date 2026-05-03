import feedparser
import asyncio
from typing import List, Dict, Any, Optional
from datetime import datetime
import logging
from urllib.parse import urljoin, urlparse
import re
import hashlib

from core.models import Source, CrawlResult, SourceType, ContentType, Keyword
from crawlers.base import BaseCrawler
from utils.rss_performance_tracker import rss_tracker


logger = logging.getLogger(__name__)


class RSSCrawler(BaseCrawler):
    """Smart RSS feed crawler that pre-filters content based on keywords"""
    
    def supports_source_type(self, source_type: SourceType) -> bool:
        return source_type == SourceType.RSS_FEED

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Crawl RSS feeds with keyword pre-filtering and duplicate detection"""
        results = []
        
        try:
            # Extract keyword phrases for URL construction
            keyword_phrases = keywords if isinstance(keywords, list) else []
            
            # Construct the RSS URLs (may be multiple for Google News)
            rss_urls = self._construct_rss_url(source, keywords)
            logger.info(f"Constructed {len(rss_urls)} RSS URL(s): {rss_urls}")
            
            # Process each URL
            for rss_url in rss_urls:
                logger.info(f"Processing RSS URL: {rss_url}")
                
                # Parse RSS feed
                feed = await self._parse_rss_feed(rss_url, headers)
                if not feed or not feed.entries:
                    logger.warning(f"Failed to parse RSS feed: {rss_url}")
                    continue
            
            # Limit entries to prevent performance issues
            max_entries = min(len(feed.entries), 20)
            logger.info(f"Processing {max_entries} RSS entries from {rss_url}")
            
            # Track processed content and URLs to prevent duplicates
            processed_content_hashes = set()
            processed_urls = set()
            
            # Process RSS entries with keyword pre-filtering
            for i, entry in enumerate(feed.entries[:max_entries]):
                try:
                    result = self._process_rss_entry_with_keywords(entry, source, keyword_phrases, processed_content_hashes, processed_urls)
                    if result:
                        results.append(result)
                        logger.debug(f"Processed RSS entry {i+1}/{max_entries} - Keyword match found")
                    else:
                        logger.debug(f"Skipped RSS entry {i+1}/{max_entries} - No keyword match")
                except Exception as e:
                    logger.error(f"Error processing RSS entry {i+1}: {e}")
                    continue
            
            # Record performance metrics for this URL
            try:
                rss_tracker.record_feed_crawl(
                    feed_url=rss_url,
                    items_found=max_entries,
                        matches_found=len([r for r in results if r]),
                    status='success'
                )
            except Exception as e:
                logger.error(f"Error recording RSS performance: {e}")
            
            logger.info(f"RSS crawl completed: {len(results)} total results from {len(rss_urls)} URL(s)")
            
        except Exception as e:
            logger.error(f"Error crawling RSS feed {source.url}: {e}")
            
            # Record failed crawl for all URLs
            try:
                rss_urls = self._construct_rss_url(source, keywords)
                for rss_url in rss_urls:
                    rss_tracker.record_feed_crawl(
                        feed_url=rss_url,
                        items_found=0,
                        matches_found=0,
                        status='failed',
                        error_message=str(e)
                    )
            except Exception as track_error:
                logger.error(f"Error recording RSS failure: {track_error}")
            
        return results

    def _construct_rss_url(self, source: Source, keywords: List[str] = None) -> List[str]:
        """Construct the full RSS URL(s) from base_url and endpoint_path
        
        Returns a list of URLs (multiple for Google News with different language/country combinations)
        """
        # Check if source has endpoint_path as direct attribute (from Laravel API)
        if hasattr(source, 'endpoint_path') and source.endpoint_path:
            # Use base_url if available, otherwise fallback to url
            base_url = getattr(source, 'base_url', None) or source.url
            full_url = urljoin(base_url, source.endpoint_path)
            logger.info(f"Constructed RSS URL from endpoint_path attribute: {full_url}")
        elif hasattr(source, 'metadata') and source.metadata and 'endpoint_path' in source.metadata:
            endpoint_path = source.metadata['endpoint_path']
            if endpoint_path:
                # Use base_url if available, otherwise fallback to url
                base_url = getattr(source, 'base_url', None) or source.url
                full_url = urljoin(base_url, endpoint_path)
                logger.info(f"Constructed RSS URL from endpoint_path: {full_url}")
            else:
                full_url = source.url
        else:
            # Fallback to just the source URL
            full_url = source.url
            logger.info(f"Using source URL as-is: {full_url}")
        
        # Handle keyword phrase integration with existing search terms
        if keywords and self._is_google_news_rss(full_url):
            full_url = self._integrate_keyword_search_terms(full_url, keywords)
            return self._add_google_news_params(full_url, keywords)
        
        return [full_url]

    def _is_google_news_rss(self, url: str) -> bool:
        """Check if the URL is a Google News RSS feed"""
        return 'news.google.com' in url.lower()

    def _integrate_keyword_search_terms(self, url: str, keywords: List[str]) -> str:
        """Integrate keyword phrases with existing search terms in the URL
        
        Combines source search terms with keyword phrases instead of replacing them
        """
        if not keywords:
            return url
        
        # Extract keyword phrases (handle both Keyword objects and strings)
        keyword_phrases = []
        for keyword in keywords:
            if hasattr(keyword, 'phrase') and keyword.phrase:
                keyword_phrases.append(keyword.phrase)
            elif isinstance(keyword, str):
                keyword_phrases.append(keyword)
        
        if not keyword_phrases:
            logger.warning("No valid keyword phrases found")
            return url
        
        # Use the first keyword phrase (could be enhanced to combine multiple)
        search_phrase = keyword_phrases[0]
        encoded_phrase = search_phrase.replace(' ', '+')
        
        # Check if URL already has search terms
        if 'q=' in url:
            # Combine existing search terms with keyword phrase
            import re
            # Extract existing search terms
            pattern = r'q=([^&]*)'
            match = re.search(pattern, url)
            if match:
                existing_terms = match.group(1)
                # Combine with + operator
                combined_terms = f"{existing_terms}+\"{encoded_phrase}\""
                replacement = f'q={combined_terms}'
                new_url = re.sub(pattern, replacement, url)
                logger.info(f"Combined search terms: '{existing_terms}' + '{search_phrase}'")
                logger.info(f"Original URL: {url}")
                logger.info(f"Updated URL: {new_url}")
                return new_url
        else:
            # Add search terms to URL
            separator = '&' if '?' in url else '?'
            new_url = f"{url}{separator}q={encoded_phrase}"
            logger.info(f"Added keyword phrase to URL: '{search_phrase}'")
            logger.info(f"Original URL: {url}")
            logger.info(f"Updated URL: {new_url}")
            return new_url
        
        return url

    def _add_google_news_params(self, url: str, keywords: List[str]) -> List[str]:
        """Add language and geographic parameters to Google News RSS URL based on keywords
        
        Returns a single URL with comma-separated language and country values
        """
        # Extract all unique languages and countries from keywords
        languages = set()
        countries = set()
        
        # Collect all language and country codes from keywords
        for keyword in keywords:
            if hasattr(keyword, 'language_codes') and keyword.language_codes:
                languages.update(keyword.language_codes)
            elif hasattr(keyword, 'primary_language_code') and keyword.primary_language_code:
                languages.add(keyword.primary_language_code)
            
            if hasattr(keyword, 'country_codes') and keyword.country_codes:
                countries.update(keyword.country_codes)
            elif hasattr(keyword, 'primary_country_code') and keyword.primary_country_code:
                countries.add(keyword.primary_country_code)
        
        # Use defaults if no data found
        if not languages:
            languages = {'fr'}
        if not countries:
            countries = {'CM'}
        
        # Check if URL already has these parameters
        if '&hl=' in url or '&gl=' in url or '&ceid=' in url:
            logger.info(f"Google News RSS URL already has language/geographic parameters: {url}")
            return [url]
        
        # Strategy: Create a single URL with comma-separated values
        # Sort for consistent ordering
        language_list = sorted(list(languages))
        country_list = sorted(list(countries))
        
        # Create comma-separated values
        language_param = ','.join(language_list)
        country_param = ','.join(country_list)
        
        # For ceid, we'll use the first country and first language as primary
        # This is because ceid format is typically single country:language
        primary_country = country_list[0]
        primary_language = language_list[0]
        ceid_param = f"{primary_country}:{primary_language}"
        
        # Add parameters
        separator = '&' if '?' in url else '?'
        enhanced_url = f"{url}{separator}hl={language_param}&gl={country_param}&ceid={ceid_param}"
        
        logger.info(f"Enhanced Google News RSS URL with multiple languages/countries: {enhanced_url}")
        logger.info(f"Languages: {language_list}, Countries: {country_list}")
        logger.info(f"Primary ceid: {ceid_param}")
        
        return [enhanced_url]

    async def _parse_rss_feed(self, url: str, headers: Dict[str, str]) -> Any:
        """Parse RSS feed with custom headers"""
        try:
            logger.info(f"Fetching RSS feed: {url}")
            html_content = await self._make_request(url, headers)
            
            if not html_content:
                logger.error(f"Failed to fetch RSS feed content from: {url}")
                return None

            logger.info(f"Successfully fetched RSS feed content, length: {len(html_content)}")
            
            # Parse with feedparser
            feed = feedparser.parse(html_content)
            
            if not feed:
                logger.error(f"feedparser.parse returned None for: {url}")
                return None
                
            if feed.bozo:
                logger.warning(f"RSS feed has parsing issues: {feed.bozo_exception}")
                
            logger.info(f"Successfully parsed RSS feed with {len(feed.entries)} entries")
            return feed
            
        except Exception as e:
            logger.error(f"Error parsing RSS feed: {e}")
            return None

    def _process_rss_entry_with_keywords(self, entry: Any, source: Source, keywords: List[str], 
                                       processed_content_hashes: set, processed_urls: set) -> Optional[CrawlResult]:
        """Process individual RSS entry with keyword pre-filtering and duplicate detection"""
        
        # Extract basic information
        title = getattr(entry, 'title', 'Untitled')
        if not title or title.strip() == '':
            logger.debug("Skipping entry with empty title")
            return None
        
        # Extract content from RSS entry
        content = self._extract_content_from_entry(entry)
        if not content:
            logger.debug(f"No content found for entry: {title}")
            return None
        
        # Extract link (use source URL as fallback)
        link = getattr(entry, 'link', source.url)
        
        # Check for keyword relevance BEFORE processing
        if not self._is_relevant_to_keywords(title, content, keywords):
            logger.debug(f"Skipping non-relevant entry: {title[:50]}...")
            return None
        
        # Check for duplicates within this feed
        content_hash = self._calculate_content_hash(title, content)
        normalized_url = self._normalize_url(link)
        
        if content_hash in processed_content_hashes or normalized_url in processed_urls:
            logger.debug(f"Skipping duplicate entry within feed: {title[:50]}...")
            return None
        
        # Add to processed sets
        processed_content_hashes.add(content_hash)
        processed_urls.add(normalized_url)
        
        # Extract publication date
        published_at = self._extract_publication_date(entry)
        
        # Create crawl result
        result = self._create_crawl_result(
            source=source,
            title=title,
            content=content,
            url=link,
            published_at=published_at,
            content_type=ContentType.NEWS_ARTICLE
        )
        
        # Add metadata
        result.metadata = {
            'feed_title': getattr(getattr(entry, 'feed', {}), 'title', ''),
            'author': getattr(entry, 'author', ''),
            'category': getattr(entry, 'category', ''),
            'tags': getattr(entry, 'tags', []),
            'extraction_method': 'rss_feed',
            'content_length': len(content),
            'keyword_matches': self._find_keyword_matches(title, content, keywords)
        }
        
        return result

    def _is_relevant_to_keywords(self, title: str, content: str, keywords: List[str]) -> bool:
        """Check if content is relevant to the given keywords"""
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
                # For multi-word keywords, check if at least 1 word matches (more lenient)
                matches = sum(1 for word in keyword_words if word in text_to_check)
                if matches >= 1:  # More lenient matching
                    logger.debug(f"Found partial keyword match: {matches}/{len(keyword_words)} words from '{keyword}'")
                    return True
            else:
                # For single words, check for partial matches (not just word boundaries)
                if keyword_lower in text_to_check:
                    logger.debug(f"Found partial keyword match: '{keyword}' in content")
                    return True
                
                # Additional lenient check: check if any part of the keyword appears
                if len(keyword_lower) > 3:  # Only for longer keywords
                    for i in range(len(keyword_lower) - 2):  # Check 3+ character sequences
                        substring = keyword_lower[i:i+3]
                        if substring in text_to_check:
                            logger.debug(f"Found substring match: '{substring}' from '{keyword}' in content")
                            return True
        
        # If no keyword matches found, check for semantic similarity using SpaCy
        try:
            from processors.spacy_semantic_matcher import SpacySemanticMatcher
            matcher = SpacySemanticMatcher()
            matcher.setup(keywords)
            
            # Check title and content separately
            title_result = matcher.calculate_enhanced_score(title)
            content_result = matcher.calculate_enhanced_score(content)
            
            # Only use semantic matching if we have good confidence
            if (title_result.is_relevant and title_result.confidence > 0.6) or (content_result.is_relevant and content_result.confidence > 0.6):
                logger.debug(f"Found semantic relevance: title={title_result.is_relevant}({title_result.confidence:.2f}), content={content_result.is_relevant}({content_result.confidence:.2f})")
                return True
                
        except Exception as e:
            logger.debug(f"Semantic matching failed: {e}")
        
        return False

    def _find_keyword_matches(self, title: str, content: str, keywords: List[str]) -> List[str]:
        """Find which keywords matched in the content"""
        matches = []
        text_to_check = f"{title} {content}".lower()
        
        for keyword in keywords:
            keyword_lower = keyword.lower()
            if keyword_lower in text_to_check:
                matches.append(keyword)
        
        return matches

    def _calculate_content_hash(self, title: str, content: str) -> str:
        """Calculate a hash of the content for duplicate detection"""
        # Normalize content for better duplicate detection
        normalized_content = re.sub(r'\s+', ' ', f"{title} {content}".strip().lower())
        return hashlib.sha256(normalized_content.encode()).hexdigest()

    def _normalize_url(self, url: str) -> str:
        """Normalize URL for duplicate detection"""
        if not url:
            return ""
        
        # Remove common URL parameters that don't affect content
        parsed = urlparse(url)
        normalized = f"{parsed.scheme}://{parsed.netloc}{parsed.path}"
        return normalized.lower()

    def _extract_content_from_entry(self, entry: Any) -> str:
        """Extract content from RSS entry using multiple fallback methods"""
        
        content = getattr(entry, 'summary', '')
        if content and len(content.strip()) > 50:
            return self._clean_content(content)
        
        if hasattr(entry, 'content') and entry.content:
            content = entry.content[0].value if entry.content else ''
            if content and len(content.strip()) > 50:
                return self._clean_content(content)
        
        content = getattr(entry, 'description', '')
        if content and len(content.strip()) > 50:
            return self._clean_content(content)
        
        title = getattr(entry, 'title', '')
        if title:
            return self._clean_content(title)
        
        return ''

    def _clean_content(self, content: str) -> str:
        """Clean and normalize content"""
        if not content:
            return ''
        
        import re
        content = re.sub(r'<[^>]+>', '', content)
        
        content = ' '.join(content.split())
        
        content = content.replace('&nbsp;', ' ')
        content = content.replace('&amp;', '&')
        content = content.replace('&lt;', '<')
        content = content.replace('&gt;', '>')
        
        return content.strip()

    def _extract_publication_date(self, entry: Any) -> Optional[datetime]:
        """Extract publication date from RSS entry"""
        try:
            if hasattr(entry, 'published_parsed') and entry.published_parsed:
                return datetime(*entry.published_parsed[:6])
            
            elif hasattr(entry, 'updated_parsed') and entry.updated_parsed:
                return datetime(*entry.updated_parsed[:6])
            
            elif hasattr(entry, 'published') and entry.published:
                from dateutil import parser
                try:
                    parsed_date = parser.parse(entry.published)
                    return parsed_date
                except:
                    pass
            
            return None
            
        except Exception as e:
            logger.debug(f"Error extracting publication date: {e}")
            return None
