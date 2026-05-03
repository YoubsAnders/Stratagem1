#!/usr/bin/env python3
"""
Test script to verify Google News RSS language behavior hypothesis
Tests different parameter combinations to understand how Google handles multilingual content
"""

import asyncio
import logging
import json
from datetime import datetime
from typing import List, Dict, Any
import re

# Configure logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')
logger = logging.getLogger(__name__)

# Import our Google News RSS collector
import sys
import os
sys.path.append(os.path.dirname(os.path.abspath(__file__)))
from crawlers.google_news_rss import GoogleNewsRSSCollector

class LanguageHypothesisTester:
    """Test different Google News RSS parameter combinations"""
    
    def __init__(self):
        # Disable freshness filtering for testing
        self.collector = GoogleNewsRSSCollector(max_entries=20, timeout=15)
        self.collector.freshness_enabled = False  # Disable date filtering for testing
        self.test_results = {}
    
    def detect_language(self, text: str) -> str:
        """Simple language detection based on common words"""
        text_lower = text.lower()
        
        # French indicators
        french_words = ['le', 'la', 'les', 'de', 'du', 'des', 'un', 'une', 'et', 'à', 'pour', 'avec', 'dans', 'sur']
        french_count = sum(1 for word in french_words if word in text_lower)
        
        # English indicators
        english_words = ['the', 'and', 'of', 'to', 'in', 'for', 'with', 'on', 'at', 'by', 'from', 'as', 'is', 'are']
        english_count = sum(1 for word in english_words if word in text_lower)
        
        if french_count > english_count:
            return 'fr'
        elif english_count > french_count:
            return 'en'
        else:
            return 'mixed'
    
    def analyze_content_languages(self, entries: List[Any]) -> Dict[str, Any]:
        """Analyze the language distribution of returned content"""
        language_counts = {'en': 0, 'fr': 0, 'mixed': 0, 'other': 0}
        sources = set()
        languages_by_source = {}
        
        for entry in entries:
            # Detect language from title and summary
            title_lang = self.detect_language(entry.title)
            summary_lang = self.detect_language(entry.summary) if hasattr(entry, 'summary') else 'unknown'
            
            # Use title language as primary
            primary_lang = title_lang
            language_counts[primary_lang] += 1
            
            # Track sources
            sources.add(entry.source)
            
            # Track language by source
            if entry.source not in languages_by_source:
                languages_by_source[entry.source] = {'en': 0, 'fr': 0, 'mixed': 0}
            languages_by_source[entry.source][primary_lang] += 1
        
        return {
            'total_entries': len(entries),
            'language_distribution': language_counts,
            'unique_sources': len(sources),
            'sources': list(sources),
            'languages_by_source': languages_by_source
        }
    
    async def test_parameter_combination(self, test_name: str, query: str, language: str, country: str) -> Dict[str, Any]:
        """Test a specific parameter combination"""
        logger.info(f"🧪 Testing {test_name}: query='{query}', language='{language}', country='{country}'")
        
        try:
            # Make the request
            entries = await self.collector.collect_news(query, language=language, country=country)
            
            # Analyze results
            analysis = self.analyze_content_languages(entries)
            
            # Add test metadata
            analysis['test_name'] = test_name
            analysis['parameters'] = {
                'query': query,
                'language': language,
                'country': country
            }
            analysis['timestamp'] = datetime.now().isoformat()
            
            logger.info(f"✅ {test_name}: {analysis['total_entries']} entries, "
                       f"EN: {analysis['language_distribution']['en']}, "
                       f"FR: {analysis['language_distribution']['fr']}, "
                       f"Mixed: {analysis['language_distribution']['mixed']}")
            
            return analysis
            
        except Exception as e:
            logger.error(f"❌ {test_name} failed: {e}")
            return {
                'test_name': test_name,
                'error': str(e),
                'parameters': {'query': query, 'language': language, 'country': country},
                'timestamp': datetime.now().isoformat()
            }
    
    async def run_comprehensive_test(self):
        """Run comprehensive tests to verify the hypothesis"""
        logger.info("🚀 Starting Google News RSS Language Hypothesis Test")
        
        # Test queries - using more general terms that are likely to have recent news
        french_query = "Cameroun"  # More general French term
        english_query = "Cameroon"  # More general English term
        mixed_query = "Africa"  # Very general term
        
        # Test cases
        test_cases = [
            # French keyword with different parameters
            ("French_Keyword_English_Params", french_query, "en-US", "US"),
            ("French_Keyword_French_Params", french_query, "fr", "CM"),
            ("French_Keyword_English_CM", french_query, "en", "CM"),
            
            # NEW: French keyword with FR:fr and US:en combinations
            ("French_Keyword_FR_fr", french_query, "fr", "FR"),
            ("French_Keyword_US_en", french_query, "en", "US"),
            
            # English keyword with different parameters
            ("English_Keyword_English_Params", english_query, "en-US", "US"),
            ("English_Keyword_French_Params", english_query, "fr", "CM"),
            ("English_Keyword_English_CM", english_query, "en", "CM"),
            
            # NEW: English keyword with FR:fr and US:en combinations
            ("English_Keyword_FR_fr", english_query, "fr", "FR"),
            ("English_Keyword_US_en", english_query, "en", "US"),
            
            # Mixed keyword with different parameters
            ("Mixed_Keyword_English_Params", mixed_query, "en-US", "US"),
            ("Mixed_Keyword_French_Params", mixed_query, "fr", "CM"),
            ("Mixed_Keyword_English_CM", mixed_query, "en", "CM"),
            
            # NEW: Mixed keyword with FR:fr and US:en combinations
            ("Mixed_Keyword_FR_fr", mixed_query, "fr", "FR"),
            ("Mixed_Keyword_US_en", mixed_query, "en", "US"),
            
            # Combined language parameter (our current approach)
            ("Combined_Language_Params", french_query, "en,fr", "CM"),
        ]
        
        # Run all tests
        results = []
        for test_name, query, language, country in test_cases:
            result = await self.test_parameter_combination(test_name, query, language, country)
            results.append(result)
            
            # Small delay between tests
            await asyncio.sleep(1)
        
        # Save results
        self.test_results = {
            'test_summary': {
                'total_tests': len(test_cases),
                'successful_tests': len([r for r in results if 'error' not in r]),
                'failed_tests': len([r for r in results if 'error' in r]),
                'timestamp': datetime.now().isoformat()
            },
            'test_results': results
        }
        
        # Save to file
        with open('google_rss_language_test_results.json', 'w', encoding='utf-8') as f:
            json.dump(self.test_results, f, indent=2, ensure_ascii=False)
        
        # Print summary
        self.print_test_summary()
        
        return self.test_results
    
    def print_test_summary(self):
        """Print a summary of test results"""
        logger.info("📊 Test Summary:")
        logger.info("=" * 60)
        
        for result in self.test_results['test_results']:
            if 'error' in result:
                logger.info(f"❌ {result['test_name']}: FAILED - {result['error']}")
            else:
                lang_dist = result['language_distribution']
                logger.info(f"✅ {result['test_name']}: {result['total_entries']} entries "
                           f"(EN: {lang_dist['en']}, FR: {lang_dist['fr']}, Mixed: {lang_dist['mixed']})")
        
        logger.info("=" * 60)
        
        # Analyze patterns
        self.analyze_patterns()
    
    def analyze_patterns(self):
        """Analyze patterns in the test results"""
        logger.info("🔍 Pattern Analysis:")
        
        successful_results = [r for r in self.test_results['test_results'] if 'error' not in r]
        
        if not successful_results:
            logger.warning("No successful results to analyze")
            return
        
        # Group by query type
        french_keyword_results = [r for r in successful_results if 'French_Keyword' in r['test_name']]
        english_keyword_results = [r for r in successful_results if 'English_Keyword' in r['test_name']]
        mixed_keyword_results = [r for r in successful_results if 'Mixed_Keyword' in r['test_name']]
        
        logger.info(f"📝 French Keyword Tests: {len(french_keyword_results)}")
        for result in french_keyword_results:
            lang_dist = result['language_distribution']
            params = result['parameters']
            logger.info(f"   {result['test_name']}: EN={lang_dist['en']}, FR={lang_dist['fr']} (country={params['country']}, lang={params['language']})")
        
        logger.info(f"📝 English Keyword Tests: {len(english_keyword_results)}")
        for result in english_keyword_results:
            lang_dist = result['language_distribution']
            params = result['parameters']
            logger.info(f"   {result['test_name']}: EN={lang_dist['en']}, FR={lang_dist['fr']} (country={params['country']}, lang={params['language']})")
        
        logger.info(f"📝 Mixed Keyword Tests: {len(mixed_keyword_results)}")
        for result in mixed_keyword_results:
            lang_dist = result['language_distribution']
            params = result['parameters']
            logger.info(f"   {result['test_name']}: EN={lang_dist['en']}, FR={lang_dist['fr']} (country={params['country']}, lang={params['language']})")
        
        # Check if combined language approach is better
        combined_result = next((r for r in successful_results if 'Combined_Language' in r['test_name']), None)
        if combined_result:
            logger.info(f"🔄 Combined Language Approach: {combined_result['total_entries']} entries")
            lang_dist = combined_result['language_distribution']
            logger.info(f"   EN: {lang_dist['en']}, FR: {lang_dist['fr']}, Mixed: {lang_dist['mixed']}")

async def main():
    """Main test function"""
    tester = LanguageHypothesisTester()
    await tester.run_comprehensive_test()

if __name__ == "__main__":
    asyncio.run(main())
