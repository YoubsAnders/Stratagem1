#!/usr/bin/env python3
"""
StratagemAI Crawler v3.1 MVP
Simplified crawler for end-to-end functionality without ML and RabbitMQ
"""

import asyncio
import logging
import argparse
from datetime import datetime
from typing import List, Dict, Any, Optional
from core.config import Config
from core.models import (
    Source, Keyword, Competitor, CrawlTarget, CrawlResult,
    SourceType, CrawlPriority, ContentType, SentimentType
)
from core.queue_manager import QueueManager
from integrations.laravel_client import LaravelAPIClient
from integrations.nlp_constants_api import NLPConstantsAPI
from utils.anti_ban import AntiBanManager
from utils.logging_config import setup_logging
from crawlers import create_crawler
# SmartAnalysisPipeline removed during processor cleanup

# Setup logging
setup_logging()
logger = logging.getLogger(__name__)


class StratagemCrawlerV31:
    """Main crawler orchestrator for v3.1 MVP"""
    
    def __init__(self, config_path: str = "config.yaml", mode: str = 'both', use_nlp_api: bool = False):
        # Try Laravel API first, fallback to YAML if needed
        try:
            self.config = Config.from_laravel_api_sync()
            logger.info("Configuration loaded from Laravel API")
        except Exception as e:
            logger.warning(f"Failed to load config from Laravel API: {e}. Falling back to YAML.")
            self.config = Config.from_yaml(config_path)
        self.config.validate()
        self.mode = mode  # 'keywords', 'competitors', 'both'
        self.use_nlp_api = use_nlp_api
        
        # Initialize components
        self.api_client = LaravelAPIClient(self.config.laravel_api)
        self.anti_ban_manager = AntiBanManager(self.config.anti_ban.__dict__)
        self.queue_manager = QueueManager()
        
        # Initialize NLP constants API client if enabled
        self.nlp_api_client = None
        if self.use_nlp_api:
            self.nlp_api_client = NLPConstantsAPI(
                base_url=self.config.laravel_api.base_url,
                api_token=self.config.laravel_api.bearer_token
            )
            logger.info("✅ NLP Constants API client initialized")
        else:
            logger.info("✅ Using local JSON NLP constants")
        
        self.analysis_pipeline = SmartAnalysisPipeline(
            self.config, 
            api_client=self.nlp_api_client, 
            use_api=self.use_nlp_api
        )
        
        # Track statistics
        self.stats = {
            'keywords_processed': 0,
            'competitors_processed': 0,
            'crawl_targets_created': 0,
            'results_captured': 0,
            'errors': 0
        }
        
        # Global deduplication tracking (URL + title combinations)
        self.seen_urls = set()
    
    async def __aenter__(self):
        # Initialize API client session
        await self.api_client.__aenter__()
        return self
    
    async def __aexit__(self, exc_type, exc_val, exc_tb):
        await self.cleanup()
    
    async def cleanup(self):
        """Cleanup resources"""
        logger.info("Cleaning up crawler resources...")
        # Close API client session
        await self.api_client.__aexit__(None, None, None)
    
    async def fetch_data_from_api(self) -> tuple[List[Keyword], List[Competitor]]:
        """Fetch keywords and competitors from Laravel API"""
        try:
            logger.info("Fetching data from Laravel API...")
            
            # Fetch keywords and competitors (sources come with them)
            keywords = await self.api_client.get_keywords()
            competitors = await self.api_client.get_competitors()
            
            logger.info(f"Fetched {len(keywords)} keywords and {len(competitors)} competitors")
            
            # Log sources found
            keyword_sources = set()
            competitor_sources = set()
            
            for keyword in keywords:
                if hasattr(keyword, 'sources') and keyword.sources:
                    keyword_sources.update([s.name for s in keyword.sources])
                if hasattr(keyword, 'category') and keyword.category and hasattr(keyword.category, 'sources'):
                    keyword_sources.update([s.name for s in keyword.category.sources])
            
            for competitor in competitors:
                if hasattr(competitor, 'sources') and competitor.sources:
                    competitor_sources.update([s.name for s in competitor.sources])
                if hasattr(competitor, 'category') and competitor.category and hasattr(competitor.category, 'sources'):
                    competitor_sources.update([s.name for s in competitor.category.sources])
            
            logger.info(f"Sources from keywords: {list(keyword_sources)}")
            logger.info(f"Sources from competitors: {list(competitor_sources)}")
            
            return keywords, competitors
            
        except Exception as e:
            logger.error(f"Failed to fetch data from API: {e}")
            raise
    
    def get_sources_for_item(self, item: Keyword | Competitor) -> List[Source]:
        """Extract sources from a keyword or competitor (direct or via category)"""
        sources = []
        
        # Direct sources
        if hasattr(item, 'sources') and item.sources:
            sources.extend(item.sources)
        
        # Sources via category
        if hasattr(item, 'category') and item.category and hasattr(item.category, 'sources'):
            sources.extend(item.category.sources)
        
        return sources
    
    def _has_competitor_social_handles(self, competitor: Competitor) -> bool:
        """Check if competitor has social media handles."""
        if not hasattr(competitor, 'social_media_handles') or not competitor.social_media_handles:
            return False
        
        social_handles = competitor.social_media_handles
        if not isinstance(social_handles, list) or not social_handles:
            return False
        
        # Check if any handles contain social media platform URLs
        for handle in social_handles:
            if isinstance(handle, str):
                handle_lower = handle.lower()
                if any(platform in handle_lower for platform in ['twitter.com', 'x.com', 'facebook.com', 'linkedin.com', 'instagram.com']):
                    return True
        
        return False
    
    def _create_competitor_social_media_targets(self, competitor: Competitor) -> List[CrawlTarget]:
        """Create additional crawl targets for competitor social media crawling."""
        social_media_targets = []
        
        # Create a special source for competitor social media crawling
        social_media_source = Source(
            id=f"social_media_{competitor.id}",
            name=f"{competitor.name} Social Media",
            base_url="https://social-media-platforms.com",  # Placeholder URL
            type=SourceType.COMPETITOR_SOCIAL,
            is_active=True
        )
        
        # Add competitor data to the source
        social_media_source.competitor_data = {
            'id': competitor.id,
            'name': competitor.name,
            'social_media_handles': competitor.social_media_handles
        }
        
        target = CrawlTarget(
            source=social_media_source,
            keywords=[],
            competitors=[competitor],
            priority=competitor.crawl_priority if hasattr(competitor, 'crawl_priority') else CrawlPriority.MEDIUM
        )
        social_media_targets.append(target)
        
        logger.debug(f"Created social media target for competitor '{competitor.name}'")
        return social_media_targets
    
    async def create_crawl_targets(self, keywords: List[Keyword], competitors: List[Competitor]) -> List[CrawlTarget]:
        """Create CrawlTarget objects from keywords and competitors with their sources"""
        crawl_targets = []
        
        # Create targets for keywords
        for keyword in keywords:
            sources = self.get_sources_for_item(keyword)
            
            if not sources:
                logger.warning(f"Keyword '{keyword.phrase}' has no sources, skipping")
                continue
            
            for source in sources:
                if not source.is_active:
                    logger.debug(f"Skipping inactive source '{source.name}' for keyword '{keyword.phrase}'")
                    continue
                
                target = CrawlTarget(
                    source=source,
                    keywords=[keyword],
                    competitors=[],
                    priority=keyword.crawl_priority if hasattr(keyword, 'crawl_priority') else CrawlPriority.MEDIUM
                )
                crawl_targets.append(target)
                logger.debug(f"Created target for keyword '{keyword.phrase}' with source '{source.name}'")
        
        # Create targets for competitors
        for competitor in competitors:
            sources = self.get_sources_for_item(competitor)
            
            if not sources:
                logger.warning(f"Competitor '{competitor.name}' has no sources, skipping")
                continue
            
            for source in sources:
                if not source.is_active:
                    logger.debug(f"Skipping inactive source '{source.name}' for competitor '{competitor.name}'")
                    continue
                
                target = CrawlTarget(
                    source=source,
                    keywords=[],
                    competitors=[competitor],
                    priority=competitor.crawl_priority if hasattr(competitor, 'crawl_priority') else CrawlPriority.MEDIUM
                )
                crawl_targets.append(target)
                logger.debug(f"Created target for competitor '{competitor.name}' with source '{source.name}'")
                
                # Check if competitor has social media handles and create additional targets
                if self._has_competitor_social_handles(competitor):
                    logger.info(f"🎯 Competitor '{competitor.name}' has social media handles - creating additional crawl targets")
                    social_media_targets = self._create_competitor_social_media_targets(competitor)
                    crawl_targets.extend(social_media_targets)
        
        logger.info(f"Created {len(crawl_targets)} crawl targets")
        return crawl_targets
    
    async def process_crawl_target(self, target: CrawlTarget) -> List[CrawlResult]:
        """Process a single crawl target"""
        try:
            # Create appropriate crawler for the source type
            crawler = create_crawler(target.source.type, self.config, self.anti_ban_manager)
            
            if not crawler:
                logger.error(f"No crawler available for source type: {target.source.type}")
                return []
            
            # Extract keywords for crawling
            keywords_to_search = []
            if target.keywords:
                keywords_to_search = [kw.phrase for kw in target.keywords]  # Extract phrases as strings
            elif target.competitors:
                # For competitors, we might search for their name or key terms
                keywords_to_search = [comp.name for comp in target.competitors]
            
            # Extract keyword phrases for cleaner logging
            if target.keywords:
                keyword_phrases = [kw.phrase for kw in target.keywords]
                logger.info(f"Processing target: {target.source.name} ({target.source.type}) with keywords: {keyword_phrases}")
            elif target.competitors:
                competitor_names = [comp.name for comp in target.competitors]
                logger.info(f"Processing target: {target.source.name} ({target.source.type}) with competitors: {competitor_names}")
            else:
                logger.info(f"Processing target: {target.source.name} ({target.source.type})")
            
            # Perform the crawl
            async with crawler:
                # Check if crawler expects headers parameter (HybridCrawler)
                if hasattr(crawler, 'crawl') and crawler.crawl.__code__.co_argcount > 3:
                    # HybridCrawler expects (source, headers, keywords)
                    if self.anti_ban_manager:
                        headers, _ = await self.anti_ban_manager.prepare_request(target.source.base_url)
                    else:
                        headers = {}
                    results = await crawler.crawl(target.source, headers, keywords_to_search)
                else:
                    # BaseCrawler (WebCrawler, RSSCrawler, PlaywrightCrawler) expects (source, keywords)
                    results = await crawler.crawl(target.source, keywords_to_search)
            
            # Convert to CrawlResult objects
            crawl_results = []
            for result in results:
                crawl_result = CrawlResult(
                    title=result.title,
                    content=result.content,
                    url=result.url,
                    source_name=target.source.name,
                    source_type=target.source.type,
                    keyword_ids=[kw.id for kw in target.keywords] if target.keywords else [],
                    competitor_ids=[comp.id for comp in target.competitors] if target.competitors else [],
                    published_at=result.published_at,  # Copy the published_at field
                    sentiment=result.sentiment,
                    entities=result.entities,
                    topics=result.topics,
                    language=result.language,
                    metadata=result.metadata,
                    captured_at=datetime.now()
                )
                crawl_results.append(crawl_result)
            
            # Deduplicate results based on URL and title
            deduplicated_results = self.deduplicate_results(crawl_results)
            
            # Return deduplicated results - analysis will be done in analyze_results method
            analyzed_results = deduplicated_results
            
            # Save performance data after each crawl target (for hybrid crawler)
            if hasattr(crawler, 'selector') and hasattr(crawler.selector, 'save_performance_data'):
                crawler.selector.save_performance_data()
            
            logger.info(f"Crawl completed: {len(crawl_results)} results from {target.source.name} (deduplicated to {len(deduplicated_results)}, analyzed: {len(analyzed_results)})")
            return analyzed_results
            
        except Exception as e:
            logger.error(f"Error processing crawl target {target.source.name}: {e}")
            self.stats['errors'] += 1
            return []
    
    def deduplicate_results(self, results: List[CrawlResult]) -> List[CrawlResult]:
        """Remove duplicate results based on URL AND title combination (global deduplication)"""
        deduplicated = []
        
        for result in results:
            # Create a unique key combining URL and title
            url_title_key = f"{result.url}|{result.title}"
            
            # Skip if we've already seen this exact URL + title combination
            if url_title_key in self.seen_urls:
                logger.debug(f"Skipping global duplicate: {result.title} ({result.url})")
                continue
            
            # Add to global tracking
            self.seen_urls.add(url_title_key)
            deduplicated.append(result)
        
        return deduplicated

    async def save_results(self, results: List[CrawlResult], target: CrawlTarget = None) -> int:
        """Save crawl results to Laravel API"""
        try:
            if not results:
                return 0
            
            logger.info(f"💾 Saving {len(results)} results to Laravel API...")
            
            success_count = 0
            for result in results:
                try:
                    await self.api_client.save_captured_information(result, target)
                    success_count += 1
                except Exception as e:
                    logger.error(f"Failed to save result {result.url}: {e}")
                    self.stats['errors'] += 1
            
            logger.info(f"✅ Successfully saved {success_count}/{len(results)} results")
            self.stats['results_captured'] += success_count
            
            return success_count
            
        except Exception as e:
            logger.error(f"Failed to save results: {e}")
            return 0
    
    async def run(self, limit: Optional[int] = None):
        """Main crawler execution loop"""
        logger.info("Starting StratagemAI Crawler v3.1 MVP")
        
        try:
            # Fetch data from Laravel API
            keywords, competitors = await self.fetch_data_from_api()
            
            if not keywords and not competitors:
                logger.warning("No keywords or competitors found, exiting")
                return
            
            # Create crawl targets from keywords and competitors
            crawl_targets = await self.create_crawl_targets(keywords, competitors)
            
            if not crawl_targets:
                logger.warning("No crawl targets created, exiting")
                return
            
            # Process targets one by one with immediate analysis and saving
            total_results_saved = 0
            
            # Filter targets based on mode
            if self.mode == 'keywords':
                targets_to_process = [t for t in crawl_targets if t.keywords]
                logger.info(f"KEYWORDS MODE: Processing {len(targets_to_process)} keyword targets")
            elif self.mode == 'competitors':
                targets_to_process = [t for t in crawl_targets if t.competitors]
                logger.info(f"COMPETITORS MODE: Processing {len(targets_to_process)} competitor targets")
            else:  # 'both' mode - interleaved processing
                keyword_targets = [t for t in crawl_targets if t.keywords]
                competitor_targets = [t for t in crawl_targets if t.competitors]
                logger.info(f"BOTH MODE: Processing {len(keyword_targets)} keyword targets and {len(competitor_targets)} competitor targets")
                
                # Interleave targets to ensure both types are processed
                targets_to_process = []
                max_len = max(len(keyword_targets), len(competitor_targets))
                
                for i in range(max_len):
                    if i < len(keyword_targets):
                        targets_to_process.append(keyword_targets[i])
                    if i < len(competitor_targets):
                        targets_to_process.append(competitor_targets[i])
                
                logger.info(f"Interleaved processing order: {len(targets_to_process)} total targets")
            
            # Apply limit if specified
            if limit:
                original_count = len(targets_to_process)
                targets_to_process = targets_to_process[:limit]
                logger.info(f"📊 Applied limit: {len(targets_to_process)}/{original_count} targets will be processed")
            
            for i, target in enumerate(targets_to_process):
                try:
                    # Show target type and progress
                    target_type = "KEYWORD" if target.keywords else "COMPETITOR"
                    progress = f"[{i+1}/{len(targets_to_process)}]"
                    logger.info(f"🎯 {progress} Processing {target_type} target: {target.source.name}")
                    
                    if target.keywords:
                        keyword_phrases = [kw.phrase for kw in target.keywords]
                        logger.info(f"   Keywords: {keyword_phrases}")
                    if target.competitors:
                        competitor_names = [comp.name for comp in target.competitors]
                        logger.info(f"   Competitors: {competitor_names}")
                    
                    # Process single target
                    results = await self.process_crawl_target(target)
                    
                    if results:
                        logger.info(f"📊 Target {target.source.name}: Got {len(results)} raw results")
                        
                        # Analyze and process results
                        processed_results = await self.analyze_results(results, target)
                        
                        if processed_results:
                            logger.info(f"🧠 Target {target.source.name}: Processed to {len(processed_results)} results")
                            
                            # Save results immediately
                            saved_count = await self.save_results(processed_results, target)
                            total_results_saved += saved_count
                            
                            logger.info(f"💾 Target {target.source.name}: Saved {saved_count} results")
                        else:
                            logger.info(f"📭 Target {target.source.name}: No results after analysis")
                    else:
                        logger.info(f"📭 Target {target.source.name}: No raw results found")
                    
                    # Add delay between targets to avoid overwhelming
                    await asyncio.sleep(self.config.crawler.delay_between_requests)
                    
                except Exception as e:
                    logger.error(f"❌ Error processing target {target.source.name}: {e}")
                    self.stats['errors'] += 1
                    continue
            
            # Log final statistics
            logger.info("Crawler execution completed")
            logger.info(f"Statistics: {self.stats}")
            
            # Show target mix summary
            processed_keywords = sum(1 for t in targets_to_process if t.keywords)
            processed_competitors = sum(1 for t in targets_to_process if t.competitors)
            logger.info(f"Processed: {processed_keywords} keyword targets, {processed_competitors} competitor targets")
            logger.info(f"Total results saved: {total_results_saved}")
            
        except Exception as e:
            logger.error(f"Crawler execution failed: {e}")
            raise

    async def analyze_results(self, results: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        """Analyze crawl results using the smart analysis pipeline"""
        if not results:
            return []
        
        logger.info(f"🧠 Analyzing {len(results)} results for {target.source.name}")
        
        # Use the smart analysis pipeline
        filtered_results = await self.analysis_pipeline.analyze_results(results, target)
        
        logger.info(f"🧠 Analysis complete: {len(filtered_results)} results passed analysis")
        return filtered_results
    




def parse_arguments():
    """Parse command line arguments"""
    parser = argparse.ArgumentParser(
        description='StratagemAI Crawler v3.1 MVP - Intelligent web crawling and content analysis',
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog="""
🎯 CRAWLER MODES:
  keywords     - Process only keyword-based targets (fastest, good for testing)
  competitors  - Process only competitor-based targets (fast, good for monitoring)
  both         - Process both keywords and competitors (complete analysis)

📊 USAGE EXAMPLES:
  # Quick test with keywords only
  python3 main.py --mode=keywords --limit=10
  
  # Monitor competitors only
  python3 main.py --mode=competitors --limit=20
  
  # Full crawl (both keywords and competitors)
  python3 main.py --mode=both
  
  # Test with custom config
  python3 main.py --config=test_config.yaml --mode=keywords --limit=5
  
  # Dry run (check what would be processed)
  python3 main.py --dry-run --mode=both

🔧 ADVANCED OPTIONS:
  --verbose    - Enable detailed logging
  --dry-run    - Show what would be processed without actually crawling
  --test-api   - Test Laravel API connection and exit

📝 NOTES:
  - Sources are fetched from Laravel API with keywords/competitors
  - Results are saved immediately after each target is processed
  - Anti-ban mechanisms are automatically applied
  - Deduplication prevents duplicate content across all targets
        """
    )
    
    # Main processing options
    parser.add_argument(
        '--mode', 
        choices=['keywords', 'competitors', 'both'], 
        default='both',
        help='Processing mode: keywords-only, competitors-only, or both (default: both)'
    )
    
    parser.add_argument(
        '--limit', 
        type=int, 
        help='Limit number of targets to process (useful for testing)'
    )
    
    parser.add_argument(
        '--config', 
        default='config.yaml',
        help='Path to configuration file (default: config.yaml)'
    )
    
    # Utility options
    parser.add_argument(
        '--verbose', '-v',
        action='store_true',
        help='Enable verbose logging (DEBUG level)'
    )
    
    parser.add_argument(
        '--dry-run',
        action='store_true',
        help='Show what would be processed without actually crawling'
    )
    
    parser.add_argument(
        '--test-api',
        action='store_true',
        help='Test Laravel API connection and exit'
    )
    
    parser.add_argument(
        '--use-nlp-api',
        action='store_true',
        help='Use Laravel API for NLP constants instead of local JSON file'
    )
    
    parser.add_argument(
        '--version',
        action='version',
        version='StratagemAI Crawler v3.1 MVP'
    )
    
    return parser.parse_args()


async def main():
    """Main entry point"""
    args = parse_arguments()
    
    # Set up verbose logging if requested
    if args.verbose:
        logging.getLogger().setLevel(logging.DEBUG)
        logger.info("🔍 Verbose logging enabled")
    
    logger.info(f"🚀 Starting StratagemAI Crawler v3.1 in {args.mode.upper()} mode")
    if args.limit:
        logger.info(f"📊 Target limit: {args.limit}")
    
    async with StratagemCrawlerV31(config_path=args.config, mode=args.mode, use_nlp_api=args.use_nlp_api) as crawler:
        # Handle test-api option
        if args.test_api:
            logger.info("🧪 Testing Laravel API connection...")
            try:
                keywords, competitors = await crawler.fetch_data_from_api()
                logger.info(f"✅ API test successful: {len(keywords)} keywords, {len(competitors)} competitors")
                
                # Show sources summary
                total_sources = 0
                for keyword in keywords:
                    sources = crawler.get_sources_for_item(keyword)
                    total_sources += len(sources)
                for competitor in competitors:
                    sources = crawler.get_sources_for_item(competitor)
                    total_sources += len(sources)
                
                logger.info(f"📊 Total sources found: {total_sources}")
                if total_sources == 0:
                    logger.warning("⚠️ No sources found - you may need to assign sources to keywords/competitors")
                
                return
            except Exception as e:
                logger.error(f"❌ API test failed: {e}")
                return
        
        # Handle dry-run option
        if args.dry_run:
            logger.info("🔍 DRY RUN MODE - No actual crawling will be performed")
            try:
                keywords, competitors = await crawler.fetch_data_from_api()
                crawl_targets = await crawler.create_crawl_targets(keywords, competitors)
                
                logger.info(f"📋 Would process {len(crawl_targets)} crawl targets:")
                
                keyword_targets = [t for t in crawl_targets if t.keywords]
                competitor_targets = [t for t in crawl_targets if t.competitors]
                
                logger.info(f"  - {len(keyword_targets)} keyword targets")
                logger.info(f"  - {len(competitor_targets)} competitor targets")
                
                # Show first few targets as examples
                for i, target in enumerate(crawl_targets[:5]):
                    target_type = "KEYWORD" if target.keywords else "COMPETITOR"
                    keywords_str = [kw.phrase for kw in target.keywords] if target.keywords else []
                    competitors_str = [comp.name for comp in target.competitors] if target.competitors else []
                    logger.info(f"  {i+1}. {target_type}: {target.source.name} ({target.source.type})")
                    if keywords_str:
                        logger.info(f"     Keywords: {keywords_str}")
                    if competitors_str:
                        logger.info(f"     Competitors: {competitors_str}")
                
                if len(crawl_targets) > 5:
                    logger.info(f"  ... and {len(crawl_targets) - 5} more targets")
                
                return
            except Exception as e:
                logger.error(f"❌ Dry run failed: {e}")
                return
        
        # Apply limit if specified
        if args.limit:
            logger.info(f"📊 Applying target limit: {args.limit}")
            await crawler.run(limit=args.limit)
        else:
            await crawler.run()


if __name__ == "__main__":
    asyncio.run(main())
