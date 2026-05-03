from typing import Dict, Type, Union
from core.models import SourceType
from crawlers.base import BaseCrawler
from crawlers.web_crawler import WebCrawler
from crawlers.hybrid_crawler import HybridCrawler
from crawlers.competitor_social_media_crawler import CompetitorSocialMediaCrawler
from crawlers.social_media_crawler import SocialMediaCrawler


# Registry of available crawlers
CRAWLER_REGISTRY: Dict[SourceType, Type[Union[BaseCrawler, HybridCrawler]]] = {
    SourceType.WEB: HybridCrawler,  # Use hybrid crawler for better stealth
    SourceType.WEB_SCRAPE: HybridCrawler,  # Use hybrid crawler for better stealth
    SourceType.SOCIAL_MEDIA: SocialMediaCrawler,  # General social media crawling
    SourceType.SOCIAL_MEDIA_API: SocialMediaCrawler,  # Social media API crawling (from Laravel)
    SourceType.SOCIAL: SocialMediaCrawler,  # Social crawling (alias for SOCIAL_MEDIA)
    SourceType.COMPETITOR_SOCIAL: CompetitorSocialMediaCrawler,  # Competitor social media crawling
}


def create_crawler(source_type: SourceType, config, anti_ban_manager) -> Union[BaseCrawler, HybridCrawler]:
    """Factory function to create appropriate crawler for source type"""
    crawler_class = CRAWLER_REGISTRY.get(source_type)
    
    if not crawler_class:
        raise ValueError(f"No crawler available for source type: {source_type}")
    
    return crawler_class(config, anti_ban_manager)


def get_available_crawlers() -> Dict[SourceType, Type[BaseCrawler]]:
    """Get all available crawlers"""
    return CRAWLER_REGISTRY.copy()
