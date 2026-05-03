#!/usr/bin/env python3
"""
Enhanced News Collector with Generic Resolver
Backward compatible with existing GoogleNewsRSSCollector but uses GenericNewsResolver
"""

import logging
import asyncio
import yaml
from typing import List, Optional, Dict, Any
from dataclasses import dataclass
from .optimized_generic_resolver import OptimizedGenericNewsResolver, NewsSearchParams, NewsEntry

logger = logging.getLogger(__name__)

@dataclass
class EnhancedNewsConfig:
    """Configuration for enhanced news collector"""
    max_entries: int = 50
    timeout: int = 30
    max_resolve_urls: int = 30
    use_date_optimization: bool = True
    freshness_enabled: bool = True
    freshness_days: int = 7
    freshness_strict_mode: bool = False
    freshness_fallback_to_current_date: bool = True
    news_sources_config: Dict[str, Any] = None

class EnhancedNewsCollector:
    """
    Enhanced news collector that uses GenericNewsResolver
    Maintains backward compatibility with GoogleNewsRSSCollector interface
    """
    
    # All African countries with their ISO codes (same as original)
    AFRICAN_COUNTRIES = {
        'DZ': 'Algeria', 'AO': 'Angola', 'BJ': 'Benin', 'BW': 'Botswana', 
        'BF': 'Burkina Faso', 'BI': 'Burundi', 'CM': 'Cameroon', 'CV': 'Cape Verde',
        'CF': 'Central African Republic', 'TD': 'Chad', 'KM': 'Comoros', 'CG': 'Congo',
        'CD': 'Democratic Republic of Congo', 'DJ': 'Djibouti', 'EG': 'Egypt', 'GQ': 'Equatorial Guinea',
        'ER': 'Eritrea', 'ET': 'Ethiopia', 'GA': 'Gabon', 'GM': 'Gambia', 'GH': 'Ghana',
        'GN': 'Guinea', 'GW': 'Guinea-Bissau', 'CI': 'Ivory Coast', 'KE': 'Kenya',
        'LS': 'Lesotho', 'LR': 'Liberia', 'LY': 'Libya', 'MG': 'Madagascar',
        'MW': 'Malawi', 'ML': 'Mali', 'MR': 'Mauritania', 'MU': 'Mauritius',
        'MA': 'Morocco', 'MZ': 'Mozambique', 'NA': 'Namibia', 'NE': 'Niger',
        'NG': 'Nigeria', 'RW': 'Rwanda', 'ST': 'Sao Tome and Principe', 'SN': 'Senegal',
        'SC': 'Seychelles', 'SL': 'Sierra Leone', 'SO': 'Somalia', 'ZA': 'South Africa',
        'SS': 'South Sudan', 'SD': 'Sudan', 'SZ': 'Swaziland', 'TZ': 'Tanzania',
        'TG': 'Togo', 'TN': 'Tunisia', 'UG': 'Uganda', 'ZM': 'Zambia', 'ZW': 'Zimbabwe'
    }
    
    def __init__(self, config=None, laravel_client=None, **kwargs):
        """Initialize with backward compatibility and optional Laravel client for RSS duplicate checking"""
        # Store Laravel client for RSS duplicate checking
        self.laravel_client = laravel_client
        
        if config is not None:
            # Use config object (preferred method)
            self.max_entries = config.google_news_rss.max_entries
            self.timeout = config.google_news_rss.timeout
            self.max_resolve_urls = config.google_news_rss.max_resolve_urls
            self.use_date_optimization = config.google_news_rss.use_date_optimization
            
            # Initialize freshness configuration
            self._init_freshness_config_from_config(config.google_news_rss.freshness_config)
            
            # Load news sources configuration
            self.news_sources_config = self._load_news_sources_config(config)
        else:
            # Backward compatibility: use individual parameters
            self.max_entries = kwargs.get('max_entries', 50)
            self.timeout = kwargs.get('timeout', 30)
            self.max_resolve_urls = kwargs.get('max_resolve_urls', 30)
            self.use_date_optimization = kwargs.get('use_date_optimization', True)
            
            # Initialize freshness configuration
            self._init_freshness_config(kwargs.get('freshness_config'))
            
            # Load news sources configuration
            self.news_sources_config = self._load_news_sources_config(kwargs.get('news_sources_config', {}))
        
        # Initialize generic resolver with Laravel client
        self.resolver = OptimizedGenericNewsResolver(self.news_sources_config, laravel_client=laravel_client)
        
        # Statistics tracking (compatible with original)
        self.stats = {
            'rss_entries_processed': 0,
            'rss_entries_stored': 0,
            'rss_duplicates_found': 0,
            'rss_new_entries': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0,
            'sources_used': 0,
            'fallback_used': 0
        }
    
    def _load_news_sources_config(self, config) -> Dict[str, Any]:
        """Load news sources configuration from config object"""
        try:
            # Extract news sources configuration from main config
            if hasattr(config, 'news_sources'):
                if hasattr(config.news_sources, '__dict__'):
                    return config.news_sources.__dict__
                elif isinstance(config.news_sources, dict):
                    return config.news_sources
            
            # Extract individual crawler configurations from main config
            news_config = {}
            
            # Google News RSS configuration
            if hasattr(config, 'google_news_rss'):
                gnr_config = config.google_news_rss
                # Convert config object to dict safely
                gnr_dict = {
                    'enabled': getattr(gnr_config, 'enabled', True),
                    'use_date_optimization': getattr(gnr_config, 'use_date_optimization', True),
                    'max_entries': getattr(gnr_config, 'max_entries', 20),
                    'timeout': getattr(gnr_config, 'timeout', 15),
                    'max_resolve_urls': getattr(gnr_config, 'max_resolve_urls', 30)
                }
                
                # Add freshness config
                if hasattr(gnr_config, 'freshness_config'):
                    gnr_dict['freshness_config'] = gnr_config.freshness_config
                elif hasattr(config, 'content_freshness'):
                    gnr_dict['freshness_config'] = config.content_freshness
                
                news_config['google_news_rss'] = gnr_dict
            
            # NewsAPI configuration  
            if hasattr(config, 'newsapi'):
                newsapi_config = config.newsapi
                news_config['newsapi'] = {
                    'enabled': getattr(newsapi_config, 'enabled', True),
                    'api_key': getattr(newsapi_config, 'api_key', '')
                }
            elif hasattr(config, 'news_api'):
                newsapi_config = config.news_api
                news_config['newsapi'] = {
                    'enabled': getattr(newsapi_config, 'enabled', True),
                    'api_key': getattr(newsapi_config, 'api_key', '')
                }
            
            if news_config:
                logger.debug(f"Extracted news config: {news_config}")
                return news_config
                
        except Exception as e:
            logger.warning(f"Could not load news sources config from main config: {e}")
        
        # Return default configuration
        return {
            'newsapi': {'api_key': '', 'enabled': True},
            'google_news_rss': {'enabled': True}
        }
    
    def _init_freshness_config_from_config(self, freshness_config):
        """Initialize freshness configuration from config object"""
        self.freshness_enabled = freshness_config.enabled
        self.freshness_max_age_months = freshness_config.max_age_months
        self.freshness_days = getattr(freshness_config, 'freshness_days', 7)
        self.freshness_cutoff_date = freshness_config.cutoff_date if hasattr(freshness_config, 'cutoff_date') else None
        self.freshness_strict_mode = freshness_config.strict_mode
        self.freshness_fallback_to_current_date = freshness_config.fallback_to_current_date
    
    def _init_freshness_config(self, freshness_config):
        """Initialize freshness configuration from dict"""
        if freshness_config:
            self.freshness_enabled = freshness_config.get('enabled', True)
            self.freshness_max_age_months = freshness_config.get('max_age_months', 6)
            self.freshness_days = freshness_config.get('freshness_days', 7)
            self.freshness_cutoff_date = freshness_config.get('cutoff_date')
            self.freshness_strict_mode = freshness_config.get('strict_mode', False)
            self.freshness_fallback_to_current_date = freshness_config.get('fallback_to_current_date', True)
        else:
            self.freshness_enabled = True
            self.freshness_max_age_months = 6
            self.freshness_days = 7
            self.freshness_cutoff_date = None
            self.freshness_strict_mode = False
            self.freshness_fallback_to_current_date = True
    
    async def collect_news(self, query: str, language: str = 'fr', country: str = 'CM', 
                          keyword_id: str = None, competitor_id: str = None, trigger_type: str = None) -> List[NewsEntry]:
        """
        Collect news for a specific query using generic resolver
        Maintains backward compatibility with original collect_news method
        """
        logger.info(f"🔍 Enhanced news collection for query: '{query}' in {language} for {self.AFRICAN_COUNTRIES.get(country, country)}")
        
        # Create search parameters
        params = NewsSearchParams(
            query=query,
            country=country,
            language=language,
            max_results=self.max_entries,
            keyword_id=keyword_id,
            competitor_id=competitor_id,
            trigger_type=trigger_type
        )
        
        # Add date range if enabled
        if self.use_date_optimization and self.freshness_enabled:
            from datetime import datetime, timedelta
            end_date = datetime.now()
            start_date = end_date - timedelta(days=self.freshness_days)
            params.date_from = start_date.strftime('%Y-%m-%d')
            params.date_to = end_date.strftime('%Y-%m-%d')
        
        try:
            # Search using generic resolver
            articles = await self.resolver.search_news(params)
            
            # Apply freshness filtering if enabled
            if self.freshness_enabled:
                articles = self._apply_freshness_filter(articles)
            
            # Update statistics
            self.stats['rss_entries_processed'] += len(articles)
            self.stats['successful_entries'] += len(articles)
            
            # Get resolver stats and merge RSS duplicate stats
            resolver_stats = self.resolver.get_stats()
            self.stats['sources_used'] = len([s for s in resolver_stats.keys() if s.endswith('_stats')])
            self.stats['fallback_used'] = resolver_stats.get('fallback_used', 0)
            
            # Merge RSS duplicate checking stats from Google News RSS crawler
            if 'google_news_rss_stats' in resolver_stats:
                google_stats = resolver_stats['google_news_rss_stats']
                self.stats['rss_entries_stored'] += google_stats.get('rss_entries_stored', 0)
                self.stats['rss_duplicates_found'] += google_stats.get('rss_duplicates_found', 0)
                self.stats['rss_new_entries'] += google_stats.get('rss_new_entries', 0)
            
            logger.info(f"✅ Enhanced collector found {len(articles)} articles for query: '{query}'")
            return articles
            
        except Exception as e:
            logger.error(f"❌ Error in enhanced news collection: {e}")
            return []
    
    def _apply_freshness_filter(self, articles: List[NewsEntry]) -> List[NewsEntry]:
        """Apply freshness filtering to articles"""
        if not self.freshness_enabled:
            return articles
        
        filtered_articles = []
        
        for article in articles:
            # Handle both dict and object formats
            if isinstance(article, dict):
                published = article.get('published', '') or article.get('published_at', '')
                relevance_score = article.get('relevance_score', 1.0)
            else:
                published = getattr(article, 'published', '')
                relevance_score = getattr(article, 'relevance_score', 1.0)
            
            if self._is_recent_article(published):
                filtered_articles.append(article)
            else:
                self.stats['freshness_filtered'] += 1
                if self.freshness_strict_mode:
                    continue  # Skip old articles in strict mode
                else:
                    # Reduce relevance for old articles
                    if isinstance(article, dict):
                        article['relevance_score'] = relevance_score * 0.5
                    else:
                        article.relevance_score = relevance_score * 0.5
                    filtered_articles.append(article)
        
        return filtered_articles
    
    def _is_recent_article(self, published_date: str) -> bool:
        """Check if an article is recent enough based on freshness configuration"""
        if not self.freshness_enabled:
            return True
        
        if not published_date:
            return self.freshness_fallback_to_current_date
        
        try:
            from datetime import datetime
            import dateutil.parser
            
            # Parse the published date
            parsed_date = dateutil.parser.parse(published_date)
            
            # Check if it's within the freshness window
            return parsed_date >= self.freshness_cutoff_date
            
        except Exception as e:
            logger.debug(f"Error parsing date '{published_date}': {e}")
            return self.freshness_fallback_to_current_date
    
    async def collect_news_for_all_countries(self, query: str, language: str = 'fr', 
                                            keyword_id: str = None, competitor_id: str = None, trigger_type: str = None) -> List[NewsEntry]:
        """
        Collect news for all African countries using enhanced resolver
        Maintains backward compatibility with original method
        """
        logger.info(f"🌍 Enhanced news collection for '{query}' across all African countries")
        
        all_articles = []
        total_countries = len(self.AFRICAN_COUNTRIES)
        
        for i, (country_code, country_name) in enumerate(self.AFRICAN_COUNTRIES.items()):
            try:
                logger.info(f"Collecting news for {query} in {language} for {country_name} ({i+1}/{total_countries})")
                articles = await self.collect_news(query, language, country_code, keyword_id, competitor_id, trigger_type)
                all_articles.extend(articles)
                
                # Add delay between country requests
                if i < total_countries - 1:
                    delay = 2.0  # Reduced delay since we have multiple sources
                    await asyncio.sleep(delay)
                
            except Exception as e:
                logger.error(f"Error collecting news for {country_code}-{language}: {e}")
                continue
        
        # Remove duplicates based on URL
        seen_urls = set()
        unique_articles = []
        for article in all_articles:
            # Handle both dict and object formats
            if isinstance(article, dict):
                url = article.get('url', '')
            else:
                url = getattr(article, 'url', '')
            
            if url not in seen_urls:
                seen_urls.add(url)
                unique_articles.append(article)
        
        logger.info(f"Enhanced collector found {len(unique_articles)} unique articles from {len(all_articles)} total")
        return unique_articles
    
    def get_stats(self) -> Dict[str, Any]:
        """Get collection statistics (compatible with original)"""
        stats = self.stats.copy()
        
        # Add resolver stats
        resolver_stats = self.resolver.get_stats()
        stats.update(resolver_stats)
        
        return stats
    
    def reset_stats(self):
        """Reset collection statistics"""
        self.stats = {
            'rss_entries_processed': 0,
            'freshness_filtered': 0,
            'relevance_filtered': 0,
            'duplicate_filtered': 0,
            'url_resolution_failed': 0,
            'successful_entries': 0,
            'sources_used': 0,
            'fallback_used': 0
        }
        
        # Reset resolver stats
        self.resolver.stats = {
            'total_requests': 0,
            'successful_requests': 0,
            'fallback_used': 0,
            'total_articles': 0
        }
    
    def get_available_sources(self) -> List[str]:
        """Get list of available news sources"""
        return self.resolver.get_available_sources()

