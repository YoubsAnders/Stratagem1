#!/usr/bin/env python3
"""
Dynamic CSS Selector Discovery and Learning System
Automatically discovers and learns the best CSS selectors for each website
"""

import asyncio
import logging
import json
import os
from typing import List, Dict, Any, Optional, Tuple
from datetime import datetime
from dataclasses import dataclass, asdict
from collections import defaultdict
import statistics
from bs4 import BeautifulSoup
import re

logger = logging.getLogger(__name__)


@dataclass
class SelectorPerformance:
    """Performance metrics for a CSS selector on a domain"""
    domain: str
    selector: str
    total_attempts: int = 0
    successful_attempts: int = 0
    failed_attempts: int = 0
    avg_results_per_success: float = 0.0
    avg_response_time: float = 0.0
    last_updated: datetime = None
    consecutive_failures: int = 0
    consecutive_successes: int = 0
    quality_score: float = 0.0  # Based on content quality
    
    def __post_init__(self):
        if self.last_updated is None:
            self.last_updated = datetime.now()
    
    @property
    def success_rate(self) -> float:
        """Calculate success rate"""
        if self.total_attempts == 0:
            return 0.0
        return self.successful_attempts / self.total_attempts
    
    @property
    def efficiency_score(self) -> float:
        """Calculate efficiency score combining success rate, results, and quality"""
        success_rate = self.success_rate
        avg_results = self.avg_results_per_success
        quality = self.quality_score
        
        # Weighted score: 40% success rate, 30% results, 30% quality
        efficiency = (success_rate * 0.4) + (min(avg_results / 10, 1.0) * 0.3) + (quality * 0.3)
        return min(efficiency, 1.0)


@dataclass
class DomainSelectorProfile:
    """Profile for a domain's CSS selector characteristics"""
    domain: str
    best_selectors: List[str] = None
    fallback_selectors: List[str] = None
    content_patterns: Dict[str, Any] = None
    last_analyzed: datetime = None
    
    def __post_init__(self):
        if self.best_selectors is None:
            self.best_selectors = []
        if self.fallback_selectors is None:
            self.fallback_selectors = []
        if self.content_patterns is None:
            self.content_patterns = {
                'article_indicators': [],
                'title_patterns': [],
                'content_patterns': [],
                'exclude_patterns': []
            }
        if self.last_analyzed is None:
            self.last_analyzed = datetime.now()


