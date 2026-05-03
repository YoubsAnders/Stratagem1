"""
NLP Constants API Client for distributed systems
Fetches NLP constants from Laravel API instead of local JSON file
"""

import requests
import json
import logging
from typing import Dict, List, Any, Optional, Set
from functools import lru_cache
import time

logger = logging.getLogger(__name__)

class NLPConstantsAPI:
    """Client for fetching NLP constants from Laravel API"""
    
    def __init__(self, base_url: str, api_token: str, timeout: int = 30):
        self.base_url = base_url.rstrip('/')
        self.api_token = api_token
        self.timeout = timeout
        self.session = requests.Session()
        self.session.headers.update({
            'Authorization': f'Bearer {api_token}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        })
        
        # Cache settings
        self._cache_duration = 3600  # 1 hour
        self._cache_timestamps = {}
        self._cache_data = {}
    
    def _make_request(self, endpoint: str, params: Optional[Dict] = None) -> Dict[str, Any]:
        """Make API request with error handling"""
        url = f"{self.base_url}/nlp-constants/{endpoint}"
        
        try:
            response = self.session.get(url, params=params, timeout=self.timeout)
            response.raise_for_status()
            return response.json()
        except requests.exceptions.RequestException as e:
            logger.error(f"API request failed for {endpoint}: {e}")
            raise Exception(f"Failed to fetch NLP constants from API: {e}")
    
    def _is_cache_valid(self, key: str) -> bool:
        """Check if cached data is still valid"""
        if key not in self._cache_timestamps:
            return False
        
        return time.time() - self._cache_timestamps[key] < self._cache_duration
    
    def _get_cached_or_fetch(self, key: str, endpoint: str, params: Optional[Dict] = None) -> Any:
        """Get data from cache or fetch from API"""
        if self._is_cache_valid(key):
            logger.debug(f"Using cached data for {key}")
            return self._cache_data[key]
        
        logger.debug(f"Fetching fresh data for {key}")
        response = self._make_request(endpoint, params)
        
        if not response.get('success'):
            raise Exception(f"API returned error: {response}")
        
        data = response['data']
        self._cache_data[key] = data
        self._cache_timestamps[key] = time.time()
        
        return data
    
    def get_maritime_terms(self, language: str = 'en') -> List[str]:
        """Get maritime terms for a specific language"""
        key = f"maritime_terms_{language}"
        data = self._get_cached_or_fetch(key, 'maritime-terms', {'language': language})
        return data.get('terms', [])
    
    def get_french_translations(self) -> Dict[str, List[str]]:
        """Get French translations for semantic matching"""
        key = "french_translations"
        data = self._get_cached_or_fetch(key, 'french-translations')
        return data.get('translations', {})
    
    def get_maritime_boost_terms(self) -> List[str]:
        """Get maritime terms for boosting relevance scores"""
        key = "maritime_boost_terms"
        data = self._get_cached_or_fetch(key, 'maritime-boost-terms')
        return data.get('terms', [])
    
    def get_additional_maritime_context(self) -> List[str]:
        """Get additional maritime context for TF-IDF training"""
        key = "additional_maritime_context"
        data = self._get_cached_or_fetch(key, 'additional-maritime-context')
        return data.get('context', [])
    
    def get_semantic_thresholds(self) -> Dict[str, float]:
        """Get semantic matching thresholds"""
        key = "semantic_thresholds"
        data = self._get_cached_or_fetch(key, 'semantic-thresholds')
        return data.get('thresholds', {})
    
    def get_maritime_tier_translations(self) -> Dict[str, List[str]]:
        """Get maritime tier translations"""
        key = "maritime_tier_translations"
        data = self._get_cached_or_fetch(key, 'maritime-tier-translations')
        return data.get('translations', {})
    
    def get_business_tier_translations(self) -> Dict[str, List[str]]:
        """Get business tier translations"""
        key = "business_tier_translations"
        data = self._get_cached_or_fetch(key, 'business-tier-translations')
        return data.get('translations', {})
    
    def get_general_tier_translations(self) -> Dict[str, List[str]]:
        """Get general tier translations"""
        key = "general_tier_translations"
        data = self._get_cached_or_fetch(key, 'general-tier-translations')
        return data.get('translations', {})
    
    def get_context_indicators(self) -> Dict[str, List[str]]:
        """Get context detection indicators"""
        key = "context_indicators"
        data = self._get_cached_or_fetch(key, 'context-indicators')
        return data.get('indicators', {})
    
    def clear_cache(self):
        """Clear local cache"""
        self._cache_data.clear()
        self._cache_timestamps.clear()
        logger.info("NLP constants cache cleared")
    
    def get_all_constants(self) -> Dict[str, Any]:
        """Get all NLP constants (for debugging)"""
        response = self._make_request('all')
        return response.get('data', {})


# Fallback to JSON file if API is not available
class NLPConstantsHybrid:
    """Hybrid NLP constants that tries API first, falls back to JSON"""
    
    def __init__(self, api_client: Optional[NLPConstantsAPI] = None, json_fallback_path: Optional[str] = None):
        self.api_client = api_client
        self.json_fallback_path = json_fallback_path
        self._json_data = None
    
    def _load_json_fallback(self):
        """Load JSON data as fallback"""
        if self._json_data is not None:
            return self._json_data
        
        if not self.json_fallback_path:
            raise Exception("No API client or JSON fallback available")
        
        try:
            with open(self.json_fallback_path, 'r', encoding='utf-8') as f:
                self._json_data = json.load(f)
            logger.info("Loaded NLP constants from JSON fallback")
        except Exception as e:
            logger.error(f"Failed to load JSON fallback: {e}")
            raise
    
    def _try_api_or_fallback(self, api_method, fallback_method):
        """Try API method, fallback to JSON if it fails"""
        if self.api_client and hasattr(self.api_client, 'get_maritime_terms'):
            try:
                return api_method()
            except Exception as e:
                logger.warning(f"API call failed, using JSON fallback: {e}")
        
        return fallback_method()
    
    def get_maritime_terms(self, language: str = 'en') -> List[str]:
        """Get maritime terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_terms(language)
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('maritime_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_french_translations(self) -> Dict[str, List[str]]:
        """Get French translations with API/JSON fallback"""
        def api_call():
            return self.api_client.get_french_translations()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('french_translations', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_maritime_boost_terms(self) -> List[str]:
        """Get maritime boost terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_boost_terms()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('maritime_boost_terms', [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_additional_maritime_context(self) -> List[str]:
        """Get additional maritime context with API/JSON fallback"""
        def api_call():
            return self.api_client.get_additional_maritime_context()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('additional_maritime_context', [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_semantic_thresholds(self) -> Dict[str, float]:
        """Get semantic thresholds with API/JSON fallback"""
        def api_call():
            return self.api_client.get_semantic_thresholds()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('thresholds', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_maritime_tier_translations(self) -> Dict[str, List[str]]:
        """Get maritime tier translations with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_tier_translations()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('french_translations', {}).get('maritime_tier', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_business_tier_translations(self) -> Dict[str, List[str]]:
        """Get business tier translations with API/JSON fallback"""
        def api_call():
            return self.api_client.get_business_tier_translations()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('french_translations', {}).get('business_tier', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_general_tier_translations(self) -> Dict[str, List[str]]:
        """Get general tier translations with API/JSON fallback"""
        def api_call():
            return self.api_client.get_general_tier_translations()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('semantic_matching', {}).get('french_translations', {}).get('general_tier', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_context_indicators(self) -> Dict[str, List[str]]:
        """Get context detection indicators with API/JSON fallback"""
        def api_call():
            return self.api_client.get_context_indicators()
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('context_detection', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def detect_context(self, keyword: str) -> str:
        """Detect context based on keyword content"""
        context_indicators = self.get_context_indicators()
        
        keyword_lower = keyword.lower()
        
        # Check maritime context
        maritime_indicators = context_indicators.get('maritime_indicators', [])
        if any(indicator in keyword_lower for indicator in maritime_indicators):
            return 'maritime'
        
        # Check business context
        business_indicators = context_indicators.get('business_indicators', [])
        if any(indicator in keyword_lower for indicator in business_indicators):
            return 'business'
        
        # Check general context
        general_indicators = context_indicators.get('general_indicators', [])
        if any(indicator in keyword_lower for indicator in general_indicators):
            return 'general'
        
        return 'unknown'
    
    def detect_language(self, text: str) -> str:
        """Detect language using existing language detector utility"""
        from utils.language_detector import detect_language
        return detect_language(text, "nlp_constants_hybrid")
    
    def get_geographic_terms(self, language: str = 'en') -> List[str]:
        """Get geographic terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_terms(language)  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('geographic_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_organization_terms(self, language: str = 'en') -> List[str]:
        """Get organization terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_terms(language)  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('organization_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_stop_words(self, language: str = 'en') -> Set[str]:
        """Get stop words with API/JSON fallback"""
        def api_call():
            return set(self.api_client.get_maritime_terms(language))  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            current_language = language
            if current_language not in self._json_data.get("stop_words", {}):
                current_language = 'en'  # Default fallback
            
            stop_words = set()
            for category, words in self._json_data.get("stop_words", {}).get(current_language, {}).items():
                stop_words.update(words)
            
            return stop_words
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_all_terms(self, language: str = 'en') -> Dict[str, List[str]]:
        """Get all terms with API/JSON fallback"""
        def api_call():
            return {
                'maritime': self.api_client.get_maritime_terms(language),
                'geographic': self.get_geographic_terms(language),
                'organization': self.get_organization_terms(language)
            }
        
        def json_call():
            self._load_json_fallback()
            return {
                'maritime': self._json_data.get('maritime_terms', {}).get(language, []),
                'geographic': self._json_data.get('geographic_terms', {}).get(language, []),
                'organization': self._json_data.get('organization_terms', {}).get(language, [])
            }
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_topic_categories(self) -> Dict[str, Dict[str, Any]]:
        """Get topic categories with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('topic_categories', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_dynamic_terminology(self) -> Dict[str, Any]:
        """Get dynamic terminology with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('dynamic_terminology', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_org_phrases(self, language: str = "en") -> List[str]:
        """Get generic organization phrases with API/JSON fallback"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('generic_org_phrases', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def clear_cache(self):
        """Clear cache for both API and JSON"""
        if self.api_client:
            self.api_client.clear_cache()
        self._json_data = None
    
    # UI Filtering Methods
    def get_ui_keywords(self) -> List[str]:
        """Get UI keywords for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("ui_keywords", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_ui_indicators(self) -> List[str]:
        """Get UI indicators for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("ui_indicators", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_nav_patterns(self) -> List[str]:
        """Get navigation patterns for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("nav_patterns", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_ui_words(self) -> List[str]:
        """Get UI words for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("ui_words", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_phrases(self) -> List[str]:
        """Get generic phrases for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("generic_phrases", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_person_phrases(self) -> List[str]:
        """Get generic person phrases for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("generic_person_phrases", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_sentence_fragments(self) -> List[str]:
        """Get sentence fragments for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("sentence_fragments", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    # Topic Filtering Methods
    def get_common_words(self, language: str = "en") -> List[str]:
        """Get common words for filtering topics"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("common_words", {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_sentence_indicators(self, language: str = "en") -> List[str]:
        """Get sentence indicators for filtering topics"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("sentence_indicators", {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    # Entity Filtering Methods
    def get_url_indicators(self) -> List[str]:
        """Get URL indicators for filtering entities"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("entity_filtering", {}).get("url_indicators", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_punctuation_chars(self) -> List[str]:
        """Get punctuation characters for filtering entities"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("entity_filtering", {}).get("punctuation_chars", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    # Context Detection Methods
    def is_maritime_context(self, text: str, language: str = 'en') -> bool:
        """Check if text contains maritime context"""
        maritime_terms = self.get_maritime_terms(language)
        text_lower = text.lower()
        return any(term in text_lower for term in maritime_terms)
    
    def is_geographic_context(self, text: str, language: str = 'en') -> bool:
        """Check if text contains geographic context"""
        geographic_terms = self.get_geographic_terms(language)
        text_lower = text.lower()
        return any(term in text_lower for term in geographic_terms)
    
    def is_organization_context(self, text: str, language: str = 'en') -> bool:
        """Check if text contains organization context"""
        organization_terms = self.get_organization_terms(language)
        text_lower = text.lower()
        return any(term in text_lower for term in organization_terms)
    
    def is_ui_content(self, text: str) -> bool:
        """Check if content is UI elements or navigation"""
        text_lower = text.lower()
        
        # Check for UI indicators
        ui_indicators = self.get_ui_indicators()
        ui_count = sum(1 for indicator in ui_indicators if indicator in text_lower)
        
        # If too many UI indicators, likely UI content
        if ui_count >= 3:
            return True
        
        # Check for navigation patterns
        nav_patterns = self.get_nav_patterns()
        nav_count = sum(1 for pattern in nav_patterns if pattern in text_lower)
        if nav_count >= 2:
            return True
        
        # Check for excessive repetition of UI words
        words = text_lower.split()
        ui_words = self.get_ui_words()
        ui_word_count = sum(1 for word in words if word in ui_words)
        
        if len(words) > 0 and ui_word_count / len(words) > 0.3:  # More than 30% UI words
            return True
        
        return False
    
    # Statistics and Utility Methods
    def get_stats(self) -> Dict[str, Any]:
        """Get statistics about the NLP constants"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            dynamic_terms = self._json_data.get("dynamic_terminology", {})
            ui_filtering = self._json_data.get("ui_filtering", {})
            
            return {
                "stop_words_en": len(self.get_stop_words('en')),
                "stop_words_fr": len(self.get_stop_words('fr')),
                "maritime_terms_en": len(self.get_maritime_terms('en')),
                "maritime_terms_fr": len(self.get_maritime_terms('fr')),
                "geographic_terms_en": len(self.get_geographic_terms('en')),
                "geographic_terms_fr": len(self.get_geographic_terms('fr')),
                "organization_terms_en": len(self.get_organization_terms('en')),
                "organization_terms_fr": len(self.get_organization_terms('fr')),
                "topic_categories": len(self.get_topic_categories()),
                "dynamic_terms_en": len(dynamic_terms.get("dynamic_terms", {}).get("en", [])),
                "dynamic_terms_fr": len(dynamic_terms.get("dynamic_terms", {}).get("fr", [])),
                "total_dynamic_terms": dynamic_terms.get("learning_stats", {}).get("total_terms", 0),
                "terms_added": dynamic_terms.get("learning_stats", {}).get("terms_added", 0),
                "last_updated": dynamic_terms.get("last_updated", "Never"),
                "ui_keywords": len(ui_filtering.get("ui_keywords", [])),
                "ui_indicators": len(ui_filtering.get("ui_indicators", [])),
                "nav_patterns": len(ui_filtering.get("nav_patterns", [])),
                "generic_phrases": len(ui_filtering.get("generic_phrases", [])),
                "generic_person_phrases": len(ui_filtering.get("generic_person_phrases", [])),
                "sentence_fragments": len(ui_filtering.get("sentence_fragments", []))
            }
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def reload_data(self) -> None:
        """Reload data from JSON file (useful for updates)"""
        self._json_data = None
        logger.info("🔄 NLP constants reloaded from JSON")
    
    def add_dynamic_term(self, term: str, language: str, category: str = "general") -> None:
        """Add a new term to the dynamic terminology database"""
        def api_call():
            # Not available in API yet, would need to implement
            logger.warning("Dynamic term addition not available via API")
            return None
        
        def json_call():
            self._load_json_fallback()
            
            # Ensure dynamic_terminology structure exists
            if "dynamic_terminology" not in self._json_data:
                self._json_data["dynamic_terminology"] = {"categories": {}, "dynamic_terms": {"en": [], "fr": []}}
            
            # Add to dynamic terms
            if language not in self._json_data["dynamic_terminology"]["dynamic_terms"]:
                self._json_data["dynamic_terminology"]["dynamic_terms"][language] = []
            
            if term not in self._json_data["dynamic_terminology"]["dynamic_terms"][language]:
                self._json_data["dynamic_terminology"]["dynamic_terms"][language].append(term)
                
                # Update learning stats
                if "learning_stats" not in self._json_data["dynamic_terminology"]:
                    self._json_data["dynamic_terminology"]["learning_stats"] = {"total_terms": 0, "terms_added": 0}
                
                self._json_data["dynamic_terminology"]["learning_stats"]["terms_added"] += 1
                self._json_data["dynamic_terminology"]["learning_stats"]["total_terms"] = len(self._json_data["dynamic_terminology"]["dynamic_terms"]["en"]) + len(self._json_data["dynamic_terminology"]["dynamic_terms"]["fr"])
                
                # Save updated data
                self._save_data(self._json_data)
                logger.debug(f"✅ Added dynamic term '{term}' ({language}) to category '{category}'")
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def _save_data(self, data: Dict[str, Any]) -> None:
        """Save data back to JSON file"""
        if not self.json_fallback_path:
            logger.warning("Cannot save data: no JSON fallback path specified")
            return
            
        try:
            with open(self.json_fallback_path, 'w', encoding='utf-8') as f:
                json.dump(data, f, ensure_ascii=False, indent=2)
            self._json_data = data  # Update cached data
        except Exception as e:
            logger.error(f"❌ Error saving NLP constants: {e}")

            self._load_json_fallback()
            return self._json_data.get('geographic_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_organization_terms(self, language: str = 'en') -> List[str]:
        """Get organization terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_terms(language)  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('organization_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_stop_words(self, language: str = 'en') -> Set[str]:
        """Get stop words with API/JSON fallback"""
        def api_call():
            return set(self.api_client.get_maritime_terms(language))  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            current_language = language
            if current_language not in self._json_data.get("stop_words", {}):
                current_language = 'en'  # Default fallback
            
            stop_words = set()
            for category, words in self._json_data.get("stop_words", {}).get(current_language, {}).items():
                stop_words.update(words)
            
            return stop_words
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_all_terms(self, language: str = 'en') -> Dict[str, List[str]]:
        """Get all terms with API/JSON fallback"""
        def api_call():
            return {
                'maritime': self.api_client.get_maritime_terms(language),
                'geographic': self.get_geographic_terms(language),
                'organization': self.get_organization_terms(language)
            }
        
        def json_call():
            self._load_json_fallback()
            return {
                'maritime': self._json_data.get('maritime_terms', {}).get(language, []),
                'geographic': self._json_data.get('geographic_terms', {}).get(language, []),
                'organization': self._json_data.get('organization_terms', {}).get(language, [])
            }
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_topic_categories(self) -> Dict[str, Dict[str, Any]]:
        """Get topic categories with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('topic_categories', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_dynamic_terminology(self) -> Dict[str, Any]:
        """Get dynamic terminology with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('dynamic_terminology', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_org_phrases(self, language: str = "en") -> List[str]:
        """Get generic organization phrases with API/JSON fallback"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('generic_org_phrases', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def clear_cache(self):
        """Clear cache for both API and JSON"""
        if self.api_client:
            self.api_client.clear_cache()
        self._json_data = None
    
    def get_organization_terms(self, language: str = 'en') -> List[str]:
        """Get organization terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_terms(language)  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('organization_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_stop_words(self, language: str = 'en') -> Set[str]:
        """Get stop words with API/JSON fallback"""
        def api_call():
            return set(self.api_client.get_maritime_terms(language))  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            current_language = language
            if current_language not in self._json_data.get("stop_words", {}):
                current_language = 'en'  # Default fallback
            
            stop_words = set()
            for category, words in self._json_data.get("stop_words", {}).get(current_language, {}).items():
                stop_words.update(words)
            
            return stop_words
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_all_terms(self, language: str = 'en') -> Dict[str, List[str]]:
        """Get all terms with API/JSON fallback"""
        def api_call():
            return {
                'maritime': self.api_client.get_maritime_terms(language),
                'geographic': self.get_geographic_terms(language),
                'organization': self.get_organization_terms(language)
            }
        
        def json_call():
            self._load_json_fallback()
            return {
                'maritime': self._json_data.get('maritime_terms', {}).get(language, []),
                'geographic': self._json_data.get('geographic_terms', {}).get(language, []),
                'organization': self._json_data.get('organization_terms', {}).get(language, [])
            }
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_topic_categories(self) -> Dict[str, Dict[str, Any]]:
        """Get topic categories with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('topic_categories', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_dynamic_terminology(self) -> Dict[str, Any]:
        """Get dynamic terminology with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('dynamic_terminology', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_org_phrases(self, language: str = "en") -> List[str]:
        """Get generic organization phrases with API/JSON fallback"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('generic_org_phrases', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def clear_cache(self):
        """Clear cache for both API and JSON"""
        if self.api_client:
            self.api_client.clear_cache()
        self._json_data = None
    
    # UI Filtering Methods
    def get_ui_keywords(self) -> List[str]:
        """Get UI keywords for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("ui_keywords", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_ui_indicators(self) -> List[str]:
        """Get UI indicators for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("ui_indicators", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_nav_patterns(self) -> List[str]:
        """Get navigation patterns for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("nav_patterns", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_ui_words(self) -> List[str]:
        """Get UI words for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("ui_words", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_phrases(self) -> List[str]:
        """Get generic phrases for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("generic_phrases", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_person_phrases(self) -> List[str]:
        """Get generic person phrases for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("generic_person_phrases", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_sentence_fragments(self) -> List[str]:
        """Get sentence fragments for filtering"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("ui_filtering", {}).get("sentence_fragments", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    # Topic Filtering Methods
    def get_common_words(self, language: str = "en") -> List[str]:
        """Get common words for filtering topics"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("common_words", {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_sentence_indicators(self, language: str = "en") -> List[str]:
        """Get sentence indicators for filtering topics"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("sentence_indicators", {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    # Entity Filtering Methods
    def get_url_indicators(self) -> List[str]:
        """Get URL indicators for filtering entities"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("entity_filtering", {}).get("url_indicators", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_punctuation_chars(self) -> List[str]:
        """Get punctuation characters for filtering entities"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get("entity_filtering", {}).get("punctuation_chars", [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    # Context Detection Methods
    def is_maritime_context(self, text: str, language: str = 'en') -> bool:
        """Check if text contains maritime context"""
        maritime_terms = self.get_maritime_terms(language)
        text_lower = text.lower()
        return any(term in text_lower for term in maritime_terms)
    
    def is_geographic_context(self, text: str, language: str = 'en') -> bool:
        """Check if text contains geographic context"""
        geographic_terms = self.get_geographic_terms(language)
        text_lower = text.lower()
        return any(term in text_lower for term in geographic_terms)
    
    def is_organization_context(self, text: str, language: str = 'en') -> bool:
        """Check if text contains organization context"""
        organization_terms = self.get_organization_terms(language)
        text_lower = text.lower()
        return any(term in text_lower for term in organization_terms)
    
    def is_ui_content(self, text: str) -> bool:
        """Check if content is UI elements or navigation"""
        text_lower = text.lower()
        
        # Check for UI indicators
        ui_indicators = self.get_ui_indicators()
        ui_count = sum(1 for indicator in ui_indicators if indicator in text_lower)
        
        # If too many UI indicators, likely UI content
        if ui_count >= 3:
            return True
        
        # Check for navigation patterns
        nav_patterns = self.get_nav_patterns()
        nav_count = sum(1 for pattern in nav_patterns if pattern in text_lower)
        if nav_count >= 2:
            return True
        
        # Check for excessive repetition of UI words
        words = text_lower.split()
        ui_words = self.get_ui_words()
        ui_word_count = sum(1 for word in words if word in ui_words)
        
        if len(words) > 0 and ui_word_count / len(words) > 0.3:  # More than 30% UI words
            return True
        
        return False
    
    # Statistics and Utility Methods
    def get_stats(self) -> Dict[str, Any]:
        """Get statistics about the NLP constants"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            dynamic_terms = self._json_data.get("dynamic_terminology", {})
            ui_filtering = self._json_data.get("ui_filtering", {})
            
            return {
                "stop_words_en": len(self.get_stop_words('en')),
                "stop_words_fr": len(self.get_stop_words('fr')),
                "maritime_terms_en": len(self.get_maritime_terms('en')),
                "maritime_terms_fr": len(self.get_maritime_terms('fr')),
                "geographic_terms_en": len(self.get_geographic_terms('en')),
                "geographic_terms_fr": len(self.get_geographic_terms('fr')),
                "organization_terms_en": len(self.get_organization_terms('en')),
                "organization_terms_fr": len(self.get_organization_terms('fr')),
                "topic_categories": len(self.get_topic_categories()),
                "dynamic_terms_en": len(dynamic_terms.get("dynamic_terms", {}).get("en", [])),
                "dynamic_terms_fr": len(dynamic_terms.get("dynamic_terms", {}).get("fr", [])),
                "total_dynamic_terms": dynamic_terms.get("learning_stats", {}).get("total_terms", 0),
                "terms_added": dynamic_terms.get("learning_stats", {}).get("terms_added", 0),
                "last_updated": dynamic_terms.get("last_updated", "Never"),
                "ui_keywords": len(ui_filtering.get("ui_keywords", [])),
                "ui_indicators": len(ui_filtering.get("ui_indicators", [])),
                "nav_patterns": len(ui_filtering.get("nav_patterns", [])),
                "generic_phrases": len(ui_filtering.get("generic_phrases", [])),
                "generic_person_phrases": len(ui_filtering.get("generic_person_phrases", [])),
                "sentence_fragments": len(ui_filtering.get("sentence_fragments", []))
            }
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def reload_data(self) -> None:
        """Reload data from JSON file (useful for updates)"""
        self._json_data = None
        logger.info("🔄 NLP constants reloaded from JSON")
    
    def add_dynamic_term(self, term: str, language: str, category: str = "general") -> None:
        """Add a new term to the dynamic terminology database"""
        def api_call():
            # Not available in API yet, would need to implement
            logger.warning("Dynamic term addition not available via API")
            return None
        
        def json_call():
            self._load_json_fallback()
            
            # Ensure dynamic_terminology structure exists
            if "dynamic_terminology" not in self._json_data:
                self._json_data["dynamic_terminology"] = {"categories": {}, "dynamic_terms": {"en": [], "fr": []}}
            
            # Add to dynamic terms
            if language not in self._json_data["dynamic_terminology"]["dynamic_terms"]:
                self._json_data["dynamic_terminology"]["dynamic_terms"][language] = []
            
            if term not in self._json_data["dynamic_terminology"]["dynamic_terms"][language]:
                self._json_data["dynamic_terminology"]["dynamic_terms"][language].append(term)
                
                # Update learning stats
                if "learning_stats" not in self._json_data["dynamic_terminology"]:
                    self._json_data["dynamic_terminology"]["learning_stats"] = {"total_terms": 0, "terms_added": 0}
                
                self._json_data["dynamic_terminology"]["learning_stats"]["terms_added"] += 1
                self._json_data["dynamic_terminology"]["learning_stats"]["total_terms"] = len(self._json_data["dynamic_terminology"]["dynamic_terms"]["en"]) + len(self._json_data["dynamic_terminology"]["dynamic_terms"]["fr"])
                
                # Save updated data
                self._save_data(self._json_data)
                logger.debug(f"✅ Added dynamic term '{term}' ({language}) to category '{category}'")
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def _save_data(self, data: Dict[str, Any]) -> None:
        """Save data back to JSON file"""
        if not self.json_fallback_path:
            logger.warning("Cannot save data: no JSON fallback path specified")
            return
            
        try:
            with open(self.json_fallback_path, 'w', encoding='utf-8') as f:
                json.dump(data, f, ensure_ascii=False, indent=2)
            self._json_data = data  # Update cached data
        except Exception as e:
            logger.error(f"❌ Error saving NLP constants: {e}")

            self._load_json_fallback()
            return self._json_data.get('geographic_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_organization_terms(self, language: str = 'en') -> List[str]:
        """Get organization terms with API/JSON fallback"""
        def api_call():
            return self.api_client.get_maritime_terms(language)  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('organization_terms', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_stop_words(self, language: str = 'en') -> Set[str]:
        """Get stop words with API/JSON fallback"""
        def api_call():
            return set(self.api_client.get_maritime_terms(language))  # Use maritime terms as fallback
        
        def json_call():
            self._load_json_fallback()
            current_language = language
            if current_language not in self._json_data.get("stop_words", {}):
                current_language = 'en'  # Default fallback
            
            stop_words = set()
            for category, words in self._json_data.get("stop_words", {}).get(current_language, {}).items():
                stop_words.update(words)
            
            return stop_words
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_all_terms(self, language: str = 'en') -> Dict[str, List[str]]:
        """Get all terms with API/JSON fallback"""
        def api_call():
            return {
                'maritime': self.api_client.get_maritime_terms(language),
                'geographic': self.get_geographic_terms(language),
                'organization': self.get_organization_terms(language)
            }
        
        def json_call():
            self._load_json_fallback()
            return {
                'maritime': self._json_data.get('maritime_terms', {}).get(language, []),
                'geographic': self._json_data.get('geographic_terms', {}).get(language, []),
                'organization': self._json_data.get('organization_terms', {}).get(language, [])
            }
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_topic_categories(self) -> Dict[str, Dict[str, Any]]:
        """Get topic categories with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('topic_categories', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_dynamic_terminology(self) -> Dict[str, Any]:
        """Get dynamic terminology with API/JSON fallback"""
        def api_call():
            return {}  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('dynamic_terminology', {})
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def get_generic_org_phrases(self, language: str = "en") -> List[str]:
        """Get generic organization phrases with API/JSON fallback"""
        def api_call():
            return []  # Not available in API yet
        
        def json_call():
            self._load_json_fallback()
            return self._json_data.get('generic_org_phrases', {}).get(language, [])
        
        return self._try_api_or_fallback(api_call, json_call)
    
    def clear_cache(self):
        """Clear cache for both API and JSON"""
        if self.api_client:
            self.api_client.clear_cache()
        self._json_data = None