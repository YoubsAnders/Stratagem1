import asyncio
import random
import time
import json
import hashlib
from collections import defaultdict
from typing import Dict, List, Optional, Tuple
from datetime import datetime, timedelta
import logging
import aiohttp
import ssl

logger = logging.getLogger(__name__)


class BrowserFingerprintRandomizer:
    """Generate realistic browser fingerprints for maximum stealth"""
    
    def __init__(self):
        self.fingerprints = self._generate_fingerprint_profiles()
        self.current_fingerprint = None
    
    def _generate_fingerprint_profiles(self) -> List[Dict]:
        """Generate realistic browser fingerprint profiles"""
        return [
            # Chrome 120 - macOS
            {
                'user_agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'platform': 'MacIntel',
                'language': 'en-US',
                'languages': ['en-US', 'en'],
                'hardware_concurrency': 8,
                'device_memory': 8,
                'max_touch_points': 0,
                'webgl_vendor': 'Google Inc. (Intel)',
                'webgl_renderer': 'ANGLE (Intel, Intel(R) Iris(TM) Plus Graphics 640, OpenGL 2.1)',
                'canvas_hash': 'canvas_hash_mac_chrome_120',
                'timezone': 'America/New_York',
                'screen_resolution': '1440x900',
                'color_depth': 24,
                'pixel_depth': 24,
                'do_not_track': '1',
                'plugins': ['PDF Viewer', 'Chrome PDF Plugin', 'Native Client'],
                'mime_types': ['application/pdf', 'application/x-google-chrome-pdf']
            },
            # Chrome 120 - Windows
            {
                'user_agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'platform': 'Win32',
                'language': 'en-US',
                'languages': ['en-US', 'en'],
                'hardware_concurrency': 12,
                'device_memory': 16,
                'max_touch_points': 0,
                'webgl_vendor': 'Google Inc. (NVIDIA)',
                'webgl_renderer': 'ANGLE (NVIDIA, NVIDIA GeForce RTX 3060, OpenGL 4.6.0)',
                'canvas_hash': 'canvas_hash_win_chrome_120',
                'timezone': 'America/Los_Angeles',
                'screen_resolution': '1920x1080',
                'color_depth': 24,
                'pixel_depth': 24,
                'do_not_track': '1',
                'plugins': ['PDF Viewer', 'Chrome PDF Plugin', 'Native Client'],
                'mime_types': ['application/pdf', 'application/x-google-chrome-pdf']
            },
            # Firefox 119 - macOS
            {
                'user_agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/119.0',
                'platform': 'MacIntel',
                'language': 'en-US',
                'languages': ['en-US', 'en'],
                'hardware_concurrency': 8,
                'device_memory': 8,
                'max_touch_points': 0,
                'webgl_vendor': 'Intel Inc.',
                'webgl_renderer': 'Intel Iris OpenGL Engine',
                'canvas_hash': 'canvas_hash_mac_firefox_119',
                'timezone': 'America/Chicago',
                'screen_resolution': '1440x900',
                'color_depth': 24,
                'pixel_depth': 24,
                'do_not_track': '1',
                'plugins': ['PDF Viewer', 'WebAuth'],
                'mime_types': ['application/pdf', 'application/x-pdf']
            },
            # Safari 17 - macOS
            {
                'user_agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15',
                'platform': 'MacIntel',
                'language': 'en-US',
                'languages': ['en-US', 'en'],
                'hardware_concurrency': 8,
                'device_memory': 8,
                'max_touch_points': 0,
                'webgl_vendor': 'Apple Inc.',
                'webgl_renderer': 'Apple M1 Pro',
                'canvas_hash': 'canvas_hash_mac_safari_17',
                'timezone': 'America/New_York',
                'screen_resolution': '1440x900',
                'color_depth': 24,
                'pixel_depth': 24,
                'do_not_track': '1',
                'plugins': ['PDF Viewer', 'WebKit built-in PDF'],
                'mime_types': ['application/pdf']
            },
            # Chrome Mobile - Android
            {
                'user_agent': 'Mozilla/5.0 (Linux; Android 10; SM-G981B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
                'platform': 'Linux armv8l',
                'language': 'en-US',
                'languages': ['en-US', 'en'],
                'hardware_concurrency': 8,
                'device_memory': 4,
                'max_touch_points': 5,
                'webgl_vendor': 'Google Inc. (ARM)',
                'webgl_renderer': 'Mali-G76 MC10',
                'canvas_hash': 'canvas_hash_android_chrome_120',
                'timezone': 'America/New_York',
                'screen_resolution': '360x640',
                'color_depth': 24,
                'pixel_depth': 24,
                'do_not_track': '1',
                'plugins': ['PDF Viewer', 'Chrome PDF Plugin'],
                'mime_types': ['application/pdf', 'application/x-google-chrome-pdf']
            }
        ]
    
    def get_random_fingerprint(self) -> Dict:
        """Get a random browser fingerprint"""
        self.current_fingerprint = random.choice(self.fingerprints)
        return self.current_fingerprint
    
    def get_fingerprint_headers(self, fingerprint: Dict) -> Dict[str, str]:
        """Generate headers based on browser fingerprint"""
        headers = {}
        
        # Basic headers
        headers['User-Agent'] = fingerprint['user_agent']
        headers['Accept-Language'] = ','.join(fingerprint['languages'])
        headers['Accept'] = 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7'
        headers['Accept-Encoding'] = 'gzip, deflate, br'
        headers['DNT'] = fingerprint['do_not_track']
        
        # Platform-specific headers
        if 'Chrome' in fingerprint['user_agent']:
            headers['sec-ch-ua'] = '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"'
            headers['sec-ch-ua-mobile'] = '?0'
            headers['sec-ch-ua-platform'] = '"macOS"' if 'Macintosh' in fingerprint['user_agent'] else '"Windows"'
        elif 'Firefox' in fingerprint['user_agent']:
            headers['Sec-Fetch-Dest'] = 'document'
            headers['Sec-Fetch-Mode'] = 'navigate'
            headers['Sec-Fetch-Site'] = 'none'
            headers['Sec-Fetch-User'] = '?1'
        
        # Additional stealth headers
        headers['Cache-Control'] = 'max-age=0'
        headers['Upgrade-Insecure-Requests'] = '1'
        headers['Connection'] = 'keep-alive'
        
        return headers
    
    def get_fingerprint_metadata(self, fingerprint: Dict) -> Dict:
        """Get metadata for fingerprint tracking"""
        return {
            'fingerprint_id': hashlib.md5(json.dumps(fingerprint, sort_keys=True).encode()).hexdigest()[:8],
            'browser_type': self._get_browser_type(fingerprint['user_agent']),
            'platform': fingerprint['platform'],
            'timezone': fingerprint['timezone'],
            'screen_resolution': fingerprint['screen_resolution'],
            'hardware_concurrency': fingerprint['hardware_concurrency'],
            'device_memory': fingerprint['device_memory']
        }
    
    def _get_browser_type(self, user_agent: str) -> str:
        """Extract browser type from user agent"""
        if 'Chrome' in user_agent:
            return 'Chrome'
        elif 'Firefox' in user_agent:
            return 'Firefox'
        elif 'Safari' in user_agent and 'Chrome' not in user_agent:
            return 'Safari'
        elif 'Edge' in user_agent:
            return 'Edge'
        else:
            return 'Unknown'


