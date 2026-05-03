import os
import yaml
import aiohttp
import asyncio
from dataclasses import dataclass
from typing import List, Optional, Dict, Any
from dotenv import load_dotenv

load_dotenv()


@dataclass
class LaravelAPIConfig:
    base_url: str = "http://localhost:8000/api/v1"
    bearer_token: str = "your-api-token-here"
    timeout: int = 30
    max_retries: int = 3
    retry_delay: int = 5


@dataclass
class RedisConfig:
    host: str = "localhost"
    port: int = 6379
    db: int = 0
    password: Optional[str] = None
    timeout: int = 5
    max_connections: int = 10
    enabled: bool = True


@dataclass
class CrawlerConfig:
    max_concurrent_requests: int = 5
    request_timeout: int = 30
    max_retries_per_request: int = 3
    delay_between_requests: int = 2


@dataclass
class SystemCooldownConfig:
    """Configuration for system-wide cooldown mechanisms"""
    enabled: bool = True
    
    # System-wide failure thresholds
    system_failure_threshold: int = 50  # Total system failures before cooldown
    consecutive_cycle_failures: int = 3  # Consecutive failed cycles before cooldown
    
    # System cooldown durations (in seconds)
    short_cooldown: int = 1800    # 30 minutes for minor issues
    medium_cooldown: int = 7200   # 2 hours for moderate issues  
    long_cooldown: int = 21600    # 6 hours for major issues
    
    # Cooldown escalation
    escalation_enabled: bool = True
    escalation_multiplier: float = 2.0  # Multiply cooldown duration for repeated triggers
    
    # Critical service escalation
    critical_services: List[str] = None  # Services that trigger immediate system cooldown
    critical_service_cooldown_duration: int = 3600  # 1 hour for critical service failures
    
    # Service pause/resume
    pause_service_on_cooldown: bool = True
    auto_resume_enabled: bool = True
    max_cooldown_duration: int = 86400  # 24 hours maximum cooldown
    
    # Persistence
    persist_cooldown_state: bool = True
    cooldown_state_file: str = "data/system_cooldown_state.json"
    
    def __post_init__(self):
        if self.critical_services is None:
            self.critical_services = [
                'google_news_rss',  # Critical - primary news source
                'newsapi'           # Critical - fallback news source
            ]


@dataclass
class CooldownConfig:
    """Configuration for cooldown mechanisms"""
    enabled: bool = True
    
    # Failure thresholds (consecutive failures before cooldown)
    failure_thresholds: Dict[str, int] = None
    
    # Cooldown durations in seconds
    cooldown_durations: Dict[str, int] = None
    
    def __post_init__(self):
        if self.failure_thresholds is None:
            self.failure_thresholds = {
                'google_news_rss': 15,   # 15 consecutive failures
                'newsapi': 10,           # 10 consecutive failures
                'stealth_scrapy': 20,    # 20 consecutive failures
                'stealth_web': 20,       # 20 consecutive failures
                'stealth_playwright': 15, # 15 consecutive failures
                'url_resolution': 25,    # 25 consecutive failures
            }
        
        if self.cooldown_durations is None:
            self.cooldown_durations = {
                'google_news_rss': 300,  # 5 minutes
                'newsapi': 600,          # 10 minutes
                'stealth_scrapy': 180,   # 3 minutes
                'stealth_web': 180,      # 3 minutes
                'stealth_playwright': 300, # 5 minutes
                'url_resolution': 120,   # 2 minutes
            }


