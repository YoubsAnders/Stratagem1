#!/usr/bin/env python3
"""
Enhanced Date Extractor with Intelligent Pattern Recognition and Self-Learning
Combines traditional extraction methods with AI-powered pattern discovery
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

class PublishedDateExtractor:
    """
    Production-grade date extractor with multi-layer intelligence
    
    Features:
    - Layer 1: Structured data (JSON-LD, microdata, Open Graph)
    - Layer 2: Semantic HTML (time elements, data attributes) 
    - Layer 3: Enhanced CSS selectors with patterns
    - Layer 4: Contextual text analysis with NLP
    - Layer 5: URL pattern extraction
    - Confidence scoring for all methods
    - Adaptive learning from successful extractions
    """
    
    def __init__(self, learning_file: Optional[str] = None):
        """Initialize the enhanced date extractor with intelligent learning capabilities"""
        self.learning_file = learning_file or "date_extraction_patterns.pkl"
        
        # Load existing learned patterns
        self.learned_patterns = self._load_learned_patterns()
        self.domain_patterns = defaultdict(list)  # domain -> successful patterns
        self.pattern_confidence = defaultdict(float)  # pattern -> confidence score
        self.extraction_history = []  # For learning from failures
        
        # Intelligent pattern recognition
        self.date_indicators = self._build_date_indicators()
        self.temporal_words = self._build_temporal_words()
        
        # Multi-language support
        self.date_keywords = {
            'en': ['published', 'created', 'posted', 'updated', 'modified', 'date'],
            'fr': ['publié', 'créé', 'posté', 'mis à jour', 'modifié', 'date'],
            'es': ['publicado', 'creado', 'posteado', 'actualizado', 'modificado', 'fecha'],
            'de': ['veröffentlicht', 'erstellt', 'gepostet', 'aktualisiert', 'geändert', 'datum'],
            'pt': ['publicado', 'criado', 'postado', 'atualizado', 'modificado', 'data']
        }
        
        self.month_mappings = {
            'fr': {
                'janvier': '01', 'février': '02', 'mars': '03', 'avril': '04',
                'mai': '05', 'juin': '06', 'juillet': '07', 'août': '08',
                'septembre': '09', 'octobre': '10', 'novembre': '11', 'décembre': '12'
            },
            'es': {
                'enero': '01', 'febrero': '02', 'marzo': '03', 'abril': '04',
                'mayo': '05', 'junio': '06', 'julio': '07', 'agosto': '08',
                'septiembre': '09', 'octubre': '10', 'noviembre': '11', 'diciembre': '12'
            },
            'de': {
                'januar': '01', 'februar': '02', 'märz': '03', 'april': '04',
                'mai': '05', 'juni': '06', 'juli': '07', 'august': '08',
                'september': '09', 'oktober': '10', 'november': '11', 'dezember': '12'
            },
            'pt': {
                'janeiro': '01', 'fevereiro': '02', 'março': '03', 'abril': '04',
                'maio': '05', 'junho': '06', 'julho': '07', 'agosto': '08',
                'setembro': '09', 'outubro': '10', 'novembro': '11', 'dezembro': '12'
            }
        }
        
        # Enhanced statistics for adaptive learning (single definition with all layers)
        self.extraction_stats = {
            'structured_data': {'attempts': 0, 'successes': 0},
            'semantic_html': {'attempts': 0, 'successes': 0},
            'css_selectors': {'attempts': 0, 'successes': 0},
            'contextual_text': {'attempts': 0, 'successes': 0},
            'url_patterns': {'attempts': 0, 'successes': 0},
            'intelligent_discovery': {'attempts': 0, 'successes': 0},
            'pattern_discoveries': 0,
            'domain_adaptations': defaultdict(int)
        }
    
    def extract_date(self, html_content: str, url: str) -> Tuple[Optional[datetime], float, str]:
        """
        Extract publication date using multi-layer approach
        
        Returns:
            Tuple[Optional[datetime], float, str]: (date, confidence, method_used)
        """
        extraction_results = []
        
        logger.info(f"🔍 Starting date extraction for URL: {url}")
        
        try:
            # Layer 1: Structured Data (highest confidence)
            logger.debug("🔍 Layer 1: Trying structured data extraction")
            date_result = self._extract_structured_data(html_content, url)
            if date_result:
                logger.debug(f"✅ Layer 1 SUCCESS: {date_result}")
                extraction_results.append((date_result, 0.95, "structured_data"))
            else:
                logger.debug("❌ Layer 1: No structured data found")
            
            # Layer 2: Semantic HTML  
            logger.debug("🔍 Layer 2: Trying semantic HTML extraction")
            date_result = self._extract_semantic_html(html_content, url)
            if date_result:
                logger.debug(f"✅ Layer 2 SUCCESS: {date_result}")
                extraction_results.append((date_result, 0.85, "semantic_html"))
            else:
                logger.debug("❌ Layer 2: No semantic HTML found")
            
            # Layer 3: Enhanced CSS Selectors (with learned patterns)
            logger.debug("🔍 Layer 3: Trying CSS selector extraction")
            date_result = self._extract_css_selectors(html_content, url)
            if date_result:
                logger.debug(f"✅ Layer 3 SUCCESS: {date_result}")
                base_confidence = 0.70
                # Boost confidence if this domain has been successful before
                domain_boost = self._get_domain_confidence_boost(url)
                extraction_results.append((date_result, min(base_confidence + domain_boost, 0.90), "css_selectors"))
            else:
                logger.debug("❌ Layer 3: No CSS selector matches found")
            
            # Layer 4: Contextual Text Analysis
            logger.debug("🔍 Layer 4: Trying contextual text extraction")
            date_result = self._extract_contextual_text(html_content, url)
            if date_result:
                logger.debug(f"✅ Layer 4 SUCCESS: {date_result}")
                extraction_results.append((date_result, 0.60, "contextual_text"))
            else:
                logger.debug("❌ Layer 4: No contextual text patterns found")
            
            # Layer 5: URL Pattern Extraction
            logger.debug("🔍 Layer 5: Trying URL pattern extraction")
            date_result = self._extract_url_patterns(url)
            if date_result:
                logger.debug(f"✅ Layer 5 SUCCESS: {date_result}")
                extraction_results.append((date_result, 0.50, "url_patterns"))
            else:
                logger.debug("❌ Layer 5: No URL patterns matched")
            
            # Layer 6: Intelligent Pattern Discovery
            logger.debug("🔍 Layer 6: Trying intelligent pattern discovery")
            date_result = self._extract_intelligent_patterns(html_content, url)
            if date_result:
                logger.debug(f"✅ Layer 6 SUCCESS: {date_result}")
                extraction_results.append((date_result, 0.75, "intelligent_discovery"))
            else:
                logger.debug("❌ Layer 6: No intelligent patterns discovered")
            
            # Choose best result based on confidence
            if extraction_results:
                best_result = max(extraction_results, key=lambda x: x[1])
                date_obj, confidence, method = best_result
                
                # Log the successful extraction for learning
                self._record_successful_extraction(url, method, html_content, date_obj)
                
                logger.info(f"🎉 FINAL SUCCESS: Extracted date {date_obj.strftime('%Y-%m-%d %H:%M:%S')} "
                           f"(method: {method}, confidence: {confidence:.2f}) from {url}")
                
                return date_obj, confidence, method
            else:
                logger.warning(f"❌ ALL LAYERS FAILED: No date extraction methods succeeded for {url}")
            
        except Exception as e:
            logger.error(f"❌ CRITICAL ERROR in date extraction for {url}: {e}")
        
        logger.warning(f"⚠️ Could not extract publication date from {url}")
        return None, 0.0, "none"
    
    def _extract_structured_data(self, html_content: str, url: str) -> Optional[datetime]:
        """Layer 1: Extract from structured data (JSON-LD, microdata, Open Graph)"""
        try:
            self.extraction_stats['structured_data']['attempts'] += 1
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # JSON-LD structured data (highest priority)
            json_scripts = soup.find_all('script', type='application/ld+json')
            for script in json_scripts:
                try:
                    if script.string:
                        data = json.loads(script.string.strip())
                        if isinstance(data, list):
                            data = data[0] if data else {}
                        
                        # Look for common date properties
                        date_fields = ['datePublished', 'dateCreated', 'dateModified', 
                                     'publishedDate', 'published_time', 'date_published']
                        
                        for field in date_fields:
                            if field in data and data[field]:
                                parsed_date = self._parse_date_string(str(data[field]))
                                if parsed_date:
                                    self.extraction_stats['structured_data']['successes'] += 1
                                    return parsed_date
                                    
                except (json.JSONDecodeError, KeyError, TypeError, AttributeError) as e:
                    logger.debug(f"JSON-LD parsing error: {e}")
                    continue
            
            # Open Graph meta tags and common date meta tags
            og_selectors = [
                'meta[property="article:published_time"]',
                'meta[property="og:published_time"]',
                'meta[property="article:modified_time"]',
                'meta[name="article:published_time"]',
                'meta[name="date"]',
                'meta[name="pubdate"]',
                'meta[name="publication_date"]',
                'meta[name="publish_date"]',
                'meta[name="created"]',
                'meta[name="created_date"]'
            ]
            
            for selector in og_selectors:
                meta_tag = soup.select_one(selector)
                if meta_tag and meta_tag.get('content'):
                    parsed_date = self._parse_date_string(meta_tag['content'])
                    if parsed_date:
                        self.extraction_stats['structured_data']['successes'] += 1
                        return parsed_date
            
            # Microdata (schema.org)
            microdata_elements = soup.find_all(attrs={'itemprop': True})
            for elem in microdata_elements:
                itemprop = elem.get('itemprop', '').lower()
                if any(prop in itemprop for prop in ['datepublished', 'datecreated', 'datemodified']):
                    # Try datetime attribute first, then content
                    date_str = elem.get('datetime') or elem.get('content') or elem.get_text()
                    if date_str:
                        parsed_date = self._parse_date_string(date_str.strip())
                        if parsed_date:
                            self.extraction_stats['structured_data']['successes'] += 1
                            return parsed_date
            
        except Exception as e:
            logger.debug(f"Structured data extraction error: {e}")
        
        return None
    
    def _extract_semantic_html(self, html_content: str, url: str) -> Optional[datetime]:
        """Layer 2: Extract from semantic HTML elements"""
        try:
            self.extraction_stats['semantic_html']['attempts'] += 1
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Time elements with datetime attribute (highest semantic priority)
            time_elements = soup.find_all('time')
            for time_elem in time_elements:
                if time_elem.get('datetime'):
                    parsed_date = self._parse_date_string(time_elem['datetime'])
                    if parsed_date:
                        self.extraction_stats['semantic_html']['successes'] += 1
                        return parsed_date
            
            # Elements with data attributes (semantic structure)
            data_attrs = [
                'data-date', 'data-published', 'data-created', 'data-timestamp',
                'data-publish-date', 'data-date-published', 'data-creation-date'
            ]
            
            for attr in data_attrs:
                elements = soup.find_all(attrs={attr: True})
                for elem in elements:
                    date_str = elem.get(attr)
                    if date_str:
                        parsed_date = self._parse_date_string(date_str.strip())
                        if parsed_date:
                            self.extraction_stats['semantic_html']['successes'] += 1
                            return parsed_date
        
        except Exception as e:
            logger.debug(f"Semantic HTML extraction error: {e}")
        
        return None
    
    def _extract_css_selectors(self, html_content: str, url: str) -> Optional[datetime]:
        """Layer 3: Enhanced CSS selector approach with learned patterns"""
        try:
            self.extraction_stats['css_selectors']['attempts'] += 1
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Get domain-specific learned selectors first
            domain_selectors = self._get_learned_selectors(url)
            
            # Comprehensive selector list (prioritized)
            base_selectors = [
                # High-priority specific selectors
                '.itemDateCreated', '.dateCreated', '.date-created', '.created-date',
                '.publish-date', '.published-date', '.publication-date', 
                '.article-date', '.post-date', '.news-date', '.entry-date',
                '.date', '.published', '.created', '.posted', '.timestamp',
                
                # PR Newswire specific selectors
                '.mb-no', '.legendSpanClass',
                
                # Meta and structured selectors
                'time[datetime]', '[datetime]',
                
                # Pattern-based selectors (broader but still targeted)
                '[class*="date"]:not([class*="update"])', 
                '[class*="published"]:not([class*="update"])',
                '[class*="created"]:not([class*="update"])',
                '[class*="time"]:not([class*="update"])',
                
                # ID-based selectors
                '#date', '#published', '#created', '#timestamp',
                '[id*="date"]', '[id*="published"]', '[id*="created"]'
            ]
            
            # Combine learned and base selectors, prioritizing learned ones
            all_selectors = domain_selectors + base_selectors
            
            for selector in all_selectors:
                try:
                    elements = soup.select(selector)
                    for elem in elements:
                        # Try different attributes in order of preference
                        for attr in ['content', 'datetime', 'data-date', 'value']:
                            attr_value = elem.get(attr)
                            if attr_value:
                                parsed_date = self._parse_date_string(attr_value.strip())
                                if parsed_date and self._is_reasonable_date(parsed_date):
                                    self.extraction_stats['css_selectors']['successes'] += 1
                                    return parsed_date
                        
                        # Try text content (but be more selective)
                        text = elem.get_text().strip()
                        if text and len(text) < 100 and len(text) > 5:  # Reasonable length
                            parsed_date = self._parse_date_string(text)
                            if parsed_date and self._is_reasonable_date(parsed_date):
                                self.extraction_stats['css_selectors']['successes'] += 1
                                return parsed_date
                                
                except Exception as e:
                    logger.debug(f"CSS selector '{selector}' failed: {e}")
                    continue
        
        except Exception as e:
            logger.debug(f"CSS selector extraction error: {e}")
        
        return None
    
    def _extract_contextual_text(self, html_content: str, url: str) -> Optional[datetime]:
        """Layer 4: Extract dates from text content using contextual analysis"""
        try:
            self.extraction_stats['contextual_text']['attempts'] += 1
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Get text content
            text_content = soup.get_text()
            
            # Look for date patterns near keywords in multiple languages
            for lang, keywords in self.date_keywords.items():
                for keyword in keywords:
                    # Pattern: keyword followed by date-like text
                    pattern = rf'{re.escape(keyword)}[:\s,]*([^.!?\n]*?)(?=[.!?\n]|$)'
                    matches = re.findall(pattern, text_content, re.IGNORECASE | re.MULTILINE)
                    
                    for match in matches:
                        match = match.strip()
                        if 10 <= len(match) <= 50:  # Reasonable length for date text
                            parsed_date = self._parse_date_string(match, lang)
                            if parsed_date and self._is_reasonable_date(parsed_date):
                                self.extraction_stats['contextual_text']['successes'] += 1
                                return parsed_date
            
            # Direct date pattern matching in text (fallback)
            date_patterns = [
                r'\d{1,2}\s+\w{3,}\s+\d{4}[\s,]*\d{1,2}[h:]?\d{2}',  # 15 septembre 2025 04:59 or 16h50
                r'\w{3,}\s+\d{1,2},?\s+\d{4}[\s,]*\d{1,2}:\d{2}',  # September 15, 2025 04:59
                r'\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}',  # ISO format
                r'\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}',  # SQL datetime format
                r'\d{1,2}/\d{1,2}/\d{4}\s+à\s+\d{1,2}:\d{2}',  # 12/09/2025 à 16:50 (French)
                r'\d{1,2}/\d{1,2}/\d{4}[\s-]+\d{1,2}:\d{2}',  # 12/09/2025 - 16:50
                r'(?:publié|posté|mis à jour)\s+le\s+\d{1,2}/\d{1,2}/\d{4}(?:\s+à\s+\d{1,2}:\d{2})?',  # Publié le 12/09/2025 à 16:50
            ]
            
            for pattern in date_patterns:
                matches = re.findall(pattern, text_content)
                for match in matches:
                    parsed_date = self._parse_date_string(match.strip())
                    if parsed_date and self._is_reasonable_date(parsed_date):
                        self.extraction_stats['contextual_text']['successes'] += 1
                        return parsed_date
        
        except Exception as e:
            logger.debug(f"Contextual text extraction error: {e}")
        
        return None
    
    def _extract_intelligent_patterns(self, html_content: str, url: str) -> Optional[datetime]:
        """Layer 6: Intelligent pattern discovery and extraction"""
        try:
            self.extraction_stats['intelligent_discovery']['attempts'] += 1
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Discover new patterns
            discovered_selectors = self._discover_date_selectors(soup, url)
            
            # Try discovered selectors
            for selector_info in discovered_selectors:
                selector = selector_info['selector']
                confidence = selector_info['confidence']
                
                elements = soup.select(selector)
                for elem in elements:
                    date_obj = self._extract_date_from_element(elem)
                    if date_obj and self._is_reasonable_date(date_obj):
                        self.extraction_stats['intelligent_discovery']['successes'] += 1
                        return date_obj
            
            # Try intelligent text pattern discovery
            text_content = soup.get_text()
            discovered_patterns = self._discover_date_patterns_in_text(text_content)
            
            for pattern_info in discovered_patterns:
                pattern = pattern_info['pattern']
                matches = re.findall(pattern, text_content)
                
                for match in matches:
                    date_obj = self._parse_date_string(match.strip())
                    if date_obj and self._is_reasonable_date(date_obj):
                        self.extraction_stats['intelligent_discovery']['successes'] += 1
                        return date_obj
            
        except Exception as e:
            logger.debug(f"Intelligent pattern extraction error: {e}")
        
        return None
    
    def _extract_url_patterns(self, url: str) -> Optional[datetime]:
        """Layer 5: Extract dates from URL patterns"""
        try:
            self.extraction_stats['url_patterns']['attempts'] += 1
            
            # Enhanced URL date patterns with better logging
            patterns = [
                r'/(\d{4})/(\d{1,2})/(\d{1,2})/',  # /2025/09/13/
                r'/(\d{4})-(\d{1,2})-(\d{1,2})/',  # /2025-09-13/
                r'(\d{4})/(\d{1,2})/(\d{1,2})',   # 2025/09/13
                r'(\d{4}-\d{1,2}-\d{1,2})',       # 2025-09-13
                r'/(\d{4})(\d{2})(\d{2})/',       # /20250913/
                r'date[=/_](\d{4})-?(\d{1,2})-?(\d{1,2})',  # date=2025-09-13
            ]
            
            logger.debug(f"🔍 Extracting date from URL: {url}")
            
            # First, try to extract query parameter 'date' with flexible parsing
            from urllib.parse import urlparse, parse_qs
            try:
                parsed_url = urlparse(url)
                query_params = parse_qs(parsed_url.query)
                if 'date' in query_params:
                    date_value = query_params['date'][0]
                    logger.debug(f"📅 Found date query parameter: {date_value}")
                    # Try to parse with dateutil which handles many formats
                    from dateutil import parser as date_parser
                    try:
                        parsed_date = date_parser.parse(date_value, dayfirst=False)  # M/D/Y or D/M/Y
                        if self._is_reasonable_date(parsed_date):
                            logger.info(f"✅ URL query param date extraction SUCCESS: {parsed_date} from date={date_value}")
                            self.extraction_stats['url_patterns']['successes'] += 1
                            return parsed_date
                        else:
                            # Try with dayfirst=True for European format
                            parsed_date = date_parser.parse(date_value, dayfirst=True)
                            if self._is_reasonable_date(parsed_date):
                                logger.info(f"✅ URL query param date extraction SUCCESS (dayfirst): {parsed_date} from date={date_value}")
                                self.extraction_stats['url_patterns']['successes'] += 1
                                return parsed_date
                    except Exception as e:
                        logger.debug(f"Failed to parse date query parameter '{date_value}': {e}")
            except Exception as e:
                logger.debug(f"Error parsing URL query parameters: {e}")
            
            for i, pattern in enumerate(patterns, 1):
                match = re.search(pattern, url)
                if match:
                    logger.debug(f"📅 Pattern {i} matched: {pattern} -> {match.groups()}")
                    try:
                        groups = match.groups()
                        if len(groups) >= 3:
                            year, month, day = groups[:3]
                            parsed_date = datetime(int(year), int(month), int(day))
                            if self._is_reasonable_date(parsed_date):
                                logger.info(f"✅ URL date extraction SUCCESS: {parsed_date} from pattern {pattern}")
                                self.extraction_stats['url_patterns']['successes'] += 1
                                return parsed_date
                            else:
                                logger.warning(f"⚠️ Extracted date {parsed_date} failed reasonableness check")
                        elif len(groups) == 1:
                            # Single group like 2025-09-13
                            from dateutil import parser as date_parser
                            parsed_date = date_parser.parse(groups[0])
                            if self._is_reasonable_date(parsed_date):
                                logger.info(f"✅ URL date extraction SUCCESS: {parsed_date} from pattern {pattern}")
                                self.extraction_stats['url_patterns']['successes'] += 1
                                return parsed_date
                            else:
                                logger.warning(f"⚠️ Extracted date {parsed_date} failed reasonableness check")
                    except (ValueError, TypeError) as e:
                        logger.warning(f"❌ URL date parsing failed for pattern {pattern}: {e}")
                        continue
                else:
                    logger.debug(f"📅 Pattern {i} no match: {pattern}")
            
            logger.warning(f"❌ No date patterns matched for URL: {url}")
            
        except Exception as e:
            logger.error(f"❌ URL pattern extraction error: {e}")
        
        return None
    
    def _parse_date_string(self, date_str: str, language: str = 'auto') -> Optional[datetime]:
        """Enhanced date string parsing with multi-language support"""
        try:
            from dateutil import parser as date_parser
            
            if not date_str or not date_str.strip():
                return None
            
            # Clean the string
            cleaned = self._clean_date_string(date_str.strip())
            
            # Handle ISO date format with timezone first (highest priority)
            iso_tz_match = re.match(r'(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2})([+-]\d{2}:\d{2})?', cleaned)
            if iso_tz_match:
                iso_date, timezone = iso_tz_match.groups()
                try:
                    # Parse without timezone first, then add it
                    parsed = date_parser.parse(iso_date)
                    if self._is_reasonable_date(parsed):
                        return parsed
                except:
                    pass
            
            # Handle French DD/MM/YYYY format specifically (CORRECTED ORDER)
            french_date_match = re.match(r'(?:publié|posté|mis à jour)?\s*(?:le\s+)?(\d{1,2})/(\d{1,2})/(\d{2,4})(?:\s+à\s+(\d{1,2}):(\d{2}))?', cleaned.lower())
            if french_date_match:
                day, month, year = french_date_match.groups()[:3]
                time_parts = french_date_match.groups()[3:5]
                
                try:
                    # Fix 2-digit years: assume anything >= 30 is 1900s, < 30 is 2000s
                    year_int = int(year)
                    if year_int < 100:
                        year_int += 2000 if year_int < 30 else 1900
                    
                    if time_parts[0] and time_parts[1]:  # Has time
                        # French format: DD/MM/YYYY so day is first, month is second
                        return datetime(year_int, int(month), int(day), int(time_parts[0]), int(time_parts[1]))
                    else:  # Date only
                        return datetime(year_int, int(month), int(day))
                except (ValueError, TypeError):
                    pass
            
            # Try direct parsing first
            try:
                parsed = date_parser.parse(cleaned)
                if self._is_reasonable_date(parsed):
                    return parsed
            except:
                pass
            
            # Handle language-specific months
            if language != 'auto' and language in self.month_mappings:
                cleaned_normalized = self._normalize_month_names(cleaned, language)
                if cleaned_normalized != cleaned:
                    try:
                        parsed = date_parser.parse(cleaned_normalized, fuzzy=True)
                        if self._is_reasonable_date(parsed):
                            return parsed
                    except:
                        pass
            
            # Try all language mappings if language is auto
            if language == 'auto':
                for lang, mappings in self.month_mappings.items():
                    cleaned_normalized = self._normalize_month_names(cleaned, lang)
                    if cleaned_normalized != cleaned:
                        try:
                            parsed = date_parser.parse(cleaned_normalized, fuzzy=True)
                            if self._is_reasonable_date(parsed):
                                return parsed
                        except:
                            continue
            
            # Try fuzzy parsing as last resort
            try:
                parsed = date_parser.parse(cleaned, fuzzy=True)
                if self._is_reasonable_date(parsed):
                    return parsed
            except:
                pass
        
        except Exception as e:
            logger.debug(f"Date parsing error for '{date_str}': {e}")
        
        return None
    
    def _normalize_month_names(self, date_str: str, language: str) -> str:
        """Normalize month names for a specific language"""
        if language not in self.month_mappings:
            return date_str
        
        normalized = date_str.lower()
        for month_name, month_num in self.month_mappings[language].items():
            if month_name in normalized:
                normalized = normalized.replace(month_name, month_num)
                break
        
        # Handle special patterns like "15 09 2025 04:59"
        match = re.match(r'(\d{1,2})\s+(\d{1,2})\s+(\d{4})\s+(\d{1,2}:\d{2})', normalized)
        if match:
            day, month, year, time = match.groups()
            return f"{year}-{month.zfill(2)}-{day.zfill(2)} {time}"
        
        return normalized
    
    def _clean_date_string(self, date_str: str) -> str:
        """Clean and normalize date strings"""
        # Remove extra whitespace
        cleaned = ' '.join(date_str.split())
        
        # Remove day names in multiple languages
        day_names = [
            'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday',
            'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche',
            'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo',
            'montag', 'dienstag', 'mittwoch', 'donnerstag', 'freitag', 'samstag', 'sonntag',
            'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo'
        ]
        
        for day in day_names:
            if cleaned.lower().startswith(day.lower()):
                cleaned = cleaned[len(day):].strip()
                if cleaned.startswith(','):
                    cleaned = cleaned[1:].strip()
                break
        
        # Remove common prefixes
        prefixes = ['on', 'le', 'el', 'am', 'em', 'published', 'created', 'posted']
        for prefix in prefixes:
            if cleaned.lower().startswith(prefix.lower() + ' '):
                cleaned = cleaned[len(prefix):].strip()
                break
        
        return cleaned
    
    def _is_reasonable_date(self, date_obj: datetime) -> bool:
        """Check if the extracted date is reasonable (not too old/future)"""
        now = datetime.now()
        
        # Must be after 1990 and not more than 1 day in the future
        if date_obj.year < 1990:
            return False
        
        if (date_obj - now).days > 1:
            return False
        
        # Must be not more than 10 years old for news articles
        if (now - date_obj).days > 3650:  # 10 years
            return False
        
        return True
    
    def _get_domain_confidence_boost(self, url: str) -> float:
        """Get confidence boost based on domain success history"""
        try:
            from urllib.parse import urlparse
            domain = urlparse(url).netloc.lower()
            
            if domain in self.learned_patterns:
                success_rate = self.learned_patterns[domain].get('success_rate', 0)
                return min(success_rate * 0.2, 0.20)  # Max 20% boost
            
        except Exception:
            pass
        
        return 0.0
    
    def _get_learned_selectors(self, url: str) -> List[str]:
        """Get domain-specific learned selectors"""
        try:
            from urllib.parse import urlparse
            domain = urlparse(url).netloc.lower()
            
            if domain in self.learned_patterns:
                return self.learned_patterns[domain].get('successful_selectors', [])
            
        except Exception:
            pass
        
        return []
    
    def _record_successful_extraction(self, url: str, method: str, html_content: str, date_obj: datetime):
        """Record successful extraction for adaptive learning"""
        try:
            from urllib.parse import urlparse, parse_qs
            domain = urlparse(url).netloc.lower()
            
            if domain not in self.learned_patterns:
                self.learned_patterns[domain] = {
                    'successful_selectors': [],
                    'success_count': 0,
                    'total_attempts': 0,
                    'success_rate': 0.0,
                    'url_query_params': set(),  # Track query params that contain dates
                    'url_path_patterns': []  # Track successful URL path patterns
                }
            
            domain_data = self.learned_patterns[domain]
            domain_data['success_count'] += 1
            domain_data['total_attempts'] += 1
            domain_data['success_rate'] = domain_data['success_count'] / domain_data['total_attempts']
            
            # Learn URL patterns that worked
            if method == 'url_patterns':
                parsed_url = urlparse(url)
                # Learn query parameters that contain dates
                query_params = parse_qs(parsed_url.query)
                for param_name in query_params.keys():
                    if 'url_query_params' not in domain_data:
                        domain_data['url_query_params'] = set()
                    domain_data['url_query_params'].add(param_name)
                    logger.info(f"📚 Learned: domain '{domain}' uses query param '{param_name}' for dates")
                
                # Learn URL path patterns (for /YYYY/MM/DD/ style)
                if parsed_url.path:
                    path_pattern = self._extract_path_pattern(parsed_url.path)
                    if path_pattern and path_pattern not in domain_data.get('url_path_patterns', []):
                        if 'url_path_patterns' not in domain_data:
                            domain_data['url_path_patterns'] = []
                        domain_data['url_path_patterns'].append(path_pattern)
                        logger.info(f"📚 Learned: domain '{domain}' uses path pattern '{path_pattern}' for dates")
            
            # Learn CSS selectors that worked
            if method == 'css_selectors':
                # This is a simplified approach - in practice, you'd track which specific selector worked
                pass
            
            # Save learned patterns periodically (every 10 successful extractions)
            if domain_data['success_count'] % 10 == 0:
                self._save_learned_patterns()
                logger.info(f"💾 Saved learned patterns (total domains: {len(self.learned_patterns)})")
                
        except Exception as e:
            logger.debug(f"Learning record error: {e}")
    
    def _extract_path_pattern(self, path: str) -> Optional[str]:
        """Extract a generalizable pattern from a URL path"""
        try:
            # Replace date-like components with placeholders
            pattern = re.sub(r'\d{4}', 'YYYY', path)
            pattern = re.sub(r'\d{1,2}', 'DD', pattern)
            # Only return if it looks like a date pattern
            if 'YYYY' in pattern or 'DD' in pattern:
                return pattern
        except Exception:
            pass
        return None
    
    def _build_date_indicators(self) -> Dict[str, List[str]]:
        """Build comprehensive date indicator patterns for intelligent discovery"""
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
    
    def _discover_date_selectors(self, soup: BeautifulSoup, url: str) -> List[Dict[str, Any]]:
        """Discover new CSS selectors that might contain dates"""
        discovered = []
        domain = self._extract_domain(url)
        
        # Find elements with date-related attributes
        for attr in self.date_indicators['html_attributes']:
            elements = soup.find_all(attrs={attr: True})
            if elements:
                selector = f'[{attr}]'
                confidence = self._calculate_pattern_confidence(elements, attr)
                discovered.append({
                    'selector': selector,
                    'confidence': confidence,
                    'type': 'attribute',
                    'domain': domain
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
                    'type': 'class',
                    'domain': domain
                })
        
        return sorted(discovered, key=lambda x: x['confidence'], reverse=True)
    
    def _discover_date_patterns_in_text(self, text: str) -> List[Dict[str, Any]]:
        """Discover new date patterns in text using intelligent analysis"""
        patterns = []
        
        # Look for temporal words followed by date patterns
        for lang, words in self.temporal_words.items():
            for word in words:
                pattern = rf'{re.escape(word)}\s+[:\s]*([^.!?\n]*?)(?=[.!?\n]|$)'
                matches = re.findall(pattern, text, re.IGNORECASE)
                
                if matches:
                    refined_pattern = self._refine_pattern_from_matches(matches)
                    if refined_pattern:
                        patterns.append({
                            'pattern': refined_pattern,
                            'confidence': 0.7,
                            'source': f'temporal_word_{word}'
                        })
        
        return patterns
    
    def _refine_pattern_from_matches(self, matches: List[str]) -> Optional[str]:
        """Refine a pattern based on successful matches"""
        if not matches:
            return None
        
        common_structures = []
        for match in matches[:5]:  # Analyze first 5 matches
            match = match.strip()
            if len(match) > 5 and len(match) < 100:
                if re.search(r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}', match):
                    common_structures.append(match)
        
        if common_structures:
            return r'\d{1,2}[/-]\d{1,2}[/-]\d{2,4}(?:\s+\d{1,2}:\d{2})?'
        
        return None
    
    def _calculate_pattern_confidence(self, elements: List, pattern: str) -> float:
        """Calculate confidence score for a discovered pattern"""
        if not elements:
            return 0.0
        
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
        
        return {}
    
    def _save_learned_patterns(self):
        """Save learned patterns to file"""
        try:
            with open(self.learning_file, 'wb') as f:
                pickle.dump(self.learned_patterns, f)
        except Exception as e:
            logger.debug(f"Could not save learned patterns: {e}")
    
    def get_extraction_statistics(self) -> Dict[str, Dict[str, Any]]:
        """Get statistics on extraction method performance"""
        stats = {}
        for method, data in self.extraction_stats.items():
            if data['attempts'] > 0:
                success_rate = data['successes'] / data['attempts']
                stats[method] = {
                    'attempts': data['attempts'],
                    'successes': data['successes'],
                    'success_rate': success_rate,
                    'effectiveness': 'High' if success_rate > 0.7 else 'Medium' if success_rate > 0.4 else 'Low'
                }
        
        return stats
    
    def reset_statistics(self):
        """Reset extraction statistics"""
        for method in self.extraction_stats:
            self.extraction_stats[method] = {'attempts': 0, 'successes': 0}
