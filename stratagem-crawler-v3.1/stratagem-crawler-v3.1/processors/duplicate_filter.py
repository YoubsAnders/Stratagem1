"""
Optimized Duplicate Filter for Smart Analysis Pipeline
======================================================

Enhanced duplicate detection with NLP integration, performance optimization, and advanced similarity detection.
"""

import logging
import hashlib
import re
import time
from typing import Optional, Set, Dict, Any, List, Tuple
from collections import defaultdict
from dataclasses import dataclass
from core.models import CrawlResult
from utils.language_detector import detect_language
from integrations.nlp_constants_api import NLPConstantsAPI, NLPConstantsHybrid

logger = logging.getLogger(__name__)

@dataclass
class DuplicateAnalysis:
    """Enhanced duplicate analysis result"""
    is_duplicate: bool
    duplicate_type: str
    similarity_score: float
    content_hash: str
    normalized_url: str
    processing_time_ms: float
    duplicate_reason: str
    confidence: float

class DuplicateFilter:
    """Optimized duplicate filter with enhanced features and performance"""
    
    def __init__(self, config=None, api_client=None, use_api=False):
        self.config = config
        self.similarity_threshold = getattr(config.crawler, 'similarity_threshold', 0.8) if config else 0.8
        
        # Configuration for API vs JSON
        self.use_api = use_api
        self.api_client = api_client
        self.nlp_constants = self._get_nlp_constants_client()
        
        # Database-based duplicate detection
        self.use_database_duplicates = True  # Enable database-based duplicate checking
        
        # Enhanced caching with LRU-like behavior
        self._seen_content_hashes: Set[str] = set()
        self._seen_urls: Set[str] = set()
        self._seen_normalized_urls: Set[str] = set()
        self._seen_titles: Dict[str, str] = {}  # title_hash -> content_hash
        self._seen_domains: Dict[str, Set[str]] = defaultdict(set)  # domain -> set of content_hashes
        
        # Performance tracking
        self.performance_stats = {
            'total_processed': 0,
            'total_duplicates': 0,
            'avg_processing_time': 0.0,
            'cache_hits': 0,
            'cache_misses': 0,
            'duplicate_types': defaultdict(int)
        }
        
        # Batch processing mode to avoid false duplicates within the same batch
        self._batch_processing = False
        
        # Pre-compiled patterns for performance
        self._compiled_patterns = self._compile_patterns()
        
        # Cache size limits
        self._max_cache_size = 10000
        self._max_domain_cache = 1000
        
        logger.info("✅ Duplicate Filter initialized")
    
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
    
    def _compile_patterns(self) -> Dict[str, re.Pattern]:
        """Pre-compile regex patterns for better performance"""
        return {
            'html_tags': re.compile(r'<[^>]+>'),
            'extra_whitespace': re.compile(r'\s+'),
            'punctuation': re.compile(r'[^\w\s]'),
            'url_params': re.compile(r'[?&](utm_[^&]*|fbclid=[^&]*|gclid=[^&]*|ref=[^&]*|source=[^&]*)'),
            'www_prefix': re.compile(r'^https?://www\.'),
            'trailing_slash': re.compile(r'/$'),
            'sentence_end': re.compile(r'[.!?]+'),
            'maritime_terms': self._build_maritime_pattern()
        }
    
    def _build_maritime_pattern(self) -> re.Pattern:
        """Build maritime terms pattern from NLP constants"""
        maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        pattern = r'\b(?:' + '|'.join(re.escape(term) for term in maritime_terms) + r')\b'
        return re.compile(pattern, re.IGNORECASE)
    
    async def filter_duplicates(self, result: CrawlResult) -> Optional[CrawlResult]:
        """Enhanced duplicate filtering with comprehensive analysis"""
        start_time = time.time()
        
        try:
            # Calculate content hash
            content_hash = self._calculate_content_hash(result.content, result.title)
            
            # Store the hash in result metadata for reuse by Laravel client
            # Note: Laravel supports flexible hash lengths (32-128 chars) for future algorithm changes
            result.metadata['content_hash'] = content_hash
            logger.debug(f"🔑 Content hash calculated and stored: {content_hash[:8]}... for {result.title[:50] if result.title else 'No title'}...")
            
            # Check database for duplicates first (persistent across runs)
            if self.use_database_duplicates and self.api_client:
                try:
                    # Check if API client has a session initialized
                    if hasattr(self.api_client, 'session') and self.api_client.session:
                        # First check for exact duplicates
                        db_exists = await self.api_client.check_content_exists(content_hash, result.url)
                        if db_exists:
                            # Check if the existing content hash has a captured_information_id
                            # If captured_information_id is null, it means the content was processed but never saved
                            # In this case, we should NOT filter it out as a duplicate
                            db_details = await self.api_client.get_content_hash_details(content_hash, result.url)
                            if db_details and db_details.get('captured_information_id') is not None:
                                self.performance_stats['total_duplicates'] += 1
                                self.performance_stats['duplicate_types']['database_duplicate'] += 1
                                logger.info(f"🗑️ Filtering out exact database duplicate: {result.title[:50]}...")
                                return None
                            else:
                                logger.info(f"🔄 Content hash exists but captured_information_id is null - reprocessing: {result.title[:50]}...")
                        
                        # Then check for similar content (fuzzy matching)
                        similarity_result = await self.api_client.check_content_similarity(
                            result.content, result.title, result.url
                        )
                        
                        if similarity_result.get('exists', False):
                            similarity_score = similarity_result.get('similarity_score', 0.0)
                            if similarity_score >= self.similarity_threshold:
                                self.performance_stats['total_duplicates'] += 1
                                self.performance_stats['duplicate_types']['similar_content'] += 1
                                logger.info(f"🗑️ Filtering out similar content ({similarity_score:.2f}): {result.title[:50]}...")
                                return None
                            else:
                                logger.debug(f"🔍 Similar content found but below threshold ({similarity_score:.2f} < {self.similarity_threshold}): {result.title[:50]}...")
                    else:
                        logger.debug("⚠️ API client session not initialized, skipping database duplicate checks")
                    
                except Exception as e:
                    logger.warning(f"⚠️ Database duplicate check failed: {e}")
            
            # Check in-memory cache for duplicates (including within current batch)
            # This is CRITICAL for catching duplicates within the same batch
            if content_hash in self._seen_content_hashes:
                self.performance_stats['cache_hits'] += 1
                self.performance_stats['total_duplicates'] += 1
                self.performance_stats['duplicate_types']['content_hash'] += 1
                logger.info(f"🗑️ Filtering out cached duplicate content: {result.title[:50]}...")
                return None
            
            self.performance_stats['cache_misses'] += 1
            
            # Comprehensive duplicate analysis (excluding content hash check since we handle it above)
            analysis = await self._analyze_duplicates(result, content_hash, skip_content_hash_check=True)
            
            if analysis.is_duplicate:
                self.performance_stats['total_duplicates'] += 1
                self.performance_stats['duplicate_types'][analysis.duplicate_type] += 1
                logger.info(f"🗑️ Filtering out {analysis.duplicate_type} duplicate (score: {analysis.similarity_score:.3f}): {result.title[:50]}...")
                logger.debug(f"🔍 Duplicate reason: {analysis.duplicate_reason}")
                return None
            else:
                logger.debug(f"✅ Content passed duplicate filter (score: {analysis.similarity_score:.3f}): {result.title[:50]}...")
            
            # Add to cache with domain tracking
            self._add_to_cache(result, content_hash)
            
            # Save content hash to database for future duplicate detection
            if self.use_database_duplicates and self.api_client:
                try:
                    # Check if API client has a session initialized
                    if hasattr(self.api_client, 'session') and self.api_client.session:
                        await self.api_client.save_content_hash(content_hash, result.url, result.title)
                    else:
                        logger.debug("⚠️ API client session not initialized, skipping database save")
                except Exception as e:
                    logger.warning(f"⚠️ Failed to save content hash to database: {e}")
            
            # Add enhanced duplicate analysis metadata
            result.metadata = result.metadata or {}
            result.metadata['duplicate_analysis'] = {
                'content_hash': analysis.content_hash,
                'normalized_url': analysis.normalized_url,
                'is_duplicate': analysis.is_duplicate,
                'duplicate_type': analysis.duplicate_type,
                'similarity_score': analysis.similarity_score,
                'confidence': analysis.confidence,
                'processing_time_ms': analysis.processing_time_ms,
                'duplicate_reason': analysis.duplicate_reason
            }
            
            # Update performance stats
            processing_time = (time.time() - start_time) * 1000
            self._update_performance_stats(processing_time)
            
            return result
            
        except Exception as e:
            logger.error(f"❌ Error in enhanced duplicate filtering: {e}")
            return result  # Return original result if filtering fails
    
    async def _analyze_duplicates(self, result: CrawlResult, content_hash: str, skip_content_hash_check: bool = False) -> DuplicateAnalysis:
        """Comprehensive duplicate analysis"""
        start_time = time.time()
        
        # Check URL duplicates (exact match) - including within current batch
        if result.url in self._seen_urls:
            logger.debug(f"🔍 Exact URL duplicate detected: {result.url}")
            return DuplicateAnalysis(
                is_duplicate=True,
                duplicate_type='exact_url',
                similarity_score=1.0,
                content_hash=content_hash,
                normalized_url=self._normalize_url(result.url),
                processing_time_ms=(time.time() - start_time) * 1000,
                duplicate_reason='Exact URL match',
                confidence=1.0
            )
        
        # Check normalized URL duplicates - including within current batch
        normalized_url = self._normalize_url(result.url)
        if normalized_url in self._seen_normalized_urls:
            logger.debug(f"🔍 Normalized URL duplicate detected: {normalized_url}")
            return DuplicateAnalysis(
                is_duplicate=True,
                duplicate_type='normalized_url',
                similarity_score=0.95,
                content_hash=content_hash,
                normalized_url=normalized_url,
                processing_time_ms=(time.time() - start_time) * 1000,
                duplicate_reason='Normalized URL match',
                confidence=0.95
            )
        
        # Check content hash duplicates (only if not skipped)
        if not skip_content_hash_check and content_hash in self._seen_content_hashes:
            return DuplicateAnalysis(
                is_duplicate=True,
                duplicate_type='content_hash',
                similarity_score=1.0,
                content_hash=content_hash,
                normalized_url=normalized_url,
                processing_time_ms=(time.time() - start_time) * 1000,
                duplicate_reason='Exact content match',
                confidence=1.0
            )
        
        # Check for similar content using enhanced similarity
        similarity_result = await self._check_content_similarity(result, content_hash)
        if similarity_result['is_similar']:
            return DuplicateAnalysis(
                is_duplicate=True,
                duplicate_type='similar_content',
                similarity_score=similarity_result['similarity_score'],
                content_hash=content_hash,
                normalized_url=normalized_url,
                processing_time_ms=(time.time() - start_time) * 1000,
                duplicate_reason=similarity_result['reason'],
                confidence=similarity_result['confidence']
            )
        
        # Check domain-based duplicates
        domain_result = await self._check_domain_duplicates(result, content_hash)
        if domain_result['is_duplicate']:
            return DuplicateAnalysis(
                is_duplicate=True,
                duplicate_type='domain_duplicate',
                similarity_score=domain_result['similarity_score'],
                content_hash=content_hash,
                normalized_url=normalized_url,
                processing_time_ms=(time.time() - start_time) * 1000,
                duplicate_reason=domain_result['reason'],
                confidence=domain_result['confidence']
            )
        
        # No duplicates found
        return DuplicateAnalysis(
            is_duplicate=False,
            duplicate_type='none',
            similarity_score=0.0,
            content_hash=content_hash,
            normalized_url=normalized_url,
            processing_time_ms=(time.time() - start_time) * 1000,
            duplicate_reason='No duplicates found',
            confidence=1.0
        )
    
    async def _check_content_similarity(self, result: CrawlResult, content_hash: str) -> Dict[str, Any]:
        """Enhanced content similarity checking using NLP"""
        if not result.title:
            return {'is_similar': False, 'similarity_score': 0.0, 'reason': 'No title', 'confidence': 0.0}
        
        # Normalize title for comparison
        normalized_title = self._normalize_title(result.title)
        
        # Check for very short titles (likely duplicates) - FIXED threshold
        if len(normalized_title.split()) < 2:  # Only flag extremely short titles (1 word)
            return {
                'is_similar': True,
                'similarity_score': 0.8,
                'reason': 'Extremely short title (1 word)',
                'confidence': 0.7
            }
        
        # Check for exact title matches (including within current batch)
        title_hash = hashlib.md5(normalized_title.encode()).hexdigest()
        if title_hash in self._seen_titles:
            return {
                'is_similar': True,
                'similarity_score': 0.9,
                'reason': 'Exact title match',
                'confidence': 0.9
            }
        
        # Check for semantic similarity using NLPConstants
        similarity_score = await self._calculate_semantic_similarity(result)
        
        if similarity_score > self.similarity_threshold:
            return {
                'is_similar': True,
                'similarity_score': similarity_score,
                'reason': 'High semantic similarity',
                'confidence': similarity_score
            }
        
        return {'is_similar': False, 'similarity_score': similarity_score, 'reason': 'Low similarity', 'confidence': 1.0 - similarity_score}
    
    async def _calculate_semantic_similarity(self, result: CrawlResult) -> float:
        """Calculate semantic similarity using NLPConstants - FIXED to prevent false duplicates"""
        if not result.content:
            return 0.0
        
        content_lower = result.content.lower()
        
        # Get maritime terms for context
        maritime_terms = self.nlp_constants.get_maritime_terms('en') + self.nlp_constants.get_maritime_terms('fr')
        maritime_matches = sum(1 for term in maritime_terms if term.lower() in content_lower)
        
        # Get geographic terms for context
        geo_terms = self.nlp_constants.get_geographic_terms('en') + self.nlp_constants.get_geographic_terms('fr')
        geo_matches = sum(1 for term in geo_terms if term.lower() in content_lower)
        
        # Get organization terms for context
        org_terms = self.nlp_constants.get_organization_terms('en') + self.nlp_constants.get_organization_terms('fr')
        org_matches = sum(1 for term in org_terms if term.lower() in content_lower)
        
        # FIXED: Calculate similarity based on domain context but with much lower weights
        # The previous logic was incorrectly marking unique content as duplicates
        total_matches = maritime_matches + geo_matches + org_matches
        if total_matches > 0:
            # Use much lower similarity scores to avoid false positives
            # Only mark as similar if there are an unusually high number of domain terms
            if total_matches > 20:  # Only consider it similar if there are many domain terms
                similarity = min(total_matches * 0.02, 0.3)  # Much lower similarity score
                logger.debug(f"🔍 High domain term count ({total_matches}) - similarity: {similarity:.3f}")
                return similarity
            else:
                # Normal domain term count - not considered similar
                logger.debug(f"🔍 Normal domain term count ({total_matches}) - not similar")
                return 0.0
        
        return 0.0
    
    async def _check_domain_duplicates(self, result: CrawlResult, content_hash: str) -> Dict[str, Any]:
        """Check for duplicates within the same domain"""
        try:
            from urllib.parse import urlparse
            domain = urlparse(result.url).netloc.lower()
            
            if domain in self._seen_domains:
                # Check if we have too many similar content from this domain
                domain_hashes = self._seen_domains[domain]
                if len(domain_hashes) > 10:  # Threshold for domain spam
                    return {
                        'is_duplicate': True,
                        'similarity_score': 0.6,
                        'reason': 'Domain spam detected',
                        'confidence': 0.7
                    }
            
            return {'is_duplicate': False, 'similarity_score': 0.0, 'reason': 'No domain duplicates', 'confidence': 1.0}
            
        except Exception:
            return {'is_duplicate': False, 'similarity_score': 0.0, 'reason': 'Domain check failed', 'confidence': 0.0}
    
    def _add_to_cache(self, result: CrawlResult, content_hash: str):
        """Add result to cache with domain tracking"""
        # Add to main caches
        self._seen_content_hashes.add(content_hash)
        
        # Add URLs and titles to cache (including during batch processing)
        self._seen_urls.add(result.url)
        self._seen_normalized_urls.add(self._normalize_url(result.url))
        
        # Add title to title cache
        if result.title:
            title_hash = hashlib.md5(self._normalize_title(result.title).encode()).hexdigest()
            self._seen_titles[title_hash] = content_hash
        
        # Add to domain cache
        try:
            from urllib.parse import urlparse
            domain = urlparse(result.url).netloc.lower()
            self._seen_domains[domain].add(content_hash)
        except Exception:
            pass
        
        # Cleanup cache if it gets too large
        self._cleanup_cache()
    
    def _cleanup_cache(self):
        """Cleanup cache to prevent memory issues"""
        if len(self._seen_content_hashes) > self._max_cache_size:
            # Remove oldest 20% of entries (simplified LRU)
            to_remove = len(self._seen_content_hashes) // 5
            hashes_to_remove = list(self._seen_content_hashes)[:to_remove]
            
            for hash_to_remove in hashes_to_remove:
                self._seen_content_hashes.discard(hash_to_remove)
            
            # Clean up related caches
            self._seen_urls.clear()  # Simplified cleanup
            self._seen_normalized_urls.clear()
            self._seen_titles.clear()
            
            logger.info(f"🧹 Cache cleaned up, removed {to_remove} entries")
    
    def _calculate_content_hash(self, content: str, title: str = "") -> str:
        """Enhanced content hash calculation"""
        if not content and not title:
            return ""
        
        # Normalize content for better hash comparison
        normalized_content = self._normalize_content_for_hash(content, title)
        
        # Use SHA-256 for robust hashing
        return hashlib.sha256(normalized_content.encode('utf-8')).hexdigest()
    
    def _normalize_content_for_hash(self, content: str, title: str = "") -> str:
        """Enhanced content normalization for hash calculation"""
        combined = f"{title} {content}".lower()
        
        # Remove HTML tags
        combined = self._compiled_patterns['html_tags'].sub('', combined)
        
        # Remove extra whitespace
        combined = self._compiled_patterns['extra_whitespace'].sub(' ', combined)
        
        # Remove common punctuation and special characters
        combined = self._compiled_patterns['punctuation'].sub(' ', combined)
        
        # Remove extra spaces
        combined = ' '.join(combined.split())
        
        return combined
    
    def _normalize_content_for_similarity(self, content: str, title: str = "") -> str:
        """Enhanced content normalization for similarity detection (more aggressive)"""
        combined = f"{title} {content}".lower()
        
        # Remove HTML tags
        combined = self._compiled_patterns['html_tags'].sub('', combined)
        
        # Remove extra whitespace
        combined = self._compiled_patterns['extra_whitespace'].sub(' ', combined)
        
        # Remove ALL punctuation and special characters (more aggressive)
        combined = re.sub(r'[^\w\s]', ' ', combined)
        
        # Remove common stop words for better similarity detection
        stop_words = {
            'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by',
            'le', 'la', 'les', 'un', 'une', 'des', 'et', 'ou', 'mais', 'dans', 'sur', 'à', 'pour', 'de', 'avec', 'par'
        }
        words = combined.split()
        filtered_words = [word for word in words if word not in stop_words and len(word) > 2]
        
        # Remove extra spaces and return
        return ' '.join(filtered_words)
    
    def _calculate_content_similarity(self, content1: str, title1: str, content2: str, title2: str) -> float:
        """Calculate content similarity using multiple methods"""
        try:
            # Normalize content for similarity comparison
            norm1 = self._normalize_content_for_similarity(content1, title1)
            norm2 = self._normalize_content_for_similarity(content2, title2)
            
            if not norm1 or not norm2:
                return 0.0
            
            # Method 1: Jaccard similarity (word overlap)
            words1 = set(norm1.split())
            words2 = set(norm2.split())
            
            if not words1 or not words2:
                return 0.0
            
            intersection = len(words1.intersection(words2))
            union = len(words1.union(words2))
            jaccard_similarity = intersection / union if union > 0 else 0.0
            
            # Method 2: Length-based similarity (penalize very different lengths)
            len1, len2 = len(norm1), len(norm2)
            length_similarity = min(len1, len2) / max(len1, len2) if max(len1, len2) > 0 else 0.0
            
            # Method 3: Maritime terms overlap (domain-specific)
            maritime_similarity = self._calculate_maritime_similarity(norm1, norm2)
            
            # Weighted combination
            final_similarity = (
                jaccard_similarity * 0.6 +      # Word overlap is most important
                length_similarity * 0.2 +       # Length similarity
                maritime_similarity * 0.2       # Maritime domain similarity
            )
            
            return min(final_similarity, 1.0)  # Cap at 1.0
            
        except Exception as e:
            logger.warning(f"Error calculating content similarity: {e}")
            return 0.0
    
    def _calculate_maritime_similarity(self, content1: str, content2: str) -> float:
        """Calculate maritime domain-specific similarity"""
        try:
            # Extract maritime terms from both contents
            maritime_terms1 = set(self._compiled_patterns['maritime_terms'].findall(content1))
            maritime_terms2 = set(self._compiled_patterns['maritime_terms'].findall(content2))
            
            if not maritime_terms1 and not maritime_terms2:
                return 0.0
            
            if not maritime_terms1 or not maritime_terms2:
                return 0.0
            
            # Calculate maritime terms overlap
            intersection = len(maritime_terms1.intersection(maritime_terms2))
            union = len(maritime_terms1.union(maritime_terms2))
            
            return intersection / union if union > 0 else 0.0
            
        except Exception as e:
            logger.warning(f"Error calculating maritime similarity: {e}")
            return 0.0
    
    def _normalize_url(self, url: str) -> str:
        """Enhanced URL normalization"""
        if not url:
            return ""
        
        # Remove common URL parameters
        url = self._compiled_patterns['url_params'].sub('', url)
        
        # Remove trailing slashes
        url = self._compiled_patterns['trailing_slash'].sub('', url)
        
        # Remove www. prefix
        url = self._compiled_patterns['www_prefix'].sub('https://', url)
        
        return url.lower()
    
    def _normalize_title(self, title: str) -> str:
        """Enhanced title normalization"""
        if not title:
            return ""
        
        # Convert to lowercase
        normalized = title.lower()
        
        # Remove extra whitespace
        normalized = self._compiled_patterns['extra_whitespace'].sub(' ', normalized)
        
        # Remove common punctuation
        normalized = self._compiled_patterns['punctuation'].sub(' ', normalized)
        
        # Remove extra spaces
        normalized = ' '.join(normalized.split())
        
        return normalized
    
    def _update_performance_stats(self, processing_time: float):
        """Update performance statistics"""
        self.performance_stats['total_processed'] += 1
        
        # Update average processing time
        current_avg = self.performance_stats['avg_processing_time']
        total_processed = self.performance_stats['total_processed']
        
        self.performance_stats['avg_processing_time'] = (
            (current_avg * (total_processed - 1) + processing_time) / total_processed
        )
    
    def get_duplicate_analysis(self, result: CrawlResult) -> Dict[str, Any]:
        """Get duplicate analysis for a result without filtering"""
        start_time = time.time()
        
        try:
            content_hash = self._calculate_content_hash(result.content, result.title)
            
            # Check if duplicate
            is_duplicate = content_hash in self._seen_content_hashes
            duplicate_type = "content_hash" if is_duplicate else "none"
            
            # Calculate similarity score (simplified)
            similarity_score = 1.0 if is_duplicate else 0.0
            
            processing_time = (time.time() - start_time) * 1000
            
            return {
                'is_duplicate': is_duplicate,
                'duplicate_type': duplicate_type,
                'similarity_score': similarity_score,
                'content_hash': content_hash,
                'processing_time_ms': processing_time,
                'confidence': 1.0 if is_duplicate else 0.0
            }
        except Exception as e:
            logger.error(f"❌ Error in duplicate analysis: {e}")
            return {
                'is_duplicate': False,
                'duplicate_type': "error",
                'similarity_score': 0.0,
                'content_hash': "",
                'processing_time_ms': 0.0,
                'confidence': 0.0
            }

    def get_performance_stats(self) -> Dict[str, Any]:
        """Get performance statistics"""
        cache_hit_rate = (
            self.performance_stats['cache_hits'] / 
            max(self.performance_stats['total_processed'], 1) * 100
        )
        
        duplicate_rate = (
            self.performance_stats['total_duplicates'] / 
            max(self.performance_stats['total_processed'], 1) * 100
        )
        
        return {
            **self.performance_stats,
            'cache_hit_rate': f"{cache_hit_rate:.1f}%",
            'duplicate_rate': f"{duplicate_rate:.1f}%",
            'cache_size': len(self._seen_content_hashes),
            'domain_cache_size': len(self._seen_domains)
        }
    
    def reset_cache(self):
        """Reset the duplicate detection cache"""
        self._seen_content_hashes.clear()
        self._seen_urls.clear()
        self._seen_normalized_urls.clear()
        self._seen_titles.clear()
        self._seen_domains.clear()
        logger.info("🔄 Optimized duplicate filter cache reset")
    
    def get_cache_stats(self) -> Dict[str, Any]:
        """Get statistics about the duplicate filter cache"""
        return {
            'seen_content_hashes': len(self._seen_content_hashes),
            'seen_urls': len(self._seen_urls),
            'seen_normalized_urls': len(self._seen_normalized_urls),
            'seen_titles': len(self._seen_titles),
            'seen_domains': len(self._seen_domains),
            'cache_size_mb': self._estimate_cache_size(),
            'performance_stats': self.get_performance_stats()
        }
    
    def _estimate_cache_size(self) -> float:
        """Estimate the memory usage of the cache in MB"""
        # Rough estimation
        hash_size = len(self._seen_content_hashes) * 64  # SHA-256 hex
        url_size = sum(len(url) for url in self._seen_urls)
        normalized_url_size = sum(len(url) for url in self._seen_normalized_urls)
        title_size = sum(len(title) for title in self._seen_titles.values())
        domain_size = sum(len(hashes) * 64 for hashes in self._seen_domains.values())
        
        total_bytes = hash_size + url_size + normalized_url_size + title_size + domain_size
        return total_bytes / (1024 * 1024)  # Convert to MB

    def get_cache_stats(self) -> Dict[str, Any]:
        """Get statistics about the duplicate filter cache"""
        return {
            'seen_content_hashes': len(self._seen_content_hashes),
            'seen_urls': len(self._seen_urls),
            'seen_normalized_urls': len(self._seen_normalized_urls),
            'seen_titles': len(self._seen_titles),
            'seen_domains': len(self._seen_domains),
            'cache_size_mb': self._estimate_cache_size(),
            'performance_stats': self.get_performance_stats()
        }
    
    def _estimate_cache_size(self) -> float:
        """Estimate the memory usage of the cache in MB"""
        # Rough estimation
        hash_size = len(self._seen_content_hashes) * 64  # SHA-256 hex
        url_size = sum(len(url) for url in self._seen_urls)
        normalized_url_size = sum(len(url) for url in self._seen_normalized_urls)
        title_size = sum(len(title) for title in self._seen_titles.values())
        domain_size = sum(len(hashes) * 64 for hashes in self._seen_domains.values())
        
        total_bytes = hash_size + url_size + normalized_url_size + title_size + domain_size
        return total_bytes / (1024 * 1024)  # Convert to MB

    def get_cache_stats(self) -> Dict[str, Any]:
        """Get statistics about the duplicate filter cache"""
        return {
            'seen_content_hashes': len(self._seen_content_hashes),
            'seen_urls': len(self._seen_urls),
            'seen_normalized_urls': len(self._seen_normalized_urls),
            'seen_titles': len(self._seen_titles),
            'seen_domains': len(self._seen_domains),
            'cache_size_mb': self._estimate_cache_size(),
            'performance_stats': self.get_performance_stats()
        }
    
    def _estimate_cache_size(self) -> float:
        """Estimate the memory usage of the cache in MB"""
        # Rough estimation
        hash_size = len(self._seen_content_hashes) * 64  # SHA-256 hex
        url_size = sum(len(url) for url in self._seen_urls)
        normalized_url_size = sum(len(url) for url in self._seen_normalized_urls)
        title_size = sum(len(title) for title in self._seen_titles.values())
        domain_size = sum(len(hashes) * 64 for hashes in self._seen_domains.values())
        
        total_bytes = hash_size + url_size + normalized_url_size + title_size + domain_size
        return total_bytes / (1024 * 1024)  # Convert to MB

        
        total_bytes = hash_size + url_size + normalized_url_size + title_size + domain_size
        return total_bytes / (1024 * 1024)  # Convert to MB


