#!/usr/bin/env python3
"""
Dynamic Topic Extractor with French-English NLP Support
=======================================================

Uses spaCy NLP models for dynamic topic extraction combined with
intelligent pattern matching for French-English content.

Features:
- Dynamic topic extraction using spaCy models
- French-English language detection and processing
- Context-aware topic validation and scoring
- Maritime and port-specific topic enhancement
- Real-time topic recognition without static mappings
"""

import logging
import re
import os
import spacy
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid
from typing import Dict, Any, List, Optional, Set, Tuple
from collections import Counter
from datetime import datetime
from core.models import CrawlResult

logger = logging.getLogger(__name__)


class TopicExtractor:
    """Dynamic topic extraction using NLP with French-English support
    
    Combines:
    - spaCy NLP models for dynamic topic recognition
    - Intelligent pattern matching for French-English content
    - Context-aware topic validation and scoring
    - Maritime and port-specific topic enhancement
    
    Extracts:
    - Key topics and themes
    - Topic categories and classifications
    - Named entities as topics
    - Topic relevance scores
    - Primary topics and diversity metrics
    """
    
    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.min_topic_length = getattr(config.crawler, 'min_topic_length', 3) if config else 3
        self.max_topics = getattr(config.crawler, 'max_topics', 10) if config else 10
        
        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Load NLP models for dynamic extraction
        self.nlp_models = self._load_nlp_models()
        
        # Use shared NLP constants
        self.stop_words = self.nlp_constants.get_stop_words('en') | self.nlp_constants.get_stop_words('fr')
        self.maritime_terms = self.nlp_constants.get_all_terms()
        self.topic_categories = self.nlp_constants.get_topic_categories()
        
        logger.info("✅ Dynamic Topic Extractor initialized with pure NLP models")
    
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
    
    def _load_nlp_models(self) -> Dict[str, Any]:
        """Load spaCy NLP models for French and English"""
        models = {}
        
        try:
            # Load French model
            models['fr'] = spacy.load('fr_core_news_md')
            logger.info("✅ Loaded French spaCy model (fr_core_news_md)")
        except OSError:
            try:
                models['fr'] = spacy.load('fr_core_news_sm')
                logger.info("✅ Loaded French spaCy model (fr_core_news_sm)")
            except OSError:
                logger.warning("⚠️ French spaCy model not found. Install with: python -m spacy download fr_core_news_md")
                models['fr'] = None
        
        try:
            # Load English model
            models['en'] = spacy.load('en_core_web_md')
            logger.info("✅ Loaded English spaCy model (en_core_web_md)")
        except OSError:
            try:
                models['en'] = spacy.load('en_core_web_sm')
                logger.info("✅ Loaded English spaCy model (en_core_web_sm)")
            except OSError:
                logger.warning("⚠️ English spaCy model not found. Install with: python -m spacy download en_core_web_md")
                models['en'] = None
        
        return models
    
    
    
    def extract_topics_sync(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Extract topics dynamically using NLP models"""
        if not result.content and not result.title:
                return None
        
        try:
            # Combine content and title for analysis
            full_text = f"{result.title} {result.content}".strip()
            
            # Detect language and select appropriate model
            language = self._detect_language(full_text)
            nlp_model = self.nlp_models.get(language)
            
            if not nlp_model:
                logger.warning(f"⚠️ No NLP model available for language: {language}")
                return self._fallback_extraction(full_text)
            
            # Extract topics using spaCy
            topics = self._extract_with_spacy(full_text, nlp_model, language)
            
            # Enhance with pattern-based extraction
            pattern_topics = self._extract_with_patterns(full_text, language)
            
            # Merge and deduplicate topics
            merged_topics = self._merge_topics(topics, pattern_topics)
            
            # Filter and score topics
            filtered_topics = self._filter_and_score_topics(merged_topics, full_text, language)
            
            # Categorize topics
            topic_categories = self._categorize_topics(full_text, language)
            
            # Calculate extraction quality
            extraction_quality = self._calculate_extraction_quality(filtered_topics)
            
            return {
                'topics': filtered_topics,
                'topic_categories': topic_categories,
                'total_topics': len(filtered_topics),
                'extraction_quality': extraction_quality,
                'language_detected': language,
                'primary_topic': self._get_primary_topic(filtered_topics),
                'topic_diversity': self._calculate_topic_diversity(filtered_topics),
                'extraction_method': 'dynamic_nlp'
            }
            
        except Exception as e:
            logger.error(f"❌ Error extracting topics: {e}")
            return None
    
    def _detect_language(self, text: str) -> str:
        """Dynamic language detection using shared utility"""
        return detect_language(text, "topic_extractor", self.nlp_models.get('en'))
    
    def _extract_with_spacy(self, text: str, nlp_model, language: str) -> List[Dict[str, Any]]:
        """Extract topics using spaCy NLP model - focus on conceptual themes"""
        topics = []
        
        try:
            doc = nlp_model(text)
            
            # Extract conceptual themes and events (not specific entities)
            for ent in doc.ents:
                if ent.label_ in ['EVENT', 'MISC']:  # Focus on events and miscellaneous concepts
                    entity_text = ent.text.strip()
                    if self._is_quality_topic(entity_text, language):
                        topic_data = {
                            'text': entity_text,
                            'confidence': 0.95,
                            'type': 'conceptual_theme',
                            'language': language,
                            'position': ent.start_char,
                            'context': self._get_topic_context(text, ent.start_char, ent.end_char),
                            'spacy_label': ent.label_
                        }
                        topics.append(topic_data)
            
            # Extract thematic noun phrases (concepts, not specific entities)
            for chunk in doc.noun_chunks:
                phrase = chunk.text.strip()
                # Skip if it's a specific entity (person, organization, location)
                if not self._is_specific_entity(phrase) and self._is_quality_topic(phrase, language):
                    topic_data = {
                        'text': phrase,
                        'confidence': 0.85,
                        'type': 'thematic_phrase',
                        'language': language,
                        'position': chunk.start_char,
                        'context': self._get_topic_context(text, chunk.start_char, chunk.end_char)
                    }
                    topics.append(topic_data)
            
            # Extract conceptual keywords and themes
            for token in doc:
                if token.pos_ in ['NOUN', 'ADJ'] and not token.is_stop and len(token.text) > 3:
                    word = token.text.strip()
                    if not self._is_specific_entity(word) and self._is_quality_topic(word, language):
                        topic_data = {
                            'text': word,
                            'confidence': 0.7,
                            'type': 'conceptual_keyword',
                            'language': language,
                            'position': token.idx,
                            'context': self._get_topic_context(text, token.idx, token.idx + len(word))
                        }
                        topics.append(topic_data)
            
            # Extract key terms using POS tagging
            for token in doc:
                if (token.pos_ in ['NOUN', 'PROPN'] and 
                    not token.is_stop and 
                    not token.is_punct and 
                    len(token.text) >= self.min_topic_length):
                    
                    word = token.text.strip()
                    if self._is_quality_topic(word, language):
                        topic_data = {
                            'text': word,
                            'confidence': 0.7,
                            'type': 'key_term',
                            'language': language,
                            'position': token.idx,
                            'context': self._get_topic_context(text, token.idx, token.idx + len(word))
                        }
                        topics.append(topic_data)
            
            logger.info(f"✅ spaCy extracted {len(topics)} topics")
            
        except Exception as e:
            logger.error(f"❌ Error in spaCy topic extraction: {e}")
        
        return topics
    
    def _extract_with_patterns(self, text: str, language: str) -> List[Dict[str, Any]]:
        """Extract topics using pattern matching as fallback/enhancement"""
        topics = []
        
        # Clean text first - remove HTML artifacts and URLs
        clean_text = self._clean_text_for_extraction(text)
        
        # Extract meaningful noun phrases (2-4 words, avoiding fragments)
        noun_phrase_patterns = [
            r'\b[A-Z][a-z]+(?:\s+[a-z]+){1,2}\s+[A-Z][a-z]+\b',  # Proper noun + common words + proper noun
            r'\b[A-Z][a-z]+\s+[a-z]+\s+[a-z]+\b',  # Proper noun + 2 common words
            r'\b[a-z]+\s+[A-Z][a-z]+\s+[a-z]+\b',  # Common word + proper noun + common word
        ]
        
        for pattern in noun_phrase_patterns:
            matches = re.finditer(pattern, clean_text)
            for match in matches:
                topic_text = match.group().strip()
                # Quality filter - must be meaningful topic
                if self._is_quality_topic(topic_text, language):
                    topics.append({
                        'text': topic_text,
                        'confidence': 0.8,  # Higher confidence for filtered results
                        'type': 'noun_phrase',
                        'language': language,
                        'position': match.start(),
                        'context': self._get_topic_context(clean_text, match.start(), match.end()),
                        'extraction_method': 'pattern'
                    })
        
        # Extract maritime-specific terms (higher priority) from NLP constants
        maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        maritime_patterns = [
            r'\b(?:' + '|'.join(re.escape(term) for term in maritime_terms) + r')\s+[A-Za-z]+\b',
            r'\b[A-Za-z]+\s+(?:' + '|'.join(re.escape(term) for term in maritime_terms) + r')\b'
        ]
        
        for pattern in maritime_patterns:
            matches = re.finditer(pattern, clean_text, re.IGNORECASE)
            for match in matches:
                topic_text = match.group().strip()
                if self._is_quality_topic(topic_text, language):
                    topics.append({
                        'text': topic_text,
                        'confidence': 0.9,  # Highest confidence for maritime terms
                        'type': 'maritime_term',
                        'language': language,
                        'position': match.start(),
                        'context': self._get_topic_context(clean_text, match.start(), match.end()),
                'extraction_method': 'pattern'
            })
        
        return topics
    
    def _merge_topics(self, spacy_topics: List[Dict[str, Any]], pattern_topics: List[Dict[str, Any]]) -> List[Dict[str, Any]]:
        """Merge spaCy and pattern-based topics, removing duplicates"""
        all_topics = spacy_topics + pattern_topics
        
        # Remove duplicates based on text similarity
        seen_texts = set()
        merged_topics = []
        
        for topic in all_topics:
            text_lower = topic['text'].lower().strip()
            if text_lower not in seen_texts and len(text_lower) >= self.min_topic_length:
                seen_texts.add(text_lower)
                merged_topics.append(topic)
        
        return merged_topics
    
    def _filter_and_score_topics(self, topics: List[Dict[str, Any]], text: str, language: str) -> List[Dict[str, Any]]:
        """Filter and score topics based on relevance and quality"""
        filtered_topics = []
        
        for topic in topics:
            # Apply quality filters
            if self._is_high_quality_topic(topic, text, language):
                # Enhance confidence based on context
                if isinstance(topic, dict):
                    topic['confidence'] = self._enhance_topic_confidence(topic, text, language)
                filtered_topics.append(topic)
        
        # Sort by confidence and limit results to max 5
        filtered_topics = sorted(filtered_topics, key=lambda x: x.get('confidence', 0) if isinstance(x, dict) else 0, reverse=True)[:5]
        
        # Return full topic dictionaries with metadata
        return filtered_topics
    
    def _is_high_quality_topic(self, topic: Dict[str, Any], text: str, language: str) -> bool:
        """Check if topic meets quality criteria"""
        if isinstance(topic, dict) and 'text' in topic:
            text_content = topic['text'].strip()
        elif isinstance(topic, str):
            text_content = topic.strip()
        else:
            return False
        
        # Basic quality checks
        if len(text_content) < self.min_topic_length or text_content.lower() in self.stop_words:
            return False
        
        # Check for maritime context relevance
        if self._has_maritime_context(topic, text, language):
            return True
        
        # Check for general relevance
        if isinstance(topic, dict) and 'confidence' in topic and topic['confidence'] >= 0.5:
            return True
        
        return False
    
    def _has_maritime_context(self, topic: Dict[str, Any], text: str, language: str) -> bool:
        """Check if topic has maritime/port context"""
        if isinstance(topic, dict) and 'context' in topic:
            context = topic.get('context', '').lower()
        else:
            context = str(topic).lower()
        
        maritime_terms = self.nlp_constants.get_maritime_terms(language)
        
        return any(term in context for term in maritime_terms)
    
    def _enhance_topic_confidence(self, topic: Dict[str, Any], text: str, language: str) -> float:
        """Enhance topic confidence based on context and validation"""
        if isinstance(topic, dict) and 'confidence' in topic:
            base_confidence = topic['confidence']
        else:
            base_confidence = 0.5  # Default confidence for strings
        
        # Boost confidence for maritime context
        if self._has_maritime_context(topic, text, language):
            base_confidence += 0.1
        
        # Boost confidence for proper capitalization
        topic_text = topic['text'] if isinstance(topic, dict) and 'text' in topic else str(topic)
        if topic_text and topic_text[0].isupper():
            base_confidence += 0.05
        
        # Boost confidence for longer, more specific topics (phrases are better than single words)
        if len(topic_text) > 15:
            base_confidence += 0.1  # Higher boost for longer phrases
        elif len(topic_text) > 10:
            base_confidence += 0.05
        
        # Boost confidence for multi-word topics (phrases)
        if len(topic_text.split()) > 1:
            base_confidence += 0.1
        
        return min(base_confidence, 1.0)
    
    def _clean_text_for_extraction(self, text: str) -> str:
        """Clean text by removing HTML artifacts, URLs, and other noise"""
        # Remove HTML tags and URLs more aggressively
        clean_text = re.sub(r'<[^>]+>', '', text)  # Remove HTML tags
        clean_text = re.sub(r'https?://[^\s\)]+', '', clean_text)  # Remove URLs (including those in parentheses)
        
        # Remove markdown links more thoroughly
        clean_text = re.sub(r'\[([^\]]+)\]\([^)]+\)', r'\1', clean_text)  # Remove markdown links, keep text
        clean_text = re.sub(r'\]\([^)]+\)', '', clean_text)  # Remove remaining markdown link fragments
        clean_text = re.sub(r'\[[^\]]*\]\([^\)]+\)', '', clean_text)  # Remove markdown links completely
        clean_text = re.sub(r'\]\([^\)]+\)', '', clean_text)  # Remove link fragments
        clean_text = re.sub(r'\[[^\]]*\]', '', clean_text)  # Remove standalone brackets
        clean_text = re.sub(r'\]', '', clean_text)  # Remove standalone closing brackets
        
        # Additional aggressive URL cleaning
        clean_text = re.sub(r'https?://[^\s\)]+', '', clean_text)  # Remove any remaining URLs
        clean_text = re.sub(r'www\.[^\s\)]+', '', clean_text)  # Remove www. URLs
        clean_text = re.sub(r'\.com[^\s]*', '', clean_text)  # Remove .com fragments
        clean_text = re.sub(r'\.net[^\s]*', '', clean_text)  # Remove .net fragments
        clean_text = re.sub(r'\.org[^\s]*', '', clean_text)  # Remove .org fragments
        
        # Remove URL fragments and malformed entities
        clean_text = re.sub(r'\]\([^)]*\)', '', clean_text)  # Remove ](url) patterns
        clean_text = re.sub(r'[^\s]*\]\([^)]*\)', '', clean_text)  # Remove word](url) patterns
        clean_text = re.sub(r'[^\s]*\](https?://[^\s\)]*)', '', clean_text)  # Remove word](url patterns
        clean_text = re.sub(r'[^\s]*\]\([^)]*https?://[^)]*\)', '', clean_text)  # Remove word](url) patterns
        
        # Remove URLs in parentheses
        clean_text = re.sub(r'\([^)]*https?://[^)]*\)', '', clean_text)
        
        # Remove special chars except basic punctuation
        clean_text = re.sub(r'[^\w\s\-.,;:!?()]', ' ', clean_text)
        
        # Normalize whitespace
        clean_text = re.sub(r'\s+', ' ', clean_text)
        
        return clean_text.strip()
    
    def _is_quality_topic(self, topic: str, language: str = "en") -> bool:
        """Check if topic meets quality criteria - allow meaningful multi-word phrases"""
        topic = topic.strip()
        words = topic.split()
        
        # Allow 1-6 words for meaningful topics (phrases are better than single words)
        if len(words) < 1 or len(words) > 6:
            return False
        
        # Must not contain URLs, fragments, or metadata
        if any(char in topic for char in ['http', 'www.', ']', '(', ')', 'noun_phrase', 'fr,', 'en,', ', 1', ', 0', 'https', '.com', '.net', '.org', '://', 'www', 'http', '/', '(', ')', '[', ']']):
            return False
        
        # Must not contain colon-separated phrases (often sentence fragments)
        if ':' in topic and len(topic.split(':')) > 2:
            return False
        
        # Must not be sentence-like (containing multiple conjunctions)
        sentence_indicators = self.nlp_constants.get_sentence_indicators(language)
        if len([word for word in words if word.lower() in sentence_indicators]) > 1:
            return False
        
        # Check each word for stop words (but allow some common words in phrases)
        stop_word_count = 0
        for word in words:
            if word.lower() in self.stop_words:
                stop_word_count += 1
        
        # Allow up to 1 stop word in multi-word phrases, but reject single-word stop words
        if len(words) == 1 and stop_word_count > 0:
            return False
        elif len(words) > 1 and stop_word_count > 1:
            return False
        
        # Must be meaningful length (3-60 characters for phrases)
        if len(topic) < 3 or len(topic) > 60:
            return False
        
        # Must start with uppercase (proper nouns/concepts)
        if not topic[0].isupper():
            return False
        
        # Must not contain sentence fragments or common phrases
        sentence_fragments = self.nlp_constants.get_sentence_fragments()
        if any(fragment in word.lower() for word in words for fragment in sentence_fragments):
            return False
        
        # Must not contain excessive punctuation except hyphens and apostrophes
        punctuation_count = sum(1 for char in topic if char in ['[', ']', '(', ')', ',', '.', '!', '?', ':', ';', '"', "'", '`', '~', '@', '#', '$', '%', '^', '&', '*', '+', '=', '{', '}', '|', '\\', '/', '<', '>'])
        if punctuation_count > 2:  # Allow some punctuation for phrases like "U.S. Navy"
            return False
        
        # Must not be UI elements or navigation
        ui_keywords = self.nlp_constants.get_ui_keywords()
        if any(word.lower() in ui_keywords for word in words):
            return False
        
        # Must not be generic or meaningless phrases
        generic_phrases = self.nlp_constants.get_generic_phrases()
        if any(word.lower() in generic_phrases for word in words):
            return False
        
        # Must be meaningful words (allow some punctuation for phrases)
        if not all(word.replace('-', '').replace("'", '').isalpha() for word in words):
            return False
        
        # Must not be a common word that's not a proper noun (for single words)
        if len(words) == 1:
            common_words = self.nlp_constants.get_common_words(language)
            if words[0].lower() in common_words:
                return False
        
        return True
    
    def _is_specific_entity(self, text: str) -> bool:
        """Check if text represents a specific entity (person, organization, location) rather than a concept"""
        text_lower = text.lower()
        words = text.split()

        # Check for specific entity indicators
        entity_indicators = [
            'monsieur', 'madame', 'm.', 'mme', 'dr.', 'prof.', 'colonel', 'général',
            'port autonome', 'ministère', 'conseil', 'direction', 'société', 'banque',
            'lomé', 'togo', 'ghana', 'sénégal', 'maroc', 'namibie', 'angola', 'abidjan',
            'sidi', 'ould', 'tah', 'richard', 'kangbeni', 'alassani', 'worou', 'latifou',
            'gnassingbe', 'rock', 'bouwakibè', 'ali', 'yentchabré', 'kombate', 'fogan',
            'kodjo', 'adegnon', 'gbalgueboa', 'gatsé', 'ludovic'
        ]

        # Check if any word matches entity indicators
        if any(indicator in text_lower for indicator in entity_indicators):
            return True

        # Check for person name patterns (First Last, Dr. First Last, etc.)
        if len(words) >= 2 and len(words) <= 3:
            # Check if it looks like a person name
            if (words[0].istitle() and words[-1].istitle() and 
                any(word.lower() in ['monsieur', 'madame', 'dr.', 'prof.', 'colonel'] for word in words)):
                return True

        # Check for organization patterns
        org_indicators = ['banque', 'ministère', 'conseil', 'direction', 'société', 'port', 'terminal']
        if any(indicator in text_lower for indicator in org_indicators):
            return True

        # Check for location patterns
        location_indicators = ['lomé', 'togo', 'ghana', 'sénégal', 'maroc', 'namibie', 'angola', 'abidjan']
        if any(indicator in text_lower for indicator in location_indicators):
            return True

        return False
    
    def _get_topic_context(self, text: str, start: int, end: int) -> str:
        """Extract context around topic"""
        context_start = max(0, start - 50)
        context_end = min(len(text), end + 50)
        return text[context_start:context_end].strip()
    
    def _categorize_topics(self, text: str, language: str) -> Dict[str, List[str]]:
        """Categorize content into topic categories"""
        text_lower = text.lower()
        categories = {}
        
        for category, config in self.topic_categories.items():
            keywords = config['keywords']
            found_keywords = []
            
            for keyword in keywords:
                if keyword in text_lower:
                    found_keywords.append(keyword)
            
            if found_keywords:
                categories[category] = found_keywords
        
        return categories
    
    def _calculate_extraction_quality(self, topics: List[Dict[str, Any]]) -> float:
        """Calculate overall extraction quality score"""
        if not topics:
            return 0.0
        
        total_confidence = sum(topic['confidence'] for topic in topics)
        return total_confidence / len(topics)
    
    def _get_primary_topic(self, topics: List[Dict[str, Any]]) -> Optional[str]:
        """Get the primary topic based on confidence scores"""
        if not topics:
            return None
        
        return max(topics, key=lambda x: x['confidence'])['text']
    
    def _calculate_topic_diversity(self, topics: List[Dict[str, Any]]) -> float:
        """Calculate topic diversity score"""
        if not topics:
            return 0.0
        
        # Count unique words across all topics
        all_words = set()
        for topic in topics:
            all_words.update(topic['text'].split())
        
        return len(all_words) / len(topics) if topics else 0.0
    
    def _fallback_extraction(self, text: str) -> Optional[Dict[str, Any]]:
        """Fallback extraction when NLP models are not available"""
        logger.warning("⚠️ Using fallback pattern-based topic extraction")
        
        topics = self._extract_with_patterns(text, 'en')  # Default to English patterns
        
        return {
            'topics': topics,
            'topic_categories': {},
            'total_topics': len(topics),
            'extraction_quality': 0.5,  # Lower quality for fallback
            'language_detected': 'unknown',
            'primary_topic': topics[0]['text'] if topics else None,
            'topic_diversity': self._calculate_topic_diversity(topics),
            'extraction_method': 'fallback_pattern'
        }
    
    async def extract_topics(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Extract topics from content and return topic analysis (async wrapper)"""
        if not result.content and not result.title:
            return None

        # Extract topics (synchronous version)
        topic_data = self.extract_topics_sync(result)

        if topic_data:
            # Add topic data to metadata
            if 'topic_analysis' not in result.metadata:
                result.metadata['topic_analysis'] = {}
            
            result.metadata['topic_analysis'].update(topic_data)
            
            # Update the result's topics
            result.topics = []
            for topic in topic_data.get('topics', []):
                if isinstance(topic, dict) and 'text' in topic:
                    result.topics.append(topic['text'])
                elif isinstance(topic, str):
                    result.topics.append(topic)
            
            logger.info(f"✅ Enhanced crawl result with {topic_data['total_topics']} topics (quality: {topic_data['extraction_quality']:.2f})")

        return topic_data