@dataclass
class AntiBanConfig:
    enabled: bool = True
    rate_limit_per_domain: int = 50
    global_rate_limit: int = 300
    max_retries: int = 3
    max_proxy_failures: int = 5
    proxies: List[str] = None
    user_agents: List[str] = None
    vary_sec_ch_ua: bool = True
    rotate_accept_language: bool = True
    randomize_viewport: bool = True
    add_referrer: bool = True
    add_sec_fetch_headers: bool = True
    session_persistence: bool = True
    rotate_headers: bool = True
    simulate_mouse_movement: bool = False
    handle_javascript: bool = False
    fingerprint_randomization: bool = True
    rotate_fingerprints: bool = True
    fingerprint_consistency: bool = True
    random_delays: dict = None
    cooldown: CooldownConfig = None

    def __post_init__(self):
        if self.proxies is None:
            self.proxies = []
        if self.user_agents is None:
            self.user_agents = [
                "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                "Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:109.0) Gecko/20100101 Firefox/119.0",
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/119.0",
                "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15",
                "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0",
                "Mozilla/5.0 (Linux; Android 10; SM-G981B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36",
                "Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1"
            ]
        if self.random_delays is None:
            self.random_delays = {"min": 0.2, "max": 0.8}
        if self.cooldown is None:
            self.cooldown = CooldownConfig()
        elif isinstance(self.cooldown, dict):
            # Convert dict to CooldownConfig object
            self.cooldown = CooldownConfig(**self.cooldown)


@dataclass
class LoggingConfig:
    level: str = "INFO"
    format: str = "%(asctime)s - %(name)s - %(levelname)s - %(message)s"
    file: str = "logs/crawler.log"


@dataclass
class NLPConfig:
    language_detection: bool = True
    entity_extraction: bool = True
    sentiment_analysis: bool = True
    topic_tagging: bool = True
    content_summarization: bool = False
    geographic_focus: bool = True
    source_location: bool = True


@dataclass
class ContentExtractionConfig:
    use_trafilatura: bool = True
    fallback_to_beautifulsoup: bool = True
    extract_metadata: bool = True
    clean_html: bool = True


@dataclass
class ContentFreshnessConfig:
    enabled: bool = True
    max_age_months: int = 6
    fallback_to_current_date: bool = True
    strict_mode: bool = False


@dataclass
class BatchSizeConfig:
    """Configuration for a specific batch size category"""
    max_batch_size: int
    max_concurrent: int
    batch_delay: float
    batch_timeout: float

@dataclass
class BatchManagementConfig:
    """Configuration for progressive batch management"""
    batch_sizes: Dict[str, BatchSizeConfig]
    sample_size: int = 2
    timeout_threshold: float = 0.5
    max_retries: int = 2
    retry_delay: float = 1.0
    requests_per_minute: int = 20
    burst_limit: int = 5
    
    def __post_init__(self):
        # Convert dict to BatchSizeConfig objects if needed
        if isinstance(self.batch_sizes, dict):
            converted_sizes = {}
            for key, value in self.batch_sizes.items():
                if isinstance(value, dict):
                    converted_sizes[key] = BatchSizeConfig(**value)
                else:
                    converted_sizes[key] = value
            self.batch_sizes = converted_sizes

@dataclass
class GoogleNewsRSSConfig:
    enabled: bool = True
    use_date_optimization: bool = True
    max_entries: int = 20
    timeout: int = 15
    max_resolve_urls: int = 30
    freshness_config: ContentFreshnessConfig = None
    batch_management: BatchManagementConfig = None
    
    def __post_init__(self):
        if self.freshness_config is None:
            self.freshness_config = ContentFreshnessConfig()
        elif isinstance(self.freshness_config, dict):
            # Convert dict to ContentFreshnessConfig object
            self.freshness_config = ContentFreshnessConfig(**self.freshness_config)
        
        if self.batch_management is None:
            # Create default batch management config
            self.batch_management = BatchManagementConfig(
                batch_sizes={
                    'small': BatchSizeConfig(10, 3, 1.0, 30.0),
                    'medium': BatchSizeConfig(8, 2, 2.0, 45.0),
                    'large': BatchSizeConfig(6, 2, 3.0, 60.0),
                    'xlarge': BatchSizeConfig(4, 1, 5.0, 90.0)
                }
            )
        elif isinstance(self.batch_management, dict):
            # Convert dict to BatchManagementConfig object
            self.batch_management = BatchManagementConfig(**self.batch_management)


