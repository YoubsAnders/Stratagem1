import json
import asyncio
import logging
from typing import Dict, List, Optional, Tuple, Any
from datetime import datetime, timedelta
from dataclasses import dataclass, asdict
from collections import defaultdict, deque
import statistics
import os

logger = logging.getLogger(__name__)


@dataclass
class CrawlerPerformance:
    """Performance metrics for a specific crawler on a domain"""
    domain: str
    crawler_type: str  # 'web' or 'playwright'
    total_attempts: int = 0
    successful_attempts: int = 0
    failed_attempts: int = 0
    total_results: int = 0
    avg_response_time: float = 0.0
    avg_results_per_success: float = 0.0
    last_updated: datetime = None
    consecutive_failures: int = 0
    consecutive_successes: int = 0
    error_types: Dict[str, int] = None
    
    def __post_init__(self):
        if self.error_types is None:
            self.error_types = {}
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
        """Calculate efficiency score combining success rate and results"""
        success_rate = self.success_rate
        avg_results = self.avg_results_per_success
        
        # Weight success rate more heavily
        efficiency = (success_rate * 0.7) + (min(avg_results / 10, 1.0) * 0.3)
        return min(efficiency, 1.0)
    
    @property
    def reliability_score(self) -> float:
        """Calculate reliability based on recent performance"""
        if self.consecutive_failures > 5:
            return 0.0
        elif self.consecutive_successes > 3:
            return 1.0
        else:
            return self.success_rate


@dataclass
class DomainProfile:
    """Profile for a domain's crawling characteristics"""
    domain: str
    preferred_crawler: str = 'web'  # 'web' or 'playwright'
    confidence: float = 0.5  # Confidence in preferred crawler (0-1)
    last_analyzed: datetime = None
    characteristics: Dict[str, Any] = None
    
    def __post_init__(self):
        if self.last_analyzed is None:
            self.last_analyzed = datetime.now()
        if self.characteristics is None:
            self.characteristics = {
                'has_javascript': False,
                'requires_stealth': False,
                'response_time_category': 'normal',  # 'fast', 'normal', 'slow'
                'content_type': 'static',  # 'static', 'dynamic', 'mixed'
                'anti_bot_level': 'low',  # 'low', 'medium', 'high'
                'success_patterns': [],
                'failure_patterns': []
            }


