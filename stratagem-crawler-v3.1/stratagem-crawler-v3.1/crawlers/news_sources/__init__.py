#!/usr/bin/env python3
"""
News Sources Package
Modular news crawlers with automatic fallback
Priority order: Free sources first, then paid sources
"""

from .google_news_rss import GoogleNewsRSSCrawler
from .newsapi_crawler import NewsAPICrawler

# Export all crawlers
__all__ = [
    'GoogleNewsRSSCrawler', 
    'NewsAPICrawler'
]

# Priority order (lower number = higher priority)
CRAWLER_PRIORITIES = {
    'google_news_rss': 1, # Free, but rate limited
    'newsapi': 2         # Paid, very reliable
}

def get_crawler_by_priority():
    """Get crawlers sorted by priority (free sources first)"""
    return [
        ('google_news_rss', GoogleNewsRSSCrawler),
        ('newsapi', NewsAPICrawler)
    ]

def get_free_crawlers():
    """Get only free news crawlers"""
    return [
        ('google_news_rss', GoogleNewsRSSCrawler)
    ]

def get_paid_crawlers():
    """Get only paid news crawlers"""
    return [
        ('newsapi', NewsAPICrawler)
    ]