@dataclass
class Config:
    laravel_api: LaravelAPIConfig
    redis: RedisConfig
    crawler: CrawlerConfig
    anti_ban: AntiBanConfig
    logging: LoggingConfig
    nlp: NLPConfig
    content_extraction: ContentExtractionConfig
    content_freshness: ContentFreshnessConfig
    google_news_rss: GoogleNewsRSSConfig
    system_cooldown: SystemCooldownConfig = None
    # Dynamic crawler selection config
    min_samples_for_decision: int = 5
    confidence_threshold: float = 0.7
    adaptation_rate: float = 0.1
    performance_window_hours: int = 24
    performance_data_file: str = 'data/crawler_performance.json'
    selector_data_file: str = 'data/selector_performance.json'

    @classmethod
    async def from_laravel_api(cls, api_base_url: str = None, bearer_token: str = None) -> 'Config':
        """Load configuration from Laravel API with YAML fallback"""
        # Use environment variables or provided parameters
        api_base_url = api_base_url or os.getenv('LARAVEL_API_URL', 'http://localhost:8000/api/v1')
        bearer_token = bearer_token or os.getenv('LARAVEL_API_TOKEN', 'your-api-token-here')
        
        # First, try to load base config from YAML (for connectivity details)
        yaml_config = None
        try:
            yaml_config = cls.from_yaml('config.yaml')
            print(f"✅ Loaded base config from YAML with Laravel API: {yaml_config.laravel_api.base_url}")
        except Exception as e:
            print(f"⚠️ Failed to load YAML config: {e}")
        
        # Use YAML config for Laravel connectivity if available
        if yaml_config:
            api_base_url = yaml_config.laravel_api.base_url
            bearer_token = yaml_config.laravel_api.bearer_token
        
        # Now try to fetch additional configuration from Laravel API
        laravel_config_data = {}
        try:
            async with aiohttp.ClientSession() as session:
                headers = {
                    'Authorization': f'Bearer {bearer_token}',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
                
                async with session.get(f'{api_base_url}/continuous-crawler/config', headers=headers) as response:
                    if response.status == 200:
                        data = await response.json()
                        laravel_config_data = data.get('data', {})
                        print(f"✅ Successfully loaded additional config from Laravel API")
                    else:
                        print(f"⚠️ Failed to fetch config from Laravel API: {response.status}, using YAML fallback")
        except Exception as e:
            print(f"⚠️ Error fetching config from Laravel API: {e}, using YAML fallback")
        
        # Create config instance - prioritize Laravel data, fallback to YAML
        if yaml_config and not laravel_config_data:
            # Use YAML config as primary
            config_instance = yaml_config
            print(f"📄 Using YAML configuration as primary source")
        else:
            # Merge Laravel config with YAML fallback
            config_data = laravel_config_data
            
            # Use YAML config as base if Laravel config is incomplete
            if yaml_config:
                # Merge Laravel data with YAML defaults
                laravel_api_data = config_data.get('laravel_api', {})
                if not laravel_api_data.get('base_url'):
                    laravel_api_data['base_url'] = yaml_config.laravel_api.base_url
                if not laravel_api_data.get('bearer_token'):
                    laravel_api_data['bearer_token'] = yaml_config.laravel_api.bearer_token
                config_data['laravel_api'] = laravel_api_data
                
                # Fill in missing sections with YAML data
                for section in ['crawler', 'anti_ban', 'logging', 'nlp', 'content_extraction', 'content_freshness']:
                    if section not in config_data:
                        section_data = getattr(yaml_config, section)
                        config_data[section] = section_data.__dict__ if hasattr(section_data, '__dict__') else {}
                
                # Preserve news_sources from YAML if not in Laravel config
                if 'news_sources' not in config_data and hasattr(yaml_config, 'news_sources'):
                    config_data['news_sources'] = yaml_config.news_sources
            
            config_instance = cls(
                laravel_api=LaravelAPIConfig(**config_data.get('laravel_api', {})),
                redis=RedisConfig(**config_data.get('redis', {})),
                crawler=CrawlerConfig(**config_data.get('crawler', {})),
                anti_ban=AntiBanConfig(**config_data.get('anti_ban', {})),
                logging=LoggingConfig(**config_data.get('logging', {})),
                nlp=NLPConfig(**config_data.get('nlp', {})),
                content_extraction=ContentExtractionConfig(**config_data.get('content_extraction', {})),
                content_freshness=ContentFreshnessConfig(**config_data.get('content_freshness', {})),
                google_news_rss=GoogleNewsRSSConfig(**config_data.get('google_news_rss', {})),
                system_cooldown=SystemCooldownConfig(**config_data.get('system_cooldown', {}))
            )
            
            # Add dynamic crawler selection config
            dynamic_config = config_data.get('dynamic_crawler_selection', {})
            config_instance.min_samples_for_decision = dynamic_config.get('min_samples_for_decision', 5)
            config_instance.confidence_threshold = dynamic_config.get('confidence_threshold', 0.7)
            config_instance.adaptation_rate = dynamic_config.get('adaptation_rate', 0.1)
            config_instance.performance_window_hours = dynamic_config.get('performance_window_hours', 24)
            config_instance.performance_data_file = dynamic_config.get('performance_data_file', 'data/crawler_performance.json')
            config_instance.selector_data_file = dynamic_config.get('selector_data_file', 'data/selector_performance.json')
            
            # Add API credentials as attributes
            config_instance.social_media_apis = config_data.get('social_media_apis', {})
            config_instance.news_api = config_data.get('news_api', {})
            config_instance.news_sources = config_data.get('news_sources', {})
            config_instance.test_sources = config_data.get('test_sources', [])
        
        return config_instance

    @classmethod
    def from_yaml(cls, file_path: str) -> 'Config':
        """Load configuration from YAML file with environment variable substitution (DEPRECATED - use from_laravel_api)"""
        with open(file_path, 'r') as file:
            content = file.read()
            
        # Substitute environment variables
        content = os.path.expandvars(content)
        
        # Parse YAML
        config_data = yaml.safe_load(content)
        
        # Create config instance
        google_news_data = config_data.get('google_news_rss', {})
        if 'freshness_config' in google_news_data:
            google_news_data['freshness_config'] = ContentFreshnessConfig(**google_news_data['freshness_config'])
        
        config_instance = cls(
            laravel_api=LaravelAPIConfig(**config_data.get('laravel_api', {})),
            redis=RedisConfig(**config_data.get('redis', {})),
            crawler=CrawlerConfig(**config_data.get('crawler', {})),
            anti_ban=AntiBanConfig(**config_data.get('anti_ban', {})),
            logging=LoggingConfig(**config_data.get('logging', {})),
            nlp=NLPConfig(**config_data.get('nlp', {})),
            content_extraction=ContentExtractionConfig(**config_data.get('content_extraction', {})),
            content_freshness=ContentFreshnessConfig(**config_data.get('content_freshness', {})),
            google_news_rss=GoogleNewsRSSConfig(**google_news_data),
            system_cooldown=SystemCooldownConfig(**config_data.get('system_cooldown', {}))
        )
        
        # Add API credentials as attributes
        config_instance.social_media_apis = config_data.get('social_media_apis', {})
        config_instance.news_api = config_data.get('news_api', {})
        config_instance.news_sources = config_data.get('news_sources', {})
        
        return config_instance

    @classmethod
    def from_laravel_api_sync(cls, api_base_url: str = None, bearer_token: str = None) -> 'Config':
        """Synchronous wrapper for from_laravel_api"""
        def run_async_safely(coro):
            """Safely run async code from synchronous context"""
            try:
                # Try to get the current event loop
                loop = asyncio.get_event_loop()
                if loop.is_running():
                    # If there's already a running loop, we need to use a different approach
                    import concurrent.futures
                    with concurrent.futures.ThreadPoolExecutor() as executor:
                        future = executor.submit(asyncio.run, coro)
                        return future.result()
                else:
                    # No running loop, we can use asyncio.run
                    return asyncio.run(coro)
            except RuntimeError:
                # No event loop exists, create a new one
                return asyncio.run(coro)
        
        return run_async_safely(cls.from_laravel_api(api_base_url, bearer_token))

    def validate(self) -> bool:
        """Validate configuration"""
        if not self.laravel_api.bearer_token:
            raise ValueError("Laravel API bearer_token is required")
        if not self.laravel_api.base_url:
            raise ValueError("Laravel API base_url is required")
        return True
