#!/usr/bin/env python3
"""
Test script for the Laravel Duplicate Detection API
Run this after implementing the Laravel endpoints to verify they work correctly.
"""

import asyncio
import aiohttp
import hashlib
import json
from datetime import datetime, timezone

# Test configuration
API_BASE_URL = "http://localhost:8000/api/v1"  # Adjust to your Laravel app URL
BEARER_TOKEN = "your-bearer-token-here"  # Replace with actual token

async def test_duplicate_api():
    """Test the duplicate detection API endpoints"""
    
    headers = {
        'Authorization': f'Bearer {BEARER_TOKEN}',
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    }
    
    # Test data
    test_content = "This is a test article about maritime shipping and port operations."
    test_title = "Maritime Shipping News"
    test_url = "https://example.com/maritime-shipping-news"
    
    # Generate hashes
    content_hash = hashlib.sha256(f"{test_title}{test_content}".encode('utf-8')).hexdigest()
    url_hash = hashlib.sha256(test_url.encode('utf-8')).hexdigest()
    
    print(f"🧪 Testing Duplicate Detection API")
    print(f"📝 Content Hash: {content_hash[:16]}...")
    print(f"🔗 URL Hash: {url_hash[:16]}...")
    print()
    
    async with aiohttp.ClientSession(headers=headers) as session:
        
        # Test 1: Check for non-existent duplicate
        print("1️⃣ Testing duplicate check (should return exists: false)")
        check_data = {
            'content_hash': content_hash,
            'url_hash': url_hash
        }
        
        try:
            async with session.post(f"{API_BASE_URL}/duplicate/check", json=check_data) as response:
                result = await response.json()
                print(f"   Status: {response.status}")
                print(f"   Response: {json.dumps(result, indent=2)}")
                print()
        except Exception as e:
            print(f"   ❌ Error: {e}")
            print()
        
        # Test 2: Save content hash
        print("2️⃣ Testing save content hash")
        save_data = {
            'content_hash': content_hash,
            'url_hash': url_hash,
            'created_at': datetime.now(timezone.utc).isoformat()
        }
        
        try:
            async with session.post(f"{API_BASE_URL}/duplicate/save-hash", json=save_data) as response:
                result = await response.json()
                print(f"   Status: {response.status}")
                print(f"   Response: {json.dumps(result, indent=2)}")
                print()
        except Exception as e:
            print(f"   ❌ Error: {e}")
            print()
        
        # Test 3: Check for existing duplicate (should return exists: true)
        print("3️⃣ Testing duplicate check (should return exists: true)")
        
        try:
            async with session.post(f"{API_BASE_URL}/duplicate/check", json=check_data) as response:
                result = await response.json()
                print(f"   Status: {response.status}")
                print(f"   Response: {json.dumps(result, indent=2)}")
                print()
        except Exception as e:
            print(f"   ❌ Error: {e}")
            print()
        
        # Test 4: Try to save same hash again (should handle gracefully)
        print("4️⃣ Testing save same hash again (should handle gracefully)")
        
        try:
            async with session.post(f"{API_BASE_URL}/duplicate/save-hash", json=save_data) as response:
                result = await response.json()
                print(f"   Status: {response.status}")
                print(f"   Response: {json.dumps(result, indent=2)}")
                print()
        except Exception as e:
            print(f"   ❌ Error: {e}")
            print()

if __name__ == "__main__":
    print("🚀 Starting Duplicate Detection API Test")
    print("=" * 50)
    
    # Update these values before running
    if BEARER_TOKEN == "your-bearer-token-here":
        print("⚠️  Please update BEARER_TOKEN and API_BASE_URL in this script before running!")
        print("   You can find your bearer token in your Laravel app's personal access tokens.")
        exit(1)
    
    asyncio.run(test_duplicate_api())
    
    print("✅ Test completed!")
    print("\n📋 Next steps:")
    print("   1. Run the migration: php artisan migrate")
    print("   2. Update your Python crawler configuration")
    print("   3. Test with actual crawler runs")
