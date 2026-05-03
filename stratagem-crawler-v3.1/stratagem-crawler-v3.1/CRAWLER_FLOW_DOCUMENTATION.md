# Stratagem Crawler v3.1 - Complete System Flow

## 🚀 Overview

This document provides a comprehensive flow of the Stratagem Crawler v3.1 system, from RSS feed ingestion to Laravel storage, including the smart dual URL strategy and pipeline processing.

## 📋 Complete System Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   RSS Feeds     │    │  URL Resolution │    │  Content Crawl  │
│                 │    │                 │    │                 │
│ Google News RSS │───▶│ Smart Resolver  │───▶│ Targeted Crawler│
│ NewsAPI         │    │ Multi-layered   │    │ Stealth Crawlers│
│ Other Sources   │    │ Fallback Logic  │    │ Content Extract │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                        │                        │
         ▼                        ▼                        ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│  RSS Metadata   │    │   NewsEntry     │    │   CrawlResult   │
│                 │    │                 │    │                 │
│ Title, Source   │───▶│ Dual URL        │───▶│ Full Content    │
│ Date, Summary   │    │ Strategy        │    │ NLP Analysis    │
│ Description     │    │ Smart Routing   │    │ Metadata        │
└─────────────────┘    └─────────────────┘    └─────────────────┘
                                 │                        │
                                 ▼                        ▼
                       ┌─────────────────┐    ┌─────────────────┐
                       │   Pipeline      │    │   Laravel API   │
                       │                 │    │                 │
                       │ NLP Processing  │───▶│ Database Storage│
                       │ Duplicate Filter│    │ User Interface  │
                       │ Quality Scoring │    │ API Endpoints   │
                       └─────────────────┘    └─────────────────┘
```

## 🔍 Step-by-Step Flow

### 1. RSS Feed Ingestion

**Entry Point**: `GoogleNewsRSSCrawler.collect_news()`

**What happens:**
```python
# 1.1 Fetch RSS Feed
url = "https://news.google.com/rss/search?q=query&hl=fr&gl=CM"
feed = feedparser.parse(rss_content)

# 1.2 Extract RSS Entry Data
for entry in feed.entries:
    title = entry.get('title', '')                    # "Article Title - Source"
    link = entry.get('link', '')                      # "https://news.google.com/rss/articles/CBMi..."
    guid = entry.get('guid', '')                      # "CBMi1AFBVV95cUxO..."
    summary = entry.get('summary', '')                # HTML description content
    published = entry.get('published', '')            # "Thu, 18 Sep 2025 12:30:00 GMT"
    source_url = entry.source.url                     # "https://www.globenewswire.com"
```

**RSS Entry Structure:**
```xml
<item>
  <title>Article Title - Source Name</title>
  <link>https://news.google.com/rss/articles/CBMi1AF...</link>
  <guid>CBMi1AFBVV95cUxO...</guid>
  <pubDate>Thu, 18 Sep 2025 12:30:00 GMT</pubDate>
  <description><a href="...">Article Title</a>Source</description>
  <source url="https://website.com">Source Name</source>
</item>
```

### 2. RSS Data Processing

**Method**: `_fetch_and_parse_rss()`

**Processing Steps:**
```python
# 2.1 URL Analysis
google_news_url = link                               # Full Google News URL
direct_article_url = None                            # Not available in Google News RSS
source_domain = source_url                           # Website domain

# 2.2 Description Cleaning
raw_description = entry.summary                      # HTML content
cleaned_description = _clean_description(raw_description)  # Remove HTML tags

# 2.3 Source Extraction
source = "Google News"
if ' - ' in title:
    source = title.split(' - ')[-1]                  # Extract from title

# 2.4 Create Entry Dict
entry_dict = {
    'title': title,
    'url': google_news_url,                          # For URL resolution
    'direct_url': direct_article_url,                # None for Google News
    'source_domain': source_domain,                  # Website domain
    'summary': cleaned_description,                  # Cleaned description
    'description': raw_description,                  # Original HTML
    'source': source,
    'published': published,                          # "Thu, 18 Sep 2025 12:30:00 GMT"
    'relevance_score': 1.0,
    'original_data': dict(entry)
}
```

### 3. Duplicate Checking (RSS Level)

**Method**: `_process_rss_duplicate_checking()`

**What happens:**
```python
# 3.1 Format for Laravel API
formatted_entries = laravel_client.format_rss_entry_for_api(entry, metadata)

