# Crawler Stats Integration Guide

This guide explains how Python crawler collects and sends statistics to Laravel API.

## 📊 How Python Gets Stats

The Python crawler collects stats through **three main sources**:

### 1. **Execution Tracking** (`core/stats_collector.py`)
- **Tracks every crawl execution** with start/end times, results, performance metrics
- **Aggregates data** over time periods (today, yesterday, this week, etc.)
- **Calculates success rates** and performance metrics
- **Stores recent activity** and error logs

### 2. **Existing Crawler Data** (`api/unified_crawler_api.py`)
- **Log parsing** for historical statistics
- **RSS performance data** from `data/rss_performance.json`
- **Domain-specific stats** from crawler selector
- **Execution results** from continuous crawler service

### 3. **Real-time Collection** (`integrations/crawler_stats_integration.py`)
- **Hooks into existing crawler execution flow**
- **Tracks individual crawl attempts** with context managers
- **Updates stats during execution** (results found/saved, memory, CPU)
- **Records errors and performance metrics**

## 🔧 Integration Methods

### Method 1: Context Manager (Recommended)
```python
from integrations.crawler_stats_integration import CrawlerExecutionTracker

def crawl_keyword(keyword_id: str):
    with CrawlerExecutionTracker("web", "keyword", keyword_id) as tracker:
        # Your existing crawling code
        results_found = 5
        results_saved = 3
        
        # Update stats during execution
        tracker.update_results(results_found, results_saved)
        tracker.update_performance(memory_usage_mb=150.5, cpu_usage_percent=25.0)
        
        return results_saved
```

### Method 2: Manual Tracking
```python
from integrations.crawler_stats_integration import track_crawl_start, track_crawl_update, track_crawl_complete

def crawl_competitor(competitor_id: str):
    execution_id = track_crawl_start("playwright", "competitor", competitor_id)
    
    try:
        # Your existing crawling code
        results_found = 8
        results_saved = 6
        
        # Update during execution
        track_crawl_update(execution_id, results_found=results_found, results_saved=results_saved)
        
        # Complete successfully
        track_crawl_complete(execution_id, "completed", results_saved=results_saved)
        
        return results_saved
        
    except Exception as e:
        # Complete with error
        track_crawl_complete(execution_id, "failed", error_message=str(e))
        raise
```

### Method 3: Class Enhancement
```python
class EnhancedCrawler:
    def crawl_url(self, url: str, target_type: str, target_id: str):
        execution_id = track_crawl_start("web", target_type, target_id)
        
        try:
            # Your existing crawl logic
            results = self._perform_crawl(url)
            
            # Update stats
            track_crawl_update(
                execution_id,
                results_found=len(results),
                results_saved=len([r for r in results if r.get('status') == 'success'])
            )
            
            # Complete successfully
            track_crawl_complete(execution_id, "completed")
            
            return results
            
        except Exception as e:
            # Complete with error
            track_crawl_complete(execution_id, "failed", error_message=str(e))
            raise
```

## 📡 Stats Sending to Laravel

### Automatic Sending (`integrations/stats_sender.py`)
```python
from integrations.stats_sender import initialize_stats_sender, start_stats_sender

# Initialize stats sender
config = LaravelAPIConfig(
    base_url="http://localhost:8000",
    bearer_token="your-bearer-token",
    timeout=30,
    max_retries=3,
    retry_delay=1
)

api_key = "your-secret-api-key"
stats_sender = initialize_stats_sender(config, api_key)

# Start automatic sending (every 60 seconds)
await stats_sender.start()
```

### Manual Sending
```python
from integrations.stats_sender import send_stats_immediately

# Send stats immediately
success = await send_stats_immediately()
```

## 📋 Data Flow

### 1. **Stats Collection**
```
Crawler Execution → Stats Collector → Aggregated Stats
```

### 2. **Stats Sending**
```
Aggregated Stats → Stats Sender → Laravel API → Database
```

### 3. **UI Display**
```
Laravel Database → Management Component → UI Display
```

## 🎯 What Stats Are Collected

### **From Python (Crawling Execution):**
- **Captured Data**: Today, yesterday, this week, last week, this month, last month, total
- **Performance**: Web crawls, RSS items/matches, success rates, avg duration
- **Usage**: Web, Playwright, fallback, RSS crawler usage breakdown
- **RSS Feeds**: Active, unstable, inactive feed counts
- **System**: Concurrent crawls, queue size, memory/CPU usage
- **Errors**: Timeout, connection, parsing, rate limit errors
- **Activity**: Recent crawls, errors, top performers

### **From Laravel (Business Data):**
- **Keywords**: Total, active, inactive, status breakdown, due for crawling
- **Competitors**: Total, active, inactive, status breakdown, due for crawling
- **User Management**: Permissions, configurations

## 🚀 Quick Start

### 1. **Add Stats Collection to Existing Code**
```python
# Add this import to your existing crawler files
from integrations.crawler_stats_integration import CrawlerExecutionTracker

# Wrap your existing crawl methods
def your_existing_crawl_method(target_id: str):
    with CrawlerExecutionTracker("web", "keyword", target_id) as tracker:
        # Your existing code here
        results = perform_crawl()
        
        # Update stats
        tracker.update_results(len(results), len([r for r in results if r.success]))
        
        return results
```

### 2. **Start Stats Sender**
```python
# Add this to your main crawler service
from integrations.stats_sender import initialize_stats_sender, start_stats_sender

async def start_crawler_service():
    # Initialize stats sender
    stats_sender = initialize_stats_sender(config, api_key)
    await stats_sender.start()
    
    # Your existing crawler startup code
    # ...
```

### 3. **Verify Integration**
```python
# Check if stats are being collected
from integrations.crawler_stats_integration import get_current_crawler_stats

stats = get_current_crawler_stats()
print(f"Captured today: {stats['captured_today']}")
print(f"Web success rate: {stats['web_crawl_success_rate']:.1f}%")
```

## 🔍 Monitoring

### **Check Stats Collection**
```python
from integrations.crawler_stats_integration import stats_integration

# Check active executions
active_count = stats_integration.get_active_executions_count()
print(f"Active executions: {active_count}")

# Get current stats
stats = stats_integration.get_current_stats()
print(f"Recent crawls: {len(stats.get('recent_crawls', []))}")
```

### **Check Stats Sending**
```python
from integrations.stats_sender import is_stats_sender_healthy

# Check if stats sender is healthy
healthy = is_stats_sender_healthy()
print(f"Stats sender healthy: {healthy}")
```

## 📁 File Structure

```
stratagem-crawler-v3.1/
├── core/
│   └── stats_collector.py          # Core stats collection and aggregation
├── integrations/
│   ├── crawler_stats_integration.py # Integration hooks for existing code
│   ├── stats_sender.py             # Automatic stats sending to Laravel
│   └── crawler_stats_client.py     # Manual stats client (alternative)
├── examples/
│   └── stats_integration_example.py # Complete integration example
└── STATS_INTEGRATION_GUIDE.md     # This guide
```

## 🎉 Benefits

1. **🔒 Secure**: All data goes through Laravel's authentication and validation
2. **📊 Comprehensive**: Captures all stats in one place with proper relationships
3. **⚡ Performance**: UI reads from database (fast), Python writes via API (secure)
4. **🔄 Reliable**: Proper error handling and fallbacks
5. **📈 Scalable**: Easy to add caching, queuing, notifications
6. **🧪 Testable**: Clear separation makes testing easier

The stats system provides a complete solution for tracking crawler performance while maintaining security and performance! 🚀
