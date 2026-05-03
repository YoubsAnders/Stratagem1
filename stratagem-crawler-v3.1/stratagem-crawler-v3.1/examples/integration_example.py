#!/usr/bin/env python3
"""
Integration Example: How to use the Enhanced News Collector
This shows how to integrate the new generic news resolver with existing code
"""

import asyncio
import logging
from crawlers.enhanced_news_collector import EnhancedNewsCollector, GoogleNewsRSSCollector
from crawlers.news_sources.optimized_generic_resolver import OptimizedGenericNewsResolver, NewsSearchParams

# Configure logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Example 1: Drop-in replacement for existing GoogleNewsRSSCollector
async def example_drop_in_replacement():
    """Example showing drop-in replacement for existing GoogleNewsRSSCollector"""
    print("🔄 Example 1: Drop-in Replacement")
    print("=" * 50)
    
    # This works exactly like the original GoogleNewsRSSCollector
    # but now uses multiple news sources with fallback
    collector = GoogleNewsRSSCollector()  # This is now EnhancedNewsCollector
    
    # Same interface as before
    articles = await collector.collect_news("Cameroon port news", "fr", "CM")
    
    print(f"Found {len(articles)} articles:")
    for i, article in enumerate(articles[:3]):
        print(f"{i+1}. {article.title}")
        print(f"   Source: {article.source} ({article.source_type.value})")
        print(f"   URL: {article.url}")
        print()

# Example 2: Using the generic resolver directly
async def example_generic_resolver():
    """Example showing direct use of GenericNewsResolver"""
    print("🔍 Example 2: Generic Resolver Direct Usage")
    print("=" * 50)
    
    # Configuration from your existing config.yaml
    config = {
        'newsapi': {
            'api_key': 'your_newsapi_key_here',
            'enabled': True
        },
        'bing_news': {
            'api_key': 'your_bing_key_here',
            'enabled': True
        },
        'yahoo_rss': {
            'enabled': True
        },
        'google_news': {
            'enabled': True
        }
    }
    
    resolver = OptimizedGenericNewsResolver(config)
    
    # Create search parameters
    params = NewsSearchParams(
        query="Douala port terminal",
        country="CM",
        language="fr",
        max_results=20
    )
    
    # Search with automatic fallback
    articles = await resolver.search_news(params)
    
    print(f"Found {len(articles)} articles:")
    for i, article in enumerate(articles[:3]):
        print(f"{i+1}. {article.title}")
        print(f"   Source: {article.source} ({article.source_type.value})")
        print(f"   URL: {article.url}")
        print()
    
    # Show statistics
    stats = resolver.get_stats()
    print(f"Statistics: {stats}")

# Example 3: Integration with existing production_main.py
async def example_production_integration():
    """Example showing how to integrate with existing production_main.py"""
    print("🏭 Example 3: Production Integration")
    print("=" * 50)
    
    # In your existing production_main.py, you can simply replace:
    # from crawlers.google_news_rss import GoogleNewsRSSCollector
    # with:
    # from crawlers.enhanced_news_collector import GoogleNewsRSSCollector
    
    # The rest of your code remains exactly the same!
    collector = GoogleNewsRSSCollector()
    
    # Your existing code works without changes
    articles = await collector.collect_news("Port Autonome", "fr", "CM")
    
    print(f"Production integration found {len(articles)} articles")
    print(f"Available sources: {collector.get_available_sources()}")
    
    # Enhanced statistics
    stats = collector.get_stats()
    print(f"Enhanced stats: {stats}")

# Example 4: Configuration from existing config.yaml
async def example_config_integration():
    """Example showing integration with existing config.yaml"""
    print("⚙️ Example 4: Config Integration")
    print("=" * 50)
    
    # Your existing config loading code works the same
    # The news_sources section is automatically loaded
    
    # Simulate loading from your existing config
    class MockConfig:
        def __init__(self):
            self.google_news_rss = MockGoogleNewsRSS()
            self.news_sources = MockNewsSources()
    
    class MockGoogleNewsRSS:
        def __init__(self):
            self.max_entries = 50
            self.timeout = 30
            self.max_resolve_urls = 30
            self.use_date_optimization = True
            self.freshness_config = MockFreshnessConfig()
    
    class MockFreshnessConfig:
        def __init__(self):
            self.enabled = True
            self.days = 7
            self.cutoff_date = None
            self.strict_mode = False
            self.fallback_to_current_date = True
    
    class MockNewsSources:
        def __init__(self):
            self.newsapi = {'api_key': 'your_key', 'enabled': True}
            self.bing_news = {'api_key': 'your_key', 'enabled': True}
            self.yahoo_rss = {'enabled': True}
            self.google_news = {'enabled': True}
    
    config = MockConfig()
    
    # This automatically uses your config.yaml news_sources section
    collector = EnhancedNewsCollector(config)
    
    articles = await collector.collect_news("Cameroon maritime", "fr", "CM")
    
    print(f"Config integration found {len(articles)} articles")
    print(f"Available sources: {collector.get_available_sources()}")

async def main():
    """Run all examples"""
    print("🚀 Enhanced News Collector Integration Examples")
    print("=" * 60)
    
    try:
        await example_drop_in_replacement()
        print()
        
        await example_generic_resolver()
        print()
        
        await example_production_integration()
        print()
        
        await example_config_integration()
        
    except Exception as e:
        logger.error(f"Example failed: {e}")
    
    print("\n✅ All examples completed!")

if __name__ == "__main__":
    asyncio.run(main())