# 3.2 Store with Duplicate Detection
result = await laravel_client.store_rss_entries_batch(
    feed_source='google_news_rss',
    entries=formatted_entries
)

# 3.3 Filter to New Entries Only
new_entries = [entry for entry in entries if entry.guid in result['new_entries']]
```

### 4. Freshness Filtering

**Method**: `_apply_freshness_filter()`

**What happens:**
```python
# 4.1 Parse Published Date
published_date = dateutil.parser.parse(entry['published'])  # Parse RSS date

# 4.2 Check Freshness
cutoff_date = datetime.now() - timedelta(days=freshness_max_age_months * 30)
is_fresh = published_date >= cutoff_date

# 4.3 Filter Fresh Entries
fresh_entries = [entry for entry in entries if is_fresh]
```

### 5. URL Resolution (Batch Parallel)

**Method**: `_batch_resolve_urls()`

**Smart Resolution Strategy:**
```python
# 5.1 Parallel URL Resolution
async def resolve_single_url(entry):
    # Try to resolve Google News URL to direct article URL
    resolved_url = await url_resolver.resolve_url(entry['url'])
    
    if resolved_url and is_valid_news_url(resolved_url):
        # SUCCESS: Use resolved URL
        saved_url = resolved_url
        crawl_url = resolved_url
    else:
        # FAILED: Use fallback strategy
        saved_url, crawl_url = _determine_fallback_urls(entry)
    
    return NewsEntry(
        title=entry['title'],
        url=saved_url,           # What users see in Laravel
        summary=entry['summary'], # Cleaned description
        source=entry['source'],
        published=entry['published'],
        crawl_url=crawl_url      # What crawlers use for content
    )

# 5.2 Execute in Parallel (max 5 concurrent)
resolved_entries = await asyncio.gather(*[resolve_single_url(entry) for entry in entries])
```

### 6. Smart Routing Decision

**Method**: `convert_to_crawl_results()` and `get_successfully_resolved_urls()`

**Routing Logic:**
```python
# 6.1 Analyze Resolution Success
for news_entry in resolved_entries:
    if (news_entry.crawl_url and 
        news_entry.crawl_url != news_entry.url and 
        'news.google.com' not in news_entry.crawl_url):
        # SUCCESS → Send to Targeted Crawler
        successful_urls.append(news_entry.crawl_url)
    else:
        # FAILED → Convert to CrawlResult for Pipeline
        failed_entries.append(news_entry)

# 6.2 Two Processing Paths
# Path A: Successfully resolved URLs → Targeted Crawler
# Path B: Failed resolutions → CrawlResult → Pipeline
```

## 🎯 Two Processing Paths

### Path A: Successfully Resolved URLs → Targeted Crawler

**When**: URL resolution succeeds (Google News URL → Direct Article URL)

**Flow:**
```python
# A.1 Targeted Crawler receives resolved URLs
urls_to_crawl = ['https://actual-article-url.com', ...]

# A.2 URL Validation in Targeted Crawler
validated_url = await _validate_and_resolve_url(url)  # Additional validation

# A.3 Content Crawling
# Try StealthWebCrawler first
result = await web_crawler.crawl_url(validated_url)

# If fails, try StealthPlaywrightCrawler
if not result.crawl_success:
    result = await playwright_crawler.crawl_url(validated_url)

# A.4 Create TargetedCrawlResult
targeted_result = TargetedCrawlResult(
    url=original_url,        # What user sees
    title=extracted_title,
    content=full_article_content,  # Full scraped content
    source=source_name,
    published_at=parsed_date,
    crawl_success=True
)
```

### Path B: Failed Resolutions → CrawlResult → Pipeline

**When**: URL resolution fails (keep RSS metadata)

**Flow:**
```python
# B.1 Convert NewsEntry to CrawlResult
crawl_result = CrawlResult(
    title=news_entry.title,
    content=news_entry.summary,      # Cleaned RSS description
    url=news_entry.url,              # Google News URL (still accessible)
    source_name=news_entry.source,
    published_at=parsed_date,
    metadata={
        'content_source': 'rss_only',
        'url_resolution_failed': True,
        'original_rss_data': news_entry.original_data
    }
)

