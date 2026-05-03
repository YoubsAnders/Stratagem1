#!/usr/bin/env python3
"""
Test Facebook Access Token and Graph API Integration
"""

import asyncio
import aiohttp
import ssl
import logging
import yaml
from datetime import datetime
from typing import Dict, List, Optional

# Setup logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)


class FacebookTokenTester:
    """Test Facebook Graph API access with configured token"""
    
    def __init__(self, access_token: str):
        self.access_token = access_token
        self.graph_api_base = "https://graph.facebook.com/v18.0"
        
    async def test_token_validity(self) -> Dict:
        """Test if the access token is valid"""
        logger.info("🔍 Testing Facebook token validity...")
        
        try:
            # Create SSL context
            ssl_context = ssl.create_default_context()
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Test with /me endpoint (gets info about the token owner)
            url = f"{self.graph_api_base}/me"
            params = {
                'access_token': self.access_token,
                'fields': 'id,name'
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    status = response.status
                    data = await response.json()
                    
                    if status == 200:
                        logger.info(f"✅ Token is VALID!")
                        logger.info(f"   Account ID: {data.get('id', 'N/A')}")
                        logger.info(f"   Account Name: {data.get('name', 'N/A')}")
                        return {'valid': True, 'data': data}
                    else:
                        logger.error(f"❌ Token is INVALID!")
                        logger.error(f"   Status: {status}")
                        logger.error(f"   Error: {data}")
                        return {'valid': False, 'error': data}
                        
        except Exception as e:
            logger.error(f"❌ Error testing token: {e}")
            return {'valid': False, 'error': str(e)}
    
    async def get_token_info(self) -> Dict:
        """Get detailed information about the access token"""
        logger.info("🔍 Getting token information...")
        
        try:
            ssl_context = ssl.create_default_context()
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Use debug_token endpoint to get token details
            url = f"{self.graph_api_base}/debug_token"
            params = {
                'input_token': self.access_token,
                'access_token': self.access_token
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    data = await response.json()
                    
                    if response.status == 200 and 'data' in data:
                        token_data = data['data']
                        logger.info("✅ Token Information:")
                        logger.info(f"   Valid: {token_data.get('is_valid', False)}")
                        logger.info(f"   App ID: {token_data.get('app_id', 'N/A')}")
                        logger.info(f"   Type: {token_data.get('type', 'N/A')}")
                        logger.info(f"   User ID: {token_data.get('user_id', 'N/A')}")
                        
                        # Check expiration
                        if 'expires_at' in token_data:
                            expires_timestamp = token_data['expires_at']
                            expires_date = datetime.fromtimestamp(expires_timestamp)
                            logger.info(f"   Expires: {expires_date}")
                        else:
                            logger.info(f"   Expires: Never (long-lived token)")
                        
                        # Check permissions/scopes
                        if 'scopes' in token_data:
                            logger.info(f"   Permissions: {', '.join(token_data['scopes'])}")
                        
                        return token_data
                    else:
                        logger.warning(f"⚠️ Could not get token details: {data}")
                        return data
                        
        except Exception as e:
            logger.error(f"❌ Error getting token info: {e}")
            return {'error': str(e)}
    
    async def test_page_access(self, page_id_or_username: str) -> Dict:
        """Test accessing a Facebook page"""
        logger.info(f"🔍 Testing access to page: {page_id_or_username}...")
        
        try:
            ssl_context = ssl.create_default_context()
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Try to get page information
            url = f"{self.graph_api_base}/{page_id_or_username}"
            params = {
                'access_token': self.access_token,
                'fields': 'id,name,about,category,fan_count,followers_count'
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    status = response.status
                    data = await response.json()
                    
                    if status == 200:
                        logger.info(f"✅ Successfully accessed page!")
                        logger.info(f"   Page ID: {data.get('id', 'N/A')}")
                        logger.info(f"   Name: {data.get('name', 'N/A')}")
                        logger.info(f"   Category: {data.get('category', 'N/A')}")
                        logger.info(f"   Followers: {data.get('followers_count', 'N/A')}")
                        return {'success': True, 'data': data}
                    else:
                        logger.warning(f"⚠️ Could not access page")
                        logger.warning(f"   Status: {status}")
                        logger.warning(f"   Error: {data}")
                        return {'success': False, 'error': data}
                        
        except Exception as e:
            logger.error(f"❌ Error accessing page: {e}")
            return {'success': False, 'error': str(e)}
    
    async def test_page_posts(self, page_id_or_username: str, limit: int = 5) -> List[Dict]:
        """Test fetching posts from a Facebook page"""
        logger.info(f"🔍 Testing fetching posts from: {page_id_or_username}...")
        
        try:
            ssl_context = ssl.create_default_context()
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Try to get page posts
            url = f"{self.graph_api_base}/{page_id_or_username}/posts"
            params = {
                'access_token': self.access_token,
                'fields': 'id,message,created_time,permalink_url,full_picture,likes.summary(true),comments.summary(true),shares',
                'limit': limit
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    status = response.status
                    data = await response.json()
                    
                    if status == 200 and 'data' in data:
                        posts = data['data']
                        logger.info(f"✅ Successfully fetched {len(posts)} posts!")
                        
                        for i, post in enumerate(posts[:3], 1):  # Show first 3
                            logger.info(f"\n   Post {i}:")
                            logger.info(f"   ID: {post.get('id', 'N/A')}")
                            logger.info(f"   Created: {post.get('created_time', 'N/A')}")
                            message = post.get('message', 'No message')
                            if len(message) > 100:
                                message = message[:100] + '...'
                            logger.info(f"   Message: {message}")
                            
                            # Get engagement metrics
                            likes = post.get('likes', {}).get('summary', {}).get('total_count', 0)
                            comments = post.get('comments', {}).get('summary', {}).get('total_count', 0)
                            shares = post.get('shares', {}).get('count', 0)
                            logger.info(f"   Engagement - Likes: {likes}, Comments: {comments}, Shares: {shares}")
                        
                        return posts
                    else:
                        logger.warning(f"⚠️ Could not fetch posts")
                        logger.warning(f"   Status: {status}")
                        logger.warning(f"   Error: {data}")
                        return []
                        
        except Exception as e:
            logger.error(f"❌ Error fetching posts: {e}")
            return []
    
    async def search_pages(self, query: str, limit: int = 5) -> List[Dict]:
        """Test searching for Facebook pages"""
        logger.info(f"🔍 Testing search for: '{query}'...")
        
        try:
            ssl_context = ssl.create_default_context()
            connector = aiohttp.TCPConnector(ssl=ssl_context)
            
            # Search for pages
            url = f"{self.graph_api_base}/search"
            params = {
                'access_token': self.access_token,
                'q': query,
                'type': 'page',
                'fields': 'id,name,category,link',
                'limit': limit
            }
            
            async with aiohttp.ClientSession(connector=connector) as session:
                async with session.get(url, params=params) as response:
                    status = response.status
                    data = await response.json()
                    
                    if status == 200 and 'data' in data:
                        pages = data['data']
                        logger.info(f"✅ Found {len(pages)} pages!")
                        
                        for i, page in enumerate(pages, 1):
                            logger.info(f"\n   Page {i}:")
                            logger.info(f"   ID: {page.get('id', 'N/A')}")
                            logger.info(f"   Name: {page.get('name', 'N/A')}")
                            logger.info(f"   Category: {page.get('category', 'N/A')}")
                            logger.info(f"   Link: {page.get('link', 'N/A')}")
                        
                        return pages
                    else:
                        logger.warning(f"⚠️ Search failed")
                        logger.warning(f"   Status: {status}")
                        logger.warning(f"   Error: {data}")
                        return []
                        
        except Exception as e:
            logger.error(f"❌ Error searching: {e}")
            return []


async def main():
    """Main test function"""
    logger.info("=" * 60)
    logger.info("Facebook Token & Graph API Tester")
    logger.info("=" * 60)
    
    # Load token from config
    try:
        with open('config.yaml', 'r') as f:
            config = yaml.safe_load(f)
        
        facebook_token = config.get('social_media_apis', {}).get('facebook_access_token')
        
        if not facebook_token or facebook_token == 'your_facebook_access_token_here':
            logger.error("❌ Facebook token not configured in config.yaml")
            return
        
        logger.info(f"✅ Loaded Facebook token from config.yaml")
        logger.info(f"   Token preview: {facebook_token[:20]}...{facebook_token[-10:]}")
        logger.info("")
        
    except Exception as e:
        logger.error(f"❌ Error loading config: {e}")
        return
    
    # Create tester
    tester = FacebookTokenTester(facebook_token)
    
    # Test 1: Token Validity
    logger.info("\n" + "="*60)
    logger.info("TEST 1: Token Validity")
    logger.info("="*60)
    token_test = await tester.test_token_validity()
    
    if not token_test.get('valid'):
        logger.error("\n❌ Token is invalid. Cannot proceed with further tests.")
        logger.error("   Please check your token and try again.")
        return
    
    # Test 2: Token Information
    logger.info("\n" + "="*60)
    logger.info("TEST 2: Token Information")
    logger.info("="*60)
    await tester.get_token_info()
    
    # Test 3: Search for pages (generic search)
    logger.info("\n" + "="*60)
    logger.info("TEST 3: Search for Pages")
    logger.info("="*60)
    search_query = input("\nEnter a search query (or press Enter for 'technology'): ").strip()
    if not search_query:
        search_query = "technology"
    
    pages = await tester.search_pages(search_query, limit=5)
    
    # Test 4: Access specific page (if search found pages)
    if pages:
        logger.info("\n" + "="*60)
        logger.info("TEST 4: Access Specific Page")
        logger.info("="*60)
        
        page_choice = input("\nEnter page ID/username to test (or press Enter to skip): ").strip()
        if page_choice:
            await tester.test_page_access(page_choice)
            
            # Test 5: Fetch posts from page
            logger.info("\n" + "="*60)
            logger.info("TEST 5: Fetch Posts from Page")
            logger.info("="*60)
            await tester.test_page_posts(page_choice, limit=5)
    
    logger.info("\n" + "="*60)
    logger.info("✅ Testing Complete!")
    logger.info("="*60)


if __name__ == "__main__":
    asyncio.run(main())

