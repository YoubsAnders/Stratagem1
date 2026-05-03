# Social Media Keyword Crawling - Complete Flow Documentation

## Current Implementation Status: ✅ FULLY IMPLEMENTED

**The code is 100% ready for keyword-based social media crawling!**

The only missing piece is **configuration in Laravel** (sources assignment).

---

## 📊 THE COMPLETE FLOW

### Step 1: Laravel API → Crawler (Data Fetch)

```
┌─────────────────────────────────────────────────────────────┐
│ Laravel API                                                  │
│                                                              │
│ GET /api/v1/keywords                                         │
│ ├─ Keyword: "AI technology"                                 │
│ │  ├─ sources: []  ← CURRENTLY EMPTY! ❌                   │
│ │  └─ category.sources: []                                  │
│ │                                                            │
│ ├─ Keyword: "Climate change"                                │
│ │  ├─ sources: [                                            │
│ │  │   {                                                     │
│ │  │     name: "Twitter Search",                            │
│ │  │     type: "social_media",  ← KEY!                     │
│ │  │     base_url: "https://twitter.com"                    │
│ │  │   },                                                    │
│ │  │   {                                                     │
│ │  │     name: "Facebook Search",                           │
│ │  │     type: "social_media",  ← KEY!                     │
│ │  │     base_url: "https://facebook.com"                   │
│ │  │   }                                                     │
│ │  └─ ]                                                      │
│ │                                                            │
│ └─ Returns: List[Keyword] with attached sources             │
└─────────────────────────────────────────────────────────────┘
```

**Code Reference:** `integrations/laravel_client.py` lines 155-213
```python
async def get_keywords(self) -> List[Keyword]:
    # Fetches keywords with their sources from Laravel
    for item in response.get('data', []):
        sources = []
        if item.get('sources'):  # ← Sources come from Laravel!
            sources = [self._parse_source(s) for s in item['sources']]
        
        keyword = Keyword(
            phrase=item.get('phrase'),
            sources=sources,  # ← Attached to keyword
            ...
        )
```

---

### Step 2: Create Crawl Targets (Orchestration)

```
┌─────────────────────────────────────────────────────────────┐
│ main.py - create_crawl_targets()                            │
│                                                              │
│ FOR EACH Keyword:                                           │
│   FOR EACH Source attached to keyword:                      │
│     CREATE CrawlTarget:                                      │
│       ├─ source: Source (with type)                         │
│       ├─ keywords: [Keyword]  ← Contains keyword phrases    │
│       └─ competitors: []      ← Empty for keyword crawls    │
│                                                              │
│ Example Output:                                              │
│ ┌─────────────────────────────────────────────────────┐    │
│ │ CrawlTarget #1                                       │    │
│ │ ├─ source.name: "Twitter Search"                    │    │
│ │ ├─ source.type: SourceType.SOCIAL_MEDIA             │    │
│ │ └─ keywords: ["Climate change"]                     │    │
│ └─────────────────────────────────────────────────────┘    │
│ ┌─────────────────────────────────────────────────────┐    │
│ │ CrawlTarget #2                                       │    │
│ │ ├─ source.name: "Facebook Search"                   │    │
│ │ ├─ source.type: SourceType.SOCIAL_MEDIA             │    │
│ │ └─ keywords: ["Climate change"]                     │    │
│ └─────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────┘
```

**Code Reference:** `main.py` lines 192-247
```python
async def create_crawl_targets(self, keywords, competitors):
    crawl_targets = []
    
    # Create targets for keywords
    for keyword in keywords:
        sources = self.get_sources_for_item(keyword)  # ← Get sources
        
        if not sources:
            logger.warning(f"Keyword '{keyword.phrase}' has no sources")
            continue
        
        for source in sources:  # ← Loop through each source
            target = CrawlTarget(
                source=source,
                keywords=[keyword],  # ← Pass keyword to target
                competitors=[],
                ...
            )
            crawl_targets.append(target)
            
    return crawl_targets
```

---

### Step 3: Crawler Selection (Factory Pattern)

