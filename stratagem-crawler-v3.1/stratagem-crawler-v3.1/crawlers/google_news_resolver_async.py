"""
Google News URL Resolver (Async Version)

This module resolves Google News redirect URLs to actual article URLs using a hybrid approach:
1. Try aiohttp first (fast, lightweight)
2. Fall back to Playwright Async API if aiohttp doesn't resolve to real article URL
3. Includes retry logic, rate limiting, and optimized browser usage
"""

import logging
import aiohttp
import asyncio
import random
from typing import Optional, List
from playwright.async_api import async_playwright
from functools import wraps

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
                    if result:  # if successful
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

class AsyncGoogleNewsURLResolver:
    """Async resolver for Google News URLs to actual article URLs using hybrid approach"""
    
    def __init__(self, headless: bool = True, timeout: int = 10000, resolve_timeout: int = 10):
        self.headless = headless
        self.timeout = timeout
        self.resolve_timeout = resolve_timeout  # Timeout for individual URL resolution
        self.session = None
        self.browser = None
        self.context = None
        self.playwright = None
    
    async def __aenter__(self):
        """Async context manager entry - launch browser once"""
        self.session = aiohttp.ClientSession(
            headers={'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'},
            timeout=aiohttp.ClientTimeout(total=self.resolve_timeout)
        )
        
        self.playwright = await async_playwright().start()
        self.browser = await self.playwright.chromium.launch(headless=self.headless)
        self.context = await self.browser.new_context(
            user_agent="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36"
        )
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit - close browser"""
        if self.session:
            await self.session.close()
        if self.context:
            await self.context.close()
        if self.browser:
            await self.browser.close()
        if self.playwright:
            await self.playwright.stop()
    
    @async_retry(max_retries=3, delay=2, backoff=2)
    async def _resolve_with_aiohttp(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using aiohttp (fast method)"""
        logger.debug(f"Trying aiohttp for Google News URL: {google_news_url}")
        
        try:
            async with self.session.get(google_news_url, allow_redirects=True) as response:
                final_url = str(response.url)
                
                # Check if we got redirected to a real article
                if 'news.google.com' not in final_url:
                    logger.debug(f"aiohttp successfully resolved: {google_news_url} -> {final_url}")
                    return final_url
                else:
                    logger.debug(f"aiohttp still on Google News: {final_url}")
                    return None
        except Exception as e:
            logger.debug(f"aiohttp error: {e}")
            return None
    
    @async_retry(max_retries=2, delay=3, backoff=2)
    async def _resolve_with_playwright(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using Playwright Async API (reliable method)"""
        if not self.context:
            raise Exception("Browser context not available. Use as async context manager.")

        page = await self.context.new_page()
        try:
            logger.debug(f"Trying Playwright for Google News URL: {google_news_url}")
            await page.goto(google_news_url, timeout=self.resolve_timeout * 1000)

            # Wait for JS redirects to complete (reduced timeout)
            await page.wait_for_timeout(3000)  # 3 seconds instead of 5

            # Get the final URL after redirects
            final_url = page.url

            # Check if we got redirected to a real article
            if 'news.google.com' not in final_url:
                logger.debug(f"Playwright successfully resolved: {google_news_url} -> {final_url}")
                return final_url
            else:
                logger.warning(f"Playwright still on Google News after redirect: {final_url}")
                # Try to extract the actual URL from the page content
                try:
                    # Look for meta refresh or other redirect indicators
                    meta_refresh = await page.query_selector('meta[http-equiv="refresh"]')
                    if meta_refresh:
                        content = await meta_refresh.get_attribute('content')
                        if content and 'url=' in content:
                            redirect_url = content.split('url=')[1]
                            if 'news.google.com' not in redirect_url:
                                logger.debug(f"Found meta refresh redirect: {redirect_url}")
                                return redirect_url
                    
                    # Look for canonical link
                    canonical = await page.query_selector('link[rel="canonical"]')
                    if canonical:
                        canonical_url = await canonical.get_attribute('href')
                        if canonical_url and 'news.google.com' not in canonical_url:
                            logger.debug(f"Found canonical URL: {canonical_url}")
                            return canonical_url
                            
                except Exception as e:
                    logger.debug(f"Error extracting redirect URL: {e}")
                
                return None

        except Exception as e:
            logger.warning(f"Error resolving Google News URL with Playwright {google_news_url}: {e}")
            return None
        finally:
            await page.close()
    
    async def resolve_url(self, google_news_url: str) -> Optional[str]:
        """Resolve a single Google News URL to the actual article URL"""
        # Step 1: Try aiohttp first (fast)
        result = await self._resolve_with_aiohttp(google_news_url)
        if result:
            return result
        
        # Step 2: Fall back to Playwright (slower but more reliable)
        if self.context:
            return await self._resolve_with_playwright(google_news_url)
        else:
            # If not using context manager, create browser for single use
            try:
                playwright = await async_playwright().start()
                browser = await playwright.chromium.launch(headless=self.headless)
                context = await browser.new_context(
                    user_agent="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36"
                )
                page = await context.new_page()
                
                try:
                    logger.debug(f"Trying Playwright for Google News URL: {google_news_url}")
                    await page.goto(google_news_url)
                    await page.wait_for_timeout(5000)
                    final_url = page.url
                    
                    if 'news.google.com' not in final_url:
                        logger.debug(f"Playwright successfully resolved: {google_news_url} -> {final_url}")
                        return final_url
                    else:
                        logger.warning(f"Playwright still on Google News after redirect: {final_url}")
                        # Try to extract the actual URL from the page content
                        try:
                            # Look for meta refresh or other redirect indicators
                            meta_refresh = await page.query_selector('meta[http-equiv="refresh"]')
                            if meta_refresh:
                                content = await meta_refresh.get_attribute('content')
                                if content and 'url=' in content:
                                    redirect_url = content.split('url=')[1]
                                    if 'news.google.com' not in redirect_url:
                                        logger.debug(f"Found meta refresh redirect: {redirect_url}")
                                        return redirect_url
                            
                            # Look for canonical link
                            canonical = await page.query_selector('link[rel="canonical"]')
                            if canonical:
                                canonical_url = await canonical.get_attribute('href')
                                if canonical_url and 'news.google.com' not in canonical_url:
                                    logger.debug(f"Found canonical URL: {canonical_url}")
                                    return canonical_url
                                    
                        except Exception as e:
                            logger.debug(f"Error extracting redirect URL: {e}")
                        
                        return None
                        
                except Exception as e:
                    logger.warning(f"Error resolving Google News URL with Playwright {google_news_url}: {e}")
                    return None
                finally:
                    await browser.close()
                    await playwright.stop()
                    
            except Exception as e:
                logger.warning(f"Error creating browser for Google News URL {google_news_url}: {e}")
                return None
    
    async def resolve_urls(self, google_news_urls: List[str]) -> List[Optional[str]]:
        """Resolve multiple Google News URLs with rate limiting"""
        resolved_urls = []
        
        for i, url in enumerate(google_news_urls):
            logger.info(f"[{i+1}/{len(google_news_urls)}] Resolving: {url[:100]}...")
            
            resolved_url = await self.resolve_url(url)
            resolved_urls.append(resolved_url)
            
            # Be polite — add random delay between requests
            if i < len(google_news_urls) - 1:  # Don't delay after last URL
                delay = random.uniform(1.5, 3.5)
                logger.debug(f"Waiting {delay:.2f}s before next request...")
                await asyncio.sleep(delay)
        
        return resolved_urls

# Convenience function for single URL resolution
async def resolve_google_news_url_async(google_news_url: str) -> Optional[str]:
    """Resolve a single Google News URL using async approach"""
    resolver = AsyncGoogleNewsURLResolver()
    return await resolver.resolve_url(google_news_url)

# Convenience function for multiple URL resolution (optimized)
async def resolve_google_news_urls_async(google_news_urls: List[str]) -> List[Optional[str]]:
    """Resolve multiple Google News URLs with optimized browser usage"""
    async with AsyncGoogleNewsURLResolver() as resolver:
        return await resolver.resolve_urls(google_news_urls)

# Convenience function for batch resolution with context manager
async def crawl_article_links_async(google_news_urls: List[str]) -> dict:
    """Resolve multiple Google News URLs and return mapping of original -> resolved URLs"""
    resolved = {}
    
    async with AsyncGoogleNewsURLResolver() as resolver:
        for i, url in enumerate(google_news_urls):
            logger.info(f"[{i+1}/{len(google_news_urls)}] Resolving: {url[:100]}...")
            real_url = await resolver.resolve_url(url)
            resolved[url] = real_url
            
            # Be polite — add random delay
            if i < len(google_news_urls) - 1:
                delay = random.uniform(1.5, 3.5)
                logger.debug(f"Waiting {delay:.2f}s before next request...")
                await asyncio.sleep(delay)
    
    return resolved
