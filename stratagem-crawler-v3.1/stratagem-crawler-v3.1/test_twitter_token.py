#!/usr/bin/env python3
"""
Twitter API Token Test - Automated Testing
"""

import asyncio
import aiohttp
import ssl
import logging
import yaml
import urllib.parse
from datetime import datetime

# Setup logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)


async def test_twitter_token():
    """Test Twitter token from config"""
    
    logger.info("=" * 60)
    logger.info("🐦 Twitter API Token Test")
    logger.info("=" * 60)
    
    # Load token from config
    try:
        with open('config.yaml', 'r') as f:
            config = yaml.safe_load(f)
        
        twitter_token = config.get('social_media_apis', {}).get('twitter_bearer_token')
        
        if not twitter_token or twitter_token.startswith('your_'):
            logger.error("❌ Twitter token not configured in config.yaml")
            return False
        
        # Handle URL-encoded token
        try:
            decoded_token = urllib.parse.unquote(twitter_token)
            logger.info(f"✅ Loaded Twitter bearer token from config")
            logger.info(f"   Token length: {len(decoded_token)} characters")
            logger.info(f"   Token preview: {decoded_token[:30]}...")
        except Exception as e:
            logger.warning(f"⚠️ Could not decode token: {e}")
            decoded_token = twitter_token
        
    except Exception as e:
        logger.error(f"❌ Error loading config: {e}")
        return False
    
    # Test Twitter API v2
    try:
        # Create SSL context
        ssl_context = ssl.create_default_context()
        ssl_context.check_hostname = False
        ssl_context.verify_mode = ssl.CERT_NONE
        
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        
        # Test 1: User lookup (works with bearer token)
        logger.info("\n" + "=" * 60)
        logger.info("TEST 1: Token Validation (User Lookup)")
        logger.info("=" * 60)
        
        headers = {
            'Authorization': f'Bearer {decoded_token}',
            'Content-Type': 'application/json'
        }
        
        # Use a well-known active user to test token validity
        username = "elonmusk"  # Changed from "Twitter" which is suspended
        url = f"https://api.twitter.com/2/users/by/username/{username}"
        params = {
            'user.fields': 'created_at,description,public_metrics,verified'
        }
        
        # Create session for all tests
        session = aiohttp.ClientSession(connector=connector)
        
        try:
            async with session.get(url, headers=headers, params=params) as response:
                status = response.status
                
                if status == 200:
                    data = await response.json()
                    if 'data' in data:
                        user = data['data']
                        logger.info(f"✅ Token is VALID!")
                        logger.info(f"   Successfully looked up @{username}")
                        logger.info(f"   User ID: {user.get('id', 'N/A')}")
                        logger.info(f"   Name: {user.get('name', 'N/A')}")
                        logger.info(f"   Verified: {user.get('verified', False)}")
                        metrics = user.get('public_metrics', {})
                        logger.info(f"   Followers: {metrics.get('followers_count', 0):,}")
                    else:
                        logger.info(f"✅ Token is valid (limited response)")
                        logger.info(f"   Response: {data}")
                elif status == 401:
                    error_data = await response.json()
                    logger.error(f"❌ Token is INVALID or EXPIRED!")
                    logger.error(f"   Status: {status}")
                    
                    if 'errors' in error_data:
                        for error in error_data['errors']:
                            logger.error(f"   Error: {error.get('message', 'Unknown error')}")
                    
                    # Provide guidance
                    logger.info("\n💡 To fix this:")
                    logger.info("   1. Go to: https://developer.twitter.com/en/portal/dashboard")
                    logger.info("   2. Select your app")
                    logger.info("   3. Go to 'Keys and tokens'")
                    logger.info("   4. Generate a new Bearer Token")
                    logger.info("   5. Update config.yaml line 196")
                    
                    return False
                elif status == 429:
                    logger.error(f"❌ Rate limit exceeded!")
                    logger.error("   Wait a few minutes and try again")
                    return False
                elif status == 403:
                    error_data = await response.json()
                    logger.error(f"❌ Access forbidden!")
                    logger.error(f"   Your app might not have proper permissions")
                    logger.error(f"   Error: {error_data}")
                    
                    logger.info("\n💡 To fix this:")
                    logger.info("   1. Go to: https://developer.twitter.com/en/portal/dashboard")
                    logger.info("   2. Check your app's access level")
                    logger.info("   3. Ensure you have at least 'Elevated' access for better API limits")
                    
                    return False
                else:
                    error_data = await response.json()
                    logger.error(f"❌ Unexpected error!")
                    logger.error(f"   Status: {status}")
                    logger.error(f"   Response: {error_data}")
                    await session.close()
                    return False
            
            # Test 2: Search for recent tweets
            logger.info("\n" + "=" * 60)
            logger.info("TEST 2: Search Recent Tweets (testing 'AI')")
            logger.info("=" * 60)
            
            url = "https://api.twitter.com/2/tweets/search/recent"
            params = {
                'query': 'AI',
                'max_results': 10,
                'tweet.fields': 'created_at,author_id,public_metrics'
            }
            
            async with session.get(url, headers=headers, params=params) as response:
                status = response.status
                
                if status == 200:
                    data = await response.json()
                    
                    if 'data' in data and data['data']:
                        tweets = data['data']
                        logger.info(f"✅ Search successful! Found {len(tweets)} tweets")
                        
                        # Show first 2 tweets
                        for i, tweet in enumerate(tweets[:2], 1):
                            logger.info(f"\n   Tweet {i}:")
                            text = tweet.get('text', 'No text')
                            if len(text) > 80:
                                text = text[:80] + '...'
                            logger.info(f"   Text: {text}")
                            logger.info(f"   Created: {tweet.get('created_at', 'N/A')}")
                            
                            metrics = tweet.get('public_metrics', {})
                            logger.info(f"   Likes: {metrics.get('like_count', 0)}, "
                                      f"Retweets: {metrics.get('retweet_count', 0)}, "
                                      f"Replies: {metrics.get('reply_count', 0)}")
                        
                        logger.info(f"\n   ... and {len(tweets) - 2} more tweets")
                    else:
                        logger.warning(f"⚠️ No tweets found for query 'AI'")
                        logger.info("   This might indicate limited API access")
                elif status == 403:
                    error_data = await response.json()
                    logger.error(f"❌ Access forbidden!")
                    logger.error(f"   Your app might not have 'Tweet.read' permission")
                    logger.error(f"   Error: {error_data}")
                    
                    logger.info("\n💡 To fix this:")
                    logger.info("   1. Go to your Twitter app settings")
                    logger.info("   2. Check 'App permissions'")
                    logger.info("   3. Ensure 'Read' permission is enabled")
                    logger.info("   4. You may need to regenerate the bearer token")
                elif status == 429:
                    logger.warning(f"⚠️ Rate limit hit on search")
                    logger.info("   This is normal - Twitter has strict rate limits")
                else:
                    error_data = await response.json()
                    logger.warning(f"⚠️ Search failed with status {status}")
                    logger.warning(f"   Response: {error_data}")
            
            # Test 3: Get tweets from a specific user
            logger.info("\n" + "=" * 60)
            logger.info("TEST 3: User Tweets Lookup (testing @openai)")
            logger.info("=" * 60)
            
            # First get user ID
            username = "openai"  # Changed from Twitter (suspended)
            url = f"https://api.twitter.com/2/users/by/username/{username}"
            
            async with session.get(url, headers=headers) as response:
                if response.status == 200:
                    user_data = await response.json()
                    user_id = user_data['data']['id']
                    
                    # Now get tweets
                    tweets_url = f"https://api.twitter.com/2/users/{user_id}/tweets"
                    tweets_params = {
                        'max_results': 5,
                        'tweet.fields': 'created_at,public_metrics'
                    }
                    
                    async with session.get(tweets_url, headers=headers, params=tweets_params) as tweets_response:
                        if tweets_response.status == 200:
                            tweets_data = await tweets_response.json()
                            
                            if 'data' in tweets_data and tweets_data['data']:
                                tweets = tweets_data['data']
                                logger.info(f"✅ Retrieved {len(tweets)} tweets from @{username}")
                                
                                # Show first tweet
                                tweet = tweets[0]
                                text = tweet.get('text', 'No text')
                                if len(text) > 100:
                                    text = text[:100] + '...'
                                logger.info(f"\n   Latest tweet:")
                                logger.info(f"   Text: {text}")
                                metrics = tweet.get('public_metrics', {})
                                logger.info(f"   Engagement - Likes: {metrics.get('like_count', 0)}, "
                                          f"Retweets: {metrics.get('retweet_count', 0)}")
                            else:
                                logger.warning(f"   No tweets found")
                        elif tweets_response.status == 429:
                            logger.warning(f"   ⚠️ Rate limit hit (this is normal)")
                        else:
                            logger.warning(f"   Could not fetch tweets (status: {tweets_response.status})")
                else:
                    logger.warning(f"   Could not get user ID")
            
            # Test 4: Check rate limits
            logger.info("\n" + "=" * 60)
            logger.info("TEST 4: Rate Limit Status")
            logger.info("=" * 60)
            
            url = "https://api.twitter.com/2/tweets/search/recent"
            
            async with session.get(url, headers=headers, params={'query': 'test', 'max_results': 10}) as response:
                # Check rate limit headers
                rate_limit_limit = response.headers.get('x-rate-limit-limit', 'N/A')
                rate_limit_remaining = response.headers.get('x-rate-limit-remaining', 'N/A')
                rate_limit_reset = response.headers.get('x-rate-limit-reset', 'N/A')
                
                logger.info(f"   Rate Limit: {rate_limit_remaining}/{rate_limit_limit} requests remaining")
                
                if rate_limit_reset != 'N/A':
                    try:
                        reset_time = datetime.fromtimestamp(int(rate_limit_reset))
                        logger.info(f"   Resets at: {reset_time}")
                    except:
                        logger.info(f"   Reset timestamp: {rate_limit_reset}")
            
            logger.info("\n" + "=" * 60)
            logger.info("✅ All tests completed successfully!")
            logger.info("=" * 60)
            logger.info("\n💡 Next Steps:")
            logger.info("   1. Your Twitter token is working correctly")
            logger.info("   2. You can now test crawling with the main crawler")
            logger.info("   3. Run: python3 main.py --mode=competitors --limit=1")
            logger.info("      (if you have competitors with Twitter handles)")
            
            # Check token type and provide recommendations
            logger.info("\n📝 Token Information:")
            logger.info("   Type: Bearer Token (App-only authentication)")
            logger.info("   Access Level: Public data only")
            logger.info("   Rate Limits: 450 requests per 15 minutes (typical)")
            logger.info("\n💡 Best Practices:")
            logger.info("   - Monitor rate limits in logs")
            logger.info("   - Use sparingly to avoid hitting limits")
            logger.info("   - Twitter API v2 is more restrictive than v1.1")
            
            return True
        
        finally:
            # Always close the session
            await session.close()
        
    except Exception as e:
        logger.error(f"❌ Error during testing: {e}")
        import traceback
        traceback.print_exc()
        return False


if __name__ == "__main__":
    result = asyncio.run(test_twitter_token())
    exit(0 if result else 1)

