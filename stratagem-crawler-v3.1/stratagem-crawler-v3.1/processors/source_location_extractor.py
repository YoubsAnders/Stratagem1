#!/usr/bin/env python3
"""
Source Location Extractor for StratagemAI Crawler v3.1
=====================================================

Extracts geographic location based on the source/website location rather than article content.
This provides publisher geographic context which is often more reliable than content-based extraction.

Features:
- Domain-based country inference using TLD and domain patterns
- IP-based geolocation (optional, requires external service)
- Source metadata analysis
- Comprehensive domain-to-country mapping
- Fallback mechanisms for unknown domains
"""

import logging
import re
import os
import json
from urllib.parse import urlparse
from typing import Dict, Any, List, Optional, Set
from datetime import datetime
from core.models import CrawlResult

logger = logging.getLogger(__name__)


class SourceLocationExtractor:
    """Extract geographic location based on source/website location
    
    This processor determines the geographic location of articles based on:
    1. Domain TLD (Top Level Domain) patterns (.cm → Cameroon, .fr → France)
    2. Known domain mappings (bbc.com → United Kingdom)
    3. Source metadata analysis
    4. IP geolocation (optional, requires external service)
    """

    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.api_client = api_client
        self.use_api = use_api
        
        # Load domain-to-location mappings
        self.domain_mappings = self._load_domain_mappings()
        
        logger.info("✅ Source Location Extractor initialized")

    def _load_domain_mappings(self) -> Dict[str, Any]:
        """Load comprehensive domain-to-location mappings"""
        return {
            # Country TLD mappings (most reliable)
            "country_tlds": {
                ".cm": "Cameroon",
                ".fr": "France", 
                ".de": "Germany",
                ".uk": "United Kingdom",
                ".us": "United States",
                ".ca": "Canada",
                ".be": "Belgium",
                ".ch": "Switzerland",
                ".nl": "Netherlands",
                ".es": "Spain",
                ".it": "Italy",
                ".pt": "Portugal",
                ".br": "Brazil",
                ".mx": "Mexico",
                ".ar": "Argentina",
                ".au": "Australia",
                ".jp": "Japan",
                ".cn": "China",
                ".in": "India",
                ".ru": "Russia",
                ".za": "South Africa",
                ".ng": "Nigeria",
                ".ke": "Kenya",
                ".gh": "Ghana",
                ".sn": "Senegal",
                ".ci": "Ivory Coast",
                ".ml": "Mali",
                ".bf": "Burkina Faso",
                ".ne": "Niger",
                ".td": "Chad",
                ".cf": "Central African Republic",
                ".ga": "Gabon",
                ".cg": "Congo",
                ".cd": "Democratic Republic of the Congo",
                ".ao": "Angola",
                ".zm": "Zambia",
                ".zw": "Zimbabwe",
                ".bw": "Botswana",
                ".na": "Namibia",
                ".sz": "Eswatini",
                ".ls": "Lesotho",
                ".mg": "Madagascar",
                ".mu": "Mauritius",
                ".sc": "Seychelles",
                ".km": "Comoros",
                ".dj": "Djibouti",
                ".so": "Somalia",
                ".et": "Ethiopia",
                ".er": "Eritrea",
                ".sd": "Sudan",
                ".ss": "South Sudan",
                ".ug": "Uganda",
                ".rw": "Rwanda",
                ".bi": "Burundi",
                ".tz": "Tanzania",
                ".mw": "Malawi",
                ".mz": "Mozambique",
                ".sz": "Eswatini",
                ".tg": "Togo",
                ".bj": "Benin",
                ".gn": "Guinea",
                ".gw": "Guinea-Bissau",
                ".sl": "Sierra Leone",
                ".lr": "Liberia",
                ".gm": "Gambia",
                ".cv": "Cape Verde",
                ".st": "Sao Tome and Principe",
                ".eq": "Equatorial Guinea",
                ".gq": "Equatorial Guinea",
                ".ma": "Morocco",
                ".dz": "Algeria",
                ".tn": "Tunisia",
                ".ly": "Libya",
                ".eg": "Egypt",
                ".sa": "Saudi Arabia",
                ".ae": "United Arab Emirates",
                ".qa": "Qatar",
                ".kw": "Kuwait",
                ".bh": "Bahrain",
                ".om": "Oman",
                ".ye": "Yemen",
                ".iq": "Iraq",
                ".sy": "Syria",
                ".lb": "Lebanon",
                ".jo": "Jordan",
                ".il": "Israel",
                ".ps": "Palestine",
                ".tr": "Turkey",
                ".cy": "Cyprus",
                ".gr": "Greece",
                ".bg": "Bulgaria",
                ".ro": "Romania",
                ".md": "Moldova",
                ".ua": "Ukraine",
                ".by": "Belarus",
                ".lt": "Lithuania",
                ".lv": "Latvia",
                ".ee": "Estonia",
                ".fi": "Finland",
                ".se": "Sweden",
                ".no": "Norway",
                ".dk": "Denmark",
                ".is": "Iceland",
                ".ie": "Ireland",
                ".mt": "Malta",
                ".lu": "Luxembourg",
                ".ad": "Andorra",
                ".mc": "Monaco",
                ".sm": "San Marino",
                ".va": "Vatican City",
                ".li": "Liechtenstein",
                ".at": "Austria",
                ".cz": "Czech Republic",
                ".sk": "Slovakia",
                ".hu": "Hungary",
                ".si": "Slovenia",
                ".hr": "Croatia",
                ".ba": "Bosnia and Herzegovina",
                ".rs": "Serbia",
                ".me": "Montenegro",
                ".mk": "North Macedonia",
                ".al": "Albania",
                ".xk": "Kosovo",
                ".pl": "Poland",
                ".kr": "South Korea",
                ".kp": "North Korea",
                ".mn": "Mongolia",
                ".kz": "Kazakhstan",
                ".uz": "Uzbekistan",
                ".tm": "Turkmenistan",
                ".tj": "Tajikistan",
                ".kg": "Kyrgyzstan",
                ".af": "Afghanistan",
                ".pk": "Pakistan",
                ".bd": "Bangladesh",
                ".lk": "Sri Lanka",
                ".mv": "Maldives",
                ".bt": "Bhutan",
                ".np": "Nepal",
                ".mm": "Myanmar",
                ".th": "Thailand",
                ".la": "Laos",
                ".kh": "Cambodia",
                ".vn": "Vietnam",
                ".my": "Malaysia",
                ".sg": "Singapore",
                ".bn": "Brunei",
                ".id": "Indonesia",
                ".tl": "East Timor",
                ".ph": "Philippines",
                ".tw": "Taiwan",
                ".hk": "Hong Kong",
                ".mo": "Macau",
                ".fj": "Fiji",
                ".pg": "Papua New Guinea",
                ".sb": "Solomon Islands",
                ".vu": "Vanuatu",
                ".nc": "New Caledonia",
                ".pf": "French Polynesia",
                ".ws": "Samoa",
                ".to": "Tonga",
                ".ki": "Kiribati",
                ".tv": "Tuvalu",
                ".nr": "Nauru",
                ".pw": "Palau",
                ".fm": "Micronesia",
                ".mh": "Marshall Islands",
                ".as": "American Samoa",
                ".gu": "Guam",
                ".mp": "Northern Mariana Islands",
                ".vi": "U.S. Virgin Islands",
                ".pr": "Puerto Rico",
                ".do": "Dominican Republic",
                ".ht": "Haiti",
                ".cu": "Cuba",
                ".jm": "Jamaica",
                ".bb": "Barbados",
                ".tt": "Trinidad and Tobago",
                ".gd": "Grenada",
                ".lc": "Saint Lucia",
                ".vc": "Saint Vincent and the Grenadines",
                ".ag": "Antigua and Barbuda",
                ".kn": "Saint Kitts and Nevis",
                ".dm": "Dominica",
                ".bs": "Bahamas",
                ".bz": "Belize",
                ".gt": "Guatemala",
                ".sv": "El Salvador",
                ".hn": "Honduras",
                ".ni": "Nicaragua",
                ".cr": "Costa Rica",
                ".pa": "Panama",
                ".co": "Colombia",
                ".ve": "Venezuela",
                ".gy": "Guyana",
                ".sr": "Suriname",
                ".ec": "Ecuador",
                ".pe": "Peru",
                ".bo": "Bolivia",
                ".py": "Paraguay",
                ".uy": "Uruguay",
                ".cl": "Chile",
                ".nz": "New Zealand",
                ".au": "Australia"
            },
            
            # Known domain mappings (specific websites)
            "known_domains": {
                "bbc.com": "United Kingdom",
                "bbc.co.uk": "United Kingdom",
                "cnn.com": "United States",
                "foxnews.com": "United States",
                "msnbc.com": "United States",
                "reuters.com": "United Kingdom",
                "ap.org": "United States",
                "bloomberg.com": "United States",
                "wsj.com": "United States",
                "nytimes.com": "United States",
                "washingtonpost.com": "United States",
                "guardian.com": "United Kingdom",
                "independent.co.uk": "United Kingdom",
                "telegraph.co.uk": "United Kingdom",
                "dailymail.co.uk": "United Kingdom",
                "lemonde.fr": "France",
                "lefigaro.fr": "France",
                "liberation.fr": "France",
                "france24.com": "France",
                "rfi.fr": "France",
                "spiegel.de": "Germany",
                "zeit.de": "Germany",
                "faz.net": "Germany",
                "corriere.it": "Italy",
                "repubblica.it": "Italy",
                "elpais.com": "Spain",
                "elmundo.es": "Spain",
                "rt.com": "Russia",
                "sputniknews.com": "Russia",
                # Togo domains
                "togofirst.com": "Togo",
                "lenouveaureporter.com": "Togo",
                "togoport.tg": "Togo",
                "portdelome.tg": "Togo",
                # Cameroon domains
                "cameroon-tribune.cm": "Cameroon",
                "investiraucameroun.com": "Cameroon",
                "cameroun24.net": "Cameroon",
                "crtv.cm": "Cameroon",
                "africaintelligence.fr": "France",
                "jeuneafrique.com": "France",
                "koaci.com": "Ivory Coast",
                "actucameroun.com": "Cameroon",
                "faq-logistique.com": "France",
                "ecomatin.net": "Cameroon",
                "chretiens.com": "France",
                "voxlog.fr": "France",
                # Social media platforms
                "twitter.com": "United States",
                "linkedin.com": "United States",
                "facebook.com": "United States",
                "instagram.com": "United States",
                "xinhuanet.com": "China",
                "chinadaily.com.cn": "China",
                "people.com.cn": "China",
                "asahi.com": "Japan",
                "yomiuri.co.jp": "Japan",
                "mainichi.jp": "Japan",
                "hindu.com": "India",
                "timesofindia.indiatimes.com": "India",
                "indianexpress.com": "India",
                "globo.com": "Brazil",
                "folha.uol.com.br": "Brazil",
                "estadao.com.br": "Brazil",
                "clarin.com": "Argentina",
                "lanacion.com.ar": "Argentina",
                "pagina12.com.ar": "Argentina",
                "abc.com.au": "Australia",
                "smh.com.au": "Australia",
                "theage.com.au": "Australia",
                "stuff.co.nz": "New Zealand",
                "nzherald.co.nz": "New Zealand",
                "iol.co.za": "South Africa",
                "news24.com": "South Africa",
                "mg.co.za": "South Africa",
                "vanguardngr.com": "Nigeria",
                "punchng.com": "Nigeria",
                "thisdaylive.com": "Nigeria",
                "nation.co.ke": "Kenya",
                "standardmedia.co.ke": "Kenya",
                "dailynews.co.tz": "Tanzania",
                "thecitizen.co.tz": "Tanzania",
                "monitor.co.ug": "Uganda",
                "newvision.co.ug": "Uganda",
                "newtimes.co.rw": "Rwanda",
                "allafrica.com": "South Africa",  # Pan-African but headquartered in SA
                "africanbusinesscentral.com": "South Africa",
                "africanexponent.com": "South Africa",
                "investiraucameroun.com": "Cameroon",
                "camerounweb.com": "Cameroon",
                "camer.be": "Cameroon",
                "journalducameroun.com": "Cameroon",
                "cameroun-info.net": "Cameroon",
                "togo-port.net": "Togo",
                "republicoftogo.com": "Togo",
                "portsetcorridors.com": "France",  # French maritime publication
                "revueconflits.com": "France",
                "maritime-executive.com": "United States",
                "worldmaritimenews.com": "United Kingdom",
                "splash247.com": "United Kingdom",
                "seatrade-maritime.com": "United Kingdom",
                "lloydslist.com": "United Kingdom",
                "tradewindsnews.com": "Norway",
                "ship-technology.com": "United Kingdom",
                "porttechnology.org": "United Kingdom",
                "portstrategy.com": "United Kingdom",
                "portcalls.com": "Philippines",
                "portnews.ru": "Russia",
                "portnews.com": "Russia"
            },
            
            # Regional domain patterns
            "regional_patterns": {
                "africa": [".cm", ".ng", ".za", ".ke", ".gh", ".sn", ".ci", ".ml", ".bf", ".ne", ".td", ".cf", ".ga", ".cg", ".cd", ".ao", ".zm", ".zw", ".bw", ".na", ".sz", ".ls", ".mg", ".mu", ".sc", ".km", ".dj", ".so", ".et", ".er", ".sd", ".ss", ".ug", ".rw", ".bi", ".tz", ".mw", ".mz", ".tg", ".bj", ".gn", ".gw", ".sl", ".lr", ".gm", ".cv", ".st", ".eq", ".gq", ".ma", ".dz", ".tn", ".ly", ".eg"],
                "europe": [".fr", ".de", ".uk", ".be", ".ch", ".nl", ".es", ".it", ".pt", ".at", ".cz", ".sk", ".hu", ".si", ".hr", ".ba", ".rs", ".me", ".mk", ".al", ".xk", ".pl", ".ro", ".md", ".ua", ".by", ".lt", ".lv", ".ee", ".fi", ".se", ".no", ".dk", ".is", ".ie", ".mt", ".lu", ".ad", ".mc", ".sm", ".va", ".li", ".gr", ".bg", ".tr", ".cy"],
                "americas": [".us", ".ca", ".mx", ".br", ".ar", ".cl", ".pe", ".co", ".ve", ".ec", ".bo", ".py", ".uy", ".gy", ".sr", ".bz", ".gt", ".sv", ".hn", ".ni", ".cr", ".pa", ".bs", ".dm", ".ag", ".kn", ".lc", ".vc", ".gd", ".tt", ".bb", ".jm", ".cu", ".ht", ".do", ".pr", ".vi", ".mp", ".gu", ".as"],
                "asia": [".jp", ".cn", ".in", ".kr", ".kp", ".th", ".my", ".sg", ".id", ".ph", ".vn", ".la", ".kh", ".mm", ".bt", ".np", ".lk", ".mv", ".bd", ".pk", ".af", ".mn", ".kz", ".uz", ".tm", ".tj", ".kg"],
                "oceania": [".au", ".nz", ".fj", ".pg", ".sb", ".vu", ".nc", ".pf", ".ws", ".to", ".ki", ".tv", ".nr", ".pw", ".fm", ".mh"]
            }
        }

    def extract_source_location(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Extract geographic location based on source/website location
        
        Args:
            result: CrawlResult containing URL and source information
            
        Returns:
            Dict containing source location information or None
        """
        if not result.url:
            logger.warning("No URL provided for source location extraction")
            return None
            
        try:
            # Parse URL to extract domain
            parsed_url = urlparse(result.url)
            domain = parsed_url.netloc.lower()
            
            # Remove 'www.' prefix if present
            if domain.startswith('www.'):
                domain = domain[4:]
            
            # Extract location using multiple methods
            location_info = self._extract_location_from_domain(domain, result)
            
            if location_info:
                logger.info(f"🌍 Extracted source location for {domain}: {location_info['country']}")
                return location_info
            else:
                logger.warning(f"⚠️ Could not determine source location for domain: {domain}")
                return None
                
        except Exception as e:
            logger.error(f"❌ Error extracting source location from {result.url}: {e}")
            return None

    def _extract_location_from_domain(self, domain: str, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Extract location information from domain using multiple methods"""
        
        # Method 1: Check known domain mappings
        country = self.domain_mappings["known_domains"].get(domain)
        if country:
            return {
                'country': country,
                'method': 'known_domain',
                'confidence': 0.95,
                'domain': domain
            }
        
        # Method 2: Check country TLD patterns
        for tld, country in self.domain_mappings["country_tlds"].items():
            if domain.endswith(tld):
                return {
                    'country': country,
                    'method': 'country_tld',
                    'confidence': 0.90,
                    'domain': domain,
                    'tld': tld
                }
        
        # Method 3: Check subdomain patterns (e.g., news.bbc.co.uk)
        domain_parts = domain.split('.')
        if len(domain_parts) >= 2:
            # Check if the last two parts form a country TLD
            potential_tld = '.' + '.'.join(domain_parts[-2:])
            country = self.domain_mappings["country_tlds"].get(potential_tld)
            if country:
                return {
                    'country': country,
                    'method': 'subdomain_tld',
                    'confidence': 0.85,
                    'domain': domain,
                    'tld': potential_tld
                }
        
        # Method 4: Regional inference based on TLD patterns
        for region, tlds in self.domain_mappings["regional_patterns"].items():
            for tld in tlds:
                if domain.endswith(tld):
                    return {
                        'country': f"Unknown ({region})",
                        'method': 'regional_inference',
                        'confidence': 0.70,
                        'domain': domain,
                        'region': region,
                        'tld': tld
                    }
        
        # Method 5: External API lookup (if enabled)
        if self.use_api and self.api_client:
            external_location = self._lookup_external_api(domain)
            if external_location:
                return external_location
        
        # Method 6: Content-based geographic inference
        content_location = self._infer_from_content(result)
        if content_location:
            return content_location
        
        # Method 7: Queue for manual review
        self._queue_for_review(domain, result)
        
        return None

    def get_source_location_sync(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Synchronous method for source location extraction (for pipeline integration)"""
        return self.extract_source_location(result)

    def get_source_location(self, url: str, source_name: str = "") -> Optional[Dict[str, Any]]:
        """Legacy method for backward compatibility"""
        result = CrawlResult(
            url=url,
            source_name=source_name,
            title="",
            content=""
        )
        return self.extract_source_location(result)

    def _lookup_external_api(self, domain: str) -> Optional[Dict[str, Any]]:
        """Lookup domain location using external APIs"""
        try:
            # Option 1: IP Geolocation API
            import socket
            ip = socket.gethostbyname(domain)
            
            # Use a free IP geolocation service (you can replace with paid services)
            import requests
            response = requests.get(f"http://ip-api.com/json/{ip}", timeout=5)
            
            if response.status_code == 200:
                data = response.json()
                if data.get('status') == 'success':
                    return {
                        'country': data.get('country'),
                        'method': 'ip_geolocation',
                        'confidence': 0.80,
                        'domain': domain,
                        'ip': ip,
                        'region': data.get('regionName'),
                        'city': data.get('city')
                    }
        except Exception as e:
            logger.debug(f"External API lookup failed for {domain}: {e}")
        
        return None

    def _infer_from_content(self, result: CrawlResult) -> Optional[Dict[str, Any]]:
        """Infer location from content analysis"""
        try:
            content = f"{result.title} {result.content}".lower()
            
            # Look for geographic indicators in content
            geographic_indicators = {
                'cameroon': ['douala', 'yaoundé', 'cameroon', 'cameroun', 'port autonome de douala'],
                'togo': ['lomé', 'togo', 'port autonome de lomé', 'port de lomé'],
                'france': ['paris', 'france', 'français', 'port de marseille', 'port du havre'],
                'senegal': ['dakar', 'senegal', 'port de dakar'],
                'ivory_coast': ['abidjan', 'côte d\'ivoire', 'port d\'abidjan'],
                'ghana': ['accra', 'ghana', 'port de takoradi'],
                'nigeria': ['lagos', 'nigeria', 'port de lagos', 'port harcourt'],
                'south_africa': ['cape town', 'south africa', 'port de cape town', 'durban'],
                'morocco': ['casablanca', 'morocco', 'port de casablanca'],
                'egypt': ['cairo', 'egypt', 'port said', 'port d\'alexandrie'],
                'united_kingdom': ['london', 'united kingdom', 'port of london', 'liverpool'],
                'united_states': ['new york', 'united states', 'port of new york', 'los angeles'],
                'germany': ['hamburg', 'germany', 'port of hamburg', 'bremerhaven'],
                'netherlands': ['rotterdam', 'netherlands', 'port of rotterdam', 'amsterdam'],
                'belgium': ['antwerp', 'belgium', 'port of antwerp', 'brussels'],
                'spain': ['barcelona', 'spain', 'port of barcelona', 'valencia'],
                'italy': ['genoa', 'italy', 'port of genoa', 'naples'],
                'brazil': ['santos', 'brazil', 'port of santos', 'rio de janeiro'],
                'china': ['shanghai', 'china', 'port of shanghai', 'shenzhen'],
                'singapore': ['singapore', 'port of singapore'],
                'japan': ['tokyo', 'japan', 'port of tokyo', 'yokohama'],
                'south_korea': ['busan', 'south korea', 'port of busan', 'seoul'],
                'india': ['mumbai', 'india', 'port of mumbai', 'chennai'],
                'australia': ['sydney', 'australia', 'port of sydney', 'melbourne'],
                'canada': ['vancouver', 'canada', 'port of vancouver', 'montreal']
            }
            
            # Score each country based on content matches
            country_scores = {}
            for country, indicators in geographic_indicators.items():
                score = 0
                for indicator in indicators:
                    if indicator in content:
                        score += 1
                
                if score > 0:
                    country_scores[country] = score
            
            # Return the country with the highest score
            if country_scores:
                best_country = max(country_scores, key=country_scores.get)
                confidence = min(0.75, 0.5 + (country_scores[best_country] * 0.1))
                
                return {
                    'country': best_country.replace('_', ' ').title(),
                    'method': 'content_analysis',
                    'confidence': confidence,
                    'domain': result.source_name,
                    'indicators_found': country_scores[best_country]
                }
                
        except Exception as e:
            logger.debug(f"Content analysis failed: {e}")
        
        return None

    def _queue_for_review(self, domain: str, result: CrawlResult) -> None:
        """Queue unknown domains for manual review and learning"""
        try:
            # Create a review entry (you can implement this as a database table or file)
            review_data = {
                'domain': domain,
                'url': result.url,
                'title': result.title,
                'source_name': result.source_name,
                'timestamp': datetime.now().isoformat(),
                'content_sample': result.content[:200] if result.content else '',
                'status': 'pending_review'
            }
            
            # Log for manual review (in production, you might want to store this in a database)
            logger.warning(f"🔍 NEW DOMAIN QUEUED FOR REVIEW: {domain}")
            logger.info(f"   URL: {result.url}")
            logger.info(f"   Title: {result.title}")
            logger.info(f"   Content Sample: {result.content[:100] if result.content else 'No content'}...")
            
            # You could also send this to a review queue, database, or notification system
            # For now, we'll just log it for manual review
            
        except Exception as e:
            logger.error(f"Failed to queue domain for review: {e}")

    def learn_from_feedback(self, domain: str, country: str, confidence: float = 0.95) -> None:
        """Learn from manual feedback or corrections"""
        try:
            # Add to known domains
            self.domain_mappings["known_domains"][domain] = country
            
            # Log the learning
            logger.info(f"🧠 LEARNED: {domain} → {country} (confidence: {confidence})")
            
            # In production, you might want to persist this to a database or file
            # For now, it's stored in memory for the current session
            
        except Exception as e:
            logger.error(f"Failed to learn from feedback: {e}")

    def get_unknown_domains_report(self) -> List[Dict[str, Any]]:
        """Get a report of domains that need review"""
        # This would return domains that were queued for review
        # Implementation depends on how you store the review queue
        return []