# B.2 Optional Content Crawling
if target_crawler and crawl_url:
    try:
        html_content = await target_crawler._make_request(crawl_url)
        extracted_content = trafilatura.extract(html_content)
        if extracted_content:
            crawl_result.content = extracted_content  # Replace RSS summary with full content
    except Exception:
        # Keep RSS summary as content
        pass
```

## 🔄 Pipeline Processing

**Both paths converge here**: All results go through the NLP pipeline

### Pipeline Steps:

```python
# 7.1 Content Analysis
content_analyzer.analyze(crawl_result)

# 7.2 Entity Extraction  
entities = entity_extractor.extract_entities(crawl_result.content)
crawl_result.entities = entities

# 7.3 Topic Extraction
topics = topic_extractor.extract_topics(crawl_result.content)
crawl_result.topics = topics

# 7.4 Sentiment Analysis
sentiment = sentiment_analyzer.analyze_sentiment(crawl_result.content)
crawl_result.sentiment = sentiment

# 7.5 Geographic Focus
geo_focus = geographic_processor.analyze_geographic_relevance(crawl_result)
crawl_result.metadata['geographic_focus'] = geo_focus

# 7.6 Quality Scoring
quality_score = quality_scorer.calculate_score(crawl_result)
crawl_result.metadata['quality_score'] = quality_score

# 7.7 Duplicate Filtering (CRITICAL)
filtered_result = duplicate_filter.filter_duplicates(crawl_result)
if filtered_result is None:
    # Article is duplicate - skip
    continue
```

## 💾 Laravel Storage

**Final Step**: `laravel_client.save_captured_information()`

**Data Sent to Laravel:**
```python
data = {
    'title': crawl_result.title,                     # "Article Title"
    'summary': crawl_result.title,                   # Used as summary
    'link_to_source': crawl_result.url,              # URL user clicks (accessible!)
    'date_published': format_published_date(crawl_result.published_at),  # "2025-09-18T12:30:00Z"
    'date_captured': crawl_result.captured_at,       # Current timestamp
    'content_hash': sha256_hash,                     # For duplicate detection
    'full_content': crawl_result.content,            # Full article content or RSS summary
    'sentiment': crawl_result.sentiment,             # Analyzed sentiment
    'sentiment_score': sentiment_score,              # Numerical score
    'key_entities': crawl_result.entities,           # Extracted entities
    'topic_tags': crawl_result.topics,               # Extracted topics
    'geographic_focus': geo_locations,               # Geographic relevance
    'source_location': source_location,              # Source location analysis
    'language': crawl_result.language,               # Detected language
    'keyword_id': keyword_id,                        # Associated keyword
    'competitor_id': competitor_id,                  # Associated competitor
    'crawl_metadata': crawl_result.metadata          # All processing metadata
}
```

## 🔍 Detailed Method Flow

### Production Main Entry Points

```python
# production_main.py
async def main():
    # 1. Load configuration (Laravel API or YAML)
    config = await load_configuration()
    
    # 2. Initialize crawler components
    crawler = ProductionNewsCrawler(config)
    
    # 3. Get targets from Laravel
    targets = await api_client.get_crawl_targets()
    
    # 4. Process each target
    for target in targets:
        if target.mode == 'keywords':
            results = await _process_keyword_articles(api, articles, keyword, competitors)
        elif target.mode == 'competitors':
            results = await _process_competitor_articles(api, articles, competitor, keywords)
        
        # 5. Save results to Laravel
        await api_client.save_captured_information(result)
```

### Keyword Processing Flow

```python
# _process_keyword_articles()
async def _process_keyword_articles(api, articles, keyword, competitors):
    # 1. Create URL targets from articles
    url_targets = []
    for article in articles:
        source = Source(name=article['title'][:50], url=article['url'])
        url_target = CrawlTarget(source=source, keywords=[keyword])
        url_targets.append(url_target)
    
    # 2. Extract URLs for crawling
    urls_to_crawl = [target.source.url for target in url_targets]
    
    # 3. Update RSS entries status
    await _update_rss_entries_status_batch(api, urls_to_crawl, 'processing')
    
    # 4. Parallel crawling with targeted crawler
    async with targeted_crawler:
        targeted_results = await targeted_crawler.crawl_urls(urls_to_crawl)
    
    # 5. Convert to CrawlResult objects
    results = []
    for targeted_result in targeted_results:
        if targeted_result.crawl_success:
            crawl_result = CrawlResult(
                title=targeted_result.title,
                content=targeted_result.content,
                url=targeted_result.url,              # Original URL (user-facing)
                source_name=target.source.name,
                published_at=targeted_result.published_at,
                # ... other fields
            )
            results.append(crawl_result)
    
    # 6. Process through pipeline
    processed_results = await _process_through_pipeline(results, target)
    
    return processed_results