class RequestStats:
    def __init__(self):
        self.requests = []
        self.last_request_time = None
        self.failed_requests = 0
        self.successful_requests = 0

    def add_request(self, success: bool = True):
        now = datetime.now()
        self.requests.append(now)
        self.last_request_time = now
        
        if success:
            self.successful_requests += 1
        else:
            self.failed_requests += 1
        
        # Keep only requests from last hour
        cutoff = now - timedelta(hours=1)
        self.requests = [req for req in self.requests if req > cutoff]

    def get_requests_per_minute(self) -> int:
        now = datetime.now()
        cutoff = now - timedelta(minutes=1)
        recent_requests = [req for req in self.requests if req > cutoff]
        return len(recent_requests)

    def get_failure_rate(self) -> float:
        total = self.successful_requests + self.failed_requests
        return self.failed_requests / total if total > 0 else 0.0


class RateLimiter:
    def __init__(self, global_limit: int = 100, domain_limit: int = 10):
        self.global_limit = global_limit
        self.domain_limit = domain_limit
        self.global_stats = RequestStats()
        self.domain_stats: Dict[str, RequestStats] = defaultdict(RequestStats)
        self.blocked_domains = set()

    async def wait_if_needed(self, domain: str = None):
        """Wait if rate limits are exceeded"""
        # Check if domain is blocked (reduced timeout for performance)
        if domain and domain in self.blocked_domains:
            logger.warning(f"Domain {domain} is blocked, skipping...")
            await asyncio.sleep(30)  # Reduced from 5 minutes to 30 seconds
            return

        # Check global rate limit (reduced wait time)
        while self.global_stats.get_requests_per_minute() >= self.global_limit:
            logger.info(f"Global rate limit reached ({self.global_limit}/min), waiting...")
            await asyncio.sleep(10)  # Reduced from 60s to 10s

        # Check domain rate limit (reduced wait time)
        if domain:
            while self.domain_stats[domain].get_requests_per_minute() >= self.domain_limit:
                logger.info(f"Domain rate limit reached for {domain} ({self.domain_limit}/min), waiting...")
                await asyncio.sleep(10)  # Reduced from 60s to 10s

    def record_request(self, domain: str = None, success: bool = True):
        """Record a request"""
        self.global_stats.add_request(success)
        if domain:
            self.domain_stats[domain].add_request(success)
            
            # Check if domain should be blocked due to high failure rate
            if self.domain_stats[domain].get_failure_rate() > 0.8:  # 80% failure rate
                self.blocked_domains.add(domain)
                logger.warning(f"Domain {domain} blocked due to high failure rate")


