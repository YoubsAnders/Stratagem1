"""
Optimized Sentiment Analyzer for Smart Analysis Pipeline
========================================================

Enhanced sentiment analysis with NLP integration, multilingual support, and performance optimization.
"""

import logging
import re
import time
from typing import Dict, Any, Optional, List, Tuple
from dataclasses import dataclass
from collections import Counter
from core.models import CrawlResult, SentimentType
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class SentimentMetrics:
    """Enhanced sentiment metrics"""
    sentiment_type: SentimentType
    sentiment_score: float
    confidence: float
    language_detected: str
    processing_time_ms: float
    positive_words: List[str]
    negative_words: List[str]
    intensity_score: float
    context_score: float

class SentimentAnalyzer:
    """Optimized sentiment analyzer with enhanced features and performance"""
    
    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.confidence_threshold = getattr(config.crawler, 'sentiment_confidence_threshold', 0.6) if config else 0.6
        
        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Performance tracking
        self.performance_stats = {
            'total_processed': 0,
            'avg_processing_time': 0.0,
            'cache_hits': 0,
            'cache_misses': 0,
            'language_distribution': {'en': 0, 'fr': 0, 'unk': 0}  # Max 5 chars for Laravel validation
        }
        
        # Caching for repeated content
        self._sentiment_cache = {}
        self._max_cache_size = 1000
        
        # Pre-compiled patterns for performance
        self._compiled_patterns = self._compile_patterns()
        
        # Enhanced sentiment lexicons with French support
        self._sentiment_lexicons = self._load_sentiment_lexicons()
        
        logger.info("✅ Sentiment Analyzer initialized")
    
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
            'word_boundary': re.compile(r'\b\w+\b'),
            'negation': re.compile(r'\b(?:not|no|never|neither|nor|n\'t|pas|ne|jamais|aucun|rien)\b', re.IGNORECASE),
            'intensity': re.compile(r'\b(?:very|extremely|highly|significantly|dramatically|très|extrêmement|fortement|considérablement)\b', re.IGNORECASE),
            'punctuation': re.compile(r'[.!?]+'),
            'html_tags': re.compile(r'<[^>]+>')
        }
    
    def _load_sentiment_lexicons(self) -> Dict[str, Dict[str, set]]:
        """Load enhanced sentiment lexicons with French support"""
        return {
            'en': {
                'positive': {
                    'good', 'great', 'excellent', 'amazing', 'wonderful', 'fantastic', 'outstanding',
                    'positive', 'success', 'growth', 'profit', 'increase', 'improve', 'better',
                    'win', 'victory', 'achievement', 'breakthrough', 'innovation', 'leading',
                    'strong', 'robust', 'stable', 'secure', 'reliable', 'trusted', 'popular',
                    'effective', 'efficient', 'productive', 'successful', 'profitable', 'profitable',
                    'expansion', 'development', 'progress', 'advancement', 'improvement', 'enhancement'
                },
                'negative': {
                    'bad', 'terrible', 'awful', 'horrible', 'disaster', 'failure', 'loss',
                    'negative', 'decline', 'decrease', 'worse', 'problem', 'issue', 'crisis',
                    'risk', 'danger', 'threat', 'concern', 'worry', 'fear', 'anxiety',
                    'weak', 'poor', 'unreliable', 'unstable', 'uncertain', 'doubtful',
                    'ineffective', 'inefficient', 'unproductive', 'unsuccessful', 'unprofitable',
                    'contraction', 'recession', 'downturn', 'setback', 'obstacle', 'challenge'
                },
                'neutral': {
                    'announce', 'report', 'statement', 'update', 'information', 'data',
                    'analysis', 'study', 'research', 'survey', 'review', 'assessment',
                    'development', 'progress', 'status', 'condition', 'situation', 'circumstance'
                }
            },
            'fr': {
                'positive': {
                    'bon', 'bonne', 'excellent', 'excellente', 'merveilleux', 'merveilleuse',
                    'fantastique', 'formidable', 'exceptionnel', 'exceptionnelle', 'positif', 'positive',
                    'succès', 'croissance', 'profit', 'augmentation', 'amélioration', 'mieux',
                    'victoire', 'réussite', 'innovation', 'leader', 'fort', 'forte', 'robuste',
                    'stable', 'sûr', 'sûre', 'fiable', 'fiable', 'populaire', 'efficace',
                    'productif', 'productif', 'rentable', 'expansion', 'développement', 'progrès'
                },
                'negative': {
                    'mauvais', 'mauvaise', 'terrible', 'affreux', 'affreuse', 'horrible',
                    'désastre', 'échec', 'perte', 'négatif', 'négative', 'déclin', 'diminution',
                    'pire', 'problème', 'crise', 'risque', 'danger', 'menace', 'inquiétude',
                    'faible', 'pauvre', 'peu fiable', 'instable', 'incertain', 'incertaine',
                    'inefficace', 'improductif', 'improductif', 'non rentable', 'contraction',
                    'récession', 'recul', 'obstacle', 'défi'
                },
                'neutral': {
                    'annoncer', 'rapport', 'déclaration', 'mise à jour', 'information', 'données',
                    'analyse', 'étude', 'recherche', 'enquête', 'examen', 'évaluation',
                    'développement', 'progrès', 'statut', 'condition', 'situation', 'circonstance'
                }
            }
        }
    
    async def analyze_sentiment(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Enhanced sentiment analysis with caching and comprehensive analysis"""
        start_time = time.time()
        
        try:
            if not result.content:
                return None
            
            # Check cache first
            content_hash = self._get_content_hash(result.content)
            if content_hash in self._sentiment_cache:
                self.performance_stats['cache_hits'] += 1
                cached_result = self._sentiment_cache[content_hash]
                result.sentiment = cached_result['sentiment_type']
                return cached_result
            
            self.performance_stats['cache_misses'] += 1
            
            # Comprehensive sentiment analysis
            sentiment_metrics = await self._analyze_sentiment_comprehensive(result)
            
            # Create analysis result
            analysis = {
                'sentiment_type': sentiment_metrics.sentiment_type.value,
                'sentiment_score': sentiment_metrics.sentiment_score,
                'confidence': sentiment_metrics.confidence,
                'language_detected': sentiment_metrics.language_detected,
                'positive_words': sentiment_metrics.positive_words,
                'negative_words': sentiment_metrics.negative_words,
                'intensity_score': sentiment_metrics.intensity_score,
                'context_score': sentiment_metrics.context_score,
                'analysis_method': 'enhanced_multilingual',
                'processing_time_ms': sentiment_metrics.processing_time_ms,
                'analyzed_at': result.captured_at.isoformat() if result.captured_at else None
            }
            
            # Update the result's sentiment
            result.sentiment = sentiment_metrics.sentiment_type
            
            # Cache the result
            if len(self._sentiment_cache) < self._max_cache_size:
                self._sentiment_cache[content_hash] = analysis
            
            # Update performance stats
            processing_time = (time.time() - start_time) * 1000
            self._update_performance_stats(processing_time, sentiment_metrics.language_detected)
            
            return analysis
            
        except Exception as e:
            logger.error(f"❌ Error in enhanced sentiment analysis: {e}")
            return None
    
    def _get_content_hash(self, content: str) -> str:
        """Generate hash for content caching"""
        import hashlib
        content_sample = content[:500] if content else ""
        return hashlib.md5(content_sample.encode()).hexdigest()
    
    async def _analyze_sentiment_comprehensive(self, result: CrawlResult) -> SentimentMetrics:
        """Comprehensive sentiment analysis with multilingual support"""
        start_time = time.time()
        
        content = result.content.strip()
        
        # Language detection
        language_detected = detect_language(content, "sentiment_analyzer")
        
        # Enhanced sentiment scoring
        sentiment_score = self._calculate_enhanced_sentiment_score(content, language_detected)
        
        # Sentiment classification
        sentiment_type = self._classify_sentiment(sentiment_score)
        
        # Confidence calculation
        confidence = self._calculate_enhanced_confidence(content, sentiment_score, language_detected)
        
        # Extract sentiment words
        positive_words, negative_words = self._extract_sentiment_words(content, language_detected)
        
        # Calculate intensity score
        intensity_score = self._calculate_intensity_score(content, language_detected)
        
        # Calculate context score using NLPConstants
        context_score = self._calculate_context_score(content, language_detected)
        
        processing_time = (time.time() - start_time) * 1000
        
        return SentimentMetrics(
            sentiment_type=sentiment_type,
            sentiment_score=sentiment_score,
            confidence=confidence,
            language_detected=language_detected,
            processing_time_ms=processing_time,
            positive_words=positive_words,
            negative_words=negative_words,
            intensity_score=intensity_score,
            context_score=context_score
        )
    
    def _calculate_enhanced_sentiment_score(self, content: str, language: str) -> float:
        """Enhanced sentiment scoring with negation and context handling"""
        if not content:
            return 0.0
        
        # Clean content
        content_clean = self._compiled_patterns['html_tags'].sub('', content)
        content_lower = content_clean.lower()
        
        # Get sentiment lexicon for detected language
        lexicon = self._sentiment_lexicons.get(language, self._sentiment_lexicons['en'])
        
        # Extract words
        words = self._compiled_patterns['word_boundary'].findall(content_lower)
        
        if not words:
            return 0.0
        
        # Calculate sentiment with negation handling
        positive_score = 0.0
        negative_score = 0.0
        
        for i, word in enumerate(words):
            word_score = 0.0
            
            if word in lexicon['positive']:
                word_score = 1.0
            elif word in lexicon['negative']:
                word_score = -1.0
            
            if word_score != 0.0:
                # Check for negation
                negation_context = self._check_negation_context(words, i)
                if negation_context:
                    word_score *= -1.0
                
                # Check for intensity
                intensity_context = self._check_intensity_context(words, i)
                if intensity_context:
                    word_score *= 1.5
                
                if word_score > 0:
                    positive_score += word_score
                else:
                    negative_score += abs(word_score)
        
        # Calculate final score
        total_sentiment_words = positive_score + negative_score
        if total_sentiment_words == 0:
            return 0.0
        
        score = (positive_score - negative_score) / total_sentiment_words
        return max(-1.0, min(1.0, score))
    
    def _check_negation_context(self, words: List[str], word_index: int) -> bool:
        """Check if word is in negation context"""
        # Check previous 3 words for negation
        start = max(0, word_index - 3)
        context_words = words[start:word_index]
        
        negation_words = ['not', 'no', 'never', 'neither', 'nor', "n't", 'pas', 'ne', 'jamais', 'aucun', 'rien']
        return any(word in negation_words for word in context_words)
    
    def _check_intensity_context(self, words: List[str], word_index: int) -> bool:
        """Check if word is in intensity context"""
        # Check previous 2 words for intensity
        start = max(0, word_index - 2)
        context_words = words[start:word_index]
        
        intensity_words = ['very', 'extremely', 'highly', 'significantly', 'dramatically', 'très', 'extrêmement', 'fortement']
        return any(word in intensity_words for word in context_words)
    
    def _classify_sentiment(self, score: float) -> SentimentType:
        """Classify sentiment based on enhanced scoring"""
        if score >= 0.15:  # Slightly lower threshold for better recall
            return SentimentType.POSITIVE
        elif score <= -0.15:
            return SentimentType.NEGATIVE
        else:
            return SentimentType.NEUTRAL
    
    def _calculate_enhanced_confidence(self, content: str, score: float, language: str) -> float:
        """Enhanced confidence calculation with language awareness"""
        if not content:
            return 0.0
        
        content_lower = content.lower()
        words = self._compiled_patterns['word_boundary'].findall(content_lower)
        
        if not words:
            return 0.0
        
        # Get sentiment lexicon
        lexicon = self._sentiment_lexicons.get(language, self._sentiment_lexicons['en'])
        
        # Count sentiment words
        sentiment_words = sum(1 for word in words if word in lexicon['positive'] or word in lexicon['negative'])
        
        # Word confidence
        word_confidence = min(sentiment_words / max(len(words), 1), 1.0)
        
        # Score confidence
        score_confidence = abs(score)
        
        # Language confidence (boost for detected language)
        language_confidence = 1.0 if language not in ['unknown', 'unk'] else 0.8
        
        # Combined confidence
        confidence = (word_confidence + score_confidence + language_confidence) / 3
        
        return min(confidence, 1.0)
    
    def _extract_sentiment_words(self, content: str, language: str) -> Tuple[List[str], List[str]]:
        """Extract sentiment words from content"""
        if not content:
            return [], []
        
        content_lower = content.lower()
        lexicon = self._sentiment_lexicons.get(language, self._sentiment_lexicons['en'])
        
        positive_words = [word for word in lexicon['positive'] if word in content_lower]
        negative_words = [word for word in lexicon['negative'] if word in content_lower]
        
        return positive_words, negative_words
    
    def _calculate_intensity_score(self, content: str, language: str) -> float:
        """Calculate intensity score based on intensity indicators"""
        if not content:
            return 0.0
        
        content_lower = content.lower()
        intensity_matches = self._compiled_patterns['intensity'].findall(content_lower)
        
        return min(len(intensity_matches) * 0.2, 1.0)
    
    def _calculate_context_score(self, content: str, language: str) -> float:
        """Calculate context score using NLPConstants"""
        if not content:
            return 0.0
        
        content_lower = content.lower()
        
        # Get domain-specific terms
        maritime_terms = self.nlp_constants.get_maritime_terms(language)
        geo_terms = self.nlp_constants.get_geographic_terms(language)
        org_terms = self.nlp_constants.get_organization_terms(language)
        
        # Count domain-specific matches
        maritime_matches = sum(1 for term in maritime_terms if term.lower() in content_lower)
        geo_matches = sum(1 for term in geo_terms if term.lower() in content_lower)
        org_matches = sum(1 for term in org_terms if term.lower() in content_lower)
        
        total_matches = maritime_matches + geo_matches + org_matches
        return min(total_matches * 0.1, 1.0)
    
    def _update_performance_stats(self, processing_time: float, language: str):
        """Update performance statistics"""
        self.performance_stats['total_processed'] += 1
        
        # Update average processing time
        current_avg = self.performance_stats['avg_processing_time']
        total_processed = self.performance_stats['total_processed']
        
        self.performance_stats['avg_processing_time'] = (
            (current_avg * (total_processed - 1) + processing_time) / total_processed
        )
        
        # Update language distribution
        if language in self.performance_stats['language_distribution']:
            self.performance_stats['language_distribution'][language] += 1
    
    def get_performance_stats(self) -> Dict[str, Any]:
        """Get performance statistics"""
        cache_hit_rate = (
            self.performance_stats['cache_hits'] / 
            max(self.performance_stats['total_processed'], 1) * 100
        )
        
        return {
            **self.performance_stats,
            'cache_hit_rate': f"{cache_hit_rate:.1f}%",
            'cache_size': len(self._sentiment_cache)
        }
    
    def clear_cache(self):
        """Clear sentiment cache"""
        self._sentiment_cache.clear()
        logger.info("🧹 Sentiment analyzer cache cleared")
    
    def get_sentiment_summary(self, result: CrawlResult) -> Dict[str, Any]:
        """Get enhanced sentiment summary"""
        if not result.content:
            return {'sentiment': 'unk', 'confidence': 0.0}  # Max 5 chars for Laravel validation
        
        language = detect_language(result.content, "sentiment_analyzer")
        sentiment_score = self._calculate_enhanced_sentiment_score(result.content, language)
        sentiment_type = self._classify_sentiment(sentiment_score)
        confidence = self._calculate_enhanced_confidence(result.content, sentiment_score, language)
        positive_words, negative_words = self._extract_sentiment_words(result.content, language)
        
        return {
            'sentiment': sentiment_type.value,
            'score': sentiment_score,
            'confidence': confidence,
            'language_detected': language,
            'positive_words': positive_words,
            'negative_words': negative_words,
            'has_sentiment_words': len(positive_words) + len(negative_words) > 0
        }

        language = detect_language(result.content, "sentiment_analyzer")
        sentiment_score = self._calculate_enhanced_sentiment_score(result.content, language)
        sentiment_type = self._classify_sentiment(sentiment_score)
        confidence = self._calculate_enhanced_confidence(result.content, sentiment_score, language)
        positive_words, negative_words = self._extract_sentiment_words(result.content, language)
        
        return {
            'sentiment': sentiment_type.value,
            'score': sentiment_score,
            'confidence': confidence,
            'language_detected': language,
            'positive_words': positive_words,
            'negative_words': negative_words,
            'has_sentiment_words': len(positive_words) + len(negative_words) > 0
        }
