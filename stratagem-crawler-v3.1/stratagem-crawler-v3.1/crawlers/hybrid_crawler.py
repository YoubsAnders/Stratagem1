import asyncio
import logging
import time
from typing import List, Dict, Any, Optional
from datetime import datetime

from core.models import Source, CrawlResult, SourceType
from core.config import Config
from utils.anti_ban import AntiBanManager
from crawlers.web_crawler import WebCrawler
from crawlers.playwright_crawler import PlaywrightCrawler
from core.crawler_selector import DynamicCrawlerSelector

logger = logging.getLogger(__name__)


class HybridCrawler:
    """Hybrid crawler with dynamic crawler selection based on real-time performance"""
    
    def __init__(self, config: Config, anti_ban_manager: AntiBanManager):
        self.config = config
        self.anti_ban_manager = anti_ban_manager
        
        # Initialize all crawlers
        self.web_crawler = WebCrawler(config, anti_ban_manager)
        self.playwright_crawler = PlaywrightCrawler(config, anti_ban_manager)
        
        # Initialize dynamic selector
        selector_config = {
            'min_samples_for_decision': getattr(config, 'min_samples_for_decision', 5),
            'confidence_threshold': getattr(config, 'confidence_threshold', 0.7),
            'adaptation_rate': getattr(config, 'adaptation_rate', 0.1),
            'performance_window_hours': getattr(config, 'performance_window_hours', 24),
            'data_file': getattr(config, 'performance_data_file', 'data/crawler_performance.json')
        }
        self.selector = DynamicCrawlerSelector(selector_config)
        
        logger.info("✅ HybridCrawler initialized with dynamic crawler selection")
    
    def supports_source_type(self, source_type: SourceType) -> bool:
        return source_type in [SourceType.WEB, SourceType.WEB_SCRAPE]
    
    async def __aenter__(self):
        """Async context manager entry"""
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        """Async context manager exit"""
        pass
    
    async def crawl(self, source: Source, headers: Dict[str, str], keywords: List[Any]) -> List[CrawlResult]:
        """Dynamically choose crawler based on real-time performance analysis"""
        domain = self._extract_domain(source.url)
        start_time = time.time()
        
        # Check if this is a known problematic domain that needs Playwright
        problematic_domains = ['news24.com', 'premiumtimesng.com', 'nation.africa']
        if any(prob_domain in domain for prob_domain in problematic_domains):
            logger.info(f"🚫 Known problematic domain {domain}, forcing Playwright")
            crawler_choice = 'playwright'
            confidence = 0.9
        else:
            # Get crawler recommendation from dynamic selector
            crawler_choice, confidence = self.selector.select_crawler(
                domain, 
                source.url, 
                context={'source_name': source.name, 'keywords': keywords}
            )
        
        logger.info(f"🎯 Dynamic selection: {crawler_choice} for {source.name} ({domain}) [confidence: {confidence:.2f}]")
        
        results = []
        error_type = None
        
        # Extract keyword phrases for backward compatibility with existing crawlers
        keyword_phrases = []
        if keywords:
            for kw in keywords:
                if hasattr(kw, 'phrase'):
                    # It's a Keyword object
                    keyword_phrases.append(kw.phrase)
                else:
                    # It's already a string
                    keyword_phrases.append(str(kw))
        
        try:
            # Execute crawl with selected crawler (HybridCrawler only handles WEB/WEB_SCRAPE)
            if crawler_choice == 'playwright':
                results = await self.playwright_crawler._perform_crawl(source, headers, keyword_phrases)
            else:
                results = await self.web_crawler._perform_crawl(source, headers, keyword_phrases)
            
            
            response_time = time.time() - start_time
            success = len(results) > 0
            
            # Record performance data
            self.selector.record_crawl_result(
                domain=domain,
                crawler_type=crawler_choice,
                success=success,
                result_count=len(results),
                response_time=response_time,
                error_type=error_type
            )
            
            # If no results, try fallback (be more aggressive about fallback)
            if len(results) == 0:
                fallback_choice = 'playwright' if crawler_choice == 'web' else 'web'
                logger.info(f"🔄 Web crawler failed, trying {fallback_choice} fallback for {domain}")
                
                try:
                    fallback_start = time.time()
                    if fallback_choice == 'playwright':
                        fallback_results = await self.playwright_crawler._perform_crawl(source, headers, keyword_phrases)
                    else:
                        fallback_results = await self.web_crawler._perform_crawl(source, headers, keyword_phrases)
                    
                    fallback_time = time.time() - fallback_start
                    
                    if len(fallback_results) > 0:
                        logger.info(f"✅ Fallback successful: {len(fallback_results)} results")
                        results = fallback_results
                        
                        # Record fallback success
                        self.selector.record_crawl_result(
                            domain=domain,
                            crawler_type=fallback_choice,
                            success=True,
                            result_count=len(results),
                            response_time=fallback_time
                        )
                        
                        # Update global fallback stats
                        self.selector.global_stats['fallback_usage'] += 1
                    else:
                        # Record fallback failure
                        self.selector.record_crawl_result(
                            domain=domain,
                            crawler_type=fallback_choice,
                            success=False,
                            result_count=0,
                            response_time=fallback_time
                        )
                        
                except Exception as fallback_error:
                    logger.error(f"❌ Fallback failed: {fallback_error}")
                    self.selector.record_crawl_result(
                        domain=domain,
                        crawler_type=fallback_choice,
                        success=False,
                        result_count=0,
                        response_time=time.time() - fallback_start,
                        error_type=str(type(fallback_error).__name__)
                    )
            
            return results
            
        except Exception as e:
            response_time = time.time() - start_time
            error_type = str(type(e).__name__)
            
            logger.error(f"❌ Crawler error for {source.name}: {e}")
            
            # Record failure
            self.selector.record_crawl_result(
                domain=domain,
                crawler_type=crawler_choice,
                success=False,
                result_count=0,
                response_time=response_time,
                error_type=error_type
            )
            
            # Try fallback crawler
            fallback_choice = 'playwright' if crawler_choice == 'web' else 'web'
            logger.info(f"🔄 Primary failed, trying {fallback_choice} fallback for {domain}")
            
            try:
                fallback_start = time.time()
                if fallback_choice == 'playwright':
                    fallback_results = await self.playwright_crawler._perform_crawl(source, headers, keyword_phrases)
                else:
                    fallback_results = await self.web_crawler._perform_crawl(source, headers, keyword_phrases)
                
                fallback_time = time.time() - fallback_start
                
                if len(fallback_results) > 0:
                    logger.info(f"✅ Fallback successful: {len(fallback_results)} results")
                    
                    # Record fallback success
                    self.selector.record_crawl_result(
                        domain=domain,
                        crawler_type=fallback_choice,
                        success=True,
                        result_count=len(fallback_results),
                        response_time=fallback_time
                    )
                    
                    self.selector.global_stats['fallback_usage'] += 1
                    return fallback_results
                else:
                    # Record fallback failure
                    self.selector.record_crawl_result(
                        domain=domain,
                        crawler_type=fallback_choice,
                        success=False,
                        result_count=0,
                        response_time=fallback_time
                    )
                    
            except Exception as fallback_error:
                logger.error(f"❌ Fallback also failed: {fallback_error}")
                self.selector.record_crawl_result(
                    domain=domain,
                    crawler_type=fallback_choice,
                    success=False,
                    result_count=0,
                    response_time=time.time() - fallback_start,
                    error_type=str(type(fallback_error).__name__)
                )
            
            return []
    
    def _extract_domain(self, url: str) -> str:
        """Extract domain from URL"""
        try:
            from urllib.parse import urlparse
            parsed = urlparse(url)
            return parsed.netloc.lower()
        except:
            return url.lower()
    
    def get_performance_stats(self, domain: str = None) -> Dict[str, Any]:
        """Get performance statistics from dynamic selector"""
        return self.selector.get_domain_stats(domain)
    
    def get_recommendations(self, domain: str = None) -> Dict[str, Any]:
        """Get optimization recommendations"""
        return self.selector.get_recommendations(domain)
    
    def reset_performance_data(self, domain: str = None):
        """Reset performance data"""
        self.selector.reset_domain_data(domain)
    
    def get_crawler_usage_summary(self) -> Dict[str, Any]:
        """Get summary of crawler usage patterns"""
        stats = self.selector.get_domain_stats()
        return {
            'global_stats': stats['global_stats'],
            'crawler_distribution': stats['crawler_usage_distribution'],
            'top_performing_domains': stats['top_performing_domains'][:5],
            'total_domains_tracked': stats['domain_count']
        }