class UserAgentRotator:
    def __init__(self, user_agents: List[str]):
        self.user_agents = user_agents or self._get_default_user_agents()
        self.current_index = 0

    def _get_default_user_agents(self) -> List[str]:
        """Get comprehensive list of modern user agents"""
        return [
            # Chrome (most common)
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
            "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36",
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36",
            
            # Firefox
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/119.0",
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/119.0",
            "Mozilla/5.0 (X11; Linux x86_64; rv:109.0) Gecko/20100101 Firefox/119.0",
            
            # Safari
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15",
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15",
            
            # Edge
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0",
            "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0",
            
            # Mobile Chrome
            "Mozilla/5.0 (Linux; Android 10; SM-G981B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36",
            "Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/120.0.6099.119 Mobile/15E148 Safari/604.1",
            
            # Mobile Safari
            "Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1",
            "Mozilla/5.0 (iPad; CPU OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1"
        ]

    def get_user_agent(self) -> str:
        """Get next user agent"""
        user_agent = self.user_agents[self.current_index]
        self.current_index = (self.current_index + 1) % len(self.user_agents)
        return user_agent

    def get_random_user_agent(self) -> str:
        """Get random user agent"""
        return random.choice(self.user_agents)


class SessionManager:
    def __init__(self):
        self.sessions: Dict[str, Dict] = defaultdict(dict)
        self.cookies: Dict[str, Dict] = defaultdict(dict)
        self.session_counters: Dict[str, int] = defaultdict(int)

    def get_session_id(self, domain: str) -> str:
        """Get or create session ID for domain"""
        if domain not in self.sessions:
            self.sessions[domain] = {
                'id': f"session_{len(self.sessions)}_{int(time.time())}",
                'created': datetime.now(),
                'requests': 0
            }
        return self.sessions[domain]['id']

    def update_session(self, domain: str):
        """Update session request count"""
        if domain in self.sessions:
            self.sessions[domain]['requests'] += 1
            self.sessions[domain]['last_request'] = datetime.now()

    def get_cookies(self, domain: str) -> Dict[str, str]:
        """Get cookies for domain"""
        return self.cookies.get(domain, {})

    def set_cookies(self, domain: str, cookies: Dict[str, str]):
        """Set cookies for domain"""
        self.cookies[domain].update(cookies)


