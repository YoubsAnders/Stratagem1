"""
Optimized Content Analyzer for Smart Analysis Pipeline
======================================================

Enhanced content analysis with NLP integration, caching, and performance optimization.
"""

import logging
import asyncio
import time
from typing import Optional, Dict, Any, List, Tuple
from datetime import datetime
from collections import defaultdict
import re
from dataclasses import dataclass
from core.models import CrawlResult, CrawlTarget, SourceType, ContentType
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class ContentQualityMetrics:
    """Enhanced content quality metrics"""
    content_length: int
    word_count: int
    sentence_count: int
    paragraph_count: int
    readability_score: float
    language_detected: str
    content_type: str
    quality_score: float
    processing_time_ms: float
    source_type: str
    has_maritime_context: bool
    has_geographic_context: bool
    has_organization_context: bool

class ContentAnalyzer:
    """Optimized content analyzer with enhanced features and performance"""
    
    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.min_content_length = getattr(config.crawler, 'min_content_length', 50) if config else 50
        self.max_content_length = getattr(config.crawler, 'max_content_length', 50000) if config else 50000
        
        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Performance tracking
        self.performance_stats = {
            'total_processed': 0,
            'total_filtered': 0,
            'avg_processing_time': 0.0,
            'cache_hits': 0,
            'cache_misses': 0
        }
        
        # Caching for repeated content
        self._content_cache = {}
        self._max_cache_size = 1000
        
        # Pre-compiled patterns for performance
        self._compiled_patterns = self._compile_patterns()
        
        # Content quality thresholds by source type
        self._quality_thresholds = {
            SourceType.RSS: {'min_words': 1, 'min_sentences': 1, 'min_readability': 0.05},  # Very lenient for RSS
            SourceType.RSS_FEED: {'min_words': 1, 'min_sentences': 1, 'min_readability': 0.05},  # Very lenient for RSS
            SourceType.NEWS_API: {'min_words': 5, 'min_sentences': 1, 'min_readability': 0.2},
            SourceType.WEB_SCRAPE: {'min_words': 10, 'min_sentences': 2, 'min_readability': 0.3}
        }
        
        logger.info("✅ Content Analyzer initialized")
    
    def _get_nlp_constants_client(self):
        """Get the appropriate NLP constants client (API or JSON)"""
        if self.use_api and self.api_client:
            return NLPConstantsHybrid(
                api_client=self.api_client,
                json_fallback_path='data/nlp_constants.json'
            )
        else:
            # Use the hybrid client with JSON fallback
            return NLPConstantsHybrid(
                api_client=None,
                json_fallback_path='data/nlp_constants.json'
            )
    
    def _compile_patterns(self) -> Dict[str, re.Pattern]:
        """Pre-compile regex patterns for better performance"""
        return {
            'url': re.compile(r'https?://[^\s]+'),
            'email': re.compile(r'\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b'),
            'phone': re.compile(r'\b\d{3}[-.]?\d{3}[-.]?\d{4}\b'),
            'sentence_end': re.compile(r'[.!?]+'),
            'paragraph_break': re.compile(r'\n\s*\n'),
            'maritime_terms': self._build_maritime_pattern(),
            'geographic_terms': self._build_geographic_pattern(),
            'organization_terms': self._build_organization_pattern()
        }
    
    def _build_maritime_pattern(self) -> re.Pattern:
        """Build maritime terms pattern from NLP constants"""
        maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        pattern = r'\b(?:' + '|'.join(re.escape(term) for term in maritime_terms) + r')\b'
        return re.compile(pattern, re.IGNORECASE)
    
    def _build_geographic_pattern(self) -> re.Pattern:
        """Build geographic terms pattern from NLP constants"""
        geo_terms = self.nlp_constants.get_geographic_terms('en') + self.nlp_constants.get_geographic_terms('fr')
        # Add specific locations from dynamic terminology
        dynamic_terms = self.nlp_constants.get_dynamic_terminology()
        specific_locations = dynamic_terms.get('categories', {}).get('geographic_focus', {}).get('en', [])
        specific_locations.extend(dynamic_terms.get('categories', {}).get('geographic_focus', {}).get('fr', []))
        
        all_terms = geo_terms + specific_locations
        pattern = r'\b(?:' + '|'.join(re.escape(term) for term in all_terms) + r')\b'
        return re.compile(pattern, re.IGNORECASE)
    
    def _build_organization_pattern(self) -> re.Pattern:
        """Build organization terms pattern from NLP constants"""
        org_terms = self.nlp_constants.get_organization_terms('en') + self.nlp_constants.get_organization_terms('fr')
        # Add generic org phrases
        generic_phrases = self.nlp_constants.get_generic_org_phrases('en') + self.nlp_constants.get_generic_org_phrases('fr')
        
        all_terms = org_terms + generic_phrases
        pattern = r'\b(?:' + '|'.join(re.escape(term) for term in all_terms) + r')\b'
        return re.compile(pattern, re.IGNORECASE)
    
    async def analyze_content(self, result: CrawlResult, target: CrawlTarget) -> Optional[CrawlResult]:
        """Enhanced content analysis with caching and performance tracking"""
        start_time = time.time()
        
        try:
            # Check cache first
            content_hash = self._get_content_hash(result.content, target.source.type)
            if content_hash in self._content_cache:
                self.performance_stats['cache_hits'] += 1
                cached_result = self._content_cache[content_hash]
                # Update result with cached analysis
                result.analysis_metadata = cached_result['metadata']
                result.content_type = cached_result['content_type']
                return result
            
            self.performance_stats['cache_misses'] += 1
            
            # Get source type
            source_type = target.source.type if hasattr(target.source, 'type') else None
            
            # Enhanced content quality analysis
            quality_metrics = await self._analyze_content_quality(result, source_type)
            
            # Check if content meets quality requirements
            if not self._meets_quality_requirements(quality_metrics, source_type):
                self.performance_stats['total_filtered'] += 1
                logger.info(f"🗑️ Filtering out result with poor quality: {result.title[:50]}...")
                logger.info(f"   Quality metrics: words={quality_metrics.word_count}, sentences={quality_metrics.sentence_count}, quality_score={quality_metrics.quality_score:.3f}")
                logger.info(f"   Source type: {source_type}, Content length: {quality_metrics.content_length}")
                logger.info(f"   Content preview: {result.content[:100] if result.content else 'No content'}...")
                return None
            
            # Create enhanced analysis metadata
            analysis_metadata = self._create_enhanced_metadata(result, target, quality_metrics)
            result.analysis_metadata = analysis_metadata
            
            # Update content_type based on enhanced analysis
            result.content_type = self._determine_enhanced_content_type(quality_metrics, source_type)
            
            # Cache the result
            if len(self._content_cache) < self._max_cache_size:
                self._content_cache[content_hash] = {
                    'metadata': analysis_metadata,
                    'content_type': result.content_type
                }
            
            # Update performance stats
            processing_time = (time.time() - start_time) * 1000
            self._update_performance_stats(processing_time)
            
            return result
            
        except Exception as e:
            logger.error(f"❌ Error in enhanced content analysis: {e}")
            return result  # Return original result if analysis fails
    
    def _get_content_hash(self, content: str, source_type: str) -> str:
        """Generate hash for content caching"""
        import hashlib
        content_sample = content[:500] if content else ""
        hash_input = f"{content_sample}_{source_type}"
        return hashlib.md5(hash_input.encode()).hexdigest()
    
    async def _analyze_content_quality(self, result: CrawlResult, source_type: str) -> ContentQualityMetrics:
        """Enhanced content quality analysis with NLP integration"""
        start_time = time.time()
        
        content = result.content.strip() if result.content else ""
        
        # Basic metrics
        content_length = len(content)
        word_count = len(content.split()) if content else 0
        sentence_count = len(self._compiled_patterns['sentence_end'].findall(content))
        paragraph_count = len([p for p in self._compiled_patterns['paragraph_break'].split(content) if p.strip()])
        
        # Language detection
        language_detected = detect_language(content, "content_analyzer") if content else "unk"  # Max 5 chars
        
        # Readability score
        readability_score = self._calculate_readability_score(content, word_count, sentence_count)
        
        # Context analysis using NLPConstants
        has_maritime_context = self._has_context(content, 'maritime')
        has_geographic_context = self._has_context(content, 'geographic')
        has_organization_context = self._has_context(content, 'organization')
        
        # Overall quality score
        quality_score = self._calculate_quality_score(
            content_length, word_count, sentence_count, readability_score,
            has_maritime_context, has_geographic_context, has_organization_context,
            source_type
        )
        
        # Determine content type
        content_type = self._determine_content_type(content, source_type)
        
        processing_time = (time.time() - start_time) * 1000
        
        return ContentQualityMetrics(
            content_length=content_length,
            word_count=word_count,
            sentence_count=sentence_count,
            paragraph_count=paragraph_count,
            readability_score=readability_score,
            language_detected=language_detected,
            content_type=content_type,
            quality_score=quality_score,
            processing_time_ms=processing_time,
            source_type=source_type,
            has_maritime_context=has_maritime_context,
            has_geographic_context=has_geographic_context,
            has_organization_context=has_organization_context
        )
    
    def _calculate_readability_score(self, content: str, word_count: int, sentence_count: int) -> float:
        """Calculate readability score based on content structure"""
        if word_count == 0 or sentence_count == 0:
            return 0.0
        
        # Simple readability metric: average words per sentence
        avg_words_per_sentence = word_count / sentence_count
        
        # Normalize to 0-1 scale (optimal range: 10-20 words per sentence)
        if avg_words_per_sentence < 5:
            return 0.2
        elif avg_words_per_sentence <= 20:
            return 0.8
        elif avg_words_per_sentence <= 30:
            return 0.6
        else:
            return 0.3
    
    def _has_context(self, content: str, context_type: str) -> bool:
        """Check if content has specific context using NLPConstants"""
        if not content:
            return False
        
        content_lower = content.lower()
        
        if context_type == 'maritime':
            terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        elif context_type == 'geographic':
            terms = self.nlp_constants.get_geographic_terms('en') + self.nlp_constants.get_geographic_terms('fr')
        elif context_type == 'organization':
            terms = self.nlp_constants.get_organization_terms('en') + self.nlp_constants.get_organization_terms('fr')
        else:
            return False
        
        # Check if any terms appear in content
        return any(term.lower() in content_lower for term in terms)
    
    def _calculate_quality_score(self, content_length: int, word_count: int, sentence_count: int, 
                               readability_score: float, has_maritime: bool, has_geo: bool, 
                               has_org: bool, source_type: str) -> float:
        """Calculate overall quality score"""
        # Base score from readability
        base_score = readability_score * 0.4
        
        # Length score (normalized)
        length_score = min(content_length / 1000, 1.0) * 0.2
        
        # Structure score
        structure_score = min(word_count / 100, 1.0) * 0.2
        
        # Context bonus
        context_bonus = 0.0
        if has_maritime:
            context_bonus += 0.1
        if has_geo:
            context_bonus += 0.05
        if has_org:
            context_bonus += 0.05
        
        # Source type adjustment
        source_adjustment = 1.0
        if source_type in [SourceType.RSS, SourceType.RSS_FEED]:
            source_adjustment = 0.8  # RSS content is typically shorter
        
        total_score = (base_score + length_score + structure_score + context_bonus) * source_adjustment
        return min(total_score, 1.0)
    
    def _meets_quality_requirements(self, metrics: ContentQualityMetrics, source_type: str) -> bool:
        """Check if content meets quality requirements based on source type"""
        if not source_type or source_type not in self._quality_thresholds:
            # Default requirements
            return (metrics.word_count >= 5 and 
                   metrics.sentence_count >= 1 and 
                   metrics.quality_score >= 0.2)
        
        thresholds = self._quality_thresholds[source_type]
        
        return (metrics.word_count >= thresholds['min_words'] and
               metrics.sentence_count >= thresholds['min_sentences'] and
               metrics.quality_score >= thresholds['min_readability'])
    
    def _create_enhanced_metadata(self, result: CrawlResult, target: CrawlTarget, 
                                metrics: ContentQualityMetrics) -> Dict[str, Any]:
        """Create enhanced analysis metadata"""
        return {
            'content_length': metrics.content_length,
            'word_count': metrics.word_count,
            'sentence_count': metrics.sentence_count,
            'paragraph_count': metrics.paragraph_count,
            'readability_score': metrics.readability_score,
            'language_detected': metrics.language_detected,
            'content_type': metrics.content_type,
            'quality_score': metrics.quality_score,
            'source_type': metrics.source_type,
            'has_maritime_context': metrics.has_maritime_context,
            'has_geographic_context': metrics.has_geographic_context,
            'has_organization_context': metrics.has_organization_context,
            'analyzed_at': datetime.now().isoformat(),
            'analyzer_version': '3.0_optimized',
            'processing_time_ms': metrics.processing_time_ms
        }
    
    def _determine_enhanced_content_type(self, metrics: ContentQualityMetrics, source_type: str) -> ContentType:
        """Determine enhanced content type based on metrics"""
        if source_type in [SourceType.RSS, SourceType.RSS_FEED]:
            return ContentType.NEWS_ARTICLE  # RSS feeds are news articles
        elif source_type in [SourceType.NEWS_API]:
            return ContentType.NEWS_ARTICLE  # News API results are news articles
        elif metrics.content_length < 200:
            return ContentType.NEWS_ARTICLE  # Short summaries are still news articles
        elif metrics.content_length < 1000:
            return ContentType.NEWS_ARTICLE  # Medium articles are news articles
        elif metrics.content_length < 5000:
            return ContentType.NEWS_ARTICLE  # Full articles are news articles
        else:
            return ContentType.NEWS_ARTICLE  # Long articles are news articles
    
    def _determine_content_type(self, content: str, source_type: str) -> ContentType:
        """Determine content type based on length and structure"""
        if source_type in [SourceType.RSS, SourceType.RSS_FEED]:
            return ContentType.NEWS_ARTICLE  # RSS feeds are news articles
        elif source_type in [SourceType.NEWS_API]:
            return ContentType.NEWS_ARTICLE  # News API results are news articles
        elif len(content) < 200:
            return ContentType.NEWS_ARTICLE  # Short summaries are still news articles
        elif len(content) < 1000:
            return ContentType.NEWS_ARTICLE  # Medium articles are news articles
        else:
            return ContentType.NEWS_ARTICLE  # Full articles are news articles
    
    def _update_performance_stats(self, processing_time: float):
        """Update performance statistics"""
        self.performance_stats['total_processed'] += 1
        
        # Update average processing time
        current_avg = self.performance_stats['avg_processing_time']
        total_processed = self.performance_stats['total_processed']
        
        self.performance_stats['avg_processing_time'] = (
            (current_avg * (total_processed - 1) + processing_time) / total_processed
        )
    
    def get_performance_stats(self) -> Dict[str, Any]:
        """Get performance statistics"""
        cache_hit_rate = (
            self.performance_stats['cache_hits'] / 
            max(self.performance_stats['total_processed'], 1) * 100
        )
        
        filter_rate = (
            self.performance_stats['total_filtered'] / 
            max(self.performance_stats['total_processed'], 1) * 100
        )
        
        return {
            **self.performance_stats,
            'cache_hit_rate': f"{cache_hit_rate:.1f}%",
            'filter_rate': f"{filter_rate:.1f}%",
            'cache_size': len(self._content_cache)
        }
    
    def clear_cache(self):
        """Clear content cache"""
        self._content_cache.clear()
        logger.info("🧹 Content analyzer cache cleared")
    
    async def analyze_batch(self, results: List[CrawlResult], target: CrawlTarget) -> List[CrawlResult]:
        """Analyze multiple results in batch for better performance"""
        logger.info(f"🔄 Analyzing batch of {len(results)} results")
        
        # Process in parallel for better performance
        tasks = [self.analyze_content(result, target) for result in results]
        analyzed_results = await asyncio.gather(*tasks, return_exceptions=True)
        
        # Filter out None results and exceptions
        valid_results = []
        for result in analyzed_results:
            if result is not None and not isinstance(result, Exception):
                valid_results.append(result)
        
        logger.info(f"✅ Batch analysis completed: {len(valid_results)}/{len(results)} results passed")
        return valid_results
