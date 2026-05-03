#!/usr/bin/env python3
"""
Test script for Source Location Extractor
========================================

Tests the new source-based geographic location extraction functionality.
"""

import sys
import os
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

from core.models import CrawlResult
from processors.source_location_extractor import SourceLocationExtractor

def test_source_location_extraction():
    """Test the source location extraction with various domains"""
    
    # Initialize the extractor
    extractor = SourceLocationExtractor()
    
    # Test cases with different types of domains
    test_cases = [
        {
            'url': 'https://www.bbc.com/news/article',
            'expected_country': 'United Kingdom',
            'description': 'Known domain mapping'
        },
        {
            'url': 'https://investiraucameroun.com/article',
            'expected_country': 'Cameroon',
            'description': 'Known domain mapping'
        },
        {
            'url': 'https://www.example.fr/news',
            'expected_country': 'France',
            'description': 'Country TLD (.fr)'
        },
        {
            'url': 'https://news.bbc.co.uk/article',
            'expected_country': 'United Kingdom',
            'description': 'Subdomain with country TLD (.co.uk)'
        },
        {
            'url': 'https://portsetcorridors.com/article',
            'expected_country': 'France',
            'description': 'Known domain mapping'
        },
        {
            'url': 'https://togo-port.net/news',
            'expected_country': 'Togo',
            'description': 'Country TLD (.tg)'
        },
        {
            'url': 'https://unknown-domain.com/article',
            'expected_country': None,
            'description': 'Unknown domain (should return None)'
        }
    ]
    
    print("🧪 Testing Source Location Extraction")
    print("=" * 50)
    
    passed = 0
    total = len(test_cases)
    
    for i, test_case in enumerate(test_cases, 1):
        print(f"\n{i}. {test_case['description']}")
        print(f"   URL: {test_case['url']}")
        
        # Create a test CrawlResult
        result = CrawlResult(
            url=test_case['url'],
            title="Test Article",
            content="This is a test article content.",
            source_name="Test Source"
        )
        
        # Extract source location
        location_info = extractor.extract_source_location(result)
        
        if location_info:
            country = location_info.get('country', '')
            method = location_info.get('method', '')
            confidence = location_info.get('confidence', 0)
            
            print(f"   Result: {country} (method: {method}, confidence: {confidence})")
            
            # Check if result matches expectation
            if country == test_case['expected_country']:
                print("   ✅ PASS")
                passed += 1
            else:
                print(f"   ❌ FAIL - Expected: {test_case['expected_country']}, Got: {country}")
        else:
            print("   Result: None")
            if test_case['expected_country'] is None:
                print("   ✅ PASS")
                passed += 1
            else:
                print(f"   ❌ FAIL - Expected: {test_case['expected_country']}, Got: None")
    
    print("\n" + "=" * 50)
    print(f"📊 Test Results: {passed}/{total} passed")
    
    if passed == total:
        print("🎉 All tests passed!")
        return True
    else:
        print("⚠️ Some tests failed!")
        return False

def test_integration_with_pipeline():
    """Test integration with the analysis pipeline"""
    print("\n🔧 Testing Pipeline Integration")
    print("=" * 50)
    
    try:
        from processors.smart_analysis_pipeline import SmartAnalysisPipeline
        from core.config import Config
        
        # Create a minimal config
        config = Config()
        config.crawler = type('obj', (object,), {})()
        
        # Initialize pipeline
        pipeline = SmartAnalysisPipeline(config)
        
        # Check if source location extractor is initialized
        if hasattr(pipeline, 'source_location_extractor'):
            print("✅ SourceLocationExtractor successfully integrated into pipeline")
            return True
        else:
            print("❌ SourceLocationExtractor not found in pipeline")
            return False
            
    except Exception as e:
        print(f"❌ Error testing pipeline integration: {e}")
        return False

if __name__ == "__main__":
    print("🚀 Starting Source Location Extraction Tests")
    print("=" * 60)
    
    # Test basic functionality
    basic_test_passed = test_source_location_extraction()
    
    # Test pipeline integration
    integration_test_passed = test_integration_with_pipeline()
    
    print("\n" + "=" * 60)
    print("📋 Final Results:")
    print(f"   Basic Functionality: {'✅ PASS' if basic_test_passed else '❌ FAIL'}")
    print(f"   Pipeline Integration: {'✅ PASS' if integration_test_passed else '❌ FAIL'}")
    
    if basic_test_passed and integration_test_passed:
        print("\n🎉 All tests passed! Source location extraction is ready to use.")
        sys.exit(0)
    else:
        print("\n⚠️ Some tests failed. Please check the implementation.")
        sys.exit(1)