class HumanBehaviorSimulator:
    def __init__(self, config: dict):
        self.config = config
        random_delays = getattr(config, 'random_delays', {})
        self.min_delay = random_delays.get('min', 0.5) if isinstance(random_delays, dict) else 0.5
        self.max_delay = random_delays.get('max', 2.0) if isinstance(random_delays, dict) else 2.0
        self.session_manager = SessionManager()
        self.last_referrer = {}  # Track referrers per domain
        self.request_patterns = defaultdict(list)  # Track request patterns
        self.fingerprint_randomizer = BrowserFingerprintRandomizer()

    async def simulate_human_delay(self):
        """Simulate human-like delays between requests"""
        delay = random.uniform(self.min_delay, self.max_delay)
        logger.debug(f"Simulating human delay: {delay:.2f}s")
        await asyncio.sleep(delay)

    def get_random_headers(self, base_headers: dict, domain: str = None, current_url: str = None) -> dict:
        """Add random headers to simulate human behavior with fingerprint randomization"""
        # Get a random browser fingerprint
        fingerprint = self.fingerprint_randomizer.get_random_fingerprint()
        
        # Start with fingerprint-based headers
        headers = self.fingerprint_randomizer.get_fingerprint_headers(fingerprint)
        
        # Merge with base headers
        headers.update(base_headers)
        
        # Modern browser headers with fingerprint consistency
        if getattr(self.config, 'vary_sec_ch_ua', True):
            chrome_versions = ['120', '119', '118', '117']
            platforms = ['"macOS"', '"Windows"', '"Linux"', '"Android"', '"iOS"']
            
            headers['sec-ch-ua'] = f'"Not_A Brand";v="8", "Chromium";v="{random.choice(chrome_versions)}", "Google Chrome";v="{random.choice(chrome_versions)}"'
            headers['sec-ch-ua-mobile'] = '?0'
            headers['sec-ch-ua-platform'] = random.choice(platforms)

        # Sec-fetch headers (modern browsers always send these)
        if getattr(self.config, 'add_sec_fetch_headers', True):
            headers['sec-fetch-dest'] = 'document'
            headers['sec-fetch-mode'] = 'navigate'
            headers['sec-fetch-site'] = 'none' if not domain else 'same-origin'
            headers['sec-fetch-user'] = '?1'

        # Accept language with fingerprint consistency
        if getattr(self.config, 'rotate_accept_language', True):
            languages = [
                'en-US,en;q=0.9',
                'en-GB,en;q=0.9',
                'en-CA,en;q=0.9',
                'en-US,en;q=0.8,es;q=0.5',
                'en-GB,en;q=0.8,fr;q=0.5',
                'en-US,en;q=0.9,de;q=0.8',
                'en-GB,en;q=0.9,fr;q=0.8',
                'fr-FR,fr;q=0.9,en;q=0.8',
                'de-DE,de;q=0.9,en;q=0.8',
                'es-ES,es;q=0.9,en;q=0.8'
            ]
            headers['Accept-Language'] = random.choice(languages)

        # Viewport with fingerprint consistency
        if getattr(self.config, 'randomize_viewport', True):
            viewports = [
                '1920,1080',
                '1366,768',
                '1440,900',
                '1536,864',
                '1280,720',
                '2560,1440',
                '1600,900',
                '1024,768',
                '375,667',  # Mobile
                '414,896'   # Mobile
            ]
            headers['Viewport-Width'] = random.choice(viewports)

        # Referrer (real browsers always send this)
        if getattr(self.config, 'add_referrer', True) and domain and current_url:
            if domain in self.last_referrer:
                headers['Referer'] = self.last_referrer[domain]
            else:
                # First visit to domain, no referrer or use search engine
                referrers = [
                    '',
                    'https://www.google.com/',
                    'https://www.bing.com/',
                    'https://www.yahoo.com/',
                    'https://duckduckgo.com/'
                ]
                headers['Referer'] = random.choice(referrers)
            # Update for next request
            self.last_referrer[domain] = current_url

        # Additional modern headers with fingerprint consistency
        accept_headers = [
            'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8'
        ]
        headers['Accept'] = random.choice(accept_headers)
        
        headers['Accept-Encoding'] = 'gzip, deflate, br'
        headers['Cache-Control'] = random.choice(['max-age=0', 'no-cache', 'no-store'])
        headers['DNT'] = random.choice(['1', '0'])
        headers['Upgrade-Insecure-Requests'] = '1'
        
        # Add session-specific headers
        if domain:
            session_id = self.session_manager.get_session_id(domain)
            headers['X-Session-ID'] = session_id
        
        # Add fingerprint metadata header for tracking
        fingerprint_metadata = self.fingerprint_randomizer.get_fingerprint_metadata(fingerprint)
        headers['X-Fingerprint-ID'] = fingerprint_metadata['fingerprint_id']
        
        return headers


class ProxyManager:
    def __init__(self, config: dict):
        self.config = config
        self.proxies = getattr(config, 'proxies', [])
        self.current_proxy_index = 0
        self.proxy_failures = defaultdict(int)
        self.max_failures = getattr(config, 'max_proxy_failures', 5)

    def get_next_proxy(self) -> Optional[str]:
        """Get next proxy from rotation"""
        if not self.proxies:
            return None
        
        # Skip proxies with too many failures
        available_proxies = [p for p in self.proxies if self.proxy_failures[p] < self.max_failures]
        if not available_proxies:
            # Reset failures if all proxies are blocked
            self.proxy_failures.clear()
            available_proxies = self.proxies
        
        proxy = random.choice(available_proxies)
        return proxy

    def record_proxy_failure(self, proxy: str):
        """Record proxy failure"""
        self.proxy_failures[proxy] += 1
        logger.warning(f"Proxy {proxy} failed {self.proxy_failures[proxy]} times")

    def record_proxy_success(self, proxy: str):
        """Record proxy success"""
        if proxy in self.proxy_failures:
            self.proxy_failures[proxy] = max(0, self.proxy_failures[proxy] - 1)


