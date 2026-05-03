"""
News API Crawler for StratagemAI v3.1
=====================================

This module implements a crawler for the NewsAPI service with:
- Smart query building and parameter optimization
- Content quality analysis and filtering
- Adaptive rate limiting and timing
- Integration with the v3.1 analysis pipeline
"""

import aiohttp
import asyncio
import os
import logging
from datetime import datetime, timedelta
from typing import List, Dict, Any, Optional

from .base import BaseCrawler, CrawlerError
from core.models import CrawlResult, Source, SourceType, ContentType, SentimentType
from utils.anti_ban import AntiBanManager

logger = logging.getLogger(__name__)


class NewsAPICrawler(BaseCrawler):
    """NewsAPI crawler for fetching news articles from various sources."""
    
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
        else:
            logger.info('✅ NewsAPI key configured successfully')
        
        self.base_url = 'https://newsapi.org/v2'
        self.headers = {
            'X-Api-Key': self.api_key,
            'User-Agent': 'StratagemAI-Crawler/3.1'
        }
        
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
            # Build query from keywords
            query = ' OR '.join(keywords)
            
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
            await self.anti_ban_manager.wait_if_needed()
            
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

    @property
    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'news_api'
