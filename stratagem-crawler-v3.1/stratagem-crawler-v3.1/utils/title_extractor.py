"""
Intelligent Title Extraction Utility

This module provides sophisticated title extraction that can handle:
- Paywalled content (FT, WSJ, etc.)
- Multiple title sources (meta tags, structured data, etc.)
- Generic meaningless titles (Subscribe, Login, etc.)
- Title quality scoring
"""

import re
import logging
from typing import List, Tuple, Optional
from bs4 import BeautifulSoup

logger = logging.getLogger(__name__)

class IntelligentTitleExtractor:
    """Extract meaningful article titles from HTML content"""
    
    def __init__(self):
        # Generic meaningless titles that should be avoided
        self.generic_titles = {
            'subscribe to read', 'subscribe', 'login required', 'login',
            'sign in', 'sign up', 'register', 'create account',
            'premium content', 'premium article', 'paywall',
            'read more', 'continue reading', 'full article',
            'untitled', 'no title', 'loading...', 'please wait',
            'access denied', 'forbidden', 'unauthorized',
            'error', 'page not found', '404', '500',
            'coming soon', 'under construction', 'maintenance',
            'home', 'welcome', 'about us', 'contact us',
            'privacy policy', 'terms of service', 'cookie policy'
        }
        
        # Title quality indicators (positive)
        self.quality_indicators = [
            r'\b(?:news|report|analysis|update|breaking|latest)\b',
            r'\b(?:says|announces|reveals|confirms|denies)\b',
            r'\b(?:government|minister|president|ceo|official)\b',
            r'\b(?:company|business|economy|market|trade)\b',
            r'\b(?:crisis|emergency|urgent|important)\b',
            r'\b(?:agreement|deal|contract|partnership)\b',
            r'\b(?:development|project|initiative|program)\b'
        ]
        
        # Title quality indicators (negative)
        self.negative_indicators = [
            r'\b(?:subscribe|login|sign|register|premium)\b',
            r'\b(?:cookie|privacy|terms|policy)\b',
            r'\b(?:advertisement|sponsored|promotion)\b',
            r'\b(?:error|404|500|not found)\b'
        ]

    def extract_best_title(self, html_content: str, url: str = "") -> str:
        """Extract the best possible title from HTML content"""
        try:
            soup = BeautifulSoup(html_content, 'html.parser')
            
            # Get all potential titles with their sources
            title_candidates = self._get_title_candidates(soup, url)
            
            if not title_candidates:
                return "Untitled"
            
            # Score and rank candidates
            scored_titles = self._score_title_candidates(title_candidates)
            
            # Return the best title
            if scored_titles:
                best_title = max(scored_titles, key=lambda x: x[1])[0]
            else:
                # Aggressive fallback to avoid "Untitled"
                best_title = self._aggressive_fallback_extraction(soup, url)
            
            logger.debug(f"🎯 Selected best title: '{best_title}' from {len(title_candidates)} candidates")
            return best_title
            
        except Exception as e:
            logger.error(f"Error in intelligent title extraction: {e}")
            return "Untitled"

    def _get_title_candidates(self, soup: BeautifulSoup, url: str) -> List[Tuple[str, str, int]]:
        """Get all potential title candidates with their sources and priorities"""
        candidates = []
        
        # 1. Meta tags (highest priority for SEO)
        meta_titles = self._extract_meta_titles(soup)
        for title, source in meta_titles:
            candidates.append((title, source, 10))
        
        # 2. Structured data (JSON-LD, Open Graph)
        structured_titles = self._extract_structured_titles(soup)
        for title, source in structured_titles:
            candidates.append((title, source, 9))
        
        # 3. Heading tags (H1, H2, etc.)
        heading_titles = self._extract_heading_titles(soup)
        for title, source in heading_titles:
            candidates.append((title, source, 8))
        
        # 4. Article-specific selectors
        article_titles = self._extract_article_titles(soup)
        for title, source in article_titles:
            candidates.append((title, source, 7))
        
        # 5. URL-based title extraction
        if url:
            url_title = self._extract_title_from_url(url)
            if url_title:
                candidates.append((url_title, "URL", 6))
        
        return candidates

    def _extract_meta_titles(self, soup: BeautifulSoup) -> List[Tuple[str, str]]:
        """Extract titles from meta tags"""
        titles = []
        
        # Standard title tag
        title_tag = soup.find('title')
        if title_tag:
            title = title_tag.get_text().strip()
            if title:
                titles.append((title, "title_tag"))
        
        # Open Graph title
        og_title = soup.find('meta', property='og:title')
        if og_title and og_title.get('content'):
            titles.append((og_title['content'].strip(), "og:title"))
        
        # Twitter title
        twitter_title = soup.find('meta', attrs={'name': 'twitter:title'})
        if twitter_title and twitter_title.get('content'):
            titles.append((twitter_title['content'].strip(), "twitter:title"))
        
        # Article title meta
        article_title = soup.find('meta', property='article:title')
        if article_title and article_title.get('content'):
            titles.append((article_title['content'].strip(), "article:title"))
        
        return titles

    def _extract_structured_titles(self, soup: BeautifulSoup) -> List[Tuple[str, str]]:
        """Extract titles from structured data (JSON-LD)"""
        titles = []
        
        # JSON-LD structured data
        json_scripts = soup.find_all('script', type='application/ld+json')
        for script in json_scripts:
            try:
                import json
                data = json.loads(script.string)
                
                # Handle single object or array
                if isinstance(data, list):
                    for item in data:
                        if isinstance(item, dict) and 'headline' in item:
                            titles.append((item['headline'].strip(), "json-ld:headline"))
                        elif isinstance(item, dict) and 'name' in item:
                            titles.append((item['name'].strip(), "json-ld:name"))
                elif isinstance(data, dict):
                    if 'headline' in data:
                        titles.append((data['headline'].strip(), "json-ld:headline"))
                    elif 'name' in data:
                        titles.append((data['name'].strip(), "json-ld:name"))
                        
            except (json.JSONDecodeError, KeyError, AttributeError):
                continue
        
        return titles

    def _extract_heading_titles(self, soup: BeautifulSoup) -> List[Tuple[str, str]]:
        """Extract titles from heading tags"""
        titles = []
        
        # Try H1 tags first (most important)
        h1_tags = soup.find_all('h1')
        for h1 in h1_tags:
            title = h1.get_text().strip()
            if title:
                titles.append((title, "h1"))
        
        # Try H2 tags
        h2_tags = soup.find_all('h2')
        for h2 in h2_tags:
            title = h2.get_text().strip()
            if title:
                titles.append((title, "h2"))
        
        return titles

    def _extract_article_titles(self, soup: BeautifulSoup) -> List[Tuple[str, str]]:
        """Extract titles from article-specific selectors"""
        titles = []
        
        # Common article title selectors
        article_selectors = [
            '.article-title', '.article-headline', '.post-title', '.entry-title',
            '.story-title', '.news-title', '.content-title', '.main-title',
            '[data-testid*="title"]', '[data-testid*="headline"]',
            '.headline', '.title', '.article-header h1', '.article-header h2'
        ]
        
        for selector in article_selectors:
            elements = soup.select(selector)
            for element in elements:
                title = element.get_text().strip()
                if title:
                    titles.append((title, f"selector:{selector}"))
        
        return titles

    def _extract_title_from_url(self, url: str) -> Optional[str]:
        """Extract title from URL path"""
        try:
            # Extract meaningful parts from URL
            import urllib.parse
            parsed = urllib.parse.urlparse(url)
            path_parts = parsed.path.strip('/').split('/')
            
            # Look for meaningful path segments
            for part in reversed(path_parts):
                if part and len(part) > 10:  # Reasonable title length
                    # Decode URL encoding
                    decoded = urllib.parse.unquote(part)
                    # Replace hyphens/underscores with spaces
                    title = re.sub(r'[-_]', ' ', decoded)
                    # Clean up
                    title = re.sub(r'\s+', ' ', title).strip()
                    if title and len(title) > 10:
                        return title.title()
            
            return None
            
        except Exception:
            return None

    def _score_title_candidates(self, candidates: List[Tuple[str, str, int]]) -> List[Tuple[str, float]]:
        """Score title candidates based on quality indicators"""
        scored = []
        
        for title, source, priority in candidates:
            # Clean the title
            clean_title = self._clean_title(title)
            
            if not clean_title or len(clean_title) < 5:
                continue
            
            # Skip generic titles
            if self._is_generic_title(clean_title):
                continue
            
            # Calculate quality score
            quality_score = self._calculate_title_quality(clean_title)
            
            # Combine priority and quality
            final_score = priority + quality_score
            
            scored.append((clean_title, final_score))
            logger.debug(f"📊 Title candidate: '{clean_title}' (source: {source}, score: {final_score:.1f})")
        
        return scored

    def _clean_title(self, title: str) -> str:
        """Clean and normalize title"""
        if not title:
            return ""
        
        # Remove extra whitespace
        title = re.sub(r'\s+', ' ', title.strip())
        
        # Remove common prefixes/suffixes
        title = re.sub(r'^(?:Home\s*>\s*)?', '', title, flags=re.IGNORECASE)
        title = re.sub(r'\s*-\s*(?:Home|News|Business|World)$', '', title, flags=re.IGNORECASE)
        
        # Remove site names from title
        title = re.sub(r'\s*-\s*(?:Financial Times|FT|WSJ|Wall Street Journal|Reuters|BBC|CNN)$', '', title, flags=re.IGNORECASE)
        
        return title.strip()

    def _is_generic_title(self, title: str) -> bool:
        """Check if title is generic/meaningless"""
        title_lower = title.lower()
        
        # Check against generic titles
        if title_lower in self.generic_titles:
            return True
        
        # Check for generic patterns
        generic_patterns = [
            r'^subscribe\s+to\s+read',
            r'^login\s+required',
            r'^sign\s+in\s+to\s+continue',
            r'^premium\s+content',
            r'^read\s+more\s+at',
            r'^continue\s+reading',
            r'^full\s+article\s+available'
        ]
        
        for pattern in generic_patterns:
            if re.search(pattern, title_lower):
                return True
        
        return False

    def _calculate_title_quality(self, title: str) -> float:
        """Calculate quality score for title"""
        score = 0.0
        title_lower = title.lower()
        
        # Length score (optimal length is 20-80 characters)
        length = len(title)
        if 20 <= length <= 80:
            score += 2.0
        elif 10 <= length <= 100:
            score += 1.0
        
        # Quality indicators (positive)
        for pattern in self.quality_indicators:
            if re.search(pattern, title_lower):
                score += 1.0
        
        # Negative indicators (penalty)
        for pattern in self.negative_indicators:
            if re.search(pattern, title_lower):
                score -= 2.0
        
        # Capitalization (proper case is better)
        if title.istitle() or title.isupper():
            score += 0.5
        
        # Punctuation (question marks, exclamations are good)
        if '?' in title or '!' in title:
            score += 0.5
        
        return score

    def _aggressive_fallback_extraction(self, soup: BeautifulSoup, url: str) -> str:
        """Aggressive fallback extraction to avoid 'Untitled'"""
        try:
            # Try any text that looks like a title
            fallback_selectors = [
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
                '.title', '.headline', '.article-title', '.post-title',
                '.entry-title', '.story-title', '.news-title',
                '[class*="title"]', '[class*="headline"]',
                'title', 'meta[property="og:title"]', 'meta[name="twitter:title"]'
            ]
            
            for selector in fallback_selectors:
                elements = soup.select(selector)
                for element in elements:
                    if element.name == 'meta':
                        title = element.get('content', '').strip()
                    else:
                        title = element.get_text().strip()
                    
                    if title and len(title) > 5 and not self._is_generic_title(title):
                        logger.debug(f"🔄 Aggressive fallback found: '{title}' via {selector}")
                        return title
            
            # Try extracting from URL as last resort
            if url:
                url_title = self._extract_title_from_url(url)
                if url_title and len(url_title) > 5:
                    logger.debug(f"🔄 URL fallback: '{url_title}'")
                    return url_title
            
            # Generate a meaningful title from URL
            if url:
                domain_title = self._generate_title_from_url(url)
                if domain_title:
                    logger.debug(f"🔄 Generated title: '{domain_title}'")
                    return domain_title
            
            # Last resort: return a descriptive title
            logger.warning("⚠️ No meaningful title found, using generic descriptive title")
            return "Article from News Source"
            
        except Exception as e:
            logger.error(f"Error in aggressive fallback: {e}")
            return "Article from News Source"

    def _generate_title_from_url(self, url: str) -> str:
        """Generate a meaningful title from URL"""
        try:
            import urllib.parse
            parsed = urllib.parse.urlparse(url)
            domain = parsed.netloc.replace('www.', '')
            
            # Extract meaningful path segments
            path_parts = parsed.path.strip('/').split('/')
            meaningful_parts = []
            
            for part in path_parts:
                if part and len(part) > 3 and not part.isdigit():
                    decoded = urllib.parse.unquote(part)
                    cleaned = re.sub(r'[-_]', ' ', decoded)
                    meaningful_parts.append(cleaned.title())
            
            if meaningful_parts:
                title = ' - '.join(meaningful_parts[:3])  # Limit to 3 parts
                return title
            
            # Fallback to domain-based title
            domain_parts = domain.split('.')
            if len(domain_parts) > 1:
                site_name = domain_parts[0].title()
                return f"Article from {site_name}"
            
            return f"Article from {domain.title()}"
            
        except Exception:
            return "Article from News Source"
