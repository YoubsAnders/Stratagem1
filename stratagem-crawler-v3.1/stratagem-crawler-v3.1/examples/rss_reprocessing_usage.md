# RSS Reprocessing Usage Guide

The RSS reprocessing system allows you to reprocess existing RSS entries from the database that are in `pending`, `failed`, or stuck in `processing` states.

## ✅ Complete Pipeline

The reprocessor now implements the **COMPLETE** content processing pipeline:

1. **Fetch RSS entries** from database based on filters
2. **Convert to NewsEntry objects** for processing  
3. **Crawl URLs** via targeted crawler
4. **Convert TargetedCrawlResult to CrawlResult** objects
5. **Save content to `captured_information`** table via Laravel API
6. **Update RSS entry statuses** in database

## 🚀 Command Line Usage

### Basic Usage
```bash
# Reprocess pending RSS entries (default)
python production_main.py --reprocess-rss

# Reprocess failed RSS entries
python production_main.py --reprocess-rss --reprocess-status failed

# Reprocess entries stuck in processing state
python production_main.py --reprocess-rss --reprocess-status processing

# Reprocess all statuses (pending, failed, processing)
python production_main.py --reprocess-rss --reprocess-status all
```

### Advanced Usage
```bash
# Limit the number of entries to reprocess
python production_main.py --reprocess-rss --reprocess-limit 50

# Include failed entries in reprocessing
python production_main.py --reprocess-rss --include-failed

# With execution tracking (for continuous crawler)
python production_main.py --execution-id "reprocess-001" --reprocess-rss --reprocess-status pending --reprocess-limit 100
```

## 📊 Expected Output

```
🔄 Starting RSS reprocessing - Status: pending, Limit: 100
📥 Fetched 85 RSS entries for reprocessing
🔄 Converted 85 RSS entries to NewsEntry objects
🎯 Created 85 CrawlTarget objects for processing
🕷️ Starting crawl of 85 URLs...
🔄 Converted 72 TargetedCrawlResults to CrawlResults
💾 Saving 72 CrawlResults to database...
✅ Successfully saved 68 out of 72 CrawlResults to database
📝 Updating status for 85 RSS entries...
✅ RSS reprocessing completed in 245.67 seconds
   📥 Entries fetched: 85
   🔄 Entries processed: 85
   ✅ Entries successful: 72
   💾 Content saved: 68
   ❌ Entries failed: 13
```

## 🎯 What Happens

1. **Database Query**: Fetches RSS entries with specified status from `rss_feed_entries` table
2. **Content Extraction**: Crawls the URLs to extract full article content
3. **RSS Fallback**: If crawling fails, uses RSS summary/title as content
4. **Content Storage**: Saves extracted/fallback content to `captured_information` table
5. **Status Updates**: Marks RSS entries as `completed` or `failed`
6. **Duplicate Detection**: Automatic duplicate detection and linking
7. **Trigger Tracking**: Links content to keywords/competitors that triggered it

## 🔧 Integration Options

### Scheduled Reprocessing
```python
# In continuous_crawler_service.py
result = await crawler.run_rss_reprocessing(
    execution_id="scheduled-reprocess",
    status_filter="failed",
    limit=50,
    include_failed=True
)
```

### Manual Cleanup
```bash
# Clean up entries stuck in processing for more than 2 hours
python production_main.py --reprocess-rss --reprocess-status processing --reprocess-limit 200

# Retry failed entries from the last 24 hours  
python production_main.py --reprocess-rss --reprocess-status failed --reprocess-limit 100
```

## 📈 Benefits

- **✅ Zero Content Loss**: RSS entries are never lost, even if initial crawling fails
- **✅ Complete Pipeline**: Same processing as fresh RSS feeds (NLP, analysis, storage)
- **✅ Flexible Filtering**: Process specific statuses, limits, or time ranges
- **✅ RSS Fallback**: Uses RSS content when crawling fails
- **✅ Status Tracking**: Proper database status management
- **✅ Duplicate Handling**: Automatic duplicate detection and linking
- **✅ Execution Tracking**: Full integration with continuous crawler system