class CooldownTracker:
    """Tracks consecutive failures and implements automatic cooldown mechanisms"""
    
    def __init__(self, config=None):
        self.failure_counts = {}  # {service_name: consecutive_failure_count}
        self.cooldown_end_times = {}  # {service_name: cooldown_end_timestamp}
        
        # Use config if provided, otherwise use defaults
        if config and hasattr(config, 'cooldown') and config.cooldown:
            self.cooldown_durations = config.cooldown.cooldown_durations
            self.failure_thresholds = config.cooldown.failure_thresholds
            self.enabled = config.cooldown.enabled
        else:
            # Default values (fallback)
            self.cooldown_durations = {
                'google_news_rss': 300,  # 5 minutes
                'newsapi': 600,          # 10 minutes
                'stealth_scrapy': 180,   # 3 minutes
                'stealth_web': 180,      # 3 minutes
                'stealth_playwright': 300,  # 5 minutes
                'url_resolution': 120,   # 2 minutes
            }
            self.failure_thresholds = {
                'google_news_rss': 15,   # 15 consecutive failures
                'newsapi': 10,           # 10 consecutive failures
                'stealth_scrapy': 20,    # 20 consecutive failures
                'stealth_web': 20,       # 20 consecutive failures
                'stealth_playwright': 15, # 15 consecutive failures
                'url_resolution': 25,    # 25 consecutive failures
            }
            self.enabled = True
    
    def record_failure(self, service_name: str) -> bool:
        """
        Record a failure for a service and check if cooldown should be triggered
        
        Returns:
            bool: True if cooldown was triggered, False otherwise
        """
        if not self.enabled:
            return False
            
        if service_name not in self.failure_counts:
            self.failure_counts[service_name] = 0
        
        self.failure_counts[service_name] += 1
        
        threshold = self.failure_thresholds.get(service_name, 15)
        
        if self.failure_counts[service_name] >= threshold:
            self._trigger_cooldown(service_name)
            return True
        
        return False
    
    def record_success(self, service_name: str) -> None:
        """Record a success for a service, resetting failure count"""
        if service_name in self.failure_counts:
            self.failure_counts[service_name] = 0
    
    def is_in_cooldown(self, service_name: str) -> bool:
        """Check if a service is currently in cooldown"""
        if not self.enabled:
            return False
            
        if service_name not in self.cooldown_end_times:
            return False
        
        import time
        current_time = time.time()
        return current_time < self.cooldown_end_times[service_name]
    
    def get_cooldown_remaining(self, service_name: str) -> int:
        """Get remaining cooldown time in seconds"""
        if service_name not in self.cooldown_end_times:
            return 0
        
        import time
        current_time = time.time()
        remaining = self.cooldown_end_times[service_name] - current_time
        return max(0, int(remaining))
    
    def _trigger_cooldown(self, service_name: str) -> None:
        """Trigger cooldown for a service"""
        import time
        duration = self.cooldown_durations.get(service_name, 300)
        self.cooldown_end_times[service_name] = time.time() + duration
        
        # Reset failure count
        self.failure_counts[service_name] = 0
        
        logger.warning(f"🛑 COOLDOWN TRIGGERED: {service_name} - {duration}s cooldown period started")
    
    def get_failure_count(self, service_name: str) -> int:
        """Get current consecutive failure count for a service"""
        return self.failure_counts.get(service_name, 0)
    
    def get_status(self) -> dict:
        """Get current status of all services"""
        import time
        current_time = time.time()
        
        status = {}
        for service_name in self.failure_counts.keys():
            status[service_name] = {
                'failure_count': self.failure_counts[service_name],
                'in_cooldown': self.is_in_cooldown(service_name),
                'cooldown_remaining': self.get_cooldown_remaining(service_name),
                'threshold': self.failure_thresholds.get(service_name, 15)
            }
        
        return status


