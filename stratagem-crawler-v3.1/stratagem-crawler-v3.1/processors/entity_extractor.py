#!/usr/bin/env python3
"""
Dynamic Entity Extractor with French-English NLP Support
========================================================

Uses spaCy NLP models for dynamic entity recognition combined with
intelligent pattern matching for French-English content.

Features:
- Dynamic entity extraction using spaCy models
- French-English language detection and processing
- Context-aware entity validation and scoring
- Maritime and port-specific entity enhancement
- Real-time entity recognition without static mappings
"""

import logging
import re
import os
import spacy
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid
from typing import Dict, Any, List, Optional, Set, Tuple
from datetime import datetime
from core.models import CrawlResult

logger = logging.getLogger(__name__)


class EntityExtractor:
    """Dynamic entity extraction using NLP with French-English support
    
    Combines:
    - spaCy NLP models for dynamic entity recognition
    - Intelligent pattern matching for French-English content
    - Context-aware entity validation and scoring
    - Maritime and port-specific entity enhancement
    
    Extracts:
    - Organizations (companies, institutions, agencies)
    - People (names, titles, roles)
    - Dates (publication dates, event dates)
    - Numbers (quantities, amounts, percentages)
    - Keywords (important terms, concepts)
    """
    
    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.max_entities_per_type = getattr(config.crawler, 'max_entities_per_type', 10) if config else 10
        
        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Load NLP models for dynamic extraction
        self.nlp_models = self._load_nlp_models()
        
        # Entity database removed - using pure dynamic NLP extraction
        
        # Use shared NLP constants
        self.stop_words = self.nlp_constants.get_stop_words('en') | self.nlp_constants.get_stop_words('fr')
        self.maritime_terms = self.nlp_constants.get_all_terms()
        
        logger.info("✅ Dynamic Entity Extractor initialized with pure NLP models (no static database)")
    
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
    
    
    
    def extract_entities_sync(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Extract entities dynamically using NLP models"""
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
            
            # Extract entities using spaCy
            entities = self._extract_with_spacy(full_text, nlp_model, language)
            
            # Enhance with pattern-based extraction
            pattern_entities = self._extract_with_patterns(full_text, language)
            
            # Merge and deduplicate entities
            merged_entities = self._merge_entities(entities, pattern_entities)
            
            # Filter and score entities
            filtered_entities = self._filter_and_score_entities(merged_entities, full_text, language)
            
            # Calculate extraction quality
            extraction_quality = self._calculate_extraction_quality(filtered_entities)
            
            return {
                'entities': filtered_entities,
                'total_entities': sum(len(entities) for entities in filtered_entities.values()),
                'extraction_quality': extraction_quality,
                'language_detected': language,
                'primary_entities': self._get_primary_entities(filtered_entities),
                'extraction_method': 'dynamic_nlp'
            }
            
        except Exception as e:
            logger.error(f"❌ Error extracting entities: {e}")
            return None
    
    def _detect_language(self, text: str) -> str:
        """Dynamic language detection using shared utility"""
        return detect_language(text, "entity_extractor", self.nlp_models.get('en'))
    
    def _extract_with_spacy(self, text: str, nlp_model, language: str) -> Dict[str, List[Dict[str, Any]]]:
        """Extract entities using spaCy NLP model"""
        entities = {
            'organizations': [],
            'people': [],
            'dates': [],
            'numbers': [],
            'keywords': []
        }
        
        try:
            doc = nlp_model(text)
            
            for ent in doc.ents:
                entity_data = {
                    'name': ent.text.strip(),
                    'type': self._map_spacy_label(ent.label_),
                    'confidence': 0.8,  # spaCy doesn't provide confidence scores
                    'position': ent.start_char,
                    'context': self._get_entity_context(text, ent.start_char, ent.end_char),
                    'spacy_label': ent.label_,
                    'language': language
                }
                
                # Add to appropriate category
                if entity_data['type'] in entities:
                    entities[entity_data['type']].append(entity_data)
            
            logger.info(f"✅ spaCy extracted {sum(len(ents) for ents in entities.values())} entities")
            
        except Exception as e:
            logger.error(f"❌ Error in spaCy extraction: {e}")
        
        return entities
    
    def _map_spacy_label(self, label: str) -> str:
        """Map spaCy entity labels to our categories"""
        mapping = {
            'PERSON': 'people',
            'ORG': 'organizations',
            'GPE': 'organizations',  # Geopolitical entities often refer to organizations
            'DATE': 'dates',
            'TIME': 'dates',
            'MONEY': 'numbers',
            'PERCENT': 'numbers',
            'QUANTITY': 'numbers',
            'CARDINAL': 'numbers',
            'ORDINAL': 'numbers',
            'FAC': 'organizations',  # Facilities often refer to organizations
            'EVENT': 'keywords',
            'PRODUCT': 'keywords',
            'WORK_OF_ART': 'keywords',
            'LAW': 'keywords',
            'LANGUAGE': 'keywords'
        }
        return mapping.get(label, 'keywords')
    
    def _extract_with_patterns(self, text: str, language: str) -> Dict[str, List[Dict[str, Any]]]:
        """Extract entities using pattern matching as fallback/enhancement"""
        entities = {
            'organizations': [],
            'people': [],
            'dates': [],
            'numbers': [],
            'keywords': []
        }
        
        # Clean text first - remove HTML artifacts and URLs
        clean_text = self._clean_text_for_extraction(text)
        
        # Organization patterns - more specific and higher quality
        org_patterns = [
            r'\b[A-Z][a-z]+(?:\s+[A-Z][a-z]+){1,3}\s+(?:Inc|Corp|Ltd|LLC|Company|Organization|Association|Foundation|Group|SA|SARL|SAS|GIE|Société|Groupe)\b',
            r'\b[A-Z][a-z]+(?:\s+[A-Z][a-z]+){1,3}\s+(?:Bank|University|College|Hospital|Institute|Center|Agency|Ministry|Department|Banque|Universitaire|Collège|Hôpital|Institut|Centre|Agence|Ministère|Direction)\b',
            r'\b[A-Z][a-z]+(?:\s+[A-Z][a-z]+){1,3}\s+(?:Port|Terminal|Authority|Commission|Board|Council|Committee|Autorité|Commission|Conseil|Comité)\b'
        ]
        
        for pattern in org_patterns:
            matches = re.finditer(pattern, clean_text, re.IGNORECASE)
            for match in matches:
                entity_name = match.group().strip()
                # Quality filter - must be meaningful organization name
                if self._is_quality_organization(entity_name):
                    entities['organizations'].append({
                        'name': entity_name,
                        'type': 'organizations',
                        'confidence': 0.8,  # Higher confidence for filtered results
                        'position': match.start(),
                        'context': self._get_entity_context(clean_text, match.start(), match.end()),
                        'language': language,
                        'extraction_method': 'pattern'
                    })
        
        # People patterns - more specific and higher quality
        people_patterns = [
            r'\b[A-Z][a-z]+\s+[A-Z][a-z]+(?:\s+[A-Z][a-z]+){0,2}\b',  # Full names (2-4 words)
            r'\b(?:Mr|Mrs|Ms|Dr|Prof|General|Colonel|Captain|Minister|Director|Manager|CEO|President|M|Mme|Mlle|Général|Colonel|Capitaine|Ministre|Directeur|Directrice|Gestionnaire|PDG|Président|Présidente)\s+[A-Z][a-z]+(?:\s+[A-Z][a-z]+){0,2}\b'
        ]
        
        for pattern in people_patterns:
            matches = re.finditer(pattern, clean_text, re.IGNORECASE)
            for match in matches:
                person_name = match.group().strip()
                # Quality filter - must be meaningful person name
                if self._is_quality_person(person_name):
                    entities['people'].append({
                        'name': person_name,
                        'type': 'people',
                        'confidence': 0.8,  # Higher confidence for filtered results
                        'position': match.start(),
                        'context': self._get_entity_context(clean_text, match.start(), match.end()),
                        'language': language,
                        'extraction_method': 'pattern'
                    })
        
        # Date patterns
        date_patterns = [
            r'\b(?:January|February|March|April|May|June|July|August|September|October|November|December|Janvier|Février|Mars|Avril|Mai|Juin|Juillet|Août|Septembre|Octobre|Novembre|Décembre)\s+\d{1,2},?\s+\d{4}\b',
            r'\b\d{1,2}[/-]\d{1,2}[/-]\d{2,4}\b',
            r'\b\d{4}[/-]\d{1,2}[/-]\d{1,2}\b'
        ]
        
        for pattern in date_patterns:
            matches = re.finditer(pattern, text, re.IGNORECASE)
            for match in matches:
                entities['dates'].append({
                    'name': match.group().strip(),
                    'type': 'dates',
                    'confidence': 0.8,
                    'position': match.start(),
                    'context': self._get_entity_context(text, match.start(), match.end()),
                    'language': language,
                    'extraction_method': 'pattern'
                })
        
        # Number patterns
        number_patterns = [
            r'\b\d+(?:,\d{3})*(?:\.\d+)?\s*(?:million|billion|thousand|millions|milliards|milliers)\b',
            r'\b\d+(?:,\d{3})*(?:\.\d+)?\s*(?:USD|EUR|CFA|dollars|euros|francs)\b',
            r'\b\d+(?:,\d{3})*(?:\.\d+)?%\b'
        ]
        
        for pattern in number_patterns:
            matches = re.finditer(pattern, text, re.IGNORECASE)
            for match in matches:
                entities['numbers'].append({
                    'name': match.group().strip(),
                    'type': 'numbers',
                    'confidence': 0.7,
                    'position': match.start(),
                    'context': self._get_entity_context(text, match.start(), match.end()),
                    'language': language,
                    'extraction_method': 'pattern'
                })
        
        return entities
    
    def _merge_entities(self, spacy_entities: Dict[str, List[Dict[str, Any]]], pattern_entities: Dict[str, List[Dict[str, Any]]]) -> Dict[str, List[Dict[str, Any]]]:
        """Merge spaCy and pattern-based entities, removing duplicates"""
        merged = {
            'organizations': [],
            'people': [],
            'dates': [],
            'numbers': [],
            'keywords': []
        }
        
        for entity_type in merged.keys():
            # Combine entities from both sources
            all_entities = spacy_entities.get(entity_type, []) + pattern_entities.get(entity_type, [])
            
            # Remove duplicates based on name similarity
            seen_names = set()
            for entity in all_entities:
                name_lower = entity['name'].lower().strip()
                if name_lower not in seen_names and len(name_lower) > 2:
                    seen_names.add(name_lower)
                    merged[entity_type].append(entity)
        
        return merged
    
    def _filter_and_score_entities(self, entities: Dict[str, List[Dict[str, Any]]], text: str, language: str) -> Dict[str, List[Dict[str, Any]]]:
        """Filter and score entities based on relevance and quality"""
        filtered = {
            'organizations': [],
            'people': [],
            'dates': [],
            'numbers': [],
            'keywords': []
        }
        
        for entity_type, entity_list in entities.items():
            for entity in entity_list:
                # Apply quality filters
                if self._is_high_quality_entity(entity, text, language):
                    # Enhance confidence based on context
                    entity['confidence'] = self._enhance_confidence(entity, text, language)
                    filtered[entity_type].append(entity)
            
            # Sort by confidence and limit results
            filtered[entity_type] = sorted(filtered[entity_type], key=lambda x: x['confidence'], reverse=True)[:self.max_entities_per_type]
        
        return filtered
    
    def _is_high_quality_entity(self, entity: Dict[str, Any], text: str, language: str) -> bool:
        """Check if entity meets quality criteria"""
        name = entity['name'].strip()
        
        # Basic quality checks
        if len(name) < 3 or name.lower() in self.stop_words:
            return False
        
        # Check for maritime context relevance
        if self._has_maritime_context(entity, text, language):
            return True
        
        # Check for general relevance
        if entity['confidence'] >= 0.6:
            return True
        
        return False
    
    def _has_maritime_context(self, entity: Dict[str, Any], text: str, language: str) -> bool:
        """Check if entity has maritime/port context"""
        context = entity.get('context', '').lower()
        maritime_terms = self.nlp_constants.get_maritime_terms(language)
        
        return any(term in context for term in maritime_terms)
    
    def _enhance_confidence(self, entity: Dict[str, Any], text: str, language: str) -> float:
        """Enhance entity confidence based on context and validation"""
        base_confidence = entity['confidence']
        
        # Boost confidence for maritime context
        if self._has_maritime_context(entity, text, language):
            base_confidence += 0.1
        
        # Entity database removed - confidence based purely on NLP and context
        
        # Boost confidence for proper capitalization
        if entity['name'][0].isupper():
            base_confidence += 0.05
        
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
        
        # Remove URL fragments and malformed entities more aggressively
        clean_text = re.sub(r'\]\([^)]*\)', '', clean_text)  # Remove ](url) patterns
        clean_text = re.sub(r'[^\s]*\]\([^)]*\)', '', clean_text)  # Remove word](url) patterns
        clean_text = re.sub(r'[^\s]*\](https?://[^\s\)]*)', '', clean_text)  # Remove word](url patterns
        clean_text = re.sub(r'[^\s]*\]\([^)]*https?://[^)]*\)', '', clean_text)  # Remove word](url) patterns
        
        # More aggressive URL fragment removal
        clean_text = re.sub(r'[^\s]*\]\([^)]*actucameroun[^)]*\)', '', clean_text)  # Remove specific domain fragments
        clean_text = re.sub(r'[^\s]*\]\([^)]*togo-port[^)]*\)', '', clean_text)  # Remove specific domain fragments
        clean_text = re.sub(r'[^\s]*\]\([^)]*\.com[^)]*\)', '', clean_text)  # Remove .com fragments
        clean_text = re.sub(r'[^\s]*\]\([^)]*\.net[^)]*\)', '', clean_text)  # Remove .net fragments
        clean_text = re.sub(r'[^\s]*\]\([^)]*\.org[^)]*\)', '', clean_text)  # Remove .org fragments
        
        # Remove URLs in parentheses
        clean_text = re.sub(r'\([^)]*https?://[^)]*\)', '', clean_text)
        
        # Remove special chars except basic punctuation
        clean_text = re.sub(r'[^\w\s\-.,;:!?()]', ' ', clean_text)
        
        # Normalize whitespace
        clean_text = re.sub(r'\s+', ' ', clean_text)
        
        return clean_text.strip()
    
    def _is_quality_organization(self, name: str) -> bool:
        """Check if organization name meets quality criteria - prioritize logical, meaningful entities"""
        name = name.strip()
        
        # Must not contain URLs, fragments, or metadata
        url_indicators = self.nlp_constants.get_url_indicators()
        if any(char in name for char in url_indicators):
            return False
        
        # Additional URL fragment check - reject any entity with URL patterns
        if re.search(r'\]\([^)]*\)|https?://|www\.|\.com|\.net|\.org', name):
            return False
        
        # Must not be too long (avoid sentence-like entities)
        if len(name) > 50:
            return False
        
        # Must not contain excessive punctuation
        punctuation_chars = self.nlp_constants.get_punctuation_chars()
        punctuation_count = sum(1 for char in name if char in punctuation_chars)
        if punctuation_count > 2:
            return False
        
        # Must not contain colon-separated phrases (often sentence fragments)
        if ':' in name and len(name.split(':')) > 2:
            return False
        
        # Must not be sentence-like (containing multiple verbs or conjunctions)
        sentence_indicators = self.nlp_constants.get_sentence_indicators("fr")
        words = name.lower().split()
        if len([word for word in words if word in sentence_indicators]) > 1:
                return False
        
        # Must not contain sentence fragments or common phrases
        sentence_fragments = self.nlp_constants.get_sentence_fragments()
        if any(fragment in name.lower() for fragment in sentence_fragments):
            return False
        
        # Must be 2-4 words for organizations (concise but complete)
        words = name.split()
        if len(words) < 2 or len(words) > 4:
            return False
        
        # Must not contain common stop words or fragments
        if any(word.lower() in self.stop_words for word in words):
            return False
        
        # Must be reasonable length (5-40 characters)
        if len(name) < 5 or len(name) > 40:
            return False
        
        # Must contain at least one capitalized word
        if not any(word[0].isupper() for word in words):
            return False
        
        # Must not contain punctuation except hyphens
        punctuation_chars = self.nlp_constants.get_punctuation_chars()
        if any(char in name for char in punctuation_chars):
            return False
        
        # Must not be generic or meaningless phrases
        generic_org_phrases = self.nlp_constants.get_generic_org_phrases("fr")
        if any(phrase in name.lower() for phrase in generic_org_phrases):
            return False
        
        return True
    
    def _is_quality_person(self, name: str) -> bool:
        """Check if person name meets quality criteria - prioritize logical, meaningful entities"""
        name = name.strip()
        words = name.split()
        
        # Must not contain URLs, fragments, or metadata
        url_indicators = self.nlp_constants.get_url_indicators()
        if any(char in name for char in url_indicators):
            return False
        
        # Additional URL fragment check - reject any entity with URL patterns
        if re.search(r'\]\([^)]*\)|https?://|www\.|\.com|\.net|\.org', name):
            return False
        
        # Must not be too long (avoid sentence-like entities)
        if len(name) > 40:
            return False
        
        # Must not contain excessive punctuation
        punctuation_chars = self.nlp_constants.get_punctuation_chars()
        punctuation_count = sum(1 for char in name if char in punctuation_chars)
        if punctuation_count > 1:
            return False
        
        # Must not contain colon-separated phrases (often sentence fragments)
        if ':' in name:
            return False
        
        # Must not be sentence-like (containing verbs or conjunctions)
        sentence_indicators = self.nlp_constants.get_sentence_indicators("fr")
        words = name.lower().split()
        if any(word in sentence_indicators for word in words):
            return False
        
        # Must not contain sentence fragments or common phrases
        sentence_fragments = self.nlp_constants.get_sentence_fragments()
        if any(fragment in name.lower() for fragment in sentence_fragments):
            return False
        
        # Must be exactly 2-3 words for people (first name, last name, middle name/title)
        if len(words) < 2 or len(words) > 3:
            return False
        
        # Must not contain common stop words
        if any(word.lower() in self.stop_words for word in words):
            return False
        
        # Must be reasonable length (4-30 characters)
        if len(name) < 4 or len(name) > 30:
            return False
        
        # Must not contain punctuation except hyphens
        punctuation_chars = self.nlp_constants.get_punctuation_chars()
        if any(char in name for char in punctuation_chars):
            return False
        
        # Must not be generic or meaningless phrases
        generic_person_phrases = self.nlp_constants.get_generic_person_phrases()
        if any(phrase in name.lower() for phrase in generic_person_phrases):
            return False
        
        # Must not contain sentence fragments or common phrases
        sentence_fragments = self.nlp_constants.get_sentence_fragments()
        if any(fragment in name.lower() for fragment in sentence_fragments):
            return False
        
        # Must not contain partial words or fragments
        if any(word.endswith(']') or word.startswith('[') for word in words):
            return False
        
        # Must not be UI elements or navigation
        ui_keywords = self.nlp_constants.get_ui_keywords()
        if any(word.lower() in ui_keywords for word in words):
            return False
        
        return True
    
    def _get_entity_context(self, text: str, start: int, end: int) -> str:
        """Extract context around entity"""
        context_start = max(0, start - 50)
        context_end = min(len(text), end + 50)
        return text[context_start:context_end].strip()
    
    def _calculate_extraction_quality(self, entities: Dict[str, List[Dict[str, Any]]]) -> float:
        """Calculate overall extraction quality score"""
        total_entities = sum(len(entity_list) for entity_list in entities.values())
        if total_entities == 0:
            return 0.0
        
        total_confidence = sum(
            sum(entity['confidence'] for entity in entity_list)
            for entity_list in entities.values()
        )
        
        return total_confidence / total_entities
    
    def _get_primary_entities(self, entities: Dict[str, List[Dict[str, Any]]]) -> List[str]:
        """Get primary entities (highest confidence)"""
        all_entities = []
        for entity_list in entities.values():
            all_entities.extend(entity_list)
        
        # Sort by confidence and return top 5 names
        sorted_entities = sorted(all_entities, key=lambda x: x['confidence'], reverse=True)
        return [entity['name'] for entity in sorted_entities[:5]]
    
    def _fallback_extraction(self, text: str) -> Optional[Dict[str, Any]]:
        """Fallback extraction when NLP models are not available"""
        logger.warning("⚠️ Using fallback pattern-based extraction")
        
        entities = self._extract_with_patterns(text, 'en')  # Default to English patterns
        
        return {
            'entities': entities,
            'total_entities': sum(len(entity_list) for entity_list in entities.values()),
            'extraction_quality': 0.5,  # Lower quality for fallback
            'language_detected': 'unknown',
            'primary_entities': self._get_primary_entities(entities),
            'extraction_method': 'fallback_pattern'
        }
    
    def enhance_crawl_result(self, result: CrawlResult, keywords: List[str] = None, competitors: List[str] = None, is_semantically_relevant: bool = False) -> CrawlResult:
        """Extract entities from crawled content and add to result metadata"""
        if not result.content and not result.title:
            return result

        # Extract entities (synchronous version)
        entity_data = self.extract_entities_sync(result)

        if entity_data:
            # Add entity data to metadata
            if 'entity_analysis' not in result.metadata:
                result.metadata['entity_analysis'] = {}
            
            result.metadata['entity_analysis'].update(entity_data)
            
            logger.info(f"✅ Enhanced crawl result with {entity_data['total_entities']} entities (quality: {entity_data['extraction_quality']:.2f})")

        return result