**Reprocessed entries are indistinguishable from fresh entries once processed!** 🎉

The RSS reprocessing system allows you to reprocess existing RSS entries from the database that are in `pending`, `failed`, or stuck in `processing` states.

## ✅ Complete Pipeline

The reprocessor now implements the **COMPLETE** content processing pipeline:

1. **Fetch RSS entries** from database based on filters
2. **Convert to NewsEntry objects** for processing  
3. **Crawl URLs** via targeted crawler
4. **Convert TargetedCrawlResult to CrawlResult** objects
5. **Save content to `captured_information`** table via Laravel API
6. **Update RSS entry statuses** in database

## 🚀 Command Line Usage

### Basic Usage
```bash
# Reprocess pending RSS entries (default)
python production_main.py --reprocess-rss

# Reprocess failed RSS entries
python production_main.py --reprocess-rss --reprocess-status failed

# Reprocess entries stuck in processing state
python production_main.py --reprocess-rss --reprocess-status processing

# Reprocess all statuses (pending, failed, processing)
python production_main.py --reprocess-rss --reprocess-status all
```

### Advanced Usage
```bash
# Limit the number of entries to reprocess
python production_main.py --reprocess-rss --reprocess-limit 50

# Include failed entries in reprocessing
python production_main.py --reprocess-rss --include-failed

# With execution tracking (for continuous crawler)
python production_main.py --execution-id "reprocess-001" --reprocess-rss --reprocess-status pending --reprocess-limit 100
```

## 📊 Expected Output

```
🔄 Starting RSS reprocessing - Status: pending, Limit: 100
📥 Fetched 85 RSS entries for reprocessing
🔄 Converted 85 RSS entries to NewsEntry objects
🎯 Created 85 CrawlTarget objects for processing
🕷️ Starting crawl of 85 URLs...
🔄 Converted 72 TargetedCrawlResults to CrawlResults
💾 Saving 72 CrawlResults to database...
✅ Successfully saved 68 out of 72 CrawlResults to database
📝 Updating status for 85 RSS entries...
✅ RSS reprocessing completed in 245.67 seconds
   📥 Entries fetched: 85
   🔄 Entries processed: 85
   ✅ Entries successful: 72
   💾 Content saved: 68
   ❌ Entries failed: 13
```

## 🎯 What Happens

1. **Database Query**: Fetches RSS entries with specified status from `rss_feed_entries` table
2. **Content Extraction**: Crawls the URLs to extract full article content
3. **RSS Fallback**: If crawling fails, uses RSS summary/title as content
4. **Content Storage**: Saves extracted/fallback content to `captured_information` table
5. **Status Updates**: Marks RSS entries as `completed` or `failed`
6. **Duplicate Detection**: Automatic duplicate detection and linking
7. **Trigger Tracking**: Links content to keywords/competitors that triggered it

## 🔧 Integration Options

### Scheduled Reprocessing
```python
# In continuous_crawler_service.py
result = await crawler.run_rss_reprocessing(
    execution_id="scheduled-reprocess",
    status_filter="failed",
    limit=50,
    include_failed=True
)
```

### Manual Cleanup
```bash
# Clean up entries stuck in processing for more than 2 hours
python production_main.py --reprocess-rss --reprocess-status processing --reprocess-limit 200

# Retry failed entries from the last 24 hours  
python production_main.py --reprocess-rss --reprocess-status failed --reprocess-limit 100
```

## 📈 Benefits

- **✅ Zero Content Loss**: RSS entries are never lost, even if initial crawling fails
- **✅ Complete Pipeline**: Same processing as fresh RSS feeds (NLP, analysis, storage)
- **✅ Flexible Filtering**: Process specific statuses, limits, or time ranges
- **✅ RSS Fallback**: Uses RSS content when crawling fails
- **✅ Status Tracking**: Proper database status management
- **✅ Duplicate Handling**: Automatic duplicate detection and linking
- **✅ Execution Tracking**: Full integration with continuous crawler system