```

### Targeted Crawler Flow

```python
# targeted_crawler.py
async def crawl_urls(urls, keywords=None):
    async def crawl_single_url(url):
        # 1. URL Validation & Resolution
        validated_url = await _validate_and_resolve_url(url)
        if not validated_url:
            return failed_result
        
        # 2. Try StealthWebCrawler first
        result = await _crawl_with_web(validated_url, keywords)
        if result and result.crawl_success:
            result.url = url  # Preserve original URL for user
            return result
        
        # 3. Fallback to StealthPlaywrightCrawler
        result = await _crawl_with_playwright(validated_url, keywords)
        if result:
            result.url = url  # Preserve original URL for user
        return result
    
    # Execute all URLs in parallel (max 5 concurrent)
    results = await asyncio.gather(*[crawl_single_url(url) for url in urls])
    return results
```

### URL Validation & Resolution

```python
# _validate_and_resolve_url()
async def _validate_and_resolve_url(url):
    # 1. Check if already valid HTTP URL
    if url.startswith(('http://', 'https://')):
        return url
    
    # 2. Detect Google News encoded URL
    if len(url) > 50 and not url.startswith('http'):
        # Construct full Google News URL
        google_news_url = f"https://news.google.com/rss/articles/{url}"
        
        # 3. Resolve to actual article URL
        async with url_resolver:
            resolved_url = await url_resolver.resolve_url(google_news_url)
            
            if resolved_url and 'news.google.com' not in resolved_url:
                return resolved_url  # Success!
            else:
                return google_news_url  # Fallback to Google News URL
    
    return None  # Invalid URL
```

### Google News URL Resolution

```python
# google_news_resolver_async.py
async def resolve_url(google_news_url):
    # 1. Try requests + BeautifulSoup (most reliable)
    resolved_url = await _resolve_with_requests_sync(google_news_url)
    if resolved_url and _is_valid_news_url(resolved_url):
        return resolved_url
    
    # 2. Try googlenewsdecoder (if available)
    if HAS_DECODER:
        resolved_url = await _resolve_with_decoder(google_news_url)
        if resolved_url and _is_valid_news_url(resolved_url):
            return resolved_url
    
    # 3. Fallback: return original URL
    return google_news_url
```

### Content Crawling

```python
# stealth_web_crawler.py / stealth_playwright_crawler.py
async def crawl_url(url, keywords):
    # 1. Anti-ban preparation
    headers, proxy = await anti_ban_manager.prepare_request(url)
    
    # 2. Human-like delays
    await asyncio.sleep(random.uniform(1.0, 3.0))
    
    # 3. Content extraction
    html_content = await fetch_with_stealth(url, headers)
    extracted_content = trafilatura.extract(html_content)
    
    # 4. Metadata extraction
    title = extract_title(html_content)
    published_date = date_extractor.extract_date(html_content, url)
    
    # 5. Create result
    return TargetedCrawlResult(
        url=url,
        title=title,
        content=extracted_content,
        published_at=published_date,
        source=extract_source(html_content),
        language=detect_language(extracted_content),
        crawl_success=True
    )
```

### Pipeline Processing

```python
# _process_through_pipeline()
async def _process_through_pipeline(results, target):
    processed_results = []
    
    for result in results:
        # 1. Content Analysis
        if content_analyzer:
            analyzed = content_analyzer.analyze_content_sync(result)
            result.metadata.update(analyzed)
        
        # 2. Entity Extraction
        if entity_extractor:
            entities = entity_extractor.extract_entities_sync(result)
            result.entities = entities
        
        # 3. Topic Extraction  
        if topic_extractor:
            topics = topic_extractor.extract_topics_sync(result)
            result.topics = topics
        
        # 4. Sentiment Analysis
        if sentiment_analyzer:
            sentiment = sentiment_analyzer.analyze_sentiment_sync(result)
            result.sentiment = sentiment
        
        # 5. Geographic Focus
        if geographic_processor:
            geo_focus = geographic_processor.analyze_geographic_relevance_sync(result)
            result.metadata['geographic_focus'] = geo_focus
        
        # 6. Source Location
        if source_location_extractor:
            source_location = source_location_extractor.get_source_location_sync(result)
            result.metadata['source_location_analysis'] = source_location
        
        processed_results.append(result)
    
    # 7. Duplicate Filtering (CRITICAL)
    filtered_results = []
    for result in processed_results:
        filtered_result = await duplicate_filter.filter_duplicates(result)
        if filtered_result:  # Not a duplicate
            filtered_results.append(filtered_result)
    
    return filtered_results
