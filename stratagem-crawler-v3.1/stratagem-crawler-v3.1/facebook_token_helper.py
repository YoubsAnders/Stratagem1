#!/usr/bin/env python3
"""
Facebook Token Helper - Exchange short-lived token for long-lived token
"""

import asyncio
import aiohttp
import ssl
import json
import sys
from typing import Dict, Optional


async def exchange_token(app_id: str, app_secret: str, short_lived_token: str) -> Optional[Dict]:
    """
    Exchange a short-lived token for a long-lived token (60 days)
    
    Args:
        app_id: Your Facebook App ID
        app_secret: Your Facebook App Secret
        short_lived_token: Short-lived user access token
    
    Returns:
        Dict with long-lived token info or None if failed
    """
    print("🔄 Exchanging short-lived token for long-lived token...")
    
    try:
        ssl_context = ssl.create_default_context()
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        
        url = "https://graph.facebook.com/v18.0/oauth/access_token"
        params = {
            'grant_type': 'fb_exchange_token',
            'client_id': app_id,
            'client_secret': app_secret,
            'fb_exchange_token': short_lived_token
        }
        
        async with aiohttp.ClientSession(connector=connector) as session:
            async with session.get(url, params=params) as response:
                data = await response.json()
                
                if response.status == 200 and 'access_token' in data:
                    print("✅ Successfully exchanged token!")
                    print(f"   New token: {data['access_token'][:50]}...")
                    print(f"   Expires in: {data.get('expires_in', 'N/A')} seconds")
                    
                    # Calculate days
                    if 'expires_in' in data:
                        days = data['expires_in'] // (24 * 3600)
                        print(f"   (~{days} days)")
                    
                    return data
                else:
                    print(f"❌ Failed to exchange token!")
                    print(f"   Response: {json.dumps(data, indent=2)}")
                    return None
                    
    except Exception as e:
        print(f"❌ Error exchanging token: {e}")
        return None


async def get_page_tokens(user_access_token: str) -> Optional[list]:
    """
    Get page access tokens (never expire) for pages managed by the user
    
    Args:
        user_access_token: Long-lived user access token
    
    Returns:
        List of pages with their tokens
    """
    print("📄 Getting page access tokens...")
    
    try:
        ssl_context = ssl.create_default_context()
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        
        url = "https://graph.facebook.com/v18.0/me/accounts"
        params = {
            'access_token': user_access_token
        }
        
        async with aiohttp.ClientSession(connector=connector) as session:
            async with session.get(url, params=params) as response:
                data = await response.json()
                
                if response.status == 200 and 'data' in data:
                    pages = data['data']
                    
                    if not pages:
                        print("⚠️ No pages found. You need to manage at least one Facebook page.")
                        return []
                    
                    print(f"✅ Found {len(pages)} page(s)!")
                    
                    for i, page in enumerate(pages, 1):
                        print(f"\n   Page {i}:")
                        print(f"   Name: {page['name']}")
                        print(f"   ID: {page['id']}")
                        print(f"   Token: {page['access_token'][:50]}...")
                        print(f"   Category: {page.get('category', 'N/A')}")
                    
                    return pages
                else:
                    print(f"❌ Failed to get pages!")
                    print(f"   Response: {json.dumps(data, indent=2)}")
                    return None
                    
    except Exception as e:
        print(f"❌ Error getting page tokens: {e}")
        return None


async def debug_token(access_token: str, input_token: Optional[str] = None) -> Optional[Dict]:
    """
    Debug an access token to check its validity and details
    
    Args:
        access_token: Token to use for the API call (app token or user token)
        input_token: Token to debug (if None, debugs the access_token itself)
    
    Returns:
        Token debug information
    """
    if input_token is None:
        input_token = access_token
    
    print(f"🔍 Debugging token...")
    
    try:
        ssl_context = ssl.create_default_context()
        connector = aiohttp.TCPConnector(ssl=ssl_context)
        
        url = "https://graph.facebook.com/v18.0/debug_token"
        params = {
            'input_token': input_token,
            'access_token': access_token
        }
        
        async with aiohttp.ClientSession(connector=connector) as session:
            async with session.get(url, params=params) as response:
                data = await response.json()
                
                if response.status == 200 and 'data' in data:
                    token_info = data['data']
                    
                    print("✅ Token Information:")
                    print(f"   Valid: {token_info.get('is_valid', False)}")
                    print(f"   Type: {token_info.get('type', 'N/A')}")
                    print(f"   App ID: {token_info.get('app_id', 'N/A')}")
                    print(f"   User ID: {token_info.get('user_id', 'N/A')}")
                    
                    if 'expires_at' in token_info and token_info['expires_at'] > 0:
                        from datetime import datetime
                        expires_date = datetime.fromtimestamp(token_info['expires_at'])
                        print(f"   Expires: {expires_date}")
                    else:
                        print(f"   Expires: Never")
                    
                    if 'scopes' in token_info:
                        print(f"   Permissions: {', '.join(token_info['scopes'])}")
                    
                    return token_info
                else:
                    print(f"❌ Failed to debug token!")
                    print(f"   Response: {json.dumps(data, indent=2)}")
                    return None
                    
    except Exception as e:
        print(f"❌ Error debugging token: {e}")
        return None


