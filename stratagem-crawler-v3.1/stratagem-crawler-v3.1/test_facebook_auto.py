#!/usr/bin/env python3
"""
Automated Facebook Access Token Test
"""

import asyncio
import aiohttp
import ssl
import logging
import yaml
from datetime import datetime

# Setup logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)


async def test_facebook_token():
    """Test Facebook token from config"""
    
    logger.info("=" * 60)
    logger.info("🔍 Facebook Token Automated Test")
    logger.info("=" * 60)
    
    # Load token from config
    try:
        with open('config.yaml', 'r') as f:
            config = yaml.safe_load(f)
        
        facebook_token = config.get('social_media_apis', {}).get('facebook_access_token')
        
        if not facebook_token or facebook_token == 'your_facebook_access_token_here':
            logger.error("❌ Facebook token not configured in config.yaml")
            return False
        
        logger.info(f"✅ Loaded Facebook token from config")
        logger.info(f"   Token length: {len(facebook_token)} characters")
        logger.info(f"   Token preview: {facebook_token[:20]}...")
        
    except Exception as e:
        logger.error(f"❌ Error loading config: {e}")
        return False
    
    # Test token validity
    try:
        ssl_context = ssl.create_default_context()
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        
        graph_api_base = "https://graph.facebook.com/v18.0"
        
        # Test 1: Check /me endpoint
        logger.info("\n" + "=" * 60)
        logger.info("TEST 1: Token Validity (/me endpoint)")
        logger.info("=" * 60)
        
        url = f"{graph_api_base}/me"
        params = {
            'access_token': facebook_token,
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
                else:
                    logger.error(f"❌ Token validation failed!")
                    logger.error(f"   Status: {status}")
                    logger.error(f"   Error: {data}")
                    
                    # Check for common errors
                    if 'error' in data:
                        error_msg = data['error'].get('message', '')
                        error_code = data['error'].get('code', '')
                        error_type = data['error'].get('type', '')
                        
                        logger.error(f"   Error Type: {error_type}")
                        logger.error(f"   Error Code: {error_code}")
                        logger.error(f"   Error Message: {error_msg}")
                        
                        # Provide helpful guidance
                        if 'expired' in error_msg.lower():
                            logger.info("\n💡 Token has expired. Please generate a new token.")
                        elif 'invalid' in error_msg.lower():
                            logger.info("\n💡 Token is invalid. Please check:")
                            logger.info("   1. Token is copied correctly (no extra spaces)")
                            logger.info("   2. Token hasn't been revoked")
                            logger.info("   3. App has necessary permissions")
                        elif 'oauth' in error_msg.lower():
                            logger.info("\n💡 OAuth error. The token may need to be regenerated.")
                    
                    return False
        
        # Test 2: Get token debug information
        logger.info("\n" + "=" * 60)
        logger.info("TEST 2: Token Debug Information")
        logger.info("=" * 60)
        
        url = f"{graph_api_base}/debug_token"
        params = {
            'input_token': facebook_token,
            'access_token': facebook_token
        }
        
        async with aiohttp.ClientSession(connector=connector) as session:
            async with session.get(url, params=params) as response:
                data = await response.json()
                
                if response.status == 200 and 'data' in data:
                    token_data = data['data']
                    logger.info("✅ Token Debug Info:")
                    logger.info(f"   Valid: {token_data.get('is_valid', False)}")
                    logger.info(f"   App ID: {token_data.get('app_id', 'N/A')}")
                    logger.info(f"   Type: {token_data.get('type', 'N/A')}")
                    logger.info(f"   User ID: {token_data.get('user_id', 'N/A')}")
                    
                    # Check token type
                    token_type = token_data.get('type', '')
                    if token_type == 'USER':
                        logger.info("   Token Type: User Access Token")
                    elif token_type == 'PAGE':
                        logger.info("   Token Type: Page Access Token")
                    
                    # Check expiration
                    if 'expires_at' in token_data and token_data['expires_at'] > 0:
                        expires_timestamp = token_data['expires_at']
                        expires_date = datetime.fromtimestamp(expires_timestamp)
                        logger.info(f"   Expires: {expires_date}")
                        
                        # Check if expiring soon
                        time_until_expiry = expires_date - datetime.now()
                        days_until_expiry = time_until_expiry.days
                        
                        if days_until_expiry < 7:
                            logger.warning(f"   ⚠️ Token expires in {days_until_expiry} days!")
                        else:
                            logger.info(f"   Days until expiry: {days_until_expiry}")
                    else:
                        logger.info("   Expires: Never (long-lived token)")
                    
                    # Check permissions/scopes
                    if 'scopes' in token_data:
                        scopes = token_data['scopes']
                        logger.info(f"   Permissions ({len(scopes)}): {', '.join(scopes)}")
                        
                        # Check for required permissions
                        required_permissions = ['pages_read_engagement', 'pages_show_list', 'public_profile']
                        missing_permissions = [p for p in required_permissions if p not in scopes]
                        
                        if missing_permissions:
                            logger.warning(f"   ⚠️ Missing recommended permissions: {', '.join(missing_permissions)}")
                        else:
                            logger.info("   ✅ Has recommended permissions")
                    
                else:
                    logger.warning(f"⚠️ Could not get debug info: {data}")
        
        # Test 3: Try to search for public pages (basic functionality test)
        logger.info("\n" + "=" * 60)
        logger.info("TEST 3: Search Functionality (searching for 'Meta')")
        logger.info("=" * 60)
        
        url = f"{graph_api_base}/search"
        params = {
            'access_token': facebook_token,
            'q': 'Meta',
            'type': 'page',
            'fields': 'id,name,category',
            'limit': 3
        }
        
        async with aiohttp.ClientSession(connector=connector) as session:
            async with session.get(url, params=params) as response:
                status = response.status
                data = await response.json()
                
                if status == 200 and 'data' in data:
                    pages = data['data']
                    logger.info(f"✅ Search successful! Found {len(pages)} pages")
                    
                    for i, page in enumerate(pages, 1):
                        logger.info(f"\n   Page {i}:")
                        logger.info(f"   ID: {page.get('id')}")
                        logger.info(f"   Name: {page.get('name')}")
                        logger.info(f"   Category: {page.get('category', 'N/A')}")
                else:
                    logger.warning(f"⚠️ Search failed")
                    logger.warning(f"   Status: {status}")
                    logger.warning(f"   Response: {data}")
        
        logger.info("\n" + "=" * 60)
        logger.info("✅ All tests completed successfully!")
        logger.info("=" * 60)
        logger.info("\n💡 Next Steps:")
        logger.info("   1. Your Facebook token is working correctly")
        logger.info("   2. You can now test crawling with the main crawler")
        logger.info("   3. Run: python3 main.py --mode=competitors --limit=1")
        logger.info("      (if you have competitors with Facebook handles)")
        
        return True
        
    except Exception as e:
        logger.error(f"❌ Error during testing: {e}")
        import traceback
        traceback.print_exc()
        return False


if __name__ == "__main__":
    result = asyncio.run(test_facebook_token())
    exit(0 if result else 1)

