"""
Optimized Semantic Matcher

This is an optimized version of the semantic matcher with performance improvements,
better accuracy, and enhanced features.
"""

import spacy
import logging
from typing import List, Dict, Tuple, Optional
from dataclasses import dataclass
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import numpy as np
import re
from collections import Counter
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class SemanticMatchResult:
    """Enhanced result of semantic matching analysis"""
    is_relevant: bool
    similarity_score: float
    entity_score: float
    combined_score: float
    entities_found: List[str]
    keyword_matches: List[str]
    confidence: float
    geographic_score: float = 0.0
    topic_score: float = 0.0
    language_detected: str = "unknown"
    processing_time_ms: float = 0.0

class SpacySemanticMatcher:
    """Optimized semantic matcher with enhanced accuracy and performance"""
    
    def __init__(self, api_client: Optional[NLPConstantsAPI] = None, use_api: bool = False):
        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Optimized TF-IDF vectorizer with better parameters
        self.tfidf_vectorizer = TfidfVectorizer(
            max_features=2000,  # Increased for better coverage
            stop_words=None,
            ngram_range=(1, 3),  # Include trigrams for better context
            min_df=1,
            max_df=0.9,  # Slightly more restrictive
            sublinear_tf=True,  # Use sublinear TF scaling
            use_idf=True,
            smooth_idf=True
        )
        
        # Cached models for better performance
        self.en_nlp = None
        self.fr_nlp = None
        self._load_models()
        
        # Cached patterns for faster processing
        self._compiled_patterns = self._compile_patterns()
        
        # Performance tracking
        self.performance_stats = {
            'total_queries': 0,
            'avg_processing_time': 0.0,
            'cache_hits': 0,
            'cache_misses': 0
        }
        
        # Caching for repeated queries
        self._similarity_cache = {}
        self._max_cache_size = 1000
        
        logger.info("✅ SpacySemanticMatcher initialized")
    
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
    
    def _load_models(self):
        """Load spaCy models with error handling"""
        try:
            self.en_nlp = spacy.load("en_core_web_sm")
            self.fr_nlp = spacy.load("fr_core_news_sm")
            logger.info("✅ SpaCy models loaded (English + French)")
        except OSError as e:
            logger.warning(f"⚠️ SpaCy models not found: {e}")
            logger.info("💡 Install with: python -m spacy download en_core_web_sm fr_core_news_sm")
    
    def _compile_patterns(self) -> Dict[str, re.Pattern]:
        """Pre-compile regex patterns for better performance"""
        return {
            'url': re.compile(r'https?://[^\s]+'),
            'email': re.compile(r'\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b'),
            'phone': re.compile(r'\b\d{3}[-.]?\d{3}[-.]?\d{4}\b'),
            'number': re.compile(r'\b\d+(?:\.\d+)?\b'),
            'maritime_terms': self._build_maritime_pattern()
        }
    
    def _build_maritime_pattern(self) -> re.Pattern:
        """Build maritime terms pattern from NLP constants"""
        maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        pattern = r'\b(?:' + '|'.join(re.escape(term) for term in maritime_terms) + r')\b'
        return re.compile(pattern, re.IGNORECASE)
    
    def setup(self, keywords: List[str]) -> None:
        """Enhanced setup with better keyword processing"""
        import time
        start_time = time.time()
        
        self.keywords = [kw.lower().strip() for kw in keywords if kw.strip()]
        
        if not self.keywords:
            logger.warning("⚠️ No keywords provided for semantic matcher")
            return
        
        # Enhanced keyword preprocessing
        self.keywords = self._preprocess_keywords(self.keywords)
        
        # Fit TF-IDF with enhanced training data
        self._fit_enhanced_tfidf()
        
        # Pre-compute keyword patterns for faster matching
        self._keyword_patterns = self._create_keyword_patterns()
        
        setup_time = (time.time() - start_time) * 1000
        logger.info(f"✅ Semantic matcher setup completed in {setup_time:.2f}ms with {len(self.keywords)} keywords")
    
    def _preprocess_keywords(self, keywords: List[str]) -> List[str]:
        """Enhanced keyword preprocessing with French translations from NLP constants"""
        processed = []
        
        # Get French translations from NLP constants
        french_translations = self.nlp_constants.get_french_translations()
        
        for keyword in keywords:
            # Remove extra whitespace and normalize
            keyword = re.sub(r'\s+', ' ', keyword.strip())
            
            # Handle compound keywords
            if ' ' in keyword:
                # Add individual words as well
                words = keyword.split()
                processed.extend(words)
                processed.append(keyword)  # Keep original phrase
                
                # Add French translations for compound terms
                for word in words:
                    if word.lower() in french_translations:
                        processed.extend(french_translations[word.lower()])
            else:
                processed.append(keyword)
                # Add French translations for single words
                if keyword.lower() in french_translations:
                    processed.extend(french_translations[keyword.lower()])
        
        # Add common maritime terms from NLP constants
        maritime_terms = self.nlp_constants.get_maritime_boost_terms()
        processed.extend(maritime_terms)
        
        # Remove duplicates while preserving order
        seen = set()
        unique_keywords = []
        for kw in processed:
            if kw.lower() not in seen:
                seen.add(kw.lower())
                unique_keywords.append(kw)
        
        return unique_keywords
    
    def _fit_enhanced_tfidf(self):
        """Enhanced TF-IDF fitting with better training data"""
        try:
            # Start with keywords as primary training data
            training_texts = self.keywords.copy()
            
            # Add domain-specific context
            maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
            if maritime_terms:
                training_texts.append(" ".join(maritime_terms))
            
            # Add additional maritime context for better matching
            additional_maritime = [
                "port maritime shipping cargo container terminal dock quai",
                "portuaire naval transport maritime fret conteneur embarcadère",
                "navire bateau vessel ship boat logistique logistics",
                "importation exportation import export trafic circulation",
                "flux import export port maritime terminal conteneur"
            ]
            training_texts.extend(additional_maritime)
            
            # Add geographic context
            geo_terms = self.nlp_constants.get_geographic_terms('en') + self.nlp_constants.get_geographic_terms('fr')
            if geo_terms:
                training_texts.append(" ".join(geo_terms))
            
            # Add organization context
            org_terms = self.nlp_constants.get_organization_terms('en') + self.nlp_constants.get_organization_terms('fr')
            if org_terms:
                training_texts.append(" ".join(org_terms))
            
            # Fit the vectorizer
            self.keyword_tfidf_matrix = self.tfidf_vectorizer.fit_transform(training_texts)
            self.is_fitted = True
            
            logger.info(f"✅ Enhanced TF-IDF fitted on {len(training_texts)} training texts")
            
        except Exception as e:
            logger.error(f"❌ Error fitting enhanced TF-IDF: {e}")
            self.is_fitted = False
    
    def _create_keyword_patterns(self) -> List[re.Pattern]:
        """Create compiled regex patterns for keywords with better multi-word handling"""
        patterns = []
        for keyword in self.keywords:
            # Escape special regex characters
            escaped_keyword = re.escape(keyword)
            
            # For multi-word phrases, create flexible patterns
            if ' ' in keyword:
                # Allow for variations in spacing and punctuation
                words = keyword.split()
                if len(words) == 2:
                    # Two-word phrases: allow flexible spacing
                    pattern = re.compile(rf'\b{re.escape(words[0])}\s+{re.escape(words[1])}\b', re.IGNORECASE)
                elif len(words) == 3:
                    # Three-word phrases: allow flexible spacing
                    pattern = re.compile(rf'\b{re.escape(words[0])}\s+{re.escape(words[1])}\s+{re.escape(words[2])}\b', re.IGNORECASE)
                else:
                    # General multi-word pattern
                    flexible_pattern = r'\s+'.join(re.escape(word) for word in words)
                    pattern = re.compile(rf'\b{flexible_pattern}\b', re.IGNORECASE)
            else:
                # Single word: exact match
                pattern = re.compile(rf'\b{escaped_keyword}\b', re.IGNORECASE)
            
            patterns.append(pattern)
        return patterns
    
    def calculate_similarity(self, text: str) -> float:
        """Optimized similarity calculation with caching"""
        import time
        start_time = time.time()
        
        # Check cache first
        text_hash = hash(text[:500])  # Use first 500 chars as cache key
        if text_hash in self._similarity_cache:
            self.performance_stats['cache_hits'] += 1
            return self._similarity_cache[text_hash]
        
        self.performance_stats['cache_misses'] += 1
        
        if not self.is_fitted or self.keyword_tfidf_matrix is None:
            score = self._fallback_keyword_similarity(text)
        else:
            score = self._calculate_tfidf_similarity(text)
        
        # Cache the result
        if len(self._similarity_cache) < self._max_cache_size:
            self._similarity_cache[text_hash] = score
        
        # Update performance stats
        processing_time = (time.time() - start_time) * 1000
        self._update_performance_stats(processing_time)
        
        return score
    
    def _calculate_tfidf_similarity(self, text: str) -> float:
        """Enhanced TF-IDF similarity calculation with multilingual support"""
        try:
            # Preprocess text
            text_processed = self._preprocess_text(text)
            
            # Transform text using fitted TF-IDF vectorizer
            text_tfidf = self.tfidf_vectorizer.transform([text_processed])
            
            # Calculate similarity with keyword TF-IDF matrix
            similarities = cosine_similarity(text_tfidf, self.keyword_tfidf_matrix)[0]
            
            # Use weighted average instead of just max
            if len(similarities) > 0:
                # Weight by keyword importance
                weights = np.ones(len(similarities))
                weights[:len(self.keywords)] *= 1.5  # Boost keyword weights
                
                weighted_similarity = np.average(similarities, weights=weights)
                
                # Boost for direct keyword matches
                direct_boost = self._calculate_direct_match_boost(text_processed)
                
                # Additional boost for maritime content
                maritime_boost = self._calculate_maritime_boost(text_processed)
                
                final_score = min(weighted_similarity * (1 + direct_boost + maritime_boost), 1.0)
                
                return float(final_score)
            
            # Fallback to maritime-aware similarity if TF-IDF fails
            return self._fallback_keyword_similarity(text)
            
        except Exception as e:
            logger.debug(f"TF-IDF similarity failed: {e}")
            return self._fallback_keyword_similarity(text)
    
    def _preprocess_text(self, text: str) -> str:
        """Enhanced text preprocessing with better content preservation"""
        # Remove URLs, emails, phone numbers
        text = self._compiled_patterns['url'].sub('', text)
        text = self._compiled_patterns['email'].sub('', text)
        text = self._compiled_patterns['phone'].sub('', text)
        
        # Normalize whitespace but preserve important punctuation
        text = re.sub(r'\s+', ' ', text.strip())
        
        # Increase length limit for better keyword matching
        # Keep more content to catch keywords that might appear later in the text
        return text[:5000] if len(text) > 5000 else text
    
    def _calculate_direct_match_boost(self, text: str) -> float:
        """Calculate boost factor for direct keyword matches"""
        text_lower = text.lower()
        direct_matches = 0
        
        for pattern in self._keyword_patterns:
            if pattern.search(text_lower):
                direct_matches += 1
        
        # Calculate boost factor
        if direct_matches > 0:
            boost_factor = min(direct_matches * 0.1, 0.5)  # Max 50% boost
            return boost_factor
        
        return 0.0
    
    def _calculate_maritime_boost(self, text: str) -> float:
        """Calculate boost factor for maritime content"""
        text_lower = text.lower()
        
        # Maritime terms from NLP constants
        maritime_terms = self.nlp_constants.get_maritime_boost_terms()
        
        maritime_matches = sum(1 for term in maritime_terms if term in text_lower)
        
        # Calculate boost factor (max 30% boost)
        if maritime_matches > 0:
            boost_factor = min(maritime_matches * 0.05, 0.3)
            return boost_factor
        
        return 0.0
    
    def _fallback_keyword_similarity(self, text: str) -> float:
        """Enhanced fallback similarity calculation with better maritime matching"""
        text_lower = text.lower()
        
        # Direct keyword matches (highest weight)
        direct_matches = sum(1 for keyword in self.keywords if keyword.lower() in text_lower)
        direct_score = direct_matches / len(self.keywords) if self.keywords else 0
        
        # Enhanced maritime term matching from NLP constants
        maritime_terms = self.nlp_constants.get_maritime_boost_terms()
        maritime_matches = sum(1 for term in maritime_terms if term in text_lower)
        maritime_score = min(maritime_matches * 0.1, 0.5)  # Max 50% boost for maritime terms
        
        # Domain context scoring
        domain_score = self._calculate_domain_score(text_lower)
        
        # Language-specific scoring
        language_score = self._calculate_language_score(text_lower)
        
        # Combine scores with weights (boost maritime content)
        total_score = (
            direct_score * 0.5 +      # 50% weight for direct matches
            maritime_score * 0.3 +     # 30% weight for maritime terms
            domain_score * 0.15 +     # 15% weight for domain context
            language_score * 0.05     # 5% weight for language context
        )
        
        return min(total_score, 1.0)
    
    def _calculate_domain_score(self, text_lower: str) -> float:
        """Calculate domain-specific relevance score"""
        maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        maritime_matches = sum(1 for term in maritime_terms if term.lower() in text_lower)
        
        geo_terms = self.nlp_constants.get_geographic_terms('en') + self.nlp_constants.get_geographic_terms('fr')
        geo_matches = sum(1 for term in geo_terms if term.lower() in text_lower)
        
        # Normalize scores
        maritime_score = min(maritime_matches * 0.05, 0.3)
        geo_score = min(geo_matches * 0.03, 0.2)
        
        return maritime_score + geo_score
    
    def _calculate_language_score(self, text_lower: str) -> float:
        """Calculate language-specific relevance score"""
        # Detect language
        detected_lang = detect_language(text_lower, "semantic_matcher", self.en_nlp)
        
        # Get language-specific terms
        if detected_lang == 'fr':
            terms = self.nlp_constants.get_maritime_terms('fr')
        else:
            terms = self.nlp_constants.get_maritime_terms('en')
        
        matches = sum(1 for term in terms if term.lower() in text_lower)
        return min(matches * 0.02, 0.1)
    
    def _update_performance_stats(self, processing_time: float):
        """Update performance statistics"""
        self.performance_stats['total_queries'] += 1
        
        # Update average processing time
        current_avg = self.performance_stats['avg_processing_time']
        total_queries = self.performance_stats['total_queries']
        
        self.performance_stats['avg_processing_time'] = (
            (current_avg * (total_queries - 1) + processing_time) / total_queries
        )
    
    def get_performance_stats(self) -> Dict[str, any]:
        """Get performance statistics"""
        cache_hit_rate = (
            self.performance_stats['cache_hits'] / 
            max(self.performance_stats['total_queries'], 1) * 100
        )
        
        return {
            **self.performance_stats,
            'cache_hit_rate': f"{cache_hit_rate:.1f}%",
            'cache_size': len(self._similarity_cache)
        }
    
    def clear_cache(self):
        """Clear similarity cache"""
        self._similarity_cache.clear()
        logger.info("🧹 Similarity cache cleared")
    
    def _is_ui_content(self, text: str) -> bool:
        """Check if content is UI elements or navigation"""
        return self.nlp_constants.is_ui_content(text)
    
    def calculate_enhanced_score(self, text: str) -> SemanticMatchResult:
        """Enhanced comprehensive relevance scoring"""
        import time
        start_time = time.time()
        
        # Filter out UI elements and navigation content
        if self._is_ui_content(text):
            return SemanticMatchResult(
                is_relevant=False,
                similarity_score=0.0,
                entity_score=0.0,
                topic_score=0.0,
                geographic_score=0.0,
                combined_score=0.0,
                confidence=0.0,
                keyword_matches=[],
                entities_found=[],
                processing_time_ms=(time.time() - start_time) * 1000
            )
        
        # Detect language
        detected_lang = detect_language(text, "semantic_matcher", self.en_nlp)
        
        # Calculate similarity
        similarity_score = self.calculate_similarity(text)
        
        # Enhanced entity analysis
        entity_score, entities_found = self._analyze_entities_enhanced(text, detected_lang)
        
        # Topic analysis
        topic_score = self._analyze_topics(text, detected_lang)
        
        # Geographic analysis
        geographic_score = self._analyze_geography(text, detected_lang)
        
        # Find keyword matches
        keyword_matches = self._find_keyword_matches_enhanced(text)
        
        # Calculate combined score with weights
        combined_score = (
            similarity_score * 0.4 +      # 40% semantic similarity
            entity_score * 0.25 +         # 25% entity relevance
            topic_score * 0.2 +           # 20% topic relevance
            geographic_score * 0.15       # 15% geographic relevance
        )
        
        # Calculate confidence
        confidence = self._calculate_confidence(
            similarity_score, entity_score, topic_score, geographic_score, len(keyword_matches)
        )
        
        # Determine relevance - much lower threshold for direct matches
        # Check for direct keyword matches first
        direct_keyword_matches = self._find_keyword_matches_enhanced(text)
        has_direct_match = len(direct_keyword_matches) > 0
        
        # Debug logging
        logger.debug(f"🔍 Keyword matching: {len(direct_keyword_matches)} direct matches found")
        if direct_keyword_matches:
            logger.debug(f"🎯 Direct matches: {direct_keyword_matches}")
        logger.debug(f"📊 Scores: similarity={similarity_score:.3f}, combined={combined_score:.3f}")
        
        # Get keywords for validation
        keywords_to_search = [keyword.lower() for keyword in self.keywords]
        
        # Check for strict phrase matches first
        has_strict_phrase_match = self._check_strict_phrase_matches(text, keywords_to_search)
        logger.debug(f"🎯 Strict phrase matches: {has_strict_phrase_match}")
        
        # CRITICAL: Geographic validation for port-specific keywords
        geographic_valid = self._validate_geographic_context(text, keywords_to_search)
        if not geographic_valid:
            logger.warning(f"🚫 Geographic validation failed: Article from wrong geographic region")
            is_relevant = False
        elif has_strict_phrase_match:
            # For strict phrase matches, use very low threshold
            is_relevant = similarity_score >= 0.01  # 1% threshold for strict phrase matches
            logger.debug(f"✅ Strict phrase match threshold: {similarity_score:.3f} >= 0.01 = {is_relevant}")
        elif has_direct_match:
            # For direct matches, use low threshold on similarity score
            is_relevant = similarity_score >= 0.03  # 3% threshold for direct matches
            logger.debug(f"✅ Direct match threshold: {similarity_score:.3f} >= 0.03 = {is_relevant}")
        else:
            # For semantic matches, use moderate threshold on combined score
            is_relevant = combined_score >= 0.08  # 8% threshold for semantic matches
            logger.debug(f"🔍 Semantic match threshold: {combined_score:.3f} >= 0.08 = {is_relevant}")
        
        processing_time = (time.time() - start_time) * 1000
        
        return SemanticMatchResult(
            is_relevant=is_relevant,
            similarity_score=similarity_score,
            entity_score=entity_score,
            combined_score=combined_score,
            entities_found=entities_found,
            keyword_matches=keyword_matches,
            confidence=confidence,
            geographic_score=geographic_score,
            topic_score=topic_score,
            language_detected=detected_lang,
            processing_time_ms=processing_time
        )
    
    def _analyze_entities_enhanced(self, text: str, language: str) -> Tuple[float, List[str]]:
        """Enhanced entity analysis"""
        if not self.en_nlp or not self.fr_nlp:
            return 0.0, []
        
        try:
            nlp_model = self.fr_nlp if language == 'fr' else self.en_nlp
            doc = nlp_model(text[:1000])  # Limit for performance
            
            entities = []
            entity_scores = []
            
            for ent in doc.ents:
                if ent.label_ in ['ORG', 'PERSON', 'GPE', 'LOC']:  # Relevant entity types
                    entities.append(ent.text)
                    
                    # Score based on entity type and context
                    if ent.label_ == 'ORG':
                        entity_scores.append(0.8)  # High weight for organizations
                    elif ent.label_ == 'GPE':
                        entity_scores.append(0.6)  # Medium weight for geopolitical entities
                    elif ent.label_ == 'LOC':
                        entity_scores.append(0.7)  # High weight for locations
                    else:
                        entity_scores.append(0.4)  # Lower weight for persons
            
            # Calculate average entity score
            avg_entity_score = np.mean(entity_scores) if entity_scores else 0.0
            
            return float(avg_entity_score), entities[:10]  # Limit to top 10 entities
            
        except Exception as e:
            logger.debug(f"Enhanced entity analysis failed: {e}")
            return 0.0, []
    
    def _analyze_topics(self, text: str, language: str) -> float:
        """Analyze topic relevance"""
        text_lower = text.lower()
        topic_categories = self.nlp_constants.get_topic_categories()
        
        max_topic_score = 0.0
        
        for category, config in topic_categories.items():
            keywords = config.get('keywords', [])
            weight = config.get('weight', 1.0)
            
            matches = sum(1 for keyword in keywords if keyword.lower() in text_lower)
            if matches > 0:
                topic_score = min(matches * 0.1 * weight, 1.0)
                max_topic_score = max(max_topic_score, topic_score)
        
        return max_topic_score
    
    def _analyze_geography(self, text: str, language: str) -> float:
        """Analyze geographic relevance"""
        text_lower = text.lower()
        geo_terms = self.nlp_constants.get_geographic_terms(language)
        
        matches = sum(1 for term in geo_terms if term.lower() in text_lower)
        return min(matches * 0.05, 0.5)
    
    def _check_strict_phrase_matches(self, text: str, keywords: List[str]) -> bool:
        """Check for exact phrase matches in the text"""
        text_lower = text.lower()
        
        for keyword in keywords:
            keyword_lower = keyword.lower()
            
            # Check for exact phrase match
            if keyword_lower in text_lower:
                logger.debug(f"🎯 Found exact phrase match: '{keyword}' in text")
                return True
            
            # Check for phrase with variations (spaces, punctuation)
            # Remove extra spaces and normalize punctuation
            normalized_text = re.sub(r'\s+', ' ', text_lower)
            normalized_keyword = re.sub(r'\s+', ' ', keyword_lower)
            
            if normalized_keyword in normalized_text:
                logger.debug(f"🎯 Found normalized phrase match: '{keyword}' in text")
            return True
        
        return False

    def _validate_geographic_context(self, text: str, keywords: List[str]) -> bool:
        """Validate geographic context for port-specific keywords"""
        text_lower = text.lower()
        
        # Check if any keyword contains port names
        port_keywords = []
        for keyword in keywords:
            keyword_lower = keyword.lower()
            if any(port in keyword_lower for port in ['port de', 'port autonome', 'terminal', 'douala', 'kribi', 'malabo', 'lomé']):
                port_keywords.append(keyword_lower)
        
        # If no port-specific keywords, allow all content
        if not port_keywords:
            return True
            
        # For port-specific keywords, check geographic context
        # Look for country/city names in the text
        geographic_indicators = [
            'cameroon', 'cameroun', 'douala', 'yaoundé', 'yaounde',
            'equatorial guinea', 'guinée équatoriale', 'malabo', 'bata',
            'togo', 'lomé', 'lome', 'lomé', 'togolais'
        ]
        
        text_has_geography = any(geo in text_lower for geo in geographic_indicators)
        
        # If text has geographic context, validate it matches the keyword
        if text_has_geography:
            for port_keyword in port_keywords:
                if 'douala' in port_keyword and ('cameroon' in text_lower or 'cameroun' in text_lower):
                    return True
                elif 'malabo' in port_keyword and ('equatorial guinea' in text_lower or 'guinée équatoriale' in text_lower):
                    return True
                elif 'lomé' in port_keyword and ('togo' in text_lower):
                    return True
                elif 'kribi' in port_keyword and ('cameroon' in text_lower or 'cameroun' in text_lower):
                    return True
            
            # If we have geographic context but no specific port match, reject
            return False
        
        # If no geographic context but port-specific keyword, allow (might be general maritime content)
        return True

    def _find_keyword_matches_enhanced(self, text: str) -> List[str]:
        """Enhanced keyword matching"""
        text_lower = text.lower()
        matches = []
        
        # Use compiled patterns for faster matching
        for i, pattern in enumerate(self._keyword_patterns):
            if pattern.search(text_lower):
                matches.append(self.keywords[i])
                logger.debug(f"🎯 Direct match found: '{self.keywords[i]}' in text")
        
        # Also check for partial matches (individual words from multi-word phrases)
        for keyword in self.keywords:
            if ' ' in keyword:
                words = keyword.split()
                # Check if all words from the phrase are present
                if all(word.lower() in text_lower for word in words):
                    if keyword not in matches:
                        matches.append(keyword)
                        logger.debug(f"🔍 Partial phrase match: '{keyword}' (all words found)")
        
        return matches
    
    def _calculate_confidence(self, similarity: float, entity: float, topic: float, geo: float, keyword_count: int) -> float:
        """Calculate confidence score"""
        # Base confidence from scores
        base_confidence = (similarity + entity + topic + geo) / 4
        
        # Boost for keyword matches
        keyword_boost = min(keyword_count * 0.1, 0.3)
        
        # Penalty for very low scores
        if similarity < 0.1 and entity < 0.1:
            base_confidence *= 0.5
        
        return min(base_confidence + keyword_boost, 1.0)
