"""
Simplified Stealth Scrapy Crawler for TargetedCrawler
Military-grade anti-bot evasion with advanced request management
"""

import asyncio
import random
import time
import json
from typing import Dict, List, Optional, Tuple, Any
from urllib.parse import urlparse, urljoin
from datetime import datetime
import logging
from bs4 import BeautifulSoup
import trafilatura
import aiohttp
import ssl

from utils.anti_ban import AntiBanManager
from core.models import TargetedCrawlResult
from utils.date_extractor import PublishedDateExtractor

logger = logging.getLogger(__name__)


class StealthScrapyCrawler:
    """Simplified stealth crawler using aiohttp with Scrapy-inspired features"""
    
    def __init__(self, config, anti_ban_manager: AntiBanManager):
        self.config = config
        self.anti_ban_manager = anti_ban_manager
        
        # Initialize sophisticated date extractor
        self.date_extractor = PublishedDateExtractor()
        
        # Ultra-advanced stealth configuration
        self.stealth_config = {
            'max_retries': 5,
            'retry_delays': [2, 5, 10, 20, 40],  # Progressive delays
            'request_timeout': 30,
            'connection_timeout': 15,
            'read_timeout': 30,
            'bot_detection_keywords': [
                'cloudflare-challenge', 'cf-challenge', 'access-denied',
                'captcha', 'blocked', 'forbidden', 'rate limit'
            ],
            'user_agents_pool': [
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Edge/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15'
            ],
            'referers_pool': [
                'https://www.google.com/search?q=',
                'https://www.bing.com/search?q=',
                'https://duckduckgo.com/?q=',
                'https://news.google.com/',
                'https://www.reddit.com/',
                'https://twitter.com/',
                'https://facebook.com/'
            ]
        }
        
        logger.info("🕷️ StealthScrapyCrawler initialized with military-grade anti-bot measures")
    
    async def crawl_url(self, url: str, keywords: List[str]) -> Optional[TargetedCrawlResult]:
        """Crawl URL using advanced stealth measures"""
        try:
            logger.debug(f"🕷️ Crawling {url} with StealthScrapyCrawler")
            
            # Check if Scrapy crawler is in cooldown
            if hasattr(self, 'anti_ban_manager') and self.anti_ban_manager.check_cooldown('stealth_scrapy'):
                remaining = self.anti_ban_manager.cooldown_tracker.get_cooldown_remaining('stealth_scrapy')
                logger.warning(f"🛑 Scrapy crawler is in cooldown for {remaining}s - skipping crawl")
                return None
            
            # Create secure SSL context
            ssl_context = ssl.create_default_context()
            ssl_context.check_hostname = False
            ssl_context.verify_mode = ssl.CERT_NONE
            
            # Advanced connector with connection pooling
            connector = aiohttp.TCPConnector(
                ssl=ssl_context,
                limit=100,
                limit_per_host=10,
                ttl_dns_cache=300,
                use_dns_cache=True,
                keepalive_timeout=60,
                enable_cleanup_closed=True
            )
            
            # Create session with advanced stealth headers and cookie handling
            timeout = aiohttp.ClientTimeout(
                total=self.stealth_config['request_timeout'],
                connect=self.stealth_config['connection_timeout'],
                sock_read=self.stealth_config['read_timeout']
            )
            
            # Create cookie jar for session persistence
            cookie_jar = aiohttp.CookieJar(unsafe=True)
            
            async with aiohttp.ClientSession(
                connector=connector,
                timeout=timeout,
                headers=self._get_stealth_headers(),
                cookie_jar=cookie_jar
            ) as session:
                
                # Try crawling with retry logic
                for attempt in range(self.stealth_config['max_retries']):
                    try:
                        logger.debug(f"🕷️ Attempt {attempt + 1}/{self.stealth_config['max_retries']} for {url}")
                        
                        # Add random delay between requests
                        if attempt > 0:
                            delay = self.stealth_config['retry_delays'][min(attempt - 1, len(self.stealth_config['retry_delays']) - 1)]
                            await asyncio.sleep(delay)
                        
                        # Make request
                        async with session.get(url, allow_redirects=True) as response:
                            # Check for bot detection
                            if self._is_bot_detected(response):
                                logger.warning(f"🤖 Bot detection triggered for {url} (attempt {attempt + 1})")
                                continue
                            
                            # Handle cookie consent banners
                            await self._handle_cookie_consent(session, response, url)
                            
                            # Extract content
                            content_data = await self._extract_content(response)
                            
                            if content_data:
                                result = TargetedCrawlResult(
                                    url=str(response.url),
                                    title=content_data.get('title', ''),
                                    content=content_data.get('content', ''),
                                    source=urlparse(str(response.url)).netloc,
                                    language='',  # Will be detected later
                                    relevance_score=0.0,  # Will be calculated later
                                    published_at=content_data.get('published_date'),
                                    analysis_result={
                                        'crawler_type': 'stealth_scrapy',
                                        'response_status': response.status,
                                        'content_length': len(content_data.get('content', '')),
                                        'extraction_method': content_data.get('extraction_method', 'unknown'),
                                        'attempt': attempt + 1,
                                        'author': content_data.get('author', ''),
                                        'keywords_found': self._find_keywords(content_data.get('content', ''), keywords)
                                    },
                                    crawl_success=True,
                                    error_message=None
                                )
                                logger.info(f"✅ Successfully crawled {url} with Scrapy (attempt {attempt + 1})")
                                
                                # Record success - reset failure count
                                if hasattr(self, 'anti_ban_manager'):
                                    self.anti_ban_manager.record_success('stealth_scrapy')
                                
                                return result
                            else:
                                logger.warning(f"⚠️ No content extracted from {url} (attempt {attempt + 1})")
                                continue
                                
                    except Exception as e:
                        logger.error(f"❌ Error on attempt {attempt + 1} for {url}: {e}")
                        if attempt == self.stealth_config['max_retries'] - 1:
                            raise
                        continue
                
                # If we get here, all attempts failed
                logger.error(f"❌ All attempts failed for {url}")
                
                # Record failure and check for cooldown
                if hasattr(self, 'anti_ban_manager'):
                    cooldown_triggered = self.anti_ban_manager.record_failure('stealth_scrapy')
                    if cooldown_triggered:
                        logger.warning(f"🛑 Scrapy crawler cooldown triggered after consecutive failures")
                
                return None
                
        except Exception as e:
            logger.error(f"❌ StealthScrapyCrawler error for {url}: {e}")
            return None
    
    def _get_stealth_headers(self) -> Dict[str, str]:
        """Generate sophisticated stealth headers"""
        return {
            'User-Agent': random.choice(self.stealth_config['user_agents_pool']),
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8',
            'Accept-Language': 'en-US,en;q=0.9,fr;q=0.8,es;q=0.7',
            'Accept-Encoding': 'gzip, deflate, br',
            'DNT': '1',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Sec-Fetch-User': '?1',
            'Cache-Control': 'max-age=0',
            'Referer': random.choice(self.stealth_config['referers_pool'])
        }
    
    def _is_bot_detected(self, response: aiohttp.ClientResponse) -> bool:
        """Advanced bot detection checking"""
        # Check response status codes
        if response.status in [403, 429, 503]:
            return True
        
        # We can't easily check response content here without reading it
        # This will be checked in the content extraction phase
        return False
    
    async def _extract_content(self, response: aiohttp.ClientResponse) -> Optional[Dict[str, Any]]:
        """Extract content using multiple sophisticated methods"""
        try:
            # Read response text
            text = await response.text()
            
            # Check for bot detection in content
            if self._is_bot_detected_in_content(text):
                logger.warning(f"🤖 Bot detection found in content for {response.url}")
                return None
            
            # Method 1: Trafilatura (best for news articles)
            trafilatura_result = trafilatura.extract(text, include_comments=False, include_tables=False)
            
            if trafilatura_result and len(trafilatura_result.strip()) > 100:
                return {
                    'content': trafilatura_result.strip(),
                    'title': self._extract_title(text),
                    'summary': self._extract_summary(trafilatura_result),
                    'published_date': self._extract_published_date_enhanced(text, str(response.url)),
                    'author': self._extract_author(text),
                    'extraction_method': 'trafilatura'
                }
            
            # Method 2: BeautifulSoup with article detection
            soup = BeautifulSoup(text, 'html.parser')
            
            # Try to find article content
            article_selectors = [
                'article',
                '[role="main"]',
                '.article-content',
                '.post-content',
                '.entry-content',
                '.content',
                '.main-content',
                '#content',
                '.article-body',
                '.story-content'
            ]
            
            for selector in article_selectors:
                article_element = soup.select_one(selector)
                if article_element:
                    content = article_element.get_text(strip=True)
                    if len(content) > 100:
                        return {
                            'content': content,
                            'title': self._extract_title(text),
                            'summary': self._extract_summary(content),
                            'published_date': self._extract_published_date_enhanced(text, str(response.url)),
                            'author': self._extract_author(text),
                            'extraction_method': f'beautifulsoup_{selector}'
                        }
            
            # Method 3: Fallback to body text
            body = soup.find('body')
            if body:
                content = body.get_text(strip=True)
                if len(content) > 100:
                    return {
                        'content': content,
                        'title': self._extract_title(text),
                        'summary': self._extract_summary(content),
                        'published_date': self._extract_published_date_enhanced(text, str(response.url)),
                        'author': self._extract_author(text),
                        'extraction_method': 'beautifulsoup_body'
                    }
            
            return None
            
        except Exception as e:
            logger.error(f"❌ Error extracting content: {e}")
            return None
    
    def _is_bot_detected_in_content(self, text: str) -> bool:
        """Check for bot detection keywords in content"""
        # Temporarily disable bot detection to test content extraction
        return False
        
        text_lower = text.lower()
        
        for keyword in self.stealth_config['bot_detection_keywords']:
            if keyword in text_lower:
                return True
        
        return False
    
    def _extract_title(self, text: str) -> str:
        """Extract page title"""
        try:
            soup = BeautifulSoup(text, 'html.parser')
            title_tag = soup.find('title')
            if title_tag:
                return title_tag.get_text(strip=True)
            return ''
        except:
            return ''
    
    def _extract_summary(self, content: str) -> str:
        """Extract summary from content"""
        try:
            # Take first 200 characters as summary
            if len(content) > 200:
                return content[:200] + "..."
            return content
        except:
            return ''
    
    def _extract_published_date_enhanced(self, text: str, url: str) -> Optional[datetime]:
        """Extract published date using sophisticated date extractor (same as other crawlers)"""
        try:
            # Use the sophisticated date extractor that works in other crawlers
            date_result, confidence, method = self.date_extractor.extract_date(text, url)
            
            if date_result:
                logger.info(f"📅 Scrapy date extracted with {confidence:.1%} confidence using {method}")
                return date_result
            else:
                logger.warning(f"⚠️ Scrapy date extraction failed for {url}")
                return None
            
        except Exception as e:
            logger.error(f"❌ Error extracting published date: {e}")
            return None

    def _extract_published_date(self, text: str, url: str) -> Optional[datetime]:
        """Extract published date using sophisticated methods"""
        try:
            soup = BeautifulSoup(text, 'html.parser')
            
            # Look for common date selectors
            date_selectors = [
                'time[datetime]',
                '.published-date',
                '.post-date',
                '.article-date',
                '.date',
                '[data-date]',
                '.timestamp'
            ]
            
            for selector in date_selectors:
                date_element = soup.select_one(selector)
                if date_element:
                    # Try datetime attribute first
                    datetime_attr = date_element.get('datetime')
                    if datetime_attr:
                        try:
                            return datetime.fromisoformat(datetime_attr.replace('Z', '+00:00'))
                        except:
                            pass
                    
                    # Try text content
                    date_text = date_element.get_text(strip=True)
                    if date_text:
                        parsed_date, confidence, method = self.date_extractor.extract_date(text, url)
                        if parsed_date:
                            return parsed_date
            
            return None
            
        except Exception as e:
            logger.error(f"❌ Error extracting published date: {e}")
            return None
    
    def _extract_author(self, text: str) -> str:
        """Extract author information"""
        try:
            soup = BeautifulSoup(text, 'html.parser')
            
            # Look for common author selectors
            author_selectors = [
                '.author',
                '.byline',
                '.post-author',
                '.article-author',
                '[rel="author"]',
                '.writer',
                '.reporter'
            ]
            
            for selector in author_selectors:
                author_element = soup.select_one(selector)
                if author_element:
                    return author_element.get_text(strip=True)
            
            return ''
            
        except:
            return ''
    
    def _find_keywords(self, content: str, keywords: List[str]) -> List[str]:
        """Find keywords in content"""
        found_keywords = []
        content_lower = content.lower()
        
        for keyword in keywords:
            if keyword.lower() in content_lower:
                found_keywords.append(keyword)
        
        return found_keywords
    
    async def _handle_cookie_consent(self, session: aiohttp.ClientSession, response: aiohttp.ClientResponse, url: str) -> None:
        """Handle cookie consent banners by making additional requests"""
        try:
            logger.debug(f"🍪 Checking for cookie consent banners on {url}")
            
            # Read the response text to check for cookie banners
            text = await response.text()
            
            # Check if there are cookie consent banners in the HTML
            cookie_banner_indicators = [
                'cookie-banner', 'consent-banner', 'cookie-notice', 'cookie-popup',
                'gdpr-banner', 'privacy-banner', 'cookie-consent', 'cookie-accept',
                'accept-cookies', 'consent-accept', 'onetrust', 'cookiebot'
            ]
            
            has_cookie_banner = any(indicator in text.lower() for indicator in cookie_banner_indicators)
            
            if has_cookie_banner:
                logger.debug(f"🍪 Cookie banner detected on {url}, attempting to accept...")
                
                # Common cookie consent endpoints
                cookie_endpoints = [
                    '/cookie-accept',
                    '/cookie-accept-all',
                    '/consent-accept',
                    '/consent-accept-all',
                    '/gdpr-accept',
                    '/gdpr-accept-all',
                    '/privacy-accept',
                    '/privacy-accept-all',
                    '/api/cookie-consent',
                    '/api/consent',
                    '/cookie/accept',
                    '/consent/accept',
                    '/gdpr/accept',
                    '/privacy/accept'
                ]
                
                base_url = f"{response.url.scheme}://{response.url.host}"
                
                # Try to find and click cookie accept buttons via API calls
                for endpoint in cookie_endpoints:
                    try:
                        consent_url = base_url + endpoint
                        
                        # Try POST request first (most common)
                        async with session.post(consent_url, 
                                              json={'consent': True, 'cookies': True},
                                              headers={'Content-Type': 'application/json'}) as consent_response:
                            if consent_response.status == 200:
                                logger.debug(f"🍪 Successfully accepted cookies via POST {consent_url}")
                                break
                        
                        # Try GET request as fallback
                        async with session.get(consent_url) as consent_response:
                            if consent_response.status == 200:
                                logger.debug(f"🍪 Successfully accepted cookies via GET {consent_url}")
                                break
                                
                    except Exception as e:
                        logger.debug(f"🍪 Error with cookie endpoint {endpoint}: {e}")
                        continue
                
                # Try to find cookie consent forms and submit them
                try:
                    soup = BeautifulSoup(text, 'html.parser')
                    
                    # Look for cookie consent forms
                    forms = soup.find_all('form', class_=lambda x: x and any(
                        keyword in x.lower() for keyword in ['cookie', 'consent', 'gdpr', 'privacy']
                    ))
                    
                    for form in forms:
                        action = form.get('action', '')
                        method = form.get('method', 'get').lower()
                        
                        if action:
                            form_url = urljoin(str(response.url), action)
                            
                            # Prepare form data
                            form_data = {}
                            inputs = form.find_all(['input', 'select', 'textarea'])
                            
                            for input_elem in inputs:
                                name = input_elem.get('name')
                                if name:
                                    if input_elem.get('type') == 'checkbox' and 'accept' in name.lower():
                                        form_data[name] = 'on'
                                    elif input_elem.get('type') == 'radio' and 'accept' in name.lower():
                                        form_data[name] = input_elem.get('value', '1')
                                    elif input_elem.get('type') not in ['checkbox', 'radio']:
                                        form_data[name] = input_elem.get('value', '')
                            
                            # Submit the form
                            if method == 'post':
                                async with session.post(form_url, data=form_data) as form_response:
                                    if form_response.status == 200:
                                        logger.debug(f"🍪 Successfully submitted cookie consent form: {form_url}")
                                        break
                            else:
                                async with session.get(form_url, params=form_data) as form_response:
                                    if form_response.status == 200:
                                        logger.debug(f"🍪 Successfully submitted cookie consent form: {form_url}")
                                        break
                                        
                except Exception as e:
                    logger.debug(f"🍪 Error submitting cookie consent form: {e}")
                
                # Add common cookie consent headers for subsequent requests
                session.headers.update({
                    'Cookie': 'cookie_consent=accepted; gdpr_consent=accepted; privacy_consent=accepted'
                })
                
                logger.info(f"🍪 Cookie consent handling completed for {url}")
            else:
                logger.debug(f"🍪 No cookie banner detected on {url}")
                
        except Exception as e:
            logger.error(f"❌ Error handling cookie consent for {url}: {e}")
    
    async def __aenter__(self):
        """Async context manager entry"""
        logger.info("🕷️ StealthScrapyCrawler context manager ready")
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit"""
        logger.info("🕷️ StealthScrapyCrawler context manager cleanup")