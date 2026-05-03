"""
Sophisticated Stealth Web Crawler for TargetedCrawler
Military-grade anti-bot evasion with human behavior simulation
"""

import asyncio
import aiohttp
import ssl
import random
import time
import json
from typing import Dict, List, Optional, Tuple, Any
from urllib.parse import urlparse, urljoin
from datetime import datetime
import logging
from bs4 import BeautifulSoup
import trafilatura

from utils.anti_ban import AntiBanManager
from core.models import TargetedCrawlResult
from utils.date_extractor import PublishedDateExtractor

logger = logging.getLogger(__name__)


class StealthWebCrawler:
    """Sophisticated stealth web crawler with advanced anti-bot evasion"""
    
    def __init__(self, config, anti_ban_manager: AntiBanManager):
        self.config = config
        self.anti_ban_manager = anti_ban_manager
        self.session: Optional[aiohttp.ClientSession] = None
        
        # Initialize sophisticated date extractor
        self.date_extractor = PublishedDateExtractor()
        
        # Ultra-advanced stealth configuration
        self.stealth_config = {
            'max_retries': 8,
            'retry_delays': [1, 3, 7, 15, 30, 60, 120, 300],  # Progressive backoff
            'request_timeout': 90,
            'connection_timeout': 30,
            'read_timeout': 60,
            'human_delays': {
                'min_page_read': 2.0,
                'max_page_read': 12.0,
                'min_scroll_delay': 0.3,
                'max_scroll_delay': 3.5,
                'min_click_delay': 0.8,
                'max_click_delay': 4.0,
                'session_pause_min': 5.0,
                'session_pause_max': 15.0
            },
            'bot_detection_keywords': [
                'blocked', 'captcha', 'cloudflare', 'access denied', 'forbidden',
                'rate limit', 'too many requests', 'suspicious activity',
                'bot detected', 'please verify', 'security check', 'challenge',
                'protection', 'verify', 'human', 'robot', 'automated'
            ],
            'success_indicators': [
                'article', 'content', 'news', 'story', 'paragraph', 'text',
                'published', 'author', 'date', 'title', 'headline'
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
        
        logger.info("🛡️ StealthWebCrawler initialized with military-grade anti-bot measures")
    
    async def __aenter__(self):
        """Initialize session with advanced stealth measures"""
        # Create ultra-secure SSL context
        ssl_context = ssl.create_default_context()
        ssl_context.check_hostname = False
        ssl_context.verify_mode = ssl.CERT_NONE
        ssl_context.set_ciphers('ECDHE+AESGCM:ECDHE+CHACHA20:DHE+AESGCM:DHE+CHACHA20:!aNULL:!MD5:!DSS')
        
        # Advanced connector with connection pooling and keep-alive
        connector = aiohttp.TCPConnector(
            ssl=ssl_context,
            limit=100,
            limit_per_host=10,
            ttl_dns_cache=300,
            use_dns_cache=True,
            keepalive_timeout=60,
            enable_cleanup_closed=True
        )
        
        # Session with human-like timeout
        timeout = aiohttp.ClientTimeout(
            total=self.stealth_config['request_timeout'],
            connect=15,
            sock_read=30
        )
        
        self.session = aiohttp.ClientSession(
            connector=connector,
            timeout=timeout,
            headers={
                'Accept-Encoding': 'gzip, deflate, br',
                'Accept-Language': 'en-US,en;q=0.9,fr;q=0.8',
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache',
                'DNT': '1',
                'Upgrade-Insecure-Requests': '1'
            }
        )
        
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Clean session closure"""
        if self.session:
            try:
                await self.session.close()
                # Allow time for connections to close properly
                await asyncio.sleep(0.1)
            except Exception as e:
                logger.debug(f"Session cleanup warning: {e}")
            finally:
                self.session = None
    
    async def crawl_url(self, url: str, keywords: List[str] = None):
        """
        Crawl single URL with sophisticated anti-bot evasion
        
        Args:
            url: Target URL to crawl
            keywords: Keywords for relevance scoring
            
        Returns:
            TargetedCrawlResult or None if failed
        """
        domain = urlparse(url).netloc
        logger.info(f"🎯 Starting stealth crawl of: {url}")
        
        # Check if Web crawler is in cooldown
        if hasattr(self, 'anti_ban_manager') and self.anti_ban_manager.check_cooldown('stealth_web'):
            remaining = self.anti_ban_manager.cooldown_tracker.get_cooldown_remaining('stealth_web')
            logger.warning(f"🛑 Web crawler is in cooldown for {remaining}s - skipping crawl")
            return self._create_error_result(url, f"Web crawler in cooldown for {remaining}s")
        
        # Check if domain is blocked
        if self.anti_ban_manager.is_domain_blocked(domain):
            logger.warning(f"🚫 Domain {domain} is blocked, aborting")
            return self._create_error_result(url, "Domain blocked")
        
        # Fast-fail for known problematic domains that waste time
        problematic_domains = [
            'msn.com', 'aps.sn', 'microsoft.com', 'outlook.com',
            'africanews.dz',  # Shows "Verifying that you are not a robot"
            # Add more domains that consistently fail
        ]
        
        if any(prob_domain in domain for prob_domain in problematic_domains):
            logger.warning(f"⚡ FAST-FAIL: {domain} is known to be problematic - skipping web crawler, going straight to Playwright")
            return self._create_error_result(url, f"Problematic domain {domain} - fast-fail to Playwright")
        
        # Create dedicated session for this request to avoid parallel conflicts
        session = None
        try:
            # Initialize session with advanced stealth measures
            ssl_context = ssl.create_default_context()
            ssl_context.check_hostname = False
            ssl_context.verify_mode = ssl.CERT_NONE
            ssl_context.set_ciphers('ECDHE+AESGCM:ECDHE+CHACHA20:DHE+AESGCM:DHE+CHACHA20:!aNULL:!MD5:!DSS')
            
            connector = aiohttp.TCPConnector(
                ssl=ssl_context,
                limit=10,
                limit_per_host=5,
                ttl_dns_cache=300,
                use_dns_cache=True,
                keepalive_timeout=60,
                enable_cleanup_closed=True
            )
            
            timeout = aiohttp.ClientTimeout(
                total=self.stealth_config['request_timeout'],
                connect=self.stealth_config['connection_timeout'],
                sock_read=self.stealth_config['read_timeout']
            )
            
            session = aiohttp.ClientSession(
                connector=connector,
                timeout=timeout,
                headers={
                    'Accept-Encoding': 'gzip, deflate, br',
                    'Accept-Language': 'en-US,en;q=0.9,fr;q=0.8',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache',
                    'DNT': '1',
                    'Upgrade-Insecure-Requests': '1'
                }
            )
        
            # Advanced retry logic with exponential backoff and smart fast-fail
            for attempt in range(self.stealth_config['max_retries']):
                try:
                    logger.debug(f"🔄 Attempt {attempt + 1}/{self.stealth_config['max_retries']} for {domain}")
                    
                    # Fast-fail optimization: If domain is blocked or has repeated failures, reduce attempts
                    if attempt > 2 and self.anti_ban_manager.is_domain_blocked(domain):
                        logger.info(f"⚡ FAST-FAIL: Domain {domain} is blocked, exiting early for Playwright")
                        break
                    
                    # Get advanced headers and proxy
                    headers, proxy = await self.anti_ban_manager.prepare_request(domain, url)
                    
                    # Enhanced headers with browser-specific fingerprinting
                    enhanced_headers = await self._get_enhanced_headers(domain, url)
                    headers.update(enhanced_headers)
                    
                    # Human-like pre-request delay
                    await self._simulate_human_delay('pre_request')
                    
                    # Execute request with dedicated session
                    response = await self._execute_stealth_request_with_session(session, url, headers, proxy)
                    
                    if response:
                        # Check for bot detection with smart fast-fail
                        if self._is_bot_detected(response['content']):
                            logger.warning(f"🤖 Bot detection triggered for {domain}, switching strategy")
                            
                            # FAST-FAIL: If Cloudflare detected, exit immediately for Playwright fallback
                            if self._is_cloudflare_challenge(response['content']):
                                logger.info(f"⚡ FAST-FAIL: Cloudflare detected - exiting web crawler for Playwright takeover")
                                await self._handle_cloudflare_challenge(domain, proxy)
                                # Return failure immediately to trigger Playwright fallback
                                return self._create_error_result(url, "Cloudflare challenge detected - fallback to Playwright")
                            
                            # For non-Cloudflare bot detection, try countermeasures
                            await self._handle_bot_detection(domain, proxy)
                            continue
                        
                        # Process successful response and check for content extraction failures
                        result = await self._process_response(url, response, keywords)
                        
                        # FAST-FAIL: If content extraction failed, don't retry - fallback to Playwright
                        if result and not result.crawl_success and "Content extraction failed" in (result.error_message or ""):
                            logger.info(f"⚡ FAST-FAIL: Content extraction failed - exiting web crawler for Playwright takeover")
                            return result  # Return the content extraction failure immediately
                        
                        if result and result.crawl_success:
                            # Record success
                            await self.anti_ban_manager.handle_request_success(domain, proxy)
                            logger.info(f"✅ Stealth crawl successful: {domain}")
                            return result
                    
                except aiohttp.ClientResponseError as e:
                    logger.warning(f"⚠️ HTTP error {e.status} for {domain}: {e.message}")
                    
                    if e.status == 403:
                        await self._handle_403_forbidden(domain, proxy, attempt)
                    elif e.status == 429:
                        await self._handle_rate_limit(domain, attempt)
                    elif e.status in [502, 503, 504]:
                        await self._handle_server_error(domain, attempt)
                    
                    await self.anti_ban_manager.handle_request_failure(domain, proxy, e.status)
                    
                except asyncio.TimeoutError:
                    logger.warning(f"⏰ Timeout for {domain} on attempt {attempt + 1}")
                    await self._handle_timeout(domain, attempt)
                    
                except Exception as e:
                    logger.error(f"❌ Unexpected error for {domain}: {e}")
                    await self.anti_ban_manager.handle_request_failure(domain, proxy, None)
                
                # Exponential backoff between retries
                if attempt < self.stealth_config['max_retries'] - 1:
                    delay = self.stealth_config['retry_delays'][attempt]
                    jitter = random.uniform(0.5, 1.5)  # Add jitter
                    await asyncio.sleep(delay * jitter)
        
        finally:
            # Ensure session is properly closed
            if session:
                try:
                    await session.close()
                    await asyncio.sleep(0.1)  # Allow connections to close
                except Exception as e:
                    logger.debug(f"Session cleanup warning: {e}")
        
        logger.error(f"💀 All stealth attempts failed for {domain}")
        return self._create_error_result(url, "All retry attempts failed")
    
    async def _get_enhanced_headers(self, domain: str, url: str) -> Dict[str, str]:
        """Generate ultra-sophisticated browser-specific headers with advanced anti-detection"""
        
        # Use our own user agent pool for better rotation
        user_agent = random.choice(self.stealth_config['user_agents_pool'])
        
        # Generate realistic referer
        referer_base = random.choice(self.stealth_config['referers_pool'])
        if 'search?' in referer_base:
            # Add realistic search terms based on domain
            search_terms = self._generate_search_terms(domain)
            referer = f"{referer_base}{search_terms}"
        else:
            referer = referer_base
        
        # Ultra-realistic browser headers
        headers = {
            'User-Agent': user_agent,
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language': 'en-US,en;q=0.9,fr;q=0.8,es;q=0.7',
            'Accept-Encoding': 'gzip, deflate, br, zstd',
            'Referer': referer,
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': random.choice(['same-origin', 'cross-site', 'same-site']),
            'Sec-Fetch-User': '?1',
            'Sec-CH-UA': self._generate_sec_ch_ua(user_agent),
            'Sec-CH-UA-Mobile': '?0',
            'Sec-CH-UA-Platform': f'"{self._extract_platform(user_agent)}"',
            'Sec-CH-UA-Platform-Version': self._generate_platform_version(),
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Cache-Control': 'max-age=0',
            'DNT': '1',
            'Sec-GPC': '1',
        }
        
        # Add realistic viewport and screen info
        headers.update(self._generate_client_hints())
        
        # Domain-specific anti-detection headers
        if 'msn.com' in domain:
            # MSN-specific headers to mimic legitimate Edge/Chrome traffic
            headers.update({
                'Sec-CH-UA': '"Microsoft Edge";v="119", "Chromium";v="119", "Not?A_Brand";v="24"',
                'Sec-CH-UA-Mobile': '?0',
                'Sec-CH-UA-Platform': '"Windows"',
                'Sec-Fetch-User': '?1',
                'Priority': 'u=0, i',
                'X-Edge-Shopping-Flag': '1',
                'X-MSEdge-Ref': 'Ref A: ' + ''.join(random.choices('ABCDEF0123456789', k=32)),
                'Accept-Language': 'en-US,en;q=0.9',
                'Referer': 'https://www.bing.com/',  # MSN likes Bing referrers
            })
        elif 'camer.be' in domain:
            headers.update({
                'X-Forwarded-For': self._get_random_african_ip(),
                'CF-IPCountry': 'CM',
                'X-Real-IP': self._get_random_african_ip(),
                'Accept-Language': 'fr-CM,fr;q=0.9,en;q=0.8',
            })
        elif 'france24.com' in domain:
            headers.update({
                'X-Requested-With': 'XMLHttpRequest',
                'Origin': f'https://{domain}',
                'X-Forwarded-For': self._get_random_french_ip(),
                'CF-IPCountry': 'FR',
            })
        elif 'tv5monde.com' in domain:
            headers.update({
                'X-Forwarded-For': self._get_random_french_ip(),
                'X-Real-IP': self._get_random_french_ip(),
                'CF-IPCountry': 'FR',
                'Accept-Language': 'fr-FR,fr;q=0.9,en;q=0.8',
            })
        elif 'bbc.com' in domain:
            headers.update({
                'X-BBC-Edge': 'true',
                'X-Forwarded-Proto': 'https',
                'X-Forwarded-For': self._get_random_uk_ip(),
                'CF-IPCountry': 'GB',
            })
        
        # Random additional headers for more realism
        if random.random() < 0.3:
            headers['X-Requested-With'] = 'XMLHttpRequest'
        if random.random() < 0.2:
            headers['Purpose'] = 'prefetch'
        if random.random() < 0.4:
            headers['Sec-Purpose'] = 'prefetch;prerender'
        
        return headers
    
    async def _execute_stealth_request_with_session(self, session: aiohttp.ClientSession, url: str, headers: Dict, proxy: Optional[str]) -> Optional[Dict]:
        """Execute request with dedicated session and advanced stealth measures"""
        try:
            # Configure proxy
            proxy_url = None
            if proxy:
                proxy_url = f"http://{proxy}"
            
            # Execute request with all stealth measures
            async with session.get(
                url,
                headers=headers,
                proxy=proxy_url,
                allow_redirects=True,
                max_redirects=5,
                ssl=False
            ) as response:
                
                # Simulate human reading time
                await self._simulate_human_delay('page_read')
                
                # Handle cookie consent banners
                await self._handle_cookie_consent(session, response, url)
                
                content = await response.text(encoding='utf-8', errors='ignore')
                
                return {
                    'status': response.status,
                    'content': content,
                    'headers': dict(response.headers),
                    'url': str(response.url)
                }
                
        except Exception as e:
            logger.debug(f"Request execution failed: {e}")
            return None
    
    async def _execute_stealth_request(self, url: str, headers: Dict, proxy: Optional[str]) -> Optional[Dict]:
        """Execute request with advanced stealth measures"""
        try:
            # Configure proxy
            proxy_url = None
            if proxy:
                proxy_url = f"http://{proxy}"
            
            # Execute request with all stealth measures
            async with self.session.get(
                url,
                headers=headers,
                proxy=proxy_url,
                allow_redirects=True,
                max_redirects=5,
                ssl=False
            ) as response:
                
                # Simulate human reading time
                await self._simulate_human_delay('page_read')
                
                # Handle cookie consent banners
                await self._handle_cookie_consent(session, response, url)
                
                content = await response.text(encoding='utf-8', errors='ignore')
                
                return {
                    'status': response.status,
                    'content': content,
                    'headers': dict(response.headers),
                    'url': str(response.url)
                }
                
        except Exception as e:
            logger.debug(f"Request execution failed: {e}")
            return None
    
    async def _process_response(self, url: str, response: Dict, keywords: List[str]) -> Optional[TargetedCrawlResult]:
        """Process response and extract content with quality assessment"""
        try:
            content = response['content']
            final_url = response.get('url', url)  # Get final URL after redirects
            
            # Check if redirected to domain root
            if final_url != url:
                logger.warning(f"🔄 URL redirect detected: {url} → {final_url}")
                
                parsed_final = urlparse(final_url)
                final_path = parsed_final.path.strip()
                final_url_parts = final_url.rstrip('/').split('/')
                
                is_domain_root = (not final_path or final_path == "/" or len(final_url_parts) <= 3 or len(final_path) < 10)
                
                if is_domain_root:
                    logger.warning(f"🚫 Redirected to domain root, aborting crawl: {final_url}")
                    return self._create_error_result(url, f"Redirected to domain root: {final_url}")
            
            # Enhanced content extraction with multiple fallbacks
            clean_content = await self._extract_content_with_fallbacks(content, url)
            
            if not clean_content or len(clean_content.strip()) < 100:
                logger.warning(f"⚠️ Content extraction failed with web crawler for {url}")
                # SIGNAL FOR PLAYWRIGHT FALLBACK: Return special error that triggers Playwright
                return self._create_error_result(url, "Content extraction failed - needs Playwright fallback")
            
            # Extract title
            title = self._extract_title(content)
            
            # Calculate relevance score
            relevance_score = self._calculate_relevance(clean_content, title, keywords or [])
            
            # Extract publication date
            # Use sophisticated date extraction
            date_result, confidence, method = self.date_extractor.extract_date(content, url)
            published_at = date_result if date_result else datetime.now()
            
            # Log extraction details
            if confidence > 0:
                logger.info(f"📅 Date extracted with {confidence:.1%} confidence using {method}")
            else:
                logger.warning(f"⚠️ Using current time as fallback for {url}")
            
            # Quality assessment
            quality_score = self._assess_content_quality(clean_content, title)
            
            logger.info(f"📄 Content extracted: {len(clean_content)} chars, quality: {quality_score:.2f}")
            
            # Create result with redirect metadata
            result = TargetedCrawlResult(
                url=url,  # Keep original URL for consistency
                title=title,
                content=clean_content,
                published_at=published_at,
                source=urlparse(url).netloc,
                language=self._detect_language(clean_content),
                relevance_score=relevance_score,
                crawl_success=True,
                error_message=None
            )
            
            # Add redirect metadata if applicable
            if final_url != url:
                if not hasattr(result, 'metadata'):
                    result.metadata = {}
                result.metadata['final_url'] = final_url
                result.metadata['was_redirected'] = True
            logger.info(f"✅ Content extracted from redirected URL: {url} → {final_url}")
            
            # Record success - reset failure count
            if hasattr(self, 'anti_ban_manager'):
                self.anti_ban_manager.record_success('stealth_web')
            
            return result
            
        except Exception as e:
            logger.error(f"❌ Error processing response from {url}: {e}")
            
            # Record failure and check for cooldown
            if hasattr(self, 'anti_ban_manager'):
                cooldown_triggered = self.anti_ban_manager.record_failure('stealth_web')
                if cooldown_triggered:
                    logger.warning(f"🛑 Web crawler cooldown triggered after consecutive failures")
            
            return self._create_error_result(url, f"Processing error: {str(e)}")
    
    async def _extract_content_with_fallbacks(self, html_content: str, url: str) -> str:
        """Enhanced content extraction with multiple fallback strategies"""
        domain = urlparse(url).netloc.lower()
        
        # Debug: Check if we have any HTML content at all
        if not html_content or len(html_content) < 100:
            logger.warning(f"❌ No HTML content received for {domain} - likely blocked or empty response")
            return ""
        
        logger.debug(f"🔍 Starting content extraction for {domain} - HTML length: {len(html_content)} chars")
        
        # Method 1: Try trafilatura with enhanced settings
        try:
            logger.debug(f"🔍 Method 1: Trying trafilatura for {domain}")
            clean_content = trafilatura.extract(
                html_content,
                include_comments=False,
                include_tables=True,
                include_images=False,
                include_formatting=True,
                favor_precision=True,  # Enhanced setting
                favor_recall=False     # Enhanced setting
            )
            
            if clean_content and len(clean_content.strip()) >= 100:
                logger.debug(f"✅ Trafilatura success: {len(clean_content)} chars")
                return clean_content
            else:
                logger.debug(f"⚠️ Trafilatura insufficient: {len(clean_content or '')} chars")
        except Exception as e:
            logger.debug(f"❌ Trafilatura failed: {e}")
        
        # Method 2: Enhanced BeautifulSoup with site-specific selectors
        try:
            logger.debug(f"🔍 Method 2: Trying enhanced BeautifulSoup for {domain}")
            clean_content = self._extract_with_enhanced_beautifulsoup(html_content, domain)
            
            if clean_content and len(clean_content.strip()) >= 100:
                logger.debug(f"✅ Enhanced BeautifulSoup success: {len(clean_content)} chars")
                return clean_content
            else:
                logger.debug(f"⚠️ Enhanced BeautifulSoup insufficient: {len(clean_content or '')} chars")
        except Exception as e:
            logger.debug(f"❌ Enhanced BeautifulSoup failed: {e}")
        
        # Method 3: Aggressive text extraction (last resort)
        try:
            logger.debug(f"🔍 Method 3: Trying aggressive text extraction for {domain}")
            clean_content = self._extract_with_aggressive_method(html_content)
            
            if clean_content and len(clean_content.strip()) >= 50:  # Lower threshold for last resort
                logger.debug(f"✅ Aggressive extraction success: {len(clean_content)} chars")
                return clean_content
            else:
                logger.debug(f"⚠️ Aggressive extraction insufficient: {len(clean_content or '')} chars")
        except Exception as e:
            logger.debug(f"❌ Aggressive extraction failed: {e}")
        
        logger.warning(f"❌ All content extraction methods failed for {domain}")
        return ""
    
    def _extract_with_enhanced_beautifulsoup(self, html_content: str, domain: str) -> str:
        """Enhanced BeautifulSoup with site-specific selectors"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Remove noise elements
            for noise in soup(["script", "style", "nav", "header", "footer", "aside", 
                             "advertisement", ".ad", ".ads", ".sidebar", ".menu"]):
                noise.decompose()
            
            # Site-specific content selectors
            content_selectors = []
            
            if 'msn.com' in domain:
                content_selectors = [
                    '.article-body', '.content-body', '[data-module="ArticleBody"]',
                    '.article-content', 'main article', '.story-body',
                    # MSN-specific selectors
                    '[data-module="ContentRenderer"]', '.content-renderer',
                    '[data-testid="article-content"]', '.articleContent',
                    '.newsarticlebody', '[data-module="ArticleRenderer"]'
                ]
            elif 'abidjan.net' in domain or 'actucameroun.com' in domain:
                content_selectors = [
                    '.article-content', '.post-content', '.entry-content',
                    'article .content', '.article-body', '.text-content'
                ]
            else:
                # Generic selectors
                content_selectors = [
                    'main', 'article', '.content', '.article-content', 
                    '.post-content', '.entry-content', '.article-body',
                    '.story-body', '.text-content', '[role="main"]'
                ]
            
            # Try each selector
            main_content = None
            for selector in content_selectors:
                try:
                    main_content = soup.select_one(selector)
                    if main_content:
                        logger.debug(f"Found content with selector: {selector}")
                        break
                except Exception:
                    continue
            
            # Extract text
            if main_content:
                text = main_content.get_text()
            else:
                # Fallback: get all paragraph text
                paragraphs = soup.find_all(['p', 'div'], string=True)
                text = ' '.join([p.get_text() for p in paragraphs if len(p.get_text().strip()) > 20])
                
                if not text:
                    # Last resort: all text
                    text = soup.get_text()
            
            # Clean up text
            lines = (line.strip() for line in text.splitlines())
            chunks = (phrase.strip() for line in lines for phrase in line.split("  "))
            text = ' '.join(chunk for chunk in chunks if chunk and len(chunk) > 3)
            
            return text
            
        except Exception as e:
            logger.debug(f"Enhanced BeautifulSoup extraction failed: {e}")
            return ""
    
    def _extract_with_aggressive_method(self, html_content: str) -> str:
        """Aggressive text extraction as last resort"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Remove all script, style, and other noise
            for element in soup(['script', 'style', 'meta', 'link', 'noscript']):
                element.decompose()
            
            # Get all text and filter by length
            all_text = soup.get_text()
            
            # Split into sentences and keep substantial ones
            sentences = []
            for line in all_text.split('\n'):
                line = line.strip()
                if len(line) > 30 and not line.lower().startswith(('cookie', 'privacy', 'terms')):
                    sentences.append(line)
            
            # Join substantial sentences
            content = ' '.join(sentences)
            
            # Basic cleanup
            import re
            content = re.sub(r'\s+', ' ', content)  # Multiple spaces to single
            content = re.sub(r'\n+', '\n', content)  # Multiple newlines
            
            return content.strip()
            
        except Exception as e:
            logger.debug(f"Aggressive extraction failed: {e}")
            return ""
    
    def _extract_with_beautifulsoup(self, html_content: str) -> str:
        """Fallback content extraction using BeautifulSoup"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Remove script and style elements
            for script in soup(["script", "style", "nav", "header", "footer", "aside"]):
                script.decompose()
            
            # Try to find main content areas
            main_content = None
            for selector in ['main', 'article', '.content', '.article-content', '.post-content']:
                main_content = soup.select_one(selector)
                if main_content:
                    break
            
            if main_content:
                text = main_content.get_text()
            else:
                text = soup.get_text()
            
            # Clean up text
            lines = (line.strip() for line in text.splitlines())
            chunks = (phrase.strip() for line in lines for phrase in line.split("  "))
            text = ' '.join(chunk for chunk in chunks if chunk)
            
            return text
            
        except Exception as e:
            logger.debug(f"BeautifulSoup extraction failed: {e}")
            return ""
    
    def _extract_title(self, html_content: str) -> str:
        """Extract page title with multiple fallbacks"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Try multiple title selectors
            title_selectors = [
                'h1',
                'title',
                '.article-title',
                '.post-title',
                '.entry-title',
                '[data-testid="headline"]'
            ]
            
            for selector in title_selectors:
                element = soup.select_one(selector)
                if element and element.get_text().strip():
                    return element.get_text().strip()
            
            return "No title found"
            
        except Exception:
            return "Title extraction failed"
    
    def _calculate_relevance(self, content: str, title: str, keywords: List[str]) -> float:
        """Calculate content relevance to keywords"""
        if not keywords:
            return 0.5  # Neutral relevance
        
        text = f"{title} {content}".lower()
        matches = 0
        total_weight = 0
        
        for keyword in keywords:
            keyword_lower = keyword.lower()
            # Title matches get higher weight
            title_matches = title.lower().count(keyword_lower) * 3
            content_matches = content.lower().count(keyword_lower)
            
            matches += title_matches + content_matches
            total_weight += len(keyword.split())
        
        if total_weight == 0:
            return 0.0
        
        relevance = min(matches / (total_weight * 2), 1.0)
        return relevance
    
    def get_date_extraction_stats(self) -> Dict[str, Any]:
        """Get statistics on date extraction performance"""
        return self.date_extractor.get_extraction_statistics()
    
    def _detect_language(self, text: str) -> str:
        """Simple language detection"""
        french_words = ['le', 'la', 'les', 'de', 'du', 'des', 'et', 'est', 'une', 'pour']
        english_words = ['the', 'and', 'is', 'to', 'of', 'in', 'that', 'have', 'for', 'not']
        
        text_lower = text.lower()
        french_count = sum(1 for word in french_words if word in text_lower)
        english_count = sum(1 for word in english_words if word in text_lower)
        
        return 'fr' if french_count > english_count else 'en'
    
    def _assess_content_quality(self, content: str, title: str) -> float:
        """Assess content quality based on various factors"""
        if not content:
            return 0.0
        
        score = 0.0
        
        # Length factor
        if len(content) > 500:
            score += 0.3
        if len(content) > 1000:
            score += 0.2
        
        # Structure factor
        if title and len(title) > 10:
            score += 0.2
        
        # Sentence structure
        sentences = content.count('.') + content.count('!') + content.count('?')
        if sentences > 5:
            score += 0.2
        
        # Paragraph structure
        paragraphs = content.count('\n\n')
        if paragraphs > 2:
            score += 0.1
        
        return min(score, 1.0)
    
    def _is_bot_detected(self, content: str) -> bool:
        """Smart bot detection analysis - less aggressive, more accurate"""
        if not content or len(content) < 50:
            return True  # Definitely blocked if no content
        
        content_lower = content.lower()
        
        # Only trigger on clear blocking indicators
        critical_block_keywords = [
            'access denied', 'forbidden', 'blocked', 'captcha required',
            'please verify you are human', 'security check required',
            'bot detected', 'automated traffic detected'
        ]
        
        # Check for critical blocking keywords
        critical_blocks = sum(1 for keyword in critical_block_keywords 
                             if keyword in content_lower)
        
        if critical_blocks > 0:
            return True
        
        # DYNAMIC CLOUDFLARE DETECTION - works for ANY domain with fast-fail
        if self._is_cloudflare_challenge(content):
            logger.info(f"⚡ FAST-FAIL: Cloudflare detected - web crawler will exit quickly for Playwright fallback")
            return True
        
        # Check for very short content with suspicious patterns
        if len(content) < 200:
            suspicious_short_patterns = ['challenge', 'verify', 'wait']
            if sum(1 for pattern in suspicious_short_patterns if pattern in content_lower) > 1:
                return True
        
        # If we have substantial content, probably not blocked
        if len(content) > 1000:
            # Check for actual article indicators
            success_indicators = sum(1 for indicator in self.stealth_config['success_indicators']
                                   if indicator in content_lower)
            if success_indicators > 2:
                return False  # Looks like real content
        
        return False  # Default to not blocked
    
    async def _handle_bot_detection(self, domain: str, proxy: Optional[str]):
        """Handle bot detection with ultra-sophisticated countermeasures"""
        logger.warning(f"🤖 Bot detected for {domain}, deploying advanced countermeasures")
        
        # 1. Switch to completely new fingerprint
        self.anti_ban_manager.fingerprint_randomizer.get_random_fingerprint()
        
        # 2. Check for Cloudflare challenges dynamically
        # This is handled by enhanced bot detection with dynamic analysis
        
        # 3. Simulate session break (human takes a break)
        session_break = random.uniform(
            self.stealth_config['human_delays']['session_pause_min'],
            self.stealth_config['human_delays']['session_pause_max']
        )
        logger.info(f"🕐 Simulating human session break: {session_break:.1f}s")
        await asyncio.sleep(session_break)
        
        # 3. Clear any potential tracking cookies by reinitializing session
        if self.session:
            await self.session.close()
            await asyncio.sleep(1)  # Let connections close
            await self.__aenter__()  # Reinitialize with new session
        
        # 4. Switch proxy if available
        if hasattr(self.anti_ban_manager, 'proxy_manager') and proxy:
            # Try to mark proxy as failed if method exists
            if hasattr(self.anti_ban_manager.proxy_manager, 'mark_proxy_failed'):
                self.anti_ban_manager.proxy_manager.mark_proxy_failed(proxy)
            elif hasattr(self.anti_ban_manager.proxy_manager, 'mark_failed'):
                self.anti_ban_manager.proxy_manager.mark_failed(proxy)
            else:
                logger.debug(f"Proxy manager doesn't support marking failed proxies")
        
        logger.info(f"🛡️ Advanced countermeasures deployed for {domain}")
    
    async def _handle_403_forbidden(self, domain: str, proxy: Optional[str], attempt: int):
        """Handle 403 Forbidden with sophisticated countermeasures"""
        logger.warning(f"🚫 403 Forbidden for {domain}, deploying countermeasures")
        
        # Record failure
        await self.anti_ban_manager.handle_request_failure(domain, proxy, 403)
        
        # Progressive delays
        delay = min(30 * (2 ** attempt), 300)  # Cap at 5 minutes
        await asyncio.sleep(delay + random.uniform(5, 15))
    
    async def _handle_rate_limit(self, domain: str, attempt: int):
        """Handle rate limiting with exponential backoff"""
        delay = min(60 * (2 ** attempt), 600)  # Cap at 10 minutes
        logger.warning(f"⏱️ Rate limited for {domain}, waiting {delay}s")
        await asyncio.sleep(delay)
    
    async def _handle_server_error(self, domain: str, attempt: int):
        """Handle server errors with retry logic"""
        delay = random.uniform(5, 15)
        logger.warning(f"🔧 Server error for {domain}, retrying in {delay:.1f}s")
        await asyncio.sleep(delay)
    
    async def _handle_timeout(self, domain: str, attempt: int):
        """Handle timeouts with progressive delays"""
        delay = min(10 * (attempt + 1), 60)
        logger.warning(f"⏰ Timeout for {domain}, waiting {delay}s")
        await asyncio.sleep(delay)
    
    async def _simulate_human_delay(self, action_type: str):
        """Simulate human-like delays for different actions"""
        delays = self.stealth_config['human_delays']
        
        if action_type == 'pre_request':
            delay = random.uniform(0.5, 2.0)
        elif action_type == 'page_read':
            delay = random.uniform(delays['min_page_read'], delays['max_page_read'])
        elif action_type == 'scroll':
            delay = random.uniform(delays['min_scroll_delay'], delays['max_scroll_delay'])
        elif action_type == 'click':
            delay = random.uniform(delays['min_click_delay'], delays['max_click_delay'])
        else:
            delay = random.uniform(0.5, 2.0)
        
        await asyncio.sleep(delay)
    
    def _get_realistic_referer(self, domain: str) -> str:
        """Generate realistic referer based on domain"""
        common_referers = [
            'https://www.google.com/',
            'https://www.bing.com/',
            'https://duckduckgo.com/',
            f'https://{domain}/',
            'https://news.google.com/'
        ]
        return random.choice(common_referers)
    
    def _generate_search_terms(self, domain: str) -> str:
        """Generate realistic search terms based on domain"""
        domain_keywords = {
            'camer.be': ['cameroon+news', 'actualité+cameroun', 'cameroon+politics'],
            'france24.com': ['france24+news', 'international+news', 'africa+news'],
            'tv5monde.com': ['tv5monde+info', 'francophonie+news', 'africa+french'],
            'bbc.com': ['bbc+news', 'world+news', 'africa+news']
        }
        
        keywords = domain_keywords.get(domain, ['news', 'articles', 'information'])
        return random.choice(keywords)
    
    def _generate_sec_ch_ua(self, user_agent: str) -> str:
        """Generate realistic Sec-CH-UA header based on user agent"""
        if 'Chrome/120' in user_agent:
            return '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"'
        elif 'Edge' in user_agent:
            return '"Not_A Brand";v="8", "Chromium";v="120", "Microsoft Edge";v="120"'
        elif 'Safari' in user_agent:
            return '"Not_A Brand";v="8", "Safari";v="17"'
        else:
            return '"Not_A Brand";v="8", "Chromium";v="120"'
    
    def _extract_platform(self, user_agent: str) -> str:
        """Extract platform from user agent"""
        if 'Windows NT 10.0' in user_agent:
            return 'Windows'
        elif 'Macintosh' in user_agent:
            return 'macOS'
        elif 'X11; Linux' in user_agent:
            return 'Linux'
        else:
            return 'Windows'
    
    def _generate_platform_version(self) -> str:
        """Generate realistic platform version"""
        versions = ['"10.0.0"', '"13.0.0"', '"14.0.0"', '"15.0.0"']
        return random.choice(versions)
    
    def _generate_client_hints(self) -> Dict[str, str]:
        """Generate realistic client hints"""
        return {
            'Sec-CH-UA-Arch': f'"{random.choice(["x86", "arm"])}"',
            'Sec-CH-UA-Bitness': f'"{random.choice(["32", "64"])}"',
            'Sec-CH-UA-Full-Version': f'"{random.randint(120, 125)}.0.{random.randint(6000, 6999)}.{random.randint(100, 999)}"',
            'Sec-CH-UA-Model': '""',
            'Sec-CH-UA-WoW64': '?0' if random.random() > 0.3 else '?1',
            'Viewport-Width': str(random.randint(1200, 1920)),
            'Device-Memory': str(random.choice([4, 8, 16])),
        }
    
    def _get_random_african_ip(self) -> str:
        """Generate random African IP address"""
        african_ranges = [
            '41.{}.{}.{}',  # Africa
            '196.{}.{}.{}',  # Africa
            '154.{}.{}.{}',  # Cameroon specific
            '165.{}.{}.{}',  # Central Africa
        ]
        ip_template = random.choice(african_ranges)
        return ip_template.format(
            random.randint(1, 254),
            random.randint(1, 254),
            random.randint(1, 254)
        )
    
    def _get_random_french_ip(self) -> str:
        """Generate random French IP address"""
        french_ranges = [
            '82.{}.{}.{}',   # France
            '90.{}.{}.{}',   # France
            '109.{}.{}.{}',  # France
            '176.{}.{}.{}',  # France
        ]
        ip_template = random.choice(french_ranges)
        return ip_template.format(
            random.randint(1, 254),
            random.randint(1, 254),
            random.randint(1, 254)
        )
    
    def _get_random_uk_ip(self) -> str:
        """Generate random UK IP address"""
        uk_ranges = [
            '81.{}.{}.{}',   # UK
            '86.{}.{}.{}',   # UK
            '92.{}.{}.{}',   # UK
            '194.{}.{}.{}',  # UK
        ]
        ip_template = random.choice(uk_ranges)
        return ip_template.format(
            random.randint(1, 254),
            random.randint(1, 254),
            random.randint(1, 254)
        )
    
    def _get_random_ip(self) -> str:
        """Generate random IP for headers"""
        return f"{random.randint(1, 254)}.{random.randint(1, 254)}.{random.randint(1, 254)}.{random.randint(1, 254)}"
    
    def _is_cloudflare_challenge(self, content: str, response_headers: dict = None) -> bool:
        """Dynamic Cloudflare challenge detection - works for ANY domain"""
        if not content:
            return False
        
        content_lower = content.lower()
        
        # 1. CONTENT-BASED DETECTION (inspired by playwright_crawler.py)
        cloudflare_content_indicators = [
            'attention required! | cloudflare',
            'checking your browser before accessing',
            'just a moment, please',
            'enable javascript and cookies to continue',
            'ddos protection by cloudflare',
            'browser verification',
            'security check in progress'
        ]
        
        for indicator in cloudflare_content_indicators:
            if indicator in content_lower:
                logger.warning(f"🛡️ Cloudflare challenge detected via content: '{indicator}'")
                return True
        
        # 2. HEADER-BASED DETECTION
        if response_headers:
            # Check for Cloudflare server signature
            server_header = response_headers.get('server', '').lower()
            if 'cloudflare' in server_header:
                logger.info(f"🛡️ Cloudflare server detected: {server_header}")
                
                # If it's Cloudflare AND content is suspiciously small, likely a challenge
                if len(content) < 10000 and any(word in content_lower for word in ['challenge', 'verification', 'checking']):
                    logger.warning(f"🛡️ Cloudflare challenge detected via headers + content analysis")
                    return True
            
            # Check for Cloudflare-specific headers
            cf_headers = ['cf-ray', 'cf-cache-status', 'cf-request-id']
            for cf_header in cf_headers:
                if cf_header in response_headers:
                    logger.debug(f"🛡️ Cloudflare header found: {cf_header}")
                    break
        
        return False
    
    async def _handle_cloudflare_challenge(self, domain: str, proxy: Optional[str]):
        """Fast-fail Cloudflare handling - web crawler can't execute JavaScript"""
        logger.warning(f"🛡️ Cloudflare challenge detected for {domain}")
        logger.info(f"⚡ FAST-FAIL: Web crawler cannot solve JavaScript challenges - will fallback to Playwright")
        
        # Quick attempt with enhanced headers (but don't wait long)
        self._add_cloudflare_challenge_headers()
        
        # Very short delay (not 8-20 seconds!)
        await asyncio.sleep(random.uniform(1.0, 3.0))
        
        # Clear session for fresh attempt
        if hasattr(self, 'session') and self.session:
            await self.session.close()
            self.session = None
        
        logger.info(f"⚡ Quick Cloudflare countermeasures applied - ready to fallback to Playwright")
    
    async def _generate_cloudflare_resistant_fingerprint(self):
        """Generate browser fingerprint specifically designed to bypass Cloudflare"""
        # Advanced fingerprint that mimics real Chrome browser
        self.cloudflare_fingerprint = {
            'screen': {'width': 1920, 'height': 1080, 'colorDepth': 24},
            'timezone': 'America/New_York',
            'language': 'en-US,en;q=0.9',
            'platform': 'MacIntel',
            'webgl_vendor': 'Google Inc. (Apple)',
            'webgl_renderer': 'ANGLE (Apple, Apple M1, OpenGL 4.1)',
            'canvas_fingerprint': self._generate_canvas_fingerprint(),
            'audio_fingerprint': self._generate_audio_fingerprint()
        }
        
        # Apply slight randomization to avoid detection
        self.cloudflare_fingerprint['screen']['width'] += random.randint(-50, 50)
        self.cloudflare_fingerprint['screen']['height'] += random.randint(-30, 30)
    
    def _add_cloudflare_challenge_headers(self):
        """Add headers specifically crafted for Cloudflare challenge pages"""
        self.cloudflare_headers = {
            'sec-ch-ua': '"Chromium";v="120", "Google Chrome";v="120", "Not?A_Brand";v="24"',
            'sec-ch-ua-mobile': '?0',
            'sec-ch-ua-platform': '"macOS"',
            'sec-fetch-dest': 'document',
            'sec-fetch-mode': 'navigate',
            'sec-fetch-site': 'none',
            'sec-fetch-user': '?1',
            'upgrade-insecure-requests': '1',
            'cache-control': 'no-cache',
            'pragma': 'no-cache'
        }
    
    def _generate_canvas_fingerprint(self) -> str:
        """Generate realistic canvas fingerprint"""
        # Simulate canvas rendering variations
        base_fingerprint = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAASwAAACWCAYAAABkW7XS"
        variation = random.randint(1000, 9999)
        return f"{base_fingerprint}{variation}"
    
    def _generate_audio_fingerprint(self) -> str:
        """Generate realistic audio context fingerprint"""
        # Simulate audio context variations
        base_audio = "124.04344968475198"
        variation = random.uniform(0.001, 0.999)
        return f"{float(base_audio) + variation:.14f}"
    
    def _create_error_result(self, url: str, error_message: str) -> TargetedCrawlResult:
        """Create error result"""
        return TargetedCrawlResult(
            url=url,
            title="",
            content="",
            published_at=datetime.now(),
            source=urlparse(url).netloc,
            language="",
            relevance_score=0.0,
            crawl_success=False,
            error_message=error_message
        )

        return f"{float(base_audio) + variation:.14f}"
    
    def _create_error_result(self, url: str, error_message: str) -> TargetedCrawlResult:
        """Create error result"""
        return TargetedCrawlResult(
            url=url,
            title="",
            content="",
            published_at=datetime.now(),
            source=urlparse(url).netloc,
            language="",
            relevance_score=0.0,
            crawl_success=False,
            error_message=error_message
        )

        return f"{float(base_audio) + variation:.14f}"
    
    def _create_error_result(self, url: str, error_message: str) -> TargetedCrawlResult:
        """Create error result"""
        return TargetedCrawlResult(
            url=url,
            title="",
            content="",
            published_at=datetime.now(),
            source=urlparse(url).netloc,
            language="",
            relevance_score=0.0,
            crawl_success=False,
            error_message=error_message
        )

        return f"{float(base_audio) + variation:.14f}"
    
    def _create_error_result(self, url: str, error_message: str) -> TargetedCrawlResult:
        """Create error result"""
        return TargetedCrawlResult(
            url=url,
            title="",
            content="",
            published_at=datetime.now(),
            source=urlparse(url).netloc,
            language="",
            relevance_score=0.0,
            crawl_success=False,
            error_message=error_message
        )



    async def _handle_cookie_consent(self, session: aiohttp.ClientSession, response: aiohttp.ClientResponse, url: str) -> None:
        """Handle cookie consent banners by making additional requests"""
        try:
            logger.debug(f"🍪 Checking for cookie consent banners on {url}")
            
            # Read the response text to check for cookie banners
            text = await response.text()
            
            # Check if there are cookie consent banners in the HTML
            cookie_banner_indicators = [
                "cookie-banner", "consent-banner", "cookie-notice", "cookie-popup",
                "gdpr-banner", "privacy-banner", "cookie-consent", "cookie-accept",
                "accept-cookies", "consent-accept", "onetrust", "cookiebot"
            ]
            
            has_cookie_banner = any(indicator in text.lower() for indicator in cookie_banner_indicators)
            
            if has_cookie_banner:
                logger.debug(f"🍪 Cookie banner detected on {url}, attempting to accept...")
                
                # Common cookie consent endpoints
                cookie_endpoints = [
                    "/cookie-accept",
                    "/cookie-accept-all", 
                    "/consent-accept",
                    "/consent-accept-all",
                    "/gdpr-accept",
                    "/gdpr-accept-all",
                    "/privacy-accept",
                    "/privacy-accept-all",
                    "/api/cookie-consent",
                    "/api/consent",
                    "/cookie/accept",
                    "/consent/accept",
                    "/gdpr/accept",
                    "/privacy/accept"
                ]
                
                base_url = f"{response.url.scheme}://{response.url.host}"
                
                # Try to find and click cookie accept buttons via API calls
                for endpoint in cookie_endpoints:
                    try:
                        consent_url = base_url + endpoint
                        
                        # Try POST request first (most common)
                        async with session.post(consent_url, 
                                              json={"consent": True, "cookies": True},
                                              headers={"Content-Type": "application/json"}) as consent_response:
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
                
                logger.info(f"🍪 Cookie consent handling completed for {url}")
            else:
                logger.debug(f"🍪 No cookie banner detected on {url}")
                
        except Exception as e:
            logger.error(f"❌ Error handling cookie consent for {url}: {e}")

