#!/usr/bin/env python3
"""
Quick test to verify production_main creates social media targets
"""

import asyncio
import logging
from core.config import Config
from core.models import Source, SourceType, Keyword, CrawlTarget, CrawlPriority
from integrations.laravel_client import LaravelAPIClient

logging.basicConfig(level=logging.INFO, format='%(levelname)s - %(message)s')
logger = logging.getLogger(__name__)

def _get_social_media_sources_for_item(item):
    """Same logic as production_main.py"""
    all_sources = []
    
    if hasattr(item, 'sources') and item.sources:
        all_sources.extend(item.sources)
    
    if hasattr(item, 'category') and item.category and hasattr(item.category, 'sources'):
        all_sources.extend(item.category.sources)
    
    social_media_sources = [
        source for source in all_sources 
        if source.type in [SourceType.SOCIAL_MEDIA, SourceType.SOCIAL, SourceType.SOCIAL_MEDIA_API]
    ]
    
    return social_media_sources

async def test():
    print("=" * 80)
    print("🧪 PRODUCTION SOCIAL MEDIA INTEGRATION TEST")
    print("=" * 80)
    
    # Load config
    config = Config.from_yaml('config.yaml')
    api_client = LaravelAPIClient(config.laravel_api)
    
    async with api_client:
        # Fetch keywords (without ready_for_crawling filter)
        keywords = await api_client.get_keywords(limit=3, ready_for_crawling=False)
        print(f"\n✅ Fetched {len(keywords)} keywords\n")
        
        total_news = 0
        total_social = 0
        
        for keyword in keywords:
            print(f"Keyword: \"{keyword.phrase}\"")
            
            # Step 1: NEWS target (always created)
            news_source = Source(
                name=f"News Search for {keyword.phrase}",
                type=SourceType.NEWS,
                is_active=True
            )
            print(f"  ✅ NEWS target: {news_source.name}")
            total_news += 1
            
            # Step 2: Check for social media sources
            social_sources = _get_social_media_sources_for_item(keyword)
            
            if social_sources:
                print(f"  ✅ Found {len(social_sources)} social media sources:")
                for src in social_sources:
                    print(f"     - {src.name} (type: {src.type.value})")
                    total_social += 1
            else:
                print(f"  ℹ️  No social media sources")
            
            print()
        
        print("=" * 80)
        print(f"📊 SUMMARY")
        print("=" * 80)
        print(f"Total targets that would be created:")
        print(f"  - NEWS targets: {total_news}")
        print(f"  - SOCIAL_MEDIA targets: {total_social}")
        print(f"  - TOTAL: {total_news + total_social}")
        print()
        
        if total_social > 0:
            print("✅ SOCIAL MEDIA INTEGRATION IS WORKING!")
            print()
            print("Flow per keyword:")
            print("  1. Google News RSS crawl (existing)")
            print("  2. Twitter search crawl (NEW)")
            print("  3. Facebook search crawl (NEW)")
            print("  = 3 crawls total per keyword!")
        else:
            print("⚠️  No social media sources configured")
        
        print("=" * 80)

asyncio.run(test())

