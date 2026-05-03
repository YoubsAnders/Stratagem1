import asyncio
import random
import time
from typing import List, Dict, Any, Optional, Set
from datetime import datetime
import logging
from urllib.parse import urljoin, urlparse
import re

from playwright.async_api import async_playwright, Browser, BrowserContext, Page
from bs4 import BeautifulSoup

from core.models import Source, CrawlResult, SourceType, ContentType
from core.config import Config
from utils.anti_ban import AntiBanManager
from utils.date_extractor import PublishedDateExtractor
from crawlers.base import BaseCrawler

logger = logging.getLogger(__name__)


class PlaywrightCrawler(BaseCrawler):
    """Enhanced web crawler using Playwright for better stealth and JavaScript support"""
    
    def __init__(self, config: Config, anti_ban_manager: AntiBanManager):
        super().__init__(config, anti_ban_manager)
        self.browser: Optional[Browser] = None
        self.context: Optional[BrowserContext] = None
        self.playwright = None
        
        # Initialize sophisticated date extractor
        self.date_extractor = PublishedDateExtractor()
        
        logger.info("✅ PlaywrightCrawler initialized")
    
    def supports_source_type(self, source_type: SourceType) -> bool:
        return source_type in [SourceType.WEB, SourceType.WEB_SCRAPE]

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Crawl web pages using Playwright with enhanced stealth capabilities"""
        logger.info(f"🎭 Starting Playwright crawl with {len(keywords)} keywords")
        
        results = []
        visited_urls: Set[str] = set()
        max_depth = 2
        max_articles = 8
        max_concurrent = 2
        
        try:
            # Initialize Playwright browser
            await self._init_browser()
            
            logger.info(f"🕷️ Starting stealth crawl of {source.name} from {source.url}")
            logger.info(f"📊 Crawl settings: depth={max_depth}, max_articles={max_articles}, max_concurrent={max_concurrent}")
            
            # Start with the main page
            await self._crawl_page_recursive(
                source=source,
                url=source.url,
                keywords=keywords,
                results=results,
                visited_urls=visited_urls,
                depth=0,
                max_depth=max_depth,
                max_articles=max_articles,
                max_concurrent=max_concurrent
            )
            
            logger.info(f"✅ Playwright crawl completed: {len(results)} articles extracted from {source.name}")
            
        except Exception as e:
            logger.error(f"❌ Error during Playwright crawl of {source.name}: {e}")
        finally:
            # Clean up browser resources
            await self._cleanup_browser()
            
        return results

    async def _init_browser(self):
        """Initialize Playwright browser with stealth settings"""
        try:
            self.playwright = await async_playwright().start()
            
            # Launch browser with enhanced stealth settings
            self.browser = await self.playwright.chromium.launch(
                headless=True,
                args=[
                    '--no-sandbox',
                    '--disable-setuid-sandbox',
                    '--disable-dev-shm-usage',
                    '--disable-blink-features=AutomationControlled',
                    '--disable-features=VizDisplayCompositor,AutomationControlled',
                    '--disable-web-security',
                    '--disable-extensions',
                    '--disable-plugins',
                    '--disable-images',
                    '--disable-gpu',
                    '--no-first-run',
                    '--disable-default-apps',
                    '--disable-background-timer-throttling',
                    '--disable-backgrounding-occluded-windows',
                    '--disable-renderer-backgrounding',
                    '--disable-field-trial-config',
                    '--disable-ipc-flooding-protection',
                    '--user-agent=Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'
                ]
            )
            
            # Create context with realistic settings
            self.context = await self.browser.new_context(
                viewport={'width': 1920, 'height': 1080},
                user_agent='Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                locale='en-US',
                timezone_id='America/New_York',
                permissions=['geolocation'],
                extra_http_headers={
                    'Accept-Language': 'en-US,en;q=0.9',
                    'Accept-Encoding': 'gzip, deflate, br',
                    'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                    'Cache-Control': 'max-age=0',
                    'Upgrade-Insecure-Requests': '1',
                    'Sec-Fetch-Dest': 'document',
                    'Sec-Fetch-Mode': 'navigate',
                    'Sec-Fetch-Site': 'none',
                    'Sec-Fetch-User': '?1',
                    'DNT': '1',
                    'Connection': 'keep-alive',
                }
            )
            
            # Add stealth scripts to avoid detection
            await self.context.add_init_script("""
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
                
                // Mock permissions
                const originalQuery = window.navigator.permissions.query;
                window.navigator.permissions.query = (parameters) => (
                    parameters.name === 'notifications' ?
                        Promise.resolve({ state: Notification.permission }) :
                        originalQuery(parameters)
                );
            """)
            
            logger.info("🎭 Browser initialized with stealth settings")
            
        except Exception as e:
            logger.error(f"❌ Failed to initialize Playwright browser: {e}")
            raise

    async def _cleanup_browser(self):
        """Clean up browser resources"""
        try:
            if self.context:
                await self.context.close()
            if self.browser:
                await self.browser.close()
            if self.playwright:
                await self.playwright.stop()
            logger.debug("🧹 Browser resources cleaned up")
        except Exception as e:
            logger.error(f"❌ Error cleaning up browser: {e}")

    async def _crawl_page_recursive(
        self, 
        source: Source, 
        url: str, 
        keywords: List[str],
        results: List[CrawlResult],
        visited_urls: Set[str],
        depth: int,
        max_depth: int,
        max_articles: int,
        max_concurrent: int
    ):
        """Recursively crawl pages using Playwright"""
        
        # Stop conditions
        if depth >= max_depth or len(results) >= max_articles or url in visited_urls:
            return
        
        visited_urls.add(url)
        
        try:
            logger.info(f"🎭 Crawling depth {depth}: {url}")
            
            # Create new page for this request
            page = await self.context.new_page()
            
            # Apply anti-ban measures
            await self._apply_stealth_measures(page)
            
            # Navigate to page with realistic timing
            await self._navigate_with_stealth(page, url)
            
            # Wait for content to load
            await self._wait_for_content(page)
            
            # Get page content
            html_content = await page.content()
            
            # For home page (depth 0), use smart link filtering
            if depth == 0:
                # Extract ALL potential article links first
                all_article_links = self._extract_all_article_links(html_content, url, source.url)
                logger.info(f"🔗 Found {len(all_article_links)} potential article links from {source.name}")
                
                # Apply smart keyword-based link filtering
                relevant_links = self._filter_links_by_keywords(all_article_links, keywords, source.url)
                logger.info(f"🎯 Smart filtering: {len(relevant_links)}/{len(all_article_links)} links relevant to keywords")
                
                # Log sample of relevant links for transparency
                if relevant_links:
                    logger.info(f"📋 Relevant links from {source.name}:")
                    for i, link in enumerate(relevant_links[:5]):
                        logger.info(f"   {i+1}. {link}")
                    if len(relevant_links) > 5:
                        logger.info(f"   ... and {len(relevant_links) - 5} more")
                
                # If no relevant links found, use intelligent fallback
                if not relevant_links and all_article_links:
                    fallback_links = self._intelligent_fallback(all_article_links, keywords)
                    logger.info(f"⚠️ No keyword-relevant links found, using {len(fallback_links)} intelligent fallback links")
                    relevant_links = fallback_links
                
                # Follow relevant article links concurrently
                tasks = []
                for link in relevant_links[:max_concurrent]:
                    if link not in visited_urls and len(results) < max_articles:
                        task = self._crawl_page_recursive(
                            source, link, keywords, results, 
                            visited_urls, depth + 1, max_depth, max_articles, max_concurrent
                        )
                        tasks.append(task)
                
                if tasks:
                    await asyncio.gather(*tasks, return_exceptions=True)
            
            # For deeper pages (depth > 0), handle both articles and category pages
            elif depth > 0:
                is_article = self._is_article_page(html_content, url)
                is_category = self._is_category_page(html_content, url)
                
                logger.debug(f"🔍 Page analysis: article={is_article}, category={is_category}")
                
                # First, try to extract content if this is an article page
                if is_article:
                    article_result = await self._extract_article_content(source, url, html_content, keywords)
                    if article_result:
                        results.append(article_result)
                        logger.info(f"📄 Article extracted: {article_result.title[:50]}...")
                        
                        # Early termination if we have enough articles
                        if len(results) >= max_articles:
                            return
                
                # Look for more article links (handles category/listing pages)
                if len(results) < max_articles and depth < max_depth - 1:
                    # Extract more article links with smart filtering
                    more_links = self._extract_all_article_links(html_content, url, source.url)
                    relevant_more_links = self._filter_links_by_keywords(more_links, keywords, source.url)
                    
                    if more_links:
                        logger.info(f"🔗 Found {len(more_links)} additional links, {len(relevant_more_links)} relevant to keywords")
                        
                        # Follow additional relevant links
                        tasks = []
                        for link in relevant_more_links[:max_concurrent]:
                            if link not in visited_urls and len(results) < max_articles:
                                task = self._crawl_page_recursive(
                                    source, link, keywords, results, 
                                    visited_urls, depth + 1, max_depth, max_articles, max_concurrent
                                )
                                tasks.append(task)
                        
                        if tasks:
                            await asyncio.gather(*tasks, return_exceptions=True)
            
            # Close the page
            await page.close()
                    
        except Exception as e:
            logger.error(f"Error crawling {url} at depth {depth}: {e}")

    async def _apply_stealth_measures(self, page: Page):
        """Apply additional stealth measures to avoid detection"""
        try:
            # Random viewport size
            viewports = [
                {'width': 1920, 'height': 1080},
                {'width': 1366, 'height': 768},
                {'width': 1440, 'height': 900},
                {'width': 1536, 'height': 864},
            ]
            viewport = random.choice(viewports)
            await page.set_viewport_size(viewport)
            
            # Random user agent
            user_agents = [
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/119.0',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/119.0',
            ]
            user_agent = random.choice(user_agents)
            await page.set_extra_http_headers({'User-Agent': user_agent})
            
            # Random mouse movement simulation
            await page.mouse.move(random.randint(100, 800), random.randint(100, 600))
            
            logger.debug("🎭 Stealth measures applied")
            
        except Exception as e:
            logger.error(f"❌ Error applying stealth measures: {e}")

    async def _navigate_with_stealth(self, page: Page, url: str):
        """Navigate to URL with realistic timing and behavior"""
        try:
            # Random delay before navigation
            await asyncio.sleep(random.uniform(1.0, 3.0))
            
            # Check if this is a known slow site
            slow_sites = ['adiac-congo.com', 'tchadinfos.com', 'centrafrique-presse.com']
            is_slow_site = any(slow_site in url.lower() for slow_site in slow_sites)
            
            # Adjust strategies based on site speed
            if is_slow_site:
                logger.info(f"🐌 Detected slow site {url}, using aggressive timeout strategy")
                loading_strategies = [
                    ('domcontentloaded', 10000),  # Skip networkidle for slow sites
                    ('load', 8000),  # Faster fallback
                ]
            else:
                loading_strategies = [
                    ('networkidle', 20000),  # Best quality, longer timeout
                    ('domcontentloaded', 15000),  # Faster, good quality
                    ('load', 10000),  # Fastest, basic quality
                ]
            
            loaded_successfully = False
            for strategy, timeout in loading_strategies:
                try:
                    logger.debug(f"🔄 Trying {strategy} strategy for {url} (timeout: {timeout}ms)")
                    await page.goto(url, wait_until=strategy, timeout=timeout)
                    logger.info(f"✅ Loaded {url} with {strategy} strategy")
                    loaded_successfully = True
                    break
                except Exception as e:
                    if "Timeout" in str(e) and strategy != loading_strategies[-1][0]:
                        logger.warning(f"⏰ {strategy} timeout for {url}, trying next strategy...")
                        continue
                    elif strategy == loading_strategies[-1][0]:
                        logger.error(f"❌ All loading strategies failed for {url}: {e}")
                        raise e
                    else:
                        raise e
            
            if not loaded_successfully:
                raise Exception("Failed to load page with any strategy")
            
            # Wait for Cloudflare challenge if present
            cloudflare_bypassed = await self._handle_cloudflare_challenge(page)
            
            # If Cloudflare couldn't be bypassed, skip this page
            if not cloudflare_bypassed:
                page_content = await page.content()
                if "Attention Required!" in page_content:
                    logger.warning(f"🚫 Skipping {url} due to persistent Cloudflare challenge")
                    return
            
            # Random delay after navigation
            await asyncio.sleep(random.uniform(2.0, 4.0))
            
            logger.debug(f"🎭 Navigated to {url}")
            
        except Exception as e:
            logger.error(f"❌ Error navigating to {url}: {e}")
            raise

    async def _handle_cloudflare_challenge(self, page: Page) -> bool:
        """Handle Cloudflare challenge with advanced techniques. Returns True if bypassed successfully."""
        try:
            # Check if we're on a Cloudflare challenge page
            page_content = await page.content()
            if "Attention Required!" in page_content or "cloudflare" in page_content.lower():
                logger.info("🛡️ Cloudflare challenge detected, applying advanced bypass...")
                
                # Method 1: Wait for automatic resolution
                try:
                    await page.wait_for_function(
                        "document.title !== 'Attention Required! | Cloudflare'",
                        timeout=15000
                    )
                    logger.info("✅ Cloudflare challenge auto-resolved")
                    return True
                except:
                    logger.debug("Auto-resolution failed, trying manual bypass...")
                
                # Method 2: Try to click through the challenge
                try:
                    challenge_selectors = [
                        'input[type="checkbox"]', 'button[type="submit"]',
                        '.cf-browser-verification', '#challenge-form',
                        'input[name="cf-turnstile-response"]'
                    ]
                    
                    for selector in challenge_selectors:
                        try:
                            element = await page.wait_for_selector(selector, timeout=5000)
                            if element:
                                logger.info(f"🎯 Found challenge element: {selector}")
                                await element.click()
                                await asyncio.sleep(2)
                                
                                await page.wait_for_function(
                                    "document.title !== 'Attention Required! | Cloudflare'",
                                    timeout=10000
                                )
                                logger.info("✅ Cloudflare challenge bypassed via click")
                                return True
                        except:
                            continue
                            
                except Exception as e:
                    logger.debug(f"Click bypass failed: {e}")
                
                # Method 3: Try refreshing
                try:
                    logger.info("🔄 Trying refresh with stealth headers...")
                    await page.reload(wait_until='networkidle', timeout=15000)
                    
                    new_content = await page.content()
                    if "Attention Required!" not in new_content:
                        logger.info("✅ Cloudflare challenge resolved via refresh")
                        return True
                        
                except Exception as e:
                    logger.debug(f"Refresh bypass failed: {e}")
                
                logger.warning("⚠️ All Cloudflare bypass methods failed")
                return False
            else:
                return True  # No Cloudflare challenge detected
                    
        except Exception as e:
            logger.debug(f"Error handling Cloudflare challenge: {e}")
            return False

    async def _wait_for_content(self, page: Page):
        """Wait for content to load with smart detection"""
        try:
            # Wait for basic content
            await page.wait_for_load_state('domcontentloaded', timeout=10000)
            
            # Wait for any lazy-loaded content
            await asyncio.sleep(random.uniform(1.0, 2.0))
            
            # Check if there are any loading indicators and wait for them to disappear
            try:
                await page.wait_for_function(
                    "document.readyState === 'complete'",
                    timeout=5000
                )
            except:
                pass  # Continue if timeout
            
            logger.debug("🎭 Content loading completed")
            
        except Exception as e:
            logger.error(f"❌ Error waiting for content: {e}")

    # Reuse the same helper methods from WebCrawler
    def _filter_links_by_keywords(self, links: List[str], keywords: List[str], base_url: str) -> List[str]:
        """Smart filtering of links based on keywords and URL patterns"""
        if not keywords:
            return links
        
        relevant_links = []
        keywords_lower = [kw.lower() for kw in keywords]
        
        for link in links:
            # Skip if link is None or empty
            if not link:
                continue
            
            # Convert link to lowercase for matching
            link_lower = link.lower()
            
            # Check for keyword matches in URL
            keyword_matches = sum(1 for keyword in keywords_lower if keyword in link_lower)
            
            # Check for relevant URL patterns (language-agnostic and African news patterns)
            relevant_patterns = [
                # Common article patterns (language-agnostic)
                '/article/', '/news/', '/story/', '/post/', '/blog/',
                '/actualite/', '/actualites/', '/nouvelles/', '/infos/',
                '/habari/', '/matukio/', '/ripoti/', '/makala/',
                
                # Business/Economic patterns
                '/business/', '/economy/', '/finance/', '/trade/',
                '/affaires/', '/economie/', '/finances/', '/commerce/',
                '/biashara/', '/uchumi/', '/fedha/', '/soko/',
                
                # Development/Infrastructure patterns
                '/investment/', '/development/', '/infrastructure/',
                '/investissement/', '/developpement/', '/infrastructure/',
                '/uwekezaji/', '/maendeleo/', '/miundombinu/',
                
                # Maritime/Port patterns
                '/port/', '/maritime/', '/shipping/', '/cargo/',
                '/portuaire/', '/maritime/', '/transport/', '/marchandises/',
                '/bandari/', '/bahari/', '/usafiri/', '/mizigo/',
                
                # Trade patterns
                '/import/', '/export/', '/commerce/', '/market/',
                '/importation/', '/exportation/', '/marche/',
                '/kuingiza/', '/kuhamisha/', '/soko/',
                
                # Government/Politics patterns
                '/politics/', '/government/', '/policy/', '/reform/',
                '/politique/', '/gouvernement/', '/politique/', '/reforme/',
                '/siasa/', '/serikali/', '/mipango/', '/marekebisho/',
                
                # Technology patterns
                '/technology/', '/innovation/', '/digital/', '/tech/',
                '/technologie/', '/innovation/', '/numerique/',
                '/teknolojia/', '/uvumbuzi/', '/kidijitali/',
                
                # African news site specific patterns
                '/kenya/', '/cameroon/', '/congo/', '/senegal/', '/ivory-coast/',
                '/nigeria/', '/ghana/', '/tanzania/', '/uganda/', '/rwanda/',
                '/cameroun/', '/congo/', '/senegal/', '/cote-ivoire/',
                '/afrique/', '/africa/', '/continent/', '/regional/',
                
                # Date-based patterns (common in news sites)
                '/2024/', '/2025/', '/jan/', '/feb/', '/mar/', '/apr/',
                '/mai/', '/juin/', '/juil/', '/aout/', '/sept/', '/oct/',
                '/nov/', '/dec/', '/janvier/', '/fevrier/', '/mars/',
                
                # Numeric patterns (article IDs)
                '/id/', '/num/', '/no/', '/article-', '/news-', '/story-'
            ]
            
            pattern_matches = sum(1 for pattern in relevant_patterns if pattern in link_lower)
            
            # Score the link relevance
            url_score = keyword_matches * 2 + pattern_matches
            
            # Consider link relevant if:
            # 1. Contains keywords (high priority)
            # 2. Has relevant patterns (medium priority) 
            # 3. Has numeric ID in URL (likely article)
            # 4. For competitor crawling, be more permissive - include any article-like URL
            if (keyword_matches > 0 or 
                pattern_matches > 0 or 
                (url_score > 0 and re.search(r'/\d+', link)) or
                # More permissive for competitor crawling - include URLs that look like articles
                (re.search(r'/\d+', link) and any(pattern in link_lower for pattern in ['/news/', '/article/', '/story/', '/post/']))):
                relevant_links.append(link)
        
        return relevant_links

    def _intelligent_fallback(self, all_links: List[str], keywords: List[str]) -> List[str]:
        """Intelligent fallback when no keyword-relevant links are found"""
        if not all_links:
            return []
        
        # Score links based on various criteria
        scored_links = []
        keywords_lower = [kw.lower() for kw in keywords] if keywords else []
        
        for link in all_links:
            if not link:
                continue
                
            link_lower = link.lower()
            score = 0
            
            # Prioritize links that look like articles (have numeric IDs)
            if re.search(r'/\d+', link):
                score += 10
            
            # Prioritize links with article-like patterns
            article_patterns = ['/article/', '/news/', '/story/', '/post/', '/blog/']
            if any(pattern in link_lower for pattern in article_patterns):
                score += 8
            
            # Prioritize links with business/economic patterns
            business_patterns = ['/business/', '/economy/', '/finance/', '/trade/', '/market/']
            if any(pattern in link_lower for pattern in business_patterns):
                score += 6
            
            # Prioritize links with development/infrastructure patterns
            dev_patterns = ['/development/', '/infrastructure/', '/investment/', '/port/']
            if any(pattern in link_lower for pattern in dev_patterns):
                score += 6
            
            # Prioritize links with government/policy patterns
            gov_patterns = ['/politics/', '/government/', '/policy/', '/reform/']
            if any(pattern in link_lower for pattern in gov_patterns):
                score += 4
            
            # Prioritize links with recent dates (2024, 2025)
            if '/2024/' in link_lower or '/2025/' in link_lower:
                score += 3
            
            # Prioritize links that are not category pages (avoid /category/, /section/, etc.)
            if not any(pattern in link_lower for pattern in ['/category/', '/section/', '/tag/', '/archive/']):
                score += 2
            
            # Small bonus for any keyword match (even partial)
            if keywords_lower:
                for keyword in keywords_lower:
                    if keyword in link_lower:
                        score += 1
                        break
            
            scored_links.append((score, link))
        
        # Sort by score (highest first) and take top links
        scored_links.sort(key=lambda x: x[0], reverse=True)
        
        # Take up to 5 links, but ensure we have at least 3 if available
        fallback_count = min(5, max(3, len(scored_links)))
        fallback_links = [link for score, link in scored_links[:fallback_count]]
        
        logger.info(f"🧠 Intelligent fallback selected {len(fallback_links)} links:")
        for i, link in enumerate(fallback_links):
            logger.info(f"   {i+1}. {link}")
        
        return fallback_links

    def _is_article_page(self, html_content: str, url: str) -> bool:
        """Determine if a page is an article based on content and URL patterns"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Check URL patterns for articles
            article_url_patterns = [
                r'/article/', r'/news/', r'/story/', r'/post/', 
                r'/202\d/', r'/20\d\d/', r'/article-\d+', r'/news-\d+',
                r'\.html$', r'\.php$', r'\.aspx$'
            ]
            
            for pattern in article_url_patterns:
                if re.search(pattern, url, re.IGNORECASE):
                    return True
            
            # Check content patterns
            # Look for article indicators in the HTML
            article_indicators = [
                'article', 'post', 'story', 'news-item', 'content',
                'entry', 'blog-post', 'news-article'
            ]
            
            for indicator in article_indicators:
                if soup.find(class_=re.compile(indicator, re.IGNORECASE)):
                    return True
            
            # Check for article metadata
            if soup.find('meta', {'property': 'og:type', 'content': 'article'}):
                return True
            
            if soup.find('meta', {'name': 'article:published_time'}):
                return True
            
            # Check for structured data
            if soup.find('script', {'type': 'application/ld+json'}):
                return True
            
            # Check content length (articles usually have substantial content)
            text_content = soup.get_text()
            if len(text_content) > 1000:  # Articles typically have more content
                return True
                
        except Exception as e:
            logger.error(f"Error checking if page is article: {e}")
            
        return False

    def _is_category_page(self, html_content: str, url: str) -> bool:
        """Determine if a page is a category/listing page that contains multiple articles"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Check URL patterns for category pages
            category_url_patterns = [
                r'/category/', r'/section/', r'/topic/', r'/tag/',
                r'/news/', r'/articles/', r'/stories/', r'/posts/',
                r'/archive/', r'/latest/', r'/recent/'
            ]
            
            for pattern in category_url_patterns:
                if re.search(pattern, url, re.IGNORECASE):
                    return True
            
            # Check for multiple article links on the page
            article_links = soup.find_all('a', href=True)
            article_count = 0
            
            for link in article_links:
                href = link.get('href', '')
                # Count links that look like articles
                if any(pattern in href.lower() for pattern in ['/article/', '/news/', '/story/', '/post/']):
                    article_count += 1
                    if article_count >= 3:  # If we find 3+ article links, it's likely a category page
                        return True
            
            # Check for pagination indicators
            pagination_indicators = ['pagination', 'page-numbers', 'next-page', 'load-more']
            for indicator in pagination_indicators:
                if soup.find(class_=re.compile(indicator, re.IGNORECASE)):
                    return True
                    
        except Exception as e:
            logger.debug(f"Error checking if page is category: {e}")
            
        return False

    def _extract_all_article_links(self, html_content: str, current_url: str, base_url: str) -> List[str]:
        """Extract ALL potential article links without keyword filtering for broader coverage"""
        links = []
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Look for links in common article containers
            article_containers = [
                'article', 'main', 'content', 'news', 'blog', 
                'post', 'story', 'entry', 'news-item', 'headline'
            ]
            
            for container in article_containers:
                containers = soup.find_all(class_=re.compile(container, re.IGNORECASE))
                for cont in containers:
                    for link in cont.find_all('a', href=True):
                        href = link['href']
                        absolute_url = urljoin(current_url, href)
                        
                        # Filter out non-article links
                        if self._is_potential_article_link(absolute_url, base_url):
                            links.append(absolute_url)
            
            # Also check for links in navigation and pagination
            nav_links = soup.find_all('a', href=True)
            for link in nav_links:
                href = link['href']
                absolute_url = urljoin(current_url, href)
                
                if self._is_potential_article_link(absolute_url, base_url):
                    links.append(absolute_url)
            
            # Remove duplicates and limit results
            unique_links = list(set(links))
            return unique_links[:15]  # Increased to 15 links for broader coverage
            
        except Exception as e:
            logger.error(f"Error extracting article links: {e}")
            return []

    def _is_potential_article_link(self, url: str, base_url: str) -> bool:
        """Check if a link might lead to an article - STRICTER FILTERING"""
        try:
            parsed_url = urlparse(url)
            parsed_base = urlparse(base_url)
            
            # Must be from the same domain
            if parsed_url.netloc != parsed_base.netloc:
                logger.debug(f"🔗 Skipping external link: {url} (domain: {parsed_url.netloc})")
                return False
            
            # Skip common non-article paths
            skip_patterns = [
                r'/admin/', r'/login', r'/register', r'/contact', r'/about',
                r'/privacy', r'/terms', r'/sitemap', r'/rss', r'/feed',
                r'/category/', r'/tag/', r'/author/', r'/archive/', r'/search',
                r'/page/', r'/pagination/', r'/navigation/', r'/menu/',
                r'\.pdf$', r'\.doc$', r'\.zip$', r'\.jpg$', r'\.png$',
                r'#', r'javascript:', r'mailto:'
            ]
            
            for pattern in skip_patterns:
                if re.search(pattern, url, re.IGNORECASE):
                    return False
            
            # MUST have article-like patterns (no default inclusion)
            article_patterns = [
                r'/article/', r'/news/', r'/story/', r'/post/', 
                r'/202\d/', r'/20\d\d/', r'/article-\d+', r'/news-\d+',
                r'/story-\d+', r'/post-\d+', r'/entry-\d+',
                r'\.html$', r'\.php$', r'\.aspx$'
            ]
            
            for pattern in article_patterns:
                if re.search(pattern, url, re.IGNORECASE):
                    return True
            
            # Additional strict checks
            # Must have a date pattern or article identifier
            date_patterns = [
                r'/\d{4}/\d{2}/', r'/\d{4}-\d{2}/', r'/\d{4}_\d{2}/',
                r'/\d{4}/\d{1,2}/', r'/\d{4}-\d{1,2}/'
            ]
            
            for pattern in date_patterns:
                if re.search(pattern, url, re.IGNORECASE):
                    return True
            
            # Must have numeric identifier in URL
            if re.search(r'/\d+', url):
                return True
            
            # If none of the above, exclude the link
            return False
            
        except Exception as e:
            logger.error(f"Error checking potential article link: {e}")
            return False

    def _is_cloudflare_challenge_page(self, html_content: str) -> bool:
        """Check if the HTML content is a Cloudflare challenge page"""
        cloudflare_indicators = [
            "Attention Required! | Cloudflare",
            "Just a moment...",
            "Checking your browser before accessing",
            "DDoS protection by Cloudflare",
            "cf-browser-verification",
            "challenge-form",
            "cf-turnstile-response",
            "cloudflare.com/security",
            "Please wait while we check your browser"
        ]
        
        html_lower = html_content.lower()
        for indicator in cloudflare_indicators:
            if indicator.lower() in html_lower:
                return True
        return False

    async def _extract_article_content(self, source: Source, url: str, html_content: str, keywords: List[str]) -> Optional[CrawlResult]:
        """Extract content from an article page using Playwright's enhanced capabilities"""
        try:
            # Check for Cloudflare challenge pages
            if self._is_cloudflare_challenge_page(html_content):
                logger.warning(f"🚫 Rejecting Cloudflare challenge page: {url}")
                return None
            
            # Use BeautifulSoup for content extraction (same as WebCrawler)
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Extract main content
            content_selectors = [
                'article', 'main', '.content', '.article-content', '.post-content',
                '.entry-content', '.story-content', '.news-content'
            ]
            
            extracted_content = None
            for selector in content_selectors:
                content_elem = soup.select_one(selector)
                if content_elem:
                    extracted_content = content_elem.get_text(strip=True)
                    break
            
            # Fallback to body if no specific content found
            if not extracted_content:
                body = soup.find('body')
                if body:
                    extracted_content = body.get_text(strip=True)
            
            if not extracted_content or len(extracted_content.strip()) < 200:
                logger.debug(f"Insufficient content extracted from {url}")
                return None

            # Extract title
            title = self._extract_title_from_html(html_content, url)
            if not title or title == "Untitled" or title == "Article from News Source":
                logger.debug(f"No valid title found for {url}")
                return None
            
            # Extract publication date using sophisticated extraction
            date_result, confidence, method = self.date_extractor.extract_date(html_content, url)
            published_at = date_result if date_result else datetime.now()
            
            # Log extraction details
            if confidence > 0:
                logger.info(f"📅 PlaywrightCrawler date extracted with {confidence:.1%} confidence using {method}")
            else:
                logger.warning(f"⚠️ Using current time as fallback for {url}")

            # Create crawl result
            result = self._create_crawl_result(
                source=source,
                title=title,
                content=extracted_content,
                url=url,
                published_at=published_at,
                content_type=ContentType.NEWS_ARTICLE
            )
            
            # Add enhanced metadata
            result.metadata = {
                'author': self._extract_author_from_html(html_content),
                'hostname': urlparse(url).netloc,
                'description': self._extract_description_from_html(html_content),
                'language': 'en',  # Could be enhanced with language detection
                'extraction_method': 'playwright',
                'content_length': len(extracted_content),
                'word_count': len(extracted_content.split()),
                'quality_score': self._calculate_article_quality(extracted_content, title)
            }
            
            return result
            
        except Exception as e:
            logger.error(f"Error extracting article content from {url}: {e}")
            return None

    def _extract_title_from_html(self, html_content: str, url: str = "") -> str:
        """Extract title from HTML using intelligent extraction"""
        try:
            from utils.title_extractor import IntelligentTitleExtractor
            
            extractor = IntelligentTitleExtractor()
            title = extractor.extract_best_title(html_content, url)
            
            logger.debug(f"🎯 Intelligent title extraction: '{title}'")
            return title
                
        except Exception as e:
            logger.error(f"Error in intelligent title extraction: {e}")
            # Fallback to simple extraction
            try:
                soup = BeautifulSoup(html_content, 'html.parser')
                title_tag = soup.find('title')
                if title_tag:
                    return title_tag.get_text().strip()
            except:
                pass
            
        return "Untitled"

    def get_date_extraction_stats(self) -> Dict[str, Any]:
        """Get statistics on date extraction performance"""
        return self.date_extractor.get_extraction_statistics()

    def _extract_author_from_html(self, html_content: str) -> Optional[str]:
        """Extract author from HTML"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Look for author in meta tags
            author_meta = soup.find('meta', {'name': 'author'})
            if author_meta and author_meta.get('content'):
                return author_meta['content']
            
            # Look for author in common classes
            author_patterns = [r'author', r'byline', r'writer']
            for pattern in author_patterns:
                author_elem = soup.find(class_=re.compile(pattern, re.IGNORECASE))
                if author_elem:
                    return author_elem.get_text().strip()
            
        except Exception as e:
            logger.error(f"Error extracting author: {e}")
            
        return None

    def _extract_description_from_html(self, html_content: str) -> Optional[str]:
        """Extract description from HTML"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Look for description in meta tags
            desc_meta = soup.find('meta', {'name': 'description'})
            if desc_meta and desc_meta.get('content'):
                return desc_meta['content']
            
        except Exception as e:
            logger.error(f"Error extracting description: {e}")
            
        return None

    def _calculate_article_quality(self, content: str, title: str) -> float:
        """Calculate article quality score based on various metrics"""
        try:
            quality_score = 0.0
            
            # Content length score (0-30 points)
            content_length = len(content)
            if content_length > 2000:
                quality_score += 30
            elif content_length > 1000:
                quality_score += 20
            elif content_length > 500:
                quality_score += 10
            
            # Title quality score (0-20 points)
            title_length = len(title)
            if 20 <= title_length <= 100:
                quality_score += 20
            elif 10 <= title_length <= 150:
                quality_score += 15
            elif title_length > 5:
                quality_score += 10
            
            # Sentence structure score (0-25 points)
            sentences = content.split('.')
            avg_sentence_length = sum(len(s.split()) for s in sentences) / max(len(sentences), 1)
            if 10 <= avg_sentence_length <= 25:
                quality_score += 25
            elif 5 <= avg_sentence_length <= 30:
                quality_score += 20
            elif avg_sentence_length > 3:
                quality_score += 15
            
            # Paragraph structure score (0-15 points)
            paragraphs = content.split('\n\n')
            if len(paragraphs) >= 3:
                quality_score += 15
            elif len(paragraphs) >= 2:
                quality_score += 10
            elif len(paragraphs) >= 1:
                quality_score += 5
            
            # Readability score (0-10 points)
            # Simple heuristic: fewer long words = better readability
            words = content.split()
            long_words = sum(1 for word in words if len(word) > 6)
            long_word_ratio = long_words / max(len(words), 1)
            if long_word_ratio < 0.2:
                quality_score += 10
            elif long_word_ratio < 0.3:
                quality_score += 7
            elif long_word_ratio < 0.4:
                quality_score += 5
            
            # Normalize to 0-1 scale
            normalized_score = min(quality_score / 100.0, 1.0)
            
            return round(normalized_score, 3)
            
        except Exception as e:
            logger.error(f"Error calculating article quality: {e}")
            return 0.5  # Default score
