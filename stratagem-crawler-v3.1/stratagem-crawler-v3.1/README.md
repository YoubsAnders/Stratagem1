# StratagemAI Crawler v3.1
## Military-Grade Intelligent Web Crawling & Content Intelligence System

[![Python 3.11+](https://img.shields.io/badge/python-3.11+-blue.svg)](https://www.python.org/downloads/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![Code Style: Black](https://img.shields.io/badge/code%20style-black-000000.svg)](https://github.com/psf/black)
[![Playwright](https://img.shields.io/badge/Playwright-Enabled-green.svg)](https://playwright.dev/)
[![Scrapy](https://img.shields.io/badge/Scrapy-2.11+-orange.svg)](https://scrapy.org/)

> **A sophisticated, production-ready distributed web crawler with military-grade anti-bot evasion, AI-powered content intelligence, and comprehensive duplicate detection for enterprise news aggregation and competitive intelligence.**

---

## 📊 System Statistics

| Component | Count | Description |
|-----------|-------|-------------|
| **🕷️ Crawler Types** | 18 | Specialized crawler implementations |
| **🧠 NLP Processors** | 11 | AI-powered content analysis modules |
| **🛡️ Anti-Bot Engines** | 5 | Advanced evasion mechanisms |
| **🎭 Stealth Modes** | 3 | Playwright, Scrapy, Web crawlers |
| **📡 News Sources** | 4+ | RSS, NewsAPI, Google News, Social Media |
| **🌍 Languages** | 50+ | Multi-language content support |
| **⚡ Concurrent Ops** | 5-50 | Configurable concurrency limits |

---

## 🏗️ System Architecture

### High-Level Architecture Flow

```mermaid
graph TB
    subgraph "🔌 Input Layer"
        A[Laravel API] --> B[Production Main]
        C[RSS Reprocessor] --> B
        D[CLI Interface] --> B
    end
    
    subgraph "🎯 Orchestration Layer"
        B --> E[Enhanced News Collector]
        B --> F[Targeted Crawler]
        B --> G[Social Media Crawler]
        B --> H[Anti-Ban Manager]
    end
    
    subgraph "🕷️ Crawler Engine Layer"
        E --> I[Google News RSS]
        E --> J[NewsAPI Crawler]
        F --> K[Stealth Playwright]
        F --> L[Stealth Scrapy]
        F --> M[Stealth Web Crawler]
        G --> N[Competitor Social Media]
    end
    
    subgraph "🧠 NLP Processing Pipeline"
        O[Content Analyzer] --> P[Quality Scorer]
        P --> Q[Duplicate Filter]
        Q --> R[Sentiment Analyzer]
        R --> S[Topic Extractor]
        S --> T[Entity Extractor]
        T --> U[Geographic Focus]
        U --> V[Source Location]
    end
    
    subgraph "💾 Output Layer"
        W[Laravel API Client] --> X[Redis Cache]
        W --> Y[Database Storage]
        W --> Z[Stats Tracking]
    end
    
    K --> O
    L --> O
    M --> O
    I --> O
    J --> O
    N --> O
    
    V --> W
```

### Core Components Detail

```mermaid
graph LR
    subgraph "📋 Core Models"
        A[Source] --> B[CrawlTarget]
        C[Keyword] --> B
        D[Competitor] --> B
        B --> E[CrawlResult]
        E --> F[TargetedCrawlResult]
    end
    
    subgraph "⚙️ Configuration"
        G[Config Manager] --> H[YAML Config]
        G --> I[Production Config]
        G --> J[Anti-Ban Config]
    end
    
    subgraph "🛠️ Utilities"
        K[Date Extractor] --> L[Language Detector]
        L --> M[Memory Optimizer]
        M --> N[Logging Config]
        N --> O[Anti-Ban Utils]
    end
```

---

## 🚀 Core Features

### 🕷️ Multi-Engine Crawler System

#### 1. **Stealth Playwright Crawler** - Military-Grade Browser Automation
- 🧠 **AI-Powered Challenge Detection**: Cloudflare, reCAPTCHA, hCaptcha identification
- 🎭 **Human Behavior Simulation**: Realistic mouse, scrolling, reading patterns
- 🔄 **Adaptive Learning**: Success pattern tracking and reuse
- 📱 **Device Simulation**: Dynamic viewport and fingerprint randomization
- 🕰️ **Intelligent Timing**: Human-like delays and interaction patterns

#### 2. **Stealth Scrapy Crawler** - High-Performance Async Processing
- ⚡ **High Throughput**: Async HTTP with connection pooling
- 🔍 **Multi-Parser Support**: Trafilatura, BeautifulSoup, regex fallbacks
- 📝 **Content Extraction**: Title, summary, author, published date
- 🛡️ **Anti-Detection**: Dynamic headers and user agent rotation
- 📊 **Quality Assessment**: Content validation and structure analysis

#### 3. **Stealth Web Crawler** - Lightweight HTTP-Based
- 🪶 **Minimal Resources**: Optimized for efficiency
- 🎲 **Advanced Randomization**: Headers, agents, request patterns
- 🔄 **Session Management**: Cookie persistence and state tracking
- 📡 **Proxy Support**: Automatic rotation and failover
- 🚦 **Rate Limiting**: Intelligent request throttling

#### 4. **Google News RSS Crawler** - Specialized Feed Processing
- 📡 **RSS Processing**: Advanced feedparser-based handling
- 🔗 **URL Resolution**: Google News redirect resolution
- 📅 **Date Filtering**: Configurable freshness (6-month default)
- 🔄 **Batch Processing**: Efficient bulk operations
- 💾 **API Integration**: Direct Laravel integration

### 🧠 Advanced Content Intelligence

#### Content Analysis Pipeline
- **Content Analyzer**: Quality assessment and classification
- **Quality Scorer**: Content scoring and filtering (0-1 scale)
- **Duplicate Filter**: SHA256 hashing + semantic similarity
- **Sentiment Analyzer**: Multi-language sentiment classification
- **Topic Extractor**: Automated topic identification and tagging
- **Entity Extractor**: Named entity recognition (Person, Org, Location)
- **Geographic Focus**: Country/region detection and relevance
- **Source Location**: Geographic source identification

### 🛡️ Military-Grade Anti-Bot Evasion

#### Challenge Detection & Solving
- **Cloudflare Bypass**: Advanced multi-strategy solver
- **reCAPTCHA Handling**: Automated interaction and bypass
- **hCaptcha Support**: Specialized hCaptcha challenge solving
- **Generic Challenges**: Fallback solver for unknown systems
- **Redirect Handling**: Smart redirect challenge management

#### Human Behavior Simulation
- **Reading Patterns**: Scanner, Reader, Studier behaviors
- **Mouse Patterns**: Direct, Cautious, Exploratory movements
- **Interaction Patterns**: Focused, Browsing, Searching behaviors
- **Timing Variation**: Realistic delays and pause patterns

---

## 🔧 Installation & Setup

### System Requirements
```
Python 3.11+
Redis Server 6.0+
Node.js 16+ (for Playwright)
RAM: 4GB minimum, 8GB recommended
Storage: 2GB+ for dependencies and data
```

### Quick Installation
```bash
# 1. Clone and setup
git clone https://github.com/your-repo/StratagemAI.git
cd StratagemAI/stratagem-crawler-v3.1

# 2. Virtual environment
python3.11 -m venv venv
source venv/bin/activate  # Windows: venv\Scripts\activate

# 3. Install dependencies
pip install -r requirements.txt

# 4. Playwright setup
playwright install
playwright install-deps

# 5. Start Redis
redis-server

# 6. Configuration
cp config.yaml config.production.yaml
# Edit config.production.yaml with your settings
```

### Dependencies Overview
```yaml
🌐 Web & HTTP:
  - requests>=2.31.0       # HTTP client
  - aiohttp>=3.8.0        # Async HTTP
  - beautifulsoup4>=4.12.0 # HTML parsing

🎭 Browser Automation:
  - playwright>=1.40.0     # Modern browser automation
  - selenium>=4.15.0       # Legacy browser support
  - scrapy>=2.11.0        # Advanced crawling framework

🧠 AI & NLP:
  - spacy>=3.7.0          # Advanced NLP processing
  - nltk>=3.8.0           # Natural language toolkit
  - textblob>=0.17.1      # Sentiment analysis

📊 Data Processing:
  - pandas>=2.0.0         # Data manipulation
  - numpy>=1.24.0         # Numerical computing
  - redis>=5.0.0          # Caching and optimization

🔧 Content Extraction:
  - trafilatura>=1.6.0    # Content extraction
  - langdetect>=1.0.9     # Language detection
  - readability-lxml>=0.8.1 # Readability assessment
```

---

## ⚙️ Configuration

### Main Configuration Structure
```yaml
# Laravel API Integration
laravel_api:
  base_url: "http://your-api.com/api/v1"
  bearer_token: "your_bearer_token"
  timeout: 30
  max_retries: 3
  retry_delay: 5

# Crawler Performance Settings
crawler:
  max_concurrent_requests: 5    # Concurrent operations
  request_timeout: 30          # Per-request timeout
  max_retries_per_request: 3   # Retry attempts
  delay_between_requests: 2    # Rate limiting delay

# Anti-Ban Configuration
anti_ban:
  enabled: true
  rate_limit_per_domain: 50    # Requests per domain
  global_rate_limit: 300       # Global request limit
  fingerprint_randomization: true
  rotate_fingerprints: true
  session_persistence: true

# NLP Processing
nlp:
  language_detection: true     # Multi-language support
  entity_extraction: true     # Named entity recognition
  sentiment_analysis: true    # Sentiment classification
  topic_tagging: true        # Topic identification
  geographic_focus: true     # Geographic relevance

# Redis Optimization
redis:
  host: "localhost"
  port: 6379
  db: 0
  max_connections: 10
  enabled: true
```

### Advanced Stealth Configuration
```yaml
stealth_config:
  max_retries: 5
  retry_delays: [3, 6, 12, 24, 48]  # Progressive backoff
  page_timeout: 60000               # 60 seconds
  navigation_timeout: 45000         # 45 seconds
  
  human_behavior:
    scroll_delay_min: 0.5          # Minimum scroll delay
    scroll_delay_max: 2.5          # Maximum scroll delay
    mouse_move_delay_min: 0.1      # Mouse movement timing
    mouse_move_delay_max: 0.5
    page_read_min: 2.0             # Reading time simulation
    page_read_max: 8.0
  
  viewport_sizes:                  # Device simulation
    - {width: 1920, height: 1080}  # Desktop HD
    - {width: 1366, height: 768}   # Laptop
    - {width: 1536, height: 864}   # Desktop
    - {width: 1440, height: 900}   # MacBook
    - {width: 1280, height: 720}   # HD
```

---

## 🎮 Usage

### Production Execution
```bash
# Standard execution with Laravel API
python production_main.py --execution-id "prod-001" --limit 100

# Specific target processing
python production_main.py --targets '["keyword1", "competitor1"]' --limit 50

# RSS reprocessing mode
python production_main.py --reprocess-rss --reprocess-status pending --limit 200

# Debug mode with verbose logging
python production_main.py --execution-id "debug-001" --limit 10
```

### Command Line Options
```
--execution-id ID        Unique execution identifier
--mode {keywords,competitors,both}  Processing mode selection
--limit N               Maximum results to process
--targets JSON          Specific targets (JSON array)
--reprocess-rss        Enable RSS reprocessing mode
--reprocess-status STATUS  RSS status filter (pending/failed/all)
--reprocess-limit N    RSS reprocessing limit
--include-failed       Include failed entries in reprocessing
--config CONFIG        Custom configuration file
--laravel-url URL      Laravel API base URL override
--laravel-token TOKEN  Laravel API bearer token override
```

---

## 🕷️ Crawler Engines Deep Dive

### Stealth Playwright Crawler - Military-Grade Automation

```mermaid
graph TD
    A[URL Request] --> B[🧠 Intelligent Challenge Detection]
    B --> C{Challenge Type?}
    
    C -->|Cloudflare| D[☁️ Cloudflare Solver]
    C -->|reCAPTCHA| E[🤖 reCAPTCHA Solver]
    C -->|hCaptcha| F[🔐 hCaptcha Solver]
    C -->|Generic| G[🛠️ Generic Solver]
    C -->|None| H[✅ Proceed to Content]
    
    D --> I[📚 Pattern Learning]
    E --> I
    F --> I
    G --> I
    
    I --> J[💾 Success Storage]
    J --> H
    H --> K[🎭 Human Behavior Simulation]
    K --> L[📄 Content Extraction]
```

#### Challenge Solving Strategies

**Cloudflare Advanced Solver:**
- 🕰️ **Patient Waiting**: Auto-resolution through waiting
- 🖱️ **Human Interaction**: Realistic mouse and click simulation
- 🔧 **JavaScript Execution**: Challenge script execution
- 🔄 **Strategic Refresh**: Intelligent page refresh patterns

**Human Behavior Patterns:**
- 📖 **Reading Patterns**: Scanner (fast), Reader (medium), Studier (slow)
- 🖱️ **Mouse Patterns**: Direct, Cautious, Exploratory movements
- 👆 **Interaction Patterns**: Focused, Browsing, Searching behaviors

### Google News RSS Crawler - Specialized Feed Processing

```mermaid
graph TB
    A[🔍 RSS Feed Request] --> B[📡 Feed Parsing]
    B --> C[📰 Entry Extraction]
    C --> D[🔗 Google News URL Resolution]
    D --> E[🔍 Duplicate Detection]
    E --> F[📅 Date Filtering]
    F --> G[✅ Content Validation]
    G --> H[💾 Database Storage]
    
    subgraph "URL Resolution Process"
        D --> D1[🌐 Batch URL Processing]
        D1 --> D2[🔄 Redirect Following]
        D2 --> D3[✅ Final URL Extraction]
    end
    
    subgraph "Quality Checks"
        G --> G1[📏 Length Validation]
        G1 --> G2[🏠 Homepage Detection]
        G2 --> G3[📰 Article Validation]
    end
```

---

## 🧠 NLP Processing Pipeline

### Complete Processing Flow

```mermaid
graph TB
    subgraph "📥 Input Processing"
        A[Raw Content] --> B[🔍 Content Analyzer]
        B --> C[📊 Quality Scorer]
    end
    
    subgraph "🔍 Duplicate Detection"
        C --> D[🔄 Duplicate Filter]
        D --> E[#️⃣ Hash Generation]
        D --> F[🔍 Similarity Analysis]
        D --> G[💾 Database Lookup]
    end
    
    subgraph "🧠 NLP Analysis"
        G --> H[🌍 Language Detection]
        H --> I[😊 Sentiment Analysis]
        I --> J[🏷️ Topic Extraction]
        J --> K[👤 Entity Extraction]
    end
    
    subgraph "🌍 Geographic Processing"
        K --> L[🗺️ Geographic Focus]
        L --> M[📍 Source Location]
    end
    
    subgraph "📤 Output"
        M --> N[✨ Enriched Content]
        N --> O[🔌 API Storage]
    end
```

### NLP Processors Detail

| Processor | Purpose | Input | Output | Features |
|-----------|---------|-------|--------|----------|
| **🔍 Content Analyzer** | Quality assessment | Raw HTML/text | Quality metrics | Structure analysis, readability |
| **📊 Quality Scorer** | Content scoring | Analyzed content | Score (0-1) | Length validation, spam detection |
| **🔄 Duplicate Filter** | Deduplication | Content + metadata | Duplicate status | SHA256 + semantic similarity |
| **😊 Sentiment Analyzer** | Sentiment classification | Text content | Sentiment + confidence | Multi-language, polarity detection |
| **🏷️ Topic Extractor** | Topic identification | Content text | Topics + relevance | spaCy NLP, keyword extraction |
| **👤 Entity Extractor** | Named entity recognition | Content text | Entities + types | Person, Org, Location, Date |
| **🗺️ Geographic Focus** | Geographic relevance | Content + entities | Countries + relevance | Region identification, scoring |
| **📍 Source Location** | Source identification | Domain + content | Source country | Domain-based + content inference |

---

## 🛡️ Anti-Bot Evasion Systems

### Challenge Detection Matrix

```mermaid
graph TB
    A[🌐 Page Load] --> B[🧠 AI Challenge Detector]
    
    B --> C{Challenge Type?}
    
    C -->|☁️ Cloudflare| D[Multi-Strategy Solver]
    C -->|🤖 reCAPTCHA| E[Checkbox Interaction]
    C -->|🔐 hCaptcha| F[hCaptcha Handler]
    C -->|🛠️ Generic| G[Generic Solver]
    C -->|🔄 Redirect| H[Redirect Handler]
    C -->|✅ None| I[Content Extraction]
    
    D --> J[📚 Success Learning]
    E --> J
    F --> J
    G --> J
    H --> J
    
    J --> K[💾 Pattern Storage]
    K --> I
```

### Human Behavior Simulation Engine

```mermaid
graph LR
    subgraph "📖 Reading Patterns"
        A[Scanner] --> A1["⚡ Fast scroll<br/>📉 Low pause<br/>⏱️ 3s attention"]
        B[Reader] --> B1["📊 Medium scroll<br/>📊 Medium pause<br/>⏱️ 8s attention"]
        C[Studier] --> C1["🐌 Slow scroll<br/>📈 High pause<br/>⏱️ 15s attention"]
    end
    
    subgraph "🖱️ Mouse Patterns"
        D[Direct] --> D1["📏 Straight path<br/>⚡ Fast speed<br/>🎯 High precision"]
        E[Cautious] --> E1["🌊 Curved path<br/>📊 Medium speed<br/>📊 Medium precision"]
        F[Exploratory] --> F1["🔄 Wandering path<br/>📊 Variable speed<br/>📉 Low precision"]
    end
    
    subgraph "👆 Interaction Patterns"
        G[Focused] --> G1["1️⃣ 1 click/page<br/>📜 Scroll before click<br/>⏱️ 0.5s hover"]
        H[Browsing] --> H1["2️⃣ 2 clicks/page<br/>📜 Scroll before click<br/>⏱️ 1.2s hover"]
        I[Searching] --> I1["3️⃣ 3 clicks/page<br/>🚫 No scroll<br/>⏱️ 0.3s hover"]
    end
```

### Advanced Stealth Features

#### Fingerprint Randomization
- **🎭 Browser Fingerprints**: WebGL, Canvas, Audio context randomization
- **📱 Device Simulation**: Dynamic viewport sizes and device profiles
- **🔄 Header Rotation**: User-Agent, Accept-Language, security headers
- **⏱️ Timing Variation**: Human-like delays and interaction patterns

#### Success Pattern Learning
- **🏠 Domain-Specific**: Track successful methods per domain
- **📚 Challenge History**: Maintain challenge encounter history
- **🔄 Adaptive Strategies**: Learn and reuse successful patterns
- **⚡ Performance Optimization**: Prioritize faster, reliable methods

---

## 📊 Data Flow & Integration

### Complete Data Processing Pipeline

```mermaid
graph TB
    subgraph "📥 Data Input Sources"
        A[🔌 Laravel API] --> B[Keywords/Competitors]
        C[📡 RSS Feeds] --> D[RSS Entries]
        E[👤 Manual Targets] --> F[Target URLs]
    end
    
    subgraph "🎯 Collection Phase"
        B --> G[📰 Enhanced News Collector]
        D --> H[🔄 RSS Reprocessor]
        F --> I[🎯 Targeted Crawler]
        
        G --> J[📡 Google News RSS]
        G --> K[📰 NewsAPI]
        I --> L[🕷️ Stealth Crawlers]
    end
    
    subgraph "🧠 Processing Phase"
        J --> M[🔗 URL Resolution]
        K --> M
        L --> N[📄 Content Extraction]
        H --> N
        M --> N
        
        N --> O[🧠 NLP Pipeline]
        O --> P[📊 Quality Assessment]
        P --> Q[🔍 Duplicate Detection]
    end
    
    subgraph "💾 Storage Phase"
        Q --> R[✨ Content Enrichment]
        R --> S[🔌 API Formatting]
        S --> T[💾 Laravel API Storage]
        T --> U[🗄️ Database Persistence]
        T --> V[⚡ Redis Caching]
    end
    
    subgraph "📊 Monitoring"
        W[📈 Statistics Collection] --> X[⚡ Performance Metrics]
        W --> Y[❤️ Health Monitoring]
        W --> Z[🔍 Execution Tracking]
    end
    
    N --> W
    Q --> W
    T --> W
```

### Laravel API Integration

```mermaid
graph LR
    subgraph "🕷️ Crawler System"
        A[Production Main] --> B[🔌 Laravel API Client]
    end
    
    subgraph "🌐 API Endpoints"
        B --> C[GET /keywords]
        B --> D[GET /competitors]
        B --> E[POST /captured-information]
        B --> F[POST /duplicate/check]
        B --> G[GET /rss-entries/pending]
    end
    
    subgraph "🏗️ Laravel Application"
        C --> H[📋 Keyword Controller]
        D --> I[🏢 Competitor Controller]
        E --> J[📄 Content Controller]
        F --> K[🔍 Duplicate Controller]
        G --> L[📡 RSS Controller]
    end
    
    subgraph "🗄️ Database Layer"
        H --> M[📋 Keywords Table]
        I --> N[🏢 Competitors Table]
        J --> O[📄 Captured Information]
        K --> P[#️⃣ Content Hashes]
        L --> Q[📡 RSS Feed Entries]
    end
```

---

## 📈 Performance & Monitoring

### Performance Metrics Dashboard

| Metric | Value | Description |
|--------|-------|-------------|
| **⚡ Throughput** | 100-500 articles/min | Processing speed (source dependent) |
| **🔄 Concurrency** | 5-50 operations | Configurable concurrent requests |
| **💾 Memory Usage** | 500MB-2GB | With Redis optimization |
| **🖥️ CPU Usage** | Multi-core optimized | Efficient resource utilization |
| **📊 Success Rate** | 85-95% | Crawler success percentage |
| **🕰️ Response Time** | 2-30 seconds | Average per article |

### Crawler Performance Comparison

| Crawler Type | Speed | Resources | Success Rate | Anti-Detection | Use Case |
|--------------|-------|-----------|--------------|----------------|----------|
| **🎭 Stealth Playwright** | ⭐⭐⭐ | ⭐⭐ | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ | Heavy protection sites |
| **🕷️ Stealth Scrapy** | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐ | ⭐⭐⭐⭐ | ⭐⭐⭐⭐ | High-volume crawling |
| **🌐 Stealth Web** | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ | ⭐⭐⭐ | ⭐⭐⭐ | Lightweight operations |
| **📡 Google News RSS** | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ | News aggregation |

### Real-Time Monitoring Features

#### 📊 Performance Tracking
- **📈 Live Metrics**: Real-time performance dashboard
- **📊 Success Rates**: Crawler success/failure tracking
- **⏱️ Response Times**: Average response time monitoring
- **❌ Error Analysis**: Detailed error categorization

#### 🔍 Health Monitoring
- **❤️ Health Checks**: Automated system health monitoring
- **🔄 Auto-Recovery**: Automatic failure recovery mechanisms
- **📧 Alerting**: Real-time alert system for critical issues
- **📊 Dashboards**: Comprehensive monitoring dashboards

#### 💾 Resource Optimization
- **⚡ Redis Integration**: Intelligent caching and optimization
- **🔄 Connection Pooling**: Efficient resource utilization
- **🗑️ Garbage Collection**: Automatic memory cleanup
- **📊 Usage Tracking**: Real-time resource monitoring

---

## 🐛 Troubleshooting Guide

### Common Issues & Solutions

#### 🚨 High Memory Usage
```bash
# Check Redis memory usage
redis-cli info memory

# Enable memory optimization in config.yaml:
redis:
  enabled: true
  max_connections: 10
  
# Monitor memory usage
python -c "import psutil; print(f'Memory: {psutil.virtual_memory().percent}%')"
```

#### 🛡️ Crawler Detection/Blocking
```bash
# Enable advanced anti-ban features in config.yaml:
anti_ban:
  fingerprint_randomization: true
  rotate_fingerprints: true
  session_persistence: true
  
# Check success rates
tail -f logs/crawler_$(date +%Y%m%d).log | grep "Success\|Failed"
```

#### 📉 Low Success Rates
```bash
# Adjust retry settings in config.yaml:
crawler:
  max_retries_per_request: 5
  delay_between_requests: 3
  
# Enable debug logging
export LOG_LEVEL=DEBUG
python production_main.py --execution-id debug-001 --limit 5
```

#### 🔌 Database Connection Issues
```bash
# Test Laravel API connectivity
curl -H "Authorization: Bearer YOUR_TOKEN" \
     http://your-api.com/api/v1/health

# Verify configuration in config.yaml:
laravel_api:
  timeout: 60
  max_retries: 5
```

### Debug & Monitoring Commands

```bash
# Health check
python -c "
from integrations.laravel_client import LaravelAPIClient
import asyncio

async def health_check():
    client = LaravelAPIClient()
    await client.initialize_session()
    health = await client.health_check()
    print(f'API Health: {health}')
    await client.close_session()

asyncio.run(health_check())
"

# Component-specific logging
tail -f logs/crawler_$(date +%Y%m%d).log | grep "StealthPlaywright\|DuplicateFilter\|ContentAnalyzer"

# Performance monitoring
python -c "
import json
with open('data/crawler_performance.json') as f:
    data = json.load(f)
    print(json.dumps(data, indent=2))
"
```

---

## 📚 Additional Resources

### 📖 Documentation Files
- `CRAWLER_FLOW_DOCUMENTATION.md` - Detailed crawler flow documentation
- `DUAL_URL_STRATEGY_IMPLEMENTATION.md` - URL resolution strategy details
- `examples/` - Usage examples and integration guides
- `data/README.md` - Data files and configuration details

### 📊 Performance Data Files
- `data/crawler_performance.json` - Historical performance metrics
- `data/rss_performance.json` - RSS-specific performance data
- `data/selector_performance.json` - CSS selector performance tracking

### ⚙️ Configuration Files
- `config.yaml` - Main configuration file
- `config.production.yaml` - Production-specific settings
- `requirements.txt` - Python dependencies

---

## 🤝 Contributing

### Development Setup
```bash
# Install development dependencies
pip install black flake8 mypy pytest pytest-asyncio

# Run tests
pytest tests/ -v

# Code formatting
black stratagem-crawler-v3.1/
flake8 stratagem-crawler-v3.1/

# Type checking
mypy stratagem-crawler-v3.1/
```

### Code Standards
- **🐍 Python 3.11+** compatibility required
- **⚫ Black** code formatting mandatory
- **🏷️ Type hints** for all public functions
- **📝 Comprehensive logging** for debugging
- **🛡️ Error handling** with graceful degradation
- **🧪 Unit tests** for critical components

---

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

---

## 🆘 Support & Community

For support, issues, or feature requests:
- 📧 **Email**: support@stratagemai.com
- 🐛 **Issues**: GitHub Issues
- 📖 **Documentation**: Wiki Pages
- 💬 **Community**: Discord Server
- 📱 **Status**: Status Page

---

<div align="center">

**🎯 StratagemAI Crawler v3.1**

*Intelligent • Stealthy • Scalable*

[![Made with ❤️](https://img.shields.io/badge/Made%20with-❤️-red.svg)](https://github.com/your-repo/StratagemAI)
[![Built for Enterprise](https://img.shields.io/badge/Built%20for-Enterprise-blue.svg)](https://stratagemai.com)

</div>