# Backward compatibility: Create alias for existing code
GoogleNewsRSSCollector = EnhancedNewsCollector

# Convenience function for testing
async def test_enhanced_collector():
    """Test the enhanced news collector"""
    config = {
        'newsapi': {
            'api_key': 'your_newsapi_key_here'
        },
        'bing_news': {
            'api_key': 'your_bing_key_here'
        },
        'yahoo_rss': {},
        'google_news': {}
    }
    
    collector = EnhancedNewsCollector(news_sources_config=config)
    
    print("🧪 Testing Enhanced News Collector")
    print("=" * 50)
    
    # Test single query
    query = "Cameroon port news"
    print(f"\n📰 Testing single query: '{query}'")
    
    articles = await collector.collect_news(query, 'fr', 'CM')
    
    print(f"\n📊 Results:")
    print(f"  Query: {query}")
    print(f"  Articles found: {len(articles)}")
    print(f"  Available sources: {collector.get_available_sources()}")
    print(f"  Stats: {collector.get_stats()}")
    
    # Show sample articles
    if articles:
        print(f"\n📰 Sample articles:")
        for i, article in enumerate(articles[:3]):
            print(f"\n--- Article {i+1} ---")
            print(f"Title: {article.title}")
            print(f"URL: {article.url}")
            print(f"Source: {article.source} ({article.source_type.value})")
            print(f"Relevance: {article.relevance_score:.2f}")

if __name__ == "__main__":
    asyncio.run(test_enhanced_collector())
