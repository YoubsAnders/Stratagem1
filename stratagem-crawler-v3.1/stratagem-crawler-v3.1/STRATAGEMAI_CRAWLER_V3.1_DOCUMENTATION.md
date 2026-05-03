# StratagemAI Crawler v3.1 - Comprehensive Documentation

## Table of Contents
1. [Overview](#overview)
2. [Architecture](#architecture)
3. [Core Components](#core-components)
4. [Crawler Types](#crawler-types)
5. [Content Processing Pipeline](#content-processing-pipeline)
6. [Laravel Integration](#laravel-integration)
7. [API Endpoints](#api-endpoints)
8. [Configuration](#configuration)
9. [Anti-Ban System](#anti-ban-system)
10. [Statistics & Monitoring](#statistics--monitoring)
11. [Continuous Crawler Service](#continuous-crawler-service)
12. [Installation & Setup](#installation--setup)
13. [Usage Examples](#usage-examples)
14. [Performance Optimization](#performance-optimization)
15. [Troubleshooting](#troubleshooting)

---

## Overview

StratagemAI Crawler v3.1 is a sophisticated, multi-modal web crawling system designed for comprehensive content discovery and analysis. It combines multiple crawling strategies, advanced content processing, and seamless Laravel integration to provide a robust solution for competitive intelligence and content monitoring.

### Key Features
- **Multi-Modal Crawling**: RSS feeds, web scraping, social media, news APIs
- **Dynamic Crawler Selection**: AI-powered selection of optimal crawler based on performance
- **Advanced Content Processing**: NLP analysis, sentiment detection, entity extraction
- **Laravel Integration**: Seamless API integration with Laravel backend
- **Anti-Ban Protection**: Sophisticated rate limiting and browser simulation
- **Continuous Operation**: Background service with smart scheduling
- **Real-time Statistics**: Comprehensive monitoring and analytics

---

## Architecture

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    StratagemAI Crawler v3.1                 │
├─────────────────────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │   Laravel   │  │   Flask     │  │ Continuous │         │
│  │   Client    │  │    API      │  │  Service   │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
├─────────────────────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │   Crawler   │  │   Content   │  │   Stats     │         │
│  │   Selector  │  │  Processor  │  │  Collector  │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
├─────────────────────────────────────────────────────────────┤
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐         │
│  │     RSS     │  │     Web     │  │   Social    │         │
│  │   Crawler   │  │   Crawler   │  │   Crawler   │         │
│  └─────────────┘  └─────────────┘  └─────────────┘         │
└─────────────────────────────────────────────────────────────┘
```

### Component Relationships

- **Laravel Client**: Handles all communication with Laravel backend
- **Flask API**: Provides REST endpoints for job management and statistics
- **Continuous Service**: Background daemon for automated crawling
- **Crawler Selector**: AI-powered crawler selection based on performance
- **Content Processors**: Pipeline for content analysis and enrichment
- **Statistics Collector**: Real-time performance monitoring

---

## Core Components

### 1. Core Models (`core/models.py`)

#### Data Models
```python
@dataclass
class Source:
    id: str
    name: str
    url: str
    base_url: str
    endpoint_path: Optional[str]
    type: SourceType
    is_active: bool
    priority: CrawlPriority
    created_at: Optional[datetime]
    updated_at: Optional[datetime]

@dataclass
class Keyword:
    id: str
    phrase: str
    priority: CrawlPriority
    crawl_status: CrawlStatus
    last_crawled_at: Optional[datetime]
    next_crawl_at: Optional[datetime]
    consecutive_failures: int

@dataclass
class Competitor:
    id: str
    name: str
    priority: CrawlPriority
    crawl_status: CrawlStatus
    last_crawled_at: Optional[datetime]
    next_crawl_at: Optional[datetime]
    consecutive_failures: int

@dataclass
class CrawlResult:
    id: str
    url: str
    title: str
    content: str
    published_date: Optional[datetime]
    source_id: str
    keyword_id: Optional[str]
    competitor_id: Optional[str]
    content_type: ContentType
    sentiment: Optional[SentimentType]
    topics: List[str]
    entities: List[str]
    quality_score: float
    geographic_focus: Optional[str]
    created_at: datetime
```

#### Enums
- **CrawlPriority**: URGENT, HIGH, MEDIUM, LOW, CRITICAL
- **SourceType**: RSS, RSS_FEED, NEWS_API, NEWS, WEB, WEB_SCRAPE, SOCIAL, SOCIAL_MEDIA, COMPETITOR_SOCIAL
- **ContentType**: NEWS_ARTICLE, BLOG_POST, SOCIAL_POST, PRODUCT_PAGE, LANDING_PAGE
- **SentimentType**: POSITIVE, NEGATIVE, NEUTRAL
- **CrawlStatus**: PENDING, IN_PROGRESS, COMPLETED, FAILED, SKIPPED

### 2. Configuration System (`core/config.py`)

#### LaravelAPIConfig
```python
@dataclass
class LaravelAPIConfig:
    base_url: str
    bearer_token: str
    timeout: int = 30
    max_retries: int = 3
    retry_delay: int = 5
```

#### CrawlerConfig
```python
@dataclass
class CrawlerConfig:
    max_concurrent_requests: int = 5
    request_timeout: int = 30
    max_retries_per_request: int = 3
    delay_between_requests: int = 2
```

#### AntiBanConfig
```python
@dataclass
class AntiBanConfig:
    enabled: bool = True
    rate_limit_per_domain: int = 50
    global_rate_limit: int = 300
    max_retries: int = 3
    max_proxy_failures: int = 5
    proxies: List[str] = field(default_factory=list)
    user_agents: List[str] = field(default_factory=list)
    vary_sec_ch_ua: bool = True
    rotate_accept_language: bool = True
    randomize_viewport: bool = True
    add_referrer: bool = True
    add_sec_fetch_headers: bool = True
    session_persistence: bool = True
    random_delays: Dict[str, float] = field(default_factory=lambda: {"min": 0.2, "max": 0.8})
    rotate_headers: bool = True
    simulate_mouse_movement: bool = False
    handle_javascript: bool = False
    fingerprint_randomization: bool = True
    rotate_fingerprints: bool = True
    fingerprint_consistency: bool = True
```

### 3. Dynamic Crawler Selector (`core/crawler_selector.py`)

The Dynamic Crawler Selector uses machine learning to automatically choose the best crawler for each target based on historical performance data.

#### Features
- **Performance Tracking**: Monitors success rates, speed, and quality for each crawler
- **Adaptive Selection**: Learns from past performance to improve future selections
- **Confidence Scoring**: Provides confidence levels for crawler selections
- **Fallback Mechanisms**: Automatically falls back to alternative crawlers on failure

#### Selection Algorithm
```python
def select_crawler(self, target: CrawlTarget) -> str:
    """
    Select the best crawler for a given target based on:
    1. Historical performance data
    2. Target characteristics (type, domain, etc.)
    3. Current system load
    4. Anti-ban considerations
    """
```

---

## Crawler Types

### 1. RSS Crawler (`crawlers/rss_crawler.py`)

**Purpose**: Efficiently crawls RSS feeds for news and blog content

**Features**:
- Feed parsing and validation
- Content freshness filtering
- Automatic feed discovery
- Rate limiting per feed
- Duplicate detection

**Configuration**:
```python
class RSSCrawlerConfig:
    max_entries_per_feed: int = 50
    freshness_filter_days: int = 30
    duplicate_check: bool = True
    content_extraction: bool = True
```

### 2. Web Crawler (`crawlers/web_crawler.py`)

**Purpose**: General-purpose web scraping with BeautifulSoup

**Features**:
- HTML parsing and content extraction
- JavaScript handling (basic)
- Link following
- Image and media extraction
- Metadata extraction

**Configuration**:
```python
class WebCrawlerConfig:
    max_depth: int = 3
    max_pages: int = 100
    respect_robots_txt: bool = True
    extract_images: bool = True
    extract_links: bool = True
```

### 3. Playwright Crawler (`crawlers/playwright_crawler.py`)

**Purpose**: Advanced web scraping with full JavaScript support

**Features**:
- Full JavaScript execution
- Dynamic content handling
- Screenshot capture
- Network request interception
- Cloudflare bypass
- Mobile device simulation

**Configuration**:
```python
class PlaywrightCrawlerConfig:
    headless: bool = True
    browser_type: str = "chromium"  # chromium, firefox, webkit
    viewport: Dict[str, int] = {"width": 1920, "height": 1080}
    user_agent: Optional[str] = None
    proxy: Optional[str] = None
    timeout: int = 30000
```

### 4. Targeted Crawler (`crawlers/targeted_crawler.py`)

**Purpose**: Specialized crawler for specific targets with advanced filtering

**Features**:
- Keyword-based content filtering
- Semantic matching
- Quality scoring
- Geographic focus detection
- Sentiment analysis integration

**Configuration**:
```python
class TargetedCrawlerConfig:
    use_nlp_api: bool = True
    max_concurrent: int = 5
    quality_threshold: float = 0.7
    semantic_threshold: float = 0.8
    geographic_focus: bool = True
```

### 5. Social Media Crawler (`crawlers/social_media_crawler.py`)

**Purpose**: Crawls social media platforms for mentions and content

**Features**:
- Platform-specific adapters
- Hashtag and mention tracking
- User profile crawling
- Post engagement metrics
- Content type detection

**Supported Platforms**:
- Twitter/X
- LinkedIn
- Facebook
- Instagram
- YouTube

### 6. News API Crawler (`crawlers/news_api_crawler.py`)

**Purpose**: Integrates with news APIs for comprehensive news coverage

**Features**:
- Multiple news API support
- Query optimization
- Result deduplication
- Source credibility scoring
- Language detection

**Supported APIs**:
- NewsAPI
- Google News API
- Bing News API
- Custom news sources

### 7. Google News RSS Crawler (`crawlers/google_news_rss.py`)

**Purpose**: Specialized crawler for Google News RSS feeds

**Features**:
- Google News RSS parsing
- Geographic filtering
- Language detection
- Source diversity
- Freshness filtering

### 8. Hybrid Crawler (`crawlers/hybrid_crawler.py`)

**Purpose**: Combines multiple crawlers for comprehensive coverage

**Features**:
- Multi-crawler orchestration
- Result aggregation
- Duplicate elimination
- Quality-based ranking
- Fallback mechanisms

---

## Content Processing Pipeline

### 1. Content Analyzer (`processors/content_analyzer.py`)

**Purpose**: Comprehensive content analysis and enrichment

**Features**:
- Text preprocessing
- Language detection
- Content type classification
- Readability scoring
- Keyword extraction

**Methods**:
```python
def analyze_content(self, content: str) -> Dict[str, Any]:
    """
    Performs comprehensive content analysis:
    - Language detection
    - Content type classification
    - Readability metrics
    - Keyword extraction
    - Text statistics
    """
```

### 2. Quality Scorer (`processors/quality_scorer.py`)

**Purpose**: Evaluates content quality using multiple metrics

**Scoring Factors**:
- Content length and depth
- Writing quality
- Source credibility
- Freshness
- Relevance to keywords
- Geographic relevance

**Scoring Algorithm**:
```python
def score_content(self, content: str, metadata: Dict) -> float:
    """
    Calculates quality score (0.0 - 1.0) based on:
    - Content length and structure
    - Writing quality metrics
    - Source credibility
    - Freshness
    - Relevance
    """
```

### 3. Duplicate Filter (`processors/duplicate_filter.py`)

**Purpose**: Prevents duplicate content from being processed

**Features**:
- Content hashing
- Semantic similarity detection
- URL normalization
- Cross-source duplicate detection
- Laravel API integration

**Methods**:
```python
def is_duplicate(self, content: str, url: str) -> bool:
    """
    Checks if content is duplicate using:
    - Content hash comparison
    - Semantic similarity
    - URL pattern matching
    - Database lookup
    """
```

### 4. Sentiment Analyzer (`processors/sentiment_analyzer.py`)

**Purpose**: Analyzes sentiment of content

**Features**:
- Multi-language sentiment analysis
- Confidence scoring
- Emotion detection
- Context-aware analysis
- Batch processing

**Methods**:
```python
def analyze_sentiment(self, text: str) -> Dict[str, Any]:
    """
    Analyzes sentiment and returns:
    - Sentiment type (positive/negative/neutral)
    - Confidence score
    - Emotion breakdown
    - Context analysis
    """
```

### 5. Topic Extractor (`processors/topic_extractor.py`)

**Purpose**: Extracts topics and themes from content

**Features**:
- Topic modeling
- Keyword extraction
- Theme identification
- Category classification
- Hierarchical topic structure

### 6. Entity Extractor (`processors/entity_extractor.py`)

**Purpose**: Extracts named entities from content

**Features**:
- Named Entity Recognition (NER)
- Entity linking
- Entity relationship extraction
- Geographic entity detection
- Organization and person extraction

### 7. Geographic Focus Processor (`processors/geographic_focus.py`)

**Purpose**: Identifies geographic relevance of content

**Features**:
- Location extraction
- Geographic relevance scoring
- Regional focus detection
- Country/region classification
- Geographic entity mapping

### 8. Semantic Matcher (`processors/semantic_matcher_v2.py`)

**Purpose**: Advanced semantic matching for content relevance

**Features**:
- Vector-based similarity
- Context-aware matching
- Multi-language support
- Domain-specific models
- Real-time matching

---

## Laravel Integration

### Laravel Client (`integrations/laravel_client.py`)

The Laravel client handles all communication with the Laravel backend, providing a seamless integration layer.

#### Key Methods

```python
class LaravelAPIClient:
    async def get_keywords(self) -> List[Keyword]
    async def get_competitors(self) -> List[Competitor]
    async def get_sources(self) -> List[Source]
    async def save_crawl_result(self, result: CrawlResult)
    async def update_keyword_status(self, keyword_id: str, status: CrawlStatus)
    async def update_competitor_status(self, competitor_id: str, status: CrawlStatus)
    async def store_execution_result(self, execution_result: Dict[str, Any])
    async def send_notification(self, notification_type: str, title: str, message: str, metadata: Dict = None)
```

#### Authentication
- Bearer token authentication
- Automatic token refresh
- Request retry logic
- Error handling and logging

#### Data Synchronization
- Real-time status updates
- Batch result processing
- Conflict resolution
- Data validation

### Laravel Client Extensions (`integrations/laravel_client_extensions.py`)

Additional utilities for Laravel integration:

```python
def extract_entity_names(text: str) -> List[str]
def extract_topic_names(text: str) -> List[str]
def extract_location_names(text: str) -> List[str]
def format_published_date(date_str: str) -> Optional[datetime]
def format_source_name(source_data: Dict) -> str
```

---

## API Endpoints

### Unified Crawler API (`api/unified_crawler_api.py`)

The Flask API provides REST endpoints for job management and statistics.

#### Job Management Endpoints

```python
# Start a crawl job
POST /api/crawl-job
{
    "keywords": ["keyword1", "keyword2"],
    "competitors": ["competitor1"],
    "mode": "both",  # keywords, competitors, both
    "limit": 10
}

# Get job status
GET /api/crawl-job/{job_id}

# Cancel a job
DELETE /api/crawl-job/{job_id}

# Get job results
GET /api/crawl-job/{job_id}/results
```

#### Statistics Endpoints

```python
# Get crawler overview
GET /api/overview

# Get performance statistics
GET /api/performance

# Get crawler health
GET /api/crawl-health

# Get resource usage
GET /api/crawl-resources
```

#### Response Format

```json
{
    "status": "success",
    "data": {
        "job_id": "uuid",
        "status": "completed",
        "results_found": 25,
        "results_saved": 23,
        "execution_time": 45.2,
        "memory_usage": 512.5,
        "cpu_usage": 15.3
    },
    "message": "Job completed successfully"
}
```

---

## Configuration

### Configuration File (`config.yaml`)

The crawler uses a comprehensive YAML configuration file:

```yaml
# Laravel API Configuration
laravel_api:
  base_url: "http://stratagemai-tool.test/api/v1"
  bearer_token: "your-bearer-token"
  timeout: 30
  max_retries: 3
  retry_delay: 5

# Crawler Settings
crawler:
  max_concurrent_requests: 5
  request_timeout: 30
  max_retries_per_request: 3
  delay_between_requests: 2

# Dynamic Crawler Selection
min_samples_for_decision: 2
confidence_threshold: 0.6
adaptation_rate: 0.2
performance_window_hours: 24
performance_data_file: "data/crawler_performance.json"
selector_data_file: "data/selector_performance.json"

# Anti-ban Configuration
anti_ban:
  enabled: true
  rate_limit_per_domain: 50
  global_rate_limit: 300
  max_retries: 3
  max_proxy_failures: 5
  proxies: []
  user_agents: []
  vary_sec_ch_ua: true
  rotate_accept_language: true
  randomize_viewport: true
  add_referrer: true
  add_sec_fetch_headers: true
  session_persistence: true
  random_delays:
    min: 0.2
    max: 0.8
  rotate_headers: true
  simulate_mouse_movement: false
  handle_javascript: false
  fingerprint_randomization: true
  rotate_fingerprints: true
  fingerprint_consistency: true

# Logging Configuration
logging:
  level: "DEBUG"
  format: "%(asctime)s - %(name)s - %(levelname)s - %(message)s"
  file: "logs/crawler.log"

# NLP Configuration
nlp:
  language_detection: true
  entity_extraction: true
  sentiment_analysis: true
  topic_tagging: true
  content_summarization: false

# Content Extraction
content_extraction:
  use_trafilatura: true
  fallback_to_beautifulsoup: true
  extract_metadata: true
  clean_html: true

# Content Freshness Filter
content_freshness:
  enabled: true
  max_age_months: 6
  fallback_to_current_date: true
  strict_mode: false
```

### Environment Variables

The crawler also supports environment variable configuration:

```bash
# Laravel API
LARAVEL_API_URL=http://stratagemai-tool.test/api/v1
LARAVEL_API_TOKEN=your-bearer-token

# Crawler Settings
CRAWLER_MAX_CONCURRENT=5
CRAWLER_TIMEOUT=30
CRAWLER_MAX_RETRIES=3

# Anti-ban Settings
ANTI_BAN_ENABLED=true
ANTI_BAN_RATE_LIMIT=50
ANTI_BAN_GLOBAL_LIMIT=300

# Logging
LOG_LEVEL=DEBUG
LOG_FILE=logs/crawler.log
```

---

## Anti-Ban System

### Anti-Ban Module (`utils/anti_ban.py`)

The anti-ban system provides sophisticated protection against detection and blocking.

#### Features

1. **Rate Limiting**
   - Per-domain rate limits
   - Global rate limits
   - Adaptive rate adjustment
   - Burst protection

2. **User Agent Rotation**
   - Comprehensive user agent database
   - Realistic browser simulation
   - Device-specific agents
   - Mobile and desktop variants

3. **Header Randomization**
   - Accept-Language rotation
   - Sec-CH-UA variation
   - Referrer randomization
   - Sec-Fetch headers

4. **Browser Fingerprinting**
   - Viewport randomization
   - Fingerprint consistency
   - Canvas fingerprinting protection
   - WebGL fingerprinting protection

5. **Session Management**
   - Session persistence
   - Cookie handling
   - Session rotation
   - State management

6. **Proxy Support**
   - HTTP/HTTPS proxies
   - SOCKS5 proxies
   - Proxy rotation
   - Proxy health checking

#### Configuration

```python
class AntiBanConfig:
    enabled: bool = True
    rate_limit_per_domain: int = 50
    global_rate_limit: int = 300
    max_retries: int = 3
    max_proxy_failures: int = 5
    proxies: List[str] = []
    user_agents: List[str] = []
    vary_sec_ch_ua: bool = True
    rotate_accept_language: bool = True
    randomize_viewport: bool = True
    add_referrer: bool = True
    add_sec_fetch_headers: bool = True
    session_persistence: bool = True
    random_delays: Dict[str, float] = {"min": 0.2, "max": 0.8}
    rotate_headers: bool = True
    simulate_mouse_movement: bool = False
    handle_javascript: bool = False
    fingerprint_randomization: bool = True
    rotate_fingerprints: bool = True
    fingerprint_consistency: bool = True
```

#### Usage

```python
from utils.anti_ban import AntiBanManager

# Initialize anti-ban manager
anti_ban = AntiBanManager(config.anti_ban)

# Check if request is allowed
if anti_ban.can_make_request(url):
    # Make request
    response = await make_request(url)
    anti_ban.record_request(url, success=True)
else:
    # Wait or use alternative strategy
    await anti_ban.wait_for_rate_limit(url)
```

---

## Statistics & Monitoring

### Statistics Collector (`core/stats_collector.py`)

The statistics collector provides comprehensive monitoring and analytics.

#### Metrics Collected

1. **Execution Metrics**
   - Total executions
   - Success/failure rates
   - Average execution time
   - Resource usage (CPU, memory)

2. **Crawler Performance**
   - Per-crawler success rates
   - Average response times
   - Error rates by crawler type
   - Content quality scores

3. **Content Metrics**
   - Total content processed
   - Duplicate detection rates
   - Quality score distribution
   - Geographic distribution

4. **System Metrics**
   - Memory usage
   - CPU utilization
   - Network I/O
   - Disk usage

#### Statistics Data Structure

```python
@dataclass
class CrawlerStats:
    # Execution stats
    total_executions: int
    successful_executions: int
    failed_executions: int
    avg_execution_time: float
    
    # Content stats
    total_content_processed: int
    unique_content_found: int
    duplicate_content_filtered: int
    avg_quality_score: float
    
    # Performance stats
    avg_response_time: float
    success_rate: float
    error_rate: float
    
    # Resource stats
    avg_memory_usage: float
    avg_cpu_usage: float
    peak_memory_usage: float
    peak_cpu_usage: float
    
    # Geographic stats
    content_by_region: Dict[str, int]
    top_locations: List[str]
    
    # Temporal stats
    content_by_hour: Dict[int, int]
    content_by_day: Dict[str, int]
    peak_crawling_hours: List[int]
```

### Statistics Sender (`integrations/stats_sender.py`)

The statistics sender periodically sends collected statistics to the Laravel API.

#### Features

- **Periodic Sending**: Configurable intervals
- **Batch Processing**: Efficient data transmission
- **Error Handling**: Retry logic and fallback mechanisms
- **Data Compression**: Optimized data transfer
- **Real-time Updates**: Live statistics streaming

#### Configuration

```python
class StatsSenderConfig:
    send_interval_seconds: int = 300  # 5 minutes
    batch_size: int = 100
    max_retries: int = 3
    retry_delay: int = 30
    compression_enabled: bool = True
    real_time_updates: bool = True
```

### Statistics Integration (`integrations/crawler_stats_integration.py`)

Provides easy integration of statistics collection into existing crawler code.

#### Context Manager

```python
from integrations.crawler_stats_integration import CrawlerExecutionTracker

async with CrawlerExecutionTracker() as tracker:
    # Crawler execution code
    tracker.update_progress(50)
    tracker.record_result(success=True, content_count=25)
```

#### Helper Functions

```python
from integrations.crawler_stats_integration import track_crawl_start, track_crawl_update, track_crawl_complete

# Track crawl start
execution_id = track_crawl_start(keywords=["keyword1"], competitors=["competitor1"])

# Update progress
track_crawl_update(execution_id, progress=75, content_found=15)

# Complete tracking
track_crawl_complete(execution_id, success=True, results_found=25, results_saved=23)
```

---

## Continuous Crawler Service

### Service Overview (`continuous_crawler_service.py`)

The continuous crawler service runs as a background daemon, automatically executing crawls at configured intervals.

#### Features

1. **Automated Scheduling**
   - Configurable intervals
   - Peak hours detection
   - Priority-based scheduling
   - Smart retry logic

2. **Resource Management**
   - Memory monitoring
   - CPU usage tracking
   - Concurrent execution limits
   - Resource cleanup

3. **Execution Management**
   - Process isolation
   - Timeout handling
   - Error recovery
   - Status reporting

4. **Configuration Management**
   - Dynamic configuration loading
   - Laravel API integration
   - YAML fallback
   - Environment variable support

#### Service Configuration

```python
@dataclass
class ExecutionConfig:
    interval_hours: int = 3
    max_concurrent_executions: int = 2
    memory_limit_mb: int = 6144
    cpu_limit_percent: int = 80
    execution_timeout_minutes: int = 720  # 12 hours
    max_retries: int = 3
    retry_delay_minutes: int = 15
    failure_threshold: int = 3
    peak_hours_enabled: bool = True
    peak_start_hour: int = 22  # 10 PM
    peak_end_hour: int = 6      # 6 AM
    peak_reduced_interval_hours: int = 6
    priority_weights: Dict[str, float] = None
```

#### Resource Manager

```python
class ResourceManager:
    def can_start_execution(self) -> bool:
        """Check if system resources allow starting new execution"""
        
    def start_execution(self, execution_id: str, targets: List[Dict]) -> subprocess.Popen:
        """Start new execution process"""
        
    def monitor_execution(self, execution_id: str, process: subprocess.Popen) -> ExecutionResult:
        """Monitor execution and return results"""
        
    def cleanup_execution(self, execution_id: str):
        """Clean up execution resources"""
```

#### Execution Lifecycle

1. **Initialization**
   - Load configuration
   - Initialize API client
   - Setup resource manager
   - Start statistics sender

2. **Target Selection**
   - Fetch keywords from Laravel API
   - Fetch competitors from Laravel API
   - Apply priority filtering
   - Check resource availability

3. **Execution**
   - Start production crawler process
   - Monitor resource usage
   - Track progress
   - Handle timeouts

4. **Completion**
   - Collect results
   - Update target statuses
   - Store execution results
   - Send notifications

5. **Cleanup**
   - Release resources
   - Update statistics
   - Schedule next execution

#### Service Management

```bash
# Start service
python3 continuous_crawler_service.py --daemon

# Stop service
pkill -f continuous_crawler_service

# Check status
ps aux | grep continuous_crawler_service

# View logs
tail -f logs/continuous_crawler.log
```

---

## Installation & Setup

### Prerequisites

- Python 3.8+
- pip
- Git
- Laravel backend running
- Database access

### Installation Steps

1. **Clone Repository**
```bash
git clone <repository-url>
cd stratagem-crawler-v3.1
```

2. **Create Virtual Environment**
```bash
python3 -m venv venv
source venv/bin/activate  # On Windows: venv\Scripts\activate
```

3. **Install Dependencies**
```bash
pip install -r requirements.txt
```

4. **Install spaCy Models**
```bash
python -m spacy download en_core_web_sm
python -m spacy download fr_core_news_sm
```

5. **Configure Environment**
```bash
cp config.yaml.example config.yaml
# Edit config.yaml with your settings
```

6. **Setup Data Directories**
```bash
mkdir -p data logs
chmod 755 data logs
```

7. **Test Installation**
```bash
python3 -m pytest tests/
```

### Docker Installation

```dockerfile
FROM python:3.9-slim

WORKDIR /app

COPY requirements.txt .
RUN pip install -r requirements.txt

COPY . .

RUN python -m spacy download en_core_web_sm

CMD ["python", "continuous_crawler_service.py", "--daemon"]
```

### Systemd Service Setup

```ini
[Unit]
Description=StratagemAI Crawler Service
After=network.target

[Service]
Type=simple
User=crawler
WorkingDirectory=/opt/stratagem-crawler-v3.1
ExecStart=/opt/stratagem-crawler-v3.1/venv/bin/python continuous_crawler_service.py --daemon
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

---

## Usage Examples

### Basic Usage

#### 1. Single Execution
```python
from production_main import ProductionNewsCrawler

# Initialize crawler
crawler = ProductionNewsCrawler(
    config_path="config.yaml",
    mode="both",  # keywords, competitors, both
    config_source="laravel"
)

# Run crawl
results = await crawler.run_crawl(
    keywords=["artificial intelligence", "machine learning"],
    competitors=["OpenAI", "Google AI"],
    limit=50
)

print(f"Found {len(results)} results")
```

#### 2. API Usage
```python
import requests

# Start crawl job
response = requests.post("http://localhost:5000/api/crawl-job", json={
    "keywords": ["AI", "ML"],
    "competitors": ["OpenAI"],
    "mode": "both",
    "limit": 25
})

job_id = response.json()["data"]["job_id"]

# Check status
status_response = requests.get(f"http://localhost:5000/api/crawl-job/{job_id}")
print(status_response.json())

# Get results
results_response = requests.get(f"http://localhost:5000/api/crawl-job/{job_id}/results")
print(results_response.json())
```

#### 3. Continuous Service
```bash
# Start continuous service
python3 continuous_crawler_service.py --daemon

# Check logs
tail -f logs/continuous_crawler.log

# Stop service
pkill -f continuous_crawler_service
```

### Advanced Usage

#### 1. Custom Crawler Configuration
```python
from core.config import Config
from crawlers.targeted_crawler import TargetedCrawler

# Load custom configuration
config = Config.from_yaml("custom_config.yaml")

# Initialize custom crawler
crawler = TargetedCrawler(
    use_nlp_api=True,
    max_concurrent=10,
    quality_threshold=0.8
)

# Run with custom settings
results = await crawler.crawl_targets(
    targets=[{"type": "keyword", "phrase": "AI"}],
    max_results=100
)
```

#### 2. Statistics Integration
```python
from integrations.crawler_stats_integration import CrawlerExecutionTracker

async with CrawlerExecutionTracker() as tracker:
    # Your crawling code here
    tracker.update_progress(25)
    
    # Record intermediate results
    tracker.record_result(success=True, content_count=10)
    
    tracker.update_progress(50)
    tracker.record_result(success=True, content_count=20)
    
    # Final results
    tracker.record_result(success=True, content_count=30)
```

#### 3. Anti-Ban Configuration
```python
from utils.anti_ban import AntiBanManager
from core.config import AntiBanConfig

# Custom anti-ban configuration
anti_ban_config = AntiBanConfig(
    enabled=True,
    rate_limit_per_domain=25,
    global_rate_limit=150,
    proxies=["http://proxy1:8080", "http://proxy2:8080"],
    user_agents=["Custom Agent 1", "Custom Agent 2"]
)

# Initialize anti-ban manager
anti_ban = AntiBanManager(anti_ban_config)

# Use in crawler
if anti_ban.can_make_request(url):
    response = await make_request(url)
    anti_ban.record_request(url, success=True)
```

---

## Performance Optimization

### 1. Concurrent Processing

#### Configuration
```yaml
crawler:
  max_concurrent_requests: 10  # Increase for better performance
  request_timeout: 30
  max_retries_per_request: 3
  delay_between_requests: 1  # Reduce for faster crawling
```

#### Implementation
```python
import asyncio
from concurrent.futures import ThreadPoolExecutor

# Use thread pool for CPU-intensive tasks
executor = ThreadPoolExecutor(max_workers=10)

# Async processing for I/O operations
async def process_targets_concurrently(targets):
    tasks = [process_target(target) for target in targets]
    results = await asyncio.gather(*tasks, return_exceptions=True)
    return results
```

### 2. Memory Optimization

#### Configuration
```yaml
continuous_crawler_service:
  memory_limit_mb: 8192  # Increase memory limit
  max_concurrent_executions: 3  # Reduce concurrent executions
```

#### Implementation
```python
import gc
import psutil

def optimize_memory():
    """Optimize memory usage"""
    # Force garbage collection
    gc.collect()
    
    # Check memory usage
    memory_percent = psutil.virtual_memory().percent
    if memory_percent > 80:
        # Reduce concurrent operations
        return False
    return True
```

### 3. Database Optimization

#### Connection Pooling
```python
from aiohttp import ClientSession
from aiohttp.connector import TCPConnector

# Use connection pooling
connector = TCPConnector(
    limit=100,  # Total connection pool size
    limit_per_host=30,  # Per-host connection limit
    ttl_dns_cache=300,  # DNS cache TTL
    use_dns_cache=True
)

session = ClientSession(connector=connector)
```

#### Batch Processing
```python
async def batch_save_results(results, batch_size=100):
    """Save results in batches for better performance"""
    for i in range(0, len(results), batch_size):
        batch = results[i:i + batch_size]
        await save_batch(batch)
        await asyncio.sleep(0.1)  # Small delay between batches
```

### 4. Caching

#### Redis Caching
```python
import redis
import json

# Initialize Redis client
redis_client = redis.Redis(host='localhost', port=6379, db=0)

def cache_result(key, data, ttl=3600):
    """Cache result with TTL"""
    redis_client.setex(key, ttl, json.dumps(data))

def get_cached_result(key):
    """Get cached result"""
    cached = redis_client.get(key)
    if cached:
        return json.loads(cached)
    return None
```

### 5. Monitoring and Profiling

#### Performance Monitoring
```python
import time
import psutil
from functools import wraps

def monitor_performance(func):
    """Decorator to monitor function performance"""
    @wraps(func)
    async def wrapper(*args, **kwargs):
        start_time = time.time()
        start_memory = psutil.Process().memory_info().rss / 1024 / 1024
        
        result = await func(*args, **kwargs)
        
        end_time = time.time()
        end_memory = psutil.Process().memory_info().rss / 1024 / 1024
        
        logger.info(f"{func.__name__} - Time: {end_time - start_time:.2f}s, Memory: {end_memory - start_memory:.2f}MB")
        return result
    return wrapper
```

---

## Troubleshooting

### Common Issues

#### 1. Authentication Errors
```
Error: Authentication failed - check bearer token
```

**Solution**:
- Verify bearer token in config.yaml
- Check Laravel API endpoint accessibility
- Ensure token has proper permissions

#### 2. Memory Issues
```
Error: Memory limit exceeded
```

**Solution**:
- Increase memory_limit_mb in configuration
- Reduce max_concurrent_executions
- Implement memory optimization techniques

#### 3. Rate Limiting
```
Error: Rate limit exceeded
```

**Solution**:
- Increase delays between requests
- Reduce concurrent requests
- Implement better anti-ban strategies

#### 4. Network Issues
```
Error: Connection timeout
```

**Solution**:
- Increase timeout values
- Check network connectivity
- Implement retry logic

### Debugging

#### Enable Debug Logging
```yaml
logging:
  level: "DEBUG"
  format: "%(asctime)s - %(name)s - %(levelname)s - %(message)s"
  file: "logs/crawler.log"
```

#### Log Analysis
```bash
# View recent errors
grep "ERROR" logs/crawler.log | tail -20

# Monitor real-time logs
tail -f logs/crawler.log

# Analyze performance
grep "execution_time" logs/crawler.log | awk '{print $NF}' | sort -n
```

#### Performance Profiling
```python
import cProfile
import pstats

# Profile crawler execution
profiler = cProfile.Profile()
profiler.enable()

# Run crawler
await crawler.run_crawl()

profiler.disable()
stats = pstats.Stats(profiler)
stats.sort_stats('cumulative')
stats.print_stats(20)
```

### Health Checks

#### Service Health
```python
async def check_service_health():
    """Check overall service health"""
    checks = {
        'laravel_api': await check_laravel_api(),
        'database': await check_database(),
        'memory': check_memory_usage(),
        'disk': check_disk_space(),
        'network': await check_network()
    }
    
    return all(checks.values()), checks
```

#### API Health Endpoint
```python
@app.route('/api/health')
async def health_check():
    """Health check endpoint"""
    health_status, details = await check_service_health()
    
    return jsonify({
        'status': 'healthy' if health_status else 'unhealthy',
        'details': details,
        'timestamp': datetime.now().isoformat()
    })
```

---

## Conclusion

StratagemAI Crawler v3.1 is a comprehensive, enterprise-grade web crawling solution that combines multiple crawling strategies, advanced content processing, and seamless Laravel integration. Its modular architecture, sophisticated anti-ban system, and comprehensive monitoring capabilities make it suitable for a wide range of content discovery and competitive intelligence applications.

The system's ability to adapt to different content sources, handle various content types, and provide real-time analytics makes it a powerful tool for organizations that need to stay informed about their industry landscape and competitive environment.

For additional support, documentation, or feature requests, please refer to the project repository or contact the development team.

---

*Last Updated: September 12, 2025*
*Version: 3.1*
*Documentation Version: 1.0*
