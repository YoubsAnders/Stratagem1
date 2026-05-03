"""
News API Crawler for StratagemAI v3.1
=====================================

This module implements a crawler for the NewsAPI service with:
- Smart query building and parameter optimization
- Content quality analysis and filtering
- Adaptive rate limiting and timing
- Integration with the v3.1 analysis pipeline
"""

import asyncio
import os
import logging
from datetime import datetime, timedelta
from typing import List, Dict, Any, Optional
from newsapi import NewsApiClient

from crawlers.base import BaseCrawler, CrawlerError
from core.models import CrawlResult, Source, SourceType, ContentType, SentimentType
from utils.anti_ban import AntiBanManager

logger = logging.getLogger(__name__)


class NewsAPICrawler(BaseCrawler):
    """NewsAPI crawler for fetching news articles from various sources with advanced features."""
    
    # All African countries with their ISO codes (same as Google News)
    AFRICAN_COUNTRIES = {
        'DZ': 'Algeria', 'AO': 'Angola', 'BJ': 'Benin', 'BW': 'Botswana', 
        'BF': 'Burkina Faso', 'BI': 'Burundi', 'CM': 'Cameroon', 'CV': 'Cape Verde',
        'CF': 'Central African Republic', 'TD': 'Chad', 'KM': 'Comoros', 'CG': 'Congo',
        'CD': 'Democratic Republic of Congo', 'DJ': 'Djibouti', 'EG': 'Egypt', 'GQ': 'Equatorial Guinea',
        'ER': 'Eritrea', 'ET': 'Ethiopia', 'GA': 'Gabon', 'GM': 'Gambia', 'GH': 'Ghana',
        'GN': 'Guinea', 'GW': 'Guinea-Bissau', 'CI': 'Ivory Coast', 'KE': 'Kenya',
        'LS': 'Lesotho', 'LR': 'Liberia', 'LY': 'Libya', 'MG': 'Madagascar',
        'MW': 'Malawi', 'ML': 'Mali', 'MR': 'Mauritania', 'MU': 'Mauritius',
        'MA': 'Morocco', 'MZ': 'Mozambique', 'NA': 'Namibia', 'NE': 'Niger',
        'NG': 'Nigeria', 'RW': 'Rwanda', 'ST': 'Sao Tome and Principe', 'SN': 'Senegal',
        'SC': 'Seychelles', 'SL': 'Sierra Leone', 'SO': 'Somalia', 'ZA': 'South Africa',
        'SS': 'South Sudan', 'SD': 'Sudan', 'SZ': 'Swaziland', 'TZ': 'Tanzania',
        'TG': 'Togo', 'TN': 'Tunisia', 'UG': 'Uganda', 'ZM': 'Zambia', 'ZW': 'Zimbabwe'
    }
    
    # Default languages for African context
    DEFAULT_LANGUAGES = ['fr', 'en']
    
    def __init__(self, config: Any, anti_ban_manager: AntiBanManager):
        """Initialize the NewsAPI crawler.
        
        Args:
            config: Configuration object
            anti_ban_manager: Anti-ban manager for rate limiting
        """
        super().__init__(config, anti_ban_manager)
        # Try to get API key from config first, then fall back to environment variables
        news_config = getattr(self.config, 'news_api', None)
        if news_config:
            self.api_key = news_config.get('api_key')
        else:
            self.api_key = os.getenv('NEWS_API_KEY')
        if not self.api_key:
            logger.error('❌ NewsAPI key not found in environment variables')
            logger.error('   Please set NEWS_API_KEY environment variable')
            logger.error('   Get your key from: https://newsapi.org/register')
            self.newsapi = None
        else:
            logger.info('✅ NewsAPI key configured successfully')
            # Initialize the official NewsAPI client
            self.newsapi = NewsApiClient(api_key=self.api_key)
        
        # Crawling statistics
        self.crawl_stats = {
            'total_crawls': 0,
            'successful_crawls': 0,
            'failed_crawls': 0,
            'total_articles': 0,
            'quality_scores': [],
            'response_times': []
        }

    def supports_source_type(self, source_type: SourceType) -> bool:
        """Check if this crawler supports the given source type."""
        return source_type in [SourceType.NEWS_API, SourceType.NEWS]

    async def crawl(self, source: Source, keywords: List[str] = None) -> List[CrawlResult]:
        """Crawl news articles using NewsAPI.
        
        Args:
            source: The source configuration
            keywords: List of keywords to search for
            
        Returns:
            List of CrawlResult objects containing the found articles
        """
        if not self.api_key:
            logger.error('NewsAPI key not configured, skipping crawl')
            return []

        if not keywords:
            logger.warning('No keywords provided for NewsAPI crawl')
            return []

        self.crawl_stats['total_crawls'] += 1
        start_time = datetime.utcnow()
        
        try:
            results = await self._execute_news_api_crawl(source, keywords)
            
            # Update statistics
            self._update_crawl_stats(results, start_time)
            
            return results
            
        except Exception as e:
            self.crawl_stats['failed_crawls'] += 1
            logger.exception(f"Error in News API crawl: {e}")
            return []

    async def _execute_news_api_crawl(self, source: Source, keywords: List[str]) -> List[CrawlResult]:
        """Execute the NewsAPI crawl."""
        results = []
        
        try:
            # Build query from keywords with improved filtering
            # Use exact phrase matching for better relevance
            improved_keywords = [f'"{kw}"' for kw in keywords]  # Exact phrase matching
            query = ' OR '.join(improved_keywords)
            
            # Set date range (last 7 days)
            to_date = datetime.utcnow()
            from_date = to_date - timedelta(days=7)
            
            params = {
                'q': query,
                'from': from_date.strftime('%Y-%m-%d'),
                'to': to_date.strftime('%Y-%m-%d'),
                'language': 'en',
                'sortBy': 'relevancy',
                'pageSize': 100,  # Maximum articles per request
                'page': 1
            }
            
            # Apply rate limiting
            await self.anti_ban_manager.rate_limiter.wait_if_needed()
            
            # Fetch data
            data = await self._fetch_news_api_data(params)
            
            # Process articles
            for article in data.get('articles', []):
                result = self._create_crawl_result(article, source)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.exception(f'Error in NewsAPI crawl execution: {str(e)}')
            
        return results

    async def _fetch_news_api_data(self, params: Dict[str, Any]) -> Dict[str, Any]:
        """Fetch data from NewsAPI with proper error handling."""
        if not self.session:
            raise CrawlerError("HTTP session not initialized")
            
        async with self.session.get(f"{self.base_url}/everything", params=params, headers=self.headers) as response:
            if response.status == 200:
                return await response.json()
            elif response.status == 401:
                error_data = await response.text()
                logger.error('❌ NewsAPI authentication failed - Invalid API key')
                logger.error(f'   Status: {response.status}')
                logger.error(f'   Response: {error_data}')
                raise CrawlerError('NewsAPI authentication failed - Please check your API key')
            elif response.status == 429:
                error_data = await response.text()
                logger.error('⚠️ NewsAPI rate limit exceeded')
                logger.error(f'   Status: {response.status}')
                logger.error(f'   Response: {error_data}')
                raise CrawlerError('NewsAPI rate limit exceeded - Please wait before retrying')
            else:
                error_data = await response.text()
                logger.error(f'❌ NewsAPI request failed with status {response.status}')
                logger.error(f'   Error response: {error_data}')
                raise CrawlerError(f'NewsAPI request failed with status {response.status}')

    def _create_crawl_result(self, article: Dict, source: Source) -> Optional[CrawlResult]:
        """Create a CrawlResult from a NewsAPI article."""
        try:
            # Calculate confidence score based on content quality
            confidence_score = self._calculate_article_confidence(article)
            
            # Parse published date
            published_at = None
            if article.get('publishedAt'):
                try:
                    published_at = datetime.fromisoformat(article.get('publishedAt', '').replace('Z', '+00:00'))
                except ValueError:
                    logger.warning(f"Could not parse date: {article.get('publishedAt')}")
            
            result = CrawlResult(
                title=article.get('title', ''),
                content=article.get('description', ''),
                summary=article.get('content', ''),
                url=article.get('url', ''),
                source_id=str(source.id) if source else 'newsapi',
                language='en',
                content_type=ContentType.NEWS_ARTICLE,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                confidence_score=confidence_score,
                metadata={
                    'source_name': article.get('source', {}).get('name', 'NewsAPI'),
                    'author': article.get('author', ''),
                    'url_to_image': article.get('urlToImage', ''),
                    'crawler_type': 'news_api'
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating crawl result from article: {e}")
            return None

    def _calculate_article_confidence(self, article: Dict) -> float:
        """Calculate confidence score for an article based on quality indicators."""
        score = 0.5  # Base score
        
        # Title quality
        title = article.get('title', '')
        if title and len(title) > 10:
            score += 0.1
        if title and not title.startswith('['):
            score += 0.1
        
        # Content quality
        description = article.get('description', '')
        if description and len(description) > 50:
            score += 0.1
        
        # Source quality
        source_name = article.get('source', {}).get('name', '')
        if source_name and source_name.lower() not in ['unknown', 'anonymous']:
            score += 0.1
        
        # Date freshness
        if article.get('publishedAt'):
            score += 0.1
        
        return min(score, 1.0)

    def _update_crawl_stats(self, results: List[CrawlResult], start_time: datetime):
        """Update crawling statistics."""
        if results:
            self.crawl_stats['successful_crawls'] += 1
            self.crawl_stats['total_articles'] += len(results)
            
            # Update quality scores
            quality_scores = [r.confidence_score for r in results]
            self.crawl_stats['quality_scores'].extend(quality_scores)
            
            # Update response time
            response_time = (datetime.utcnow() - start_time).total_seconds()
            self.crawl_stats['response_times'].append(response_time)
        else:
            self.crawl_stats['failed_crawls'] += 1

    def get_status(self) -> Dict[str, Any]:
        """Get crawler status and statistics."""
        return {
            'crawler_type': 'news_api',
            'api_key_configured': bool(self.api_key),
            'crawl_statistics': self.crawl_stats.copy(),
            'supported_source_types': ['news_api', 'news']
        }

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Perform the actual crawling - required by base class"""
        return await self.crawl(source, keywords)

    async def search_news(self, query: str, country: str = "CM", language: str = "fr", 
                         max_results: int = 50, **kwargs) -> List[Dict[str, Any]]:
        """
        Search news using official NewsAPI client - compatible with generic resolver interface
        """
        try:
            # Check if NewsAPI is in cooldown
            if hasattr(self, 'anti_ban_manager') and self.anti_ban_manager.check_cooldown('newsapi'):
                remaining = self.anti_ban_manager.cooldown_tracker.get_cooldown_remaining('newsapi')
                logger.warning(f"🛑 NewsAPI is in cooldown for {remaining}s - skipping search")
                return []
            
            if not self.newsapi:
                logger.error('NewsAPI client not configured, skipping search')
                return []

            # Convert language format if needed
            if ',' in language:
                language = language.split(',')[0]  # Take first language
            
            logger.info(f'🔍 NewsAPI search using official client for: {query}')
            
            # Use the official NewsAPI client with get_everything
            # This runs in a thread pool to avoid blocking the async event loop
            import asyncio
            loop = asyncio.get_event_loop()
            
            # Run the synchronous NewsAPI call in a thread
            data = await loop.run_in_executor(
                None,
                lambda: self.newsapi.get_everything(
                    q=f'"{query}"',  # Exact phrase matching
                    language=language,
                    sort_by='relevancy',
                    page_size=min(max_results, 100)
                )
            )
            
            # Convert articles to our standard format
            news_entries = []
            for article in data.get('articles', [])[:max_results]:
                news_entry = {
                    'title': article.get('title', ''),
                    'url': article.get('url', ''),
                    'summary': article.get('description', '')[:500] if article.get('description') else '',
                    'source': article.get('source', {}).get('name', 'NewsAPI'),
                    'published': article.get('publishedAt', ''),
                    'relevance_score': 0.8,  # NewsAPI results are generally relevant
                    'source_type': 'newsapi',
                    'original_data': {
                        'author': article.get('author', ''),
                        'url_to_image': article.get('urlToImage', ''),
                        'content': article.get('content', '')
                    }
                }
                news_entries.append(news_entry)
            
            logger.info(f'✅ NewsAPI returned {len(news_entries)} articles for query: {query}')
            
            # Record success - reset failure count
            if hasattr(self, 'anti_ban_manager'):
                self.anti_ban_manager.record_success('newsapi')
            
            return news_entries
            
        except Exception as e:
            logger.error(f"❌ Error in NewsAPI search: {e}")
            
            # Record failure and check for cooldown
            if hasattr(self, 'anti_ban_manager'):
                cooldown_triggered = self.anti_ban_manager.record_failure('newsapi')
                if cooldown_triggered:
                    logger.warning(f"🛑 NewsAPI cooldown triggered after consecutive failures")
                    
                    # Check if this is a critical service and trigger system cooldown
                    if hasattr(self, 'system_cooldown') and self.system_cooldown.is_critical_service('newsapi'):
                        logger.critical(f"🚨 CRITICAL SERVICE: NewsAPI cooldown triggered - escalating to system cooldown")
                        self.system_cooldown.record_critical_service_failure(
                            'newsapi', 
                            'NewsAPI individual cooldown triggered'
                        )
            
            import traceback
            logger.debug(traceback.format_exc())
            return []

    @property
    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'news_api'
    
    @property
    def is_enabled(self) -> bool:
        """Check if the crawler is enabled"""
        return bool(self.api_key)
    
    def get_stats(self) -> Dict[str, Any]:
        """Get crawler statistics"""
        return {
            'total_crawls': getattr(self, 'crawl_stats', {}).get('total_crawls', 0),
            'successful_crawls': getattr(self, 'crawl_stats', {}).get('successful_crawls', 0),
            'failed_crawls': getattr(self, 'crawl_stats', {}).get('failed_crawls', 0),
            'total_articles': getattr(self, 'crawl_stats', {}).get('total_articles', 0),
            'api_key_configured': bool(self.api_key)
        }
    
    def get_source_name(self) -> str:
        """Get the source name for this crawler"""
        return "NewsAPI.org"
    
    async def __aenter__(self):
        """Async context manager entry"""
        # Initialize session from parent class
        await super().__aenter__()
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit"""
        # Close session from parent class
        await super().__aexit__(exc_type, exc_val, exc_tb)
