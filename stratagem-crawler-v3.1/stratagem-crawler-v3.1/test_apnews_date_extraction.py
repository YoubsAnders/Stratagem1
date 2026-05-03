#!/usr/bin/env python3
"""
Test script to debug date extraction from AP News articles
"""

import requests
from bs4 import BeautifulSoup
from utils.date_extractor import PublishedDateExtractor
from datetime import datetime
import logging

# Set up logging
logging.basicConfig(level=logging.DEBUG)
logger = logging.getLogger(__name__)

def test_apnews_date_extraction():
    """Test date extraction from the specific AP News article"""
    
    # The AP News article URL from the user's example
    url = "https://apnews.com/article/cameroon-presidential-election-voting-biya-161234517f711518a41d66a29357eac8"
    
    try:
        # Fetch the HTML content
        logger.info(f"Fetching content from: {url}")
        headers = {
            'User-Agent': 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
        }
        response = requests.get(url, headers=headers, timeout=30)
        response.raise_for_status()
        
        html_content = response.text
        logger.info(f"Fetched {len(html_content)} characters of HTML")
        
        # Initialize date extractor
        date_extractor = PublishedDateExtractor()
        
        # Test date extraction
        logger.info("Testing date extraction...")
        date_result, confidence, method = date_extractor.extract_date(html_content, url)
        
        logger.info(f"Date extraction result:")
        logger.info(f"  Date: {date_result}")
        logger.info(f"  Confidence: {confidence}")
        logger.info(f"  Method: {method}")
        
        # Also test manual HTML parsing to see what's available
        logger.info("\nAnalyzing HTML structure for date elements...")
        soup = BeautifulSoup(html_content, 'html.parser')
        
        # Look for common date meta tags
        meta_tags = soup.find_all('meta')
        date_meta_tags = []
        for tag in meta_tags:
            attrs = tag.attrs
            if any(key in str(attrs).lower() for key in ['date', 'published', 'created', 'updated', 'modified']):
                date_meta_tags.append(attrs)
        
        logger.info(f"Found {len(date_meta_tags)} meta tags with date-related attributes:")
        for tag in date_meta_tags[:10]:  # Show first 10
            logger.info(f"  {tag}")
        
        # Look for time elements
        time_elements = soup.find_all('time')
        logger.info(f"Found {len(time_elements)} time elements:")
        for i, time_elem in enumerate(time_elements[:5]):  # Show first 5
            logger.info(f"  Time element {i+1}: {time_elem.attrs}")
            if time_elem.get_text().strip():
                logger.info(f"    Text: '{time_elem.get_text().strip()}'")
        
        # Look for elements with date-related classes
        date_classes = soup.find_all(class_=lambda x: x and any(word in x.lower() for word in ['date', 'published', 'created', 'updated', 'modified', 'time']))
        logger.info(f"Found {len(date_classes)} elements with date-related classes:")
        for i, elem in enumerate(date_classes[:5]):  # Show first 5
            logger.info(f"  Element {i+1}: class='{elem.get('class')}', text='{elem.get_text().strip()[:100]}'")
        
        # Look for specific AP News patterns
        logger.info("\nLooking for AP News specific patterns...")
        
        # Check for "Updated" text pattern
        updated_patterns = soup.find_all(text=lambda text: text and 'updated' in text.lower())
        logger.info(f"Found {len(updated_patterns)} elements with 'updated' text:")
        for i, text in enumerate(updated_patterns[:3]):
            logger.info(f"  Text {i+1}: '{text.strip()}'")
        
        # Check for structured data
        scripts = soup.find_all('script', type='application/ld+json')
        logger.info(f"Found {len(scripts)} JSON-LD scripts")
        for i, script in enumerate(scripts):
            try:
                import json
                data = json.loads(script.string)
                logger.info(f"  JSON-LD script {i+1} keys: {list(data.keys()) if isinstance(data, dict) else 'Not a dict'}")
            except:
                logger.info(f"  JSON-LD script {i+1}: Could not parse")
        
        return date_result, confidence, method
        
    except Exception as e:
        logger.error(f"Error testing date extraction: {e}")
        return None, 0, "error"

if __name__ == "__main__":
    test_apnews_date_extraction()
