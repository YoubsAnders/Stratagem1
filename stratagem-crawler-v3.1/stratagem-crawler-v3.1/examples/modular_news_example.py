#!/usr/bin/env python3
"""
Modular News Sources Example
Shows how to use the new modular news crawler system
"""

import asyncio
import logging
import sys
import os

# Add the parent directory to the path
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from crawlers.news_sources.optimized_generic_resolver import OptimizedGenericNewsResolver, NewsSearchParams

# Configure logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

async def test_modular_news_system():
    """Test the modular news system with free sources prioritized"""
    print("🚀 Modular News Sources Test")
    print("=" * 50)
    
    # Configuration prioritizing free sources
    config = {
        # Free sources (high priority)
        'yahoo_rss': {
            'enabled': True,
            'timeout': 30,
            'max_results': 20,
            'priority': 1
        },
        'google_news': {
            'enabled': True,
            'timeout': 30,
            'max_results': 20,
            'priority': 2
        },
        
        # Paid sources (lower priority, fallback only)
        'newsapi': {
            'enabled': True,
            'api_key': '725901e5502c470e80c81894f6c48eb7',
            'timeout': 30,
            'max_results': 20,
            'priority': 3
        },
        # Bing News API retired as of August 11, 2025
        # 'bing_news': {
        #     'enabled': False,
        #     'api_key': '',
        #     'timeout': 30,
        #     'max_results': 20,
        #     'priority': 4
        # }
    }
    
    resolver = OptimizedGenericNewsResolver(config)
    
    print(f"📊 Available sources: {resolver.get_available_sources()}")
    print(f"🆓 Free sources: {resolver.get_free_sources()}")
    print(f"💰 Paid sources: {resolver.get_paid_sources()}")
    print()
    
    # Test search
    params = NewsSearchParams(
        query="Cameroon port terminal",
        country="CM",
        language="fr",
        max_results=15
    )
    
    print(f"🔍 Searching for: {params.query}")
    print("Priority order: Yahoo RSS → Google News → NewsAPI → Bing News")
    print()
    
    articles = await resolver.search_news(params)
    
    print(f"✅ Found {len(articles)} articles:")
    print()
    
    for i, article in enumerate(articles[:5]):
        print(f"{i+1}. {article.title}")
        print(f"   Source: {article.source} ({article.source_type})")
        print(f"   URL: {article.url}")
        print(f"   Relevance: {article.relevance_score:.2f}")
        print()
    
    # Show statistics
    stats = resolver.get_stats()
    print("📈 Statistics:")
    print(f"   Total requests: {stats['total_requests']}")
    print(f"   Successful requests: {stats['successful_requests']}")
    print(f"   Total articles: {stats['total_articles']}")
    print(f"   Free sources used: {stats['free_sources_used']}")
    print(f"   Paid sources used: {stats['paid_sources_used']}")
    print(f"   Fallback used: {stats['fallback_used']}")

async def test_individual_crawlers():
    """Test individual crawlers"""
    print("\n🔧 Individual Crawler Tests")
    print("=" * 50)
    
    # Test Yahoo RSS (Free)
    from crawlers.news_sources.yahoo_news_rss import YahooNewsRSSCrawler
    
    config = {'enabled': True, 'timeout': 30, 'max_results': 10}
    async with YahooNewsRSSCrawler(config) as crawler:
        articles = await crawler.search_news("Cameroon news", "CM", "fr", 5)
        print(f"Yahoo RSS: {len(articles)} articles")
        if articles:
            print(f"   Sample: {articles[0].title[:50]}...")
    
    # Test Google News RSS (Free)
    from crawlers.news_sources.google_news_rss import GoogleNewsRSSCrawler
    
    config = {'enabled': True, 'timeout': 30, 'max_results': 10}
    async with GoogleNewsRSSCrawler(config) as crawler:
        articles = await crawler.search_news("Cameroon news", "CM", "fr", 5)
        print(f"Google News RSS: {len(articles)} articles")
        if articles:
            print(f"   Sample: {articles[0].title[:50]}...")

async def main():
    """Run all tests"""
    try:
        await test_modular_news_system()
        await test_individual_crawlers()
        
        print("\n✅ All tests completed successfully!")
        print("\n💡 Key Benefits:")
        print("   • Free sources prioritized (Yahoo RSS, Google News)")
        print("   • Paid sources as fallback (NewsAPI, Bing News)")
        print("   • Modular design - easy to add/remove sources")
        print("   • Automatic fallback between sources")
        print("   • Comprehensive statistics and monitoring")
        
    except Exception as e:
        logger.error(f"Test failed: {e}")

if __name__ == "__main__":
    asyncio.run(main())