class DynamicSelectorDiscovery:
    """Dynamic CSS selector discovery and learning system"""
    
    def __init__(self, config: Dict[str, Any]):
        self.config = config
        self.selector_performance: Dict[str, Dict[str, SelectorPerformance]] = defaultdict(dict)
        self.domain_profiles: Dict[str, DomainSelectorProfile] = {}
        
        # Common selector patterns to test
        self.common_selectors = [
            # Article links
            'article a', 'article h1 a', 'article h2 a', 'article h3 a',
            '.article a', '.article h1 a', '.article h2 a', '.article h3 a',
            '.post a', '.post h1 a', '.post h2 a', '.post h3 a',
            '.entry a', '.entry h1 a', '.entry h2 a', '.entry h3 a',
            '.content a', '.content h1 a', '.content h2 a', '.content h3 a',
            
            # Headlines
            'h1 a', 'h2 a', 'h3 a', 'h4 a', 'h5 a', 'h6 a',
            '.headline a', '.title a', '.news-title a',
            '.story-title a', '.article-title a', '.post-title a',
            
            # News specific
            '.news-item a', '.news-article a', '.news-story a',
            '.news a', '.news h1 a', '.news h2 a', '.news h3 a',
            '.news-list a', '.news-list h1 a', '.news-list h2 a',
            
            # Generic content
            'a[href*="/news/"]', 'a[href*="/article/"]', 'a[href*="/story/"]',
            'a[href*="/post/"]', 'a[href*="/blog/"]', 'a[href*="/2024/"]',
            'a[href*="/2025/"]', 'a[href*="/january/"]', 'a[href*="/february/"]',
            
            # List items
            'li a', 'li h1 a', 'li h2 a', 'li h3 a',
            '.list-item a', '.list-item h1 a', '.list-item h2 a',
            
            # Grid layouts
            '.grid-item a', '.grid-item h1 a', '.grid-item h2 a',
            '.card a', '.card h1 a', '.card h2 a',
            '.item a', '.item h1 a', '.item h2 a',
        ]
        
        # Load existing data
        self._load_persistent_data()
        
        logger.info("🔍 DynamicSelectorDiscovery initialized")
    
    async def discover_best_selectors(self, domain: str, html_content: str, keywords: List[Any]) -> List[str]:
        """
        Discover the best CSS selectors for a domain by testing common patterns
        
        Returns:
            List of best performing selectors for this domain
        """
        domain = self._normalize_domain(domain)
        
        # Get or create domain profile
        if domain not in self.domain_profiles:
            self.domain_profiles[domain] = DomainSelectorProfile(domain)
        
        profile = self.domain_profiles[domain]
        
        # If we have good selectors already, use them
        if len(profile.best_selectors) >= 3 and self._has_recent_success(domain):
            logger.debug(f"🎯 Using known good selectors for {domain}: {profile.best_selectors[:3]}")
            return profile.best_selectors[:3]
        
        # Test selectors and find the best ones
        best_selectors = await self._test_selectors(domain, html_content, keywords)
        
        # Update domain profile
        profile.best_selectors = best_selectors[:5]  # Keep top 5
        profile.fallback_selectors = best_selectors[5:10]  # Keep next 5 as fallbacks
        profile.last_analyzed = datetime.now()
        
        # Save updated data
        self._save_persistent_data()
        
        logger.info(f"🔍 Discovered {len(best_selectors)} good selectors for {domain}")
        return best_selectors[:3]  # Return top 3
    
    async def _test_selectors(self, domain: str, html_content: str, keywords: List[Any]) -> List[str]:
        """Test all common selectors and rank them by performance"""
        soup = BeautifulSoup(html_content, 'html.parser')
        selector_scores = []
        
        for selector in self.common_selectors:
            try:
                elements = soup.select(selector)
                if not elements:
                    continue
                
                # Calculate score for this selector
                score = self._calculate_selector_score(elements, keywords, selector)
                
                if score > 0:
                    selector_scores.append((selector, score))
                    
            except Exception as e:
                logger.debug(f"Error testing selector '{selector}': {e}")
                continue
        
        # Sort by score (highest first)
        selector_scores.sort(key=lambda x: x[1], reverse=True)
        
        # Return selectors with score > 0.3 (threshold for "good" selectors)
        good_selectors = [selector for selector, score in selector_scores if score > 0.3]
        
        logger.debug(f"🎯 Found {len(good_selectors)} good selectors for {domain}")
        return good_selectors
    
    def _calculate_selector_score(self, elements: List, keywords: List[Any], selector: str) -> float:
        """Calculate a score for a selector based on element analysis"""
        if not elements:
            return 0.0
        
        score = 0.0
        
        # Count elements
        element_count = len(elements)
        if element_count == 0:
            return 0.0
        
        # Prefer selectors that find a reasonable number of elements (not too few, not too many)
        if 3 <= element_count <= 50:
            score += 0.3
        elif element_count > 50:
            score += 0.1  # Too many elements might be noise
        
        # Analyze element content
        relevant_elements = 0
        total_text_length = 0
        
        for element in elements[:20]:  # Sample first 20 elements
            text = element.get_text(strip=True).lower()
            href = element.get('href', '')
            
            # Check if element text is substantial (not just navigation)
            if len(text) > 10:
                total_text_length += len(text)
                
                # Check for article-like content
                if any(word in text for word in ['article', 'news', 'story', 'post', 'blog']):
                    score += 0.1
                
                # Check for keyword relevance
                if keywords and any(str(keyword).lower() in text for keyword in keywords):
                    score += 0.2
                    relevant_elements += 1
                
                # Check for URL patterns that suggest articles
                if any(pattern in href.lower() for pattern in ['/news/', '/article/', '/story/', '/post/', '/blog/', '/2024/', '/2025/']):
                    score += 0.15
        
        # Calculate relevance ratio
        if element_count > 0:
            relevance_ratio = relevant_elements / min(element_count, 20)
            score += relevance_ratio * 0.3
        
        # Prefer selectors that find elements with substantial text
        if element_count > 0:
            avg_text_length = total_text_length / min(element_count, 20)
            if avg_text_length > 20:  # Substantial text content
                score += 0.2
        
        # Penalize selectors that are too generic
        if selector in ['a', 'li a', 'div a']:
            score *= 0.5
        
        # Bonus for selectors that include semantic elements
        if any(semantic in selector for semantic in ['article', 'h1', 'h2', 'h3', '.news', '.post', '.story']):
            score += 0.1
        
        return min(score, 1.0)  # Cap at 1.0
    
    def record_selector_performance(self, domain: str, selector: str, success: bool, 
                                 result_count: int = 0, response_time: float = 0.0,
                                 quality_score: float = 0.0):
        """Record the performance of a selector on a domain"""
        domain = self._normalize_domain(domain)
        
        # Get or create performance record
        if selector not in self.selector_performance[domain]:
            self.selector_performance[domain][selector] = SelectorPerformance(
                domain=domain,
                selector=selector
            )
        
        perf = self.selector_performance[domain][selector]
        
        # Update performance metrics
        perf.total_attempts += 1
        perf.last_updated = datetime.now()
        
        if success:
            perf.successful_attempts += 1
            perf.consecutive_successes += 1
            perf.consecutive_failures = 0
            
            # Update average results per success
            if perf.successful_attempts > 0:
                perf.avg_results_per_success = (perf.avg_results_per_success * (perf.successful_attempts - 1) + result_count) / perf.successful_attempts
            
            # Update quality score
            if quality_score > 0:
                perf.quality_score = (perf.quality_score * (perf.successful_attempts - 1) + quality_score) / perf.successful_attempts
        else:
            perf.failed_attempts += 1
            perf.consecutive_failures += 1
            perf.consecutive_successes = 0
        
        # Update response time
        if response_time > 0:
            perf.avg_response_time = (perf.avg_response_time * (perf.total_attempts - 1) + response_time) / perf.total_attempts
        
        logger.debug(f"📊 Recorded selector '{selector}' performance for {domain}: success={success}, results={result_count}")
    
    def get_best_selectors(self, domain: str) -> List[str]:
        """Get the best performing selectors for a domain"""
        domain = self._normalize_domain(domain)
        
        if domain not in self.domain_profiles:
            return self.common_selectors[:5]  # Return top 5 common selectors
        
        profile = self.domain_profiles[domain]
        
        if profile.best_selectors:
            return profile.best_selectors
        
        # Fallback to common selectors
        return self.common_selectors[:5]
    
    def get_selector_stats(self, domain: str = None) -> Dict[str, Any]:
        """Get selector performance statistics"""
        if domain:
            domain = self._normalize_domain(domain)
            return {
                'domain': domain,
                'profile': asdict(self.domain_profiles.get(domain, DomainSelectorProfile(domain))),
                'performance': {
                    selector: asdict(perf) 
                    for selector, perf in self.selector_performance[domain].items()
                }
            }
        else:
            return {
                'domain_count': len(self.domain_profiles),
                'total_selectors_tested': sum(len(selectors) for selectors in self.selector_performance.values()),
                'top_performing_domains': self._get_top_performing_domains()
            }
    
    def _get_top_performing_domains(self, limit: int = 10) -> List[Dict[str, Any]]:
        """Get top performing domains by selector efficiency"""
        domain_scores = []
        
        for domain, selectors in self.selector_performance.items():
            best_score = 0
            best_selector = None
            
            for selector, perf in selectors.items():
                if perf.efficiency_score > best_score:
                    best_score = perf.efficiency_score
                    best_selector = selector
            
            if best_score > 0:
                domain_scores.append({
                    'domain': domain,
                    'best_selector': best_selector,
                    'efficiency_score': best_score,
                    'total_attempts': sum(p.total_attempts for p in selectors.values())
                })
        
        return sorted(domain_scores, key=lambda x: x['efficiency_score'], reverse=True)[:limit]
    
    def _has_recent_success(self, domain: str) -> bool:
        """Check if domain has recent successful selector performance"""
        if domain not in self.selector_performance:
            return False
        
        for perf in self.selector_performance[domain].values():
            if perf.consecutive_successes > 0:
                return True
        
        return False
    
    def _normalize_domain(self, domain: str) -> str:
        """Normalize domain name"""
        return domain.lower().replace('www.', '').strip()
    
    def _load_persistent_data(self):
        """Load selector performance data from persistent storage"""
        try:
            data_file = self.config.get('selector_data_file', 'data/selector_performance.json')
            if os.path.exists(data_file):
                with open(data_file, 'r') as f:
                    data = json.load(f)
                
                # Load performance data
                for domain, selectors in data.get('performance_data', {}).items():
                    for selector, perf_data in selectors.items():
                        perf_data['last_updated'] = datetime.fromisoformat(perf_data['last_updated'])
                        self.selector_performance[domain][selector] = SelectorPerformance(**perf_data)
                
                # Load domain profiles
                for domain, profile_data in data.get('domain_profiles', {}).items():
                    profile_data['last_analyzed'] = datetime.fromisoformat(profile_data['last_analyzed'])
                    self.domain_profiles[domain] = DomainSelectorProfile(**profile_data)
                
                logger.info(f"📊 Loaded selector data for {len(self.domain_profiles)} domains")
        except Exception as e:
            logger.error(f"❌ Error loading selector data: {e}")
    
    def _save_persistent_data(self):
        """Save selector performance data to persistent storage"""
        try:
            data_file = self.config.get('selector_data_file', 'data/selector_performance.json')
            
            # Convert to serializable format
            data = {
                'performance_data': {
                    domain: {
                        selector: asdict(perf) 
                        for selector, perf in selectors.items()
                    }
                    for domain, selectors in self.selector_performance.items()
                },
                'domain_profiles': {
                    domain: asdict(profile) 
                    for domain, profile in self.domain_profiles.items()
                },
                'last_saved': datetime.now().isoformat()
            }
            
            with open(data_file, 'w') as f:
                json.dump(data, f, indent=2, default=str)
            
            logger.debug(f"💾 Saved selector data to {data_file}")
        except Exception as e:
            logger.error(f"❌ Error saving selector data: {e}")
    
    def reset_domain_data(self, domain: str = None):
        """Reset selector data for domain(s)"""
        if domain:
            domain = self._normalize_domain(domain)
            if domain in self.selector_performance:
                del self.selector_performance[domain]
            if domain in self.domain_profiles:
                del self.domain_profiles[domain]
            logger.info(f"🔄 Reset selector data for domain: {domain}")
        else:
            self.selector_performance.clear()
            self.domain_profiles.clear()
            logger.info("🔄 Reset all selector data")
