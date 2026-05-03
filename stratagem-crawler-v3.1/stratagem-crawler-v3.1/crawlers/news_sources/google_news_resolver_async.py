"""
Google News URL Resolver (Enhanced with googlenewsdecoder)
"""
import logging
import aiohttp
import asyncio
import random
from typing import Optional, Dict, Any, List
from playwright.async_api import Error as PlaywrightError
from functools import wraps

try:
    from googlenewsdecoder import gnewsdecoder  # Import the decoder
    HAS_DECODER = True
except ImportError:
    HAS_DECODER = False
    logger = logging.getLogger(__name__)
    logger.warning("googlenewsdecoder not available - install with: pip install googlenewsdecoder")

# Import the global browser manager
from utils.singleton_browser_manager import GlobalBrowserManager

logger = logging.getLogger(__name__)

def async_retry(max_retries=3, delay=2, backoff=2):
    """Async retry decorator with exponential backoff"""
    def decorator(func):
        @wraps(func)
        async def wrapper(*args, **kwargs):
            retries = 0
            current_delay = delay
            while retries < max_retries:
                try:
                    result = await func(*args, **kwargs)
                    if result:
                        return result
                except Exception as e:
                    logger.debug(f"Attempt {retries + 1} failed: {e}")

                retries += 1
                if retries < max_retries:
                    sleep_time = current_delay + random.uniform(0, 1)
                    logger.debug(f"Retrying in {sleep_time:.2f}s...")
                    await asyncio.sleep(sleep_time)
                    current_delay *= backoff
            return None
        return wrapper
    return decorator

def _run_decoder_in_thread(url: str):
    """Helper function to run the synchronous decoder in a thread pool."""
    if not HAS_DECODER:
        return None
    try:
        decoded = gnewsdecoder(url)
        
        # Return the full result for rate limit detection
        if isinstance(decoded, dict):
            if decoded.get("status"):
                return decoded.get("decoded_url")
            else:
                # Return the error info for rate limit detection
                return decoded
        return None
    except Exception as e:
        logger.debug(f"googlenewsdecoder failed for {url}: {e}")
        return None

