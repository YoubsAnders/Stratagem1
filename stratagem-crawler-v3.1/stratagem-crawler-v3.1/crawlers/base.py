import asyncio
import aiohttp
import ssl
from abc import ABC, abstractmethod
from typing import List, Optional, Dict, Any, Union
from datetime import datetime
from urllib.parse import urlparse
import logging

from core.models import Source, CrawlResult, Keyword, SourceType, ContentType, SentimentType, CrawlStatus
from utils.anti_ban import AntiBanManager


logger = logging.getLogger(__name__)


class CrawlerError(Exception):
    """Custom exception for crawler errors"""
    pass


class BaseCrawler(ABC):
    def __init__(self, config: Any, anti_ban_manager: AntiBanManager):
        self.config = config
        self.anti_ban_manager = anti_ban_manager
        self.session: Optional[aiohttp.ClientSession] = None

    @abstractmethod
    def supports_source_type(self, source_type: SourceType) -> bool:
        """Check if this crawler supports the given source type"""
        pass

    async def __aenter__(self):
        timeout = aiohttp.ClientTimeout(total=self.config.crawler.request_timeout)
        # Create SSL context that doesn't verify certificates
        import ssl
        ssl_context = ssl.create_default_context()
        ssl_context.check_hostname = False
        ssl_context.verify_mode = ssl.CERT_NONE
        
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        self.session = aiohttp.ClientSession(timeout=timeout, connector=connector)
        return self

    async def __aexit__(self, exc_type, exc_val, exc_tb):
        if self.session:
            await self.session.close()

    async def crawl(self, source: Source, keywords: List[Keyword] = None) -> List[CrawlResult]:
        """Main crawl method"""
        try:
            logger.info(f"Starting crawl for source: {source.name} ({source.url})")
            
            # Check if domain is blocked
            domain = urlparse(source.url).netloc
            if self.anti_ban_manager.is_domain_blocked(domain):
                logger.warning(f"Domain {domain} is blocked, skipping")
                return []

            # Get anti-ban headers
            headers = await self.anti_ban_manager.prepare_request(domain, source.url)
            
            # Perform the actual crawling
            # Extract keyword phrases for backward compatibility with existing crawlers
            keyword_phrases = [kw.phrase for kw in keywords] if keywords else []
            results = await self._perform_crawl(source, headers, keyword_phrases)
            
            logger.info(f"Crawl completed for {source.name}: {len(results)} results")
            return results
            
        except Exception as e:
            logger.error(f"Crawl failed for {source.name}: {e}")
            return []

    @abstractmethod
    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Perform the actual crawling - to be implemented by subclasses"""
        pass

    async def _make_request(self, url: str, headers: Dict[str, str]) -> Optional[str]:
        """Make HTTP request with enhanced anti-ban measures"""
        logger.info(f"Making request to: {url}")
        logger.debug(f"Headers: {headers}")
        
        domain = urlparse(url).netloc
        
        # Check if domain is blocked
        if self.anti_ban_manager and self.anti_ban_manager.is_domain_blocked(domain):
            logger.warning(f"Domain {domain} is blocked, skipping...")
            return None
        
        # Get enhanced anti-ban measures
        if self.anti_ban_manager:
            headers, proxy = await self.anti_ban_manager.prepare_request(domain, url)
            await self.anti_ban_manager.delay_for_domain(domain)
        else:
            proxy = None
        
        for attempt in range(self.config.crawler.max_retries_per_request):
            try:
                logger.debug(f"Request attempt {attempt + 1} for {url}")
                
                # Configure session with enhanced settings
                timeout = aiohttp.ClientTimeout(total=self.config.crawler.request_timeout)
                
                # SSL context with more permissive settings
                ssl_context = ssl.create_default_context()
                ssl_context.check_hostname = False
                ssl_context.verify_mode = ssl.CERT_NONE
                
                connector = aiohttp.TCPConnector(
                    ssl=ssl_context,
                    limit=100,
                    limit_per_host=30,
                    ttl_dns_cache=300,
                    use_dns_cache=True
                )
                
                # Configure proxy if available
                proxy_url = None
                if proxy:
                    proxy_url = proxy
                    logger.debug(f"Using proxy: {proxy}")
                
                async with aiohttp.ClientSession(
                    timeout=timeout, 
                    connector=connector,
                    headers=headers
                ) as session:
                    async with session.get(url, proxy=proxy_url, allow_redirects=True) as response:
                        logger.debug(f"Response status: {response.status} for {url}")
                        logger.debug(f"Final URL after redirects: {response.url}")
                        
                        if response.status == 200:
                            content = await response.text()
                            logger.debug(f"Successfully fetched content, length: {len(content)}")
                            
                            # Record success
                            if self.anti_ban_manager:
                                await self.anti_ban_manager.handle_request_success(domain, proxy)
                            
                            return content
                        elif response.status == 404:
                            logger.warning(f"Page not found: {url}")
                            return None
                        elif response.status == 403:
                            logger.warning(f"Access forbidden: {url} - skipping retries, site actively blocks web crawler")
                            
                            # Handle 403 with enhanced anti-ban measures
                            if self.anti_ban_manager:
                                await self.anti_ban_manager.handle_request_failure(domain, proxy, 403)
                            
                            # Don't retry on 403 - site is actively blocking us, hybrid crawler should try Playwright
                            return None
                        elif response.status == 429:
                            logger.warning(f"Rate limited: {url}")
                            
                            # Handle 429 with enhanced anti-ban measures
                            if self.anti_ban_manager:
                                await self.anti_ban_manager.handle_request_failure(domain, proxy, 429)
                            
                            if attempt < self.config.crawler.max_retries_per_request - 1:
                                await asyncio.sleep(self.config.crawler.delay_between_requests * 5)
                                continue
                            return None
                        elif response.status == 503:
                            logger.warning(f"Service unavailable: {url}")
                            
                            # Handle 503 with enhanced anti-ban measures
                            if self.anti_ban_manager:
                                await self.anti_ban_manager.handle_request_failure(domain, proxy, 503)
                            
                            if attempt < self.config.crawler.max_retries_per_request - 1:
                                await asyncio.sleep(self.config.crawler.delay_between_requests * 4)
                                continue
                            return None
                        elif response.status in [301, 302, 307, 308]:
                            # Handle redirects manually if needed
                            redirect_url = response.headers.get('Location')
                            if redirect_url:
                                logger.info(f"Following redirect from {url} to {redirect_url}")
                                # Make a new request to the redirect URL
                                async with session.get(redirect_url, proxy=proxy_url) as redirect_response:
                                    if redirect_response.status == 200:
                                        content = await redirect_response.text()
                                        logger.debug(f"Successfully fetched redirected content, length: {len(content)}")
                                        
                                        # Record success
                                        if self.anti_ban_manager:
                                            await self.anti_ban_manager.handle_request_success(domain, proxy)
                                        
                                        return content
                                    else:
                                        logger.warning(f"Redirect failed with status {redirect_response.status}")
                                        return None
                            else:
                                logger.warning(f"Redirect response without Location header: {url}")
                                return None
                        else:
                            logger.warning(f"HTTP {response.status} for {url}")
                            
                            # Handle other errors with enhanced anti-ban measures
                            if self.anti_ban_manager:
                                await self.anti_ban_manager.handle_request_failure(domain, proxy, response.status)
                            
                            if attempt < self.config.crawler.max_retries_per_request - 1:
                                await asyncio.sleep(self.config.crawler.delay_between_requests * 2)
                                continue
                            return None
                        
            except aiohttp.ClientError as e:
                logger.error(f"Request failed (attempt {attempt + 1}): {e}")
                
                # Handle client errors with enhanced anti-ban measures
                if self.anti_ban_manager:
                    await self.anti_ban_manager.handle_request_failure(domain, proxy)
                
                if attempt < self.config.crawler.max_retries_per_request - 1:
                    await asyncio.sleep(self.config.crawler.delay_between_requests * 2)
                    continue
                return None
            except Exception as e:
                logger.error(f"Unexpected error in request (attempt {attempt + 1}): {e}")
                
                # Handle unexpected errors with enhanced anti-ban measures
                if self.anti_ban_manager:
                    await self.anti_ban_manager.handle_request_failure(domain, proxy)
                
                if attempt < self.config.crawler.max_retries_per_request - 1:
                    await asyncio.sleep(self.config.crawler.delay_between_requests * 2)
                    continue
                return None

        logger.error(f"All {self.config.crawler.max_retries_per_request} attempts failed for {url}")
        return None

    def _create_crawl_result(self, source: Source, title: str, content: str, url: str, 
                           published_at: Optional[Union[str, datetime]] = None, content_type: ContentType = ContentType.NEWS_ARTICLE) -> CrawlResult:
        """Create a crawl result with basic processing"""
        logger.debug(f"🔍 DEBUG: Creating CrawlResult with published_at: {published_at}, type: {type(published_at)}")
        
        result = CrawlResult(
            source_id=source.id,
            source_name=source.name,
            source_url=source.url,
            title=title,
            content=content,
            url=url,
            published_at=published_at,
            content_type=content_type,
            sentiment=SentimentType.NEUTRAL,  # Will be processed later
            entities=[],  # Will be processed later
            topics=[],  # Will be processed later
            language="en",  # Will be detected later
            metadata={},
            crawl_status=CrawlStatus.COMPLETED
        )
        
        logger.debug(f"🔍 DEBUG: Created CrawlResult with published_at: {result.published_at}, type: {type(result.published_at)}")
        return result