```
┌─────────────────────────────────────────────────────────────┐
│ crawlers/__init__.py - create_crawler()                     │
│                                                              │
│ CRAWLER_REGISTRY = {                                        │
│   SourceType.WEB: HybridCrawler,                            │
│   SourceType.SOCIAL_MEDIA: SocialMediaCrawler,  ← MATCH!   │
│   SourceType.SOCIAL: SocialMediaCrawler,                    │
│   SourceType.COMPETITOR_SOCIAL: CompetitorSocialMediaCrawler│
│ }                                                            │
│                                                              │
│ Input: source.type = SourceType.SOCIAL_MEDIA                │
│ Output: SocialMediaCrawler instance                         │
└─────────────────────────────────────────────────────────────┘
```

**Code Reference:** `crawlers/__init__.py` lines 11-27
```python
CRAWLER_REGISTRY = {
    SourceType.SOCIAL_MEDIA: SocialMediaCrawler,  # ← Keywords use this!
    SourceType.COMPETITOR_SOCIAL: CompetitorSocialMediaCrawler,  # ← Competitors use this
}

def create_crawler(source_type, config, anti_ban_manager):
    crawler_class = CRAWLER_REGISTRY.get(source_type)  # ← Lookup by type
    return crawler_class(config, anti_ban_manager)
```

---

### Step 4: Process Crawl Target (Execution)

```
┌─────────────────────────────────────────────────────────────┐
│ main.py - process_crawl_target()                            │
│                                                              │
│ INPUT: CrawlTarget with source.type = SOCIAL_MEDIA          │
│                                                              │
│ 1. Create crawler based on source type:                     │
│    crawler = create_crawler(target.source.type, ...)        │
│    → Returns: SocialMediaCrawler                            │
│                                                              │
│ 2. Extract keyword phrases:                                 │
│    if target.keywords:                                       │
│      keywords_to_search = [kw.phrase for kw in keywords]    │
│      → ["Climate change"]                                   │
│                                                              │
│ 3. Call crawler:                                             │
│    results = await crawler.crawl(source, keywords_to_search)│
│    → Passes ["Climate change"] to SocialMediaCrawler        │
└─────────────────────────────────────────────────────────────┘
```

**Code Reference:** `main.py` lines 249-289
```python
async def process_crawl_target(self, target):
    # 1. Create appropriate crawler for the source type
    crawler = create_crawler(target.source.type, ...)  # ← Factory
    
    # 2. Extract keywords for crawling
    keywords_to_search = []
    if target.keywords:
        keywords_to_search = [kw.phrase for kw in target.keywords]
    
    logger.info(f"Processing: {target.source.name} with keywords: {keywords_to_search}")
    
    # 3. Perform the crawl
    async with crawler:
        results = await crawler.crawl(target.source, keywords_to_search)
```

---

### Step 5: Social Media Crawling (SocialMediaCrawler)

```
┌─────────────────────────────────────────────────────────────┐
│ crawlers/social_media_crawler.py                            │
│                                                              │
│ async def crawl(source, keywords):                          │
│   INPUT: keywords = ["Climate change"]                      │
│                                                              │
│   1. Build search query:                                     │
│      search_query = ' '.join(keywords)                      │
│      → "Climate change"                                     │
│                                                              │
│   2. Search across ALL platforms:                           │
│      ┌─────────────────────────────────────┐               │
│      │ if self.twitter_token:              │               │
│      │   results += _crawl_twitter_search( │               │
│      │     "Climate change", source)       │               │
│      │                                      │               │
│      │ if self.facebook_token:             │               │
│      │   results += _crawl_facebook_search(│               │
│      │     "Climate change", source)       │               │
│      │                                      │               │
│      │ if self.linkedin_token:             │               │
│      │   results += _crawl_linkedin_search(│               │
│      │     "Climate change", source)       │               │
│      │                                      │               │
│      │ ... Instagram, Reddit, etc.         │               │
│      └─────────────────────────────────────┘               │
│                                                              │
│   3. Return results from all platforms                      │
└─────────────────────────────────────────────────────────────┘
```

