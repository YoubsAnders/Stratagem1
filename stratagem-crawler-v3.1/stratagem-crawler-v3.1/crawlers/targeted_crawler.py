"""
Targeted Crawler for Google News RSS URLs
This module provides a targeted crawler that:
1. Takes URLs from Google News RSS feeds
2. Uses existing crawler infrastructure to extract content
3. Applies NLP analysis to the extracted content
4. Returns structured results
"""

import logging
from typing import List, Dict, Optional
from dataclasses import dataclass
from datetime import datetime
import asyncio
from urllib.parse import urlparse

from crawlers.stealth.stealth_scrapy_crawler import StealthScrapyCrawler
from crawlers.stealth.stealth_web_crawler import StealthWebCrawler
from crawlers.stealth.stealth_playwright_crawler import StealthPlaywrightCrawler
from core.models import Source, Keyword, TargetedCrawlResult
from utils.anti_ban import AntiBanManager

logger = logging.getLogger(__name__)


# TargetedCrawlResult is now imported from core.models


class TargetedCrawler:
    """Enhanced targeted crawler for specific URLs from Google News RSS"""
    
    def __init__(self, crawler_config, anti_ban_manager: AntiBanManager, use_nlp_api: bool = True, max_concurrent: int = 5, memory_optimizer=None):
        """Initialize targeted crawler with dedicated crawler instances"""
        self.crawler_config = crawler_config
        self.anti_ban_manager = anti_ban_manager
        self.use_nlp_api = use_nlp_api
        self.max_concurrent = max_concurrent
        self.memory_optimizer = memory_optimizer
        
        # Initialize sophisticated stealth crawlers (Scrapy first, then Web, then Playwright)
        self.scrapy_crawler = StealthScrapyCrawler(crawler_config, anti_ban_manager)
        self.web_crawler = StealthWebCrawler(crawler_config, anti_ban_manager)
        self.playwright_crawler = StealthPlaywrightCrawler(crawler_config, anti_ban_manager)
        
        logger.info("TargetedCrawler initialized with ScrapyCrawler (primary), WebCrawler, and PlaywrightCrawler")
        
        # Initialize URL resolver for Google News URLs
        from crawlers.news_sources.google_news_resolver_async import AsyncGoogleNewsURLResolver
        self.url_resolver = AsyncGoogleNewsURLResolver()

    async def __aenter__(self):
        """Async context manager entry"""
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit"""
        pass

    async def crawl_urls(self, urls: List[str], keywords: Optional[List] = None, url_context: Optional[Dict[str, Dict]] = None) -> List[TargetedCrawlResult]:
        """
        Crawl multiple URLs in parallel using dedicated crawler classes
        """
        if not urls:
            logger.warning("No URLs provided for crawling")
            return []

        logger.info(f"🎯 Starting parallel crawl of {len(urls)} URLs")
        logger.debug(f"🔍 DEBUG: URLs to crawl: {urls}")
        
        # Create semaphore to limit concurrent crawls
        semaphore = asyncio.Semaphore(self.max_concurrent)
        
        async def crawl_single_url(url: str) -> Optional[TargetedCrawlResult]:
            """Crawl a single URL with semaphore control"""
            async with semaphore:
                try:
                    # Validate and potentially resolve the URL first
                    validated_url = await self._validate_and_resolve_url(url)
                    if not validated_url:
                        logger.warning(f"⚠️ Invalid or unresolvable URL: {url[:50]}...")
                        return TargetedCrawlResult(
                            url=url,
                            title="",
                            content="",
                            published_at=datetime.now(),
                            source="",
                            language="",
                            relevance_score=0.0,
                            crawl_success=False,
                            error_message="Invalid or unresolvable URL"
                        )
                    
                    # Use the validated/resolved URL for crawling
                    crawl_url = validated_url if validated_url != url else url
                    
                    # Debug logging for URL resolution
                    logger.info(f"🔍 URL Resolution Debug:")
                    logger.info(f"   Original URL: {url}")
                    logger.info(f"   Resolved URL: {crawl_url}")
                    logger.info(f"   Is domain root: {self._is_domain_root_url(crawl_url)}")
                    
                    # Check if this is a domain root URL (no article path) - skip crawling
                    if self._is_domain_root_url(crawl_url):
                        logger.warning(f"🚫 Skipping domain root URL (no article path): {crawl_url}")
                        
                        # Try to use RSS content as fallback if available
                        rss_content = ""
                        rss_title = ""
                        logger.debug(f"🔍 DEBUG: Checking RSS fallback for domain root URL: {url}")
                        logger.debug(f"🔍 DEBUG: url_context keys: {list(url_context.keys()) if url_context else 'None'}")
                        if url_context and url in url_context:
                            context = url_context[url]
                            canonical_rss_data = context.get('canonical_rss_data')
                            logger.debug(f"🔍 DEBUG: Found context for {url}, canonical_rss_data: {canonical_rss_data is not None}")
                            if canonical_rss_data:
                                rss_title = canonical_rss_data.get('title', '')
                                rss_summary = canonical_rss_data.get('summary', '')
                                logger.debug(f"🔍 DEBUG: RSS title: {rss_title[:50]}..., summary length: {len(rss_summary)}")
                                
                                # Use title as fallback if summary is empty
                                if not rss_summary and rss_title:
                                    rss_summary = rss_title
                                    logger.debug(f"🔍 DEBUG: Using title as summary fallback")
                                
                                if rss_summary:
                                    rss_content = f"Title: {rss_title}\n\nSummary: {rss_summary}\n\nSource: {canonical_rss_data.get('source', '')}\nPublished: {canonical_rss_data.get('published', '')}"
                                    logger.info(f"✅ Using RSS content as fallback for domain root: {len(rss_content)} chars")
                                else:
                                    logger.warning(f"⚠️ Both RSS title and summary are empty for domain root: {url}")
                            else:
                                logger.warning(f"⚠️ No canonical_rss_data found for domain root: {url}")
                        else:
                            logger.warning(f"⚠️ No url_context or URL not found in context for domain root: {url}")
                        
                        return TargetedCrawlResult(
                            url=url,
                            title=rss_title or "RSS Content",
                            content=rss_content,
                            published_at=datetime.now(),
                            source=urlparse(url).netloc,
                            language="",
                            relevance_score=0.0,
                            crawl_success=bool(rss_content),  # Success if we have RSS content
                            error_message="Domain root URL - using RSS content" if rss_content else "Domain root URL - no RSS content available"
                        )
                    
                    # Try Scrapy first (most efficient, best success rate)
                    logger.debug(f"🕷️ Trying Scrapy first for optimal performance: {url}")
                    logger.debug(f"🔍 DEBUG: crawl_url = {crawl_url}")
                    result = await self._crawl_with_scrapy(crawl_url, keywords or [])
                    if result and result.crawl_success:
                        # Ensure we save the original URL (what user sees)
                        result.url = url
                        logger.debug(f"✅ Scrapy success for: {url}")
                        return result
                    
                    # Enhanced fallback logic - check why Scrapy failed
                    if result and result.error_message:
                        logger.info(f"🔄 Scrapy failed for {url} ({result.error_message}) - trying web crawler fallback...")
                    else:
                        logger.info(f"🔄 Scrapy failed for {url} - trying web crawler fallback...")
                    
                    # Fallback to web crawler (faster but lower quality)
                    logger.debug(f"🌐 Fallback to web crawler for: {url}")
                    result = await self._crawl_with_web(crawl_url, keywords or [])
                    if result and result.crawl_success:
                        # Ensure we save the original URL (what user sees)
                        result.url = url
                        logger.debug(f"✅ Web crawler success for: {url}")
                        return result
                    
                    # Final fallback to Playwright (handles JavaScript/anti-bot measures)
                    if result and result.error_message:
                        logger.info(f"🔄 Web crawler failed for {url} ({result.error_message}) - trying Playwright fallback...")
                    else:
                        logger.info(f"🔄 Web crawler failed for {url} - trying Playwright fallback...")
                    
                    logger.debug(f"🎭 Final fallback to Playwright for: {url}")
                    result = await self._crawl_with_playwright(crawl_url, keywords or [])
                    if result:
                        # Ensure we save the original URL (what user sees)
                        result.url = url
                    return result
                    
                except Exception as e:
                    logger.error(f"❌ Error crawling {url}: {e}")
                    return TargetedCrawlResult(
                        url=url,
                        title="",
                        content="",
                        published_at=datetime.now(),
                        source="",
                        language="",
                        relevance_score=0.0,
                        crawl_success=False,
                        error_message=str(e)
                    )
        
        # Execute all crawls in parallel
        tasks = [crawl_single_url(url) for url in urls]
        results = await asyncio.gather(*tasks, return_exceptions=True)
        
        # Filter out None results and exceptions
        valid_results = []
        for result in results:
            if isinstance(result, TargetedCrawlResult):
                valid_results.append(result)
            elif isinstance(result, Exception):
                logger.error(f"Crawl task exception: {result}")
        
        successful_crawls = len([r for r in valid_results if r.crawl_success])
        logger.info(f"✅ Parallel crawl completed: {successful_crawls}/{len(urls)} successful")
        
        return valid_results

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

    async def _validate_and_resolve_url(self, url: str) -> Optional[str]:
        """
        Validate and potentially resolve URLs, especially Google News encoded URLs.
        
        Args:
            url: The URL to validate/resolve
            
        Returns:
            Valid URL for crawling, or None if invalid/unresolvable
        """
        try:
            # Check if it's a proper HTTP URL
            if url.startswith(('http://', 'https://')):
                return url
            
            # Check if it looks like a Google News encoded URL
            if len(url) > 50 and not url.startswith('http') and '.' not in url[:20]:
                logger.debug(f"🔗 Detected Google News encoded URL, attempting resolution: {url[:50]}...")
                
                # Construct the full Google News URL for resolution
                google_news_url = f"https://news.google.com/rss/articles/{url}"
                
                # Use the URL resolver with context manager
                async with self.url_resolver:
                    resolved_url = await self.url_resolver.resolve_url(google_news_url)
                    
                    if resolved_url and resolved_url != google_news_url:
                        # Check if the resolved URL is valid
                        if resolved_url.startswith(('http://', 'https://')) and 'news.google.com' not in resolved_url:
                            logger.debug(f"✅ Successfully resolved Google News URL: {url[:30]}... -> {resolved_url}")
                            return resolved_url
                        else:
                            logger.debug(f"⚠️ Resolution returned invalid URL: {resolved_url}")
                    else:
                        logger.debug(f"❌ Failed to resolve Google News URL: {url[:30]}...")
                
                # If resolution failed, return None to indicate failure
                logger.warning(f"❌ URL resolution failed, returning None instead of Google News URL")
                return None
            
            # If it's not a recognizable URL format, return None
            logger.warning(f"❌ Unrecognized URL format: {url[:50]}...")
            return None
            
        except Exception as e:
            logger.error(f"❌ Error validating/resolving URL {url[:30]}...: {e}")
            return None

    async def _crawl_with_scrapy(self, url: str, keywords: List) -> Optional[TargetedCrawlResult]:
        """Crawl URL using the sophisticated StealthScrapyCrawler"""
        try:
            logger.debug(f"🕷️ Trying StealthScrapyCrawler for: {url}")
            
            # Use the stealth Scrapy crawler directly
            result = await self.scrapy_crawler.crawl_url(url, keywords)
            return result
                    
        except Exception as e:
            logger.error(f"❌ StealthScrapyCrawler error for {url}: {e}")
            return None

    async def _crawl_with_web(self, url: str, keywords: List) -> Optional[TargetedCrawlResult]:
        """Crawl URL using the sophisticated StealthWebCrawler"""
        try:
            logger.debug(f"🌐 Trying StealthWebCrawler for: {url}")
            
            # Use the stealth web crawler directly without nested context manager
            # The session will be managed per request to avoid parallel conflicts
            result = await self.web_crawler.crawl_url(url, keywords)
            return result
                    
        except Exception as e:
            logger.error(f"❌ StealthWebCrawler error for {url}: {e}")
            return None

    async def _crawl_with_playwright(self, url: str, keywords: List) -> Optional[TargetedCrawlResult]:
        """Crawl URL using the sophisticated StealthPlaywrightCrawler"""
        try:
            logger.debug(f"🎭 Trying StealthPlaywrightCrawler for: {url}")
            
            # Use the stealth Playwright crawler directly
            async with self.playwright_crawler:
                result = await self.playwright_crawler.crawl_url(url, keywords)
                return result
                    
        except Exception as e:
            logger.error(f"❌ StealthPlaywrightCrawler error for {url}: {e}")
            return None

    def get_stats(self) -> Dict[str, any]:
        """Get crawler statistics"""
        web_stats = self.web_crawler.get_stats() if hasattr(self.web_crawler, 'get_stats') else {}
        playwright_stats = self.playwright_crawler.get_stats() if hasattr(self.playwright_crawler, 'get_stats') else {}
        
        return {
            'web_crawler_stats': web_stats,
            'playwright_crawler_stats': playwright_stats
        }


if __name__ == "__main__":
    import asyncio
    from core.config import Config
    from utils.anti_ban import AntiBanManager
    
    async def test_targeted_crawler():
        """Test the targeted crawler"""
        
        # Load configuration
        config = Config.from_yaml("config.yaml")
        
        # Initialize anti-ban manager
        anti_ban_manager = AntiBanManager(config)
        
        # Create targeted crawler
        crawler = TargetedCrawler(
            crawler_config=config.crawler,
            anti_ban_manager=anti_ban_manager,
            max_concurrent=3
        )
        
        # Test URLs
        test_urls = [
            "https://www.cameroon-tribune.cm/article.html/62845/fr.html/cameroun-port-de-douala-le-trafic-portuaire-en-hausse",
            "https://www.investiraucameroun.com/economie/1234-port-douala-trafic",
        ]
        
        print("Testing Targeted Crawler")
        print("=" * 50)
        print(f"Testing {len(test_urls)} URLs")
        
        # Crawl URLs
        results = await crawler.crawl_urls(test_urls)
        
        print(f"\nResults: {len(results)} crawled")
        for i, result in enumerate(results, 1):
            print(f"\n{i}. {result.url}")
            print(f"   Success: {result.crawl_success}")
            print(f"   Title: {result.title[:100]}...")
            print(f"   Content: {len(result.content)} characters")
            if not result.crawl_success:
                print(f"   Error: {result.error_message}")
        
        # Show stats
        stats = crawler.get_stats()
        print(f"\nCrawler Statistics:")
        for key, value in stats.items():
            print(f"  {key}: {value}")
    
    # Run the test
    asyncio.run(test_targeted_crawler())
