"""
Optimized Smart Analysis Pipeline for StratagemAI Crawler v3.1
==============================================================

Enhanced pipeline with batch processing, parallel execution, and intelligent resource management.
"""

import logging
import asyncio
import time
from typing import List, Optional, Dict, Any, Tuple
from concurrent.futures import ThreadPoolExecutor
from dataclasses import dataclass
from core.models import CrawlResult, CrawlTarget
from .content_analyzer import ContentAnalyzer
from .quality_scorer import QualityScorer
from .duplicate_filter import DuplicateFilter
from .sentiment_analyzer import SentimentAnalyzer
from .topic_extractor import TopicExtractor
from .entity_extractor import EntityExtractor
from .geographic_focus import GeographicFocusProcessor
from .source_location_extractor import SourceLocationExtractor
from .spacy_semantic_matcher import SpacySemanticMatcher
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class PipelineMetrics:
    """Pipeline performance metrics"""
    total_processed: int
    total_passed: int
    avg_processing_time: float
    batch_processing_time: float
    parallel_efficiency: float
    cache_hit_rate: float
    memory_usage_mb: float

class SmartAnalysisPipeline:
    """Optimized pipeline with batch processing and parallel execution"""
    
    def __init__(self, config, api_client=None, use_api=False):
        self.config = config
        self.api_client = api_client
        self.use_api = use_api
        
        # Initialize components with shared context
        self.content_analyzer = ContentAnalyzer(config, api_client, use_api)
        self.semantic_matcher = SpacySemanticMatcher(api_client=api_client, use_api=use_api)
        self.quality_scorer = QualityScorer(config, api_client, use_api)
        self.duplicate_filter = DuplicateFilter(config, api_client, use_api)
        self.sentiment_analyzer = SentimentAnalyzer(config, api_client, use_api)
        self.topic_extractor = TopicExtractor(config, api_client, use_api)
        self.entity_extractor = EntityExtractor(config, api_client, use_api)
        self.geographic_processor = GeographicFocusProcessor(config, api_client, use_api)
        self.source_location_extractor = SourceLocationExtractor(config, api_client, use_api)
        
        # Check if source location extraction is enabled
        self.source_location_enabled = True
        if config and hasattr(config, 'nlp'):
            self.source_location_enabled = getattr(config.nlp, 'source_location', True)
        logger.info(f"🌍 Source location extraction: {'enabled' if self.source_location_enabled else 'disabled'}")
        
        # Performance tracking
        self.pipeline_metrics = {
            'total_processed': 0,
            'total_passed': 0,
            'avg_processing_time': 0.0,
            'batch_processing_time': 0.0,
            'parallel_efficiency': 0.0,
            'cache_hit_rate': 0.0,
            'memory_usage_mb': 0.0
        }
        
        # Batch processing configuration
        self.batch_size = getattr(config.crawler, 'batch_size', 10) if config else 10
        self.max_workers = getattr(config.crawler, 'max_workers', 4) if config else 4
        
        # Shared analysis context
        self._analysis_context = {}
        
        logger.info("✅ Smart Analysis Pipeline initialized")
    
    async def analyze_results(self, results: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        """Optimized batch analysis with parallel processing"""
        start_time = time.time()
        
        if not results:
            return []
        
        logger.info(f"🧠 Optimized Pipeline: Processing {len(results)} results for {target.source.name}")
        
        # Setup shared context
        await self._setup_analysis_context(target)
        
        # Process results in batches for better memory management
        processed_results = []
        batch_results = self._create_batches(results, self.batch_size)
        
        for batch_idx, batch in enumerate(batch_results):
            logger.debug(f"🔄 Processing batch {batch_idx + 1}/{len(batch_results)} ({len(batch)} results)")
            
            # Process batch in parallel
            batch_processed = await self._process_batch_parallel(batch, target)
            processed_results.extend(batch_processed)
            
            # Memory cleanup after each batch
            await self._cleanup_batch_memory()
        
        # Update pipeline metrics
        processing_time = (time.time() - start_time) * 1000
        self._update_pipeline_metrics(processing_time, len(results), len(processed_results))
        
        logger.info(f"🧠 Optimized Pipeline: {len(processed_results)} results passed analysis")
        
        # Log detailed pipeline statistics
        metrics = self.get_pipeline_metrics()
        logger.info(f"📊 Pipeline Statistics:")
        logger.info(f"   Total Processed: {metrics['total_processed']}")
        logger.info(f"   Total Passed: {metrics['total_passed']}")
        logger.info(f"   Pass Rate: {(metrics['total_passed']/max(metrics['total_processed'], 1)*100):.1f}%")
        logger.info(f"   Avg Processing Time: {metrics['avg_processing_time']:.1f}ms")
        logger.info(f"   Parallel Efficiency: {metrics['parallel_efficiency']:.1f}%")
        logger.info(f"   Cache Hit Rate: {metrics['cache_hit_rate']:.1f}%")
        
        return processed_results
    
    async def _setup_analysis_context(self, target: CrawlTarget):
        """Setup shared analysis context for all components"""
        # Setup semantic matcher with keywords and competitors
        keywords = [kw.phrase for kw in target.keywords]
        competitors = [comp.name for comp in target.competitors]
        all_search_terms = keywords + competitors
        self.semantic_matcher.setup(all_search_terms)
        
        # Store context for reuse
        self._analysis_context = {
            'keywords': keywords,
            'competitors': competitors,
            'search_terms': all_search_terms,
            'source_type': target.source.type.value if target.source else 'unknown',
            'source_name': target.source.name if target.source else 'unknown'
        }
    
    def _create_batches(self, results: List[CrawlResult], batch_size: int) -> List[List[CrawlResult]]:
        """Create batches for processing"""
        batches = []
        for i in range(0, len(results), batch_size):
            batch = results[i:i + batch_size]
            batches.append(batch)
        return batches
    
    async def _process_batch_parallel(self, batch: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        """Process batch in parallel for better performance"""
        batch_start_time = time.time()
        
        # Create tasks for parallel processing
        tasks = []
        for result in batch:
            task = self._process_single_result(result, target)
            tasks.append(task)
        
        # Execute tasks in parallel
        batch_results = await asyncio.gather(*tasks, return_exceptions=True)
        
        # Filter out exceptions and None results
        processed_results = []
        for result in batch_results:
            if result is not None and not isinstance(result, Exception):
                processed_results.append(result)
        
        # Update batch processing time
        batch_time = (time.time() - batch_start_time) * 1000
        self.pipeline_metrics['batch_processing_time'] = batch_time
        
        return processed_results
    
    async def _process_single_result(self, result: CrawlResult, target: CrawlTarget) -> Optional[CrawlResult]:
        """Process a single result through the optimized pipeline"""
        try:
            # Step 1: Content Analysis (with early termination)
            content_result = await self.content_analyzer.analyze_content(result, target)
            if not content_result:
                logger.debug(f"❌ Result filtered by content analyzer: {result.title[:50]}...")
                return None
            
            # Step 2: Semantic Relevance Scoring (with early termination)
            semantic_result = self.semantic_matcher.calculate_enhanced_score(content_result.content)
            logger.debug(f"🔍 Semantic analysis: relevance={semantic_result.is_relevant}, score={semantic_result.combined_score:.3f}, similarity={semantic_result.similarity_score:.3f}, entity={semantic_result.entity_score:.3f}")
            if not semantic_result.is_relevant:
                logger.debug(f"❌ Result filtered by semantic matcher: {content_result.title[:50]}...")
                return None
            
            relevance_score = semantic_result.combined_score
            
            # Step 3: Quality Scoring (with early termination)
            quality_score = await self.quality_scorer.score_quality(content_result)
            logger.debug(f"📊 Quality score: {quality_score:.3f}")
            if quality_score is None:
                logger.debug(f"❌ Result filtered by quality scorer: {content_result.title[:50]}...")
                return None
            
            # Step 4: Duplicate Filtering (with early termination)
            duplicate_result = await self.duplicate_filter.filter_duplicates(content_result)
            if not duplicate_result:
                logger.debug(f"❌ Result filtered by duplicate filter: {content_result.title[:50]}...")
                return None
            
            # Steps 5-8: Parallel NLP Processing (non-blocking)
            nlp_tasks = await self._process_nlp_parallel(duplicate_result, semantic_result)
            
            # Step 9: Enhance with final scores and analysis
            final_result = await self._enhance_result_optimized(
                duplicate_result, target, relevance_score, quality_score, 
                semantic_result, nlp_tasks
            )
            
            return final_result
            
        except Exception as e:
            logger.error(f"❌ Error processing result: {e}")
            return None
    
    async def _process_nlp_parallel(self, result: CrawlResult, semantic_result: Any) -> Dict[str, Any]:
        """Process NLP components in parallel"""
        # Create parallel tasks for NLP processing
        tasks = {
            'sentiment': self.sentiment_analyzer.analyze_sentiment(result),
            'topic': self.topic_extractor.extract_topics(result),
            'entity': asyncio.get_event_loop().run_in_executor(
                None, self.entity_extractor.extract_entities_sync, result
            ),
            'geographic': asyncio.get_event_loop().run_in_executor(
                None, self._process_geographic, result
            )
        }
        
        # Add source location extraction if enabled
        if self.source_location_enabled:
            tasks['source_location'] = asyncio.get_event_loop().run_in_executor(
                None, self._process_source_location, result
            )
        
        # Execute all NLP tasks in parallel
        nlp_results = await asyncio.gather(*tasks.values(), return_exceptions=True)
        
        # Map results back to task names
        result_map = {
            'sentiment': nlp_results[0] if not isinstance(nlp_results[0], Exception) else None,
            'topic': nlp_results[1] if not isinstance(nlp_results[1], Exception) else None,
            'entity': nlp_results[2] if not isinstance(nlp_results[2], Exception) else None,
            'geographic': nlp_results[3] if not isinstance(nlp_results[3], Exception) else None
        }
        
        # Add source location if enabled
        if self.source_location_enabled:
            result_map['source_location'] = nlp_results[4] if not isinstance(nlp_results[4], Exception) else None
        else:
            result_map['source_location'] = None
            
        return result_map
    
    def _process_geographic(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Process geographic analysis (synchronous)"""
        return self.geographic_processor.analyze_geographic_relevance_sync(result)
    
    def _process_source_location(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Process source location extraction (synchronous)"""
        return self.source_location_extractor.get_source_location_sync(result)
    
    async def _enhance_result_optimized(self, result: CrawlResult, target: CrawlTarget, 
                                      relevance_score: float, quality_score: float,
                                      semantic_result: Any, nlp_tasks: Dict[str, Any]) -> CrawlResult:
        """Optimized result enhancement with parallel metadata gathering"""
        
        # Gather metadata in parallel
        metadata_tasks = {
            'quality': asyncio.get_event_loop().run_in_executor(
                None, self.quality_scorer.get_quality_analysis, result
            ),
            'duplicate': asyncio.get_event_loop().run_in_executor(
                None, self.duplicate_filter.get_duplicate_analysis, result
            )
        }
        
        metadata_results = await asyncio.gather(*metadata_tasks.values(), return_exceptions=True)
        
        # Create relevance analysis
        relevance_analysis = {
            'relevance_score': relevance_score,
            'search_terms': self._analysis_context.get('search_terms', []),
            'source_type': self._analysis_context.get('source_type', 'unknown'),
            'min_threshold': 0.05,
            'passed_threshold': relevance_score >= 0.05,
            'semantic_analysis': {
                'similarity_score': semantic_result.similarity_score if semantic_result else 0.0,
                'entity_score': semantic_result.entity_score if semantic_result else 0.0,
                'keyword_matches': semantic_result.keyword_matches if semantic_result else [],
                'entities_found': semantic_result.entities_found if semantic_result else [],
                'geographic_score': semantic_result.geographic_score if semantic_result else 0.0
            }
        }
        
        # Update result fields
        sentiment_analysis = nlp_tasks.get('sentiment')
        if sentiment_analysis:
            sentiment_type_str = sentiment_analysis.get('sentiment_type', 'neutral')
            from core.models import SentimentType
            try:
                result.sentiment = SentimentType(sentiment_type_str)
            except ValueError:
                result.sentiment = SentimentType.NEUTRAL
        
        topic_analysis = nlp_tasks.get('topic')
        if topic_analysis:
            result.topics = topic_analysis.get('topics', [])[:10]
        
        entity_analysis = nlp_tasks.get('entity')
        if entity_analysis:
            entities = []
            for entity_type, entity_list in entity_analysis.get('entities', {}).items():
                if isinstance(entity_list, list):
                    entities.extend([entity.get('name', entity) if isinstance(entity, dict) else entity 
                                   for entity in entity_list[:5]])
            result.entities = entities[:20]
        
        # Store comprehensive metadata
        result.metadata = result.metadata or {}
        result.metadata.update({
            'relevance_analysis': relevance_analysis,
            'quality_analysis': metadata_results[0] if not isinstance(metadata_results[0], Exception) else {},
            'duplicate_analysis': metadata_results[1] if not isinstance(metadata_results[1], Exception) else {},
            'sentiment_analysis': sentiment_analysis,
            'topic_analysis': topic_analysis,
            'entity_analysis': entity_analysis,
            'geographic_analysis': nlp_tasks.get('geographic'),
            'source_location_analysis': nlp_tasks.get('source_location') if self.source_location_enabled else None,
            'final_scores': {
                'relevance_score': relevance_score,
                'quality_score': quality_score,
                'overall_score': (relevance_score + quality_score) / 2
            },
            'pipeline_optimization': {
                'batch_processed': True,
                'parallel_nlp': True,
                'optimized_enhancement': True
            }
        })
        
        return result
    
    async def _cleanup_batch_memory(self):
        """Cleanup memory after batch processing"""
        # Force garbage collection
        import gc
        gc.collect()
        
        # Clear any temporary caches if needed
        # (Components handle their own cache management)
    
    def _update_pipeline_metrics(self, processing_time: float, total_processed: int, total_passed: int):
        """Update pipeline performance metrics"""
        self.pipeline_metrics['total_processed'] += total_processed
        self.pipeline_metrics['total_passed'] += total_passed
        
        # Update average processing time
        current_avg = self.pipeline_metrics['avg_processing_time']
        total_batches = self.pipeline_metrics['total_processed'] // self.batch_size
        
        # Prevent division by zero
        if total_batches > 0:
            self.pipeline_metrics['avg_processing_time'] = (
                (current_avg * (total_batches - 1) + processing_time) / total_batches
            )
        else:
            # For the first batch, just use the current processing time
            self.pipeline_metrics['avg_processing_time'] = processing_time
        
        # Calculate parallel efficiency
        sequential_time = total_processed * 50  # Estimated sequential time per result
        parallel_efficiency = (sequential_time / processing_time) * 100 if processing_time > 0 else 0
        self.pipeline_metrics['parallel_efficiency'] = min(parallel_efficiency, 100)
        
        # Calculate cache hit rate across components
        component_stats = [
            self.semantic_matcher.get_performance_stats(),
            self.quality_scorer.get_performance_stats(),
            self.duplicate_filter.get_performance_stats(),
            self.sentiment_analyzer.get_performance_stats()
        ]
        
        total_cache_hits = sum(int(stats.get('cache_hits', 0)) for stats in component_stats)
        total_cache_misses = sum(int(stats.get('cache_misses', 0)) for stats in component_stats)
        
        if total_cache_hits + total_cache_misses > 0:
            cache_hit_rate = (total_cache_hits / (total_cache_hits + total_cache_misses)) * 100
            self.pipeline_metrics['cache_hit_rate'] = cache_hit_rate
    
    def get_pipeline_metrics(self) -> Dict[str, Any]:
        """Get comprehensive pipeline metrics"""
        return {
            **self.pipeline_metrics,
            'component_stats': {
                'semantic_matcher': self.semantic_matcher.get_performance_stats(),
                'quality_scorer': self.quality_scorer.get_performance_stats(),
                'duplicate_filter': self.duplicate_filter.get_performance_stats(),
                'sentiment_analyzer': self.sentiment_analyzer.get_performance_stats()
            },
            'pipeline_version': '2.0_optimized',
            'optimization_features': [
                'batch_processing',
                'parallel_execution',
                'early_termination',
                'shared_context',
                'memory_management',
                'performance_tracking'
            ]
        }
    
    def reset_pipeline(self):
        """Reset all pipeline components and metrics"""
        self.duplicate_filter.reset_cache()
        self.semantic_matcher.clear_cache()
        self.quality_scorer.clear_cache()
        self.sentiment_analyzer.clear_cache()
        
        # Reset metrics
        self.pipeline_metrics = {
            'total_processed': 0,
            'total_passed': 0,
            'avg_processing_time': 0.0,
            'batch_processing_time': 0.0,
            'parallel_efficiency': 0.0,
            'cache_hit_rate': 0.0,
            'memory_usage_mb': 0.0
        }
        
        logger.info("🔄 Optimized Smart Analysis Pipeline reset")
