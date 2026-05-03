#!/usr/bin/env python3
"""
Dynamic Geographic Focus Processor with French-English NLP Support
================================================================

Uses spaCy NLP models for dynamic geographic location extraction combined with
intelligent pattern matching for French-English content.

Features:
- Dynamic geographic extraction using spaCy models (GPE only)
- French-English language detection and processing
- Country normalization with alias and bilingual mapping
- Aggressive text cleaning
- Deduplication and confidence scoring
- Returns clean country list for Laravel backend
- Loads geographic data from JSON file, falls back to embedded if missing
"""

import logging
import re
import os
import json
import spacy
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid
from typing import Dict, Any, List, Optional, Set
from core.models import CrawlResult

logger = logging.getLogger(__name__)


class GeographicFocusProcessor:
    """Dynamic geographic focus extraction using NLP with French-English support

    Extracts standardized country names from text using:
    - spaCy NLP models (GPE entities only)
    - Country alias and bilingual normalization
    - Aggressive text cleaning
    - Deduplication and confidence scoring

    Returns simple list of country names for Laravel backend.

    Loads geographic data from JSON file first, falls back to embedded if file missing.
    """

    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.max_locations = getattr(config.crawler, 'max_locations', 10) if config else 10

        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()

        # Load geographic data — try file first, fallback to embedded
        self.geographic_locations = self._load_geographic_locations()

        # Load NLP models
        self.nlp_models = self._load_nlp_models()

        # Use shared NLP constants
        self.stop_words = self.nlp_constants.get_stop_words('en') | self.nlp_constants.get_stop_words('fr')
        self.maritime_terms = self.nlp_constants.get_all_terms()

        logger.info("✅ Dynamic Geographic Focus Processor initialized with pure NLP models")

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

    def _load_geographic_locations(self) -> Dict[str, Any]:
        """Load geographic locations from JSON file, fallback to embedded data if missing"""
        json_path = os.path.join(os.path.dirname(__file__), '..', 'data', 'geographic_locations.json')

        if os.path.exists(json_path):
            try:
                with open(json_path, 'r', encoding='utf-8') as f:
                    data = json.load(f)
                # Validate minimal structure
                if self._is_valid_geographic_data(data):
                    logger.info("✅ Loaded geographic locations from JSON file")
                    return data
                else:
                    logger.warning("⚠️ Geographic JSON file is malformed — using embedded fallback")
            except Exception as e:
                logger.error(f"❌ Failed to load geographic_locations.json: {e} — using embedded fallback")

        # Fallback to embedded data
        embedded_data = self._get_embedded_geographic_data()
        logger.info("✅ Using embedded geographic data as fallback")
        return embedded_data

    def _is_valid_geographic_data(self, data: Dict) -> bool:
        """Validate that loaded JSON has required structure"""
        try:
            return (
                isinstance(data, dict) and
                'countries' in data and
                isinstance(data['countries'], dict) and
                'en' in data['countries'] and
                isinstance(data['countries']['en'], list) and
                len(data['countries']['en']) > 50  # sanity check: at least 50 countries
            )
        except:
            return False

    def _get_embedded_geographic_data(self) -> Dict[str, Any]:
        """Return embedded geographic data (fallback if file missing)"""
        return {
            "countries": {
                "en": [
                    "Afghanistan", "Albania", "Algeria", "Angola", "Argentina", "Armenia", "Australia", "Austria", "Azerbaijan",
                    "Bahrain", "Bangladesh", "Belarus", "Belgium", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi",
                    "Cambodia", "Cameroon", "Canada", "Cape Verde", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czech Republic",
                    "Denmark", "Djibouti", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia",
                    "Finland", "France",
                    "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Guatemala", "Guinea", "Guinea-Bissau", "Guyana",
                    "Haiti", "Honduras", "Hungary",
                    "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Israel", "Italy", "Ivory Coast",
                    "Jamaica", "Japan", "Jordan",
                    "Kazakhstan", "Kenya", "Kuwait", "Kyrgyzstan",
                    "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Lithuania", "Luxembourg",
                    "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Mauritania", "Mauritius", "Mexico", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar",
                    "Namibia", "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "North Macedonia", "Norway",
                    "Oman",
                    "Pakistan", "Panama", "Paraguay", "Peru", "Philippines", "Poland", "Portugal",
                    "Qatar",
                    "Romania", "Russia", "Rwanda",
                    "Saint Lucia", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Somalia", "South Africa", "South Korea", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria",
                    "Taiwan", "Tajikistan", "Tanzania", "Thailand", "Togo", "Tonga", "Tunisia", "Turkey", "Turkmenistan",
                    "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States", "Uruguay", "Uzbekistan",
                    "Vanuatu", "Vatican City", "Venezuela", "Vietnam",
                    "Yemen",
                    "Zambia", "Zimbabwe"
                ],
                "fr": [
                    "Afghanistan", "Albanie", "Algérie", "Angola", "Argentine", "Arménie", "Australie", "Autriche", "Azerbaïdjan",
                    "Bahreïn", "Bangladesh", "Bélarus", "Belgique", "Bénin", "Bhoutan", "Bolivie", "Bosnie-Herzégovine", "Botswana", "Brésil", "Brunéi", "Bulgarie", "Burkina Faso", "Burundi",
                    "Cambodge", "Cameroun", "Canada", "Cap-Vert", "République centrafricaine", "Tchad", "Chili", "Chine", "Colombie", "Comores", "Congo", "Costa Rica", "Croatie", "Cuba", "Chypre", "Tchéquie",
                    "Danemark", "Djibouti", "République dominicaine", "Équateur", "Égypte", "Salvador", "Guinée équatoriale", "Érythrée", "Estonie", "Eswatini", "Éthiopie",
                    "Finlande", "France",
                    "Gabon", "Gambie", "Géorgie", "Allemagne", "Ghana", "Grèce", "Guatemala", "Guinée", "Guinée-Bissau", "Guyana",
                    "Haïti", "Honduras", "Hongrie",
                    "Islande", "Inde", "Indonésie", "Iran", "Irak", "Irlande", "Israël", "Italie", "Côte d'Ivoire",
                    "Jamaïque", "Japon", "Jordanie",
                    "Kazakhstan", "Kenya", "Koweït", "Kirghizistan",
                    "Laos", "Lettonie", "Liban", "Lesotho", "Libéria", "Libye", "Lituanie", "Luxembourg",
                    "Madagascar", "Malawi", "Malaisie", "Maldives", "Mali", "Malte", "Mauritanie", "Maurice", "Mexique", "Moldavie", "Monaco", "Mongolie", "Monténégro", "Maroc", "Mozambique", "Myanmar",
                    "Namibie", "Népal", "Pays-Bas", "Nouvelle-Zélande", "Nicaragua", "Niger", "Nigeria", "Corée du Nord", "Macédoine du Nord", "Norvège",
                    "Oman",
                    "Pakistan", "Panama", "Paraguay", "Pérou", "Philippines", "Pologne", "Portugal",
                    "Qatar",
                    "Roumanie", "Russie", "Rwanda",
                    "Sainte-Lucie", "Samoa", "Saint-Marin", "Sao Tomé-et-Principe", "Arabie saoudite", "Sénégal", "Serbie", "Seychelles", "Sierra Leone", "Singapour", "Slovaquie", "Slovaquie", "Somalie", "Afrique du Sud", "Corée du Sud", "Espagne", "Sri Lanka", "Soudan", "Suriname", "Suède", "Suisse", "Syrie",
                    "Taïwan", "Tadjikistan", "Tanzanie", "Thaïlande", "Togo", "Tonga", "Tunisie", "Turquie", "Turkménistan",
                    "Ouganda", "Ukraine", "Émirats arabes unis", "Royaume-Uni", "États-Unis", "Uruguay", "Ouzbékistan",
                    "Vanuatu", "Cité du Vatican", "Venezuela", "Vietnam",
                    "Yémen",
                    "Zambie", "Zimbabwe"
                ],
                "aliases": {
                    "USA": "United States",
                    "U.S.A.": "United States",
                    "US": "United States",
                    "UK": "United Kingdom",
                    "UAE": "United Arab Emirates",
                    "Ivory Coast": "Côte d'Ivoire",
                    "Côte d'Ivoire": "Ivory Coast",
                    "Congo-Brazzaville": "Congo",
                    "Congo-Kinshasa": "Congo",
                    "DR Congo": "Congo",
                    "Holland": "Netherlands",
                    "Tchéquie": "Czech Republic",
                    "Czechia": "Czech Republic",
                    "Slovak Republic": "Slovakia",
                    "Eswatini": "Swaziland",
                    "Myanmar": "Burma",
                    "Burma": "Myanmar",
                    "Taiwan": "Taiwan",
                    "Republic of China": "Taiwan",
                    "Russia": "Russian Federation",
                    "North Korea": "Democratic People's Republic of Korea",
                    "South Korea": "Republic of Korea"
                },
                "fr_to_en": {
                    "États-Unis": "United States",
                    "Royaume-Uni": "United Kingdom",
                    "Émirats arabes unis": "United Arab Emirates",
                    "Côte d'Ivoire": "Ivory Coast",
                    "République centrafricaine": "Central African Republic",
                    "Cap-Vert": "Cape Verde",
                    "République dominicaine": "Dominican Republic",
                    "Guinée équatoriale": "Equatorial Guinea",
                    "Tchéquie": "Czech Republic",
                    "Corée du Nord": "North Korea",
                    "Corée du Sud": "South Korea",
                    "Macédoine du Nord": "North Macedonia",
                    "Nouvelle-Zélande": "New Zealand",
                    "Arabie saoudite": "Saudi Arabia",
                    "Sao Tomé-et-Principe": "Sao Tome and Principe",
                    "Afrique du Sud": "South Africa",
                    "Pays-Bas": "Netherlands",
                    "Bosnie-Herzégovine": "Bosnia and Herzegovina"
                }
            },
            "cities": {
                "en": [
                    "Abidjan", "Accra", "Addis Ababa", "Algiers", "Amsterdam", "Antananarivo", "Athens", "Bamako", "Bangkok", "Barcelona", "Beijing", "Berlin", "Bogotá", "Brasília", "Brazzaville", "Brussels", "Bucharest", "Budapest", "Cairo", "Cape Town", "Casablanca", "Chicago", "Copenhagen", "Dakar", "Damascus", "Dar es Salaam", "Delhi", "Douala", "Dublin", "Freetown", "Geneva", "Hamburg", "Hanoi", "Harare", "Havana", "Helsinki", "Istanbul", "Jakarta", "Johannesburg", "Kampala", "Khartoum", "Kigali", "Kinshasa", "Kuala Lumpur", "Lagos", "Lima", "Lisbon", "London", "Los Angeles", "Lusaka", "Madrid", "Manila", "Marseille", "Melilla", "Mexico City", "Milan", "Monrovia", "Montreal", "Moscow", "Mumbai", "Nairobi", "New York", "Nouakchott", "Ouagadougou", "Paris", "Prague", "Rabat", "Rome", "Rotterdam", "São Paulo", "Seoul", "Singapore", "Stockholm", "Sydney", "Tanger", "Tehran", "Tokyo", "Toronto", "Tripoli", "Tunis", "Vienna", "Warsaw", "Washington D.C.", "Yaoundé", "Zagreb"
                ],
                "fr": [
                    "Abidjan", "Accra", "Addis-Abeba", "Alger", "Amsterdam", "Antananarivo", "Athènes", "Bamako", "Bangkok", "Barcelone", "Pékin", "Berlin", "Bogotá", "Brasilia", "Brazzaville", "Bruxelles", "Bucarest", "Budapest", "Le Caire", "Le Cap", "Casablanca", "Chicago", "Copenhague", "Dakar", "Damas", "Dar es Salaam", "Delhi", "Douala", "Dublin", "Freetown", "Genève", "Hambourg", "Hanoï", "Harare", "La Havane", "Helsinki", "Istanbul", "Jakarta", "Johannesburg", "Kampala", "Khartoum", "Kigali", "Kinshasa", "Kuala Lumpur", "Lagos", "Lima", "Lisbonne", "Londres", "Los Angeles", "Lusaka", "Madrid", "Manille", "Marseille", "Melilla", "Mexico", "Milan", "Monrovia", "Montréal", "Moscou", "Mumbai", "Nairobi", "New York", "Nouakchott", "Ouagadougou", "Paris", "Prague", "Rabat", "Rome", "Rotterdam", "São Paulo", "Séoul", "Singapour", "Stockholm", "Sydney", "Tanger", "Téhéran", "Tokyo", "Toronto", "Tripoli", "Tunis", "Vienne", "Varsovie", "Washington", "Yaoundé", "Zagreb"
                ],
                "country_map": {
                    "Abidjan": "Ivory Coast",
                    "Accra": "Ghana",
                    "Addis Ababa": "Ethiopia",
                    "Algiers": "Algeria",
                    "Amsterdam": "Netherlands",
                    "Antananarivo": "Madagascar",
                    "Athens": "Greece",
                    "Bamako": "Mali",
                    "Bangkok": "Thailand",
                    "Barcelona": "Spain",
                    "Beijing": "China",
                    "Berlin": "Germany",
                    "Bogotá": "Colombia",
                    "Brasília": "Brazil",
                    "Brazzaville": "Congo",
                    "Brussels": "Belgium",
                    "Bucharest": "Romania",
                    "Budapest": "Hungary",
                    "Cairo": "Egypt",
                    "Cape Town": "South Africa",
                    "Casablanca": "Morocco",
                    "Chicago": "United States",
                    "Copenhagen": "Denmark",
                    "Dakar": "Senegal",
                    "Damascus": "Syria",
                    "Dar es Salaam": "Tanzania",
                    "Delhi": "India",
                    "Douala": "Cameroon",
                    "Dublin": "Ireland",
                    "Freetown": "Sierra Leone",
                    "Geneva": "Switzerland",
                    "Hamburg": "Germany",
                    "Hanoi": "Vietnam",
                    "Harare": "Zimbabwe",
                    "Havana": "Cuba",
                    "Helsinki": "Finland",
                    "Istanbul": "Turkey",
                    "Jakarta": "Indonesia",
                    "Johannesburg": "South Africa",
                    "Kampala": "Uganda",
                    "Khartoum": "Sudan",
                    "Kigali": "Rwanda",
                    "Kinshasa": "Congo",
                    "Kuala Lumpur": "Malaysia",
                    "Lagos": "Nigeria",
                    "Lima": "Peru",
                    "Lisbon": "Portugal",
                    "London": "United Kingdom",
                    "Los Angeles": "United States",
                    "Lusaka": "Zambia",
                    "Madrid": "Spain",
                    "Manila": "Philippines",
                    "Marseille": "France",
                    "Melilla": "Spain",
                    "Mexico City": "Mexico",
                    "Milan": "Italy",
                    "Monrovia": "Liberia",
                    "Montreal": "Canada",
                    "Moscow": "Russia",
                    "Mumbai": "India",
                    "Nairobi": "Kenya",
                    "New York": "United States",
                    "Nouakchott": "Mauritania",
                    "Ouagadougou": "Burkina Faso",
                    "Paris": "France",
                    "Prague": "Czech Republic",
                    "Rabat": "Morocco",
                    "Rome": "Italy",
                    "Rotterdam": "Netherlands",
                    "São Paulo": "Brazil",
                    "Seoul": "South Korea",
                    "Singapore": "Singapore",
                    "Stockholm": "Sweden",
                    "Sydney": "Australia",
                    "Tanger": "Morocco",
                    "Tehran": "Iran",
                    "Tokyo": "Japan",
                    "Toronto": "Canada",
                    "Tripoli": "Libya",
                    "Tunis": "Tunisia",
                    "Vienna": "Austria",
                    "Warsaw": "Poland",
                    "Washington D.C.": "United States",
                    "Yaoundé": "Cameroon",
                    "Zagreb": "Croatia"
                }
            },
            "regions": {
                "en": [
                    "Africa", "Asia", "Europe", "North America", "South America", "Central America", "Middle East", "Caribbean", "Mediterranean", "Baltic", "Scandinavia", "Balkans", "Maghreb", "Sahel", "Horn of Africa", "Persian Gulf", "Pacific", "Atlantic", "Indian Ocean", "Arctic", "Antarctica"
                ],
                "fr": [
                    "Afrique", "Asie", "Europe", "Amérique du Nord", "Amérique du Sud", "Amérique centrale", "Moyen-Orient", "Caraïbes", "Méditerranée", "Baltique", "Scandinavie", "Balkans", "Maghreb", "Sahel", "Corne de l'Afrique", "Golfe Persique", "Pacifique", "Atlantique", "Océan Indien", "Arctique", "Antarctique"
                ]
            }
        }

    def _load_nlp_models(self) -> Dict[str, Any]:
        """Load spaCy NLP models for French and English"""
        models = {}

        try:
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

    def _get_country_from_domain(self, url: str) -> Optional[str]:
        """Extract country from domain name when content doesn't contain countries"""
        if not url:
            return None
            
        try:
            from urllib.parse import urlparse
            parsed = urlparse(url)
            domain = parsed.netloc.lower()
            
            # Get domain mapping from JSON data
            domain_mapping = self.geographic_locations.get('domain_mapping', {})
            domain_country_map = domain_mapping.get('domains', {})
            country_tld_map = domain_mapping.get('country_tlds', {})
            
            # Check exact domain match
            if domain in domain_country_map:
                return domain_country_map[domain]
            
            # Check for country TLD patterns
            for tld, country in country_tld_map.items():
                if domain.endswith(tld):
                    return country
                    
            return None
            
        except Exception as e:
            logger.warning(f"⚠️ Error extracting country from domain {url}: {e}")
            return None
    
    def analyze_geographic_relevance_sync(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Extract geographic locations dynamically using NLP models"""
        if not result.content and not result.title:
            return None
        
        try:
            full_text = f"{result.title} {result.content}".strip()

            language = self._detect_language(full_text)
            nlp_model = self.nlp_models.get(language)

            if not nlp_model:
                logger.warning(f"⚠️ No NLP model available for language: {language}")
                return self._fallback_extraction(full_text)

            # Clean text before NLP
            clean_text = self._clean_text_for_extraction(full_text)

            # Extract with spaCy
            locations = self._extract_with_spacy(clean_text, nlp_model, language)

            # Filter, deduplicate, score
            filtered_locations = self._filter_and_score_locations(locations, clean_text, language)

            # If no countries found in content, try to infer from domain
            countries = [loc['name'] for loc in filtered_locations]
            extraction_method = 'dynamic_nlp'
            
            if not countries and result.url:
                domain_country = self._get_country_from_domain(result.url)
                if domain_country:
                    countries = [domain_country]
                    extraction_method = 'domain_inference'
                    logger.info(f"🌍 Inferred country from domain: {domain_country}")

            # Return clean list for Laravel
            return {
                'countries': countries,
                'total_countries': len(countries),
                'language_detected': language,
                'extraction_method': extraction_method
            }
            
        except Exception as e:
            logger.error(f"❌ Error extracting geographic locations: {e}")
            return None
    
    def _detect_language(self, text: str) -> str:
        """Dynamic language detection using shared utility"""
        return detect_language(text, "geographic_focus", self.nlp_models.get('en'))

    def _clean_text_for_extraction(self, text: str) -> str:
        """Clean text by removing HTML, URLs, markdown, and non-text noise"""
        # Remove URLs
        text = re.sub(r'https?://\S+|www\.\S+', '', text, flags=re.IGNORECASE)
        # Remove HTML tags
        text = re.sub(r'<[^>]+>', '', text)
        # Remove markdown links [text](url) → text
        text = re.sub(r'\[([^\]]+)\]\([^)]+\)', r'\1', text)
        # Remove standalone link fragments
        text = re.sub(r'\]\([^)]+\)', '', text)
        text = re.sub(r'\[([^\]]+)\]', r'\1', text)  # [link] → link
        # Keep only letters, spaces, hyphens, and accented characters
        text = re.sub(r'[^a-zA-ZÀ-ÿ\s\-]', ' ', text)
        # Normalize whitespace
        text = re.sub(r'\s+', ' ', text).strip()
        return text

    def _extract_with_spacy(self, text: str, nlp_model, language: str) -> List[Dict[str, Any]]:
        """Extract ONLY countries using spaCy NLP model (GPE only)"""
        locations = []
        
        try:
            doc = nlp_model(text)
            
            for ent in doc.ents:
                if ent.label_ not in ['GPE', 'LOC']:  # Geopolitical Entities and Locations
                    continue

                name = ent.text.strip()
                normalized_name = self._normalize_country_name(name, language)

                if not normalized_name or not self._is_country(normalized_name):
                    continue

                location_data = {
                    'name': normalized_name,
                    'original_name': name,
                    'type': 'country',
                    'confidence': 0.85,
                    'language': language,
                    'position': ent.start_char,
                    'context': self._get_location_context(text, ent.start_char, ent.end_char),
                    'spacy_label': ent.label_
                }
                locations.append(location_data)

            logger.info(f"✅ spaCy extracted {len(locations)} countries")
            
        except Exception as e:
            logger.error(f"❌ Error in spaCy country extraction: {e}")

        return locations

    def _normalize_country_name(self, name: str, language: str) -> Optional[str]:
        """Normalize country name using aliases and known lists"""
        name_clean = name.strip()

        # Direct match in English list
        if name_clean in self.geographic_locations['countries']['en']:
            return name_clean

        # Direct match in French list → map to English
        if name_clean in self.geographic_locations['countries']['fr']:
            fr_to_en = self.geographic_locations['countries'].get('fr_to_en', {})
            return fr_to_en.get(name_clean, name_clean)

        # Check aliases (works for both EN/FR)
        aliases = self.geographic_locations['countries'].get('aliases', {})
        if name_clean in aliases:
            canonical = aliases[name_clean]
            # Ensure canonical name is in English list
            if canonical in self.geographic_locations['countries']['en']:
                return canonical
            return canonical

            return None
    
    def _is_country(self, name: str) -> bool:
        """Check if normalized name is a valid country"""
        all_countries = set(self.geographic_locations['countries']['en']) | set(self.geographic_locations['countries']['fr'])
        return name in all_countries

    def _filter_and_score_locations(self, locations: List[Dict[str, Any]], text: str, language: str) -> List[Dict[str, Any]]:
        """Deduplicate and return unique countries"""
        seen = set()
        filtered = []

        for loc in locations:
            name = loc['name']
            if name in seen:
                continue
            seen.add(name)
            filtered.append(loc)

        return filtered[:self.max_locations]

    def _get_location_context(self, text: str, start: int, end: int) -> str:
        """Extract context around location"""
        context_start = max(0, start - 50)
        context_end = min(len(text), end + 50)
        return text[context_start:context_end].strip()

    def _fallback_extraction(self, text: str) -> Optional[Dict[str, Any]]:
        """Fallback when NLP models missing — return empty countries"""
        logger.warning("⚠️ Using fallback: no NLP model available")
        return {
            'countries': [],
            'total_countries': 0,
            'language_detected': 'unknown',
            'extraction_method': 'fallback_empty'
        }

    def analyze_geographic_relevance(self, content: str, title: str = "", language: str = "en") -> Dict[str, Any]:
        """Legacy method for backward compatibility"""
        result = CrawlResult(
            title=title,
            content=content,
            language=language
        )

        geographic_data = self.analyze_geographic_relevance_sync(result)

        if geographic_data:
            return {
                'countries': geographic_data.get('countries', []),
                'language_detected': geographic_data.get('language_detected', language),
                'extraction_method': geographic_data.get('extraction_method', 'dynamic_nlp')
            }
        else:
            return {
                'countries': [],
                'language_detected': language,
                'extraction_method': 'fallback'
            }