"""
Direct Scrapy-Playwright Crawler for Google News URLs
====================================================

A simplified, direct implementation using scrapy-playwright that avoids
event loop conflicts and provides clean integration.
"""

import scrapy
from scrapy_playwright.page import PageMethod
from scrapy.http import Response
import logging
import time
from typing import Dict, List, Optional, Any
from urllib.parse import urlparse
from datetime import datetime
import trafilatura
from bs4 import BeautifulSoup
import json
import os

logger = logging.getLogger(__name__)


class GoogleNewsScrapyPlaywrightSpider(scrapy.Spider):
    """Scrapy-Playwright spider for Google News URLs"""
    
    name = 'google_news_scrapy_playwright'
    
    def __init__(self, urls=None, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self.urls = urls or []
        self.results = []
        self.stats = {
            'urls_processed': 0,
            'successful_extractions': 0,
            'failed_extractions': 0,
            'start_time': time.time()
        }
    
    def start_requests(self):
        """Generate initial requests with enhanced timeout handling"""
        for url in self.urls:
            yield scrapy.Request(
                url=url,
                callback=self.parse,
                meta={
                    'playwright': True,
                    'playwright_include_page': True,
                    'playwright_page_coroutines': [
                        PageMethod('wait_for_load_state', state='domcontentloaded'),
                        PageMethod('wait_for_timeout', timeout=2000),
                    ],
                    'playwright_page_goto_kwargs': {
                        'timeout': 60000,  # 60 seconds timeout
                        'wait_until': 'domcontentloaded'  # Don't wait for all resources
                    }
                }
            )
    
    async def parse(self, response: Response):
        """Parse the response using Playwright page with enhanced error handling"""
        self.stats['urls_processed'] += 1
        
        try:
            page = response.meta['playwright_page']
            
            # Check if we have a valid page (not a timeout error)
            if not page:
                logger.warning(f"⚠️ No page available for {response.url}, attempting fallback extraction")
                await self._fallback_extraction(response)
                return
            
            # Handle potential blocking patterns
            await self._handle_blocking_patterns(page)
            
            # Extract content using multiple methods
            content_data = await self._extract_content(page, response.url)
            
            if content_data['success']:
                self.stats['successful_extractions'] += 1
                logger.info(f"✅ Successfully extracted content from {response.url}")
                
                result = {
                    'url': response.url,
                    'title': content_data['title'],
                    'content': content_data['content'],
                    'extraction_method': content_data['method'],
                    'content_length': content_data['content_length'],
                    'extraction_time': content_data['extraction_time'],
                    'timestamp': datetime.now().isoformat(),
                    'success': True
                }
                
                self.results.append(result)
                yield result
            else:
                self.stats['failed_extractions'] += 1
                logger.warning(f"❌ Failed to extract content from {response.url}: {content_data.get('error', 'Unknown error')}")
                
                # Try fallback extraction
                fallback_result = await self._fallback_extraction(response)
                if fallback_result:
                    yield fallback_result
                else:
                    result = {
                        'url': response.url,
                        'error': content_data.get('error', 'Unknown error'),
                        'success': False,
                        'timestamp': datetime.now().isoformat()
                    }
                    
                    self.results.append(result)
                    yield result
        
        except Exception as e:
            logger.error(f"❌ Error parsing {response.url}: {e}")
            self.stats['failed_extractions'] += 1
            
            # Try fallback extraction even on errors
            try:
                fallback_result = await self._fallback_extraction(response)
                if fallback_result:
                    yield fallback_result
                    return
            except Exception as fallback_error:
                logger.debug(f"Fallback extraction also failed: {fallback_error}")
            
            result = {
                'url': response.url,
                'error': str(e),
                'success': False,
                'timestamp': datetime.now().isoformat()
            }
            
            self.results.append(result)
            yield result
    
    async def _handle_blocking_patterns(self, page):
        """Handle common blocking patterns and challenges"""
        try:
            # Check for Cloudflare challenge
            content = await page.content()
            if 'cloudflare' in content.lower() or 'checking your browser' in content.lower():
                logger.info("🛡️ Cloudflare challenge detected, waiting for auto-resolution...")
                await page.wait_for_timeout(5000)
            
            # Check for reCAPTCHA
            if 'recaptcha' in content.lower():
                logger.info("🤖 reCAPTCHA detected, waiting...")
                await page.wait_for_timeout(3000)
            
            # Check for rate limiting
            if 'rate limit' in content.lower() or 'too many requests' in content.lower():
                logger.warning("⏰ Rate limiting detected, waiting...")
                await page.wait_for_timeout(10000)
                
        except Exception as e:
            logger.debug(f"Blocking pattern handling error: {e}")
    
    async def _extract_content(self, page, url: str) -> Dict[str, Any]:
        """Extract content from the page using multiple methods"""
        start_time = time.time()
        
        try:
            # Get page content
            html_content = await page.content()
            
            # Method 1: Try Trafilatura first (best for news content)
            try:
                extracted = trafilatura.extract(html_content, include_comments=False, include_tables=True)
                if extracted and len(extracted.strip()) > 100:
                    title = await self._extract_title(page)
                    return {
                        'success': True,
                        'content': extracted.strip(),
                        'title': title,
                        'method': 'trafilatura',
                        'content_length': len(extracted.strip()),
                        'extraction_time': time.time() - start_time
                    }
            except Exception as e:
                logger.debug(f"Trafilatura extraction failed: {e}")
            
            # Method 2: Fallback to BeautifulSoup
            try:
                soup = BeautifulSoup(html_content, 'html.parser')
                
                # Remove script and style elements
                for script in soup(["script", "style", "nav", "header", "footer"]):
                    script.decompose()
                
                # Try to find main content
                content_selectors = [
                    'article',
                    '[role="main"]',
                    '.content',
                    '.article-content',
                    '.post-content',
                    '.entry-content',
                    'main',
                    '.main-content'
                ]
                
                content_text = None
                for selector in content_selectors:
                    element = soup.select_one(selector)
                    if element:
                        content_text = element.get_text(separator=' ', strip=True)
                        if len(content_text) > 100:
                            break
                
                # If no specific content found, use body
                if not content_text or len(content_text) < 100:
                    body = soup.find('body')
                    if body:
                        content_text = body.get_text(separator=' ', strip=True)
                
                if content_text and len(content_text.strip()) > 100:
                    title = await self._extract_title(page)
                    return {
                        'success': True,
                        'content': content_text.strip(),
                        'title': title,
                        'method': 'beautifulsoup',
                        'content_length': len(content_text.strip()),
                        'extraction_time': time.time() - start_time
                    }
                
            except Exception as e:
                logger.debug(f"BeautifulSoup extraction failed: {e}")
            
            # Method 3: Last resort - get all text
            try:
                all_text = await page.inner_text('body')
                if all_text and len(all_text.strip()) > 100:
                    title = await self._extract_title(page)
                    return {
                        'success': True,
                        'content': all_text.strip(),
                        'title': title,
                        'method': 'inner_text',
                        'content_length': len(all_text.strip()),
                        'extraction_time': time.time() - start_time
                    }
            except Exception as e:
                logger.debug(f"Inner text extraction failed: {e}")
            
            return {
                'success': False,
                'error': 'No content could be extracted',
                'extraction_time': time.time() - start_time
            }
            
        except Exception as e:
            logger.error(f"❌ Content extraction error: {e}")
            return {
                'success': False,
                'error': str(e),
                'extraction_time': time.time() - start_time
            }
    
    async def _extract_title(self, page) -> Optional[str]:
        """Extract page title"""
        try:
            title = await page.title()
            if title and len(title.strip()) > 0:
                return title.strip()
            
            # Try to get title from h1
            h1_element = await page.query_selector('h1')
            if h1_element:
                h1_text = await h1_element.inner_text()
                if h1_text and len(h1_text.strip()) > 0:
                    return h1_text.strip()
            
            return None
            
        except Exception as e:
            logger.debug(f"Title extraction error: {e}")
            return None
    
    async def _fallback_extraction(self, response: Response) -> Optional[Dict[str, Any]]:
        """Fallback extraction when Playwright fails"""
        try:
            logger.info(f"🔄 Attempting fallback extraction for {response.url}")
            
            # Use Scrapy's response content
            html_content = response.text
            
            if not html_content or len(html_content.strip()) < 100:
                logger.warning(f"⚠️ Insufficient HTML content for fallback extraction")
                return None
            
            # Try Trafilatura first
            try:
                extracted = trafilatura.extract(html_content, include_comments=False, include_tables=True)
                if extracted and len(extracted.strip()) > 100:
                    title = self._extract_title_from_html(html_content)
                    return {
                        'url': response.url,
                        'title': title,
                        'content': extracted.strip(),
                        'extraction_method': 'trafilatura_fallback',
                        'content_length': len(extracted.strip()),
                        'extraction_time': 0,
                        'timestamp': datetime.now().isoformat(),
                        'success': True
                    }
            except Exception as e:
                logger.debug(f"Trafilatura fallback failed: {e}")
            
            # Try BeautifulSoup fallback
            try:
                soup = BeautifulSoup(html_content, 'html.parser')
                
                # Remove script and style elements
                for script in soup(["script", "style", "nav", "header", "footer"]):
                    script.decompose()
                
                # Try to find main content
                content_selectors = [
                    'article',
                    '[role="main"]',
                    '.content',
                    '.article-content',
                    '.post-content',
                    '.entry-content',
                    'main',
                    '.main-content'
                ]
                
                content_text = None
                for selector in content_selectors:
                    element = soup.select_one(selector)
                    if element:
                        content_text = element.get_text(separator=' ', strip=True)
                        if len(content_text) > 100:
                            break
                
                # If no specific content found, use body
                if not content_text or len(content_text) < 100:
                    body = soup.find('body')
                    if body:
                        content_text = body.get_text(separator=' ', strip=True)
                
                if content_text and len(content_text.strip()) > 100:
                    title = self._extract_title_from_html(html_content)
                    return {
                        'url': response.url,
                        'title': title,
                        'content': content_text.strip(),
                        'extraction_method': 'beautifulsoup_fallback',
                        'content_length': len(content_text.strip()),
                        'extraction_time': 0,
                        'timestamp': datetime.now().isoformat(),
                        'success': True
                    }
                
            except Exception as e:
                logger.debug(f"BeautifulSoup fallback failed: {e}")
            
            logger.warning(f"⚠️ All fallback extraction methods failed for {response.url}")
            return None
            
        except Exception as e:
            logger.error(f"❌ Fallback extraction error: {e}")
            return None
    
    def _extract_title_from_html(self, html_content: str) -> Optional[str]:
        """Extract title from HTML content"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Try title tag first
            title_tag = soup.find('title')
            if title_tag and title_tag.get_text().strip():
                return title_tag.get_text().strip()
            
            # Try h1 tag
            h1_tag = soup.find('h1')
            if h1_tag and h1_tag.get_text().strip():
                return h1_tag.get_text().strip()
            
            # Try meta title
            meta_title = soup.find('meta', {'property': 'og:title'})
            if meta_title and meta_title.get('content'):
                return meta_title.get('content').strip()
            
            return None
            
        except Exception as e:
            logger.debug(f"Title extraction from HTML failed: {e}")
            return None
    
    def closed(self, reason):
        """Called when spider is closed"""
        total_time = time.time() - self.stats['start_time']
        success_rate = (self.stats['successful_extractions'] / self.stats['urls_processed'] * 100) if self.stats['urls_processed'] > 0 else 0
        
        logger.info(f"📊 Spider closed: {reason}")
        logger.info(f"📊 URLs processed: {self.stats['urls_processed']}")
        logger.info(f"📊 Successful extractions: {self.stats['successful_extractions']}")
        logger.info(f"📊 Failed extractions: {self.stats['failed_extractions']}")
        logger.info(f"📊 Success rate: {success_rate:.1f}%")
        logger.info(f"📊 Total time: {total_time:.2f}s")
        
        # Save results to file
        self._save_results()
    
    def _save_results(self):
        """Save results to JSON file"""
        try:
            results_data = {
                'timestamp': datetime.now().isoformat(),
                'stats': self.stats,
                'results': self.results
            }
            
            with open('scrapy_playwright_results.json', 'w') as f:
                json.dump(results_data, f, indent=2)
            
            logger.info("📄 Results saved to scrapy_playwright_results.json")
        except Exception as e:
            logger.error(f"❌ Failed to save results: {e}")


def run_scrapy_playwright_crawler(urls: List[str]) -> List[Dict[str, Any]]:
    """
    Run the ScrapyPlaywrightCrawler with given URLs
    
    Args:
        urls: List of Google News URLs to crawl
        
    Returns:
        List of extraction results
    """
    from scrapy.crawler import CrawlerProcess
    from scrapy.utils.project import get_project_settings
    
    # Scrapy settings for Playwright integration with enhanced timeout handling
    settings = {
        'DOWNLOAD_HANDLERS': {
            "http": "scrapy_playwright.handler.ScrapyPlaywrightDownloadHandler",
            "https": "scrapy_playwright.handler.ScrapyPlaywrightDownloadHandler",
        },
        'PLAYWRIGHT_BROWSER_TYPE': 'chromium',
        'PLAYWRIGHT_LAUNCH_OPTIONS': {
            'headless': True,
            'args': [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-accelerated-2d-canvas',
                '--no-first-run',
                '--no-zygote',
                '--disable-gpu',
                '--disable-web-security',
                '--disable-features=VizDisplayCompositor',
                '--disable-blink-features=AutomationControlled',
                '--disable-background-timer-throttling',
                '--disable-backgrounding-occluded-windows',
                '--disable-renderer-backgrounding',
            ]
        },
        'PLAYWRIGHT_CONTEXTS': {
            'default': {
                'viewport': {'width': 1920, 'height': 1080},
                'user_agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'extra_http_headers': {
                    'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                    'Accept-Language': 'en-US,en;q=0.5',
                    'Accept-Encoding': 'gzip, deflate',
                    'DNT': '1',
                    'Connection': 'keep-alive',
                    'Upgrade-Insecure-Requests': '1',
                }
            }
        },
        'PLAYWRIGHT_PAGE_COROUTINES': [
            PageMethod('add_init_script', script="""
                // Remove webdriver property
                Object.defineProperty(navigator, 'webdriver', {
                    get: () => undefined,
                });
                
                // Mock plugins
                Object.defineProperty(navigator, 'plugins', {
                    get: () => [1, 2, 3, 4, 5],
                });
                
                // Mock languages
                Object.defineProperty(navigator, 'languages', {
                    get: () => ['en-US', 'en'],
                });
            """)
        ],
        'PLAYWRIGHT_DEFAULT_NAVIGATION_TIMEOUT': 60000,  # 60 seconds
        'PLAYWRIGHT_PAGE_GOTO_KWARGS': {
            'timeout': 60000,
            'wait_until': 'domcontentloaded'  # Don't wait for all resources
        },
        'DOWNLOAD_TIMEOUT': 90,  # 90 seconds total timeout
        'DOWNLOAD_DELAY': 2,  # 2 seconds delay between requests
        'RANDOMIZE_DOWNLOAD_DELAY': 0.5,  # Randomize delay by 50%
        'RETRY_TIMES': 2,  # Retry failed requests twice
        'RETRY_HTTP_CODES': [500, 502, 503, 504, 522, 524, 408, 429],
        'LOG_LEVEL': 'INFO',
        'ROBOTSTXT_OBEY': False,
    }
    
    # Create and run crawler
    process = CrawlerProcess(settings)
    process.crawl(GoogleNewsScrapyPlaywrightSpider, urls=urls)
    
    # Start the crawler (blocking call)
    process.start()
    
    # Load results from file
    try:
        with open('scrapy_playwright_results.json', 'r') as f:
            results_data = json.load(f)
            return results_data.get('results', [])
    except FileNotFoundError:
        logger.warning("No results file found")
        return []


# Test function
def test_scrapy_playwright_crawler():
    """Test the ScrapyPlaywrightCrawler with sample Google News URLs"""
    
    # Sample Google News URLs for testing
    test_urls = [
        "https://news.google.com/articles/CBMiK2h0dHBzOi8vd3d3LmxlZmlnYXJvLmZyL2FjdHVhbGl0ZXMvMjAyNS8wOS8yMy9wb3J0LWRlLXBsYWlzYW5jZS1kZS1wb250cmlldXgtZXQtZXQtc2EtdGVycmFpbi1kZS1wbGFpcy1kZXMtY290ZXMtZGFybW9yLWFydGljbGUtMTE4OTQ0MDEuaHRtbNIBAA?hl=fr&gl=FR&ceid=FR%3Afr"
    ]
    
    print("🎭 Testing ScrapyPlaywrightCrawler...")
    
    results = run_scrapy_playwright_crawler(test_urls)
    
    print(f"📊 Results: {len(results)} items extracted")
    
    for i, result in enumerate(results):
        if result.get('success', False):
            print(f"✅ Result {i+1}: {result.get('title', 'No title')[:50]}...")
            print(f"   📝 Content length: {result.get('content_length', 0)} characters")
            print(f"   🔧 Method: {result.get('extraction_method', 'unknown')}")
            
            # Show content preview
            content = result.get('content', '')
            if content:
                preview = content[:200] + "..." if len(content) > 200 else content
                print(f"   📄 Content preview: {preview}")
        else:
            print(f"❌ Result {i+1}: Failed - {result.get('error', 'Unknown error')}")
    
    print("🎉 ScrapyPlaywrightCrawler test completed!")


if __name__ == "__main__":
    test_scrapy_playwright_crawler()
