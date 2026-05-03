"""
Social Media Crawler for StratagemAI v3.1
=========================================

This module implements a general-purpose social media crawler with:
- Smart content extraction and quality analysis
- Adaptive rate limiting and timing optimization
- Integration with the v3.1 analysis pipeline
- Support for multiple social media platforms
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


class SocialMediaCrawler(BaseCrawler):
    """General-purpose social media crawler for various platforms."""
    
    def __init__(self, config: Any, anti_ban_manager: AntiBanManager):
        """Initialize the social media crawler.
        
        Args:
            config: Configuration object
            anti_ban_manager: Anti-ban manager for rate limiting
        """
        super().__init__(config, anti_ban_manager)
        
        # Initialize API tokens for social media platforms
        self._initialize_api_tokens()
        
        # Crawling statistics
        self.crawl_stats = {
            'total_crawls': 0,
            'successful_crawls': 0,
            'failed_crawls': 0,
            'total_posts': 0,
            'quality_scores': [],
            'response_times': [],
            'platform_success_rates': {},
            'rate_limit_hits': {}
        }

    def _initialize_api_tokens(self):
        """Initialize API tokens for social media platforms."""
        # Try to get tokens from config first, then fall back to environment variables
        social_media_config = getattr(self.config, 'social_media_apis', None)
        
        if social_media_config:
            self.twitter_token = social_media_config.get('twitter_bearer_token')
            self.linkedin_token = social_media_config.get('linkedin_access_token')
            self.facebook_token = social_media_config.get('facebook_access_token')
            self.instagram_token = social_media_config.get('instagram_access_token')
            self.reddit_token = social_media_config.get('reddit_client_id')
        else:
            # Fallback to environment variables
            self.twitter_token = os.getenv('TWITTER_BEARER_TOKEN')
            self.linkedin_token = os.getenv('LINKEDIN_ACCESS_TOKEN')
            self.facebook_token = os.getenv('FACEBOOK_ACCESS_TOKEN')
            self.instagram_token = os.getenv('INSTAGRAM_ACCESS_TOKEN')
            self.reddit_token = os.getenv('REDDIT_CLIENT_ID')
        
        # Log availability of each platform
        platforms_available = []
        if self.twitter_token:
            platforms_available.append('Twitter')
        if self.linkedin_token:
            platforms_available.append('LinkedIn')
        if self.facebook_token:
            platforms_available.append('Facebook')
        if self.instagram_token:
            platforms_available.append('Instagram')
        if self.reddit_token:
            platforms_available.append('Reddit')
        
        if platforms_available:
            logger.info(f'✅ Social media API tokens configured for: {", ".join(platforms_available)}')
        else:
            logger.warning('⚠️ No social media API tokens found')

    def supports_source_type(self, source_type: SourceType) -> bool:
        """Check if this crawler supports the given source type."""
        return source_type in [SourceType.SOCIAL_MEDIA, SourceType.SOCIAL]

    async def crawl(self, source: Source, keywords: List[str] = None) -> List[CrawlResult]:
        """Crawl social media platforms for relevant content.
        
        Args:
            source: The source configuration
            keywords: List of keywords to search for
            
        Returns:
            List of CrawlResult objects containing the found content
        """
        if not keywords:
            logger.warning('No keywords provided for social media crawl')
            return []

        self.crawl_stats['total_crawls'] += 1
        start_time = datetime.utcnow()
        
        try:
            results = await self._execute_social_media_crawl(source, keywords)
            
            # Update statistics
            self._update_crawl_stats(results, start_time)
            
            return results
            
        except Exception as e:
            self.crawl_stats['failed_crawls'] += 1
            logger.exception(f"Error in social media crawl: {e}")
            return []

    async def _execute_social_media_crawl(self, source: Source, keywords: List[str]) -> List[CrawlResult]:
        """Execute the social media crawl across platforms."""
        results = []
        
        try:
            # Build search query from keywords
            search_query = ' '.join(keywords)
            
            # Search across available platforms
            if self.twitter_token:
                twitter_results = await self._crawl_twitter_search(search_query, source)
                results.extend(twitter_results)
            
            if self.linkedin_token:
                linkedin_results = await self._crawl_linkedin_search(search_query, source)
                results.extend(linkedin_results)
            
            if self.facebook_token:
                facebook_results = await self._crawl_facebook_search(search_query, source)
                results.extend(facebook_results)
            
            if self.instagram_token:
                instagram_results = await self._crawl_instagram_search(search_query, source)
                results.extend(instagram_results)
            
            if self.reddit_token:
                reddit_results = await self._crawl_reddit_search(search_query, source)
                results.extend(reddit_results)
                
        except Exception as e:
            logger.exception(f'Error in social media crawl execution: {str(e)}')
            
        return results

    async def _crawl_twitter_search(self, search_query: str, source: Source) -> List[CrawlResult]:
        """Search Twitter for relevant content."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # This is a simplified implementation - in production, you'd use the actual Twitter API
            # For now, we'll create mock results to demonstrate the structure
            mock_tweets = self._generate_mock_twitter_search_data(search_query)
            
            for tweet_data in mock_tweets:
                result = self._create_twitter_crawl_result(tweet_data, source)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error searching Twitter: {e}")
        
        return results

    async def _crawl_linkedin_search(self, search_query: str, source: Source) -> List[CrawlResult]:
        """Search LinkedIn for relevant content."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # This is a simplified implementation - in production, you'd use the actual LinkedIn API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_linkedin_search_data(search_query)
            
            for post_data in mock_posts:
                result = self._create_linkedin_crawl_result(post_data, source)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error searching LinkedIn: {e}")
        
        return results

    async def _crawl_facebook_search(self, search_query: str, source: Source) -> List[CrawlResult]:
        """Search Facebook for relevant content using the Graph API."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # Search for Facebook pages related to the query
            pages = await self._search_facebook_pages(search_query)
            
            if not pages:
                logger.warning(f"No Facebook pages found for query: '{search_query}'")
                return []
            
            # Get posts from top matching pages (limit to first 2 pages to avoid overwhelming)
            for page in pages[:2]:
                page_id = page['id']
                page_name = page.get('name', 'Unknown Page')
                
                logger.info(f"Fetching posts from Facebook page: {page_name}")
                posts = await self._fetch_facebook_page_posts(page_id, limit=5)
                
                for post_data in posts:
                    # Add page information to post data
                    post_data['page_name'] = page_name
                    result = self._create_facebook_crawl_result(post_data, source)
                    if result:
                        results.append(result)
            
            logger.info(f"✅ Facebook search '{search_query}': Found {len(results)} posts from {len(pages[:2])} pages")
                    
        except Exception as e:
            logger.error(f"Error searching Facebook for '{search_query}': {e}")
        
        return results

    async def _crawl_instagram_search(self, search_query: str, source: Source) -> List[CrawlResult]:
        """Search Instagram for relevant content."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # This is a simplified implementation - in production, you'd use the actual Instagram API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_instagram_search_data(search_query)
            
            for post_data in mock_posts:
                result = self._create_instagram_crawl_result(post_data, source)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error searching Instagram: {e}")
        
        return results

    async def _crawl_reddit_search(self, search_query: str, source: Source) -> List[CrawlResult]:
        """Search Reddit for relevant content."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # This is a simplified implementation - in production, you'd use the actual Reddit API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_reddit_search_data(search_query)
            
            for post_data in mock_posts:
                result = self._create_reddit_crawl_result(post_data, source)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error searching Reddit: {e}")
        
        return results

    async def _fetch_facebook_page_posts(self, page_id_or_username: str, limit: int = 10) -> List[Dict]:
        """Fetch posts from a Facebook page using the Graph API.
        
        Args:
            page_id_or_username: Facebook page ID or username
            limit: Maximum number of posts to fetch (default: 10)
        
        Returns:
            List of post dictionaries
        """
        if not self.facebook_token:
            logger.warning("Facebook token not available, skipping API call")
            return []
        
        try:
            # Create SSL context
            import ssl
            ssl_context = ssl.create_default_context()
            ssl_context.check_hostname = False
            ssl_context.verify_mode = ssl.CERT_NONE
            
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Fetch posts from the page
            graph_api_base = "https://graph.facebook.com/v18.0"
            url = f"{graph_api_base}/{page_id_or_username}/posts"
            params = {
                'access_token': self.facebook_token,
                'fields': 'id,message,created_time,permalink_url,full_picture,likes.summary(true),comments.summary(true),shares',
                'limit': limit
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    if response.status == 200:
                        data = await response.json()
                        posts = data.get('data', [])
                        
                        if posts:
                            logger.info(f"✅ Fetched {len(posts)} posts from Facebook page: {page_id_or_username}")
                        else:
                            logger.debug(f"No posts found for Facebook page: {page_id_or_username}")
                        
                        return posts
                    elif response.status == 400:
                        error_data = await response.json()
                        error_msg = error_data.get('error', {}).get('message', 'Unknown error')
                        
                        if 'expired' in error_msg.lower():
                            logger.error(f"❌ Facebook token has expired! Please update your token.")
                        elif 'invalid' in error_msg.lower():
                            logger.error(f"❌ Facebook token is invalid! Error: {error_msg}")
                        else:
                            logger.error(f"❌ Facebook API error: {error_msg}")
                        
                        return []
                    elif response.status == 403:
                        logger.error(f"❌ Permission denied for Facebook page: {page_id_or_username}")
                        logger.error("   Make sure your token has 'pages_read_engagement' permission")
                        return []
                    else:
                        error_data = await response.json()
                        logger.error(f"❌ Facebook API request failed with status {response.status}: {error_data}")
                        return []
                        
        except Exception as e:
            logger.error(f"❌ Error fetching Facebook posts for {page_id_or_username}: {e}")
            return []

    async def _search_facebook_pages(self, query: str, limit: int = 5) -> List[Dict]:
        """Search for Facebook pages using the Graph API.
        
        Args:
            query: Search query (e.g., keyword or company name)
            limit: Maximum number of results (default: 5)
        
        Returns:
            List of page dictionaries
        """
        if not self.facebook_token:
            logger.warning("Facebook token not available, skipping API call")
            return []
        
        try:
            # Create SSL context
            import ssl
            ssl_context = ssl.create_default_context()
            ssl_context.check_hostname = False
            ssl_context.verify_mode = ssl.CERT_NONE
            
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Search for pages
            graph_api_base = "https://graph.facebook.com/v18.0"
            url = f"{graph_api_base}/search"
            params = {
                'access_token': self.facebook_token,
                'q': query,
                'type': 'page',
                'fields': 'id,name,category,link',
                'limit': limit
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    if response.status == 200:
                        data = await response.json()
                        pages = data.get('data', [])
                        
                        if pages:
                            logger.info(f"✅ Found {len(pages)} Facebook page(s) for query: '{query}'")
                            for page in pages:
                                logger.debug(f"   - {page['name']} (ID: {page['id']})")
                        else:
                            logger.debug(f"No Facebook pages found for query: '{query}'")
                        
                        return pages
                    elif response.status == 400:
                        error_data = await response.json()
                        error_msg = error_data.get('error', {}).get('message', 'Unknown error')
                        
                        if 'expired' in error_msg.lower():
                            logger.error(f"❌ Facebook token has expired! Please update your token.")
                        elif 'invalid' in error_msg.lower():
                            logger.error(f"❌ Facebook token is invalid! Error: {error_msg}")
                        else:
                            logger.error(f"❌ Facebook API error: {error_msg}")
                        
                        return []
                    else:
                        error_data = await response.json()
                        logger.error(f"❌ Facebook search failed with status {response.status}: {error_data}")
                        return []
                        
        except Exception as e:
            logger.error(f"❌ Error searching Facebook for '{query}': {e}")
            return []

    def _generate_mock_twitter_search_data(self, search_query: str) -> List[Dict]:
        """Generate mock Twitter search data for demonstration purposes."""
        return [
            {
                'id': f'tweet_search_1_{search_query.lower().replace(" ", "_")}',
                'text': f'Interesting discussion about {search_query} happening in the industry.',
                'created_at': (datetime.utcnow() - timedelta(hours=1)).isoformat(),
                'author': {
                    'username': 'industry_expert',
                    'name': 'Industry Expert',
                    'verified': True
                },
                'public_metrics': {
                    'retweet_count': 25,
                    'like_count': 67,
                    'reply_count': 12
                }
            }
        ]

    def _generate_mock_linkedin_search_data(self, search_query: str) -> List[Dict]:
        """Generate mock LinkedIn search data for demonstration purposes."""
        return [
            {
                'id': f'linkedin_search_1_{search_query.lower().replace(" ", "_")}',
                'text': f'Professional insights on {search_query} and its impact on business.',
                'created_at': (datetime.utcnow() - timedelta(hours=3)).isoformat(),
                'author': {
                    'name': 'Business Professional',
                    'title': 'Industry Analyst'
                },
                'engagement': {
                    'likes': 45,
                    'comments': 8,
                    'shares': 12
                }
            }
        ]

    def _generate_mock_facebook_search_data(self, search_query: str) -> List[Dict]:
        """Generate mock Facebook search data for demonstration purposes."""
        return [
            {
                'id': f'facebook_search_1_{search_query.lower().replace(" ", "_")}',
                'message': f'Community discussion about {search_query} and its implications.',
                'created_time': (datetime.utcnow() - timedelta(hours=5)).isoformat(),
                'from': {
                    'name': 'Community Group',
                    'id': f'fb_group_{search_query.lower().replace(" ", "_")}'
                },
                'engagement': {
                    'likes': 89,
                    'comments': 23,
                    'shares': 15
                }
            }
        ]

    def _generate_mock_instagram_search_data(self, search_query: str) -> List[Dict]:
        """Generate mock Instagram search data for demonstration purposes."""
        return [
            {
                'id': f'instagram_search_1_{search_query.lower().replace(" ", "_")}',
                'caption': f'Visual content related to {search_query} - inspiring innovation!',
                'timestamp': (datetime.utcnow() - timedelta(hours=7)).isoformat(),
                'user': {
                    'username': 'creative_mind',
                    'full_name': 'Creative Professional'
                },
                'engagement': {
                    'likes': 156,
                    'comments': 28
                }
            }
        ]

    def _generate_mock_reddit_search_data(self, search_query: str) -> List[Dict]:
        """Generate mock Reddit search data for demonstration purposes."""
        return [
            {
                'id': f'reddit_search_1_{search_query.lower().replace(" ", "_")}',
                'title': f'Discussion: {search_query} trends and analysis',
                'selftext': f'In-depth analysis of {search_query} and its current market position.',
                'created_utc': (datetime.utcnow() - timedelta(hours=9)).timestamp(),
                'author': 'reddit_user_123',
                'subreddit': 'business',
                'score': 42,
                'num_comments': 18
            }
        ]

    def _create_twitter_crawl_result(self, tweet_data: Dict, source: Source) -> Optional[CrawlResult]:
        """Create a CrawlResult from Twitter data."""
        try:
            published_at = datetime.fromisoformat(tweet_data['created_at'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"Twitter: {tweet_data['text'][:50]}...",
                content=tweet_data['text'],
                url=f"https://twitter.com/{tweet_data['author']['username']}/status/{tweet_data['id']}",
                source_id=str(source.id) if source else 'twitter',
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                confidence_score=0.8,
                metadata={
                    'platform': 'twitter',
                    'author': tweet_data['author'],
                    'engagement': tweet_data['public_metrics'],
                    'crawler_type': 'social_media'
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Twitter crawl result: {e}")
            return None

    def _create_linkedin_crawl_result(self, post_data: Dict, source: Source) -> Optional[CrawlResult]:
        """Create a CrawlResult from LinkedIn data."""
        try:
            published_at = datetime.fromisoformat(post_data['created_at'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"LinkedIn: {post_data['text'][:50]}...",
                content=post_data['text'],
                url=f"https://linkedin.com/posts/{post_data['id']}",
                source_id=str(source.id) if source else 'linkedin',
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                confidence_score=0.8,
                metadata={
                    'platform': 'linkedin',
                    'author': post_data['author'],
                    'engagement': post_data['engagement'],
                    'crawler_type': 'social_media'
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating LinkedIn crawl result: {e}")
            return None

    def _create_facebook_crawl_result(self, post_data: Dict, source: Source) -> Optional[CrawlResult]:
        """Create a CrawlResult from Facebook data."""
        try:
            published_at = datetime.fromisoformat(post_data['created_time'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"Facebook: {post_data['message'][:50]}...",
                content=post_data['message'],
                url=f"https://facebook.com/{post_data['from']['id']}/posts/{post_data['id']}",
                source_id=str(source.id) if source else 'facebook',
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                confidence_score=0.8,
                metadata={
                    'platform': 'facebook',
                    'author': post_data['from'],
                    'engagement': post_data['engagement'],
                    'crawler_type': 'social_media'
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Facebook crawl result: {e}")
            return None

    def _create_instagram_crawl_result(self, post_data: Dict, source: Source) -> Optional[CrawlResult]:
        """Create a CrawlResult from Instagram data."""
        try:
            published_at = datetime.fromisoformat(post_data['timestamp'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"Instagram: {post_data['caption'][:50]}...",
                content=post_data['caption'],
                url=f"https://instagram.com/p/{post_data['id']}",
                source_id=str(source.id) if source else 'instagram',
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                confidence_score=0.8,
                metadata={
                    'platform': 'instagram',
                    'author': post_data['user'],
                    'engagement': post_data['engagement'],
                    'crawler_type': 'social_media'
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Instagram crawl result: {e}")
            return None

    def _create_reddit_crawl_result(self, post_data: Dict, source: Source) -> Optional[CrawlResult]:
        """Create a CrawlResult from Reddit data."""
        try:
            published_at = datetime.fromtimestamp(post_data['created_utc'])
            
            result = CrawlResult(
                title=post_data['title'],
                content=post_data['selftext'],
                url=f"https://reddit.com/r/{post_data['subreddit']}/comments/{post_data['id']}",
                source_id=str(source.id) if source else 'reddit',
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                confidence_score=0.8,
                metadata={
                    'platform': 'reddit',
                    'author': post_data['author'],
                    'subreddit': post_data['subreddit'],
                    'score': post_data['score'],
                    'num_comments': post_data['num_comments'],
                    'crawler_type': 'social_media'
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Reddit crawl result: {e}")
            return None

    def _update_crawl_stats(self, results: List[CrawlResult], start_time: datetime):
        """Update crawling statistics."""
        if results:
            self.crawl_stats['successful_crawls'] += 1
            self.crawl_stats['total_posts'] += len(results)
            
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
            'crawler_type': 'social_media',
            'api_tokens_configured': {
                'twitter': bool(self.twitter_token),
                'linkedin': bool(self.linkedin_token),
                'facebook': bool(self.facebook_token),
                'instagram': bool(self.instagram_token),
                'reddit': bool(self.reddit_token)
            },
            'crawl_statistics': self.crawl_stats.copy(),
            'supported_source_types': ['social_media', 'social']
        }

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Perform the actual crawling - required by base class"""
        return await self.crawl(source, keywords)

    @property
    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'social_media'