class AsyncGoogleNewsURLResolver:
    """Async resolver for Google News URLs using a multi-layered approach."""
    
    def __init__(self, headless: bool = True, timeout: int = 10000, resolve_timeout: int = 10):
        self.headless = headless
        self.timeout = timeout
        self.resolve_timeout = resolve_timeout
        self.session = None
        self.browser_manager = GlobalBrowserManager()
        
        # Enhanced human-like behavior and failure tracking
        self.consecutive_failures = 0
        self.max_consecutive_failures = 8  # Reduced to be more conservative
        self.last_failure_time = None
        self.base_delay = 2.0  # Start with 2 second base delay
        self.max_delay = 60.0  # Maximum delay of 1 minute
    
    async def __aenter__(self):
        """Async context manager entry - create aiohttp session with SSL bypass"""
        import ssl
        
        # Create SSL context that bypasses certificate verification for local development
        ssl_context = ssl.create_default_context()
        ssl_context.check_hostname = False
        ssl_context.verify_mode = ssl.CERT_NONE
        
        # Create connector with SSL bypass
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        
        # Enhanced headers to mimic real browser behavior
        headers = {
            'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,image/apng,*/*;q=0.8',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate, br',
            'DNT': '1',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Cache-Control': 'max-age=0'
        }
        
        self.session = aiohttp.ClientSession(
            connector=connector,
            headers=headers,
            timeout=aiohttp.ClientTimeout(total=self.resolve_timeout)
        )
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit - close aiohttp session"""
        if self.session:
            await self.session.close()

    @async_retry(max_retries=1, delay=3, backoff=1)  # Reduced retries to avoid rate limiting
    async def _resolve_with_decoder(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using googlenewsdecoder with rate limit handling."""
        if not HAS_DECODER:
            return None
            
        logger.debug(f"Trying googlenewsdecoder for Google News URL: {google_news_url}")
        
        try:
            loop = asyncio.get_event_loop()
            result = await loop.run_in_executor(None, _run_decoder_in_thread, google_news_url)
            
            # Check if decoder returned a rate limit response
            if isinstance(result, dict) and not result.get('status', True):
                error_msg = result.get('message', '')
                if '429' in error_msg or 'Too Many Requests' in error_msg:
                    logger.warning(f"🚫 googlenewsdecoder hit rate limit: {error_msg}")
                    # Increase consecutive failures to trigger circuit breaker
                    self.consecutive_failures += 5  # Fast-track to circuit breaker
                    return None
                else:
                    logger.debug(f"googlenewsdecoder failed with error: {error_msg}")
                    return None
            
            if result:
                # Validate that the resolved URL is actually a news article
                if self._is_valid_news_url(result):
                    logger.debug(f"googlenewsdecoder successfully resolved: {google_news_url} -> {result}")
                    return result
                else:
                    logger.warning(f"🚫 googlenewsdecoder returned invalid URL: {result}")
                    return None
            else:
                logger.debug(f"googlenewsdecoder failed for {google_news_url}")
                return None
                
        except Exception as e:
            logger.debug(f"googlenewsdecoder exception: {e}")
            return None

    @async_retry(max_retries=2, delay=3, backoff=1.5)
    async def _resolve_with_aiohttp(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using aiohttp with enhanced anti-detection."""
        logger.debug(f"Trying aiohttp for Google News URL: {google_news_url}")
        try:
            # Add random delay to mimic human behavior
            await asyncio.sleep(random.uniform(0.5, 1.5))
            
            # Enhanced request with additional headers
            headers = {
                'Referer': 'https://news.google.com/',
                'Sec-Fetch-User': '?1'
            }
            
            async with self.session.get(
                google_news_url, 
                allow_redirects=True, 
                max_redirects=10,
                headers=headers
            ) as response:
                final_url = str(response.url)
                
                # Check if we got a full article URL (not just domain)
                if 'news.google.com' not in final_url:
                    # Validate that this is a full article URL, not just a domain
                    url_parts = final_url.rstrip('/').split('/')
                    if len(url_parts) > 3:  # Has path beyond domain
                        logger.debug(f"✅ aiohttp resolved to full article: {google_news_url[:50]}... -> {final_url}")
                        return final_url
                    else:
                        logger.warning(f"🚫 aiohttp resolved to domain-only URL (rejecting): {google_news_url[:50]}... -> {final_url}")
                        return None
                else:
                    logger.debug(f"❌ aiohttp still on Google News: {final_url}")
                    return None
        except Exception as e:
            logger.debug(f"aiohttp error: {e}")
            return None
    
    @async_retry(max_retries=1, delay=5, backoff=1)  # Reduced retries, increased delay
    async def _resolve_with_playwright(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using Playwright with enhanced error handling."""
        browser = None
        context = None
        page = None
        
        try:
            # Get browser and context with error handling
            browser, context = await self.browser_manager.get_browser_and_context("url_resolution")
            
            if browser is None or context is None:
                logger.error(f"❌ Browser or context is None: browser={browser is not None}, context={context is not None}")
                return None
                
            page = await context.new_page()
            final_url = None
            
            # Track responses to catch redirects
            response_urls = []
            
            def handle_response(response):
                try:
                    response_urls.append(response.url)
                except Exception:
                    pass  # Ignore response tracking errors
            
            page.on("response", handle_response)

            try:
                logger.debug(f"Trying Playwright for Google News URL: {google_news_url}")
                
                # Set additional headers to mimic real browser
                await page.set_extra_http_headers({
                    'Referer': 'https://news.google.com/',
                    'Sec-Fetch-User': '?1'
                })
                
                # Navigate and wait for redirects
                await page.goto(google_news_url, wait_until='domcontentloaded', timeout=self.resolve_timeout * 1000)
                
                # Wait a bit longer for potential JavaScript redirects
                await page.wait_for_timeout(2000)
                
                # Try to detect if page is still loading or redirecting
                try:
                    await page.wait_for_load_state('networkidle', timeout=3000)
                except Exception:
                    pass  # Continue even if network doesn't become idle

                # Check if any response was to a non-Google News URL
                best_url = None
                for response_url in response_urls:
                    if response_url and 'news.google.com' not in response_url and response_url.startswith('http'):
                        # Prefer URLs with paths (full articles) over domain-only URLs
                        url_parts = response_url.rstrip('/').split('/')
                        if len(url_parts) > 3:  # Has path beyond domain
                            logger.debug(f"✅ Playwright resolved to full article (via response): {google_news_url[:50]}... -> {response_url}")
                            return response_url
                        elif not best_url:  # Keep first valid URL as backup
                            best_url = response_url
                
                # Fall back to checking the current page URL
                current_url = page.url
                if current_url and 'news.google.com' not in current_url:
                    url_parts = current_url.rstrip('/').split('/')
                    if len(url_parts) > 3:  # Full article URL
                        logger.debug(f"✅ Playwright resolved to full article (via page.url): {google_news_url[:50]}... -> {current_url}")
                        return current_url
                    elif not best_url:
                        best_url = current_url
                
                # Only return URLs with actual article paths, reject domain-only URLs
                if best_url:
                    url_parts = best_url.rstrip('/').split('/')
                    if len(url_parts) > 3:  # Has path beyond domain
                        logger.debug(f"✅ Playwright resolved to full article: {google_news_url[:50]}... -> {best_url}")
                        return best_url
                    else:
                        logger.warning(f"🚫 Playwright resolved to domain-only URL (rejecting): {google_news_url[:50]}... -> {best_url}")
                        return None
                else:
                    logger.debug(f"❌ Playwright still on Google News: {current_url}")
                    return None

            except PlaywrightError as e:
                error_msg = str(e)
                if "net::ERR_ABORTED" in error_msg:
                    logger.warning(f"🚫 Google News blocked/aborted request: {google_news_url}")
                elif "Target closed" in error_msg or "TargetClosedError" in error_msg:
                    logger.warning(f"🎯 Browser target closed during resolution: {google_news_url}")
                elif "Timeout" in error_msg or "timeout" in error_msg.lower():
                    logger.warning(f"⏰ Navigation timeout during resolution: {google_news_url}")
                else:
                    logger.warning(f"❌ Navigation error during resolution: {type(e).__name__}: {error_msg[:100]}")
                return None

        except Exception as e:
            logger.warning(f"Error resolving Google News URL with Playwright {google_news_url}: {e}")
            return None
        finally:
            # Robust cleanup
            try:
                if page and not page.is_closed():
                    await page.close()
            except Exception as e:
                logger.debug(f"Error closing page: {e}")
            
            try:
                if context:
                    await context.close()
            except Exception as e:
                logger.debug(f"Error closing context: {e}")
            
            try:
                if browser:
                    await self.browser_manager.release_browser()
            except Exception as e:
                logger.debug(f"Error releasing browser: {e}")
    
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
            'consent.google.com'
        ]
        
        url_lower = url.lower()
        for pattern in invalid_patterns:
            if pattern in url_lower:
                return False
        
        # Must be from a legitimate news domain
        # Check for common TLDs (more permissive)
        tld_patterns = ['.com/', '.org/', '.net/', '.gov/', '.edu/', '.africa/', '.co/', '.io/', '.me/', '.info/']
        
        # Check for news-related keywords in domain or path
        news_keywords = [
            'news', 'press', 'media', 'journal', 'times', 'post', 'herald', 'tribune', 'gazette',
            'business', 'finance', 'economy', 'politics', 'sport', 'tech', 'technology',
            'digital', 'online', 'web', 'blog', 'article', 'story', 'report'
        ]
        
        # Check for TLD patterns first (most reliable)
        if any(pattern in url_lower for pattern in tld_patterns):
            return True
            
        # Check for news keywords in domain or path
        if any(keyword in url_lower for keyword in news_keywords):
            return True
            
        # If URL has a reasonable path structure (not just domain root), likely an article
        if '/' in url and len(url.split('/')) > 3:  # Has path beyond domain
            return True
            
        return False


    async def _resolve_with_requests_sync(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using synchronous requests + BeautifulSoup (most reliable method)."""
        import requests
        from urllib.parse import urljoin
        from bs4 import BeautifulSoup
        import time
        
        logger.debug(f"Trying requests+BeautifulSoup for: {google_news_url}")
        
        # Run in thread pool to avoid blocking
        loop = asyncio.get_event_loop()
        try:
            result = await loop.run_in_executor(None, self._sync_resolve_url, google_news_url)
            return result
        except Exception as e:
            logger.debug(f"requests+BeautifulSoup error: {e}")
            return None
    
    def _sync_resolve_url(self, google_news_url: str, timeout=10, max_retries=2):
        """Synchronous URL resolution using requests + BeautifulSoup"""
        import requests
        from urllib.parse import urljoin
        from bs4 import BeautifulSoup
        
        # Create session with browser-like headers
        session = requests.Session()
        session.headers.update({
            'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate, br',
            'DNT': '1',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1'
        })
        
        for attempt in range(max_retries):
            try:
                # Add small random delay to be human-like
                if attempt > 0:
                    time.sleep(random.uniform(1, 3))
                
                # Follow HTTP redirects
                response = session.get(google_news_url, timeout=timeout, allow_redirects=True)
                
                if response.status_code != 200:
                    logger.debug(f"HTTP {response.status_code} for {google_news_url}")
                    continue
                
                final_url = response.url
                
                # Check if we're still on Google domain
                if "news.google.com" in final_url:
                    # Parse HTML to find canonical link
                    try:
                        soup = BeautifulSoup(response.content, 'html.parser')
                        canonical = soup.find('link', {'rel': 'canonical'})
                        if canonical and canonical.get('href'):
                            canonical_url = urljoin(final_url, canonical['href'])
                            logger.debug(f"✅ Found canonical URL: {canonical_url}")
                            return canonical_url
                    except Exception as e:
                        logger.debug(f"Error parsing HTML: {e}")
                    
                    # Return Google URL as fallback
                    logger.debug(f"⚠️ Still on Google News, using as fallback: {final_url}")
                    return final_url
                
                # Success - got redirected to actual article
                logger.debug(f"✅ Successfully resolved: {google_news_url[:50]}... -> {final_url}")
                return final_url
                
            except requests.exceptions.Timeout:
                logger.debug(f"Timeout resolving {google_news_url} (attempt {attempt + 1})")
            except requests.exceptions.RequestException as e:
                logger.debug(f"Network error resolving {google_news_url}: {e} (attempt {attempt + 1})")
            except Exception as e:
                logger.debug(f"Unexpected error resolving {google_news_url}: {e} (attempt {attempt + 1})")
                        
        logger.debug(f"Failed to resolve after {max_retries} attempts: {google_news_url}")
        return None
                        
    async def resolve_url(self, google_news_url: str) -> Optional[str]:
        """Resolve a single Google News URL using the most reliable method first."""
        import time
        
        # Check if we should skip due to too many consecutive failures
        if self.consecutive_failures >= self.max_consecutive_failures:
            cooldown_period = 600  # 10 minutes cooldown
            if self.last_failure_time and (time.time() - self.last_failure_time) < cooldown_period:
                remaining_cooldown = cooldown_period - (time.time() - self.last_failure_time)
                logger.warning(f"🛑 Rate limit cooldown active: {remaining_cooldown/60:.1f} minutes remaining")
                return google_news_url  # Return original URL as fallback
            else:
                # Reset after cooldown
                self.consecutive_failures = 0
                logger.info("🔄 Cooldown period ended - resetting failure count")
        
        # Human-like delays with randomization
        if self.consecutive_failures > 0:
            # Exponential backoff with randomization
            base_delay = self.base_delay * (1.5 ** min(self.consecutive_failures, 6))
            # Add random jitter (±25%)
            jitter = random.uniform(0.75, 1.25)
            delay = min(base_delay * jitter, self.max_delay)
            logger.debug(f"⏱️ Human-like delay after {self.consecutive_failures} failures: {delay:.1f}s")
            await asyncio.sleep(delay)
        else:
            # Even on success, add small random delay to be human-like
            small_delay = random.uniform(0.5, 2.0)
            logger.debug(f"⏱️ Human-like success delay: {small_delay:.1f}s")
            await asyncio.sleep(small_delay)
        
        # 1. First, try the most reliable method: requests + BeautifulSoup
        final_url = await self._resolve_with_requests_sync(google_news_url)
        if final_url and final_url != google_news_url and self._is_valid_news_url(final_url):
            # Check for dummy URLs
            if ('robot.png' not in final_url and 
                'fonts.googleapis.com' not in final_url and 
                'google.com/images' not in final_url):
                self._reset_failure_count()
                return final_url

        # 2. Fallback to googlenewsdecoder if available
        if HAS_DECODER:
            final_url = await self._resolve_with_decoder(google_news_url)
            if final_url and self._is_valid_news_url(final_url):
                self._reset_failure_count()
                return final_url

        # 3. Last resort: return original URL (still crawlable)
        self._record_failure()
        logger.debug(f"All resolution methods failed, using original URL: {google_news_url}")
        return google_news_url
    
    def _reset_failure_count(self):
        """Reset failure tracking after successful resolution"""
        if self.consecutive_failures > 0:
            logger.debug(f"✅ Success! Resetting {self.consecutive_failures} consecutive failures")
        self.consecutive_failures = 0
        self.last_failure_time = None
    
    def _record_failure(self):
        """Record a failed resolution attempt"""
        import time
        self.consecutive_failures += 1
        self.last_failure_time = time.time()
        
        if self.consecutive_failures >= self.max_consecutive_failures:
            logger.warning(f"🚫 Rate limit detected: {self.consecutive_failures} consecutive failures. "
                          f"Entering cooldown mode for 10 minutes.")
    
    async def resolve_urls(self, google_news_urls: List[str]) -> List[Optional[str]]:
        """Resolve multiple Google News URLs with rate limiting"""
        resolved_urls = []
        
        for i, url in enumerate(google_news_urls):
            logger.info(f"[{i+1}/{len(google_news_urls)}] Resolving: {url[:100]}...")
            
            resolved_url = await self.resolve_url(url)
            resolved_urls.append(resolved_url)
            
            # Be polite — add human-like delay between requests
            if i < len(google_news_urls) - 1:  # Don't delay after last URL
                delay = random.uniform(2.0, 5.0)  # Increased delay range
                logger.debug(f"⏱️ Human-like delay before next request: {delay:.2f}s...")
                await asyncio.sleep(delay)
        
        return resolved_urls

# Convenience function for single URL resolution
async def resolve_google_news_url_async(google_news_url: str) -> Optional[str]:
    """Resolve a single Google News URL using async approach with singleton browser"""
    resolver = AsyncGoogleNewsURLResolver()
    
    # Use context manager to ensure proper session cleanup
    async with resolver:
        return await resolver.resolve_url(google_news_url)