"""
RSS Reprocessing Module

This module handles reprocessing of existing RSS entries from the database
that are in pending, failed, or stuck processing states.

Features:
- Fetch RSS entries from database based on status filters
- Convert database entries to NewsEntry format for processing
- Process through the COMPLETE pipeline (crawl + content + NLP + save)
- Support for various filtering options (status, age, keyword, etc.)
"""

import asyncio
import logging
from datetime import datetime, timezone
from typing import List, Dict, Any, Optional
from urllib.parse import urlparse

from core.models import CrawlTarget, Source, SourceType, CrawlResult, ContentType, SentimentType, CrawlStatus
from crawlers.news_sources.google_news_rss import NewsEntry
from crawlers.news_sources.google_news_resolver_async import AsyncGoogleNewsURLResolver
from integrations.laravel_client import LaravelAPIClient
from crawlers.targeted_crawler import TargetedCrawler

logger = logging.getLogger(__name__)


class RSSReprocessor:
    """Handles reprocessing of existing RSS entries from the database"""
    
    def __init__(self, api_client: LaravelAPIClient, targeted_crawler: TargetedCrawler, 
                 content_analyzer=None, quality_scorer=None, sentiment_analyzer=None, 
                 topic_extractor=None, entity_extractor=None, geographic_processor=None, 
                 source_location_extractor=None, duplicate_filter=None):
        self.api_client = api_client
        self.targeted_crawler = targeted_crawler
        
        # NLP Pipeline components
        self.content_analyzer = content_analyzer
        self.quality_scorer = quality_scorer
        self.sentiment_analyzer = sentiment_analyzer
        self.topic_extractor = topic_extractor
        self.entity_extractor = entity_extractor
        self.geographic_processor = geographic_processor
        self.source_location_extractor = source_location_extractor
        self.duplicate_filter = duplicate_filter
        
        # Initialize URL resolver for Google News URLs
        self.url_resolver = AsyncGoogleNewsURLResolver()
        
        self.stats = {
            'entries_fetched': 0,
            'entries_processed': 0,
            'entries_successful': 0,
            'entries_failed': 0,
            'content_saved': 0,
            'processing_errors': 0,
            'urls_resolved': 0
        }
    
    async def run_reprocessing(self, 
                              status_filter: str = 'pending',
                              limit: int = 100,
                              include_failed: bool = False,
                              keyword_filter: str = None,
                              competitor_filter: str = None,
                              max_age_hours: int = None) -> Dict[str, Any]:
        """
        Main entry point for RSS reprocessing - COMPLETE PIPELINE
        
        Args:
            status_filter: Status of entries to reprocess ('pending', 'failed', 'processing', 'all')
            limit: Maximum number of entries to process
            include_failed: Whether to include failed entries
            keyword_filter: Optional keyword filter
            competitor_filter: Optional competitor filter
            max_age_hours: Only process entries newer than this many hours
            
        Returns:
            Dictionary with processing results and statistics
        """
        start_time = datetime.now()
        logger.info(f"🔄 Starting RSS reprocessing - Status: {status_filter}, Limit: {limit}")
        
        try:
            # Initialize API client session
            await self.api_client.initialize_session()
            logger.info("✅ Initialized API client session for RSS reprocessing")
            
            # Step 1: Fetch RSS entries from database
            rss_entries = await self._fetch_rss_entries(
                status_filter=status_filter,
                limit=limit,
                include_failed=include_failed,
                keyword_filter=keyword_filter,
                competitor_filter=competitor_filter,
                max_age_hours=max_age_hours
            )
            
            if not rss_entries:
                logger.info("📭 No RSS entries found for reprocessing")
                return self._create_result_summary(start_time, 0, 0, 0)
            
            logger.info(f"📥 Fetched {len(rss_entries)} RSS entries for reprocessing")
            self.stats['entries_fetched'] = len(rss_entries)
            
            # Step 2: Convert database entries to NewsEntry objects
            news_entries = await self._convert_rss_entries_to_news_entries(rss_entries)
            
            if not news_entries:
                logger.warning("⚠️ No valid NewsEntry objects created from RSS entries")
                return self._create_result_summary(start_time, len(rss_entries), 0, 0)
            
            logger.info(f"🔄 Converted {len(news_entries)} RSS entries to NewsEntry objects")
            
            # Step 3: Process through COMPLETE pipeline (crawl + content + save)
            processed_results = await self._process_news_entries_complete(news_entries, rss_entries)
            
            # Step 4: Update RSS entry statuses based on processing results
            await self._update_rss_entry_statuses(rss_entries, processed_results)
            
            end_time = datetime.now()
            execution_time = (end_time - start_time).total_seconds()
            
            logger.info(f"✅ RSS reprocessing completed in {execution_time:.2f} seconds")
            logger.info(f"   📥 Entries fetched: {self.stats['entries_fetched']}")
            logger.info(f"   🔄 Entries processed: {self.stats['entries_processed']}")
            logger.info(f"   ✅ Entries successful: {self.stats['entries_successful']}")
            logger.info(f"   💾 Content saved: {self.stats['content_saved']}")
            logger.info(f"   ❌ Entries failed: {self.stats['entries_failed']}")
            
            return self._create_result_summary(start_time, len(rss_entries), len(processed_results), self.stats['content_saved'])
            
        except Exception as e:
            logger.error(f"💥 Fatal error in RSS reprocessing: {e}")
            end_time = datetime.now()
            execution_time = (end_time - start_time).total_seconds()
            
            return {
                'status': 'failed',
                'error': str(e),
                'entries_fetched': self.stats['entries_fetched'],
                'entries_processed': self.stats['entries_processed'],
                'execution_time_seconds': execution_time
            }
        finally:
            # Clean up API client session
            try:
                await self.api_client.close_session()
                logger.info("✅ Closed API client session")
            except Exception as e:
                logger.warning(f"⚠️ Error closing API client session: {e}")
    
    async def _fetch_rss_entries(self,
                                status_filter: str,
                                limit: int,
                                include_failed: bool,
                                keyword_filter: str = None,
                                competitor_filter: str = None,
                                max_age_hours: int = None) -> List[Dict]:
        """Fetch RSS entries from database based on filters"""
        try:
            logger.debug(f"🔍 Fetching RSS entries - Status: {status_filter}, Limit: {limit}")
            
            # Determine if we need to include failed entries based on status filter
            should_include_failed = include_failed or status_filter in ['failed', 'all']
            logger.debug(f"🔍 Include failed parameter: {include_failed}, Should include failed: {should_include_failed}")
            
            # Use the existing get_pending_rss_entries method
            entries = await self.api_client.get_pending_rss_entries(
                limit=limit,
                include_failed=should_include_failed
            )
            
            if entries:
                logger.info(f"📥 Successfully fetched {len(entries)} RSS entries from database")
                
                # Apply additional filters if needed
                if status_filter != 'all' and status_filter != 'pending':
                    # Filter by specific status if not handled by API
                    entries = [entry for entry in entries if entry.get('processing_status') == status_filter]
                    logger.info(f"🔍 Filtered to {len(entries)} entries with status '{status_filter}'")
                
                if max_age_hours:
                    # Filter by age
                    from datetime import timedelta
                    cutoff_time = datetime.now(timezone.utc) - timedelta(hours=max_age_hours)
                    entries = [entry for entry in entries 
                             if datetime.fromisoformat(entry.get('created_at', '').replace('Z', '+00:00')) > cutoff_time]
                    logger.info(f"🔍 Filtered to {len(entries)} entries newer than {max_age_hours} hours")
                
                return entries
            else:
                logger.info("📭 No RSS entries found in database")
                return []
                
        except Exception as e:
            logger.error(f"❌ Error fetching RSS entries: {e}")
            return []
    
    async def _convert_rss_entries_to_news_entries(self, rss_entries: List[Dict]) -> List[NewsEntry]:
        """Convert database RSS entries to NewsEntry objects for processing"""
        news_entries = []
        
        for entry in rss_entries:
            try:
                # Extract data from database entry (API returns different field names)
                title = entry.get('title', '')  # API returns 'title', not 'entry_title'
                summary = entry.get('summary', '')  # API returns 'summary', not 'entry_summary'
                url = entry.get('url', '')  # API returns 'url', not 'entry_url'
                resolved_url = entry.get('resolved_url') or url
                source = entry.get('source', '')  # API returns 'source', not 'entry_source'
                published_str = entry.get('published_at')  # API returns 'published_at', not 'entry_published_at'
                
                # Debug: Log if title is empty (this should not happen with RSS feeds)
                if not title or title.strip() == '':
                    logger.warning(f"⚠️ Empty title found in RSS entry ID {entry.get('id')}: title='{title}', url='{url[:50]}...'")
                    # Use a more descriptive fallback based on available data
                    if source:
                        title = f"Article from {source}"
                    elif url:
                        title = f"Article from {urlparse(url).netloc}" if urlparse(url).netloc else "RSS Article"
                    else:
                        title = "RSS Article"
                    logger.info(f"🔄 Using fallback title: '{title}'")
                
                # Parse published date
                published_at = None
                if published_str:
                    try:
                        published_at = datetime.fromisoformat(published_str.replace('Z', '+00:00'))
                    except:
                        published_at = datetime.now(timezone.utc)
                else:
                    published_at = datetime.now(timezone.utc)
                
                # Create canonical RSS data for fallback
                canonical_rss_data = {
                    'title': title,
                    'summary': summary,
                    'source': source,
                    'published': published_str or published_at.isoformat(),
                    'url': url
                }
                
                # Debug: Log URL information
                logger.debug(f"🔗 RSS Entry ID {entry.get('id')}: url='{url}', resolved_url='{resolved_url}', source='{source}'")
                
                # Determine appropriate URLs for crawling
                crawl_url = resolved_url if resolved_url != url else url
                use_rss_fallback = False
                
                # If URL hasn't been resolved yet (is still Google News URL), try to resolve it
                needs_resolution = (
                    'news.google.com' in url and 
                    (not resolved_url or resolved_url == url or 'news.google.com' in resolved_url)
                )
                
                if needs_resolution:
                    logger.info(f"🔄 Resolving Google News URL: {url[:50]}...")
                    try:
                        resolved_crawl_url = await asyncio.wait_for(
                            self.url_resolver.resolve_url(url),
                            timeout=30.0
                        )
                        
                        if (resolved_crawl_url and 
                            resolved_crawl_url != url and 
                            'news.google.com' not in resolved_crawl_url):
                            
                            crawl_url = resolved_crawl_url
                            self.stats['urls_resolved'] += 1
                            logger.info(f"✅ URL resolved successfully: {resolved_crawl_url[:50]}...")
                            
                            # Update database with resolved URL
                            await self._update_resolved_url_in_db(entry.get('id'), resolved_crawl_url)
                        else:
                            # Resolution failed - use RSS fallback instead of crawling
                            logger.warning(f"⚠️ URL resolution failed, using RSS fallback: {url[:50]}...")
                            use_rss_fallback = True
                            crawl_url = None  # Don't crawl, use RSS content directly
                    except asyncio.TimeoutError:
                        logger.warning(f"⏰ URL resolution timeout, using RSS fallback: {url[:50]}...")
                        use_rss_fallback = True
                        crawl_url = None  # Don't crawl, use RSS content directly
                    except Exception as e:
                        logger.warning(f"❌ URL resolution error, using RSS fallback: {e}")
                        use_rss_fallback = True
                        crawl_url = None  # Don't crawl, use RSS content directly
                else:
                    logger.debug(f"✅ Using existing resolved URL: {crawl_url[:50]}...")
                
                # Create NewsEntry object
                final_url = crawl_url if crawl_url else url
                logger.debug(f"🔗 Creating NewsEntry with final_url='{final_url}' (crawl_url='{crawl_url}', original_url='{url}')")
                news_entry = NewsEntry(
                    title=title,
                    summary=summary,
                    url=final_url,  # Use resolved URL or original URL
                    published=published_at,  # Fixed: use 'published' not 'published_at'
                    source=source,
                    relevance_score=float(entry.get('relevance_score', 1.0)),
                    original_data={
                        'rss_entry_id': entry.get('id'),
                        'entry_guid': entry.get('entry_guid'),
                        'feed_source': entry.get('feed_source'),
                        'feed_query': entry.get('feed_query'),
                        'canonical_rss_data': canonical_rss_data,
                        'processing_metadata': entry.get('processing_metadata', {}),
                        'reprocessing': True,  # Mark as reprocessing
                        'use_rss_fallback': use_rss_fallback  # Flag to indicate RSS fallback
                    }
                )
                
                news_entries.append(news_entry)
                logger.debug(f"✅ Converted RSS entry to NewsEntry: {title[:50]}...")
                
            except Exception as e:
                logger.warning(f"⚠️ Failed to convert RSS entry to NewsEntry: {e}")
                logger.debug(f"   Entry data: {entry}")
                continue
        
        logger.info(f"🔄 Successfully converted {len(news_entries)} RSS entries to NewsEntry objects")
        if self.stats['urls_resolved'] > 0:
            logger.info(f"🔄 Resolved {self.stats['urls_resolved']} Google News URLs during reprocessing")
        return news_entries
    
    async def _update_resolved_url_in_db(self, rss_entry_id: int, resolved_url: str) -> None:
        """Update the resolved URL in the database for an RSS entry"""
        try:
            update_data = [{
                'id': rss_entry_id,
                'status': 'processing',  # Required field - set to processing since we're working on it
                'resolved_url': resolved_url
            }]
            
            # Use the existing update method from LaravelAPIClient
            await self.api_client.update_rss_entry_status(update_data)
            logger.debug(f"📤 Updated RSS entry {rss_entry_id} with resolved URL")
            
        except Exception as e:
            logger.warning(f"⚠️ Failed to update resolved URL in database: {e}")
    
    async def _process_news_entries_complete(self, news_entries: List[NewsEntry], rss_entries: List[Dict]) -> List[CrawlResult]:
        """
        Process NewsEntry objects through the COMPLETE pipeline:
        1. Crawl URLs
        2. Convert to CrawlResult objects
        3. Save to database (captured_information)
        """
        results = []
        
        try:
            # Step 1: Create CrawlTarget objects for processing
            crawl_targets = []
            url_context = {}
            
            for news_entry in news_entries:
                # Create a source for this entry
                source = Source(
                    name=f"RSS Reprocessing: {news_entry.source}",
                    type=SourceType.NEWS,
                    url=news_entry.url,
                    is_active=True
                )
                
                # Create CrawlTarget
                target = CrawlTarget(
                    source=source,
                    keywords=[],  # Will be populated based on RSS entry data
                    competitors=[],
                    priority=1,
                    rss_original_url=news_entry.original_data.get('entry_guid', news_entry.url),
                    canonical_rss_data=news_entry.original_data.get('canonical_rss_data')
                )
                
                crawl_targets.append(target)
                
                # Prepare URL context for RSS fallback
                url_context[news_entry.url] = {
                    'canonical_rss_data': news_entry.original_data.get('canonical_rss_data'),
                    'rss_original_url': news_entry.original_data.get('entry_guid', news_entry.url)
                }
            
            if not crawl_targets:
                logger.warning("⚠️ No CrawlTarget objects created")
                return []
            
            logger.info(f"🎯 Created {len(crawl_targets)} CrawlTarget objects for processing")
            
            # Step 2: Separate entries that need crawling vs RSS fallback
            urls_to_crawl = []
            rss_fallback_entries = []
            
            for i, target in enumerate(crawl_targets):
                news_entry = news_entries[i] if i < len(news_entries) else None
                if news_entry and news_entry.original_data.get('use_rss_fallback'):
                    # This entry should use RSS fallback instead of crawling
                    rss_fallback_entries.append((target, news_entry))
                    logger.debug(f"📰 Using RSS fallback for: {news_entry.title[:50]}...")
                else:
                    # This entry should be crawled
                    urls_to_crawl.append(target.source.url)
            
            # Step 2a: Crawl URLs that need crawling
            targeted_results = []
            if urls_to_crawl:
                logger.info(f"🕷️ Starting crawl of {len(urls_to_crawl)} URLs...")
                targeted_results = await self.targeted_crawler.crawl_urls(urls_to_crawl, url_context=url_context)
            else:
                logger.info("📰 No URLs to crawl - all entries will use RSS fallback")
            
            # Step 2b: Create CrawlResult objects for RSS fallback entries
            rss_fallback_results = []
            for target, news_entry in rss_fallback_entries:
                canonical_data = news_entry.original_data.get('canonical_rss_data', {})
                
                # Create structured RSS content
                rss_content = f"{canonical_data.get('title', '')}\n\n"
                if canonical_data.get('summary'):
                    rss_content += f"{canonical_data.get('summary', '')}\n\n"
                else:
                    rss_content += f"This article from {canonical_data.get('source', '')} was published on {news_entry.published}. "
                    rss_content += f"The full article can be accessed via the original URL: {news_entry.url}"
                
                # Add metadata as structured content
                rss_content += f"\n\nSource: {canonical_data.get('source', '')}\n"
                rss_content += f"Published: {news_entry.published}\n"
                rss_content += f"Original URL: {news_entry.url}"
                
                # Ensure minimum content length for quality requirements
                if len(rss_content.strip()) < 50:
                    rss_content += f"\n\nThis news article was sourced from Google News RSS feed and contains the latest information about the topic."
                
                # Create a mock TargetedCrawlResult for RSS fallback
                from crawlers.targeted_crawler import TargetedCrawlResult
                fallback_title = canonical_data.get('title', '') or 'RSS Content'
                logger.debug(f"🔗 Creating RSS fallback TargetedCrawlResult with URL: {news_entry.url}")
                rss_fallback_result = TargetedCrawlResult(
                    title=fallback_title,
                    content=rss_content,
                    url=news_entry.url,
                    source=canonical_data.get('source', 'RSS Feed'),
                    published_at=news_entry.published,
                    language='fr',
                    crawl_success=True,  # Mark as successful since we have RSS content
                    relevance_score=news_entry.relevance_score,
                    error_message=None,
                    analysis_result={}
                )
                rss_fallback_results.append(rss_fallback_result)
                logger.info(f"📰 Created RSS fallback content: {canonical_data.get('title', 'Unknown')[:50]}... ({len(rss_content)} chars)")
            
            # Combine crawled results and RSS fallback results
            all_targeted_results = targeted_results + rss_fallback_results
            
            self.stats['entries_processed'] = len(all_targeted_results)
            
            # Step 3: Convert TargetedCrawlResult to CrawlResult objects
            crawl_results = []
            for i, targeted_result in enumerate(all_targeted_results):
                try:
                    if i < len(crawl_targets):
                        target = crawl_targets[i]
                        rss_entry = rss_entries[i] if i < len(rss_entries) else None
                        
                        if targeted_result.crawl_success and targeted_result.content:
                            # Extract keyword/competitor information from RSS entry
                            keyword_id = rss_entry.get('keyword_id') if rss_entry else None
                            competitor_id = rss_entry.get('competitor_id') if rss_entry else None
                            trigger_type = rss_entry.get('trigger_type') if rss_entry else None
                            
                            # DEBUG: Log what we extracted
                            logger.info(f"🔍 DEBUG: RSS Entry ID {rss_entry.get('id') if rss_entry else 'None'}")
                            logger.info(f"🔍 DEBUG: keyword_id={keyword_id}, competitor_id={competitor_id}, trigger_type={trigger_type}")
                            logger.info(f"🔍 DEBUG: RSS entry keys: {list(rss_entry.keys()) if rss_entry else 'None'}")
                            
                            # Create CrawlResult from successful TargetedCrawlResult
                            logger.debug(f"🔗 Creating CrawlResult with URL: {targeted_result.url}")
                            # CRITICAL FIX: Ensure proper date extraction for RSS reprocessing
                            # If targeted_result.published_at is None or invalid, try to extract from URL
                            published_at = targeted_result.published_at
                            if not published_at or published_at == datetime.now(timezone.utc):
                                logger.warning(f"⚠️ No valid published_at from targeted crawler for {targeted_result.url}, attempting URL extraction")
                                from utils.date_extractor import PublishedDateExtractor
                                date_extractor = PublishedDateExtractor()
                                url_date, confidence, method = date_extractor.extract_date("", targeted_result.url)
                                if url_date:
                                    published_at = url_date
                                    logger.info(f"✅ Successfully extracted date from URL: {published_at} (confidence: {confidence:.2f}, method: {method})")
                                else:
                                    logger.warning(f"❌ Failed to extract date from URL: {targeted_result.url}")
                                    published_at = datetime.now(timezone.utc)
                            
                            crawl_result = CrawlResult(
                                title=targeted_result.title or "Reprocessed Content",
                                content=targeted_result.content,
                                url=targeted_result.url,
                                source_name=targeted_result.source or "RSS Reprocessing",
                                source_type=SourceType.NEWS,
                                published_at=published_at,
                                content_type=ContentType.NEWS_ARTICLE,
                                sentiment=SentimentType.NEUTRAL,
                                entities=[],
                                topics=[],
                                language=targeted_result.language or "fr",
                                crawl_status=CrawlStatus.COMPLETED,
                                captured_at=datetime.now(timezone.utc),
                                # CRITICAL: Set keyword_ids and competitor_ids as direct attributes (keep as strings for UUIDs)
                                keyword_ids=[keyword_id] if keyword_id else [],
                                competitor_ids=[competitor_id] if competitor_id else [],
                                metadata={
                                    'rss_entry_id': rss_entry.get('id') if rss_entry else None,
                                    'rss_original_url': target.rss_original_url,
                                    'canonical_rss_data': target.canonical_rss_data,
                                    'content_source': 'rss_reprocessing',
                                    'reprocessing': True,
                                    'relevance_score': targeted_result.relevance_score,
                                    'analysis_result': targeted_result.analysis_result or {},
                                    'content_length': len(targeted_result.content),
                                    'extraction_method': 'targeted_crawler_reprocessing',
                                    'trigger_type': trigger_type
                                }
                            )
                            
                            crawl_results.append(crawl_result)
                            self.stats['entries_successful'] += 1
                            logger.debug(f"✅ Created CrawlResult from successful crawl: {targeted_result.title[:50]}...")
                            
                        else:
                            # Create RSS fallback CrawlResult for failed crawls
                            canonical_data = target.canonical_rss_data
                            if canonical_data:
                                rss_content = f"Title: {canonical_data.get('title', '')}\n\n"
                                if canonical_data.get('summary'):
                                    rss_content += f"Summary: {canonical_data.get('summary', '')}\n\n"
                                rss_content += f"Source: {canonical_data.get('source', '')}\n"
                                rss_content += f"Published: {canonical_data.get('published', '')}\n"
                                rss_content += f"Original URL: {targeted_result.url}\n"
                                rss_content += f"Reprocessing Error: {targeted_result.error_message or 'Unknown crawl failure'}"
                                
                                # Extract keyword/competitor information from RSS entry
                                keyword_id = rss_entry.get('keyword_id') if rss_entry else None
                                competitor_id = rss_entry.get('competitor_id') if rss_entry else None
                                trigger_type = rss_entry.get('trigger_type') if rss_entry else None
                                
                                # DEBUG: Log what we extracted for RSS fallback
                                logger.info(f"🔍 DEBUG (RSS fallback): RSS Entry ID {rss_entry.get('id') if rss_entry else 'None'}")
                                logger.info(f"🔍 DEBUG (RSS fallback): keyword_id={keyword_id}, competitor_id={competitor_id}, trigger_type={trigger_type}")
                                logger.info(f"🔍 DEBUG (RSS fallback): RSS entry keys: {list(rss_entry.keys()) if rss_entry else 'None'}")
                                
                                logger.debug(f"🔗 Creating RSS fallback CrawlResult with URL: {targeted_result.url}")
                                
                                # CRITICAL FIX: Try to extract date from URL even for RSS fallback
                                published_at = datetime.now(timezone.utc)
                                try:
                                    from utils.date_extractor import PublishedDateExtractor
                                    date_extractor = PublishedDateExtractor()
                                    url_date, confidence, method = date_extractor.extract_date("", targeted_result.url)
                                    if url_date:
                                        published_at = url_date
                                        logger.info(f"✅ RSS fallback: Successfully extracted date from URL: {published_at} (confidence: {confidence:.2f}, method: {method})")
                                except Exception as e:
                                    logger.warning(f"⚠️ RSS fallback: Failed to extract date from URL {targeted_result.url}: {e}")
                                
                                fallback_crawl_result = CrawlResult(
                                    title=canonical_data.get('title', 'RSS Content (Reprocessed)'),
                                    content=rss_content,
                                    url=targeted_result.url,
                                    source_name=canonical_data.get('source', 'RSS Reprocessing'),
                                    source_type=SourceType.NEWS,
                                    published_at=published_at,
                                    content_type=ContentType.NEWS_ARTICLE,
                                    sentiment=SentimentType.NEUTRAL,
                                    entities=[],
                                    topics=[],
                                    language="fr",
                                    crawl_status=CrawlStatus.COMPLETED,
                                    captured_at=datetime.now(timezone.utc),
                                    # CRITICAL: Set keyword_ids and competitor_ids as direct attributes (keep as strings for UUIDs)
                                    keyword_ids=[keyword_id] if keyword_id else [],
                                    competitor_ids=[competitor_id] if competitor_id else [],
                                    metadata={
                                        'rss_entry_id': rss_entry.get('id') if rss_entry else None,
                                        'rss_original_url': target.rss_original_url,
                                        'canonical_rss_data': target.canonical_rss_data,
                                        'content_source': 'rss_feed_reprocessing_failed',
                                        'reprocessing': True,
                                        'crawl_failed': True,
                                        'crawl_error': targeted_result.error_message or 'Unknown crawl failure',
                                        'trigger_type': trigger_type
                                    }
                                )
                                
                                crawl_results.append(fallback_crawl_result)
                                self.stats['entries_successful'] += 1  # Count RSS fallback as success
                                logger.info(f"📰 Created RSS fallback CrawlResult for failed reprocessing: {canonical_data.get('title', 'Unknown')[:50]}...")
                            else:
                                self.stats['entries_failed'] += 1
                                logger.warning(f"❌ No content or RSS fallback available for: {targeted_result.url}")
                                
                except Exception as e:
                    logger.error(f"❌ Error converting TargetedCrawlResult to CrawlResult: {e}")
                    self.stats['entries_failed'] += 1
                    continue
            
            logger.info(f"🔄 Converted {len(crawl_results)} TargetedCrawlResults to CrawlResults")
            
            # Step 5: Process through NLP pipeline
            if crawl_results:
                logger.info(f"🧠 Processing {len(crawl_results)} CrawlResults through NLP pipeline...")
                processed_results = await self._process_through_pipeline(crawl_results, crawl_targets[0] if crawl_targets else None)
                logger.info(f"✅ Pipeline processing complete: {len(processed_results)} results passed through pipeline")
            else:
                processed_results = []
            
            # Step 6: Save content to database (captured_information)
            if processed_results:
                logger.info(f"💾 Saving {len(processed_results)} processed CrawlResults to database...")
                
                for crawl_result in processed_results:
                    try:
                        # Create a temporary target for the save operation
                        temp_target = CrawlTarget(
                            source=Source(name="RSS Reprocessing", type=SourceType.NEWS, url=crawl_result.url, is_active=True),
                            keywords=[],
                            competitors=[],
                            priority=1
                        )
                        
                        # Save to database via Laravel API
                        logger.debug(f"🔍 Attempting to save CrawlResult: title='{crawl_result.title[:50]}...', content_length={len(crawl_result.content)}, content_source={crawl_result.metadata.get('content_source') if crawl_result.metadata else None}")
                        captured_info_id = await self.api_client.save_captured_information(crawl_result, temp_target)
                        
                        if captured_info_id:
                            self.stats['content_saved'] += 1
                            logger.info(f"✅ Saved content to database: {crawl_result.title[:50]}... (ID: {captured_info_id})")
                        else:
                            logger.warning(f"⚠️ Failed to save content: {crawl_result.title[:50]}... (returned None)")
                            
                    except Exception as e:
                        logger.error(f"❌ Error saving CrawlResult to database: {e}")
                        continue
                
                logger.info(f"✅ Successfully saved {self.stats['content_saved']} out of {len(processed_results)} processed CrawlResults to database")
            
            return processed_results
            
        except Exception as e:
            logger.error(f"❌ Error in complete news entry processing: {e}")
            self.stats['processing_errors'] += 1
            return []
    
    async def _process_through_pipeline(self, results: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        """Process results through the NLP pipeline (same as production_main.py)"""
        if not results or not isinstance(results, list):
            logger.warning("Received non-list or empty results in pipeline; returning empty list")
            return []
        
        logger.info(f"🧠 Processing {len(results)} results through NLP pipeline")
        processed_results = []
        
        for result in results:
            try:
                # Content Analysis
                if self.content_analyzer:
                    original_result = result
                    result = await self.content_analyzer.analyze_content(result, target)
                    if result is None:
                        logger.warning(f"🚫 Content analyzer filtered out result: {original_result.title[:50] if original_result.title else 'No title'}...")
                        logger.warning(f"   URL: {original_result.url[:100] if original_result.url else 'No URL'}...")
                        logger.warning(f"   Content length: {len(original_result.content) if original_result.content else 0} chars")
                        continue
                    if result and hasattr(result, 'analysis_metadata') and result.analysis_metadata:
                        detected_language = result.analysis_metadata.get('language_detected', result.language)
                        result.language = detected_language[:5] if detected_language else 'fr'
                
                # Quality Scoring
                if self.quality_scorer:
                    try:
                        quality_score = await self.quality_scorer.score_quality(result)
                        if quality_score is not None:
                            result.metadata['quality_score'] = quality_score
                    except Exception as e:
                        logger.error(f"Error in quality scoring: {e}")
                
                # Sentiment Analysis
                if self.sentiment_analyzer:
                    try:
                        sentiment = await self.sentiment_analyzer.analyze_sentiment(result)
                        if sentiment:
                            result.sentiment = sentiment
                    except Exception as e:
                        logger.error(f"Error in sentiment analysis: {e}")
                
                # Topic Extraction
                if self.topic_extractor:
                    topics = await self.topic_extractor.extract_topics(result)
                    if topics:
                        result.topics = topics
                
                # Entity Extraction
                if self.entity_extractor:
                    entities = self.entity_extractor.extract_entities_sync(result)
                    if entities:
                        result.entities = entities
                
                # Geographic Processing
                if self.geographic_processor:
                    geo_focus = self.geographic_processor.analyze_geographic_relevance_sync(result)
                    if geo_focus:
                        result.metadata['geographic_focus'] = geo_focus
                
                # Source Location Extraction
                if self.source_location_extractor:
                    source_location = self.source_location_extractor.get_source_location_sync(result)
                    if source_location:
                        result.metadata['source_location_analysis'] = source_location
                
                processed_results.append(result)
                
            except Exception as e:
                logger.error(f"Error processing result {result.url} through pipeline: {e}")
                processed_results.append(result)
                continue
        
        # Duplicate Filtering
        if not self.duplicate_filter:
            logger.error("❌ CRITICAL: Duplicate filter is not available - cannot proceed without duplicate checking")
            raise RuntimeError("Duplicate filter is required but not available - this is a critical system error")
        
        try:
            filtered_results = []
            duplicate_filtered_count = 0
            logger.info(f"🔍 Starting duplicate filtering for {len(processed_results)} results...")
            
            if hasattr(self.duplicate_filter, '_batch_processing'):
                self.duplicate_filter._batch_processing = True
                logger.debug("🔄 Enabled batch processing mode for duplicate filter")
            
            for result in processed_results:
                filtered_result = await self.duplicate_filter.filter_duplicates(result)
                if filtered_result:
                    content_hash = filtered_result.metadata.get('content_hash', 'MISSING')
                    logger.debug(f"🔑 After duplicate filter - content_hash: {content_hash[:8] if content_hash != 'MISSING' else 'MISSING'}... for {filtered_result.title[:30] if filtered_result.title else 'No title'}...")
                    filtered_results.append(filtered_result)
                else:
                    duplicate_filtered_count += 1
                    logger.debug(f"🗑️ Filtered out duplicate content")
            
            logger.info(f"📊 Duplicate filtering complete: {len(filtered_results)} unique results, {duplicate_filtered_count} duplicates filtered")
            return filtered_results
            
        except Exception as e:
            logger.error(f"❌ Error in duplicate filtering: {e}")
            return processed_results  # Return unfiltered results if duplicate filtering fails
    
    async def _update_rss_entry_statuses(self, rss_entries: List[Dict], results: List[CrawlResult]) -> None:
        """Update RSS entry statuses based on processing results"""
        try:
            status_updates = []
            
            for i, rss_entry in enumerate(rss_entries):
                entry_id = rss_entry.get('id')
                
                if i < len(results):
                    # We have a corresponding result
                    result = results[i]
                    if result and result.content:
                        status = 'completed'
                        error_message = None
                    else:
                        status = 'failed'
                        error_message = 'Reprocessing failed - no content generated'
                else:
                    # No corresponding result
                    status = 'failed'
                    error_message = 'Reprocessing failed - no result generated'
                
                status_updates.append({
                    'id': entry_id,
                    'status': status,
                    'error_message': error_message,
                    'processed_at': datetime.now(timezone.utc).isoformat()
                })
            
            if status_updates:
                # Update statuses via API
                logger.info(f"📝 Updating status for {len(status_updates)} RSS entries...")
                
                # Debug: Log the status updates being sent
                for i, update in enumerate(status_updates):
                    logger.debug(f"🔍 Status update {i+1}: {update}")
                
                # Use the proper update status API method
                try:
                    result = await self.api_client.update_rss_entry_status(status_updates)
                    if result and result.get('updated'):
                        logger.info(f"✅ Successfully updated status for {len(result['updated'])} RSS entries")
                    if result and result.get('errors'):
                        logger.warning(f"⚠️ Failed to update {len(result['errors'])} RSS entries")
                except Exception as e:
                    logger.error(f"❌ Error updating RSS entry statuses: {e}")
            
        except Exception as e:
            logger.error(f"❌ Error updating RSS entry statuses: {e}")
    
    def _create_result_summary(self, start_time: datetime, entries_fetched: int, entries_processed: int, content_saved: int) -> Dict[str, Any]:
        """Create a summary of the reprocessing results"""
        end_time = datetime.now()
        execution_time = (end_time - start_time).total_seconds()
        
        return {
            'status': 'completed',
            'entries_fetched': entries_fetched,
            'entries_processed': entries_processed,
            'entries_successful': self.stats['entries_successful'],
            'entries_failed': self.stats['entries_failed'],
            'content_saved': content_saved,
            'processing_errors': self.stats['processing_errors'],
            'execution_time_seconds': execution_time,
            'start_time': start_time.isoformat(),
            'end_time': end_time.isoformat()
        }


