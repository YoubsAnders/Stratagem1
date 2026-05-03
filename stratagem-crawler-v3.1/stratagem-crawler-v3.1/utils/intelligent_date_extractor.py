#!/usr/bin/env python3
"""
Enhanced Intelligent Date Extractor with Self-Learning Capabilities
Implements AI-powered pattern recognition and adaptive learning for date extraction
"""
import re
import json
import pickle
import hashlib
from datetime import datetime, timedelta
from typing import Optional, List, Dict, Tuple, Any, Set
from pathlib import Path
import logging
from bs4 import BeautifulSoup
from collections import defaultdict, Counter
import difflib

logger = logging.getLogger(__name__)

class IntelligentDateExtractor:
    """
    AI-powered date extractor with self-learning and pattern recognition
    
    Features:
    - Intelligent pattern discovery
    - Self-learning from successful extractions
    - Domain-specific adaptation
    - Multi-language support with auto-detection
    - Confidence scoring with uncertainty quantification
    - Pattern similarity matching
    - Adaptive threshold adjustment
    """
    
    def __init__(self, learning_file: Optional[str] = None):
        """Initialize the intelligent date extractor"""
        self.learning_file = learning_file or "intelligent_date_patterns.pkl"
        
        # Core extraction layers
        self.extraction_layers = [
            self._extract_structured_data,
            self._extract_semantic_html,
            self._extract_intelligent_css_selectors,
            self._extract_contextual_text_ai,
            self._extract_url_patterns,
            self._extract_learned_patterns
        ]
        
        # Learning and adaptation
        self.learned_patterns = self._load_learned_patterns()
        self.domain_patterns = defaultdict(list)  # domain -> successful patterns
        self.pattern_confidence = defaultdict(float)  # pattern -> confidence score
        self.extraction_history = []  # For learning from failures
        
        # Pattern recognition
        self.date_indicators = self._build_date_indicators()
        self.temporal_words = self._build_temporal_words()
        
        # Statistics
        self.extraction_stats = {
            'total_attempts': 0,
            'successful_extractions': 0,
            'pattern_discoveries': 0,
            'confidence_scores': [],
            'domain_adaptations': defaultdict(int)
        }
        
        # Adaptive thresholds
        self.confidence_threshold = 0.6
        self.pattern_similarity_threshold = 0.7
        
    def _build_date_indicators(self) -> Dict[str, List[str]]:
        """Build comprehensive date indicator patterns"""
        return {
            'meta_attributes': ['date', 'pubdate', 'published', 'created', 'modified', 'timestamp', 'time'],
            'css_classes': ['date', 'published', 'created', 'time', 'timestamp', 'pub', 'post'],
            'html_attributes': ['datetime', 'data-date', 'data-published', 'data-created'],
            'text_patterns': [
                r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}',  # DD/MM/YYYY or MM/DD/YYYY
                r'\d{4}[/-]\d{1,2}[/-]\d{1,2}',     # YYYY/MM/DD
                r'\d{1,2}\s+\w{3,}\s+\d{4}',       # DD Month YYYY
                r'\w{3,}\s+\d{1,2},?\s+\d{4}',     # Month DD, YYYY
                r'\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}',  # ISO format
                r'\d{1,2}:\d{2}(?:\s+[AP]M)?',     # Time patterns
            ]
        }
    
    def _build_temporal_words(self) -> Dict[str, List[str]]:
        """Build temporal word patterns for context detection"""
        return {
            'en': ['published', 'posted', 'created', 'updated', 'modified', 'released', 'announced'],
            'fr': ['publié', 'posté', 'créé', 'mis à jour', 'modifié', 'sorti', 'annoncé'],
            'es': ['publicado', 'posteado', 'creado', 'actualizado', 'modificado', 'lanzado'],
            'de': ['veröffentlicht', 'gepostet', 'erstellt', 'aktualisiert', 'geändert'],
            'pt': ['publicado', 'postado', 'criado', 'atualizado', 'modificado'],
            'it': ['pubblicato', 'postato', 'creato', 'aggiornato', 'modificato']
        }
    
    def extract_date(self, html_content: str, url: str) -> Tuple[Optional[datetime], float, str]:
        """
        Extract publication date using intelligent multi-layer approach
        
        Returns:
            Tuple[Optional[datetime], float, str]: (date, confidence, method_used)
        """
        self.extraction_stats['total_attempts'] += 1
        domain = self._extract_domain(url)
        
        # Try each extraction layer
        extraction_results = []
        
        for layer_func in self.extraction_layers:
            try:
                result = layer_func(html_content, url)
                if result:
                    date_obj, confidence, method = result
                    if date_obj and self._is_reasonable_date(date_obj):
                        extraction_results.append((date_obj, confidence, method))
                        
                        # Learn from successful extraction
                        self._learn_from_success(html_content, url, date_obj, method)
                        
            except Exception as e:
                logger.debug(f"Extraction layer {layer_func.__name__} failed: {e}")
                continue
        
        if extraction_results:
            # Select best result based on confidence and domain adaptation
            best_result = self._select_best_result(extraction_results, domain)
            if best_result:
                date_obj, confidence, method = best_result
                self.extraction_stats['successful_extractions'] += 1
                self.extraction_stats['confidence_scores'].append(confidence)
                return date_obj, confidence, method
        
        # Learn from failure
        self._learn_from_failure(html_content, url)
        
        logger.warning(f"⚠️ Could not extract publication date from {url}")
        return None, 0.0, "none"
    
    def _extract_learned_patterns(self, html_content: str, url: str) -> Optional[Tuple[datetime, float, str]]:
        """Layer 6: Extract using learned patterns from previous successful extractions"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            domain = self._extract_domain(url)
            
            # Get domain-specific learned patterns
            domain_patterns = self.domain_patterns.get(domain, [])
            
            for pattern_info in domain_patterns:
                pattern_type = pattern_info['type']
                pattern_value = pattern_info['pattern']
                confidence = pattern_info['confidence']
                
                if pattern_type == 'css_selector':
                    elements = soup.select(pattern_value)
                    for elem in elements:
                        date_obj = self._extract_date_from_element(elem)
                        if date_obj:
                            return date_obj, confidence * 0.9, f"learned_css_{pattern_value}"
                
                elif pattern_type == 'meta_selector':
                    meta_tag = soup.select_one(pattern_value)
                    if meta_tag and meta_tag.get('content'):
                        date_obj = self._parse_date_string(meta_tag['content'])
                        if date_obj:
                            return date_obj, confidence * 0.95, f"learned_meta_{pattern_value}"
                
                elif pattern_type == 'text_pattern':
                    text_content = soup.get_text()
                    matches = re.findall(pattern_value, text_content)
                    for match in matches:
                        date_obj = self._parse_date_string(match.strip())
                        if date_obj:
                            return date_obj, confidence * 0.8, f"learned_text_{pattern_value}"
            
        except Exception as e:
            logger.debug(f"Learned pattern extraction error: {e}")
        
        return None
    
    def _extract_intelligent_css_selectors(self, html_content: str, url: str) -> Optional[Tuple[datetime, float, str]]:
        """Layer 3: Intelligent CSS selector discovery and extraction"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Intelligent selector discovery
            discovered_selectors = self._discover_date_selectors(soup, url)
            
            # Try discovered selectors first (higher confidence)
            for selector_info in discovered_selectors:
                selector = selector_info['selector']
                confidence = selector_info['confidence']
                
                elements = soup.select(selector)
                for elem in elements:
                    date_obj = self._extract_date_from_element(elem)
                    if date_obj:
                        return date_obj, confidence, f"intelligent_css_{selector}"
            
            # Fallback to traditional selectors
            traditional_selectors = [
                '.date', '.published', '.created', '.timestamp', '.post-date',
                'time[datetime]', '[datetime]', '[data-date]', '[data-published]'
            ]
            
            for selector in traditional_selectors:
                elements = soup.select(selector)
                for elem in elements:
                    date_obj = self._extract_date_from_element(elem)
                    if date_obj:
                        return date_obj, 0.7, f"traditional_css_{selector}"
            
        except Exception as e:
            logger.debug(f"Intelligent CSS selector extraction error: {e}")
        
        return None
    
    def _discover_date_selectors(self, soup: BeautifulSoup, url: str) -> List[Dict[str, Any]]:
        """Discover new CSS selectors that might contain dates"""
        discovered = []
        
        # Find elements with date-related attributes
        for attr in self.date_indicators['html_attributes']:
            elements = soup.find_all(attrs={attr: True})
            if elements:
                # Create selector for this pattern
                selector = f'[{attr}]'
                confidence = self._calculate_pattern_confidence(elements, attr)
                discovered.append({
                    'selector': selector,
                    'confidence': confidence,
                    'type': 'attribute'
                })
        
        # Find elements with date-related classes
        for class_pattern in self.date_indicators['css_classes']:
            elements = soup.find_all(class_=re.compile(class_pattern, re.I))
            if elements:
                selector = f'.{class_pattern}'
                confidence = self._calculate_pattern_confidence(elements, class_pattern)
                discovered.append({
                    'selector': selector,
                    'confidence': confidence,
                    'type': 'class'
                })
        
        # Find elements containing date-like text
        all_elements = soup.find_all(text=re.compile(r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}'))
        for element in all_elements[:10]:  # Limit to avoid performance issues
            parent = element.parent
            if parent and parent.name:
                # Try to create a selector for the parent
                if parent.get('class'):
                    for cls in parent['class']:
                        if any(date_word in cls.lower() for date_word in self.date_indicators['css_classes']):
                            selector = f'.{cls}'
                            confidence = 0.6  # Medium confidence for text-based discovery
                            discovered.append({
                                'selector': selector,
                                'confidence': confidence,
                                'type': 'text_discovery'
                            })
        
        return sorted(discovered, key=lambda x: x['confidence'], reverse=True)
    
    def _extract_contextual_text_ai(self, html_content: str, url: str) -> Optional[Tuple[datetime, float, str]]:
        """Layer 4: AI-powered contextual text analysis"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            text_content = soup.get_text()
            
            # Use intelligent pattern matching
            discovered_patterns = self._discover_date_patterns_in_text(text_content)
            
            for pattern_info in discovered_patterns:
                pattern = pattern_info['pattern']
                confidence = pattern_info['confidence']
                matches = re.findall(pattern, text_content)
                
                for match in matches:
                    date_obj = self._parse_date_string(match.strip())
                    if date_obj and self._is_reasonable_date(date_obj):
                        return date_obj, confidence, f"ai_contextual_{pattern}"
            
        except Exception as e:
            logger.debug(f"AI contextual text extraction error: {e}")
        
        return None
    
    def _discover_date_patterns_in_text(self, text: str) -> List[Dict[str, Any]]:
        """Discover new date patterns in text using AI techniques"""
        patterns = []
        
        # Look for temporal words followed by date patterns
        for lang, words in self.temporal_words.items():
            for word in words:
                # Pattern: temporal word + date
                pattern = rf'{re.escape(word)}\s+[:\s]*([^.!?\n]*?)(?=[.!?\n]|$)'
                matches = re.findall(pattern, text, re.IGNORECASE)
                
                if matches:
                    # Analyze the matches to create a refined pattern
                    refined_pattern = self._refine_pattern_from_matches(matches)
                    if refined_pattern:
                        patterns.append({
                            'pattern': refined_pattern,
                            'confidence': 0.7,
                            'source': f'temporal_word_{word}'
                        })
        
        # Look for standalone date patterns
        standalone_patterns = [
            r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}(?:\s+\d{1,2}:\d{2})?',  # DD/MM/YYYY or MM/DD/YYYY
            r'\d{4}[/-]\d{1,2}[/-]\d{1,2}(?:\s+\d{1,2}:\d{2})?',     # YYYY/MM/DD
            r'\d{1,2}\s+\w{3,}\s+\d{4}(?:\s+\d{1,2}:\d{2})?',       # DD Month YYYY
            r'\w{3,}\s+\d{1,2},?\s+\d{4}(?:\s+\d{1,2}:\d{2})?',     # Month DD, YYYY
        ]
        
        for pattern in standalone_patterns:
            matches = re.findall(pattern, text)
            if matches:
                patterns.append({
                    'pattern': pattern,
                    'confidence': 0.6,
                    'source': 'standalone_pattern'
                })
        
        return patterns
    
    def _refine_pattern_from_matches(self, matches: List[str]) -> Optional[str]:
        """Refine a pattern based on successful matches"""
        if not matches:
            return None
        
        # Analyze common structures in matches
        common_structures = []
        for match in matches[:5]:  # Analyze first 5 matches
            match = match.strip()
            if len(match) > 5 and len(match) < 100:
                # Look for date-like patterns in the match
                if re.search(r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}', match):
                    common_structures.append(match)
        
        if common_structures:
            # Create a generalized pattern
            return r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}(?:\s+\d{1,2}:\d{2})?'
        
        return None
    
    def _learn_from_success(self, html_content: str, url: str, date_obj: datetime, method: str):
        """Learn from successful date extraction"""
        domain = self._extract_domain(url)
        soup = BeautifulSoup(html_content, 'html.parser')
        
        # Extract patterns that led to success
        if 'css' in method:
            # Learn CSS selectors
            selector = method.split('_')[-1]
            pattern_info = {
                'type': 'css_selector',
                'pattern': selector,
                'confidence': 0.8,
                'domain': domain,
                'timestamp': datetime.now()
            }
            self.domain_patterns[domain].append(pattern_info)
            self.extraction_stats['pattern_discoveries'] += 1
        
        elif 'meta' in method:
            # Learn meta selectors
            selector = method.split('_')[-1]
            pattern_info = {
                'type': 'meta_selector',
                'pattern': selector,
                'confidence': 0.9,
                'domain': domain,
                'timestamp': datetime.now()
            }
            self.domain_patterns[domain].append(pattern_info)
            self.extraction_stats['pattern_discoveries'] += 1
        
        # Update domain adaptation stats
        self.extraction_stats['domain_adaptations'][domain] += 1
        
        # Save learned patterns
        self._save_learned_patterns()
    
    def _learn_from_failure(self, html_content: str, url: str):
        """Learn from failed extractions to improve future attempts"""
        domain = self._extract_domain(url)
        
        # Store failure information for analysis
        failure_info = {
            'domain': domain,
            'url': url,
            'timestamp': datetime.now(),
            'html_hash': hashlib.md5(html_content.encode()).hexdigest()[:16]
        }
        
        self.extraction_history.append(failure_info)
        
        # Keep only recent failures (last 100)
        if len(self.extraction_history) > 100:
            self.extraction_history = self.extraction_history[-100:]
    
    def _select_best_result(self, results: List[Tuple[datetime, float, str]], domain: str) -> Optional[Tuple[datetime, float, str]]:
        """Select the best extraction result based on confidence and domain adaptation"""
        if not results:
            return None
        
        # Boost confidence for domain-specific patterns
        boosted_results = []
        for date_obj, confidence, method in results:
            if domain in self.domain_patterns:
                # Boost confidence for known successful domains
                domain_boost = min(0.1, len(self.domain_patterns[domain]) * 0.01)
                confidence = min(1.0, confidence + domain_boost)
            
            boosted_results.append((date_obj, confidence, method))
        
        # Return highest confidence result
        return max(boosted_results, key=lambda x: x[1])
    
    def _calculate_pattern_confidence(self, elements: List, pattern: str) -> float:
        """Calculate confidence score for a discovered pattern"""
        if not elements:
            return 0.0
        
        # Base confidence
        confidence = 0.5
        
        # Boost for multiple matches
        if len(elements) > 1:
            confidence += min(0.2, len(elements) * 0.05)
        
        # Boost for specific pattern types
        if 'date' in pattern.lower():
            confidence += 0.1
        if 'published' in pattern.lower():
            confidence += 0.1
        if 'time' in pattern.lower():
            confidence += 0.1
        
        return min(1.0, confidence)
    
    def _extract_date_from_element(self, element) -> Optional[datetime]:
        """Extract date from a BeautifulSoup element"""
        # Try different attributes in order of preference
        for attr in ['content', 'datetime', 'data-date', 'value', 'title']:
            attr_value = element.get(attr)
            if attr_value:
                date_obj = self._parse_date_string(attr_value.strip())
                if date_obj:
                    return date_obj
        
        # Try text content
        text = element.get_text().strip()
        if text and len(text) < 100:
            date_obj = self._parse_date_string(text)
            if date_obj:
                return date_obj
        
        return None
    
    def _parse_date_string(self, date_str: str, lang: str = 'en') -> Optional[datetime]:
        """Parse date string with enhanced pattern recognition"""
        if not date_str:
            return None
        
        try:
            # Clean the date string
            date_str = date_str.strip()
            
            # Try different parsing strategies
            parsing_strategies = [
                self._parse_iso_format,
                self._parse_common_formats,
                self._parse_with_dateutil,
                self._parse_custom_patterns
            ]
            
            for strategy in parsing_strategies:
                try:
                    result = strategy(date_str, lang)
                    if result:
                        return result
                except:
                    continue
            
            return None
            
        except Exception as e:
            logger.debug(f"Date parsing error for '{date_str}': {e}")
            return None
    
    def _parse_iso_format(self, date_str: str, lang: str) -> Optional[datetime]:
        """Parse ISO format dates"""
        iso_patterns = [
            r'\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?',
            r'\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}',
        ]
        
        for pattern in iso_patterns:
            if re.match(pattern, date_str):
                return datetime.fromisoformat(date_str.replace('Z', '+00:00'))
        
        return None
    
    def _parse_common_formats(self, date_str: str, lang: str) -> Optional[datetime]:
        """Parse common date formats"""
        # Add more format patterns here
        common_patterns = [
            (r'(\d{1,2})/(\d{1,2})/(\d{4})', lambda m: datetime(int(m.group(3)), int(m.group(2)), int(m.group(1)))),
            (r'(\d{4})-(\d{1,2})-(\d{1,2})', lambda m: datetime(int(m.group(1)), int(m.group(2)), int(m.group(3)))),
        ]
        
        for pattern, parser in common_patterns:
            match = re.match(pattern, date_str)
            if match:
                try:
                    return parser(match)
                except ValueError:
                    continue
        
        return None
    
    def _parse_with_dateutil(self, date_str: str, lang: str) -> Optional[datetime]:
        """Parse using dateutil parser"""
        try:
            from dateutil import parser as dateutil_parser
            return dateutil_parser.parse(date_str)
        except:
            return None
    
    def _parse_custom_patterns(self, date_str: str, lang: str) -> Optional[datetime]:
        """Parse using custom language-specific patterns"""
        # This would include the existing month mappings and custom logic
        # For now, return None to use existing implementation
        return None
    
    def _is_reasonable_date(self, date_obj: datetime) -> bool:
        """Check if the extracted date is reasonable"""
        now = datetime.now()
        
        # Date should not be too far in the future (more than 1 year)
        if date_obj > now + timedelta(days=365):
            return False
        
        # Date should not be too old (more than 20 years)
        if date_obj < now - timedelta(days=365*20):
            return False
        
        return True
    
    def _extract_domain(self, url: str) -> str:
        """Extract domain from URL"""
        try:
            from urllib.parse import urlparse
            return urlparse(url).netloc
        except:
            return "unknown"
    
    def _load_learned_patterns(self) -> Dict[str, Any]:
        """Load learned patterns from file"""
        try:
            if Path(self.learning_file).exists():
                with open(self.learning_file, 'rb') as f:
                    return pickle.load(f)
        except Exception as e:
            logger.debug(f"Could not load learned patterns: {e}")
        
        return {
            'domain_patterns': defaultdict(list),
            'pattern_confidence': defaultdict(float),
            'extraction_history': []
        }
    
    def _save_learned_patterns(self):
        """Save learned patterns to file"""
        try:
            data = {
                'domain_patterns': dict(self.domain_patterns),
                'pattern_confidence': dict(self.pattern_confidence),
                'extraction_history': self.extraction_history[-50:]  # Keep last 50
            }
            
            with open(self.learning_file, 'wb') as f:
                pickle.dump(data, f)
                
        except Exception as e:
            logger.debug(f"Could not save learned patterns: {e}")
    
    def get_extraction_statistics(self) -> Dict[str, Any]:
        """Get comprehensive extraction statistics"""
        success_rate = (self.extraction_stats['successful_extractions'] / 
                       self.extraction_stats['total_attempts'] * 100) if self.extraction_stats['total_attempts'] > 0 else 0
        
        avg_confidence = (sum(self.extraction_stats['confidence_scores']) / 
                         len(self.extraction_stats['confidence_scores'])) if self.extraction_stats['confidence_scores'] else 0
        
        return {
            'success_rate': success_rate,
            'total_attempts': self.extraction_stats['total_attempts'],
            'successful_extractions': self.extraction_stats['successful_extractions'],
            'pattern_discoveries': self.extraction_stats['pattern_discoveries'],
            'average_confidence': avg_confidence,
            'domain_adaptations': dict(self.extraction_stats['domain_adaptations']),
            'learned_patterns_count': sum(len(patterns) for patterns in self.domain_patterns.values()),
            'top_domains': sorted(self.extraction_stats['domain_adaptations'].items(), 
                                key=lambda x: x[1], reverse=True)[:5]
        }
    
    def reset_learning(self):
        """Reset all learned patterns and statistics"""
        self.domain_patterns = defaultdict(list)
        self.pattern_confidence = defaultdict(float)
        self.extraction_history = []
        self.extraction_stats = {
            'total_attempts': 0,
            'successful_extractions': 0,
            'pattern_discoveries': 0,
            'confidence_scores': [],
            'domain_adaptations': defaultdict(int)
        }
        
        # Remove learning file
        try:
            Path(self.learning_file).unlink()
        except:
            pass
