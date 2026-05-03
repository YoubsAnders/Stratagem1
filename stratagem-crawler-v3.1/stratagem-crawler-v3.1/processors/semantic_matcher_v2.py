"""
Production-Ready Semantic Matcher V2

A clean, fast, and accurate semantic matcher designed for production web crawling.
Focuses on core functionality: keyword matching with geographic validation.
"""

import logging
import re
import json
from typing import List, Dict, Tuple, Optional
from dataclasses import dataclass
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class MatchResult:
    """Simple, clear result structure"""
    is_relevant: bool
    confidence: float
    matched_keywords: List[str]
    match_type: str  # 'exact', 'phrase', 'semantic'
    geographic_valid: bool

class SemanticMatcherV2:
    """
    Production-ready semantic matcher with clean architecture:
    1. Fast keyword matching
    2. Simple geographic validation
    3. Clear, predictable thresholds
    4. Minimal dependencies
    """
    
    def __init__(self, api_client: Optional[NLPConstantsAPI] = None, use_api: bool = False):
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Simple configuration
        self.keywords = []
        self.compiled_patterns = {}
        
        # Geographic validation data
        self.geographic_data = self._load_geographic_data()
        self.geographic_mappings = self._load_geographic_mappings()
        
        # Translation mappings for multilingual support
        self.translation_mappings = self._load_translation_mappings()
        
        logger.info("✅ SemanticMatcherV2 initialized")
    
    def _get_nlp_constants_client(self):
        """Get the appropriate NLP constants client"""
        if self.use_api and self.api_client:
            return NLPConstantsHybrid(
                api_client=self.api_client,
                json_fallback_path='data/nlp_constants.json'
            )
        else:
            return NLPConstantsHybrid(
                api_client=None,
                json_fallback_path='data/nlp_constants.json'
            )
    
    def _load_geographic_mappings(self) -> Dict[str, List[str]]:
        """Load geographic mappings using hybrid approach: comprehensive data + fallback"""
        port_mappings = {}
        
        # Define our target ports
        target_ports = ['douala', 'kribi', 'malabo', 'lomé', 'lome']
        
        for port in target_ports:
            port_country = self._get_port_country_from_data(port)
            if port_country:
                # Use comprehensive geographic data
                geographic_terms = self._get_geographic_terms_for_country(port_country)
                port_mappings[port] = geographic_terms
            else:
                # Fallback to hardcoded mappings for ports not in comprehensive data
                port_mappings[port] = self._get_fallback_geographic_terms(port)
        
        return port_mappings
    
    def _get_fallback_geographic_terms(self, port: str) -> List[str]:
        """Get fallback geographic terms for ports not in comprehensive data"""
        fallback_mappings = {
            'malabo': ['equatorial guinea', 'guinée équatoriale', 'malabo', 'bata'],
            'lomé': ['togo', 'lomé', 'lome', 'togolais'],
            'lome': ['togo', 'lomé', 'lome', 'togolais'],
            'kribi': ['cameroon', 'cameroun', 'kribi']
        }
        return fallback_mappings.get(port.lower(), [])
    
    def _load_geographic_data(self) -> Dict:
        """Load comprehensive geographic data from JSON file"""
        try:
            with open('data/geographic_locations.json', 'r', encoding='utf-8') as f:
                geographic_data = json.load(f)
            
            logger.info("✅ Loaded comprehensive geographic data")
            return geographic_data
        except Exception as e:
            logger.warning(f"⚠️ Failed to load geographic data: {e}")
            return {}
    
    def _load_translation_mappings(self) -> Dict[str, List[str]]:
        """Load multi-tier translation mappings from NLP constants"""
        try:
            # Get all tier translations
            maritime_tier = self.nlp_constants.get_maritime_tier_translations()
            business_tier = self.nlp_constants.get_business_tier_translations()
            general_tier = self.nlp_constants.get_general_tier_translations()
            
            # Create comprehensive translation mappings
            translations = {}
            
            # Merge all tiers
            all_tiers = {**maritime_tier, **business_tier, **general_tier}
            
            # Add translations with reverse mappings
            for english_word, french_words in all_tiers.items():
                if isinstance(french_words, list):
                    translations[english_word] = french_words
                    
                    # Add reverse mappings (French to English)
                    for french_word in french_words:
                        if french_word not in translations:
                            translations[french_word] = []
                        if english_word not in translations[french_word]:
                            translations[french_word].append(english_word)
                else:
                    translations[english_word] = [french_words]
                    if french_words not in translations:
                        translations[french_words] = []
                    if english_word not in translations[french_words]:
                        translations[french_words].append(english_word)
            
            logger.info(f"✅ Loaded {len(translations)} translation mappings from multi-tier structure")
            return translations
            
        except Exception as e:
            logger.warning(f"Failed to load multi-tier translation mappings: {e}")
            # Fallback to basic translations
            return {
                'development': ['développement'],
                'développement': ['development'],
                'port': ['port'],
                'portuaire': ['port', 'maritime'],
                'maritime': ['maritime', 'naval'],
                'shipping': ['transport maritime'],
                'terminal': ['terminal'],
                'container': ['conteneur'],
                'conteneur': ['container'],
                'cargo': ['fret'],
                'fret': ['cargo'],
                'logistics': ['logistique'],
                'logistique': ['logistics'],
                'trade': ['commerce'],
                'commerce': ['trade'],
                'import': ['importation'],
                'importation': ['import'],
                'export': ['exportation'],
                'exportation': ['export']
            }
    
    def setup(self, keywords: List[str]) -> None:
        """Setup the matcher with keywords"""
        self.keywords = [kw.lower().strip() for kw in keywords if kw.strip()]
        
        if not self.keywords:
            logger.warning("⚠️ No keywords provided for semantic matcher")
            return
        
        # Expand keywords with translations for multilingual support
        self.keywords = self._expand_keywords_with_translations(self.keywords)
        
        # Pre-compile patterns for fast matching
        self.compiled_patterns = self._compile_keyword_patterns()
        
        logger.info(f"✅ SemanticMatcherV2 setup with {len(self.keywords)} keywords (including translations)")
    
    def _compile_keyword_patterns(self) -> Dict[str, re.Pattern]:
        """Compile regex patterns for fast keyword matching"""
        patterns = {}
        
        for keyword in self.keywords:
            # Create flexible pattern for multi-word phrases
            if ' ' in keyword:
                # Multi-word phrase: allow flexible spacing
                words = keyword.split()
                pattern_str = r'\s+'.join(re.escape(word) for word in words)
                pattern_str = rf'\b{pattern_str}\b'
            else:
                # Single word: exact match
                pattern_str = rf'\b{re.escape(keyword)}\b'
            
            patterns[keyword] = re.compile(pattern_str, re.IGNORECASE)
        
        return patterns
    
    def match(self, text: str) -> MatchResult:
        """
        Main matching function with clear, predictable logic:
        1. Check for exact keyword matches
        2. Validate geographic context if needed
        3. Return clear result
        """
        if not self.keywords:
            return MatchResult(
                is_relevant=False,
                confidence=0.0,
                matched_keywords=[],
                match_type='none',
                geographic_valid=True
            )
        
        text_lower = text.lower()
        
        # Step 1: Find exact keyword matches
        matched_keywords = self._find_exact_matches(text_lower)
        
        # Step 2: Determine match type and confidence
        if matched_keywords:
            match_type = 'exact'
            confidence = min(len(matched_keywords) / len(self.keywords), 1.0)
        else:
            # Check for phrase matches (partial word matches)
            matched_keywords = self._find_phrase_matches(text_lower)
            if matched_keywords:
                match_type = 'phrase'
                confidence = min(len(matched_keywords) / len(self.keywords) * 0.7, 0.7)
            else:
                match_type = 'none'
                confidence = 0.0
        
        # Step 3: Geographic validation for port-specific keywords
        geographic_valid = self._validate_geography(text_lower, matched_keywords)
        
        # Step 4: Determine relevance
        is_relevant = self._determine_relevance(matched_keywords, match_type, geographic_valid)
        
        return MatchResult(
            is_relevant=is_relevant,
            confidence=confidence,
            matched_keywords=matched_keywords,
            match_type=match_type,
            geographic_valid=geographic_valid
        )
    
    def _find_exact_matches(self, text_lower: str) -> List[str]:
        """Find exact keyword matches using compiled patterns"""
        matches = []
        
        for keyword, pattern in self.compiled_patterns.items():
            if pattern.search(text_lower):
                matches.append(keyword)
                logger.debug(f"🎯 Exact match: '{keyword}'")
        
        return matches
    
    def _find_phrase_matches(self, text_lower: str) -> List[str]:
        """Find phrase matches (all words from multi-word keywords present)"""
        matches = []
        
        for keyword in self.keywords:
            if ' ' in keyword:
                words = keyword.split()
                if all(word in text_lower for word in words):
                    matches.append(keyword)
                    logger.debug(f"🔍 Phrase match: '{keyword}' (all words found)")
        
        return matches
    
    def _validate_geography(self, text_lower: str, matched_keywords: List[str]) -> bool:
        """
        Validate geographic context for port-specific keywords using comprehensive geographic data.
        CRITICAL: Prevents cross-port contamination (e.g., "Port de Malabo" matching Douala content)
        """
        # Check if any matched keyword is port-specific
        port_keywords = []
        for keyword in matched_keywords:
            for port_name in self.geographic_mappings.keys():
                if port_name in keyword:
                    port_keywords.append((keyword, port_name))
        
        # If no port-specific keywords, no geographic validation needed
        if not port_keywords:
            return True
        
        # For port-specific keywords, check geographic context using comprehensive data
        for keyword, port_name in port_keywords:
            expected_geography = self.geographic_mappings[port_name]
            
            # Enhanced geographic validation using comprehensive data
            has_geography = self._check_comprehensive_geography(text_lower, port_name, expected_geography)
            
            # Check for conflicting ports (cross-contamination)
            conflicting_ports = self._check_conflicting_geography(text_lower, port_name)
            
            if has_geography and not conflicting_ports:
                logger.debug(f"✅ Geographic validation passed for '{keyword}' (port: {port_name})")
                return True
            elif conflicting_ports:
                logger.warning(f"🚫 Geographic validation failed for '{keyword}' (port: {port_name}): Conflicting ports found: {conflicting_ports}")
                return False
            else:
                logger.warning(f"🚫 Geographic validation failed for '{keyword}' (port: {port_name}): No geographic context found")
        
        # If we have port keywords but no geographic context, reject
        return False
    
    def _check_comprehensive_geography(self, text_lower: str, port_name: str, expected_geography: List[str]) -> bool:
        """Check geography using comprehensive geographic data"""
        # Check basic expected geography
        has_basic_geography = any(geo_term in text_lower for geo_term in expected_geography)
        
        if has_basic_geography:
            return True
        
        # Check comprehensive geographic data
        if not self.geographic_data:
            return False
        
        # Get country for the port
        port_country = self._get_port_country_from_data(port_name)
        if not port_country:
            return False
        
        # Check for country names in both languages
        countries_en = self.geographic_data.get('countries', {}).get('en', [])
        countries_fr = self.geographic_data.get('countries', {}).get('fr', [])
        
        # Check if country appears in text
        country_found = False
        for country in countries_en + countries_fr:
            if country.lower() in text_lower:
                # Check if this country matches our port's country
                if self._countries_match(country, port_country):
                    country_found = True
                    break
        
        # Check for cities in the same country
        cities_en = self.geographic_data.get('cities', {}).get('en', [])
        cities_fr = self.geographic_data.get('cities', {}).get('fr', [])
        city_country_map = self.geographic_data.get('cities', {}).get('country_map', {})
        
        city_found = False
        for city in cities_en + cities_fr:
            if city.lower() in text_lower:
                # Check if this city is in the same country as our port
                city_country = city_country_map.get(city, '')
                if self._countries_match(city_country, port_country):
                    city_found = True
                    break
        
        return country_found or city_found
    
    def _check_conflicting_geography(self, text_lower: str, port_name: str) -> List[str]:
        """Check for conflicting geographic references"""
        conflicting_ports = []
        
        for other_port, other_geography in self.geographic_mappings.items():
            if other_port != port_name:
                # Check if text contains geography for other ports
                if any(geo_term in text_lower for geo_term in other_geography):
                    conflicting_ports.append(other_port)
        
        # Also check comprehensive geographic data for conflicts
        if self.geographic_data:
            port_country = self._get_port_country_from_data(port_name)
            if port_country:
                # Check for other countries/cities that don't match our port
                countries_en = self.geographic_data.get('countries', {}).get('en', [])
                countries_fr = self.geographic_data.get('countries', {}).get('fr', [])
                
                for country in countries_en + countries_fr:
                    if country.lower() in text_lower:
                        if not self._countries_match(country, port_country):
                            # Found a conflicting country
                            conflicting_country = country.lower()
                            # Find which port this country belongs to
                            for other_port in self.geographic_mappings.keys():
                                if other_port != port_name:
                                    other_country = self._get_port_country_from_data(other_port)
                                    if other_country and self._countries_match(country, other_country):
                                        if other_port not in conflicting_ports:
                                            conflicting_ports.append(other_port)
        
        return conflicting_ports
    
    def _get_port_country_from_data(self, port_name: str) -> str:
        """Get the country for a port using comprehensive geographic data"""
        if not self.geographic_data:
            return ''
        
        # Use the city-to-country mapping from geographic data
        city_country_map = self.geographic_data.get('cities', {}).get('country_map', {})
        
        # Direct lookup
        country = city_country_map.get(port_name.title(), '')
        if country:
            return country
        
        # Try variations
        variations = [port_name.title(), port_name.lower(), port_name.upper()]
        for variation in variations:
            country = city_country_map.get(variation, '')
            if country:
                return country
        
        return ''
    
    def _get_geographic_terms_for_country(self, country: str) -> List[str]:
        """Get all geographic terms (cities, countries, aliases) for a given country"""
        if not self.geographic_data:
            return []
        
        terms = []
        
        # Add country name in both languages
        countries_en = self.geographic_data.get('countries', {}).get('en', [])
        countries_fr = self.geographic_data.get('countries', {}).get('fr', [])
        
        if country in countries_en:
            terms.append(country.lower())
        
        # Find French equivalent
        fr_to_en = self.geographic_data.get('countries', {}).get('fr_to_en', {})
        for fr_name, en_name in fr_to_en.items():
            if en_name == country:
                terms.append(fr_name.lower())
        
        # Add country aliases
        aliases = self.geographic_data.get('countries', {}).get('aliases', {})
        for alias, canonical in aliases.items():
            if canonical == country:
                terms.append(alias.lower())
        
        # Add cities in this country
        city_country_map = self.geographic_data.get('cities', {}).get('country_map', {})
        cities_en = self.geographic_data.get('cities', {}).get('en', [])
        cities_fr = self.geographic_data.get('cities', {}).get('fr', [])
        
        for city in cities_en + cities_fr:
            if city_country_map.get(city, '') == country:
                terms.append(city.lower())
        
        return list(set(terms))  # Remove duplicates
    
    def _countries_match(self, country1: str, country2: str) -> bool:
        """Check if two country names refer to the same country"""
        if not country1 or not country2:
            return False
        
        # Direct match
        if country1.lower() == country2.lower():
            return True
        
        # Check aliases and translations
        if self.geographic_data:
            aliases = self.geographic_data.get('countries', {}).get('aliases', {})
            fr_to_en = self.geographic_data.get('countries', {}).get('fr_to_en', {})
            
            # Check aliases
            for alias, canonical in aliases.items():
                if (country1.lower() == alias.lower() and country2.lower() == canonical.lower()) or \
                   (country2.lower() == alias.lower() and country1.lower() == canonical.lower()):
                    return True
            
            # Check French to English translations
            for fr_name, en_name in fr_to_en.items():
                if (country1.lower() == fr_name.lower() and country2.lower() == en_name.lower()) or \
                   (country2.lower() == fr_name.lower() and country1.lower() == en_name.lower()):
                    return True
        
        return False
    
    def _determine_relevance(self, matched_keywords: List[str], match_type: str, geographic_valid: bool) -> bool:
        """
        Determine if content is relevant based on clear, simple rules:
        1. Must have keyword matches
        2. Must pass geographic validation (if applicable)
        3. Use simple threshold based on match type
        """
        # No matches = not relevant
        if not matched_keywords:
            return False
        
        # Geographic validation failed = not relevant
        if not geographic_valid:
            return False
        
        # Simple thresholds based on match type
        if match_type == 'exact':
            return True  # Exact matches are always relevant
        elif match_type == 'phrase':
            return len(matched_keywords) >= 1  # At least one phrase match
        else:
            return False  # No matches = not relevant
    
    def get_stats(self) -> Dict[str, any]:
        """Get simple statistics"""
        return {
            'keywords_count': len(self.keywords),
            'patterns_compiled': len(self.compiled_patterns),
            'geographic_mappings': len(self.geographic_mappings)
        }
    
    def _expand_keywords_with_translations(self, keywords: List[str]) -> List[str]:
        """Expand keywords with context-aware translations"""
        expanded_keywords = []
        
        for keyword in keywords:
            # Add original keyword
            expanded_keywords.append(keyword)
            
            # Detect context for this keyword
            context = self._detect_context(keyword)
            
            # Get context-specific translations
            context_translations = self._get_context_translations(context)
            
            # Also get reverse translations (French to English)
            reverse_translations = self._get_reverse_translations(context_translations)
            
            # Expand keyword with translations
            words = keyword.lower().split()
            for i, word in enumerate(words):
                # Check direct translations
                if word in context_translations:
                    for translation in context_translations[word]:
                        new_keyword = words.copy()
                        new_keyword[i] = translation
                        expanded_keywords.append(" ".join(new_keyword))
                
                # Check reverse translations (French to English)
                if word in reverse_translations:
                    for translation in reverse_translations[word]:
                        new_keyword = words.copy()
                        new_keyword[i] = translation
                        expanded_keywords.append(" ".join(new_keyword))
            
            # Create comprehensive translations by applying all possible translations
            words = keyword.lower().split()
            if len(words) >= 2:  # Only for multi-word phrases
                # Try all combinations of translations
                self._create_translation_combinations(words, context_translations, reverse_translations, expanded_keywords)
            
            # Also try full phrase translations (word boundary matching)
            keyword_lower = keyword.lower()
            words_in_keyword = keyword_lower.split()
            
            for english_word, french_words in context_translations.items():
                if english_word in words_in_keyword:
                    for french_word in french_words:
                        new_words = words_in_keyword.copy()
                        for i, word in enumerate(new_words):
                            if word == english_word:
                                new_words[i] = french_word
                        new_keyword = " ".join(new_words)
                        if new_keyword != keyword_lower:
                            expanded_keywords.append(new_keyword)
            
            # Try reverse phrase translations (word boundary matching)
            for french_word, english_words in reverse_translations.items():
                if french_word in words_in_keyword:
                    for english_word in english_words:
                        new_words = words_in_keyword.copy()
                        for i, word in enumerate(new_words):
                            if word == french_word:
                                new_words[i] = english_word
                        new_keyword = " ".join(new_words)
                        if new_keyword != keyword_lower:
                            expanded_keywords.append(new_keyword)
            
            # Create word order variations for better matching
            if len(words_in_keyword) >= 2:
                # Try different word orders (for 2+ word phrases)
                for i in range(len(words_in_keyword)):
                    for j in range(i + 1, len(words_in_keyword)):
                        # Swap words
                        new_words = words_in_keyword.copy()
                        new_words[i], new_words[j] = new_words[j], new_words[i]
                        new_keyword = " ".join(new_words)
                        if new_keyword != keyword_lower:
                            expanded_keywords.append(new_keyword)
        
        # Remove duplicates while preserving order
        seen = set()
        unique_keywords = []
        for kw in expanded_keywords:
            if kw not in seen:
                seen.add(kw)
                unique_keywords.append(kw)
        
        logger.info(f"✅ Expanded {len(keywords)} keywords to {len(unique_keywords)} with context-aware translations")
        return unique_keywords
    
    def _get_reverse_translations(self, context_translations: Dict[str, List[str]]) -> Dict[str, List[str]]:
        """Get reverse translations (French to English)"""
        reverse_translations = {}
        
        for english_word, french_words in context_translations.items():
            for french_word in french_words:
                if french_word not in reverse_translations:
                    reverse_translations[french_word] = []
                if english_word not in reverse_translations[french_word]:
                    reverse_translations[french_word].append(english_word)
        
        return reverse_translations
    
    def _create_translation_combinations(self, words: List[str], context_translations: Dict[str, List[str]], reverse_translations: Dict[str, List[str]], expanded_keywords: List[str]):
        """Create comprehensive translation combinations"""
        # Get all possible translations for each word
        word_translations = []
        for word in words:
            translations = [word]  # Include original word
            if word in context_translations:
                translations.extend(context_translations[word])
            if word in reverse_translations:
                translations.extend(reverse_translations[word])
            word_translations.append(translations)
        
        # Create combinations (limit to avoid explosion)
        if len(word_translations) <= 3:  # Only for short phrases
            self._generate_combinations(word_translations, 0, [], expanded_keywords)
    
    def _generate_combinations(self, word_translations: List[List[str]], word_index: int, current_combination: List[str], expanded_keywords: List[str]):
        """Generate all possible word combinations"""
        if word_index == len(word_translations):
            # Complete combination
            keyword = " ".join(current_combination)
            if keyword not in expanded_keywords:
                expanded_keywords.append(keyword)
            return
        
        # Try each translation for current word
        for translation in word_translations[word_index]:
            new_combination = current_combination + [translation]
            self._generate_combinations(word_translations, word_index + 1, new_combination, expanded_keywords)
    
    def _detect_context(self, keyword: str) -> str:
        """Detect context based on keyword content"""
        return self.nlp_constants.detect_context(keyword)
    
    def _get_context_translations(self, context: str) -> Dict[str, List[str]]:
        """Get translations for specific context"""
        if context == 'maritime':
            return self.nlp_constants.get_maritime_tier_translations()
        elif context == 'business':
            return self.nlp_constants.get_business_tier_translations()
        elif context == 'general':
            return self.nlp_constants.get_general_tier_translations()
        else:
            # Return all translations for unknown context
            maritime = self.nlp_constants.get_maritime_tier_translations()
            business = self.nlp_constants.get_business_tier_translations()
            general = self.nlp_constants.get_general_tier_translations()
            return {**maritime, **business, **general}










