class AntiBanManager:
    def __init__(self, config):
        self.config = config
        self.rate_limiter = RateLimiter(
            global_limit=getattr(config, 'global_rate_limit', 100),
            domain_limit=getattr(config, 'rate_limit_per_domain', 10)
        )
        self.user_agent_rotator = UserAgentRotator(getattr(config, 'user_agents', []))
        self.human_simulator = HumanBehaviorSimulator(config)
        self.proxy_manager = ProxyManager(config)
        self.fingerprint_randomizer = BrowserFingerprintRandomizer()
        self.retry_count = 0
        self.max_retries = getattr(config, 'max_retries', 3)
        
        # Cooldown tracking for consecutive failures
        self.cooldown_tracker = CooldownTracker(config)

    async def prepare_request(self, domain: str = None, current_url: str = None) -> Tuple[dict, Optional[str]]:
        """Prepare request with enhanced anti-ban measures and fingerprint randomization"""
        # Wait if rate limits are exceeded
        await self.rate_limiter.wait_if_needed(domain)

        # Get proxy
        proxy = self.proxy_manager.get_next_proxy()

        # Get headers with human behavior simulation and fingerprint randomization
        headers = {
            'User-Agent': self.user_agent_rotator.get_random_user_agent(),
            'Connection': 'keep-alive'
        }

        headers = self.human_simulator.get_random_headers(headers, domain, current_url)
        
        # Record the request
        self.rate_limiter.record_request(domain)
        
        # Simulate human delay
        await self.human_simulator.simulate_human_delay()
        
        return headers, proxy

    def is_domain_blocked(self, domain: str) -> bool:
        """Check if domain is blocked"""
        return domain in self.rate_limiter.blocked_domains

    def check_cooldown(self, service_name: str) -> bool:
        """Check if a service is in cooldown"""
        return self.cooldown_tracker.is_in_cooldown(service_name)
    
    def record_failure(self, service_name: str) -> bool:
        """Record a failure and check if cooldown should be triggered"""
        return self.cooldown_tracker.record_failure(service_name)
    
    def record_success(self, service_name: str) -> None:
        """Record a success, resetting failure count"""
        self.cooldown_tracker.record_success(service_name)
    
    def get_cooldown_status(self) -> dict:
        """Get cooldown status for all services"""
        return self.cooldown_tracker.get_status()
    
    def get_failure_count(self, service_name: str) -> int:
        """Get current consecutive failure count for a service"""
        return self.cooldown_tracker.get_failure_count(service_name)

    async def delay_for_domain(self, domain: str):
        """Add intelligent delay for domain to prevent rate limiting"""
        try:
            # Check if we need to wait based on rate limits
            await self.rate_limiter.wait_if_needed(domain)
            
            # Add minimal delay for article crawling (optimized for performance)
            article_delay = random.uniform(0.1, 0.5)  # Reduced delay
            logger.debug(f"Adding article delay for {domain}: {article_delay:.2f}s")
            await asyncio.sleep(article_delay)
            
        except Exception as e:
            logger.debug(f"Error in delay_for_domain: {e}")
            # Fallback to basic delay
            await asyncio.sleep(2)

    async def handle_request_failure(self, domain: str = None, proxy: str = None, status_code: int = None):
        """Handle request failure and adjust anti-ban measures"""
        # Record failure
        self.rate_limiter.record_request(domain, success=False)
        
        # Record proxy failure if applicable
        if proxy:
            self.proxy_manager.record_proxy_failure(proxy)
        
        # Increase delay for failed requests (reduced for performance)
        if status_code in [403, 429, 503]:
            logger.warning(f"Rate limited or blocked (status {status_code}), increasing delay...")
            await asyncio.sleep(random.uniform(5, 10))  # Reduced from 30-60s to 5-10s
        
        # Update retry count
        self.retry_count += 1

    async def handle_request_success(self, domain: str = None, proxy: str = None):
        """Handle successful request"""
        # Record success
        self.rate_limiter.record_request(domain, success=True)
        
        # Record proxy success if applicable
        if proxy:
            self.proxy_manager.record_proxy_success(proxy)
        
        # Reset retry count
        self.retry_count = 0

    def should_retry(self) -> bool:
        """Check if we should retry after failure"""
        return self.retry_count < self.max_retries

    def get_current_fingerprint(self) -> Dict:
        """Get current browser fingerprint for debugging"""
        if self.human_simulator.fingerprint_randomizer.current_fingerprint:
            return self.human_simulator.fingerprint_randomizer.get_fingerprint_metadata(
                self.human_simulator.fingerprint_randomizer.current_fingerprint
            )
        return {}