async def interactive_mode():
    """Interactive mode for token operations"""
    print("=" * 70)
    print("Facebook Token Helper - Interactive Mode")
    print("=" * 70)
    print("\nWhat would you like to do?")
    print("1. Exchange short-lived token for long-lived token (60 days)")
    print("2. Get page access tokens (never expire)")
    print("3. Debug/check a token")
    print("4. Full setup (exchange + get page tokens)")
    
    choice = input("\nEnter your choice (1-4): ").strip()
    
    if choice == '1':
        print("\n" + "=" * 70)
        print("Exchange Short-Lived Token")
        print("=" * 70)
        print("\nYou need:")
        print("  1. Your Facebook App ID")
        print("  2. Your Facebook App Secret")
        print("  3. A short-lived user access token")
        print("\nGet these from: https://developers.facebook.com/apps/")
        
        app_id = input("\nEnter App ID: ").strip()
        app_secret = input("Enter App Secret: ").strip()
        short_token = input("Enter short-lived token: ").strip()
        
        result = await exchange_token(app_id, app_secret, short_token)
        
        if result and 'access_token' in result:
            print("\n" + "=" * 70)
            print("✅ SUCCESS! Copy this long-lived token to your config.yaml:")
            print("=" * 70)
            print(f"\n{result['access_token']}\n")
            
    elif choice == '2':
        print("\n" + "=" * 70)
        print("Get Page Access Tokens")
        print("=" * 70)
        print("\nYou need a user access token (short or long-lived)")
        
        user_token = input("\nEnter user access token: ").strip()
        
        pages = await get_page_tokens(user_token)
        
        if pages:
            print("\n" + "=" * 70)
            print("✅ Page tokens are listed above.")
            print("   These tokens NEVER expire (recommended for production)")
            print("=" * 70)
            
    elif choice == '3':
        print("\n" + "=" * 70)
        print("Debug Token")
        print("=" * 70)
        
        token = input("\nEnter token to debug: ").strip()
        
        await debug_token(token)
        
    elif choice == '4':
        print("\n" + "=" * 70)
        print("Full Setup - Exchange + Get Page Tokens")
        print("=" * 70)
        print("\nYou need:")
        print("  1. Your Facebook App ID")
        print("  2. Your Facebook App Secret")
        print("  3. A short-lived user access token")
        
        app_id = input("\nEnter App ID: ").strip()
        app_secret = input("Enter App Secret: ").strip()
        short_token = input("Enter short-lived token: ").strip()
        
        # Step 1: Exchange token
        print("\n" + "-" * 70)
        print("Step 1: Exchanging for long-lived token...")
        print("-" * 70)
        
        result = await exchange_token(app_id, app_secret, short_token)
        
        if not result or 'access_token' not in result:
            print("\n❌ Failed to exchange token. Cannot continue.")
            return
        
        long_lived_token = result['access_token']
        
        # Step 2: Get page tokens
        print("\n" + "-" * 70)
        print("Step 2: Getting page access tokens...")
        print("-" * 70)
        
        pages = await get_page_tokens(long_lived_token)
        
        if pages:
            print("\n" + "=" * 70)
            print("✅ SETUP COMPLETE!")
            print("=" * 70)
            print("\nYou have two options for config.yaml:")
            print("\n1. User Token (60 days, broader access):")
            print(f"   {long_lived_token}")
            print("\n2. Page Token (never expires, recommended):")
            if pages:
                print(f"   {pages[0]['access_token']}")
            print("\nRecommendation: Use the Page Token for production!")
            print("=" * 70)
    else:
        print("\n❌ Invalid choice")


def main():
    """Main entry point"""
    import sys
    
    if len(sys.argv) > 1:
        # Command line mode
        if sys.argv[1] == 'exchange' and len(sys.argv) == 5:
            app_id = sys.argv[2]
            app_secret = sys.argv[3]
            short_token = sys.argv[4]
            asyncio.run(exchange_token(app_id, app_secret, short_token))
        elif sys.argv[1] == 'pages' and len(sys.argv) == 3:
            user_token = sys.argv[2]
            asyncio.run(get_page_tokens(user_token))
        elif sys.argv[1] == 'debug' and len(sys.argv) == 3:
            token = sys.argv[2]
            asyncio.run(debug_token(token))
        else:
            print("Usage:")
            print("  Interactive mode:  python3 facebook_token_helper.py")
            print("  Exchange token:    python3 facebook_token_helper.py exchange <app_id> <app_secret> <short_token>")
            print("  Get page tokens:   python3 facebook_token_helper.py pages <user_token>")
            print("  Debug token:       python3 facebook_token_helper.py debug <token>")
    else:
        # Interactive mode
        asyncio.run(interactive_mode())


if __name__ == "__main__":
    main()