class DynamicCrawlerSelector:
    """Dynamic crawler selection based on real-time performance analysis"""
    
    def __init__(self, config: Dict[str, Any]):
        self.config = config
        self.performance_data: Dict[str, Dict[str, CrawlerPerformance]] = defaultdict(dict)
        self.domain_profiles: Dict[str, DomainProfile] = {}
        self.global_stats = {
            'total_crawls': 0,
            'web_crawler_usage': 0,
            'playwright_crawler_usage': 0,
            'fallback_usage': 0
        }
        
        # Configuration
        self.min_samples_for_decision = config.get('min_samples_for_decision', 5)
        self.confidence_threshold = config.get('confidence_threshold', 0.7)
        self.adaptation_rate = config.get('adaptation_rate', 0.1)
        self.performance_window_hours = config.get('performance_window_hours', 24)
        
        # Performance tracking
        self.response_times: Dict[str, deque] = defaultdict(lambda: deque(maxlen=100))
        self.error_patterns: Dict[str, Dict[str, int]] = defaultdict(lambda: defaultdict(int))
        
        # Load existing data
        self._load_persistent_data()
        
        logger.info("🎯 DynamicCrawlerSelector initialized")
    
    def select_crawler(self, domain: str, url: str, context: Dict[str, Any] = None) -> Tuple[str, float]:
        """
        Select the best crawler for a domain based on performance data
        
        Returns:
            Tuple of (crawler_type, confidence_score)
        """
        domain = self._normalize_domain(domain)
        
        # Get or create domain profile
        if domain not in self.domain_profiles:
            self.domain_profiles[domain] = DomainProfile(domain)
        
        profile = self.domain_profiles[domain]
        
        # Check if we have enough data to make a decision
        web_perf = self.performance_data[domain].get('web')
        playwright_perf = self.performance_data[domain].get('playwright')
        
        has_sufficient_data = (
            (web_perf and web_perf.total_attempts >= self.min_samples_for_decision) or
            (playwright_perf and playwright_perf.total_attempts >= self.min_samples_for_decision)
        )
        
        if not has_sufficient_data:
            # Use heuristics for new domains
            crawler_choice, confidence = self._heuristic_selection(domain, url, context)
            logger.debug(f"🎯 Heuristic selection for {domain}: {crawler_choice} (confidence: {confidence:.2f})")
        else:
            # Use performance-based selection
            crawler_choice, confidence = self._performance_based_selection(domain)
            logger.debug(f"🎯 Performance-based selection for {domain}: {crawler_choice} (confidence: {confidence:.2f})")
        
        # Update global stats
        self.global_stats['total_crawls'] += 1
        if crawler_choice == 'web':
            self.global_stats['web_crawler_usage'] += 1
        else:
            self.global_stats['playwright_crawler_usage'] += 1
        
        return crawler_choice, confidence
    
    def record_crawl_result(
        self, 
        domain: str, 
        crawler_type: str, 
        success: bool, 
        result_count: int = 0,
        response_time: float = 0.0,
        error_type: str = None
    ):
        """Record the result of a crawl attempt"""
        domain = self._normalize_domain(domain)
        
        # Get or create performance record
        if crawler_type not in self.performance_data[domain]:
            self.performance_data[domain][crawler_type] = CrawlerPerformance(
                domain=domain,
                crawler_type=crawler_type
            )
        
        perf = self.performance_data[domain][crawler_type]
        
        # Update performance metrics
        perf.total_attempts += 1
        perf.last_updated = datetime.now()
        
        if success:
            perf.successful_attempts += 1
            perf.total_results += result_count
            perf.consecutive_successes += 1
            perf.consecutive_failures = 0
            
            # Update average results per success
            if perf.successful_attempts > 0:
                perf.avg_results_per_success = perf.total_results / perf.successful_attempts
        else:
            perf.failed_attempts += 1
            perf.consecutive_failures += 1
            perf.consecutive_successes = 0
            
            # Track error types
            if error_type:
                perf.error_types[error_type] = perf.error_types.get(error_type, 0) + 1
        
        # Update response time
        if response_time > 0:
            self.response_times[f"{domain}_{crawler_type}"].append(response_time)
            perf.avg_response_time = statistics.mean(self.response_times[f"{domain}_{crawler_type}"])
        
        # Update domain profile based on results
        self._update_domain_profile(domain, crawler_type, success, result_count, response_time, error_type)
        
        # Save data after each crawl target for real-time learning
        self._save_persistent_data()
        
        logger.debug(f"📊 Recorded {crawler_type} result for {domain}: success={success}, results={result_count}")
    
    def _heuristic_selection(self, domain: str, url: str, context: Dict[str, Any] = None) -> Tuple[str, float]:
        """Use heuristics to select crawler for new domains"""
        
        # Check if domain is known to require Playwright
        playwright_indicators = [
            'bloomberg.com', 'cnn.com', 'reuters.com', 'wsj.com',
            'ft.com', 'nytimes.com', 'washingtonpost.com', 'guardian.com',
            'aljazeera.com', 'bbc.com', 'nation.africa', 'premiumtimesng.com',
            'businessday.ng', 'punchng.com', 'myjoyonline.com', 'ghanaweb.com'
        ]
        
        if any(indicator in domain for indicator in playwright_indicators):
            return 'playwright', 0.8
        
        # Check URL patterns that suggest dynamic content
        dynamic_patterns = [
            '/api/', '/ajax/', '/dynamic/', '/spa/', '/app/',
            'javascript:', 'hash:', '#!'
        ]
        
        if any(pattern in url.lower() for pattern in dynamic_patterns):
            return 'playwright', 0.7
        
        # Check for common anti-bot indicators
        anti_bot_indicators = [
            'cloudflare', 'incapsula', 'akamai', 'distil',
            'bot-protection', 'captcha', 'recaptcha'
        ]
        
        if any(indicator in domain.lower() for indicator in anti_bot_indicators):
            return 'playwright', 0.9
        
        # Check for African news sites (more likely to have anti-bot measures)
        african_news_indicators = [
            '.africa', '.ng', '.gh', '.ke', '.za', '.cm', '.sn', '.ci'
        ]
        
        if any(indicator in domain.lower() for indicator in african_news_indicators):
            return 'playwright', 0.6
        
        # Default to web crawler for unknown domains
        return 'web', 0.5
    
    def _performance_based_selection(self, domain: str) -> Tuple[str, float]:
        """Select crawler based on performance data"""
        web_perf = self.performance_data[domain].get('web')
        playwright_perf = self.performance_data[domain].get('playwright')
        
        # If only one crawler has been tried, use it
        if not web_perf and playwright_perf:
            return 'playwright', playwright_perf.reliability_score
        elif not playwright_perf and web_perf:
            return 'web', web_perf.reliability_score
        elif not web_perf and not playwright_perf:
            return 'web', 0.5
        
        # Compare both crawlers
        web_score = web_perf.efficiency_score
        playwright_score = playwright_perf.efficiency_score
        
        # Consider recent performance more heavily
        web_recent = self._get_recent_performance(web_perf)
        playwright_recent = self._get_recent_performance(playwright_perf)
        
        # Weighted score: 70% efficiency, 30% recent performance
        web_final_score = (web_score * 0.7) + (web_recent * 0.3)
        playwright_final_score = (playwright_score * 0.7) + (playwright_recent * 0.3)
        
        if playwright_final_score > web_final_score:
            confidence = min(playwright_final_score, 1.0)
            return 'playwright', confidence
        else:
            confidence = min(web_final_score, 1.0)
            return 'web', confidence
    
    def _get_recent_performance(self, perf: CrawlerPerformance) -> float:
        """Get recent performance score (last 2 hours)"""
        if not perf or perf.total_attempts == 0:
            return 0.5
        
        # More aggressive switching based on consecutive failures
        if perf.consecutive_failures > 1:  # Reduced from 3 to 1 for faster switching
            return 0.0
        elif perf.consecutive_successes > 1:  # Reduced from 2 to 1 for faster switching
            return 1.0
        else:
            return perf.success_rate
    
    def _update_domain_profile(self, domain: str, crawler_type: str, success: bool, 
                             result_count: int, response_time: float, error_type: str):
        """Update domain profile based on crawl results"""
        profile = self.domain_profiles[domain]
        
        # Update characteristics based on results
        if success:
            if result_count > 0:
                profile.characteristics['content_type'] = 'dynamic' if result_count > 5 else 'static'
            
            if response_time > 10:
                profile.characteristics['response_time_category'] = 'slow'
            elif response_time < 2:
                profile.characteristics['response_time_category'] = 'fast'
            else:
                profile.characteristics['response_time_category'] = 'normal'
        else:
            # Analyze error patterns
            if error_type in ['403', '429', 'blocked']:
                profile.characteristics['anti_bot_level'] = 'high'
                profile.characteristics['requires_stealth'] = True
            elif error_type in ['timeout', 'connection_error']:
                profile.characteristics['response_time_category'] = 'slow'
        
        # Update preferred crawler based on performance
        web_perf = self.performance_data[domain].get('web')
        playwright_perf = self.performance_data[domain].get('playwright')
        
        if web_perf and playwright_perf:
            if playwright_perf.efficiency_score > web_perf.efficiency_score:
                profile.preferred_crawler = 'playwright'
                profile.confidence = playwright_perf.efficiency_score
            else:
                profile.preferred_crawler = 'web'
                profile.confidence = web_perf.efficiency_score
        
        profile.last_analyzed = datetime.now()
    
    def _normalize_domain(self, domain: str) -> str:
        """Normalize domain name"""
        return domain.lower().replace('www.', '').strip()
    
    def get_domain_stats(self, domain: str = None) -> Dict[str, Any]:
        """Get performance statistics for domain(s)"""
        if domain:
            domain = self._normalize_domain(domain)
            return {
                'domain': domain,
                'profile': asdict(self.domain_profiles.get(domain, DomainProfile(domain))),
                'performance': {
                    crawler_type: asdict(perf) 
                    for crawler_type, perf in self.performance_data[domain].items()
                }
            }
        else:
            return {
                'global_stats': self.global_stats,
                'domain_count': len(self.domain_profiles),
                'top_performing_domains': self._get_top_performing_domains(),
                'crawler_usage_distribution': self._get_crawler_usage_distribution()
            }
    
    def _get_top_performing_domains(self, limit: int = 10) -> List[Dict[str, Any]]:
        """Get top performing domains by efficiency score"""
        domain_scores = []
        
        for domain, crawlers in self.performance_data.items():
            best_score = 0
            best_crawler = 'web'
            
            for crawler_type, perf in crawlers.items():
                if perf.efficiency_score > best_score:
                    best_score = perf.efficiency_score
                    best_crawler = crawler_type
            
            if best_score > 0:
                domain_scores.append({
                    'domain': domain,
                    'best_crawler': best_crawler,
                    'efficiency_score': best_score,
                    'total_attempts': sum(p.total_attempts for p in crawlers.values())
                })
        
        return sorted(domain_scores, key=lambda x: x['efficiency_score'], reverse=True)[:limit]
    
    def _get_crawler_usage_distribution(self) -> Dict[str, Any]:
        """Get crawler usage distribution"""
        total = self.global_stats['total_crawls']
        if total == 0:
            return {'web': 0, 'playwright': 0, 'fallback': 0}
        
        return {
            'web': self.global_stats['web_crawler_usage'] / total,
            'playwright': self.global_stats['playwright_crawler_usage'] / total,
            'fallback': self.global_stats['fallback_usage'] / total
        }
    
    def _load_persistent_data(self):
        """Load performance data from persistent storage"""
        try:
            data_file = self.config.get('data_file', 'data/crawler_performance.json')
            if os.path.exists(data_file):
                with open(data_file, 'r') as f:
                    data = json.load(f)
                
                # Load performance data
                for domain, crawlers in data.get('performance_data', {}).items():
                    for crawler_type, perf_data in crawlers.items():
                        perf_data['last_updated'] = datetime.fromisoformat(perf_data['last_updated'])
                        self.performance_data[domain][crawler_type] = CrawlerPerformance(**perf_data)
                
                # Load domain profiles
                for domain, profile_data in data.get('domain_profiles', {}).items():
                    profile_data['last_analyzed'] = datetime.fromisoformat(profile_data['last_analyzed'])
                    self.domain_profiles[domain] = DomainProfile(**profile_data)
                
                # Load global stats
                self.global_stats.update(data.get('global_stats', {}))
                
                logger.info(f"📊 Loaded performance data for {len(self.domain_profiles)} domains")
        except Exception as e:
            logger.error(f"❌ Error loading persistent data: {e}")
    
    def _save_persistent_data(self):
        """Save performance data to persistent storage"""
        try:
            data_file = self.config.get('data_file', 'data/crawler_performance.json')
            
            # Convert to serializable format
            data = {
                'performance_data': {
                    domain: {
                        crawler_type: asdict(perf) 
                        for crawler_type, perf in crawlers.items()
                    }
                    for domain, crawlers in self.performance_data.items()
                },
                'domain_profiles': {
                    domain: asdict(profile) 
                    for domain, profile in self.domain_profiles.items()
                },
                'global_stats': self.global_stats,
                'last_saved': datetime.now().isoformat()
            }
            
            with open(data_file, 'w') as f:
                json.dump(data, f, indent=2, default=str)
            
            logger.debug(f"💾 Saved performance data to {data_file}")
        except Exception as e:
            logger.error(f"❌ Error saving persistent data: {e}")
    
    def reset_domain_data(self, domain: str = None):
        """Reset performance data for domain(s)"""
        if domain:
            domain = self._normalize_domain(domain)
            if domain in self.performance_data:
                del self.performance_data[domain]
            if domain in self.domain_profiles:
                del self.domain_profiles[domain]
            logger.info(f"🔄 Reset data for domain: {domain}")
        else:
            self.performance_data.clear()
            self.domain_profiles.clear()
            self.global_stats = {
                'total_crawls': 0,
                'web_crawler_usage': 0,
                'playwright_crawler_usage': 0,
                'fallback_usage': 0
            }
            logger.info("🔄 Reset all performance data")
    
    def save_performance_data(self):
        """Manually save performance data (called after each crawl target)"""
        self._save_persistent_data()
        logger.debug("💾 Performance data saved after crawl target completion")
    
    def get_recommendations(self, domain: str = None) -> Dict[str, Any]:
        """Get recommendations for crawler optimization"""
        recommendations = {
            'general': [],
            'domain_specific': {}
        }
        
        # General recommendations
        usage_dist = self._get_crawler_usage_distribution()
        if usage_dist['playwright'] > 0.8:
            recommendations['general'].append("Consider optimizing web crawler - too much Playwright usage")
        elif usage_dist['web'] > 0.9:
            recommendations['general'].append("Consider enabling Playwright for more domains")
        
        # Domain-specific recommendations
        if domain:
            domain = self._normalize_domain(domain)
            profile = self.domain_profiles.get(domain)
            if profile:
                if profile.characteristics['anti_bot_level'] == 'high':
                    recommendations['domain_specific'][domain] = [
                        "High anti-bot detection - use Playwright with enhanced stealth"
                    ]
                elif profile.characteristics['response_time_category'] == 'slow':
                    recommendations['domain_specific'][domain] = [
                        "Slow response times - consider timeout adjustments"
                    ]
        
        return recommendations
