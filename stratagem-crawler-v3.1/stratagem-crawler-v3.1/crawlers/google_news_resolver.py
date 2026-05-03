"""
Google News URL Resolver

This module resolves Google News redirect URLs to actual article URLs using a hybrid approach:
1. Try requests first (fast, lightweight)
2. Fall back to Playwright if requests doesn't resolve to real article URL
3. Includes retry logic, rate limiting, and optimized browser usage
"""

import logging
import requests
import random
import time
from typing import Optional, List
from playwright.sync_api import sync_playwright
from functools import wraps

logger = logging.getLogger(__name__)

def retry(max_retries=3, delay=2, backoff=2):
    """Retry decorator with exponential backoff"""
    def decorator(func):
        @wraps(func)
        def wrapper(*args, **kwargs):
            retries = 0
            current_delay = delay
            while retries < max_retries:
                try:
                    result = func(*args, **kwargs)
                    if result:  # if successful
                        return result
                except Exception as e:
                    logger.debug(f"Attempt {retries + 1} failed: {e}")

                retries += 1
                if retries < max_retries:
                    sleep_time = current_delay + random.uniform(0, 1)
                    logger.debug(f"Retrying in {sleep_time:.2f}s...")
                    time.sleep(sleep_time)
                    current_delay *= backoff
            return None
        return wrapper
    return decorator

class GoogleNewsURLResolver:
    """Resolves Google News URLs to actual article URLs using hybrid approach"""
    
    def __init__(self, headless: bool = True, timeout: int = 10000):
        self.headless = headless
        self.timeout = timeout
        self.session = requests.Session()
        self.session.headers.update({
            'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
        })
        self.browser = None
        self.context = None
    
    def __enter__(self):
        """Context manager entry - launch browser once"""
        self.playwright = sync_playwright().start()
        self.browser = self.playwright.chromium.launch(headless=self.headless)
        self.context = self.browser.new_context(
            user_agent="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36"
        )
        return self
    
    def __exit__(self, exc_type, exc_val, exc_tb):
        """Context manager exit - close browser"""
        if self.context:
            self.context.close()
        if self.browser:
            self.browser.close()
        if hasattr(self, 'playwright'):
            self.playwright.stop()
    
    @retry(max_retries=3, delay=2, backoff=2)
    def _resolve_with_requests(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using requests (fast method)"""
        logger.debug(f"Trying requests for Google News URL: {google_news_url}")
        response = self.session.get(google_news_url, allow_redirects=True, timeout=10)
        final_url = response.url
        
        # Check if we got redirected to a real article
        if 'news.google.com' not in final_url:
            logger.debug(f"Requests successfully resolved: {google_news_url} -> {final_url}")
            return final_url
        else:
            logger.debug(f"Requests still on Google News: {final_url}")
            return None
    
    @retry(max_retries=2, delay=3, backoff=2)
    def _resolve_with_playwright(self, google_news_url: str) -> Optional[str]:
        """Resolve URL using Playwright (reliable method)"""
        if not self.context:
            raise Exception("Browser context not available. Use as context manager.")

        page = self.context.new_page()
        try:
            logger.debug(f"Trying Playwright for Google News URL: {google_news_url}")
            page.goto(google_news_url)

            # Wait for JS redirects to complete
            page.wait_for_timeout(5000)  # 5 seconds

            # Get the final URL after redirects
            final_url = page.url

            # Check if we got redirected to a real article
            if 'news.google.com' not in final_url:
                logger.debug(f"Playwright successfully resolved: {google_news_url} -> {final_url}")
                return final_url
            else:
                logger.warning(f"Playwright still on Google News after redirect: {final_url}")
                return None

        except Exception as e:
            logger.warning(f"Error resolving Google News URL with Playwright {google_news_url}: {e}")
            return None
        finally:
            page.close()
    
    def resolve_url(self, google_news_url: str) -> Optional[str]:
        """Resolve a single Google News URL to the actual article URL"""
        # Step 1: Try requests first (fast)
        result = self._resolve_with_requests(google_news_url)
        if result:
            return result
        
        # Step 2: Fall back to Playwright (slower but more reliable)
        if self.context:
            return self._resolve_with_playwright(google_news_url)
        else:
            # If not using context manager, create browser for single use
            try:
                with sync_playwright() as p:
                    browser = p.chromium.launch(headless=self.headless)
                    context = browser.new_context(
                        user_agent="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36"
                    )
                    page = context.new_page()
                    
                    try:
                        logger.debug(f"Trying Playwright for Google News URL: {google_news_url}")
                        page.goto(google_news_url)
                        page.wait_for_timeout(5000)
                        final_url = page.url
                        
                        if 'news.google.com' not in final_url:
                            logger.debug(f"Playwright successfully resolved: {google_news_url} -> {final_url}")
                            return final_url
                        else:
                            logger.warning(f"Playwright still on Google News after redirect: {final_url}")
                            return None
                            
                    except Exception as e:
                        logger.warning(f"Error resolving Google News URL with Playwright {google_news_url}: {e}")
                        return None
                    finally:
                        browser.close()
                        
            except Exception as e:
                logger.warning(f"Error creating browser for Google News URL {google_news_url}: {e}")
                return None
    
    def resolve_urls(self, google_news_urls: List[str]) -> List[Optional[str]]:
        """Resolve multiple Google News URLs with rate limiting"""
        resolved_urls = []
        
        for i, url in enumerate(google_news_urls):
            logger.info(f"[{i+1}/{len(google_news_urls)}] Resolving: {url[:100]}...")
            
            resolved_url = self.resolve_url(url)
            resolved_urls.append(resolved_url)
            
            # Be polite — add random delay between requests
            if i < len(google_news_urls) - 1:  # Don't delay after last URL
                delay = random.uniform(1.5, 3.5)
                logger.debug(f"Waiting {delay:.2f}s before next request...")
                time.sleep(delay)
        
        return resolved_urls

# Convenience function for single URL resolution
def resolve_google_news_url(google_news_url: str) -> Optional[str]:
    """Resolve a single Google News URL"""
    resolver = GoogleNewsURLResolver()
    return resolver.resolve_url(google_news_url)

# Convenience function for multiple URL resolution (optimized)
def resolve_google_news_urls(google_news_urls: List[str]) -> List[Optional[str]]:
    """Resolve multiple Google News URLs with optimized browser usage"""
    with GoogleNewsURLResolver() as resolver:
        return resolver.resolve_urls(google_news_urls)

# Convenience function for batch resolution with context manager
def crawl_article_links(google_news_urls: List[str]) -> dict:
    """Resolve multiple Google News URLs and return mapping of original -> resolved URLs"""
    resolved = {}
    
    with GoogleNewsURLResolver() as resolver:
        for i, url in enumerate(google_news_urls):
            logger.info(f"[{i+1}/{len(google_news_urls)}] Resolving: {url[:100]}...")
            real_url = resolver.resolve_url(url)
            resolved[url] = real_url
            
            # Be polite — add random delay
            if i < len(google_news_urls) - 1:
                delay = random.uniform(1.5, 3.5)
                logger.debug(f"Waiting {delay:.2f}s before next request...")
                time.sleep(delay)
    
    return resolved
