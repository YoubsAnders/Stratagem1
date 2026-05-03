#!/usr/bin/env python3
"""
Quick test to compare scope difference between CM vs FR/US approaches
"""

import asyncio
import logging
from crawlers.google_news_rss import GoogleNewsRSSCollector

# Configure logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')
logger = logging.getLogger(__name__)

async def test_scope_difference():
    """Compare CM vs FR/US scope"""
    
    # Initialize collector with no date filtering for maximum results
    collector = GoogleNewsRSSCollector(max_entries=50, timeout=15)
    collector.freshness_enabled = False
    
    test_query = "Cameroun"  # General term that should have results
    
    logger.info("🚀 Testing Scope Difference: CM vs FR/US")
    logger.info("=" * 60)
    
    # Test CM approach
    logger.info("📍 Testing CM approach (Cameroon-focused)")
    cm_results = []
    
    try:
        cm_en = await collector.collect_news(test_query, language="en", country="CM")
        cm_fr = await collector.collect_news(test_query, language="fr", country="CM")
        cm_results = cm_en + cm_fr
        
        # Remove duplicates
        seen_urls = set()
        unique_cm = []
        for entry in cm_results:
            if entry.url not in seen_urls:
                seen_urls.add(entry.url)
                unique_cm.append(entry)
        
        logger.info(f"✅ CM approach: {len(unique_cm)} unique articles")
        
        # Analyze sources
        cm_sources = set(entry.source for entry in unique_cm)
        logger.info(f"📰 CM sources: {len(cm_sources)} unique sources")
        for source in list(cm_sources)[:5]:  # Show first 5 sources
            logger.info(f"   - {source}")
        
    except Exception as e:
        logger.error(f"❌ CM approach failed: {e}")
    
    # Reset collector stats
    collector.reset_statistics()
    
    # Test FR/US approach
    logger.info("\n🌍 Testing FR/US approach (Global)")
    fr_us_results = []
    
    try:
        fr_fr = await collector.collect_news(test_query, language="fr", country="FR")
        us_en = await collector.collect_news(test_query, language="en", country="US")
        fr_us_results = fr_fr + us_en
        
        # Remove duplicates
        seen_urls = set()
        unique_fr_us = []
        for entry in fr_us_results:
            if entry.url not in seen_urls:
                seen_urls.add(entry.url)
                unique_fr_us.append(entry)
        
        logger.info(f"✅ FR/US approach: {len(unique_fr_us)} unique articles")
        
        # Analyze sources
        fr_us_sources = set(entry.source for entry in unique_fr_us)
        logger.info(f"📰 FR/US sources: {len(fr_us_sources)} unique sources")
        for source in list(fr_us_sources)[:5]:  # Show first 5 sources
            logger.info(f"   - {source}")
        
    except Exception as e:
        logger.error(f"❌ FR/US approach failed: {e}")
    
    # Compare results
    logger.info("\n📊 Comparison Summary:")
    logger.info("=" * 60)
    logger.info(f"CM approach:    {len(unique_cm) if 'unique_cm' in locals() else 0} articles, {len(cm_sources) if 'cm_sources' in locals() else 0} sources")
    logger.info(f"FR/US approach: {len(unique_fr_us) if 'unique_fr_us' in locals() else 0} articles, {len(fr_us_sources) if 'fr_us_sources' in locals() else 0} sources")
    
    if 'unique_cm' in locals() and 'unique_fr_us' in locals():
        if len(unique_fr_us) > len(unique_cm):
            improvement = ((len(unique_fr_us) - len(unique_cm)) / len(unique_cm)) * 100
            logger.info(f"📈 FR/US approach provides {improvement:.1f}% more content")
        else:
            logger.info("📉 CM approach provides more content (unexpected!)")

if __name__ == "__main__":
    asyncio.run(test_scope_difference())