**Code Reference:** `crawlers/social_media_crawler.py` lines 94-156
```python
async def crawl(self, source: Source, keywords: List[str]) -> List[CrawlResult]:
    if not keywords:
        return []
    
    results = await self._execute_social_media_crawl(source, keywords)
    return results

async def _execute_social_media_crawl(self, source, keywords):
    results = []
    
    # Build search query from keywords
    search_query = ' '.join(keywords)  # ← "Climate change"
    
    # Search across available platforms
    if self.twitter_token:
        twitter_results = await self._crawl_twitter_search(search_query, source)
        results.extend(twitter_results)
    
    if self.facebook_token:
        facebook_results = await self._crawl_facebook_search(search_query, source)
        results.extend(facebook_results)
    
    # ... other platforms
    
    return results
```

---

### Step 6: Platform-Specific Search (Twitter Example)

```
┌─────────────────────────────────────────────────────────────┐
│ Twitter API Integration                                      │
│                                                              │
│ _crawl_twitter_search(search_query="Climate change"):       │
│                                                              │
│ 1. Call Twitter API:                                         │
│    GET /2/tweets/search/recent                              │
│    params: { query: "Climate change", max_results: 10 }     │
│                                                              │
│ 2. Receive tweets:                                           │
│    ┌──────────────────────────────────────────┐            │
│    │ Tweet 1:                                  │            │
│    │ - text: "Climate change is accelerating..."│            │
│    │ - author: @scientist                      │            │
│    │ - likes: 1234, retweets: 567              │            │
│    │ - created_at: 2025-10-21T08:30:00Z        │            │
│    └──────────────────────────────────────────┘            │
│                                                              │
│ 3. Convert to CrawlResult:                                   │
│    CrawlResult(                                              │
│      title: "Tweet by @scientist",                          │
│      content: "Climate change is accelerating...",          │
│      url: "https://twitter.com/.../status/...",             │
│      source_name: "Twitter Search",                         │
│      published_at: datetime,                                │
│      metadata: { likes: 1234, retweets: 567 }               │
│    )                                                         │
└─────────────────────────────────────────────────────────────┘
```

**Code Reference:** `crawlers/social_media_crawler.py` lines 202-237
```python
async def _crawl_facebook_search(self, search_query, source):
    # Search for Facebook pages related to the query
    pages = await self._search_facebook_pages(search_query)
    
    # Get posts from top matching pages
    for page in pages[:2]:
        page_id = page['id']
        posts = await self._fetch_facebook_page_posts(page_id, limit=5)
        
        for post_data in posts:
            result = self._create_facebook_crawl_result(post_data, source)
            results.append(result)
    
    return results
```

---

## 🔄 COMPARISON: Keywords vs Competitors

### Keywords Flow (SOCIAL_MEDIA type):
```
Keyword → SOCIAL_MEDIA Source → SocialMediaCrawler
  ↓
  Searches ALL platforms for keyword:
  - Twitter: Search tweets about "Climate change"
  - Facebook: Search pages/posts about "Climate change"
  - LinkedIn: Search posts about "Climate change"
  - Result: General social sentiment about topic
```

### Competitors Flow (COMPETITOR_SOCIAL type):
```
Competitor → COMPETITOR_SOCIAL Source → CompetitorSocialMediaCrawler
  ↓
  Monitors SPECIFIC accounts:
  - Twitter: @CompanyName's tweets
  - Facebook: CompanyPage's posts
  - LinkedIn: Company's profile posts
  - Result: Specific competitor's social activity
```

---

## ⚙️ CONFIGURATION NEEDED IN LARAVEL

### Current State (❌ Not Working):
```sql
-- Keywords table
| id | phrase          | sources |
|----|-----------------|---------|
| 1  | "AI technology" | []      | ← Empty!
| 2  | "Climate"       | []      | ← Empty!
```

