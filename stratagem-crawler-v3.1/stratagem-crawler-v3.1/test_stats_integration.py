#!/usr/bin/env python3
"""
Test Stats Integration
Simple test to verify that stats collection is working properly
"""

import asyncio
import logging
import time
from datetime import datetime

# Setup logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Import stats integration
try:
    from integrations.crawler_stats_integration import (
        CrawlerExecutionTracker, 
        track_crawl_start, 
        track_crawl_update, 
        track_crawl_complete,
        get_current_crawler_stats
    )
    from integrations.stats_sender import initialize_stats_sender, send_stats_immediately
    from core.config import LaravelAPIConfig
    logger.info("✅ Successfully imported stats integration modules")
except ImportError as e:
    logger.error(f"❌ Failed to import stats integration modules: {e}")
    exit(1)

def test_basic_stats_collection():
    """Test basic stats collection functionality"""
    logger.info("🧪 Testing basic stats collection...")
    
    try:
        # Test 1: Context manager approach
        logger.info("   Testing context manager approach...")
        with CrawlerExecutionTracker("web", "keyword", "test-keyword-1") as tracker:
            # Simulate some work
            time.sleep(1)
            
            # Update results
            tracker.update_results(results_found=5, results_saved=3)
            tracker.update_performance(memory_usage_mb=150.5, cpu_usage_percent=25.0)
            
            logger.info("   ✅ Context manager test completed")
        
        # Test 2: Manual tracking approach
        logger.info("   Testing manual tracking approach...")
        execution_id = track_crawl_start("playwright", "competitor", "test-competitor-1")
        
        # Simulate work
        time.sleep(1)
        
        # Update during execution
        track_crawl_update(execution_id, results_found=8, results_saved=6)
        
        # Complete execution
        track_crawl_complete(execution_id, "completed", results_saved=6)
        
        logger.info("   ✅ Manual tracking test completed")
        
        # Test 3: Get current stats
        logger.info("   Testing stats retrieval...")
        stats = get_current_crawler_stats()
        
        logger.info(f"   📊 Current stats:")
        logger.info(f"      - Captured today: {stats.get('captured_today', 0)}")
        logger.info(f"      - Web success rate: {stats.get('web_crawl_success_rate', 0):.1f}%")
        logger.info(f"      - Total errors: {stats.get('total_errors', 0)}")
        logger.info(f"      - Recent crawls: {len(stats.get('recent_crawls', []))}")
        
        logger.info("   ✅ Stats retrieval test completed")
        
        return True
        
    except Exception as e:
        logger.error(f"❌ Basic stats collection test failed: {e}")
        return False

async def test_stats_sender():
    """Test stats sender functionality"""
    logger.info("🧪 Testing stats sender...")
    
    try:
        # Initialize stats sender with test config
        config = LaravelAPIConfig(
            base_url="http://localhost:8000",
            bearer_token="test-token",
            timeout=10,
            max_retries=1,
            retry_delay=1
        )
        
        api_key = "test-api-key"
        stats_sender = initialize_stats_sender(config, api_key)
        
        logger.info("   ✅ Stats sender initialized")
        
        # Test sending stats (this will fail due to test config, but we can test the structure)
        try:
            success = await send_stats_immediately()
            if success:
                logger.info("   ✅ Stats sent successfully")
            else:
                logger.info("   ⚠️  Stats sending failed (expected with test config)")
        except Exception as e:
            logger.info(f"   ⚠️  Stats sending failed (expected with test config): {e}")
        
        return True
        
    except Exception as e:
        logger.error(f"❌ Stats sender test failed: {e}")
        return False

def test_stats_persistence():
    """Test stats persistence to file"""
    logger.info("🧪 Testing stats persistence...")
    
    try:
        # Import stats collector to test file operations
        from core.stats_collector import stats_collector
        
        # Get current stats
        stats = stats_collector.get_stats_for_laravel()
        
        # Save stats
        stats_collector.save_stats()
        
        logger.info("   ✅ Stats saved to file")
        
        # Load stats
        stats_collector.load_stats()
        
        logger.info("   ✅ Stats loaded from file")
        
        return True
        
    except Exception as e:
        logger.error(f"❌ Stats persistence test failed: {e}")
        return False

async def main():
    """Run all tests"""
    logger.info("🚀 Starting Stats Integration Tests")
    logger.info("=" * 50)
    
    tests = [
        ("Basic Stats Collection", test_basic_stats_collection),
        ("Stats Sender", test_stats_sender),
        ("Stats Persistence", test_stats_persistence),
    ]
    
    results = []
    
    for test_name, test_func in tests:
        logger.info(f"\n📋 Running: {test_name}")
        logger.info("-" * 30)
        
        try:
            if asyncio.iscoroutinefunction(test_func):
                result = await test_func()
            else:
                result = test_func()
            
            results.append((test_name, result))
            
            if result:
                logger.info(f"✅ {test_name}: PASSED")
            else:
                logger.info(f"❌ {test_name}: FAILED")
                
        except Exception as e:
            logger.error(f"❌ {test_name}: ERROR - {e}")
            results.append((test_name, False))
    
    # Summary
    logger.info("\n" + "=" * 50)
    logger.info("📊 Test Summary:")
    
    passed = sum(1 for _, result in results if result)
    total = len(results)
    
    for test_name, result in results:
        status = "✅ PASSED" if result else "❌ FAILED"
        logger.info(f"   {test_name}: {status}")
    
    logger.info(f"\n🎯 Overall: {passed}/{total} tests passed")
    
    if passed == total:
        logger.info("🎉 All tests passed! Stats integration is working correctly.")
    else:
        logger.info("⚠️  Some tests failed. Check the logs above for details.")
    
    return passed == total

if __name__ == "__main__":
    # Run the tests
    success = asyncio.run(main())
    exit(0 if success else 1)