```

### Laravel Storage

```python
# laravel_client.py
async def save_captured_information(result, target=None):
    # 1. Calculate content hash for duplicate detection
    content_hash = calculate_sha256_hash(result.content, result.title)
    
    # 2. Extract keyword/competitor IDs
    keyword_id = result.keyword_ids[0] if result.keyword_ids else None
    competitor_id = result.competitor_ids[0] if result.competitor_ids else None
    
    # 3. Format data for Laravel
    data = {
        'title': result.title,
        'summary': result.title,                      # Use title as summary
        'link_to_source': result.url,                 # USER-FACING URL
        'date_published': format_published_date(result.published_at),
        'date_captured': result.captured_at.isoformat(),
        'full_content': result.content,               # Full article or RSS summary
        'content_hash': content_hash,
        'sentiment': result.sentiment.value,
        'key_entities': [entity.name for entity in result.entities],
        'topic_tags': [topic.name for topic in result.topics],
        'language': result.language,
        'keyword_id': keyword_id,
        'competitor_id': competitor_id,
        'crawl_metadata': result.metadata
    }
    
    # 4. Send to Laravel API
    response = await session.post('/api/captured-information', json=data)
    return response.json()
```

## 📊 Data Flow Summary

### RSS Entry → NewsEntry → CrawlResult → Laravel

```
RSS Feed Entry:
├── title: "Article Title - Source"
├── pubDate: "Thu, 18 Sep 2025 12:30:00 GMT"  → published
├── description: "<a href='...'>Title</a>..."  → summary (cleaned)
├── link: "https://news.google.com/rss/..."   → url (for resolution)
├── guid: "CBMi1AF..."                        → raw_guid
└── source: {"url": "https://website.com"}   → source_domain

NewsEntry:
├── title: "Article Title - Source"
├── url: "https://resolved-article-url.com"   → User sees this
├── crawl_url: "https://resolved-article-url.com"  → Crawlers use this
├── summary: "Cleaned article description"
├── source: "Source Name"
├── published: "Thu, 18 Sep 2025 12:30:00 GMT"
└── metadata: {original RSS data}

CrawlResult:
├── title: "Article Title"
├── content: "Full article content" OR "RSS summary"
├── url: "https://resolved-article-url.com"   → Saved to Laravel
├── published_at: datetime(2025, 9, 18, 12, 30, 0)
├── entities: ["Entity1", "Entity2"]
├── topics: ["Topic1", "Topic2"]
├── sentiment: SentimentType.POSITIVE
└── metadata: {all processing data}

Laravel Database:
├── title: "Article Title"
├── link_to_source: "https://resolved-article-url.com"  → USER CLICKS THIS
├── full_content: "Full article content"
├── date_published: "2025-09-18T12:30:00Z"
├── sentiment: "positive"
├── key_entities: ["Entity1", "Entity2"]
└── topic_tags: ["Topic1", "Topic2"]
```

## 🎯 Key Benefits of This Flow

1. **✅ No Data Loss**: RSS metadata always preserved
2. **✅ Smart Routing**: Optimal processing path for each article
3. **✅ User-Friendly URLs**: Users get accessible article URLs
4. **✅ Rich Content**: Full article content when possible, RSS summary as fallback
5. **✅ Complete Analysis**: All articles go through NLP pipeline
6. **✅ Duplicate Prevention**: Multi-level duplicate detection
7. **✅ Robust Fallbacks**: Multiple fallback strategies ensure reliability

## 🔧 Configuration Points

- **RSS Sources**: Configurable in `config.yaml`
- **URL Resolution**: Timeout and retry settings
- **Crawling Limits**: Max concurrent crawls, timeouts
- **Freshness**: Age limits for articles
- **Pipeline**: Enable/disable NLP components
- **Duplicate Detection**: Database and in-memory strategies

This flow ensures maximum data capture with optimal performance and user experience! 🚀