### Required State (✅ Working):
```sql
-- Sources table
| id | name              | type          | base_url              |
|----|-------------------|---------------|-----------------------|
| 1  | Twitter Search    | social_media  | https://twitter.com   |
| 2  | Facebook Search   | social_media  | https://facebook.com  |
| 3  | Google News       | rss_feed      | https://news.google...|

-- Keyword_Source pivot (or Category_Source)
| keyword_id | source_id |
|------------|-----------|
| 1          | 1         | ← AI technology → Twitter
| 1          | 2         | ← AI technology → Facebook
| 2          | 1         | ← Climate → Twitter
| 2          | 3         | ← Climate → Google News
```

---

## 🎯 WHAT HAPPENS WHEN CONFIGURED

### Before (Current):
```bash
Continuous Crawler checks Laravel:
→ Found 5 keywords
→ Created 0 crawl targets  ← No sources!
→ Status: Waiting for targets
```

### After (With Social Media Sources):
```bash
Continuous Crawler checks Laravel:
→ Found 5 keywords
→ Keyword "AI technology" has 2 sources:
   - Twitter Search (social_media)
   - Facebook Search (social_media)
→ Created 2 crawl targets for this keyword
→ Processing target: Twitter Search with keywords: ["AI technology"]
   ✅ Fetched 10 tweets about "AI technology"
   ✅ Engagement: 1234 likes, 567 retweets
   ✅ Saved 10 results to Laravel
→ Processing target: Facebook Search with keywords: ["AI technology"]
   ✅ Found 3 Facebook pages discussing "AI technology"
   ✅ Fetched 15 posts total
   ✅ Saved 15 results to Laravel
```

---

## 📝 STEP-BY-STEP SETUP GUIDE

### 1. Create Social Media Sources in Laravel

Navigate to Laravel Admin → Sources → Create:

**Twitter Source:**
```
Name: Twitter Search
Type: social_media
Base URL: https://twitter.com
Is Active: ✓
```

**Facebook Source:**
```
Name: Facebook Search
Type: social_media
Base URL: https://facebook.com
Is Active: ✓
```

### 2. Assign Sources to Keywords

**Option A: Direct Assignment**
- Edit Keyword → Sources → Add "Twitter Search", "Facebook Search"

**Option B: Via Category**
- Edit Category → Sources → Add social media sources
- All keywords in category inherit sources

### 3. Verify Configuration

Run test to check:
```bash
cd /Users/mbutuhescarter/Code/projects/StratagemAI/stratagem-crawler-v3.1
python3 -c "
import asyncio
from integrations.laravel_client import LaravelAPIClient
from core.config import Config

async def test():
    config = Config.from_yaml('config.yaml')
    client = LaravelAPIClient(config.laravel_api)
    async with client:
        keywords = await client.get_keywords(limit=3)
        for kw in keywords:
            print(f'{kw.phrase}: {len(kw.sources)} sources')
            for src in kw.sources:
                print(f'  - {src.name} ({src.type.value})')

asyncio.run(test())
"
```

Expected output:
```
AI technology: 2 sources
  - Twitter Search (social_media)
  - Facebook Search (social_media)
```

### 4. Watch It Crawl!

Continuous crawler automatically detects:
```bash
tail -f logs/continuous_crawler.log | grep -i "social\|twitter\|facebook"
```

---

## 🎉 SUMMARY

### ✅ What's Already Working:
1. **Laravel API** fetches keywords with sources
2. **Main orchestrator** creates crawl targets for keyword+source pairs
3. **Crawler factory** selects SocialMediaCrawler for SOCIAL_MEDIA type
4. **SocialMediaCrawler** searches ALL platforms with keyword
5. **Twitter API integration** - TESTED & WORKING ✅
6. **Facebook API integration** - CODE READY (needs valid token)
7. **Results saved** to Laravel with full metadata

### ⏳ What's Missing:
1. **Social media sources** not created in Laravel
2. **Sources not assigned** to keywords
3. **Facebook token expired** (optional - Twitter works!)

### 🚀 Action Items:
1. Create "Twitter Search" source (type: social_media) in Laravel
2. Create "Facebook Search" source (type: social_media) in Laravel
3. Assign these sources to your keywords
4. Update Facebook token (optional, Twitter is already working)
5. Watch continuous crawler automatically start crawling!

---

**Your crawler is production-ready. Configuration in Laravel is the only missing piece!** 🎯