A clean, fast, and accurate semantic matcher designed for production web crawling.
Focuses on core functionality: keyword matching with geographic validation.
"""

import logging
import re
import json
from typing import List, Dict, Tuple, Optional
from dataclasses import dataclass
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class MatchResult:
    """Simple, clear result structure"""
    is_relevant: bool
    confidence: float
    matched_keywords: List[str]
    match_type: str  # 'exact', 'phrase', 'semantic'
    geographic_valid: bool

class SemanticMatcherV2:
    """
    Production-ready semantic matcher with clean architecture:
    1. Fast keyword matching
    2. Simple geographic validation
    3. Clear, predictable thresholds
    4. Minimal dependencies
    """
    
    def __init__(self, api_client: Optional[NLPConstantsAPI] = None, use_api: bool = False):
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Simple configuration
        self.keywords = []
        self.compiled_patterns = {}
        
        # Geographic validation data
        self.geographic_data = self._load_geographic_data()
        self.geographic_mappings = self._load_geographic_mappings()
        
        # Translation mappings for multilingual support
        self.translation_mappings = self._load_translation_mappings()
        
        logger.info("✅ SemanticMatcherV2 initialized")
    
    def _get_nlp_constants_client(self):
        """Get the appropriate NLP constants client"""
        if self.use_api and self.api_client:
            return NLPConstantsHybrid(
                api_client=self.api_client,
                json_fallback_path='data/nlp_constants.json'
            )
        else:
            return NLPConstantsHybrid(
                api_client=None,
                json_fallback_path='data/nlp_constants.json'
            )
    
    def _load_geographic_mappings(self) -> Dict[str, List[str]]:
        """Load geographic mappings using hybrid approach: comprehensive data + fallback"""
        port_mappings = {}
        
        # Define our target ports
        target_ports = ['douala', 'kribi', 'malabo', 'lomé', 'lome']
        
        for port in target_ports:
            port_country = self._get_port_country_from_data(port)
            if port_country:
                # Use comprehensive geographic data
                geographic_terms = self._get_geographic_terms_for_country(port_country)
                port_mappings[port] = geographic_terms
            else:
                # Fallback to hardcoded mappings for ports not in comprehensive data
                port_mappings[port] = self._get_fallback_geographic_terms(port)
        
        return port_mappings
    
    def _get_fallback_geographic_terms(self, port: str) -> List[str]:
        """Get fallback geographic terms for ports not in comprehensive data"""
        fallback_mappings = {
            'malabo': ['equatorial guinea', 'guinée équatoriale', 'malabo', 'bata'],
            'lomé': ['togo', 'lomé', 'lome', 'togolais'],
            'lome': ['togo', 'lomé', 'lome', 'togolais'],
            'kribi': ['cameroon', 'cameroun', 'kribi']
        }
        return fallback_mappings.get(port.lower(), [])
    
    def _load_geographic_data(self) -> Dict:
        """Load comprehensive geographic data from JSON file"""
        try:
            with open('data/geographic_locations.json', 'r', encoding='utf-8') as f:
                geographic_data = json.load(f)
            
            logger.info("✅ Loaded comprehensive geographic data")
            return geographic_data
        except Exception as e:
            logger.warning(f"⚠️ Failed to load geographic data: {e}")
            return {}
    
    def _load_translation_mappings(self) -> Dict[str, List[str]]:
        """Load multi-tier translation mappings from NLP constants"""
        try:
            # Get all tier translations
            maritime_tier = self.nlp_constants.get_maritime_tier_translations()
            business_tier = self.nlp_constants.get_business_tier_translations()
            general_tier = self.nlp_constants.get_general_tier_translations()
            
            # Create comprehensive translation mappings
            translations = {}
            
            # Merge all tiers
            all_tiers = {**maritime_tier, **business_tier, **general_tier}
            
            # Add translations with reverse mappings
            for english_word, french_words in all_tiers.items():
                if isinstance(french_words, list):
                    translations[english_word] = french_words
                    
                    # Add reverse mappings (French to English)
                    for french_word in french_words:
                        if french_word not in translations:
                            translations[french_word] = []
                        if english_word not in translations[french_word]:
                            translations[french_word].append(english_word)
                else:
                    translations[english_word] = [french_words]
                    if french_words not in translations:
                        translations[french_words] = []
                    if english_word not in translations[french_words]:
                        translations[french_words].append(english_word)
            
            logger.info(f"✅ Loaded {len(translations)} translation mappings from multi-tier structure")
            return translations
            
        except Exception as e:
            logger.warning(f"Failed to load multi-tier translation mappings: {e}")
            # Fallback to basic translations
            return {
                'development': ['développement'],
                'développement': ['development'],
                'port': ['port'],
                'portuaire': ['port', 'maritime'],
                'maritime': ['maritime', 'naval'],
                'shipping': ['transport maritime'],
                'terminal': ['terminal'],
                'container': ['conteneur'],
                'conteneur': ['container'],
                'cargo': ['fret'],
                'fret': ['cargo'],
                'logistics': ['logistique'],
                'logistique': ['logistics'],
                'trade': ['commerce'],
                'commerce': ['trade'],
                'import': ['importation'],
                'importation': ['import'],
                'export': ['exportation'],
                'exportation': ['export']
            }
    
    def setup(self, keywords: List[str]) -> None:
        """Setup the matcher with keywords"""
        self.keywords = [kw.lower().strip() for kw in keywords if kw.strip()]
        
        if not self.keywords:
            logger.warning("⚠️ No keywords provided for semantic matcher")
            return
        
        # Expand keywords with translations for multilingual support
        self.keywords = self._expand_keywords_with_translations(self.keywords)
        
        # Pre-compile patterns for fast matching
        self.compiled_patterns = self._compile_keyword_patterns()
        
        logger.info(f"✅ SemanticMatcherV2 setup with {len(self.keywords)} keywords (including translations)")
    
    def _compile_keyword_patterns(self) -> Dict[str, re.Pattern]:
        """Compile regex patterns for fast keyword matching"""
        patterns = {}
        
        for keyword in self.keywords:
            # Create flexible pattern for multi-word phrases
            if ' ' in keyword:
                # Multi-word phrase: allow flexible spacing
                words = keyword.split()
                pattern_str = r'\s+'.join(re.escape(word) for word in words)
                pattern_str = rf'\b{pattern_str}\b'
            else:
                # Single word: exact match
                pattern_str = rf'\b{re.escape(keyword)}\b'
            
            patterns[keyword] = re.compile(pattern_str, re.IGNORECASE)
        
        return patterns
    
    def match(self, text: str) -> MatchResult:
        """
        Main matching function with clear, predictable logic:
        1. Check for exact keyword matches
        2. Validate geographic context if needed
        3. Return clear result
        """
        if not self.keywords:
            return MatchResult(
                is_relevant=False,
                confidence=0.0,
                matched_keywords=[],
                match_type='none',
                geographic_valid=True
            )
        
        text_lower = text.lower()
        
        # Step 1: Find exact keyword matches
        matched_keywords = self._find_exact_matches(text_lower)
        
        # Step 2: Determine match type and confidence
        if matched_keywords:
            match_type = 'exact'
            confidence = min(len(matched_keywords) / len(self.keywords), 1.0)
        else:
            # Check for phrase matches (partial word matches)
            matched_keywords = self._find_phrase_matches(text_lower)
            if matched_keywords:
                match_type = 'phrase'
                confidence = min(len(matched_keywords) / len(self.keywords) * 0.7, 0.7)
            else:
                match_type = 'none'
                confidence = 0.0
        
        # Step 3: Geographic validation for port-specific keywords
        geographic_valid = self._validate_geography(text_lower, matched_keywords)
        
        # Step 4: Determine relevance
        is_relevant = self._determine_relevance(matched_keywords, match_type, geographic_valid)
        
        return MatchResult(
            is_relevant=is_relevant,
            confidence=confidence,
            matched_keywords=matched_keywords,
            match_type=match_type,
            geographic_valid=geographic_valid
        )
    
    def _find_exact_matches(self, text_lower: str) -> List[str]:
        """Find exact keyword matches using compiled patterns"""
        matches = []
        
        for keyword, pattern in self.compiled_patterns.items():
            if pattern.search(text_lower):
                matches.append(keyword)
                logger.debug(f"🎯 Exact match: '{keyword}'")
        
        return matches
    
    def _find_phrase_matches(self, text_lower: str) -> List[str]:
        """Find phrase matches (all words from multi-word keywords present)"""
        matches = []
        
        for keyword in self.keywords:
            if ' ' in keyword:
                words = keyword.split()
                if all(word in text_lower for word in words):
                    matches.append(keyword)
                    logger.debug(f"🔍 Phrase match: '{keyword}' (all words found)")
        
        return matches
    
    def _validate_geography(self, text_lower: str, matched_keywords: List[str]) -> bool:
        """
        Validate geographic context for port-specific keywords using comprehensive geographic data.
        CRITICAL: Prevents cross-port contamination (e.g., "Port de Malabo" matching Douala content)
        """
        # Check if any matched keyword is port-specific
        port_keywords = []
        for keyword in matched_keywords:
            for port_name in self.geographic_mappings.keys():
                if port_name in keyword:
                    port_keywords.append((keyword, port_name))
        
        # If no port-specific keywords, no geographic validation needed
        if not port_keywords:
            return True
        
        # For port-specific keywords, check geographic context using comprehensive data
        for keyword, port_name in port_keywords:
            expected_geography = self.geographic_mappings[port_name]
            
            # Enhanced geographic validation using comprehensive data
            has_geography = self._check_comprehensive_geography(text_lower, port_name, expected_geography)
            
            # Check for conflicting ports (cross-contamination)
            conflicting_ports = self._check_conflicting_geography(text_lower, port_name)
            
            if has_geography and not conflicting_ports:
                logger.debug(f"✅ Geographic validation passed for '{keyword}' (port: {port_name})")
                return True
            elif conflicting_ports:
                logger.warning(f"🚫 Geographic validation failed for '{keyword}' (port: {port_name}): Conflicting ports found: {conflicting_ports}")
                return False
            else:
                logger.warning(f"🚫 Geographic validation failed for '{keyword}' (port: {port_name}): No geographic context found")
        
        # If we have port keywords but no geographic context, reject
        return False
    
    def _check_comprehensive_geography(self, text_lower: str, port_name: str, expected_geography: List[str]) -> bool:
        """Check geography using comprehensive geographic data"""
        # Check basic expected geography
        has_basic_geography = any(geo_term in text_lower for geo_term in expected_geography)
        
        if has_basic_geography:
            return True
        
        # Check comprehensive geographic data
        if not self.geographic_data:
            return False
        
        # Get country for the port
        port_country = self._get_port_country_from_data(port_name)
        if not port_country:
            return False
        
        # Check for country names in both languages
        countries_en = self.geographic_data.get('countries', {}).get('en', [])
        countries_fr = self.geographic_data.get('countries', {}).get('fr', [])
        
        # Check if country appears in text
        country_found = False
        for country in countries_en + countries_fr:
            if country.lower() in text_lower:
                # Check if this country matches our port's country
                if self._countries_match(country, port_country):
                    country_found = True
                    break
        
        # Check for cities in the same country
        cities_en = self.geographic_data.get('cities', {}).get('en', [])
        cities_fr = self.geographic_data.get('cities', {}).get('fr', [])
        city_country_map = self.geographic_data.get('cities', {}).get('country_map', {})
        
        city_found = False
        for city in cities_en + cities_fr:
            if city.lower() in text_lower:
                # Check if this city is in the same country as our port
                city_country = city_country_map.get(city, '')
                if self._countries_match(city_country, port_country):
                    city_found = True
                    break
        
        return country_found or city_found
    
    def _check_conflicting_geography(self, text_lower: str, port_name: str) -> List[str]:
        """Check for conflicting geographic references"""
        conflicting_ports = []
        
        for other_port, other_geography in self.geographic_mappings.items():
            if other_port != port_name:
                # Check if text contains geography for other ports
                if any(geo_term in text_lower for geo_term in other_geography):
                    conflicting_ports.append(other_port)
        
        # Also check comprehensive geographic data for conflicts
        if self.geographic_data:
            port_country = self._get_port_country_from_data(port_name)
            if port_country:
                # Check for other countries/cities that don't match our port
                countries_en = self.geographic_data.get('countries', {}).get('en', [])
                countries_fr = self.geographic_data.get('countries', {}).get('fr', [])
                
                for country in countries_en + countries_fr:
                    if country.lower() in text_lower:
                        if not self._countries_match(country, port_country):
                            # Found a conflicting country
                            conflicting_country = country.lower()
                            # Find which port this country belongs to
                            for other_port in self.geographic_mappings.keys():
                                if other_port != port_name:
                                    other_country = self._get_port_country_from_data(other_port)
                                    if other_country and self._countries_match(country, other_country):
                                        if other_port not in conflicting_ports:
                                            conflicting_ports.append(other_port)
        
        return conflicting_ports
    
    def _get_port_country_from_data(self, port_name: str) -> str:
        """Get the country for a port using comprehensive geographic data"""
        if not self.geographic_data:
            return ''
        
        # Use the city-to-country mapping from geographic data
        city_country_map = self.geographic_data.get('cities', {}).get('country_map', {})
        
        # Direct lookup
        country = city_country_map.get(port_name.title(), '')
        if country:
            return country
        
        # Try variations
        variations = [port_name.title(), port_name.lower(), port_name.upper()]
        for variation in variations:
            country = city_country_map.get(variation, '')
            if country:
                return country
        
        return ''
    
    def _get_geographic_terms_for_country(self, country: str) -> List[str]:
        """Get all geographic terms (cities, countries, aliases) for a given country"""
        if not self.geographic_data:
            return []
        
        terms = []
        
        # Add country name in both languages
        countries_en = self.geographic_data.get('countries', {}).get('en', [])
        countries_fr = self.geographic_data.get('countries', {}).get('fr', [])
        
        if country in countries_en:
            terms.append(country.lower())
        
        # Find French equivalent
        fr_to_en = self.geographic_data.get('countries', {}).get('fr_to_en', {})
        for fr_name, en_name in fr_to_en.items():
            if en_name == country:
                terms.append(fr_name.lower())
        
        # Add country aliases
        aliases = self.geographic_data.get('countries', {}).get('aliases', {})
        for alias, canonical in aliases.items():
            if canonical == country:
                terms.append(alias.lower())
        
        # Add cities in this country
        city_country_map = self.geographic_data.get('cities', {}).get('country_map', {})
        cities_en = self.geographic_data.get('cities', {}).get('en', [])
        cities_fr = self.geographic_data.get('cities', {}).get('fr', [])
        
        for city in cities_en + cities_fr:
            if city_country_map.get(city, '') == country:
                terms.append(city.lower())
        
        return list(set(terms))  # Remove duplicates
    
    def _countries_match(self, country1: str, country2: str) -> bool:
        """Check if two country names refer to the same country"""
        if not country1 or not country2:
            return False
        
        # Direct match
        if country1.lower() == country2.lower():
            return True
        
        # Check aliases and translations
        if self.geographic_data:
            aliases = self.geographic_data.get('countries', {}).get('aliases', {})
            fr_to_en = self.geographic_data.get('countries', {}).get('fr_to_en', {})
            
            # Check aliases
            for alias, canonical in aliases.items():
                if (country1.lower() == alias.lower() and country2.lower() == canonical.lower()) or \
                   (country2.lower() == alias.lower() and country1.lower() == canonical.lower()):
                    return True
            
            # Check French to English translations
            for fr_name, en_name in fr_to_en.items():
                if (country1.lower() == fr_name.lower() and country2.lower() == en_name.lower()) or \
                   (country2.lower() == fr_name.lower() and country1.lower() == en_name.lower()):
                    return True
        
        return False
    
    def _determine_relevance(self, matched_keywords: List[str], match_type: str, geographic_valid: bool) -> bool:
        """
        Determine if content is relevant based on clear, simple rules:
        1. Must have keyword matches
        2. Must pass geographic validation (if applicable)
        3. Use simple threshold based on match type
        """
        # No matches = not relevant
        if not matched_keywords:
            return False
        
        # Geographic validation failed = not relevant
        if not geographic_valid:
            return False
        
        # Simple thresholds based on match type
        if match_type == 'exact':
            return True  # Exact matches are always relevant
        elif match_type == 'phrase':
            return len(matched_keywords) >= 1  # At least one phrase match
        else:
            return False  # No matches = not relevant
    
    def get_stats(self) -> Dict[str, any]:
        """Get simple statistics"""
        return {
            'keywords_count': len(self.keywords),
            'patterns_compiled': len(self.compiled_patterns),
            'geographic_mappings': len(self.geographic_mappings)
        }
    
    def _expand_keywords_with_translations(self, keywords: List[str]) -> List[str]:
        """Expand keywords with context-aware translations"""
        expanded_keywords = []
        
        for keyword in keywords:
            # Add original keyword
            expanded_keywords.append(keyword)
            
            # Detect context for this keyword
            context = self._detect_context(keyword)
            
            # Get context-specific translations
            context_translations = self._get_context_translations(context)
            
            # Also get reverse translations (French to English)
            reverse_translations = self._get_reverse_translations(context_translations)
            
            # Expand keyword with translations
            words = keyword.lower().split()
            for i, word in enumerate(words):
                # Check direct translations
                if word in context_translations:
                    for translation in context_translations[word]:
                        new_keyword = words.copy()
                        new_keyword[i] = translation
                        expanded_keywords.append(" ".join(new_keyword))
                
                # Check reverse translations (French to English)
                if word in reverse_translations:
                    for translation in reverse_translations[word]:
                        new_keyword = words.copy()
                        new_keyword[i] = translation
                        expanded_keywords.append(" ".join(new_keyword))
            
            # Create comprehensive translations by applying all possible translations
            words = keyword.lower().split()
            if len(words) >= 2:  # Only for multi-word phrases
                # Try all combinations of translations
                self._create_translation_combinations(words, context_translations, reverse_translations, expanded_keywords)
            
            # Also try full phrase translations (word boundary matching)
            keyword_lower = keyword.lower()
            words_in_keyword = keyword_lower.split()
            
            for english_word, french_words in context_translations.items():
                if english_word in words_in_keyword:
                    for french_word in french_words:
                        new_words = words_in_keyword.copy()
                        for i, word in enumerate(new_words):
                            if word == english_word:
                                new_words[i] = french_word
                        new_keyword = " ".join(new_words)
                        if new_keyword != keyword_lower:
                            expanded_keywords.append(new_keyword)
            
            # Try reverse phrase translations (word boundary matching)
            for french_word, english_words in reverse_translations.items():
                if french_word in words_in_keyword:
                    for english_word in english_words:
                        new_words = words_in_keyword.copy()
                        for i, word in enumerate(new_words):
                            if word == french_word:
                                new_words[i] = english_word
                        new_keyword = " ".join(new_words)
                        if new_keyword != keyword_lower:
                            expanded_keywords.append(new_keyword)
            
            # Create word order variations for better matching
            if len(words_in_keyword) >= 2:
                # Try different word orders (for 2+ word phrases)
                for i in range(len(words_in_keyword)):
                    for j in range(i + 1, len(words_in_keyword)):
                        # Swap words
                        new_words = words_in_keyword.copy()
                        new_words[i], new_words[j] = new_words[j], new_words[i]
                        new_keyword = " ".join(new_words)
                        if new_keyword != keyword_lower:
                            expanded_keywords.append(new_keyword)
        
        # Remove duplicates while preserving order
        seen = set()
        unique_keywords = []
        for kw in expanded_keywords:
            if kw not in seen:
                seen.add(kw)
                unique_keywords.append(kw)
        
        logger.info(f"✅ Expanded {len(keywords)} keywords to {len(unique_keywords)} with context-aware translations")
        return unique_keywords
    
    def _get_reverse_translations(self, context_translations: Dict[str, List[str]]) -> Dict[str, List[str]]:
        """Get reverse translations (French to English)"""
        reverse_translations = {}
        
        for english_word, french_words in context_translations.items():
            for french_word in french_words:
                if french_word not in reverse_translations:
                    reverse_translations[french_word] = []
                if english_word not in reverse_translations[french_word]:
                    reverse_translations[french_word].append(english_word)
        
        return reverse_translations
    
    def _create_translation_combinations(self, words: List[str], context_translations: Dict[str, List[str]], reverse_translations: Dict[str, List[str]], expanded_keywords: List[str]):
        """Create comprehensive translation combinations"""
        # Get all possible translations for each word
        word_translations = []
        for word in words:
            translations = [word]  # Include original word
            if word in context_translations:
                translations.extend(context_translations[word])
            if word in reverse_translations:
                translations.extend(reverse_translations[word])
            word_translations.append(translations)
        
        # Create combinations (limit to avoid explosion)
        if len(word_translations) <= 3:  # Only for short phrases
            self._generate_combinations(word_translations, 0, [], expanded_keywords)
    
    def _generate_combinations(self, word_translations: List[List[str]], word_index: int, current_combination: List[str], expanded_keywords: List[str]):
        """Generate all possible word combinations"""
        if word_index == len(word_translations):
            # Complete combination
            keyword = " ".join(current_combination)
            if keyword not in expanded_keywords:
                expanded_keywords.append(keyword)
            return
        
        # Try each translation for current word
        for translation in word_translations[word_index]:
            new_combination = current_combination + [translation]
            self._generate_combinations(word_translations, word_index + 1, new_combination, expanded_keywords)
    
    def _detect_context(self, keyword: str) -> str:
        """Detect context based on keyword content"""
        return self.nlp_constants.detect_context(keyword)
    
    def _get_context_translations(self, context: str) -> Dict[str, List[str]]:
        """Get translations for specific context"""
        if context == 'maritime':
            return self.nlp_constants.get_maritime_tier_translations()
        elif context == 'business':
            return self.nlp_constants.get_business_tier_translations()
        elif context == 'general':
            return self.nlp_constants.get_general_tier_translations()
        else:
            # Return all translations for unknown context
            maritime = self.nlp_constants.get_maritime_tier_translations()
            business = self.nlp_constants.get_business_tier_translations()
            general = self.nlp_constants.get_general_tier_translations()
            return {**maritime, **business, **general}













































