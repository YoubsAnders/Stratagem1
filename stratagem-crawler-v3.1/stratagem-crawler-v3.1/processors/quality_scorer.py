"""
Optimized Quality Scorer for Smart Analysis Pipeline
=====================================================

Enhanced content quality scoring with NLP integration, language detection, and performance optimization.
"""

import logging
import re
import time
from typing import Dict, Any, Optional, List, Tuple
from dataclasses import dataclass
from collections import Counter
from core.models import CrawlResult
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class QualityMetrics:
    """Enhanced quality metrics"""
    overall_score: float
    length_score: float
    readability_score: float
    structure_score: float
    diversity_score: float
    language_score: float
    context_score: float
    processing_time_ms: float
    language_detected: str
    has_maritime_context: bool
    has_geographic_context: bool
    has_organization_context: bool

class QualityScorer:
    """Optimized quality scorer with enhanced features and performance"""
    
    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.min_quality_score = getattr(config.crawler, 'min_quality_score', 0.3) if config else 0.3
        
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
        self._quality_cache = {}
        self._max_cache_size = 1000
        
        # Pre-compiled patterns for performance
        self._compiled_patterns = self._compile_patterns()
        
        # Quality thresholds by content type
        self._quality_thresholds = {
            'rss_summary': {'min_score': 0.2, 'min_length': 50},
            'news_summary': {'min_score': 0.3, 'min_length': 100},
            'short_summary': {'min_score': 0.4, 'min_length': 200},
            'medium_article': {'min_score': 0.5, 'min_length': 500},
            'full_article': {'min_score': 0.6, 'min_length': 1000}
        }
        
        logger.info("✅ Quality Scorer initialized")
    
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
            'sentence_end': re.compile(r'[.!?]+'),
            'paragraph_break': re.compile(r'\n\s*\n'),
            'extra_whitespace': re.compile(r'\s+'),
            'punctuation': re.compile(r'[^\w\s]'),
            'html_tags': re.compile(r'<[^>]+>'),
            'url_pattern': re.compile(r'https?://[^\s]+'),
            'email_pattern': re.compile(r'\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b'),
            'phone_pattern': re.compile(r'\b\d{3}[-.]?\d{3}[-.]?\d{4}\b'),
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
    
    async def score_quality(self, result: CrawlResult) -> Optional[float]:
        """Enhanced quality scoring with caching and comprehensive analysis"""
        start_time = time.time()
        
        try:
            # Check cache first
            content_hash = self._get_content_hash(result.content, result.title)
            if content_hash in self._quality_cache:
                self.performance_stats['cache_hits'] += 1
                cached_score = self._quality_cache[content_hash]
                if cached_score >= self.min_quality_score:
                    return cached_score
                else:
                    self.performance_stats['total_filtered'] += 1
                    logger.debug(f"🗑️ Filtering out result with low quality ({cached_score:.2f}): {result.title[:50]}...")
                    return None
            
            self.performance_stats['cache_misses'] += 1
            
            # Comprehensive quality analysis
            quality_metrics = await self._analyze_quality(result)
            
            # Check if score meets minimum threshold
            if quality_metrics.overall_score < self.min_quality_score:
                self.performance_stats['total_filtered'] += 1
                logger.debug(f"🗑️ Filtering out result with low quality ({quality_metrics.overall_score:.2f}): {result.title[:50]}...")
                return None
            
            # Cache the result
            if len(self._quality_cache) < self._max_cache_size:
                self._quality_cache[content_hash] = quality_metrics.overall_score
            
            # Update performance stats
            processing_time = (time.time() - start_time) * 1000
            self._update_performance_stats(processing_time)
            
            return quality_metrics.overall_score
            
        except Exception as e:
            logger.error(f"❌ Error in enhanced quality scoring: {e}")
            return 0.0  # Return 0 score if scoring fails
    
    def _get_content_hash(self, content: str, title: str) -> str:
        """Generate hash for content caching"""
        import hashlib
        content_sample = content[:500] if content else ""
        title_sample = title[:100] if title else ""
        hash_input = f"{content_sample}_{title_sample}"
        return hashlib.md5(hash_input.encode()).hexdigest()
    
    async def _analyze_quality(self, result: CrawlResult) -> QualityMetrics:
        """Enhanced quality analysis with NLP integration"""
        start_time = time.time()
        
        content = result.content.strip() if result.content else ""
        
        if not content:
            return QualityMetrics(
                overall_score=0.0,
                length_score=0.0,
                readability_score=0.0,
                structure_score=0.0,
                diversity_score=0.0,
                language_score=0.0,
                context_score=0.0,
                processing_time_ms=(time.time() - start_time) * 1000,
                language_detected="unk",  # Max 5 chars for Laravel validation
                has_maritime_context=False,
                has_geographic_context=False,
                has_organization_context=False
            )
        
        # Language detection
        language_detected = detect_language(content, "quality_scorer")
        
        # Calculate individual metrics
        length_score = self._calculate_enhanced_length_score(content)
        readability_score = self._calculate_enhanced_readability_score(content, language_detected)
        structure_score = self._calculate_enhanced_structure_score(content)
        diversity_score = self._calculate_enhanced_diversity_score(content)
        language_score = self._calculate_language_score(content, language_detected)
        context_score = self._calculate_context_score(content, language_detected)
        
        # Calculate overall score with enhanced weighting
        overall_score = (
            length_score * 0.2 +           # 20% length
            readability_score * 0.25 +     # 25% readability
            structure_score * 0.2 +        # 20% structure
            diversity_score * 0.15 +      # 15% diversity
            language_score * 0.1 +        # 10% language quality
            context_score * 0.1           # 10% domain context
        )
        
        # Context analysis using NLPConstants
        has_maritime_context = self._has_context(content, 'maritime')
        has_geographic_context = self._has_context(content, 'geographic')
        has_organization_context = self._has_context(content, 'organization')
        
        processing_time = (time.time() - start_time) * 1000
        
        return QualityMetrics(
            overall_score=min(overall_score, 1.0),
            length_score=length_score,
            readability_score=readability_score,
            structure_score=structure_score,
            diversity_score=diversity_score,
            language_score=language_score,
            context_score=context_score,
            processing_time_ms=processing_time,
            language_detected=language_detected,
            has_maritime_context=has_maritime_context,
            has_geographic_context=has_geographic_context,
            has_organization_context=has_organization_context
        )
    
    def _calculate_enhanced_length_score(self, content: str) -> float:
        """Enhanced length scoring with content type awareness"""
        length = len(content)
        word_count = len(content.split())
        
        # Multi-factor length scoring
        if word_count >= 1000:  # Full articles
            return 1.0
        elif word_count >= 500:  # Medium articles
            return 0.9
        elif word_count >= 200:  # Short articles
            return 0.7
        elif word_count >= 100:  # Brief summaries
            return 0.5
        elif word_count >= 50:   # Very brief
            return 0.3
        else:
            return 0.0
    
    def _calculate_enhanced_readability_score(self, content: str, language: str) -> float:
        """Enhanced readability scoring with language awareness"""
        sentences = self._compiled_patterns['sentence_end'].split(content)
        words = content.split()
        
        if not sentences or not words:
            return 0.0
        
        # Average sentence length (language-specific preferences)
        avg_sentence_length = len(words) / max(len(sentences), 1)
        
        # Language-specific optimal ranges
        if language == 'fr':
            # French tends to have longer sentences
            if 12 <= avg_sentence_length <= 25:
                sentence_score = 1.0
            elif 8 <= avg_sentence_length < 12:
                sentence_score = 0.8
            elif 25 < avg_sentence_length <= 35:
                sentence_score = 0.6
            else:
                sentence_score = 0.3
        else:
            # English optimal ranges
            if 10 <= avg_sentence_length <= 20:
                sentence_score = 1.0
            elif 5 <= avg_sentence_length < 10:
                sentence_score = 0.8
            elif 20 < avg_sentence_length <= 30:
                sentence_score = 0.6
            else:
                sentence_score = 0.3
        
        # Word diversity (unique words / total words)
        unique_words = len(set(word.lower() for word in words if len(word) > 2))
        diversity_ratio = unique_words / len(words) if words else 0
        
        if diversity_ratio >= 0.7:
            diversity_score = 1.0
        elif diversity_ratio >= 0.5:
            diversity_score = 0.7
        else:
            diversity_score = 0.3
        
        return (sentence_score + diversity_score) / 2
    
    def _calculate_enhanced_structure_score(self, content: str) -> float:
        """Enhanced structure scoring"""
        paragraphs = [p.strip() for p in self._compiled_patterns['paragraph_break'].split(content) if p.strip()]
        
        if not paragraphs:
            return 0.0
        
        # Paragraph structure scoring
        if len(paragraphs) >= 5:
            paragraph_score = 1.0
        elif len(paragraphs) >= 3:
            paragraph_score = 0.8
        elif len(paragraphs) == 2:
            paragraph_score = 0.6
        else:
            paragraph_score = 0.4
        
        # Sentence structure scoring
        sentences = self._compiled_patterns['sentence_end'].split(content)
        valid_sentences = [s.strip() for s in sentences if len(s.strip()) > 10]
        
        if len(valid_sentences) >= 5:
            sentence_score = 1.0
        elif len(valid_sentences) >= 3:
            sentence_score = 0.8
        elif len(valid_sentences) >= 2:
            sentence_score = 0.6
        else:
            sentence_score = 0.3
        
        # Check for proper capitalization and punctuation
        capitalization_score = self._check_capitalization(content)
        
        return (paragraph_score + sentence_score + capitalization_score) / 3
    
    def _check_capitalization(self, content: str) -> float:
        """Check proper capitalization"""
        sentences = self._compiled_patterns['sentence_end'].split(content)
        if not sentences:
            return 0.0
        
        proper_caps = 0
        for sentence in sentences:
            sentence = sentence.strip()
            if sentence and sentence[0].isupper():
                proper_caps += 1
        
        return proper_caps / max(len(sentences), 1) if sentences else 0.0
    
    def _calculate_enhanced_diversity_score(self, content: str) -> float:
        """Enhanced diversity scoring"""
        words = content.lower().split()
        if len(words) < 10:
            return 0.0
        
        # Calculate word frequency
        word_freq = Counter(word for word in words if len(word) > 3)
        
        if not word_freq:
            return 0.0
        
        # Check for over-repetition
        max_freq = max(word_freq.values())
        total_words = len(words)
        
        if max_freq > total_words * 0.15:  # More than 15% repetition
            return 0.1
        elif max_freq > total_words * 0.1:  # More than 10% repetition
            return 0.3
        elif max_freq > total_words * 0.05:  # More than 5% repetition
            return 0.6
        else:
            return 1.0
    
    def _calculate_language_score(self, content: str, language: str) -> float:
        """Calculate language quality score"""
        if language == 'unknown' or language == 'unk':
            return 0.5
        
        # Check for language-specific indicators
        if language == 'fr':
            # French indicators
            french_indicators = ['le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'à', 'au', 'aux']
            french_count = sum(1 for word in content.lower().split() if word in french_indicators)
            return min(french_count * 0.1, 1.0)
        else:
            # English indicators
            english_indicators = ['the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with']
            english_count = sum(1 for word in content.lower().split() if word in english_indicators)
            return min(english_count * 0.1, 1.0)
    
    def _calculate_context_score(self, content: str, language: str) -> float:
        """Calculate domain context score using NLPConstants"""
        content_lower = content.lower()
        
        # Maritime context
        maritime_terms = self.nlp_constants.get_maritime_terms(language)
        maritime_matches = sum(1 for term in maritime_terms if term.lower() in content_lower)
        
        # Geographic context
        geo_terms = self.nlp_constants.get_geographic_terms(language)
        geo_matches = sum(1 for term in geo_terms if term.lower() in content_lower)
        
        # Organization context
        org_terms = self.nlp_constants.get_organization_terms(language)
        org_matches = sum(1 for term in org_terms if term.lower() in content_lower)
        
        # Calculate context score
        total_matches = maritime_matches + geo_matches + org_matches
        if total_matches > 0:
            return min(total_matches * 0.1, 1.0)
        
        return 0.0
    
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
            'cache_size': len(self._quality_cache)
        }
    
    def clear_cache(self):
        """Clear quality cache"""
        self._quality_cache.clear()
        logger.info("🧹 Quality scorer cache cleared")
    
    def get_quality_analysis(self, result: CrawlResult) -> Dict[str, Any]:
        """Get detailed quality analysis"""
        import asyncio
        
        async def get_analysis():
            metrics = await self._analyze_quality(result)
            return {
                'overall_score': metrics.overall_score,
                'length_score': metrics.length_score,
                'readability_score': metrics.readability_score,
                'structure_score': metrics.structure_score,
                'diversity_score': metrics.diversity_score,
                'language_score': metrics.language_score,
                'context_score': metrics.context_score,
                'language_detected': metrics.language_detected,
                'has_maritime_context': metrics.has_maritime_context,
                'has_geographic_context': metrics.has_geographic_context,
                'has_organization_context': metrics.has_organization_context,
                'processing_time_ms': metrics.processing_time_ms,
                'metrics': {
                    'content_length': len(result.content) if result.content else 0,
                    'word_count': len(result.content.split()) if result.content else 0,
                    'sentence_count': len(self._compiled_patterns['sentence_end'].split(result.content)) if result.content else 0,
                    'paragraph_count': len([p for p in self._compiled_patterns['paragraph_break'].split(result.content) if p.strip()]) if result.content else 0
                }
            }
        
        return asyncio.run(get_analysis())
