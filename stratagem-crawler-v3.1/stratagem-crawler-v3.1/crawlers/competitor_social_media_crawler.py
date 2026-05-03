"""
Competitor Social Media Crawler for StratagemAI v3.1
===================================================

This module implements a crawler specifically for competitor social media profiles with:
- Smart competitor profile analysis and monitoring
- Adaptive rate limiting and timing optimization
- Integration with the v3.1 analysis pipeline
- Support for multiple social media platforms
"""

import aiohttp
import asyncio
import os
import ssl
import logging
from datetime import datetime, timedelta
from typing import List, Dict, Any, Optional

from .base import BaseCrawler, CrawlerError
from core.models import CrawlResult, Source, SourceType, ContentType, SentimentType, Competitor
from utils.anti_ban import AntiBanManager

logger = logging.getLogger(__name__)


class CompetitorSocialMediaCrawler(BaseCrawler):
    """Competitor social media crawler for monitoring competitor profiles and posts."""
    
    def __init__(self, config: Any, anti_ban_manager: AntiBanManager):
        """Initialize the competitor social media crawler.
        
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
        
        # Debug logging removed - config is working correctly
        
        if social_media_config:
            self.twitter_token = social_media_config.get('twitter_bearer_token')
            self.linkedin_token = social_media_config.get('linkedin_access_token')
            self.facebook_token = social_media_config.get('facebook_access_token')
            self.instagram_token = social_media_config.get('instagram_access_token')
            logger.info(f"Loaded tokens from config: Twitter={bool(self.twitter_token)}, LinkedIn={bool(self.linkedin_token)}, Facebook={bool(self.facebook_token)}, Instagram={bool(self.instagram_token)}")
        else:
            # Fallback to environment variables
            self.twitter_token = os.getenv('TWITTER_BEARER_TOKEN')
            self.linkedin_token = os.getenv('LINKEDIN_ACCESS_TOKEN')
            self.facebook_token = os.getenv('FACEBOOK_ACCESS_TOKEN')
            self.instagram_token = os.getenv('INSTAGRAM_ACCESS_TOKEN')
            logger.info(f"Loaded tokens from environment: Twitter={bool(self.twitter_token)}, LinkedIn={bool(self.linkedin_token)}, Facebook={bool(self.facebook_token)}, Instagram={bool(self.instagram_token)}")
        
        # Log availability of each platform individually
        platforms_available = []
        platforms_missing = []
        
        # Check Twitter
        if self._is_valid_token(self.twitter_token, "your_twitter_bearer_token_here"):
            platforms_available.append('Twitter')
        else:
            platforms_missing.append('Twitter')
            logger.debug(f"Twitter token validation failed: token='{self.twitter_token[:20] if self.twitter_token else 'None'}...' (length: {len(self.twitter_token) if self.twitter_token else 0})")
            
        # Check LinkedIn
        if self._is_valid_token(self.linkedin_token, "your_linkedin_access_token_here"):
            platforms_available.append('LinkedIn')
        else:
            platforms_missing.append('LinkedIn')
            
        # Check Facebook
        if self._is_valid_token(self.facebook_token, "your_facebook_access_token_here"):
            platforms_available.append('Facebook')
        else:
            platforms_missing.append('Facebook')
            
        # Check Instagram
        if self._is_valid_token(self.instagram_token, "your_instagram_access_token_here"):
            platforms_available.append('Instagram')
        else:
            platforms_missing.append('Instagram')
        
        # Log results
        if platforms_available:
            logger.info(f'✅ Social media API tokens configured for: {", ".join(platforms_available)}')
        
        if platforms_missing:
            logger.warning(f'⚠️ Missing API tokens for: {", ".join(platforms_missing)} - these platforms will be skipped')

    def _is_valid_token(self, token: str, placeholder: str) -> bool:
        """Check if a token is valid (not None, not empty, and not a placeholder)."""
        if token is None:
            logger.debug(f"Token validation failed: token is None for {placeholder}")
            return False
            
        # Clean the token (remove whitespace, handle URL encoding)
        clean_token = token.strip()
        
        # Handle URL-encoded tokens (common in config files)
        import urllib.parse
        try:
            clean_token = urllib.parse.unquote(clean_token)
        except:
            pass  # If unquote fails, use original token
        
        logger.debug(f"Token validation for {placeholder}: original='{token[:30]}...', clean='{clean_token[:30]}...', length={len(clean_token)}")
        
        # Basic validation checks
        if (clean_token == "" or 
            clean_token == placeholder or 
            clean_token.startswith("your_") or
            len(clean_token) <= 10):
            return False
            
        # Additional checks for common invalid patterns
        invalid_patterns = [
            "your_", "placeholder", "example", "test", "dummy", 
            "fake", "invalid", "none", "null", "empty"
        ]
        
        clean_lower = clean_token.lower()
        for pattern in invalid_patterns:
            if pattern in clean_lower:
                return False
        
        # Special validation for Twitter bearer tokens
        if placeholder == "your_twitter_bearer_token_here":
            # Twitter bearer tokens typically start with AAAA and contain %3D (URL-encoded =)
            if (clean_token.startswith('AAAA') and 
                ('%3D' in token or '=' in clean_token) and
                len(clean_token) > 50):
                return True
        
        # General token validation - should be reasonably long and contain alphanumeric characters
        if len(clean_token) > 20 and any(c.isalnum() for c in clean_token):
            return True
                
        return False

    def supports_source_type(self, source_type: SourceType) -> bool:
        """Check if this crawler supports the given source type."""
        return source_type == SourceType.COMPETITOR_SOCIAL

    async def crawl(self, source: Source, keywords: List[str] = None, competitor: Competitor = None) -> List[CrawlResult]:
        """Crawl competitor social media profiles and posts using specific handles.
        
        Args:
            source: The source configuration
            keywords: List of competitor names to search for
            competitor: Competitor object containing competitor information
            
        Returns:
            List of CrawlResult objects containing the found content
        """
        if not keywords:
            logger.warning('No keywords/competitor names provided for social media crawl')
            return []

        self.crawl_stats['total_crawls'] += 1
        start_time = datetime.utcnow()
        
        try:
            results = await self._execute_social_media_crawl(source, keywords, competitor)
            
            # Update statistics
            self._update_crawl_stats(results, start_time)
            
            return results
            
        except Exception as e:
            self.crawl_stats['failed_crawls'] += 1
            logger.exception(f"Error in competitor social media crawl: {e}")
            return []

    async def _execute_social_media_crawl(self, source: Source, keywords: List[str], competitor: Competitor = None) -> List[CrawlResult]:
        """Execute the social media crawl for competitors using specific handles."""
        results = []
        
        try:
            # Extract competitor_id from competitor object
            competitor_id = competitor.id if competitor else None
            
            # For each keyword (competitor name), search across platforms
            for competitor_name in keywords:
                # Extract social media handles for this competitor
                social_handles = self._extract_competitor_handles(competitor_name, competitor)
                
                if social_handles:
                    # Use specific handles for crawling
                    competitor_results = await self._crawl_competitor_handles(competitor_name, social_handles, source, competitor_id)
                else:
                    # Fallback to general competitor name search
                    competitor_results = await self._crawl_competitor_profiles(competitor_name, source, competitor_id)
                
                results.extend(competitor_results)
                
        except Exception as e:
            logger.exception(f'Error in social media crawl execution: {str(e)}')
            
        return results

    def _extract_competitor_handles(self, competitor_name: str, competitor: Competitor = None) -> Dict[str, str]:
        """Extract social media handles for a specific competitor."""
        handles = {}
        
        if not competitor or not competitor.social_media_handles:
            return handles
        
        social_handles = competitor.social_media_handles
        if not isinstance(social_handles, list):
            return handles
        
        for handle in social_handles:
            if not isinstance(handle, str):
                continue
                
            handle_lower = handle.lower()
            
            # Extract platform and username from URL
            if 'twitter.com' in handle_lower or 'x.com' in handle_lower:
                username = self._extract_username_from_url(handle, 'twitter')
                if username:
                    handles['twitter'] = username
            elif 'facebook.com' in handle_lower:
                username = self._extract_username_from_url(handle, 'facebook')
                if username:
                    handles['facebook'] = username
            elif 'linkedin.com' in handle_lower:
                username = self._extract_username_from_url(handle, 'linkedin')
                if username:
                    handles['linkedin'] = username
            elif 'instagram.com' in handle_lower:
                username = self._extract_username_from_url(handle, 'instagram')
                if username:
                    handles['instagram'] = username
        
        logger.info(f"Extracted handles for {competitor_name}: {handles}")
        return handles

    def _extract_username_from_url(self, url: str, platform: str) -> Optional[str]:
        """Extract username from social media URL."""
        try:
            from urllib.parse import urlparse
            
            parsed = urlparse(url)
            path_parts = parsed.path.strip('/').split('/')
            
            if platform == 'twitter':
                # Handle both twitter.com and x.com
                if path_parts and path_parts[0]:
                    return path_parts[0].replace('@', '')
            elif platform == 'facebook':
                # Facebook URLs can be facebook.com/username or facebook.com/pages/name/id
                if path_parts and path_parts[0]:
                    if path_parts[0] == 'pages':
                        return path_parts[1] if len(path_parts) > 1 else None
                    else:
                        return path_parts[0]
            elif platform == 'linkedin':
                # LinkedIn URLs can be linkedin.com/company/name or linkedin.com/in/username
                if path_parts and path_parts[0]:
                    if path_parts[0] in ['company', 'in']:
                        return path_parts[1] if len(path_parts) > 1 else None
                    else:
                        return path_parts[0]
            elif platform == 'instagram':
                # Instagram URLs are instagram.com/username
                if path_parts and path_parts[0]:
                    return path_parts[0]
                    
        except Exception as e:
            logger.warning(f"Error extracting username from {url}: {e}")
        
        return None

    async def _crawl_competitor_handles(self, competitor_name: str, handles: Dict[str, str], source: Source, competitor_id: int = None) -> List[CrawlResult]:
        """Crawl specific social media handles for a competitor."""
        results = []
        
        # Twitter crawling
        if 'twitter' in handles and self._is_valid_token(self.twitter_token, "your_twitter_bearer_token_here"):
            twitter_results = await self._crawl_twitter_handle(handles['twitter'], competitor_name, source, competitor_id)
            results.extend(twitter_results)
        
        # LinkedIn crawling
        if 'linkedin' in handles and self._is_valid_token(self.linkedin_token, "your_linkedin_access_token_here"):
            linkedin_results = await self._crawl_linkedin_handle(handles['linkedin'], competitor_name, source)
            results.extend(linkedin_results)
        
        # Facebook crawling
        if 'facebook' in handles and self._is_valid_token(self.facebook_token, "your_facebook_access_token_here"):
            facebook_results = await self._crawl_facebook_handle(handles['facebook'], competitor_name, source)
            results.extend(facebook_results)
        
        # Instagram crawling
        if 'instagram' in handles and self._is_valid_token(self.instagram_token, "your_instagram_access_token_here"):
            instagram_results = await self._crawl_instagram_handle(handles['instagram'], competitor_name, source)
            results.extend(instagram_results)
        
        return results

    async def _crawl_competitor_profiles(self, competitor_name: str, source: Source, competitor_id: int = None) -> List[CrawlResult]:
        """Crawl profiles for a specific competitor across platforms."""
        results = []
        
        # Twitter crawling
        if self._is_valid_token(self.twitter_token, "your_twitter_bearer_token_here"):
            twitter_results = await self._crawl_twitter_profiles(competitor_name, source, competitor_id)
            results.extend(twitter_results)
        
        # LinkedIn crawling
        if self._is_valid_token(self.linkedin_token, "your_linkedin_access_token_here"):
            linkedin_results = await self._crawl_linkedin_profiles(competitor_name, source)
            results.extend(linkedin_results)
        
        # Facebook crawling
        if self._is_valid_token(self.facebook_token, "your_facebook_access_token_here"):
            facebook_results = await self._crawl_facebook_profiles(competitor_name, source)
            results.extend(facebook_results)
        
        # Instagram crawling
        if self._is_valid_token(self.instagram_token, "your_instagram_access_token_here"):
            instagram_results = await self._crawl_instagram_profiles(competitor_name, source)
            results.extend(instagram_results)
        
        return results

    async def _crawl_twitter_handle(self, username: str, competitor_name: str, source: Source, competitor_id: int = None) -> List[CrawlResult]:
        """Crawl specific Twitter handle for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            if self.anti_ban_manager:
                await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # Make real Twitter API call
            tweets = await self._fetch_twitter_user_tweets(username)
            
            for tweet_data in tweets:
                result = self._create_twitter_crawl_result(tweet_data, source, competitor_name, competitor_id)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling Twitter handle @{username} for {competitor_name}: {e}")
        
        return results

    async def _crawl_linkedin_handle(self, username: str, competitor_name: str, source: Source) -> List[CrawlResult]:
        """Crawl specific LinkedIn handle for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            if self.anti_ban_manager:
                await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # This is a simplified implementation - in production, you'd use the actual LinkedIn API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_linkedin_handle_data(username, competitor_name)
            
            for post_data in mock_posts:
                result = self._create_linkedin_crawl_result(post_data, source, competitor_name)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling LinkedIn handle {username} for {competitor_name}: {e}")
        
        return results

    async def _crawl_facebook_handle(self, username: str, competitor_name: str, source: Source) -> List[CrawlResult]:
        """Crawl specific Facebook handle for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            if self.anti_ban_manager:
                await self.anti_ban_manager.delay_for_domain('facebook.com')
            
            # Use real Facebook API
            posts = await self._fetch_facebook_page_posts(username)
            
            if not posts:
                logger.warning(f"No Facebook posts found for {username}")
                return []
            
            for post_data in posts:
                result = self._create_facebook_crawl_result(post_data, source, competitor_name)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling Facebook handle {username} for {competitor_name}: {e}")
        
        return results

    async def _crawl_instagram_handle(self, username: str, competitor_name: str, source: Source) -> List[CrawlResult]:
        """Crawl specific Instagram handle for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            if self.anti_ban_manager:
                await self.anti_ban_manager.delay_for_domain('twitter.com')
            
            # This is a simplified implementation - in production, you'd use the actual Instagram API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_instagram_handle_data(username, competitor_name)
            
            for post_data in mock_posts:
                result = self._create_instagram_crawl_result(post_data, source, competitor_name)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling Instagram handle @{username} for {competitor_name}: {e}")
        
        return results

    async def _crawl_twitter_profiles(self, competitor_name: str, source: Source, competitor_id: int = None) -> List[CrawlResult]:
        """Crawl Twitter profiles and posts for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('linkedin.com')
            
            # Search for competitor mentions and posts
            search_params = {
                'query': competitor_name,
                'max_results': 50,
                'tweet.fields': 'created_at,author_id,public_metrics,context_annotations',
                'user.fields': 'name,username,verified,public_metrics'
            }
            
            # Make real Twitter API call to search for competitor mentions
            tweets = await self._search_twitter_mentions(competitor_name)
            
            for tweet_data in tweets:
                result = self._create_twitter_crawl_result(tweet_data, source, competitor_name, competitor_id)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling Twitter for {competitor_name}: {e}")
        
        return results

    async def _crawl_linkedin_profiles(self, competitor_name: str, source: Source) -> List[CrawlResult]:
        """Crawl LinkedIn profiles and posts for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('linkedin.com')
            
            # This is a simplified implementation - in production, you'd use the actual LinkedIn API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_linkedin_data(competitor_name)
            
            for post_data in mock_posts:
                result = self._create_linkedin_crawl_result(post_data, source, competitor_name)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling LinkedIn for {competitor_name}: {e}")
        
        return results

    async def _crawl_facebook_profiles(self, competitor_name: str, source: Source) -> List[CrawlResult]:
        """Crawl Facebook profiles and posts for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('facebook.com')
            
            # Search for Facebook pages matching competitor name
            pages = await self._search_facebook_pages(competitor_name)
            
            if not pages:
                logger.warning(f"No Facebook pages found for {competitor_name}")
                return []
            
            # Get posts from the first matching page
            page_id = pages[0]['id']
            posts = await self._fetch_facebook_page_posts(page_id)
            
            for post_data in posts:
                result = self._create_facebook_crawl_result(post_data, source, competitor_name)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling Facebook for {competitor_name}: {e}")
        
        return results

    async def _crawl_instagram_profiles(self, competitor_name: str, source: Source) -> List[CrawlResult]:
        """Crawl Instagram profiles and posts for a competitor."""
        results = []
        
        try:
            # Apply rate limiting
            await self.anti_ban_manager.delay_for_domain('linkedin.com')
            
            # This is a simplified implementation - in production, you'd use the actual Instagram API
            # For now, we'll create mock results to demonstrate the structure
            mock_posts = self._generate_mock_instagram_data(competitor_name)
            
            for post_data in mock_posts:
                result = self._create_instagram_crawl_result(post_data, source, competitor_name)
                if result:
                    results.append(result)
                    
        except Exception as e:
            logger.error(f"Error crawling Instagram for {competitor_name}: {e}")
        
        return results

    async def _fetch_twitter_user_tweets(self, username: str) -> List[Dict]:
        """Fetch recent tweets from a specific Twitter user with proper rate limiting."""
        if not self.twitter_token:
            logger.warning("Twitter token not available, skipping API call")
            return []
        
        max_retries = 3
        retry_count = 0
        
        while retry_count < max_retries:
            try:
                headers = {
                    'Authorization': f'Bearer {self.twitter_token}',
                    'Content-Type': 'application/json'
                }
                
                # Create SSL context that doesn't verify certificates (for development)
                ssl_context = ssl.create_default_context()
                ssl_context.check_hostname = False
                ssl_context.verify_mode = ssl.CERT_NONE
                
                connector = aiohttp.TCPConnector(ssl=ssl_context)
                
                # First, get user ID from username
                user_url = f"https://api.twitter.com/2/users/by/username/{username}"
                async with aiohttp.ClientSession(connector=connector) as session:
                    async with session.get(user_url, headers=headers) as response:
                        # Handle rate limiting
                        if response.status == 429:
                            await self._handle_twitter_rate_limit(response, retry_count)
                            retry_count += 1
                            continue
                        elif response.status != 200:
                            logger.warning(f"Failed to get user ID for @{username}: {response.status}")
                            return []
                        
                        user_data = await response.json()
                        if 'data' not in user_data:
                            logger.warning(f"No user data found for @{username}")
                            return []
                        
                        user_id = user_data['data']['id']
                    
                    # Get user's recent tweets
                    tweets_url = f"https://api.twitter.com/2/users/{user_id}/tweets"
                    params = {
                        'max_results': 10,
                        'tweet.fields': 'created_at,public_metrics,context_annotations',
                        'user.fields': 'name,username,verified'
                    }
                    
                    async with session.get(tweets_url, headers=headers, params=params) as response:
                        # Handle rate limiting
                        if response.status == 429:
                            await self._handle_twitter_rate_limit(response, retry_count)
                            retry_count += 1
                            continue
                        elif response.status != 200:
                            logger.warning(f"Failed to get tweets for @{username}: {response.status}")
                            return []
                        
                        tweets_data = await response.json()
                        if 'data' not in tweets_data:
                            logger.info(f"No tweets found for @{username}")
                            return []
                        
                        # Format tweets for our crawler
                        formatted_tweets = []
                        for tweet in tweets_data['data']:
                            formatted_tweet = {
                                'id': tweet['id'],
                                'text': tweet['text'],
                                'created_at': tweet['created_at'],
                                'author': {
                                    'username': username,
                                    'name': user_data['data'].get('name', username),
                                    'verified': user_data['data'].get('verified', False)
                                },
                                'public_metrics': tweet.get('public_metrics', {})
                            }
                            formatted_tweets.append(formatted_tweet)
                        
                        logger.info(f"Fetched {len(formatted_tweets)} tweets for @{username}")
                        return formatted_tweets
                        
            except Exception as e:
                logger.error(f"Error fetching tweets for @{username}: {e}")
                retry_count += 1
                if retry_count < max_retries:
                    await asyncio.sleep(2 ** retry_count)  # Exponential backoff
                else:
                    return []
        
        logger.warning(f"Max retries exceeded for @{username}")
        return []

    async def _search_twitter_mentions(self, competitor_name: str) -> List[Dict]:
        """Search for tweets mentioning the competitor with proper rate limiting."""
        if not self.twitter_token:
            logger.warning("Twitter token not available, skipping API call")
            return []
        
        max_retries = 3
        retry_count = 0
        
        while retry_count < max_retries:
            try:
                headers = {
                    'Authorization': f'Bearer {self.twitter_token}',
                    'Content-Type': 'application/json'
                }
                
                # Create SSL context that doesn't verify certificates (for development)
                ssl_context = ssl.create_default_context()
                ssl_context.check_hostname = False
                ssl_context.verify_mode = ssl.CERT_NONE
                
                connector = aiohttp.TCPConnector(ssl=ssl_context)
                
                # Search for tweets mentioning the competitor
                search_url = "https://api.twitter.com/2/tweets/search/recent"
                params = {
                    'query': f'"{competitor_name}"',
                    'max_results': 10,
                    'tweet.fields': 'created_at,author_id,public_metrics,context_annotations',
                    'user.fields': 'name,username,verified'
                }
                
                async with aiohttp.ClientSession(connector=connector) as session:
                    async with session.get(search_url, headers=headers, params=params) as response:
                        # Handle rate limiting
                        if response.status == 429:
                            await self._handle_twitter_rate_limit(response, retry_count)
                            retry_count += 1
                            continue
                        elif response.status != 200:
                            logger.warning(f"Failed to search tweets for '{competitor_name}': {response.status}")
                            return []
                        
                        search_data = await response.json()
                        if 'data' not in search_data:
                            logger.info(f"No tweets found mentioning '{competitor_name}'")
                            return []
                        
                        # Format tweets for our crawler
                        formatted_tweets = []
                        users = {user['id']: user for user in search_data.get('includes', {}).get('users', [])}
                        
                        for tweet in search_data['data']:
                            author_id = tweet['author_id']
                            author = users.get(author_id, {})
                            
                            formatted_tweet = {
                                'id': tweet['id'],
                                'text': tweet['text'],
                                'created_at': tweet['created_at'],
                                'author': {
                                    'username': author.get('username', 'unknown'),
                                    'name': author.get('name', 'Unknown User'),
                                    'verified': author.get('verified', False)
                                },
                                'public_metrics': tweet.get('public_metrics', {})
                            }
                            formatted_tweets.append(formatted_tweet)
                        
                        logger.info(f"Found {len(formatted_tweets)} tweets mentioning '{competitor_name}'")
                        return formatted_tweets
                        
            except Exception as e:
                logger.error(f"Error searching tweets for '{competitor_name}': {e}")
                retry_count += 1
                if retry_count < max_retries:
                    await asyncio.sleep(2 ** retry_count)  # Exponential backoff
                else:
                    return []
        
        logger.warning(f"Max retries exceeded for '{competitor_name}'")
        return []

    async def _handle_twitter_rate_limit(self, response: aiohttp.ClientResponse, retry_count: int):
        """Handle Twitter API rate limiting with exponential backoff."""
        try:
            # Parse rate limit headers
            rate_limit_limit = response.headers.get('x-rate-limit-limit')
            rate_limit_remaining = response.headers.get('x-rate-limit-remaining')
            rate_limit_reset = response.headers.get('x-rate-limit-reset')
            
            if rate_limit_reset:
                # Calculate wait time until rate limit resets
                reset_timestamp = int(rate_limit_reset)
                current_timestamp = int(datetime.now().timestamp())
                wait_time = max(0, reset_timestamp - current_timestamp)
                
                if wait_time > 0:
                    # If wait time is too long (>2 minutes), skip instead of waiting
                    if wait_time > 120:
                        logger.warning(f"Twitter rate limit hit. Wait time too long ({wait_time}s), skipping Twitter for now")
                        raise aiohttp.ClientError(f"Twitter rate limit: {wait_time}s wait time exceeds threshold")
                    else:
                        logger.warning(f"Twitter rate limit hit. Waiting {wait_time} seconds until reset (attempt {retry_count + 1})")
                        await asyncio.sleep(wait_time)
                else:
                    # Fallback to exponential backoff
                    backoff_time = min(60, 2 ** retry_count)
                    logger.warning(f"Twitter rate limit hit. Using exponential backoff: {backoff_time}s (attempt {retry_count + 1})")
                    await asyncio.sleep(backoff_time)
            else:
                # No reset header, use exponential backoff
                backoff_time = min(60, 2 ** retry_count)
                logger.warning(f"Twitter rate limit hit. Using exponential backoff: {backoff_time}s (attempt {retry_count + 1})")
                await asyncio.sleep(backoff_time)
                
        except Exception as e:
            logger.error(f"Error handling Twitter rate limit: {e}")
            # Fallback to basic delay
            await asyncio.sleep(5)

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
                            logger.warning(f"No posts found for Facebook page: {page_id_or_username}")
                        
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
            query: Search query (e.g., company name)
            limit: Maximum number of results (default: 5)
        
        Returns:
            List of page dictionaries
        """
        if not self.facebook_token:
            logger.warning("Facebook token not available, skipping API call")
            return []
        
        try:
            # Create SSL context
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
                            logger.warning(f"No Facebook pages found for query: '{query}'")
                        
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

    def _generate_mock_twitter_handle_data(self, username: str, competitor_name: str) -> List[Dict]:
        """Generate mock Twitter data for a specific handle."""
        return [
            {
                'id': f'tweet_handle_{username}_{competitor_name.lower().replace(" ", "_")}',
                'text': f'Latest update from @{username}: Exciting developments at {competitor_name}!',
                'created_at': (datetime.utcnow() - timedelta(hours=1)).isoformat(),
                'author': {
                    'username': username,
                    'name': competitor_name,
                    'verified': True
                },
                'public_metrics': {
                    'retweet_count': 25,
                    'like_count': 67,
                    'reply_count': 12
                }
            }
        ]

    def _generate_mock_linkedin_handle_data(self, username: str, competitor_name: str) -> List[Dict]:
        """Generate mock LinkedIn data for a specific handle."""
        return [
            {
                'id': f'linkedin_handle_{username}_{competitor_name.lower().replace(" ", "_")}',
                'text': f'Professional update from {competitor_name}: Industry insights and company news.',
                'created_at': (datetime.utcnow() - timedelta(hours=3)).isoformat(),
                'author': {
                    'name': competitor_name,
                    'title': 'Company Page',
                    'username': username
                },
                'engagement': {
                    'likes': 45,
                    'comments': 8,
                    'shares': 12
                }
            }
        ]

    def _generate_mock_facebook_handle_data(self, username: str, competitor_name: str) -> List[Dict]:
        """Generate mock Facebook data for a specific handle."""
        return [
            {
                'id': f'facebook_handle_{username}_{competitor_name.lower().replace(" ", "_")}',
                'message': f'Community update from {competitor_name}: Engaging with our customers and partners.',
                'created_time': (datetime.utcnow() - timedelta(hours=5)).isoformat(),
                'from': {
                    'name': competitor_name,
                    'id': f'fb_{username}',
                    'username': username
                },
                'engagement': {
                    'likes': 89,
                    'comments': 23,
                    'shares': 15
                }
            }
        ]

    def _generate_mock_instagram_handle_data(self, username: str, competitor_name: str) -> List[Dict]:
        """Generate mock Instagram data for a specific handle."""
        return [
            {
                'id': f'instagram_handle_{username}_{competitor_name.lower().replace(" ", "_")}',
                'caption': f'Visual content from @{username}: Behind the scenes at {competitor_name}!',
                'timestamp': (datetime.utcnow() - timedelta(hours=7)).isoformat(),
                'user': {
                    'username': username,
                    'full_name': competitor_name
                },
                'engagement': {
                    'likes': 156,
                    'comments': 28
                }
            }
        ]

    def _generate_mock_twitter_data(self, competitor_name: str) -> List[Dict]:
        """Generate mock Twitter data for demonstration purposes."""
        return [
            {
                'id': f'tweet_1_{competitor_name.lower()}',
                'text': f'Exciting news from {competitor_name}! We are expanding our operations.',
                'created_at': (datetime.utcnow() - timedelta(hours=2)).isoformat(),
                'author': {
                    'username': competitor_name.lower(),
                    'name': competitor_name,
                    'verified': True
                },
                'public_metrics': {
                    'retweet_count': 15,
                    'like_count': 45,
                    'reply_count': 8
                }
            }
        ]

    def _generate_mock_linkedin_data(self, competitor_name: str) -> List[Dict]:
        """Generate mock LinkedIn data for demonstration purposes."""
        return [
            {
                'id': f'linkedin_1_{competitor_name.lower()}',
                'text': f'{competitor_name} is proud to announce our latest achievements in the industry.',
                'created_at': (datetime.utcnow() - timedelta(hours=4)).isoformat(),
                'author': {
                    'name': competitor_name,
                    'title': 'CEO'
                },
                'engagement': {
                    'likes': 23,
                    'comments': 5,
                    'shares': 3
                }
            }
        ]

    def _generate_mock_facebook_data(self, competitor_name: str) -> List[Dict]:
        """Generate mock Facebook data for demonstration purposes."""
        return [
            {
                'id': f'facebook_1_{competitor_name.lower()}',
                'message': f'Thank you to all our customers! {competitor_name} continues to grow.',
                'created_time': (datetime.utcnow() - timedelta(hours=6)).isoformat(),
                'from': {
                    'name': competitor_name,
                    'id': f'fb_{competitor_name.lower()}'
                },
                'engagement': {
                    'likes': 67,
                    'comments': 12,
                    'shares': 8
                }
            }
        ]

    def _generate_mock_instagram_data(self, competitor_name: str) -> List[Dict]:
        """Generate mock Instagram data for demonstration purposes."""
        return [
            {
                'id': f'instagram_1_{competitor_name.lower()}',
                'caption': f'Behind the scenes at {competitor_name} - innovation in action!',
                'timestamp': (datetime.utcnow() - timedelta(hours=8)).isoformat(),
                'user': {
                    'username': competitor_name.lower(),
                    'full_name': competitor_name
                },
                'engagement': {
                    'likes': 89,
                    'comments': 15
                }
            }
        ]

    def _create_twitter_crawl_result(self, tweet_data: Dict, source: Source, competitor_name: str, competitor_id: int = None) -> Optional[CrawlResult]:
        """Create a CrawlResult from Twitter data."""
        try:
            published_at = datetime.fromisoformat(tweet_data['created_at'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"Twitter Post by {competitor_name} - {tweet_data['id']}",
                content=tweet_data['text'],
                url=f"https://twitter.com/{tweet_data['author']['username']}/status/{tweet_data['id']}",
                source_name=source.name if source else 'Twitter',
                source_url=f"https://twitter.com/{tweet_data['author']['username']}",
                source_type=SourceType.COMPETITOR_SOCIAL,
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                competitor_ids=[competitor_id] if competitor_id else [],
                metadata={
                    'platform': 'twitter',
                    'author': tweet_data['author'],
                    'engagement': tweet_data['public_metrics'],
                    'competitor_name': competitor_name,
                    'crawler_type': 'competitor_social_media',
                    'confidence_score': 0.8,
                    'tweet_id': tweet_data['id']
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Twitter crawl result: {e}")
            return None

    def _create_linkedin_crawl_result(self, post_data: Dict, source: Source, competitor_name: str) -> Optional[CrawlResult]:
        """Create a CrawlResult from LinkedIn data."""
        try:
            published_at = datetime.fromisoformat(post_data['created_at'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"LinkedIn Post by {competitor_name} - {post_data['id']}",
                content=post_data['text'],
                url=f"https://linkedin.com/posts/{post_data['id']}",
                source_name=source.name if source else 'LinkedIn',
                source_url=f"https://linkedin.com/company/{post_data['author'].get('username', '')}",
                source_type=SourceType.COMPETITOR_SOCIAL,
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                metadata={
                    'platform': 'linkedin',
                    'author': post_data['author'],
                    'engagement': post_data['engagement'],
                    'competitor_name': competitor_name,
                    'crawler_type': 'competitor_social_media',
                    'confidence_score': 0.8,
                    'post_id': post_data['id']
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating LinkedIn crawl result: {e}")
            return None

    def _create_facebook_crawl_result(self, post_data: Dict, source: Source, competitor_name: str) -> Optional[CrawlResult]:
        """Create a CrawlResult from Facebook data."""
        try:
            published_at = datetime.fromisoformat(post_data['created_time'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"Facebook Post by {competitor_name} - {post_data['id']}",
                content=post_data['message'],
                url=f"https://facebook.com/{post_data['from']['id']}/posts/{post_data['id']}",
                source_name=source.name if source else 'Facebook',
                source_url=f"https://facebook.com/{post_data['from']['id']}",
                source_type=SourceType.COMPETITOR_SOCIAL,
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                metadata={
                    'platform': 'facebook',
                    'author': post_data['from'],
                    'engagement': post_data['engagement'],
                    'competitor_name': competitor_name,
                    'crawler_type': 'competitor_social_media',
                    'confidence_score': 0.8,
                    'post_id': post_data['id']
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Facebook crawl result: {e}")
            return None

    def _create_instagram_crawl_result(self, post_data: Dict, source: Source, competitor_name: str) -> Optional[CrawlResult]:
        """Create a CrawlResult from Instagram data."""
        try:
            published_at = datetime.fromisoformat(post_data['timestamp'].replace('Z', '+00:00'))
            
            result = CrawlResult(
                title=f"Instagram Post by {competitor_name} - {post_data['id']}",
                content=post_data['caption'],
                url=f"https://instagram.com/p/{post_data['id']}",
                source_name=source.name if source else 'Instagram',
                source_url=f"https://instagram.com/{post_data['user'].get('username', '')}",
                source_type=SourceType.COMPETITOR_SOCIAL,
                language='en',
                content_type=ContentType.SOCIAL_POST,
                sentiment=SentimentType.NEUTRAL,
                published_at=published_at,
                captured_at=datetime.utcnow(),
                metadata={
                    'platform': 'instagram',
                    'author': post_data['user'],
                    'engagement': post_data['engagement'],
                    'competitor_name': competitor_name,
                    'crawler_type': 'competitor_social_media',
                    'confidence_score': 0.8,
                    'post_id': post_data['id']
                }
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error creating Instagram crawl result: {e}")
            return None

    def _update_crawl_stats(self, results: List[CrawlResult], start_time: datetime):
        """Update crawling statistics."""
        if results:
            self.crawl_stats['successful_crawls'] += 1
            self.crawl_stats['total_posts'] += len(results)
            
            # Update quality scores
            quality_scores = [r.metadata.get('confidence_score', 0.5) for r in results]
            self.crawl_stats['quality_scores'].extend(quality_scores)
            
            # Update response time
            response_time = (datetime.utcnow() - start_time).total_seconds()
            self.crawl_stats['response_times'].append(response_time)
        else:
            self.crawl_stats['failed_crawls'] += 1

    def get_status(self) -> Dict[str, Any]:
        """Get crawler status and statistics."""
        return {
            'crawler_type': 'competitor_social_media',
            'api_tokens_configured': {
                'twitter': bool(self.twitter_token),
                'linkedin': bool(self.linkedin_token),
                'facebook': bool(self.facebook_token),
                'instagram': bool(self.instagram_token)
            },
            'crawl_statistics': self.crawl_stats.copy(),
            'supported_source_types': ['competitor_social']
        }

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Perform the actual crawling - required by base class"""
        # Extract competitor data from source metadata if available
        competitor_data = getattr(source, 'competitor_data', None)
        return await self.crawl(source, keywords, competitor_data)

    @property
    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'competitor_social_media'

    def _update_crawl_stats(self, results: List[CrawlResult], start_time: datetime):
        """Update crawling statistics."""
        if results:
            self.crawl_stats['successful_crawls'] += 1
            self.crawl_stats['total_posts'] += len(results)
            
            # Update quality scores
            quality_scores = [r.metadata.get('confidence_score', 0.5) for r in results]
            self.crawl_stats['quality_scores'].extend(quality_scores)
            
            # Update response time
            response_time = (datetime.utcnow() - start_time).total_seconds()
            self.crawl_stats['response_times'].append(response_time)
        else:
            self.crawl_stats['failed_crawls'] += 1

    def get_status(self) -> Dict[str, Any]:
        """Get crawler status and statistics."""
        return {
            'crawler_type': 'competitor_social_media',
            'api_tokens_configured': {
                'twitter': bool(self.twitter_token),
                'linkedin': bool(self.linkedin_token),
                'facebook': bool(self.facebook_token),
                'instagram': bool(self.instagram_token)
            },
            'crawl_statistics': self.crawl_stats.copy(),
            'supported_source_types': ['competitor_social']
        }

    async def _perform_crawl(self, source: Source, headers: Dict[str, str], keywords: List[str]) -> List[CrawlResult]:
        """Perform the actual crawling - required by base class"""
        # Extract competitor data from source metadata if available
        competitor_data = getattr(source, 'competitor_data', None)
        return await self.crawl(source, keywords, competitor_data)

    @property
    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'competitor_social_media'


    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'competitor_social_media'


    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'competitor_social_media'


    def source_type(self) -> str:
        """Get the source type identifier for this crawler."""
        return 'competitor_social_media'

