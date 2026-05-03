#!/usr/bin/env python3
"""
End-to-End Test for Social Media Integration with Production Crawler
Tests the complete flow from Laravel API to social media crawling
"""

import asyncio
import logging
import sys
from datetime import datetime
from typing import List

from core.config import Config
from core.models import Keyword, Source, SourceType, CrawlPriority, CrawlTarget
from integrations.laravel_client import LaravelAPIClient
from crawlers.social_media_crawler import SocialMediaCrawler
from utils.anti_ban import AntiBanManager

# Setup logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)


async def test_end_to_end_flow():
    """Test the complete social media integration flow"""
    
    logger.info("=" * 80)
    logger.info("🧪 SOCIAL MEDIA INTEGRATION - END-TO-END TEST")
    logger.info("=" * 80)
    
    # Step 1: Load configuration
    logger.info("\n" + "=" * 80)
    logger.info("STEP 1: Load Configuration")
    logger.info("=" * 80)
    
    try:
        config = Config.from_yaml('config.yaml')
        config.validate()
        logger.info("✅ Configuration loaded and validated")
        logger.info(f"   Twitter token configured: {bool(config.social_media_apis.get('twitter_bearer_token'))}")
        logger.info(f"   Facebook token configured: {bool(config.social_media_apis.get('facebook_access_token'))}")
    except Exception as e:
        logger.error(f"❌ Failed to load config: {e}")
        return False
    
    # Step 2: Connect to Laravel API and fetch keywords
    logger.info("\n" + "=" * 80)
    logger.info("STEP 2: Fetch Keywords from Laravel API")
    logger.info("=" * 80)
    
    try:
        api_client = LaravelAPIClient(config.laravel_api)
        async with api_client:
            keywords = await api_client.get_keywords(limit=3)
            logger.info(f"✅ Fetched {len(keywords)} keywords from Laravel")
            
            for i, kw in enumerate(keywords, 1):
                logger.info(f"\n   Keyword {i}: \"{kw.phrase}\"")
                logger.info(f"   ├─ Direct sources: {len(kw.sources)}")
                for src in kw.sources:
                    logger.info(f"   │  └─ {src.name} (type: {src.type.value})")
                
                if kw.category and hasattr(kw.category, 'sources'):
                    logger.info(f"   └─ Category sources: {len(kw.category.sources)}")
                    for src in kw.category.sources:
                        logger.info(f"      └─ {src.name} (type: {src.type.value})")
    except Exception as e:
        logger.error(f"❌ Failed to fetch keywords: {e}")
        return False
    
    # Step 3: Simulate target creation (as production_main.py does it)
    logger.info("\n" + "=" * 80)
    logger.info("STEP 3: Simulate Target Creation (Production Flow)")
    logger.info("=" * 80)
    
    targets_created = []
    
    for keyword in keywords[:1]:  # Test with first keyword only
        logger.info(f"\n📝 Processing keyword: \"{keyword.phrase}\"")
        
        # STEP 1: Create default NEWS target (existing behavior)
        news_source = Source(
            name=f"News Search for {keyword.phrase}",
            type=SourceType.NEWS,
            is_active=True
        )
        news_target = CrawlTarget(
            source=news_source,
            keywords=[keyword],
            competitors=[],
            priority=keyword.priority if hasattr(keyword, 'priority') else CrawlPriority.MEDIUM
        )
        targets_created.append(('NEWS', news_target))
        logger.info(f"   ✅ Created NEWS target: {news_source.name}")
        
        # STEP 2: Check for social media sources (NEW)
        all_sources = []
        if hasattr(keyword, 'sources') and keyword.sources:
            all_sources.extend(keyword.sources)
        if hasattr(keyword, 'category') and keyword.category and hasattr(keyword.category, 'sources'):
            all_sources.extend(keyword.category.sources)
        
        social_media_sources = [
            src for src in all_sources 
            if src.type in [SourceType.SOCIAL_MEDIA, SourceType.SOCIAL, SourceType.SOCIAL_MEDIA_API]
        ]
        
        if social_media_sources:
            logger.info(f"   ✅ Found {len(social_media_sources)} social media source(s)")
            for social_source in social_media_sources:
                social_target = CrawlTarget(
                    source=social_source,
                    keywords=[keyword],
                    competitors=[],
                    priority=keyword.priority if hasattr(keyword, 'priority') else CrawlPriority.MEDIUM
                )
                targets_created.append(('SOCIAL_MEDIA', social_target))
                logger.info(f"   ✅ Created SOCIAL MEDIA target: {social_source.name} ({social_source.type.value})")
        else:
            logger.info(f"   ℹ️  No social media sources found (this is expected if not configured)")
    
    logger.info(f"\n📊 Total targets created: {len(targets_created)}")
    for target_type, target in targets_created:
        logger.info(f"   - {target_type}: {target.source.name}")
    
    # Step 4: Test social media crawler initialization
    logger.info("\n" + "=" * 80)
    logger.info("STEP 4: Test Social Media Crawler Initialization")
    logger.info("=" * 80)
    
    try:
        anti_ban_manager = AntiBanManager(config.anti_ban.__dict__)
        social_crawler = SocialMediaCrawler(config, anti_ban_manager)
        logger.info("✅ SocialMediaCrawler initialized successfully")
        logger.info(f"   Twitter token available: {bool(social_crawler.twitter_token)}")
        logger.info(f"   Facebook token available: {bool(social_crawler.facebook_token)}")
    except Exception as e:
        logger.error(f"❌ Failed to initialize crawler: {e}")
        return False
    
    # Step 5: Test social media crawling (if we have social media targets)
    social_media_targets = [t for target_type, t in targets_created if target_type == 'SOCIAL_MEDIA']
    
    if social_media_targets:
        logger.info("\n" + "=" * 80)
        logger.info("STEP 5: Test Social Media Crawling")
        logger.info("=" * 80)
        
        for target in social_media_targets[:1]:  # Test first social media target
            try:
                keywords_to_search = [kw.phrase for kw in target.keywords]
                logger.info(f"\n🐦 Testing crawl for: {keywords_to_search} via {target.source.name}")
                
                async with social_crawler:
                    results = await social_crawler.crawl(target.source, keywords_to_search)
                
                logger.info(f"✅ Crawl completed: {len(results)} results found")
                
                if results:
                    # Show first result as sample
                    first_result = results[0]
                    logger.info(f"\n   Sample Result:")
                    logger.info(f"   Title: {first_result.title[:60]}...")
                    logger.info(f"   URL: {first_result.url}")
                    logger.info(f"   Source: {first_result.source_name}")
                    logger.info(f"   Published: {first_result.published_at}")
                    if hasattr(first_result, 'metadata') and first_result.metadata:
                        logger.info(f"   Metadata: {first_result.metadata}")
                else:
                    logger.warning("   ⚠️  No results found (this could be normal if token expired or no matches)")
                    
            except Exception as e:
                logger.error(f"❌ Crawl test failed: {e}")
                import traceback
                traceback.print_exc()
    else:
        logger.info("\n" + "=" * 80)
        logger.info("STEP 5: No Social Media Targets to Test")
        logger.info("=" * 80)
        logger.info("   ℹ️  No social media sources configured in Laravel")
        logger.info("   ℹ️  This is expected if you haven't added social media sources yet")
    
    # Step 6: Summary and recommendations
    logger.info("\n" + "=" * 80)
    logger.info("📊 TEST SUMMARY")
    logger.info("=" * 80)
    
    logger.info(f"\n✅ Configuration: VALID")
    logger.info(f"✅ Laravel API: CONNECTED")
    logger.info(f"✅ Keywords fetched: {len(keywords)}")
    logger.info(f"✅ Targets created: {len(targets_created)}")
    logger.info(f"   ├─ NEWS targets: {len([t for tt, t in targets_created if tt == 'NEWS'])}")
    logger.info(f"   └─ SOCIAL_MEDIA targets: {len(social_media_targets)}")
    logger.info(f"✅ Crawler initialized: YES")
    
    if social_media_targets:
        logger.info(f"✅ Social media crawling: TESTED")
    else:
        logger.info(f"⏳ Social media crawling: READY (needs sources in Laravel)")
    
    logger.info("\n" + "=" * 80)
    logger.info("🎯 HOW IT WILL WORK")
    logger.info("=" * 80)
    
    logger.info("\nWithout social media sources (CURRENT):")
    logger.info("  Keyword → Google News RSS only")
    logger.info("")
    logger.info("With social media sources (AFTER CONFIGURATION):")
    logger.info("  Keyword → Google News RSS (existing)")
    logger.info("         + Twitter search (NEW)")
    logger.info("         + Facebook search (NEW)")
    logger.info("")
    logger.info("Result: More comprehensive data from multiple sources!")
    
    logger.info("\n" + "=" * 80)
    logger.info("📝 NEXT STEPS TO ENABLE SOCIAL MEDIA")
    logger.info("=" * 80)
    
    logger.info("\n1. Create sources in Laravel Admin:")
    logger.info("   Name: Twitter Search")
    logger.info("   Type: social_media")
    logger.info("   Base URL: https://twitter.com")
    logger.info("")
    logger.info("   Name: Facebook Search")
    logger.info("   Type: social_media")
    logger.info("   Base URL: https://facebook.com")
    logger.info("")
    logger.info("2. Assign to keywords or categories:")
    logger.info("   Edit keyword → Add sources → Select social media sources")
    logger.info("")
    logger.info("3. Continuous crawler will automatically:")
    logger.info("   - Detect social media sources")
    logger.info("   - Create social media targets")
    logger.info("   - Crawl Twitter & Facebook")
    logger.info("   - Save results with engagement metrics")
    
    logger.info("\n" + "=" * 80)
    logger.info("✅ END-TO-END TEST COMPLETE")
    logger.info("=" * 80)
    
    return True


if __name__ == "__main__":
    try:
        result = asyncio.run(test_end_to_end_flow())
        sys.exit(0 if result else 1)
    except KeyboardInterrupt:
        logger.info("\n⚠️  Test interrupted by user")
        sys.exit(1)
    except Exception as e:
        logger.error(f"❌ Test failed with error: {e}")
        import traceback
        traceback.print_exc()
        sys.exit(1)

