from typing import List, Optional
import json
from datetime import datetime, timezone
import logging
from urllib.parse import urlparse
import re

logger = logging.getLogger(__name__)

def extract_entity_names(entities) -> List[str]:
    """Extract clean entity names from complex entity data"""
    if not entities:
        return []
    
    entity_names = []
    
    # If entities is a string (JSON), parse it
    if isinstance(entities, str):
        try:
            entities = json.loads(entities)
        except (json.JSONDecodeError, TypeError):
            return []
    
    # If entities is a dict with nested structure
    if isinstance(entities, dict):
        # Look for common entity structure patterns
        for entity_type, entity_list in entities.items():
            if isinstance(entity_list, list):
                for entity in entity_list:
                    if isinstance(entity, dict):
                        name = entity.get('name') or entity.get('value') or entity.get('text')
                        if name and isinstance(name, str):
                            entity_names.append(name)
                    elif isinstance(entity, str):
                        entity_names.append(entity)
    
    # If entities is a simple list
    elif isinstance(entities, list):
        for entity in entities:
            if isinstance(entity, dict):
                name = entity.get('name') or entity.get('value') or entity.get('text')
                if name and isinstance(name, str):
                    entity_names.append(name)
            elif isinstance(entity, str):
                entity_names.append(entity)
    
    # Remove duplicates and return
    return list(set(entity_names))

def extract_topic_names(topics) -> List[str]:
    """Extract clean topic names from complex topic data"""
    if not topics:
        return []
    
    topic_names = []
    
    # If topics is a string (JSON), parse it
    if isinstance(topics, str):
        try:
            topics = json.loads(topics)
        except (json.JSONDecodeError, TypeError):
            return []
    
    # If topics is a dict with nested structure
    if isinstance(topics, dict):
        # Look for topics array
        topics_list = topics.get('topics', [])
        if isinstance(topics_list, list):
            for topic in topics_list:
                if isinstance(topic, dict):
                    name = topic.get('text') or topic.get('name') or topic.get('tag')
                    if name and isinstance(name, str):
                        topic_names.append(name)
                elif isinstance(topic, str):
                    topic_names.append(topic)
    
    # If topics is a simple list
    elif isinstance(topics, list):
        for topic in topics:
            if isinstance(topic, dict):
                name = topic.get('text') or topic.get('name') or topic.get('tag')
                if name and isinstance(name, str):
                    topic_names.append(name)
            elif isinstance(topic, str):
                topic_names.append(topic)
    
    # Remove duplicates and return
    return list(set(topic_names))

def extract_location_names(geographic_focus) -> List[str]:
    """Extract clean location names from geographic focus data"""
    if not geographic_focus:
        return []
    
    location_names = []
    
    # If geographic_focus is a string (JSON), parse it
    if isinstance(geographic_focus, str):
        try:
            geographic_focus = json.loads(geographic_focus)
        except (json.JSONDecodeError, TypeError):
            return []
    
    # If geographic_focus is a dict
    if isinstance(geographic_focus, dict):
        # Look for countries array
        countries = geographic_focus.get('countries', [])
        if isinstance(countries, list):
            for country in countries:
                if isinstance(country, str):
                    location_names.append(country)
                elif isinstance(country, dict):
                    name = country.get('name') or country.get('country') or country.get('location')
                    if name and isinstance(name, str):
                        location_names.append(name)
    
    # If geographic_focus is a simple list
    elif isinstance(geographic_focus, list):
        for location in geographic_focus:
            if isinstance(location, str):
                location_names.append(location)
            elif isinstance(location, dict):
                name = location.get('name') or location.get('country') or location.get('location')
                if name and isinstance(name, str):
                    location_names.append(name)
    
    # Remove duplicates and return
    return list(set(location_names))

def format_published_date(published_at) -> Optional[str]:
    """Format published_at date for Laravel API"""
    if not published_at:
        return None
    
    try:
        # If it's already a datetime object
        if hasattr(published_at, 'astimezone'):
            return published_at.astimezone(timezone.utc).isoformat()
        
        # If it's a string, try to parse it
        if isinstance(published_at, str):
            # Try common date formats
            for fmt in ['%Y-%m-%d %H:%M:%S', '%Y-%m-%d', '%Y-%m-%dT%H:%M:%S', '%Y-%m-%dT%H:%M:%SZ']:
                try:
                    dt = datetime.strptime(published_at, fmt)
                    return dt.astimezone(timezone.utc).isoformat()
                except ValueError:
                    continue
        
        # If all else fails, return as string
        return str(published_at)
        
    except Exception as e:
        logger.warning(f"Failed to format published_at date: {e}")
        return None

def extract_domain_name(source_url: str) -> str:
    """
    Extract full domain name from source URL.
    
    Args:
        source_url: The source URL to extract domain from
        
    Returns:
        Full domain name as-is
        
    Examples:
        >>> extract_domain_name("https://www.maritime-executive.com/article/123")
        "www.maritime-executive.com"
        
        >>> extract_domain_name("https://port-douala.org/news/456")
        "port-douala.org"
        
        >>> extract_domain_name("https://www.bbc.com/news")
        "www.bbc.com"
    """
    if not source_url:
        return "unknown"
    
    try:
        # Parse the URL
        parsed = urlparse(source_url)
        domain = parsed.netloc.lower()
        
        # Remove port numbers if present
        if ':' in domain:
            domain = domain.split(':')[0]
        
        # Return the domain as-is
        if domain:
            return domain
        else:
            return "unknown"
            
    except Exception as e:
        logger.warning(f"Failed to extract domain from URL {source_url}: {e}")
        return "unknown"

def format_source_name(source_name: str, source_url: str) -> str:
    """
    Format source name by extracting domain name from URL and capitalizing it.
    Falls back to the original source_name if URL extraction fails.
    
    Args:
        source_name: Original source name
        source_url: Source URL to extract domain from
        
    Returns:
        Formatted source name
    """
    if not source_url:
        return source_name or "Unknown"
    
    domain_name = extract_domain_name(source_url)
    
    # If domain extraction failed, use original source name
    if domain_name == "Unknown":
        return source_name or "Unknown"
    
    return domain_name

def extract_source_location(source_location_data) -> str:
    """Extract source location from source location analysis data"""
    if not source_location_data:
        return ""
    
    # If it's a dictionary with country information
    if isinstance(source_location_data, dict):
        country = source_location_data.get('country', '')
        if country:
            return str(country)
    
    # If it's a string
    if isinstance(source_location_data, str):
        return source_location_data
    
    # If it's a list, take the first item
    if isinstance(source_location_data, list) and source_location_data:
        return str(source_location_data[0])
    
    return ""