**Reprocessed entries are indistinguishable from fresh entries once processed!** 🎉

The RSS reprocessing system allows you to reprocess existing RSS entries from the database that are in `pending`, `failed`, or stuck in `processing` states.

## ✅ Complete Pipeline

The reprocessor now implements the **COMPLETE** content processing pipeline:

1. **Fetch RSS entries** from database based on filters
2. **Convert to NewsEntry objects** for processing  
3. **Crawl URLs** via targeted crawler
4. **Convert TargetedCrawlResult to CrawlResult** objects
5. **Save content to `captured_information`** table via Laravel API
6. **Update RSS entry statuses** in database

## 🚀 Command Line Usage

### Basic Usage
```bash
# Reprocess pending RSS entries (default)
python production_main.py --reprocess-rss

# Reprocess failed RSS entries
python production_main.py --reprocess-rss --reprocess-status failed

# Reprocess entries stuck in processing state
python production_main.py --reprocess-rss --reprocess-status processing

# Reprocess all statuses (pending, failed, processing)
python production_main.py --reprocess-rss --reprocess-status all
```

### Advanced Usage
```bash
# Limit the number of entries to reprocess
python production_main.py --reprocess-rss --reprocess-limit 50

# Include failed entries in reprocessing
python production_main.py --reprocess-rss --include-failed

# With execution tracking (for continuous crawler)
python production_main.py --execution-id "reprocess-001" --reprocess-rss --reprocess-status pending --reprocess-limit 100
```

## 📊 Expected Output

```
🔄 Starting RSS reprocessing - Status: pending, Limit: 100
📥 Fetched 85 RSS entries for reprocessing
🔄 Converted 85 RSS entries to NewsEntry objects
🎯 Created 85 CrawlTarget objects for processing
🕷️ Starting crawl of 85 URLs...
🔄 Converted 72 TargetedCrawlResults to CrawlResults
💾 Saving 72 CrawlResults to database...
✅ Successfully saved 68 out of 72 CrawlResults to database
📝 Updating status for 85 RSS entries...
✅ RSS reprocessing completed in 245.67 seconds
   📥 Entries fetched: 85
   🔄 Entries processed: 85
   ✅ Entries successful: 72
   💾 Content saved: 68
   ❌ Entries failed: 13
```

## 🎯 What Happens

1. **Database Query**: Fetches RSS entries with specified status from `rss_feed_entries` table
2. **Content Extraction**: Crawls the URLs to extract full article content
3. **RSS Fallback**: If crawling fails, uses RSS summary/title as content
4. **Content Storage**: Saves extracted/fallback content to `captured_information` table
5. **Status Updates**: Marks RSS entries as `completed` or `failed`
6. **Duplicate Detection**: Automatic duplicate detection and linking
7. **Trigger Tracking**: Links content to keywords/competitors that triggered it

## 🔧 Integration Options

### Scheduled Reprocessing
```python
# In continuous_crawler_service.py
result = await crawler.run_rss_reprocessing(
    execution_id="scheduled-reprocess",
    status_filter="failed",
    limit=50,
    include_failed=True
)
```

### Manual Cleanup
```bash
# Clean up entries stuck in processing for more than 2 hours
python production_main.py --reprocess-rss --reprocess-status processing --reprocess-limit 200

# Retry failed entries from the last 24 hours  
python production_main.py --reprocess-rss --reprocess-status failed --reprocess-limit 100
```

## 📈 Benefits

- **✅ Zero Content Loss**: RSS entries are never lost, even if initial crawling fails
- **✅ Complete Pipeline**: Same processing as fresh RSS feeds (NLP, analysis, storage)
- **✅ Flexible Filtering**: Process specific statuses, limits, or time ranges
- **✅ RSS Fallback**: Uses RSS content when crawling fails
- **✅ Status Tracking**: Proper database status management
- **✅ Duplicate Handling**: Automatic duplicate detection and linking
- **✅ Execution Tracking**: Full integration with continuous crawler system

**Reprocessed entries are indistinguishable from fresh entries once processed!** 🎉
