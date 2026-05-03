import trafilatura
from bs4 import BeautifulSoup
from typing import List, Dict, Any, Optional, Set
from datetime import datetime
import logging
import re
from urllib.parse import urljoin, urlparse
import asyncio

from core.models import Source, CrawlResult, SourceType, ContentType
from core.config import Config
from utils.anti_ban import AntiBanManager
from utils.selector_discovery import DynamicSelectorDiscovery
from utils.date_extractor import PublishedDateExtractor
from crawlers.base import BaseCrawler
# Semantic matcher moved to analysis pipeline


logger = logging.getLogger(__name__)


class WebCrawler(BaseCrawler):
    def __init__(self, config: Config, anti_ban_manager: AntiBanManager):
        super().__init__(config, anti_ban_manager)
        
        # Initialize dynamic selector discovery
        selector_config = {
            'selector_data_file': getattr(config, 'selector_data_file', 'data/selector_performance.json')
        }
        self.selector_discovery = DynamicSelectorDiscovery(selector_config)
        
        # Initialize sophisticated date extractor
        self.date_extractor = PublishedDateExtractor()
        
        logger.info("✅ WebCrawler initialized with dynamic selector discovery")
    
    def supports_source_type(self, source_type: SourceType) -> bool:
        return source_type in [SourceType.WEB, SourceType.WEB_SCRAPE]

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Crawl web pages and follow links to extract content from articles"""
        logger.info(f"🔍 Starting web crawl with {len(keywords)} keywords")
        
        results = []
        visited_urls: Set[str] = set()
        max_depth = 2  # Reduced from 3 to 2 for more focused crawling
        max_articles = 8  # Reduced from 10 to 8 for more focused crawling
        max_concurrent = 2  # Reduced from 3 to 2 for less aggressive crawling
        
        try:
            logger.info(f"🕷️ Starting focused crawl of {source.name} from {source.url}")
            logger.info(f"📊 Crawl settings: depth={max_depth}, max_articles={max_articles}, max_concurrent={max_concurrent}")
            
            # Start with the main page
            await self._crawl_page_recursive(
                source=source,
                url=source.url,
                headers=headers,
                keywords=keywords,
                results=results,
                visited_urls=visited_urls,
                depth=0,
                max_depth=max_depth,
                max_articles=max_articles,
                max_concurrent=max_concurrent
            )
            
            logger.info(f"✅ Deep crawl completed: {len(results)} articles extracted from {source.name}")
            
        except Exception as e:
            logger.error(f"❌ Error during deep crawl of {source.name}: {e}")
            
        return results

    async def _crawl_page_recursive(
        self, 
        source: Source, 
        url: str, 
        headers: Dict[str, str], 
        keywords: List[str],
        results: List[CrawlResult],
        visited_urls: Set[str],
        depth: int,
        max_depth: int,
        max_articles: int,
        max_concurrent: int
    ):
        """Recursively crawl pages and extract content"""
        
        # Stop conditions
        if depth >= max_depth or len(results) >= max_articles or url in visited_urls:
            return
        
        visited_urls.add(url)
        
        try:
            logger.info(f"🔍 Crawling depth {depth}: {url}")
            
            # Fetch the page
            html_content = await self._make_request(url, headers)
            if not html_content:
                logger.warning(f"Failed to fetch content from {url}")
                return

            # For home page (depth 0), use smart link filtering
            if depth == 0:
                # Extract ALL potential article links first using dynamic selector discovery
                all_article_links = await self._extract_all_article_links(html_content, url, source.url, keywords)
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
                            source, link, headers, keywords, results, 
                            visited_urls, depth + 1, max_depth, max_articles, max_concurrent
                        )
                        tasks.append(task)
                
                if tasks:
                    await asyncio.gather(*tasks, return_exceptions=True)
            
            # For article pages (depth > 0), extract content if it contains keywords
            elif depth > 0:
                # Check if this is an article page
                if self._is_article_page(html_content, url):
                    # Extract article content and check for keywords
                    article_result = await self._extract_article_content(source, url, html_content, keywords)
                    if article_result:
                        results.append(article_result)
                        logger.info(f"📄 Article extracted: {article_result.title[:50]}...")
                        
                        # Early termination if we have enough articles
                        if len(results) >= max_articles:
                            return
                
                # If we haven't found enough articles, look for more article links
                if len(results) < max_articles and depth < max_depth - 1:
                    # Extract more article links with smart filtering using dynamic selector discovery
                    more_links = await self._extract_all_article_links(html_content, url, source.url, keywords)
                    relevant_more_links = self._filter_links_by_keywords(more_links, keywords, source.url)
                    
                    # Follow additional relevant links
                    tasks = []
                    for link in relevant_more_links[:max_concurrent]:
                        if link not in visited_urls and len(results) < max_articles:
                            task = self._crawl_page_recursive(
                                source, link, headers, keywords, results, 
                                visited_urls, depth + 1, max_depth, max_articles, max_concurrent
                            )
                            tasks.append(task)
                    
                    if tasks:
                        await asyncio.gather(*tasks, return_exceptions=True)
                    
        except Exception as e:
            logger.error(f"Error crawling {url} at depth {depth}: {e}")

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

    async def _extract_article_content(self, source: Source, url: str, html_content: str, keywords: List[str]) -> Optional[CrawlResult]:
        """Extract content from an article page"""
        try:
            # Extract content using trafilatura
            extracted_content = trafilatura.extract(html_content, include_links=True, include_images=True)
            if not extracted_content or len(extracted_content.strip()) < 200:
                logger.debug(f"Insufficient content extracted from {url}")
                return None

            # Extract metadata
            metadata = trafilatura.extract_metadata(html_content)
            
            # Get title
            title = metadata.title if metadata and metadata.title else self._extract_title_from_html(html_content, url)
            if not title or title == "Untitled" or title == "Article from News Source":
                logger.debug(f"No valid title found for {url}")
                return None
            
            # Get publication date using sophisticated extraction
            date_result, confidence, method = self.date_extractor.extract_date(html_content, url)
            published_at = date_result if date_result else datetime.now()
            
            # Log extraction details
            if confidence > 0:
                logger.info(f"📅 WebCrawler date extracted with {confidence:.1%} confidence using {method}")
            else:
                logger.warning(f"⚠️ Using current time as fallback for {url}")

            # Note: Semantic filtering moved to analysis pipeline
            # This allows us to fetch all content and filter consistently

            # Create crawl result
            result = self._create_crawl_result(
                source=source,
                title=title,
                content=extracted_content,
                url=url,
                published_at=published_at,
                content_type=ContentType.NEWS_ARTICLE
            )
            
            # Add basic metadata (semantic analysis will be done in pipeline)
            semantic_analysis = {}
            
            result.metadata = {
                'author': metadata.author if metadata else None,
                'hostname': metadata.hostname if metadata else None,
                'description': metadata.description if metadata else None,
                'language': metadata.language if metadata else 'en',
                'extraction_method': 'trafilatura',
                'content_length': len(extracted_content),
                'word_count': len(extracted_content.split()),
                'semantic_analysis': semantic_analysis,
                'quality_score': self._calculate_article_quality(extracted_content, title)
            }
            
            return result
            
        except Exception as e:
            logger.error(f"Error extracting article content from {url}: {e}")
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

    async def _extract_all_article_links(self, html_content: str, current_url: str, base_url: str, keywords: List[str] = None) -> List[str]:
        """Extract article links using dynamic selector discovery"""
        links = []
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            domain = self._extract_domain(base_url)
            
            # Get best selectors for this domain using dynamic discovery
            best_selectors = await self.selector_discovery.discover_best_selectors(
                domain, html_content, keywords or []
            )
            
            logger.debug(f"🎯 Using {len(best_selectors)} dynamic selectors for {domain}")
            
            # Try each selector and collect links
            for selector in best_selectors:
                try:
                    elements = soup.select(selector)
                    selector_links = []
                    
                    for element in elements:
                        # Find links within the selected elements
                        if element.name == 'a' and element.get('href'):
                            href = element['href']
                        else:
                            # Look for links within the element
                            link_elem = element.find('a', href=True)
                            if link_elem:
                                href = link_elem['href']
                            else:
                                continue
                        
                        absolute_url = urljoin(current_url, href)
                        
                        # Filter out non-article links
                        if self._is_potential_article_link(absolute_url, base_url):
                            selector_links.append(absolute_url)
                    
                    # Record selector performance
                    success = len(selector_links) > 0
                    self.selector_discovery.record_selector_performance(
                        domain=domain,
                        selector=selector,
                        success=success,
                        result_count=len(selector_links)
                    )
                    
                    links.extend(selector_links)
                    logger.debug(f"🔍 Selector '{selector}': {len(selector_links)} links found")
                
                except Exception as e:
                    logger.debug(f"Error with selector '{selector}': {e}")
                    # Record selector failure
                    self.selector_discovery.record_selector_performance(
                        domain=domain,
                        selector=selector,
                        success=False,
                        result_count=0
                    )
                    continue
            
            # Remove duplicates and limit results
            unique_links = list(set(links))
            logger.info(f"🔗 Dynamic selector discovery found {len(unique_links)} unique links for {domain}")
            return unique_links[:15]  # Limit to 15 links for performance
            
        except Exception as e:
            logger.error(f"Error in dynamic article link extraction: {e}")
            # Fallback to basic link extraction
            return self._extract_links_fallback(html_content, current_url, base_url)

    def _extract_domain(self, url: str) -> str:
        """Extract domain from URL"""
        try:
            parsed = urlparse(url)
            return parsed.netloc.lower().replace('www.', '')
        except:
            return url.lower()

    def _extract_links_fallback(self, html_content: str, current_url: str, base_url: str) -> List[str]:
        """Fallback method for extracting links when dynamic discovery fails"""
        links = []
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Basic fallback: look for all links
            all_links = soup.find_all('a', href=True)
            for link in all_links:
                href = link['href']
                absolute_url = urljoin(current_url, href)
                
                if self._is_potential_article_link(absolute_url, base_url):
                    links.append(absolute_url)
            
            # Remove duplicates and limit results
            unique_links = list(set(links))
            logger.info(f"🔗 Fallback extraction found {len(unique_links)} links")
            return unique_links[:10]  # Limit to 10 for fallback
            
        except Exception as e:
            logger.error(f"Error in fallback link extraction: {e}")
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
