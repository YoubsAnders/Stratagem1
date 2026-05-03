import asyncio
import aiohttp
import json
from typing import List, Optional, Dict, Any
from datetime import datetime, timezone
import logging

from core.models import Source, Keyword, Competitor, CrawlResult, Category, SourceType, CrawlPriority, CrawlTarget
from core.config import LaravelAPIConfig
from .laravel_client_extensions import extract_entity_names, extract_topic_names, extract_location_names, format_published_date, format_source_name, extract_source_location


logger = logging.getLogger(__name__)


class LaravelAPIClient:
    def __init__(self, config: LaravelAPIConfig):
        self.config = config
        self.session: Optional[aiohttp.ClientSession] = None
        self.headers = {
            'Authorization': f'Bearer {config.bearer_token}',
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }

    async def __aenter__(self):
        timeout = aiohttp.ClientTimeout(total=self.config.timeout)
        self.session = aiohttp.ClientSession(
            timeout=timeout,
            headers=self.headers
        )
        return self

    async def __aexit__(self, exc_type, exc_val, exc_tb):
        if self.session:
            await self.session.close()
    
    async def initialize_session(self):
        """Initialize HTTP session manually"""
        if not self.session:
            timeout = aiohttp.ClientTimeout(total=self.config.timeout)
            self.session = aiohttp.ClientSession(
                timeout=timeout,
                headers=self.headers
            )
            logger.info("✅ HTTP session initialized")
    
    async def close_session(self):
        """Close HTTP session manually"""
        if self.session:
            await self.session.close()
            self.session = None
            logger.info("✅ HTTP session closed")

    async def _make_request(self, method: str, endpoint: str, data: Optional[Dict] = None) -> Dict[str, Any]:
        """Make HTTP request with retry logic"""
        url = f"{self.config.base_url.rstrip('/')}/{endpoint.lstrip('/')}"
        logger.debug(f"Making {method} request to {url}")
        
        if not self.session:
            logger.error("HTTP session not initialized")
            raise Exception("HTTP session not initialized")
        
        for attempt in range(self.config.max_retries):
            try:
                async with self.session.request(method, url, json=data) as response:
                    if response.status in [200, 201, 202]:  # 200 OK, 201 Created, 202 Accepted are success codes
                        response_text = await response.text()
                        status_msg = "Created" if response.status == 201 else "Accepted" if response.status == 202 else "OK"
                        logger.info(f"HTTP {response.status} ({status_msg}): {response_text[:500]}...")
                        try:
                            # Parse the response text as JSON
                            return json.loads(response_text)
                        except json.JSONDecodeError as e:
                            logger.error(f"Failed to parse JSON response: {e}")
                            logger.error(f"Response text: {response_text}")
                            raise
                    elif response.status == 401:
                        logger.error("Authentication failed - check bearer token")
                        raise Exception("Authentication failed")
                    elif response.status == 404:
                        logger.warning(f"Endpoint not found: {url}")
                        return {"data": []}
                    else:
                        response_text = await response.text()
                        logger.error(f"HTTP {response.status}: {response_text}")
                        if attempt < self.config.max_retries - 1:
                            await asyncio.sleep(self.config.retry_delay)
                            continue
                        raise Exception(f"HTTP {response.status}: {response_text}")
                        
            except aiohttp.ClientError as e:
                logger.error(f"Request failed (attempt {attempt + 1}): {e}")
                if attempt < self.config.max_retries - 1:
                    await asyncio.sleep(self.config.retry_delay)
                    continue
                raise

        raise Exception("Max retries exceeded")
        
        # This should never be reached, but just in case
        return {"error": "Request failed after all retries"}

    def _parse_source(self, item: Dict) -> Source:
        """Parse source from API response"""
        return Source(
            id=item.get('id'),
            name=item.get('name', ''),
            url=item.get('base_url', ''),  # Keep for backward compatibility
            base_url=item.get('base_url', ''),  # API uses 'base_url'
            endpoint_path=item.get('endpoint_path'),  # API uses 'endpoint_path'
            type=SourceType(item.get('type', 'web')),
            is_active=item.get('is_active', True),
            priority=CrawlPriority(item.get('priority', 'medium')),
            created_at=datetime.fromisoformat(item['created_at'].replace('Z', '+00:00')) if item.get('created_at') else None,
            updated_at=datetime.fromisoformat(item['updated_at'].replace('Z', '+00:00')) if item.get('updated_at') else None
        )

    def _parse_category(self, item: Dict) -> Category:
        """Parse category from API response"""
        sources = []
        if item.get('sources'):
            # Handle both list and dictionary formats for sources
            if isinstance(item['sources'], list):
                sources = [self._parse_source(s) for s in item['sources']]
            elif isinstance(item['sources'], dict):
                sources = [self._parse_source(s) for s in item['sources'].values()]
        
        return Category(
            id=item.get('id'),
            name=item.get('name', ''),
            description=item.get('description'),
            sources=sources,
            created_at=datetime.fromisoformat(item['created_at'].replace('Z', '+00:00')) if item.get('created_at') else None,
            updated_at=datetime.fromisoformat(item['updated_at'].replace('Z', '+00:00')) if item.get('updated_at') else None
        )

    async def get_sources(self) -> List[Source]:
        """Fetch sources from Laravel API"""
        try:
            response = await self._make_request('GET', 'sources')
            sources = []
            
            for item in response.get('data', []):
                source = self._parse_source(item)
                sources.append(source)
            
            logger.info(f"Fetched {len(sources)} sources from API")
            return sources
            
        except Exception as e:
            logger.error(f"Failed to fetch sources: {e}")
            return []

    async def get_keywords(self, limit: int = None, ready_for_crawling: bool = False) -> List[Keyword]:
        """Fetch keywords from Laravel API with optional limit and ready-for-crawling filter"""
        try:
            # Build endpoint with parameters
            params = []
            if limit:
                params.append(f'limit={limit}')
            if ready_for_crawling:
                params.append('ready_for_crawling=true')
            
            endpoint = 'keywords'
            if params:
                endpoint = f'keywords?{"&".join(params)}'
            
            response = await self._make_request('GET', endpoint)
            logger.info(f"Keywords API response type: {type(response)}")
            logger.info(f"Keywords API response: {response}")
            keywords = []
            
            for item in response.get('data', []):
                # Parse category if present
                category = None
                if item.get('category'):
                    category = self._parse_category(item['category'])
                
                # Parse sources if present
                sources = []
                if item.get('sources'):
                    # Handle both list and dictionary formats for sources
                    if isinstance(item['sources'], list):
                        sources = [self._parse_source(s) for s in item['sources']]
                    elif isinstance(item['sources'], dict):
                        sources = [self._parse_source(s) for s in item['sources'].values()]
                
                keyword = Keyword(
                    id=item.get('id'),
                    phrase=item.get('phrase', ''),  # API uses 'phrase' not 'keyword'
                    category=category,
                    category_id=item.get('category_id'),
                    sources=sources,
                    crawl_priority=CrawlPriority(item.get('crawl_priority', 'medium')),
                    is_active=item.get('is_active', True),
                    service_id=item.get('service_id'),  # Add service_id
                    created_at=datetime.fromisoformat(item['created_at'].replace('Z', '+00:00')) if item.get('created_at') else None,
                    updated_at=datetime.fromisoformat(item['updated_at'].replace('Z', '+00:00')) if item.get('updated_at') else None,
                    # Language and geographic data from Laravel computed attributes
                    language_codes=item.get('language_codes', ['fr']),
                    country_codes=item.get('country_codes', ['CM']),
                    primary_language_code=item.get('primary_language_code', 'fr'),
                    primary_country_code=item.get('primary_country_code', 'CM')
                )
                keywords.append(keyword)
            
            logger.info(f"Fetched {len(keywords)} keywords from API")
            return keywords
            
        except Exception as e:
            logger.error(f"Failed to fetch keywords: {e}")
            return []

    async def get_competitors(self, limit: int = None, ready_for_crawling: bool = False) -> List[Competitor]:
        """Fetch competitors from Laravel API with optional limit and ready-for-crawling filter"""
        try:
            # Build endpoint with parameters
            params = []
            if limit:
                params.append(f'limit={limit}')
            if ready_for_crawling:
                params.append('ready_for_crawling=true')
            
            endpoint = 'competitors'
            if params:
                endpoint = f'competitors?{"&".join(params)}'
            
            response = await self._make_request('GET', endpoint)
            logger.info(f"Competitors API response type: {type(response)}")
            logger.info(f"Competitors API response length: {len(str(response)) if response else 'None'}")
            logger.info(f"Competitors API response keys: {list(response.keys()) if isinstance(response, dict) else 'Not a dict'}")
            competitors = []
            
            for item in response.get('data', []):
                # Parse category if present
                category = None
                if item.get('category'):
                    category = self._parse_category(item['category'])
                
                # Parse sources if present
                sources = []
                if item.get('sources'):
                    # Handle both list and dictionary formats for sources
                    if isinstance(item['sources'], list):
                        sources = [self._parse_source(s) for s in item['sources']]
                    elif isinstance(item['sources'], dict):
                        sources = [self._parse_source(s) for s in item['sources'].values()]
                
                competitor = Competitor(
                    id=item.get('id'),
                    name=item.get('name', ''),
                    website=item.get('website', ''),  # API uses 'website' not 'website_url'
                    website_url=item.get('website', ''),  # Keep for backward compatibility
                    category=category,
                    category_id=item.get('category_id'),
                    sources=sources,
                    social_media_handles=item.get('social_media_handles', []),
                    social_media_urls=item.get('social_media_urls', {}),  # Keep for backward compatibility
                    key_products_services=item.get('key_products_services', []),
                    industry=item.get('industry'),
                    track_financial_info=item.get('track_financial_info', False),
                    key_personnel=item.get('key_personnel', []),
                    social_platforms=item.get('social_platforms', []),
                    crawl_priority=CrawlPriority(item.get('crawl_priority', 'medium')),
                    is_active=item.get('is_active', True),
                    service_id=item.get('service_id'),  # Add service_id
                    created_at=datetime.fromisoformat(item['created_at'].replace('Z', '+00:00')) if item.get('created_at') else None,
                    updated_at=datetime.fromisoformat(item['updated_at'].replace('Z', '+00:00')) if item.get('updated_at') else None,
                    # Language and geographic data from Laravel computed attributes
                    language_codes=item.get('language_codes', ['fr']),
                    country_codes=item.get('country_codes', ['CM']),
                    primary_language_code=item.get('primary_language_code', 'fr'),
                    primary_country_code=item.get('primary_country_code', 'CM')
                )
                competitors.append(competitor)
            
            logger.info(f"Fetched {len(competitors)} competitors from API")
            return competitors
            
        except Exception as e:
            logger.error(f"Failed to fetch competitors: {e}")
            return []

    def _validate_language(self, language: str) -> str:
        """Validate and normalize language field to comply with Laravel validation (max 5 chars)"""
        if not language:
            return 'fr'
        
        # Use standard language codes, not truncated words
        if language in ['fr', 'en']:
            return language
        elif language.startswith('fr'):
            return 'fr'
        elif language.startswith('en'):
            return 'en'
        else:
            return 'fr'  # Default fallback

    async def check_content_exists(self, content_hash: str, url: str = None) -> bool:
        """Check if content already exists in the lightweight duplicate table"""
        try:
            import hashlib
            
            # Create URL hash for faster lookups
            url_hash = hashlib.sha256(url.encode('utf-8')).hexdigest() if url else None
            
            data = {
                'content_hash': content_hash,
                'url_hash': url_hash
            }
            
            response = await self._make_request('POST', 'duplicate/check', data)
            
            if response.get('success'):
                exists = response.get('data', {}).get('exists', False)
                logger.debug(f"🔍 Duplicate check for hash {content_hash[:8]}...: {'EXISTS' if exists else 'NEW'}")
                return exists
            else:
                logger.warning(f"⚠️ Duplicate check failed: {response.get('message', 'Unknown error')}")
                return False  # Assume new content if check fails
                
        except Exception as e:
            logger.warning(f"⚠️ Error checking duplicate content: {e}")
            return False  # Assume new content if check fails

    async def get_content_hash_details(self, content_hash: str, url: str = None) -> Optional[Dict[str, Any]]:
        """Get details about an existing content hash including captured_information_id"""
        try:
            import hashlib
            
            # Create URL hash for faster lookups
            url_hash = hashlib.sha256(url.encode('utf-8')).hexdigest() if url else None
            
            data = {
                'content_hash': content_hash,
                'url_hash': url_hash
            }
            
            response = await self._make_request('POST', 'duplicate/details', data)
            
            if response.get('success'):
                details = response.get('data', {})
                logger.debug(f"🔍 Content hash details for {content_hash[:8]}...: captured_id={details.get('captured_information_id')}")
                return details
            else:
                logger.warning(f"⚠️ Content hash details fetch failed: {response.get('message', 'Unknown error')}")
                return None
                
        except Exception as e:
            logger.warning(f"⚠️ Error fetching content hash details: {e}")
            return None

    async def check_content_similarity(self, content: str, title: str, url: str = None) -> Dict[str, Any]:
        """Check for similar content in the database using fuzzy matching"""
        try:
            import hashlib
            
            # Create URL hash for faster lookups
            url_hash = hashlib.sha256(url.encode('utf-8')).hexdigest() if url else None
            
            data = {
                'content': content,
                'title': title,
                'url_hash': url_hash
            }
            
            response = await self._make_request('POST', 'duplicate/check-similarity', data)
            
            if response.get('success'):
                similar_content = response.get('data', {})
                logger.debug(f"🔍 Similarity check for '{title[:30]}...': {similar_content.get('similarity_score', 0):.2f}")
                return similar_content
            else:
                logger.warning(f"⚠️ Similarity check failed: {response.get('message', 'Unknown error')}")
                return {'exists': False, 'similarity_score': 0.0}
                
        except Exception as e:
            logger.warning(f"⚠️ Error checking content similarity: {e}")
            return {'exists': False, 'similarity_score': 0.0}

    async def batch_check_duplicates(self, articles: List[Dict[str, Any]]) -> List[Dict[str, Any]]:
        """Batch check multiple articles for duplicates to reduce API calls"""
        try:
            data = {'articles': articles}
            response = await self._make_request('POST', 'duplicate/batch-check', data)
            
            if response.get('success'):
                results = response.get('data', [])
                logger.debug(f"🔍 Batch duplicate check completed for {len(articles)} articles")
                return results
            else:
                logger.warning(f"⚠️ Batch duplicate check failed: {response.get('message', 'Unknown error')}")
                return [{'exists': False, 'similarity_score': 0.0} for _ in articles]
                
        except Exception as e:
            logger.warning(f"⚠️ Error in batch duplicate check: {e}")
            return [{'exists': False, 'similarity_score': 0.0} for _ in articles]

    async def save_content_hash(self, content_hash: str, url: str, title: str = None) -> bool:
        """Save content hash to lightweight duplicate table for future duplicate detection"""
        try:
            import hashlib
            
            # Create URL hash for faster lookups
            url_hash = hashlib.sha256(url.encode('utf-8')).hexdigest()
            
            data = {
                'content_hash': content_hash,
                'url_hash': url_hash,
                'created_at': datetime.now(timezone.utc).isoformat()
            }
            
            response = await self._make_request('POST', 'duplicate/save-hash', data)
            
            if response.get('success'):
                logger.debug(f"💾 Saved content hash for future duplicate detection: {content_hash[:8]}...")
                return True
            else:
                logger.warning(f"⚠️ Failed to save content hash: {response.get('message', 'Unknown error')}")
                return False
                
        except Exception as e:
            logger.warning(f"⚠️ Error saving content hash: {e}")
            return False

    async def save_captured_information(self, result: CrawlResult, target: CrawlTarget = None) -> Optional[str]:
        """Save captured information to Laravel API"""
        try:
            # Determine the primary keyword or competitor ID
            keyword_id = result.keyword_ids[0] if result.keyword_ids else None
            competitor_id = result.competitor_ids[0] if result.competitor_ids else None
            
            # Ensure we have at least one ID (API requires both fields)
            if not keyword_id and not competitor_id:
                logger.error("No keyword_id or competitor_id found in result")
                return None
            
            # Extract sentiment score from metadata or sentiment object
            sentiment_score = 0.0
            if result.sentiment:
                # If sentiment is a dict with score
                if isinstance(result.sentiment, dict):
                    sentiment_score = result.sentiment.get('sentiment_score', 0.0)
                # If sentiment is an object with score attribute
                elif hasattr(result.sentiment, 'sentiment_score'):
                    sentiment_score = result.sentiment.sentiment_score
                # If sentiment is an object with score in metadata
                elif hasattr(result.sentiment, 'metadata') and result.sentiment.metadata:
                    sentiment_score = result.sentiment.metadata.get('sentiment_score', 0.0)
            
            # Also check metadata for sentiment score
            if result.metadata and 'sentiment_analysis' in result.metadata:
                sentiment_score = result.metadata['sentiment_analysis'].get('sentiment_score', sentiment_score)
            
            # Extract geographic focus from metadata
            geographic_focus = []
            if result.metadata and 'geographic_analysis' in result.metadata:
                geo_analysis = result.metadata['geographic_analysis']
                if geo_analysis:  # Check if geo_analysis is not None
                    # Extract countries as geographic focus (geographic processor returns 'countries')
                    countries = geo_analysis.get('countries', [])
                    # countries are already strings from the geographic processor
                    # Laravel map widget expects simple strings for database lookup
                    geographic_focus = [
                        str(country).strip() 
                        for country in countries[:5]  # Limit to top 5 countries
                        if country and str(country).strip()  # Filter out empty/None values
                    ]
            
            # Extract service_id from keyword/competitor if available
            service_id = None
            if target:
                # Get service_id from the target's keywords or competitors
                if target.keywords and len(target.keywords) > 0:
                    # Use the first keyword's service_id
                    service_id = target.keywords[0].service_id
                elif target.competitors and len(target.competitors) > 0:
                    # Use the first competitor's service_id
                    service_id = target.competitors[0].service_id
            
            # Debug: Check published_at value
            logger.debug(f"🔍 DEBUG: Laravel client received published_at: {result.published_at}, type: {type(result.published_at)}")
            logger.debug(f"🔍 DEBUG: Sentiment score extracted: {sentiment_score}")
            
            # Use content hash from duplicate filter (already calculated and stored in metadata)
            logger.debug(f"🔍 Laravel client checking metadata for content_hash. Available keys: {list(result.metadata.keys())}")
            content_hash = result.metadata.get('content_hash', '')
            logger.debug(f"🔑 Laravel client found content_hash: {content_hash[:8] if content_hash else 'EMPTY'}... for {result.title[:30] if result.title else 'No title'}...")
            if not content_hash:
                logger.warning("⚠️ Content hash not found in metadata - calculating fallback hash")
                # Calculate fallback content hash using same algorithm as duplicate filter
                import hashlib
                if result.content or result.title:
                    # Normalize content for better hash comparison (same as duplicate filter)
                    normalized_content = (result.content or "").strip().lower()
                    normalized_title = (result.title or "").strip().lower()
                    combined_text = f"{normalized_title}|{normalized_content}"
                    content_hash = hashlib.sha256(combined_text.encode('utf-8')).hexdigest()
                    logger.debug(f"✅ Calculated fallback content hash: {content_hash[:8]}...")
                else:
                    content_hash = ''
                    logger.warning("⚠️ No content or title available for hash calculation")
            
            # Generate RSS entry hash using the same algorithm as Laravel RSS entries
            # This allows linking captured content back to RSS entries
            rss_entry_hash = self._generate_rss_entry_hash(result)
            
            # Ensure we have a valid RSS entry hash for linking
            if not rss_entry_hash:
                logger.warning(f"⚠️ Failed to generate RSS entry hash for captured content: {result.title[:50]}...")
                
                # Try to use canonical RSS data for fallback if available
                if result.metadata and 'canonical_rss_data' in result.metadata:
                    canonical_data = result.metadata['canonical_rss_data']
                    rss_entry_hash = self._generate_rss_entry_hash_from_rss_data(
                        canonical_data['title'],
                        canonical_data['summary'],
                        canonical_data['source']
                    )
                    logger.info(f"🔄 Generated RSS entry hash from canonical data in fallback: {rss_entry_hash[:8]}...")
                else:
                    # Generate a basic fallback hash to maintain some linking capability
                    import hashlib
                    fallback_content = f"{result.title}||{format_source_name(result.source_name, result.source_url) if result.source_name else ''}"
                    rss_entry_hash = hashlib.sha256(fallback_content.encode('utf-8')).hexdigest()
                    logger.warning(f"🔄 Generated basic fallback RSS entry hash: {rss_entry_hash[:8]}...")
            
            # Check if this is already an RSS-based entry (from failed URL resolution or crawl failure)
            is_rss_based = result.metadata and result.metadata.get('content_source') in [
                'rss_feed', 'rss_feed_crawl_failed', 'rss_reprocessing', 'rss_feed_reprocessing_failed',
                'rss_summary', 'rss_only', 'full_crawl'
            ]
            logger.debug(f"🔍 Content source check: metadata={result.metadata is not None}, content_source={result.metadata.get('content_source') if result.metadata else None}, is_rss_based={is_rss_based}")
            
            # Validate content quality before saving
            content_excerpt = self._sanitize_and_validate_content(result.content[:500], is_rss_based) if result.content else ''
            full_content = self._sanitize_and_validate_content(result.content, is_rss_based)
            
            # Fallback to RSS content if extracted content is poor quality
            use_rss_fallback = False
            
            # Apply different content length thresholds based on content source
            min_content_length = 10 if is_rss_based else 30  # More lenient for RSS-based entries
            
            if not full_content or len(full_content.strip()) < min_content_length:
                if is_rss_based:
                    logger.info(f"📰 RSS-based content is short ({len(full_content)} chars) but acceptable for RSS fallback entries")
                    # For RSS-based entries, don't try RSS fallback again - just proceed with what we have
                    if full_content and len(full_content.strip()) >= 10:
                        # Content is minimal but acceptable for RSS entries
                        pass
                    else:
                        logger.warning(f"⚠️ RSS-based content too short ({len(full_content)} chars) - skipping save")
                        return None
                else:
                    logger.warning(f"⚠️ Extracted content poor quality ({len(full_content)} chars) - attempting RSS fallback")
                    
                    # Try to use RSS content as fallback (only for non-RSS-based entries)
                    if result.metadata and 'canonical_rss_data' in result.metadata:
                        canonical_data = result.metadata['canonical_rss_data']
                        rss_summary = canonical_data.get('summary', '')
                        rss_title = canonical_data.get('title', '')
                        
                        # Debug logging for RSS data
                        logger.info(f"🔍 RSS fallback data - Title: '{rss_title[:100]}...', Summary: '{rss_summary[:100]}...'")
                        logger.debug(f"🔍 RSS data lengths - Title: {len(rss_title.strip())} chars, Summary: {len(rss_summary.strip())} chars")
                        
                        # Enhanced RSS fallback logic
                        fallback_content = ""
                        if rss_summary and len(rss_summary.strip()) > 20:  # Lowered from 50 to 20
                            fallback_content = rss_summary
                            logger.info(f"✅ Using RSS summary as fallback ({len(fallback_content)} chars)")
                        elif rss_title and len(rss_title.strip()) > 10:  # Use title if summary is too short
                            fallback_content = rss_title
                            logger.info(f"✅ Using RSS title as fallback ({len(fallback_content)} chars)")
                        elif rss_summary and rss_title:  # Combine both if individually too short
                            fallback_content = f"{rss_title}. {rss_summary}"
                            logger.info(f"✅ Using combined RSS title+summary as fallback ({len(fallback_content)} chars)")
                        else:
                            # Even if both are very short, try to use them
                            if rss_title or rss_summary:
                                fallback_content = f"{rss_title or ''}. {rss_summary or ''}".strip()
                                logger.info(f"✅ Using minimal RSS content as fallback ({len(fallback_content)} chars)")
                        
                        if fallback_content:
                            full_content = self._sanitize_and_validate_content(fallback_content, is_rss_based=True)
                            content_excerpt = full_content[:500]
                            use_rss_fallback = True
                            logger.info(f"✅ RSS fallback successful ({len(full_content)} chars)")
                        else:
                            logger.warning(f"⚠️ RSS fallback insufficient - summary: '{rss_summary[:50]}...', title: '{rss_title[:50]}...'")
                            logger.warning(f"⚠️ Skipping save - no usable content available")
                            return None
                    else:
                        logger.warning(f"⚠️ No RSS fallback available - skipping save")
                        logger.warning(f"⚠️ Skipping save - no RSS data in metadata")
                        return None
            
            # Preserve RSS title if available and current title is corrupted or generic
            title_to_save = result.title
            
            # Check if extracted title is generic/homepage content
            generic_title_indicators = [
                'personalized news', 'top headlines', 'live updates',
                'actus et informations', 'breaking news', 'latest news',
                'homepage', 'home page', 'welcome to',
                # Additional patterns from our analysis
                'msn |', 'journal chrétien -', 'tech space', 'placéco',
                'observateur.info', 'pressafrik.com', 'lobservateur',
                'and more', 'live updates and more', 'news, top headlines',
                'no title found', 'title extraction failed'
            ]
            
            title_is_generic = False
            if result.title:
                lower_title = result.title.lower()
                title_is_generic = any(indicator in lower_title for indicator in generic_title_indicators)
            
            # Use RSS title if extracted title is corrupted, missing, or generic
            if ((result.title in ['No title found', 'Title extraction failed', ''] or title_is_generic or use_rss_fallback) and 
                result.metadata and 'canonical_rss_data' in result.metadata):
                canonical_data = result.metadata['canonical_rss_data']
                if canonical_data.get('title'):
                    title_to_save = canonical_data['title']
                    reason = 'generic' if title_is_generic else 'corrupted' if use_rss_fallback else 'missing'
                    logger.info(f"🔄 Using RSS title (extracted was {reason}): {title_to_save[:50]}...")

            # Initialize trigger sources with current keyword/competitor
            trigger_sources = []
            if keyword_id or competitor_id:
                # Get trigger name for better display
                trigger_name = None
                if keyword_id:
                    # Try to get keyword name from metadata or use a default
                    trigger_name = result.metadata.get('keyword_name') or f"Keyword {keyword_id[:8]}..."
                elif competitor_id:
                    # Try to get competitor name from metadata or use a default
                    trigger_name = result.metadata.get('competitor_name') or f"Competitor {competitor_id[:8]}..."
                
                trigger_sources.append({
                    'trigger_type': 'keyword' if keyword_id else 'competitor',
                    'keyword_id': keyword_id,
                    'competitor_id': competitor_id,
                    'trigger_name': trigger_name,
                    'relevance_score': 1.0,  # Default relevance
                    'detected_at': result.captured_at.astimezone(timezone.utc).isoformat(),
                })
                
                logger.info(f"🔗 Added trigger source: {trigger_sources[-1]}")

            # Debug logging for trigger sources
            logger.info(f"🔗 Sending trigger_sources to Laravel API: {trigger_sources}")
            
            # Debug: Log URL being used for link_to_source
            logger.debug(f"🔗 Setting link_to_source to: {result.url}")
            if not result.url or result.url.strip() == '':
                logger.error(f"❌ CRITICAL: result.url is empty! result.title='{result.title[:50]}...', result.source_name='{result.source_name}'")
            
            data = {
                'summary': self._sanitize_content(title_to_save),  # Use preserved title as summary
                'source': format_source_name(result.source_name, result.source_url),
                'link_to_source': result.url,
                'date_published': format_published_date(result.published_at),
                'date_captured': result.captured_at.astimezone(timezone.utc).isoformat(),
                'title': self._sanitize_content(title_to_save),
                'content_hash': content_hash,  # Use consistent SHA-256 hash for content
                'rss_entry_hash': rss_entry_hash,  # RSS entry hash for linking back to RSS feeds
                'trigger_sources': trigger_sources,  # Track all keywords/competitors that found this content
                'keyword_id': keyword_id,  # Keep for backward compatibility
                'competitor_id': competitor_id,  # Use single ID instead of array
                'raw_html_path': '',  # Not implemented in MVP
                'service_id': service_id,  # Will be set by Laravel from keyword/competitor
                'sentiment': self._extract_sentiment_value(result.sentiment),  # Convert enum to string
                'sentiment_score': sentiment_score,  # Extract from sentiment analysis
                'key_entities': self._sanitize_list(extract_entity_names(result.entities)),
                'topic_tags': self._sanitize_list(extract_topic_names(result.topics)),
                'geographic_focus': self._sanitize_list(extract_location_names(result.metadata.get('geographic_focus', {}))),
                'source_location': self._sanitize_content(extract_source_location(result.metadata.get('source_location_analysis', {}))),
                'language': self._validate_language(result.language),
                'content_type': self._extract_content_type_value(result.content_type),  # Convert enum to string
                'original_content_s3_url': '',  # Not implemented in MVP
                'original_content_excerpt': content_excerpt,
                'full_content': full_content,
                'crawl_metadata': self._sanitize_json_data(result.metadata),
                # Let Laravel set is_processed=false by default so alerts can be triggered
                # 'is_processed': False  # Removed - let Laravel handle this
            }
            
            # Debug: Check language value before sending
            logger.info(f"DEBUG Laravel Client: Original language: '{result.language}' -> Validated language: '{self._validate_language(result.language)}' (length: {len(self._validate_language(result.language))})")
            logger.debug(f"Sending data to API: {data}")
            response = await self._make_request('POST', 'crawler/captured-information/single', data)
            
            # Handle case where response is None
            if response is None:
                logger.error("Failed to save captured information: No response from API")
                return None
            
            # Check for success - Laravel returns {"message": "Data captured successfully", "data": {"id": "...", ...}}
            if response.get('success') or response.get('message') == 'Data captured successfully' or response.get('data'):
                data = response.get('data', {})
                captured_information_id = data.get('id')
                
                if captured_information_id:
                    logger.info(f"Successfully saved captured information: {result.title[:50]}... (ID: {captured_information_id})")
                    
                    # Update the content hash record with the captured_information_id
                    await self._update_content_hash_with_captured_id(content_hash, captured_information_id, result.url)
                    
                    return captured_information_id
                else:
                    logger.warning(f"Saved captured information but no ID returned: {result.title[:50]}...")
                    return "unknown"  # Return a placeholder to indicate success but unknown ID
            else:
                logger.error(f"Failed to save captured information: {response.get('message', 'Unknown error')}")
                return None
                
        except Exception as e:
            logger.error(f"Failed to save captured information: {e}")
            logger.error(f"Exception type: {type(e).__name__}")
            import traceback
            logger.error(f"Traceback: {traceback.format_exc()}")
            return None

    # Keep backward compatibility
    async def save_crawl_result(self, result: CrawlResult) -> Optional[str]:
        """Alias for save_captured_information for backward compatibility"""
        return await self.save_captured_information(result)

    async def _update_content_hash_with_captured_id(self, content_hash: str, captured_information_id: str, url: str = None) -> bool:
        """Update content hash record with captured_information_id after successful content saving"""
        try:
            import hashlib
            
            # Create URL hash for the request
            url_hash = hashlib.sha256(url.encode('utf-8')).hexdigest() if url else None
            
            data = {
                'content_hash': content_hash,
                'captured_information_id': captured_information_id
            }
            
            # Only include url_hash if we have a URL
            if url_hash:
                data['url_hash'] = url_hash
            
            response = await self._make_request('POST', 'duplicate/save-hash', data)
            
            if response.get('success'):
                logger.debug(f"✅ Updated content hash {content_hash[:8]}... with captured_information_id {captured_information_id}")
                
                # Now that content is captured and linked, mark related RSS entries as duplicates
                try:
                    mark_response = await self._make_request('POST', 'rss-entries/mark-duplicates', {
                        'content_hash': content_hash
                    })
                    
                    if mark_response.get('success'):
                        marked_count = mark_response.get('data', {}).get('marked_count', 0)
                        if marked_count > 0:
                            logger.info(f"✅ Marked {marked_count} related RSS entries as duplicates for content hash {content_hash[:8]}...")
                    else:
                        logger.warning(f"⚠️ Failed to mark related RSS entries as duplicates: {mark_response.get('message', 'Unknown error')}")
                except Exception as e:
                    logger.warning(f"⚠️ Error marking related RSS entries as duplicates: {e}")
                
                return True
            else:
                logger.warning(f"⚠️ Failed to update content hash with captured_information_id: {response.get('message', 'Unknown error')}")
                return False
                
        except Exception as e:
            logger.warning(f"⚠️ Error updating content hash with captured_information_id: {e}")
            return False

    async def health_check(self) -> bool:
        """Check if Laravel API is accessible"""
        try:
            response = await self._make_request('GET', 'health')
            return response.get('status') == 'ok'
        except Exception as e:
            logger.error(f"Health check failed: {e}")
            return False
    
    def _extract_sentiment_value(self, sentiment) -> str:
        """Extract sentiment value from various object types"""
        if sentiment is None:
            return "neutral"
        
        # Debug logging
        logger.debug(f"Sentiment type: {type(sentiment)}, value: {sentiment}")
        
        # If it's an enum with value attribute
        if hasattr(sentiment, 'value'):
            return str(sentiment.value)
        
        # If it's a dictionary
        if isinstance(sentiment, dict):
            logger.debug(f"Sentiment dict keys: {list(sentiment.keys())}")
            # Try common keys for sentiment
            for key in ['sentiment_type', 'sentiment', 'type', 'value']:
                if key in sentiment:
                    return str(sentiment[key])
            # If no known key, return the first value
            if sentiment:
                return str(list(sentiment.values())[0])
        
        # If it's a string or other type
        return str(sentiment)
    
    def _extract_content_type_value(self, content_type) -> str:
        """Extract content type value from various object types"""
        if content_type is None:
            return "news_article"
        
        # Debug logging
        logger.debug(f"Content type: {type(content_type)}, value: {content_type}")
        
        # If it's an enum with value attribute
        if hasattr(content_type, 'value'):
            return str(content_type.value)
        
        # If it's a dictionary
        if isinstance(content_type, dict):
            logger.debug(f"Content type dict keys: {list(content_type.keys())}")
            # Try common keys for content type
            for key in ['content_type', 'type', 'value']:
                if key in content_type:
                    return str(content_type[key])
            # If no known key, return the first value
            if content_type:
                return str(list(content_type.values())[0])
        
        # If it's a string or other type
        return str(content_type)
    
    def _serialize_entities(self, entities) -> str:
        """Serialize entities to a string format"""
        if not entities:
            return ""
        
        # If it's already a string, return as is
        if isinstance(entities, str):
            return entities
        
        # If it's a list or array, convert to JSON string
        if isinstance(entities, (list, tuple)):
            import json
            try:
                return json.dumps(entities, ensure_ascii=False)
            except (TypeError, ValueError):
                # If JSON serialization fails, convert to comma-separated string
                return ", ".join(str(item) for item in entities)
        
        # If it's a dict, convert to JSON string
        if isinstance(entities, dict):
            import json
            try:
                return json.dumps(entities, ensure_ascii=False)
            except (TypeError, ValueError):
                return str(entities)
        
        # For any other type, convert to string
        return str(entities)
    
    def _serialize_topics(self, topics) -> str:
        """Serialize topics to a string format"""
        if not topics:
            return ""
        
        # If it's already a string, return as is
        if isinstance(topics, str):
            return topics
        
        # If it's a list or array, convert to JSON string
        if isinstance(topics, (list, tuple)):
            import json
            try:
                return json.dumps(topics, ensure_ascii=False)
            except (TypeError, ValueError):
                # If JSON serialization fails, convert to comma-separated string
                return ", ".join(str(item) for item in topics)
        
        # If it's a dict, convert to JSON string
        if isinstance(topics, dict):
            import json
            try:
                return json.dumps(topics, ensure_ascii=False)
            except (TypeError, ValueError):
                return str(topics)
        
        # For any other type, convert to string
        return str(topics)

    # Continuous Crawler Service Methods
    
    async def get_continuous_crawler_config(self) -> Dict[str, Any]:
        """Get continuous crawler configuration from Laravel"""
        try:
            response = await self._make_request('GET', 'continuous-crawler/config')
            return response.get('data', {})
        except Exception as e:
            logger.error(f"Error getting continuous crawler config: {e}")
            return {}

    async def get_targets_for_crawling(self) -> List[Dict[str, Any]]:
        """Get keywords and competitors ready for crawling"""
        try:
            response = await self._make_request('GET', 'continuous-crawler/targets')
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting targets for crawling: {e}")
            return []

    async def get_specific_keywords(self, keyword_ids: List[str]) -> List[Dict[str, Any]]:
        """Get specific keywords by IDs using standard API resource endpoint"""
        try:
            # Use query parameter for filtering
            ids_param = ','.join(keyword_ids)
            response = await self._make_request('GET', f'keywords?ids={ids_param}')
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting specific keywords: {e}")
            return []

    async def get_specific_competitors(self, competitor_ids: List[str]) -> List[Dict[str, Any]]:
        """Get specific competitors by IDs using standard API resource endpoint"""
        try:
            # Use query parameter for filtering
            ids_param = ','.join(competitor_ids)
            response = await self._make_request('GET', f'competitors?ids={ids_param}')
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting specific competitors: {e}")
            return []




    async def update_target_statuses(self, target_ids: List[int], status: str, next_crawl_at: str = None):
        """Update status of multiple targets"""
        try:
            data = {
                'target_ids': target_ids,
                'status': status
            }
            
            # Add next_crawl_at if provided
            if next_crawl_at:
                data['next_crawl_at'] = next_crawl_at
                
            await self._make_request('POST', 'continuous-crawler/update-statuses', data)
        except Exception as e:
            logger.error(f"Error updating target statuses: {e}")

    async def update_target_after_successful_crawl(self, target_id: int, target_type: str, 
                                                  results_found: int, next_crawl_at: str):
        """Update target after successful crawl with results"""
        try:
            data = {
                'target_id': target_id,
                'target_type': target_type,
                'results_found': results_found,
                'next_crawl_at': next_crawl_at,
                'status': 'completed'
            }
            await self._make_request('POST', 'continuous-crawler/update-successful', data)
        except Exception as e:
            logger.error(f"Error updating target after successful crawl: {e}")

    async def update_target_after_empty_crawl(self, target_id: int, target_type: str, consecutive_failures: int = 0):
        """Update target after successful crawl with no results"""
        try:
            data = {
                'target_id': target_id,
                'target_type': target_type,
                'status': 'completed',
                'consecutive_failures': consecutive_failures
            }
            await self._make_request('POST', 'continuous-crawler/update-empty', data)
        except Exception as e:
            logger.error(f"Error updating target after empty crawl: {e}")

    async def update_target_after_failed_crawl(self, target_id: int, target_type: str, error_message: str):
        """Update target after failed crawl"""
        try:
            # Truncate error message to 1000 characters to match Laravel validation
            truncated_error = error_message[:1000] if len(error_message) > 1000 else error_message
            
            data = {
                'target_id': target_id,
                'target_type': target_type,
                'error_message': truncated_error,
                'status': 'failed'
            }
            await self._make_request('POST', 'continuous-crawler/update-failed', data)
        except Exception as e:
            logger.error(f"Error updating target after failed crawl: {e}")

    async def store_execution_result(self, execution_result: Dict[str, Any]):
        """Store execution result in Laravel"""
        try:
            await self._make_request('POST', 'continuous-crawler/execution-result', execution_result)
        except Exception as e:
            logger.error(f"Error storing execution result: {e}")

    async def send_notification(self, notification_type: str, title: str, message: str, metadata: Dict = None):
        """Send notification to Laravel"""
        try:
            # Truncate message to 1000 characters to match Laravel validation
            truncated_message = message[:1000] if len(message) > 1000 else message
            
            data = {
                'type': notification_type,
                'title': title,
                'message': truncated_message,
                'metadata': metadata or {}
            }
            await self._make_request('POST', 'continuous-crawler/notification', data)
        except Exception as e:
            logger.error(f"Error sending notification: {e}")
    
    def _serialize_metadata(self, metadata) -> str:
        """Serialize metadata to a string format"""
        if not metadata:
            return ""
        
        # If it's already a string, return as is
        if isinstance(metadata, str):
            return metadata
        
        # If it's a dict, convert to JSON string
        if isinstance(metadata, dict):
            import json
            try:
                return json.dumps(metadata, ensure_ascii=False)
            except (TypeError, ValueError):
                return str(metadata)
        
        # If it's a list or array, convert to JSON string
        if isinstance(metadata, (list, tuple)):
            import json
            try:
                return json.dumps(metadata, ensure_ascii=False)
            except (TypeError, ValueError):
                return str(metadata)
        
        # For any other type, convert to string
        return str(metadata)

    def _extract_sentiment_value(self, sentiment) -> str:
        """Extract sentiment value from various object types"""
        if sentiment is None:
            return "neutral"
        
        # Debug logging
        logger.debug(f"Sentiment type: {type(sentiment)}, value: {sentiment}")
        
        # If it's an enum with value attribute
        if hasattr(sentiment, 'value'):
            return str(sentiment.value)
        
        # If it's a dictionary
        if isinstance(sentiment, dict):
            logger.debug(f"Sentiment dict keys: {list(sentiment.keys())}")
            # Try common keys for sentiment
            for key in ['sentiment_type', 'sentiment', 'type', 'value']:
                if key in sentiment:
                    return str(sentiment[key])
            # If no known key, return the first value
            if sentiment:
                return str(list(sentiment.values())[0])
        
        # If it's a string or other type
        return str(sentiment)
    
    def _extract_content_type_value(self, content_type) -> str:
        """Extract content type value from various object types"""
        if content_type is None:
            return "news_article"
        
        # Debug logging
        logger.debug(f"Content type: {type(content_type)}, value: {content_type}")
        
        # If it's an enum with value attribute
        if hasattr(content_type, 'value'):
            return str(content_type.value)
        
        # If it's a dictionary
        if isinstance(content_type, dict):
            logger.debug(f"Content type dict keys: {list(content_type.keys())}")
            # Try common keys for content type
            for key in ['content_type', 'type', 'value']:
                if key in content_type:
                    return str(content_type[key])
            # If no known key, return the first value
            if content_type:
                return str(list(content_type.values())[0])
        
        # If it's a string or other type
        return str(content_type)
    
    def _serialize_entities(self, entities) -> str:
        """Serialize entities to a string format"""
        if not entities:
            return ""
        
        # If it's already a string, return as is
        if isinstance(entities, str):
            return entities
        
        # If it's a list or array, convert to JSON string
        if isinstance(entities, (list, tuple)):
            import json
            try:
                return json.dumps(entities, ensure_ascii=False)
            except (TypeError, ValueError):
                # If JSON serialization fails, convert to comma-separated string
                return ", ".join(str(item) for item in entities)
        
        # If it's a dict, convert to JSON string
        if isinstance(entities, dict):
            import json
            try:
                return json.dumps(entities, ensure_ascii=False)
            except (TypeError, ValueError):
                return str(entities)
        
        # For any other type, convert to string
        return str(entities)
    
    def _serialize_topics(self, topics) -> str:
        """Serialize topics to a string format"""
        if not topics:
            return ""
        
        # If it's already a string, return as is
        if isinstance(topics, str):
            return topics
        
        # If it's a list or array, convert to JSON string
        if isinstance(topics, (list, tuple)):
            import json
            try:
                return json.dumps(topics, ensure_ascii=False)
            except (TypeError, ValueError):
                # If JSON serialization fails, convert to comma-separated string
                return ", ".join(str(item) for item in topics)
        
        # If it's a dict, convert to JSON string
        if isinstance(topics, dict):
            import json
            try:
                return json.dumps(topics, ensure_ascii=False)
            except (TypeError, ValueError):
                return str(topics)
        
        # For any other type, convert to string
        return str(topics)

    # Continuous Crawler Service Methods
    
    async def get_continuous_crawler_config(self) -> Dict[str, Any]:
        """Get continuous crawler configuration from Laravel"""
        try:
            response = await self._make_request('GET', 'continuous-crawler/config')
            return response.get('data', {})
        except Exception as e:
            logger.error(f"Error getting continuous crawler config: {e}")
            return {}

    async def get_targets_for_crawling(self) -> List[Dict[str, Any]]:
        """Get keywords and competitors ready for crawling"""
        try:
            response = await self._make_request('GET', 'continuous-crawler/targets')
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting targets for crawling: {e}")
            return []

    async def get_specific_keywords(self, keyword_ids: List[str]) -> List[Dict[str, Any]]:
        """Get specific keywords by IDs using standard API resource endpoint"""
        try:
            # Use query parameter for filtering
            ids_param = ','.join(keyword_ids)
            response = await self._make_request('GET', f'keywords?ids={ids_param}')
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting specific keywords: {e}")
            return []

    async def get_specific_competitors(self, competitor_ids: List[str]) -> List[Dict[str, Any]]:
        """Get specific competitors by IDs using standard API resource endpoint"""
        try:
            # Use query parameter for filtering
            ids_param = ','.join(competitor_ids)
            response = await self._make_request('GET', f'competitors?ids={ids_param}')
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting specific competitors: {e}")
            return []


    async def get_specific_competitors(self, competitor_ids: List[str]) -> List[Dict[str, Any]]:
        """Get specific competitors by IDs"""
        try:
            data = {'competitor_ids': competitor_ids}
            response = await self._make_request('POST', 'competitors/specific', data)
            return response.get('data', [])
        except Exception as e:
            logger.error(f"Error getting specific competitors: {e}")
            return []


    async def update_target_statuses(self, target_ids: List[int], status: str, next_crawl_at: str = None):
        """Update status of multiple targets"""
        try:
            data = {
                'target_ids': target_ids,
                'status': status
            }
            
            # Add next_crawl_at if provided
            if next_crawl_at:
                data['next_crawl_at'] = next_crawl_at
                
            await self._make_request('POST', 'continuous-crawler/update-statuses', data)
        except Exception as e:
            logger.error(f"Error updating target statuses: {e}")

    async def update_target_after_successful_crawl(self, target_id: int, target_type: str, 
                                                  results_found: int, next_crawl_at: str):
        """Update target after successful crawl with results"""
        try:
            data = {
                'target_id': target_id,
                'target_type': target_type,
                'results_found': results_found,
                'next_crawl_at': next_crawl_at,
                'status': 'completed'
            }
            await self._make_request('POST', 'continuous-crawler/update-successful', data)
        except Exception as e:
            logger.error(f"Error updating target after successful crawl: {e}")

    async def update_target_after_empty_crawl(self, target_id: int, target_type: str, consecutive_failures: int = 0):
        """Update target after successful crawl with no results"""
        try:
            data = {
                'target_id': target_id,
                'target_type': target_type,
                'status': 'completed',
                'consecutive_failures': consecutive_failures
            }
            await self._make_request('POST', 'continuous-crawler/update-empty', data)
        except Exception as e:
            logger.error(f"Error updating target after empty crawl: {e}")

    async def update_target_after_failed_crawl(self, target_id: int, target_type: str, error_message: str):
        """Update target after failed crawl"""
        try:
            # Truncate error message to 1000 characters to match Laravel validation
            truncated_error = error_message[:1000] if len(error_message) > 1000 else error_message
            
            data = {
                'target_id': target_id,
                'target_type': target_type,
                'error_message': truncated_error,
                'status': 'failed'
            }
            await self._make_request('POST', 'continuous-crawler/update-failed', data)
        except Exception as e:
            logger.error(f"Error updating target after failed crawl: {e}")

    async def store_execution_result(self, execution_result: Dict[str, Any]):
        """Store execution result in Laravel"""
        try:
            await self._make_request('POST', 'continuous-crawler/execution-result', execution_result)
        except Exception as e:
            logger.error(f"Error storing execution result: {e}")

    async def send_notification(self, notification_type: str, title: str, message: str, metadata: Dict = None):
        """Send notification to Laravel"""
        try:
            # Truncate message to 1000 characters to match Laravel validation
            truncated_message = message[:1000] if len(message) > 1000 else message
            
            data = {
                'type': notification_type,
                'title': title,
                'message': truncated_message,
                'metadata': metadata or {}
            }
            await self._make_request('POST', 'continuous-crawler/notification', data)
        except Exception as e:
            logger.error(f"Error sending notification: {e}")


    # Job Management Methods
    
    async def create_crawler_job(self, job_id: str, keywords: List[Dict], competitors: List[Dict], metadata: Dict = None) -> bool:
        """Create a new crawler job in Laravel"""
        try:
            data = {
                "job_id": job_id,
                "keywords": keywords,
                "competitors": competitors,
                "metadata": metadata or {}
            }
            response = await self._make_request("POST", "crawler-jobs", data)
            return response.get("status") == "success"
        except Exception as e:
            logger.error(f"Error creating crawler job: {e}")
            return False

    async def get_crawler_job(self, job_id: str) -> Optional[Dict[str, Any]]:
        """Get crawler job from Laravel"""
        try:
            response = await self._make_request("GET", f"crawler-jobs/{job_id}")
            if response.get("status") == "success":
                return response.get("data")
            return None
        except Exception as e:
            logger.error(f"Error getting crawler job: {e}")
            return None

    async def update_crawler_job_progress(self, job_id: str, progress: Dict[str, Any]) -> bool:
        """Update crawler job progress in Laravel"""
        try:
            data = {"progress": progress}
            response = await self._make_request("PUT", f"crawler-jobs/{job_id}/progress", data)
            return response.get("status") == "success"
        except Exception as e:
            logger.error(f"Error updating job progress: {e}")
            return False

    async def mark_crawler_job_as_started(self, job_id: str) -> bool:
        """Mark crawler job as started in Laravel"""
        try:
            response = await self._make_request("PUT", f"crawler-jobs/{job_id}/start")
            return response.get("status") == "success"
        except Exception as e:
            logger.error(f"Error marking job as started: {e}")
            return False

    async def mark_crawler_job_as_completed(self, job_id: str) -> bool:
        """Mark crawler job as completed in Laravel"""
        try:
            response = await self._make_request("PUT", f"crawler-jobs/{job_id}/complete")
            return response.get("status") == "success"
        except Exception as e:
            logger.error(f"Error marking job as completed: {e}")
            return False

    async def mark_crawler_job_as_failed(self, job_id: str, error_message: str = None) -> bool:
        """Mark crawler job as failed in Laravel"""
        try:
            data = {"error_message": error_message} if error_message else {}
            response = await self._make_request("PUT", f"crawler-jobs/{job_id}/fail", data)
            return response.get("status") == "success"
        except Exception as e:
            logger.error(f"Error marking job as failed: {e}")
            return False

    async def mark_crawler_job_as_cancelled(self, job_id: str) -> bool:
        """Mark crawler job as cancelled in Laravel"""
        try:
            response = await self._make_request("PUT", f"crawler-jobs/{job_id}/cancel")
            return response.get("status") == "success"
        except Exception as e:
            logger.error(f"Error marking job as cancelled: {e}")
            return False

    async def get_crawler_jobs(self, filters: Dict = None) -> List[Dict[str, Any]]:
        """Get all crawler jobs from Laravel"""
        try:
            response = await self._make_request("GET", "crawler-jobs", filters or {})
            if response.get("status") == "success":
                return response.get("data", [])
            return []
        except Exception as e:
            logger.error(f"Error getting crawler jobs: {e}")
            return []

    async def get_crawler_job_stats(self) -> Dict[str, int]:
        """Get crawler job statistics from Laravel"""
        try:
            response = await self._make_request("GET", "crawler-jobs/stats")
            if response.get("status") == "success":
                return response.get("data", {})
            return {
                "total": 0,
                "active": 0,
                "completed": 0,
                "failed": 0,
                "cancelled": 0
            }
        except Exception as e:
            logger.error(f"Error getting job stats: {e}")
            return {
                "total": 0,
                "active": 0,
                "completed": 0,
                "failed": 0,
                "cancelled": 0
            }

            return {
                "total": 0,
                "active": 0,
                "completed": 0,
                "failed": 0,
                "cancelled": 0
            }

    async def send_crawl_results(self, results: List[Dict], source_type: str, source_id: str) -> bool:
        """Send crawl results to the Laravel API"""
        try:
            if not results:
                logger.info(f"📤 No results to send for {source_type} {source_id}")
                return True
            
            logger.info(f"📤 Sending {len(results)} results to API for {source_type} {source_id}")
            
            # Prepare the data for the API
            data = {
                'source_type': source_type,
                'source_id': source_id,
                'results': results,
                'timestamp': datetime.now(timezone.utc).isoformat()
            }
            
            # Send to the API
            response = await self._make_request('POST', 'crawl-results', data)
            
            if response.get('status') == 'success':
                logger.info(f"✅ Successfully sent {len(results)} results to API")
                return True
            else:
                logger.error(f"❌ Failed to send results to API: {response.get('message', 'Unknown error')}")
                return False
                
        except Exception as e:
            logger.error(f"❌ Error sending results to API for {source_type} {source_id}: {e}")
            return False
    # RSS Feed Entry Management Methods
    async def store_rss_entries_batch(self, feed_source: str, feed_query: str, feed_language: str, 
                                     feed_country: str, entries: List[Dict], keyword_id: str = None, 
                                     competitor_id: str = None, trigger_type: str = None) -> Dict[str, Any]:
        """
        Store RSS feed entries with duplicate detection
        
        Args:
            feed_source: Source identifier (e.g., 'google_news_rss')
            feed_query: Search query used
            feed_language: Language code (e.g., 'fr')
            feed_country: Country code (e.g., 'CM')
            entries: List of RSS entries to store
            keyword_id: Optional UUID of the keyword that triggered this RSS collection
            competitor_id: Optional UUID of the competitor that triggered this RSS collection
            trigger_type: Type of trigger ('keyword' or 'competitor')
            
        Returns:
            Dict with results: new_entries, duplicate_entries, updated_entries, errors
        """
        try:
            if not entries:
                logger.info(f"📤 No RSS entries to store for {feed_source} query '{feed_query}'")
                return {
                    'new_entries': [],
                    'duplicate_entries': [],
                    'updated_entries': [],
                    'errors': []
                }
            
            logger.info(f"📤 Storing {len(entries)} RSS entries for {feed_source} query '{feed_query}'")
            
            data = {
                'feed_source': feed_source,
                'feed_query': feed_query,
                'feed_language': feed_language,
                'feed_country': feed_country,
                'entries': entries
            }
            
            # Add keyword/competitor context if provided
            if keyword_id:
                data['keyword_id'] = keyword_id
            if competitor_id:
                data['competitor_id'] = competitor_id
            if trigger_type:
                data['trigger_type'] = trigger_type
            
            response = await self._make_request('POST', 'rss-entries/store-batch', data)
            
            if response and response.get('success'):
                result_data = response.get('data', {})
                summary = response.get('summary', {})
                
                logger.info(f"✅ RSS entries stored successfully:")
                logger.info(f"   New: {summary.get('new_entries_count', 0)}")
                logger.info(f"   Duplicates: {summary.get('duplicate_entries_count', 0)}")
                logger.info(f"   Updated: {summary.get('updated_entries_count', 0)}")
                logger.info(f"   Errors: {summary.get('errors_count', 0)}")
                
                return result_data
            else:
                logger.error(f"❌ Failed to store RSS entries: {response.get('message', 'Unknown error')}")
                return {
                    'new_entries': [],
                    'duplicate_entries': [],
                    'updated_entries': [],
                    'errors': [{'error': response.get('message', 'Unknown error')}]
                }
                
        except Exception as e:
            logger.error(f"❌ Error storing RSS entries batch: {e}")
            return {
                'new_entries': [],
                'duplicate_entries': [],
                'updated_entries': [],
                'errors': [{'error': str(e)}]
            }

    async def get_pending_rss_entries(self, feed_source: str = None, feed_query: str = None, 
                                     feed_language: str = None, feed_country: str = None, 
                                     limit: int = 50, include_failed: bool = False) -> List[Dict]:
        """
        Get RSS entries that are ready for processing (pending status)
        
        Args:
            feed_source: Optional filter by feed source
            feed_query: Optional filter by feed query
            feed_language: Optional filter by language
            feed_country: Optional filter by country
            limit: Maximum number of entries to return
            include_failed: Whether to include failed entries for retry
            
        Returns:
            List of pending RSS entries ready for crawling
        """
        try:
            params = {
                'limit': limit,
                'include_failed': '1' if include_failed else '0'
            }
            
            if feed_source:
                params['feed_source'] = feed_source
            if feed_query:
                params['feed_query'] = feed_query
            if feed_language:
                params['feed_language'] = feed_language
            if feed_country:
                params['feed_country'] = feed_country
            
            # Build query string for GET request
            query_string = '&'.join([f"{k}={v}" for k, v in params.items() if v is not None])
            endpoint = f'rss-entries/pending?{query_string}' if query_string else 'rss-entries/pending'
            response = await self._make_request('GET', endpoint)
            
            if response and response.get('success'):
                entries = response.get('data', [])
                logger.info(f"✅ Retrieved {len(entries)} pending RSS entries")
                return entries
            else:
                logger.error(f"❌ Failed to get pending RSS entries: {response.get('message', 'Unknown error')}")
                return []
                
        except Exception as e:
            logger.error(f"❌ Error getting pending RSS entries: {e}")
            return []

    async def update_rss_entry_status(self, updates: List[Dict]) -> Dict[str, Any]:
        """
        Update processing status for multiple RSS entries
        
        Args:
            updates: List of update dicts with keys:
                - id: RSS entry ID
                - status: New status ('processing', 'completed', 'failed', etc.)
                - resolved_url: Optional resolved URL
                - captured_information_id: Optional FK to captured_information
                - error_message: Optional error message for failed entries
                - quality_score: Optional quality score
                - processing_metadata: Optional additional metadata
        
        Returns:
            Dict with updated entries and errors
        """
        try:
            if not updates:
                logger.info("📤 No RSS entry status updates to send")
                return {'updated': [], 'errors': []}
            
            # Laravel API has a limit of 100 items per request
            MAX_BATCH_SIZE = 100
            all_updated = []
            all_errors = []
            
            # Process updates in chunks of 100
            for i in range(0, len(updates), MAX_BATCH_SIZE):
                chunk = updates[i:i + MAX_BATCH_SIZE]
                chunk_num = (i // MAX_BATCH_SIZE) + 1
                total_chunks = (len(updates) + MAX_BATCH_SIZE - 1) // MAX_BATCH_SIZE
                
                logger.info(f"📤 Updating RSS entry status - chunk {chunk_num}/{total_chunks} ({len(chunk)} entries)")
                
                # Debug: Log the data being sent for this chunk
                logger.debug(f"🔍 Sending RSS status update chunk {chunk_num}: {chunk}")
                
                data = {'updates': chunk}
                response = await self._make_request('POST', 'rss-entries/update-status', data)
                
                if response and response.get('success'):
                    result_data = response.get('data', {})
                    summary = response.get('summary', {})
                    
                    # Accumulate results from this chunk
                    all_updated.extend(result_data.get('updated', []))
                    all_errors.extend(result_data.get('errors', []))
                    
                    logger.debug(f"✅ Chunk {chunk_num} completed: {summary.get('updated_count', 0)} updated")
                else:
                    error_msg = response.get('message', 'Unknown error') if response else 'No response'
                    logger.error(f"❌ Failed to update RSS entry statuses chunk {chunk_num}: {error_msg}")
                    all_errors.append({'error': f"Chunk {chunk_num}: {error_msg}"})
            
            # Return combined results from all chunks
            total_summary = {
                'updated_count': len(all_updated),
                'errors_count': len(all_errors),
                'chunks_processed': total_chunks
            }
            
            logger.info(f"✅ RSS entry statuses updated:")
            logger.info(f"   Updated: {total_summary['updated_count']}")
            logger.info(f"   Errors: {total_summary['errors_count']}")
            logger.info(f"   Chunks processed: {total_chunks}")
            
            return {
                'updated': all_updated,
                'errors': all_errors,
                'summary': total_summary
            }
                
        except Exception as e:
            logger.error(f"❌ Error updating RSS entry statuses: {e}")
            return {'updated': [], 'errors': [{'error': str(e)}]}

    async def update_rss_entries_by_url(self, updates: List[Dict]) -> Dict[str, Any]:
        """
        Update RSS entry status by URL matching (for crawler integration)
        
        Args:
            updates: List of update dicts with keys:
                - url: Original or resolved URL to match
                - query_context: Feed query for context matching
                - status: New status ('processing', 'completed', 'failed', etc.)
                - resolved_url: Optional resolved URL
                - captured_information_id: Optional FK to captured_information
                - error_message: Optional error message for failed entries
                - quality_score: Optional quality score
                - processing_metadata: Optional additional metadata
        
        Returns:
            Dict with updated entries, not found entries, and errors
        """
        try:
            if not updates:
                logger.info("📤 No RSS entry URL updates to send")
                return {'updated': [], 'not_found': [], 'errors': []}
            
            # Laravel API has a limit of 100 items per request
            MAX_BATCH_SIZE = 100
            all_updated = []
            all_not_found = []
            all_errors = []
            
            # Process updates in chunks of 100
            for i in range(0, len(updates), MAX_BATCH_SIZE):
                chunk = updates[i:i + MAX_BATCH_SIZE]
                chunk_num = (i // MAX_BATCH_SIZE) + 1
                total_chunks = (len(updates) + MAX_BATCH_SIZE - 1) // MAX_BATCH_SIZE
                
                logger.info(f"📤 Updating RSS entry status by URL - chunk {chunk_num}/{total_chunks} ({len(chunk)} entries)")
                
                data = {'updates': chunk}
                response = await self._make_request('POST', 'rss-entries/update-by-url', data)
                
                if response and response.get('success'):
                    result_data = response.get('data', {})
                    summary = response.get('summary', {})
                    
                    # Accumulate results from this chunk
                    all_updated.extend(result_data.get('updated', []))
                    all_not_found.extend(result_data.get('not_found', []))
                    all_errors.extend(result_data.get('errors', []))
                    
                    logger.debug(f"✅ Chunk {chunk_num} completed: {summary.get('updated_count', 0)} updated, {summary.get('not_found_count', 0)} not found")
                else:
                    error_msg = response.get('message', 'Unknown error') if response else 'No response'
                    logger.error(f"❌ Failed to update RSS entries chunk {chunk_num}: {error_msg}")
                    all_errors.append({'error': f"Chunk {chunk_num}: {error_msg}"})
            
            # Return combined results from all chunks
            total_summary = {
                'updated_count': len(all_updated),
                'not_found_count': len(all_not_found),
                'errors_count': len(all_errors),
                'chunks_processed': total_chunks
            }
            
            logger.info(f"✅ RSS entry URL-based updates completed:")
            logger.info(f"   Updated: {total_summary['updated_count']}")
            logger.info(f"   Not found: {total_summary['not_found_count']}")
            logger.info(f"   Errors: {total_summary['errors_count']}")
            logger.info(f"   Chunks processed: {total_chunks}")
            
            return {
                'updated': all_updated,
                'not_found': all_not_found,
                'errors': all_errors,
                'summary': total_summary
            }
                
        except Exception as e:
            logger.error(f"❌ Error updating RSS entries by URL: {e}")
            return {'updated': [], 'not_found': [], 'errors': [{'error': str(e)}]}

    async def check_rss_duplicates(self, entries: List[Dict]) -> List[Dict]:
        """
        Check if RSS entries are duplicates before processing
        
        Args:
            entries: List of RSS entries to check with keys:
                - entry_title: Title of the entry
                - entry_summary: Optional summary
                - entry_source: Optional source name
                - entry_url: URL of the entry
        
        Returns:
            List of entries with duplicate status information
        """
        try:
            if not entries:
                logger.info("📤 No RSS entries to check for duplicates")
                return []
            
            logger.info(f"📤 Checking {len(entries)} RSS entries for duplicates")
            
            data = {'entries': entries}
            response = await self._make_request('POST', 'rss-entries/check-duplicates', data)
            
            if response and response.get('success'):
                results = response.get('data', [])
                summary = response.get('summary', {})
                
                logger.info(f"✅ Duplicate check completed:")
                logger.info(f"   Total: {summary.get('total_entries', 0)}")
                logger.info(f"   New: {summary.get('new_entries', 0)}")
                logger.info(f"   Duplicates: {summary.get('duplicate_entries', 0)}")
                logger.info(f"   Duplicate rate: {summary.get('duplicate_rate', 0)}%")
                
                return results
            else:
                logger.error(f"❌ Failed to check RSS duplicates: {response.get('message', 'Unknown error')}")
                return []
                
        except Exception as e:
            logger.error(f"❌ Error checking RSS duplicates: {e}")
            return []

    async def get_rss_stats(self, feed_source: str = None, feed_query: str = None, 
                           feed_language: str = None, feed_country: str = None, 
                           days: int = 30) -> Dict[str, Any]:
        """
        Get RSS processing statistics
        
        Args:
            feed_source: Optional filter by feed source
            feed_query: Optional filter by feed query
            feed_language: Optional filter by language
            feed_country: Optional filter by country
            days: Number of days to look back for statistics
        
        Returns:
            Dict with processing statistics
        """
        try:
            params = {'days': days}
            
            if feed_source:
                params['feed_source'] = feed_source
            if feed_query:
                params['feed_query'] = feed_query
            if feed_language:
                params['feed_language'] = feed_language
            if feed_country:
                params['feed_country'] = feed_country
            
            # Build query string for GET request
            query_string = '&'.join([f"{k}={v}" for k, v in params.items() if v is not None])
            endpoint = f'rss-entries/stats?{query_string}' if query_string else 'rss-entries/stats'
            response = await self._make_request('GET', endpoint)
            
            if response and response.get('success'):
                stats = response.get('data', {})
                logger.info(f"✅ Retrieved RSS processing statistics")
                return stats
            else:
                logger.error(f"❌ Failed to get RSS stats: {response.get('message', 'Unknown error')}")
                return {}
                
        except Exception as e:
            logger.error(f"❌ Error getting RSS stats: {e}")
            return {}

    async def get_rss_processing_stats(self) -> Dict[str, Any]:
        """
        Get RSS processing statistics for continuous crawler service
        
        Returns:
            Dict with RSS processing statistics including counts by status
        """
        try:
            # Use the existing stats endpoint
            response = await self._make_request('GET', 'rss-entries/stats')
            
            if response and response.get('success'):
                stats = response.get('data', {})
                by_status = stats.get('by_status', {})
                logger.info(f"✅ Retrieved RSS processing statistics for continuous crawler")
                
                # Transform the stats to match what we need (extract from by_status)
                return {
                    'pending_count': by_status.get('pending', 0),
                    'failed_count': by_status.get('failed', 0),
                    'processing_count': by_status.get('processing', 0),
                    'completed_count': by_status.get('completed', 0),
                    'duplicate_count': by_status.get('duplicate', 0),
                    'total_count': stats.get('total_entries', 0)
                }
            else:
                logger.error(f"❌ Failed to get RSS processing stats: {response.get('message', 'Unknown error')}")
                # Return default stats structure
                return {
                    'pending_count': 0,
                    'failed_count': 0,
                    'processing_count': 0,
                    'completed_count': 0,
                    'duplicate_count': 0,
                    'total_count': 0
                }
                
        except Exception as e:
            logger.error(f"❌ Error getting RSS processing stats: {e}")
            # Return default stats structure
            return {
                'pending_count': 0,
                'failed_count': 0,
                'processing_count': 0,
                'completed_count': 0,
                'total_count': 0
            }

    def _clean_rss_summary(self, raw_summary: str) -> str:
        """
        Clean RSS summary field that may contain HTML with URLs
        
        Google News RSS summary format:
        <a href="...">Title</a>&nbsp;&nbsp;<font color="#6f6f6f">Source</font>
        
        We want to extract just the title part or return empty if it's just HTML
        """
        try:
            if not raw_summary:
                return ''
            
            # Remove HTML tags and decode entities
            import re
            import html
            
            # First, try to extract text from HTML
            # Remove <a> tags but keep the text content
            clean_text = re.sub(r'<a[^>]*>(.*?)</a>', r'\1', raw_summary)
            
            # Remove <font> tags and their content (source info)
            clean_text = re.sub(r'<font[^>]*>.*?</font>', '', clean_text)
            
            # Remove any remaining HTML tags
            clean_text = re.sub(r'<[^>]+>', '', clean_text)
            
            # Decode HTML entities and clean up whitespace
            clean_text = html.unescape(clean_text)
            clean_text = re.sub(r'\s+', ' ', clean_text)  # Multiple spaces to single
            clean_text = clean_text.replace('&nbsp;', ' ')  # Non-breaking spaces
            clean_text = clean_text.strip()
            
            # If the cleaned text is just the title (which we already have), return empty
            # This avoids duplication between title and summary
            if len(clean_text) < 20:  # Very short summaries are likely just titles
                return ''
            
            # Note: We can't check against title here since entry_data isn't passed to this method
            # The title check will be handled in the calling method if needed
            
            # If it contains URLs, it's not a real summary
            if 'http' in clean_text or 'www.' in clean_text:
                return ''
            
            return clean_text
            
        except Exception as e:
            logger.warning(f"Error cleaning RSS summary: {e}")
            return ''

    def _sanitize_content(self, content: str) -> str:
        """
        Sanitize content to remove null bytes and other problematic characters 
        that cause PostgreSQL issues.
        
        Args:
            content: Raw content string
            
        Returns:
            Sanitized content safe for database storage
        """
        if not content:
            return ''
        
        try:
            # Remove null bytes and other control characters that cause PostgreSQL issues
            sanitized = content.replace('\x00', '')  # Remove null bytes
            sanitized = sanitized.replace('\u0000', '')  # Remove Unicode null
            
            # Remove other problematic control characters
            import re
            # Remove control characters except newlines, tabs, and carriage returns
            sanitized = re.sub(r'[\x01-\x08\x0B\x0C\x0E-\x1F\x7F]', '', sanitized)
            
            # Remove Unicode control characters that cause issues
            sanitized = re.sub(r'[\u0001-\u0008\u000B\u000C\u000E-\u001F\u007F-\u009F]', '', sanitized)
            
            # Clean up excessive whitespace
            sanitized = re.sub(r'\s+', ' ', sanitized)
            sanitized = sanitized.strip()
            
            # Ensure content is valid UTF-8
            sanitized = sanitized.encode('utf-8', errors='ignore').decode('utf-8')
            
            return sanitized
            
        except Exception as e:
            logger.warning(f"Error sanitizing content: {e}")
            # Return a safe fallback
            return str(content).encode('ascii', errors='ignore').decode('ascii') if content else ''

    def _sanitize_json_data(self, data) -> dict:
        """
        Recursively sanitize JSON data to remove null bytes and problematic Unicode characters
        that cause PostgreSQL issues.
        
        Args:
            data: JSON-serializable data (dict, list, str, etc.)
            
        Returns:
            Sanitized data safe for JSON serialization and database storage
        """
        if data is None:
            return {}
        
        try:
            import json
            import re
            
            def sanitize_recursive(obj):
                if isinstance(obj, dict):
                    return {key: sanitize_recursive(value) for key, value in obj.items() if key and value is not None}
                elif isinstance(obj, list):
                    return [sanitize_recursive(item) for item in obj if item is not None]
                elif isinstance(obj, str):
                    # Remove null bytes and problematic Unicode characters
                    sanitized = obj.replace('\x00', '').replace('\u0000', '')
                    # Remove other control characters that cause PostgreSQL issues
                    sanitized = re.sub(r'[\x01-\x08\x0B\x0C\x0E-\x1F\x7F]', '', sanitized)
                    sanitized = re.sub(r'[\u0001-\u0008\u000B\u000C\u000E-\u001F\u007F-\u009F]', '', sanitized)
                    # Ensure valid UTF-8
                    return sanitized.encode('utf-8', errors='ignore').decode('utf-8')
                else:
                    return obj
            
            sanitized_data = sanitize_recursive(data)
            
            # Test JSON serialization to ensure it's valid
            json.dumps(sanitized_data, ensure_ascii=False)
            
            return sanitized_data
            
        except Exception as e:
            logger.warning(f"Error sanitizing JSON data: {e}")
            # Return safe fallback
            return {}

    def _generate_rss_entry_hash(self, result) -> str:
        """
        Generate RSS entry hash using the SAME algorithm as Laravel RssFeedEntry::generateContentHash()
        This uses the ORIGINAL RSS metadata, not the crawled content.
        
        Laravel algorithm: hash('sha256', trim(title + '|' + summary + '|' + source))
        
        Args:
            result: CrawlResult object with original_rss_data in metadata
            
        Returns:
            SHA256 hash matching RSS entry content_hash format
        """
        try:
            # Try to get canonical RSS data from metadata first (preferred)
            if result.metadata and 'canonical_rss_data' in result.metadata:
                canonical_data = result.metadata['canonical_rss_data']
                logger.debug(f"🔗 Using stored canonical RSS data for hash generation")
            elif result.metadata and 'original_rss_data' in result.metadata:
                rss_data = result.metadata['original_rss_data']
                # Process original RSS data to get canonical form
                canonical_data = self._get_canonical_rss_data(rss_data)
                logger.debug(f"🔗 Processing original RSS data to canonical form")
            else:
                canonical_data = None
            
            if canonical_data:
                # Generate hash using canonical data (no additional processing)
                content_hash = self._generate_rss_entry_hash_from_rss_data(
                    canonical_data['title'],
                    canonical_data['summary'],
                    canonical_data['source']
                )
                
                logger.debug(f"🔗 Generated RSS entry hash from canonical data: {content_hash[:8]}...")
                return content_hash
            else:
                # Fallback: Use CrawlResult data (less accurate for linking)
                title = self._sanitize_content(result.title) if result.title else ''
                summary = ''  # CrawlResult doesn't have RSS summary
                source = format_source_name(result.source_name, result.source_url) if result.source_name else ''
                
                content_hash = self._generate_rss_entry_hash_from_rss_data(title, summary, source)
                logger.warning(f"⚠️ Using fallback data for RSS hash generation: {content_hash[:8]}...")
                return content_hash
            
        except Exception as e:
            logger.warning(f"Error generating RSS entry hash: {e}")
            return ''

    def _generate_rss_entry_hash_from_rss_data(self, title: str, summary: str, source: str) -> str:
        """
        Generate RSS entry hash from RSS metadata using Laravel's exact algorithm
        This is used when storing RSS entries to ensure consistent hashing
        """
        try:
            # Sanitize inputs
            title = self._sanitize_content(title) if title else ''
            summary = self._sanitize_content(summary) if summary else ''
            source = self._sanitize_content(source) if source else ''
            
            # Use Laravel's exact algorithm: trim(title + '|' + summary + '|' + source)
            content = f"{title}|{summary}|{source}".strip()
            
            import hashlib
            rss_hash = hashlib.sha256(content.encode('utf-8')).hexdigest()
            
            logger.debug(f"🔗 Generated RSS entry hash from RSS data: {rss_hash[:8]}... from '{content[:50]}...'")
            return rss_hash
            
        except Exception as e:
            logger.warning(f"Error generating RSS entry hash from RSS data: {e}")
            return ''

    def _generate_url_hash(self, url: str) -> str:
        """
        Generate URL hash using Laravel's exact algorithm
        """
        try:
            url = url.strip() if url else ''
            import hashlib
            return hashlib.sha256(url.encode('utf-8')).hexdigest()
        except Exception as e:
            logger.warning(f"Error generating URL hash: {e}")
            return ''

    def _sanitize_and_validate_content(self, content: str, is_rss_based: bool = False) -> str:
        """
        Enhanced content sanitization with validation to prevent corrupted data.
        
        Args:
            content: Raw content string
            is_rss_based: Whether this content is from RSS fallback (more lenient validation)
            
        Returns:
            Clean, validated content safe for database storage and UI display
        """
        if not content:
            return ''
        
        try:
            # First apply standard sanitization
            sanitized = self._sanitize_content(content)
            
            # Additional validation checks
            if len(sanitized.strip()) < 10:
                logger.warning("⚠️ Content too short after sanitization")
                return ''
            
            # Enhanced corruption detection
            import re
            
            # Check for excessive special characters (indicates corruption)
            special_char_ratio = len(re.findall(r'[^\w\s\-.,!?;:()\[\]{}"\']', sanitized)) / len(sanitized)
            if special_char_ratio > 0.2:  # Lowered threshold - more than 20% special characters
                logger.warning(f"⚠️ Content appears corrupted (special char ratio: {special_char_ratio:.2%})")
                return ''
            
            # Check for binary/encoded content patterns (more aggressive)
            binary_patterns = [
                r'[^\x20-\x7E\s]{5,}',  # 5+ consecutive non-printable chars
                r'\\x[0-9a-fA-F]{2}',   # Hex escape sequences
                r'\\u[0-9a-fA-F]{4}',   # Unicode escape sequences
                r'[À-ÿ]{10,}',          # Excessive accented characters (corruption)
                r'[^\w\s.,!?;:()\[\]{}"\'-]{3,}',  # 3+ consecutive special chars
            ]
            
            for pattern in binary_patterns:
                if re.search(pattern, sanitized):
                    logger.warning(f"⚠️ Content contains binary/encoded patterns: {pattern}")
                    return ''
            
            # Check for excessive repetition (another corruption indicator)
            words = sanitized.split()
            if len(words) > 10:
                unique_words = set(words)
                word_diversity = len(unique_words) / len(words)
                if word_diversity < 0.3:  # Less than 30% unique words
                    logger.warning(f"⚠️ Content appears corrupted (word diversity: {word_diversity:.2%})")
                    return ''
            
            # Check for binary/encoded content patterns
            if re.search(r'\\[xu][0-9a-fA-F]{2,4}', sanitized):  # Unicode escape sequences
                logger.warning("⚠️ Content contains unicode escape sequences - possible corruption")
                return ''
            
            # Check for homepage/generic content patterns
            homepage_indicators = [
                'personalized news', 'top headlines', 'live updates',
                'actus et informations', 'breaking news', 'latest news',
                'use precise geolocation data', 'actively scan device',
                'cookie', 'privacy policy', 'terms of service',
                'subscribe', 'sign up', 'login', 'register'
            ]
            
            lower_content = sanitized.lower()
            homepage_matches = sum(1 for indicator in homepage_indicators if indicator in lower_content)
            
            if homepage_matches >= 2:  # Multiple homepage indicators
                logger.warning(f"⚠️ Content appears to be homepage/generic content ({homepage_matches} indicators)")
                return ''
            
            # Check for very short content that's likely not an article
            # Use different thresholds based on content source
            min_length = 50 if is_rss_based else 200
            if len(sanitized.strip()) < min_length:
                logger.warning(f"⚠️ Content too short for article ({len(sanitized.strip())} chars, min: {min_length})")
                return ''
            
            return sanitized
            
        except Exception as e:
            logger.warning(f"Error in enhanced content validation: {e}")
            # Fallback to basic sanitization
            return self._sanitize_content(content)

    def _sanitize_list(self, items: list) -> list:
        """
        Sanitize a list of strings to remove problematic characters.
        
        Args:
            items: List of strings to sanitize
            
        Returns:
            List of sanitized strings
        """
        if not items:
            return []
        
        try:
            sanitized_items = []
            for item in items:
                if isinstance(item, str):
                    sanitized_item = self._sanitize_content(item)
                    if sanitized_item:  # Only include non-empty items
                        sanitized_items.append(sanitized_item)
                elif item:  # Non-string but truthy
                    sanitized_items.append(str(item))
            
            return sanitized_items
            
        except Exception as e:
            logger.warning(f"Error sanitizing list: {e}")
            return []

    # RSS Feed Entry Management Methods
    async def store_rss_entries_batch(self, feed_source: str, feed_query: str, feed_language: str, 
                                     feed_country: str, entries: List[Dict], keyword_id: str = None, 
                                     competitor_id: str = None, trigger_type: str = None) -> Dict[str, Any]:
        """
        Store RSS feed entries with duplicate detection
        
        Args:
            feed_source: Source identifier (e.g., 'google_news_rss')
            feed_query: Search query used
            feed_language: Language code (e.g., 'fr')
            feed_country: Country code (e.g., 'CM')
            entries: List of RSS entries to store
            keyword_id: Optional UUID of the keyword that triggered this RSS collection
            competitor_id: Optional UUID of the competitor that triggered this RSS collection
            trigger_type: Type of trigger ('keyword' or 'competitor')
            
        Returns:
            Dict with results: new_entries, duplicate_entries, updated_entries, errors
        """
        try:
            if not entries:
                logger.info(f"📤 No RSS entries to store for {feed_source} query '{feed_query}'")
                return {
                    'new_entries': [],
                    'duplicate_entries': [],
                    'updated_entries': [],
                    'errors': []
                }
            
            logger.info(f"📤 Storing {len(entries)} RSS entries for {feed_source} query '{feed_query}'")
            
            data = {
                'feed_source': feed_source,
                'feed_query': feed_query,
                'feed_language': feed_language,
                'feed_country': feed_country,
                'entries': entries
            }
            
            # Add keyword/competitor context if provided
            if keyword_id:
                data['keyword_id'] = keyword_id
            if competitor_id:
                data['competitor_id'] = competitor_id
            if trigger_type:
                data['trigger_type'] = trigger_type
            
            response = await self._make_request('POST', 'rss-entries/store-batch', data)
            
            if response and response.get('success'):
                result_data = response.get('data', {})
                summary = response.get('summary', {})
                
                logger.info(f"✅ RSS entries stored successfully:")
                logger.info(f"   New: {summary.get('new_entries_count', 0)}")
                logger.info(f"   Duplicates: {summary.get('duplicate_entries_count', 0)}")
                logger.info(f"   Updated: {summary.get('updated_entries_count', 0)}")
                logger.info(f"   Errors: {summary.get('errors_count', 0)}")
                
                return result_data
            else:
                logger.error(f"❌ Failed to store RSS entries: {response.get('message', 'Unknown error')}")
                return {
                    'new_entries': [],
                    'duplicate_entries': [],
                    'updated_entries': [],
                    'errors': [{'error': response.get('message', 'Unknown error')}]
                }
                
        except Exception as e:
            logger.error(f"❌ Error storing RSS entries batch: {e}")
            return {
                'new_entries': [],
                'duplicate_entries': [],
                'updated_entries': [],
                'errors': [{'error': str(e)}]
            }

    async def get_pending_rss_entries(self, feed_source: str = None, feed_query: str = None, 
                                     feed_language: str = None, feed_country: str = None, 
                                     limit: int = 50, include_failed: bool = False) -> List[Dict]:
        """
        Get RSS entries that are ready for processing (pending status)
        
        Args:
            feed_source: Optional filter by feed source
            feed_query: Optional filter by feed query
            feed_language: Optional filter by language
            feed_country: Optional filter by country
            limit: Maximum number of entries to return
            include_failed: Whether to include failed entries for retry
            
        Returns:
            List of pending RSS entries ready for crawling
        """
        try:
            params = {
                'limit': limit,
                'include_failed': '1' if include_failed else '0'
            }
            
            if feed_source:
                params['feed_source'] = feed_source
            if feed_query:
                params['feed_query'] = feed_query
            if feed_language:
                params['feed_language'] = feed_language
            if feed_country:
                params['feed_country'] = feed_country
            
            # Build query string for GET request
            query_string = '&'.join([f"{k}={v}" for k, v in params.items() if v is not None])
            endpoint = f'rss-entries/pending?{query_string}' if query_string else 'rss-entries/pending'
            response = await self._make_request('GET', endpoint)
            
            if response and response.get('success'):
                entries = response.get('data', [])
                logger.info(f"✅ Retrieved {len(entries)} pending RSS entries")
                return entries
            else:
                logger.error(f"❌ Failed to get pending RSS entries: {response.get('message', 'Unknown error')}")
                return []
                
        except Exception as e:
            logger.error(f"❌ Error getting pending RSS entries: {e}")
            return []

    async def update_rss_entry_status(self, updates: List[Dict]) -> Dict[str, Any]:
        """
        Update processing status for multiple RSS entries
        
        Args:
            updates: List of update dicts with keys:
                - id: RSS entry ID
                - status: New status ('processing', 'completed', 'failed', etc.)
                - resolved_url: Optional resolved URL
                - captured_information_id: Optional FK to captured_information
                - error_message: Optional error message for failed entries
                - quality_score: Optional quality score
                - processing_metadata: Optional additional metadata
        
        Returns:
            Dict with updated entries and errors
        """
        try:
            if not updates:
                logger.info("📤 No RSS entry status updates to send")
                return {'updated': [], 'errors': []}
            
            # Laravel API has a limit of 100 items per request
            MAX_BATCH_SIZE = 100
            all_updated = []
            all_errors = []
            
            # Process updates in chunks of 100
            for i in range(0, len(updates), MAX_BATCH_SIZE):
                chunk = updates[i:i + MAX_BATCH_SIZE]
                chunk_num = (i // MAX_BATCH_SIZE) + 1
                total_chunks = (len(updates) + MAX_BATCH_SIZE - 1) // MAX_BATCH_SIZE
                
                logger.info(f"📤 Updating RSS entry status - chunk {chunk_num}/{total_chunks} ({len(chunk)} entries)")
                
                # Debug: Log the data being sent for this chunk
                logger.debug(f"🔍 Sending RSS status update chunk {chunk_num}: {chunk}")
                
                data = {'updates': chunk}
                response = await self._make_request('POST', 'rss-entries/update-status', data)
                
                if response and response.get('success'):
                    result_data = response.get('data', {})
                    summary = response.get('summary', {})
                    
                    # Accumulate results from this chunk
                    all_updated.extend(result_data.get('updated', []))
                    all_errors.extend(result_data.get('errors', []))
                    
                    logger.debug(f"✅ Chunk {chunk_num} completed: {summary.get('updated_count', 0)} updated")
                else:
                    error_msg = response.get('message', 'Unknown error') if response else 'No response'
                    logger.error(f"❌ Failed to update RSS entry statuses chunk {chunk_num}: {error_msg}")
                    all_errors.append({'error': f"Chunk {chunk_num}: {error_msg}"})
            
            # Return combined results from all chunks
            total_summary = {
                'updated_count': len(all_updated),
                'errors_count': len(all_errors),
                'chunks_processed': total_chunks
            }
            
            logger.info(f"✅ RSS entry statuses updated:")
            logger.info(f"   Updated: {total_summary['updated_count']}")
            logger.info(f"   Errors: {total_summary['errors_count']}")
            logger.info(f"   Chunks processed: {total_chunks}")
            
            return {
                'updated': all_updated,
                'errors': all_errors,
                'summary': total_summary
            }
                
        except Exception as e:
            logger.error(f"❌ Error updating RSS entry statuses: {e}")
            return {'updated': [], 'errors': [{'error': str(e)}]}

    async def update_rss_entries_by_url(self, updates: List[Dict]) -> Dict[str, Any]:
        """
        Update RSS entry status by URL matching (for crawler integration)
        
        Args:
            updates: List of update dicts with keys:
                - url: Original or resolved URL to match
                - query_context: Feed query for context matching
                - status: New status ('processing', 'completed', 'failed', etc.)
                - resolved_url: Optional resolved URL
                - captured_information_id: Optional FK to captured_information
                - error_message: Optional error message for failed entries
                - quality_score: Optional quality score
                - processing_metadata: Optional additional metadata
        
        Returns:
            Dict with updated entries, not found entries, and errors
        """
        try:
            if not updates:
                logger.info("📤 No RSS entry URL updates to send")
                return {'updated': [], 'not_found': [], 'errors': []}
            
            # Laravel API has a limit of 100 items per request
            MAX_BATCH_SIZE = 100
            all_updated = []
            all_not_found = []
            all_errors = []
            
            # Process updates in chunks of 100
            for i in range(0, len(updates), MAX_BATCH_SIZE):
                chunk = updates[i:i + MAX_BATCH_SIZE]
                chunk_num = (i // MAX_BATCH_SIZE) + 1
                total_chunks = (len(updates) + MAX_BATCH_SIZE - 1) // MAX_BATCH_SIZE
                
                logger.info(f"📤 Updating RSS entry status by URL - chunk {chunk_num}/{total_chunks} ({len(chunk)} entries)")
                
                data = {'updates': chunk}
                response = await self._make_request('POST', 'rss-entries/update-by-url', data)
                
                if response and response.get('success'):
                    result_data = response.get('data', {})
                    summary = response.get('summary', {})
                    
                    # Accumulate results from this chunk
                    all_updated.extend(result_data.get('updated', []))
                    all_not_found.extend(result_data.get('not_found', []))
                    all_errors.extend(result_data.get('errors', []))
                    
                    logger.debug(f"✅ Chunk {chunk_num} completed: {summary.get('updated_count', 0)} updated, {summary.get('not_found_count', 0)} not found")
                else:
                    error_msg = response.get('message', 'Unknown error') if response else 'No response'
                    logger.error(f"❌ Failed to update RSS entries chunk {chunk_num}: {error_msg}")
                    all_errors.append({'error': f"Chunk {chunk_num}: {error_msg}"})
            
            # Return combined results from all chunks
            total_summary = {
                'updated_count': len(all_updated),
                'not_found_count': len(all_not_found),
                'errors_count': len(all_errors),
                'chunks_processed': total_chunks
            }
            
            logger.info(f"✅ RSS entry URL-based updates completed:")
            logger.info(f"   Updated: {total_summary['updated_count']}")
            logger.info(f"   Not found: {total_summary['not_found_count']}")
            logger.info(f"   Errors: {total_summary['errors_count']}")
            logger.info(f"   Chunks processed: {total_chunks}")
            
            return {
                'updated': all_updated,
                'not_found': all_not_found,
                'errors': all_errors,
                'summary': total_summary
            }
                
        except Exception as e:
            logger.error(f"❌ Error updating RSS entries by URL: {e}")
            return {'updated': [], 'not_found': [], 'errors': [{'error': str(e)}]}

    async def check_rss_duplicates(self, entries: List[Dict]) -> List[Dict]:
        """
        Check if RSS entries are duplicates before processing
        
        Args:
            entries: List of RSS entries to check with keys:
                - entry_title: Title of the entry
                - entry_summary: Optional summary
                - entry_source: Optional source name
                - entry_url: URL of the entry
        
        Returns:
            List of entries with duplicate status information
        """
        try:
            if not entries:
                logger.info("📤 No RSS entries to check for duplicates")
                return []
            
            logger.info(f"📤 Checking {len(entries)} RSS entries for duplicates")
            
            data = {'entries': entries}
            response = await self._make_request('POST', 'rss-entries/check-duplicates', data)
            
            if response and response.get('success'):
                results = response.get('data', [])
                summary = response.get('summary', {})
                
                logger.info(f"✅ Duplicate check completed:")
                logger.info(f"   Total: {summary.get('total_entries', 0)}")
                logger.info(f"   New: {summary.get('new_entries', 0)}")
                logger.info(f"   Duplicates: {summary.get('duplicate_entries', 0)}")
                logger.info(f"   Duplicate rate: {summary.get('duplicate_rate', 0)}%")
                
                return results
            else:
                logger.error(f"❌ Failed to check RSS duplicates: {response.get('message', 'Unknown error')}")
                return []
                
        except Exception as e:
            logger.error(f"❌ Error checking RSS duplicates: {e}")
            return []

    async def get_rss_stats(self, feed_source: str = None, feed_query: str = None, 
                           feed_language: str = None, feed_country: str = None, 
                           days: int = 30) -> Dict[str, Any]:
        """
        Get RSS processing statistics
        
        Args:
            feed_source: Optional filter by feed source
            feed_query: Optional filter by feed query
            feed_language: Optional filter by language
            feed_country: Optional filter by country
            days: Number of days to look back for statistics
        
        Returns:
            Dict with processing statistics
        """
        try:
            params = {'days': days}
            
            if feed_source:
                params['feed_source'] = feed_source
            if feed_query:
                params['feed_query'] = feed_query
            if feed_language:
                params['feed_language'] = feed_language
            if feed_country:
                params['feed_country'] = feed_country
            
            # Build query string for GET request
            query_string = '&'.join([f"{k}={v}" for k, v in params.items() if v is not None])
            endpoint = f'rss-entries/stats?{query_string}' if query_string else 'rss-entries/stats'
            response = await self._make_request('GET', endpoint)
            
            if response and response.get('success'):
                stats = response.get('data', {})
                logger.info(f"✅ Retrieved RSS processing statistics")
                return stats
            else:
                logger.error(f"❌ Failed to get RSS stats: {response.get('message', 'Unknown error')}")
                return {}
                
        except Exception as e:
            logger.error(f"❌ Error getting RSS stats: {e}")
            return {}

    def format_rss_entry_for_api(self, entry_data: Dict, feed_context: Dict) -> Dict:
        """
        Format RSS entry data for API storage
        
        Args:
            entry_data: Raw RSS entry data
            feed_context: Context with feed_source, feed_query, etc.
        
        Returns:
            Formatted entry data for API
        """
        try:
            # Get canonical RSS data from entry_data (should already be processed by Google News RSS crawler)
            canonical_data = entry_data.get('canonical_rss_data')
            
            # Fallback: generate canonical data if not provided
            if not canonical_data:
                canonical_data = self._get_canonical_rss_data(entry_data)
            
            # Generate RSS entry hash using canonical data - crawler is source of truth
            content_hash = self._generate_rss_entry_hash_from_rss_data(
                canonical_data['title'], 
                canonical_data['summary'], 
                canonical_data['source']
            )
            
            url_hash = self._generate_url_hash(entry_data.get('url', ''))
            
            # Ensure we always provide valid hashes to prevent Laravel fallback inconsistencies
            if not content_hash or not url_hash:
                logger.error(f"⚠️ Failed to generate hashes for RSS entry: title='{canonical_data['title'][:50]}...' url='{entry_data.get('url', '')[:50]}...'")
                import hashlib
                # Generate basic fallback hashes if generation failed
                if not content_hash:
                    content_hash = hashlib.sha256(f"{canonical_data['title']}||{canonical_data['source']}".encode('utf-8')).hexdigest()
                if not url_hash:
                    url_hash = hashlib.sha256(entry_data.get('url', '').encode('utf-8')).hexdigest()
                logger.warning(f"🔄 Generated fallback hashes: content={content_hash[:8]}... url={url_hash[:8]}...")
            
            # Extract and format the data
            formatted_entry = {
                'entry_guid': entry_data.get('guid', entry_data.get('url', '')),
                'entry_title': canonical_data['title'],
                'entry_summary': canonical_data['summary'],
                'entry_url': entry_data.get('url', ''),
                'entry_source': canonical_data['source'],
                'relevance_score': float(entry_data.get('relevance_score', 1.0)),
                'content_hash': content_hash,  # RSS entry hash generated by crawler
                'url_hash': url_hash,  # URL hash generated by crawler
            }
            
            # Handle published date
            if entry_data.get('published'):
                try:
                    if isinstance(entry_data['published'], str):
                        formatted_entry['entry_published_at'] = entry_data['published']
                    elif isinstance(entry_data['published'], datetime):
                        formatted_entry['entry_published_at'] = entry_data['published'].isoformat()
                except Exception as e:
                    logger.warning(f"Error formatting published date: {e}")
            
            # Add resolved URL if available
            if entry_data.get('resolved_url'):
                formatted_entry['resolved_url'] = entry_data['resolved_url']
            
            # Add processing metadata with canonical RSS data for consistency
            if entry_data.get('original_data'):
                formatted_entry['processing_metadata'] = {
                    'original_data': entry_data['original_data'],
                    'canonical_rss_data': canonical_data,  # Store canonical data for hash consistency
                    'processed_at': datetime.now(timezone.utc).isoformat()
                }
            
            return formatted_entry
            
        except Exception as e:
            logger.error(f"Error formatting RSS entry for API: {e}")
            return {
                'entry_guid': entry_data.get('url', ''),
                'entry_title': entry_data.get('title', ''),
                'entry_summary': '',
                'entry_url': entry_data.get('url', ''),
                'entry_source': '',
                'relevance_score': 1.0
            }

    def _clean_rss_summary(self, raw_summary: str) -> str:
        """
        Clean RSS summary field that may contain HTML with URLs
        
        Google News RSS summary format:
        <a href="...">Title</a>&nbsp;&nbsp;<font color="#6f6f6f">Source</font>
        
        We want to extract just the title part or return empty if it's just HTML
        """
        try:
            if not raw_summary:
                return ''
            
            # Remove HTML tags and decode entities
            import re
            import html
            
            # First, try to extract text from HTML
            # Remove <a> tags but keep the text content
            clean_text = re.sub(r'<a[^>]*>(.*?)</a>', r'\1', raw_summary)
            
            # Remove <font> tags and their content (source info)
            clean_text = re.sub(r'<font[^>]*>.*?</font>', '', clean_text)
            
            # Remove any remaining HTML tags
            clean_text = re.sub(r'<[^>]+>', '', clean_text)
            
            # Decode HTML entities and clean up whitespace
            clean_text = html.unescape(clean_text)
            clean_text = re.sub(r'\s+', ' ', clean_text)  # Multiple spaces to single
            clean_text = clean_text.replace('&nbsp;', ' ')  # Non-breaking spaces
            clean_text = clean_text.strip()
            
            # If the cleaned text is just the title (which we already have), return empty
            # This avoids duplication between title and summary
            if len(clean_text) < 20:  # Very short summaries are likely just titles
                return ''
            
            # Note: We can't check against title here since entry_data isn't passed to this method
            # The title check will be handled in the calling method if needed
            
            # If it contains URLs, it's not a real summary
            if 'http' in clean_text or 'www.' in clean_text:
                return ''
            
            return clean_text
            
        except Exception as e:
            logger.warning(f"Error cleaning RSS summary: {e}")
            return ''

    async def check_rss_duplicate_processing_eligibility(self, rss_entry_id: str, keyword_id: str = None,
                                                       competitor_id: str = None, trigger_type: str = None) -> Dict:
        """
        Check if an RSS duplicate should be processed based on enhanced logic.
        
        This implements the core solution to separate "RSS duplicate" from "content captured".
        
        Args:
            rss_entry_id: ID of the RSS entry to check
            keyword_id: Current keyword ID triggering this
            competitor_id: Current competitor ID triggering this
            trigger_type: 'keyword' or 'competitor'
            
        Returns:
            Dict with 'should_process' (bool) and 'reason' (str)
        """
        try:
            data = {
                'rss_entry_id': rss_entry_id,
            }
            
            # Add trigger context
            if keyword_id:
                data['keyword_id'] = keyword_id
            if competitor_id:
                data['competitor_id'] = competitor_id
            if trigger_type:
                data['trigger_type'] = trigger_type
                
            response = await self._make_request('POST', 'rss-entries/check-processing-eligibility', data)
            
            if response and response.get('success'):
                result = response.get('data', {})
                logger.debug(f"📋 Processing eligibility check: {result}")
                
                # If content exists elsewhere, link this trigger instead of processing
                if result.get('reason', '').startswith('Content exists elsewhere') or result.get('reason', '').startswith('New trigger for existing'):
                    link_result = await self._link_trigger_to_existing_content(
                        rss_entry_id=rss_entry_id,
                        keyword_id=keyword_id,
                        competitor_id=competitor_id,
                        trigger_type=trigger_type
                    )
                    
                    if link_result.get('success'):
                        logger.info(f"🔗 Successfully linked trigger to existing content: {link_result.get('message')}")
                        # Return should_process=False since we linked instead of processing
                        result['should_process'] = False
                        result['reason'] = f"Linked to existing content: {link_result.get('message')}"
                    else:
                        logger.warning(f"⚠️ Failed to link trigger to existing content: {link_result.get('message')}")
                
                return result
            else:
                logger.warning(f"⚠️ Processing eligibility check failed: {response.get('message', 'Unknown error')}")
                return {
                    'should_process': False,
                    'reason': 'API check failed'
                }
                
        except Exception as e:
            logger.error(f"❌ Error checking processing eligibility: {e}")
            return {
                'should_process': False,
                'reason': f'Exception: {str(e)}'
            }

    async def _link_trigger_to_existing_content(self, rss_entry_id: str, keyword_id: str = None,
                                              competitor_id: str = None, trigger_type: str = None) -> Dict:
        """
        Link a new keyword/competitor trigger to existing captured content.
        
        Args:
            rss_entry_id: ID of the RSS entry
            keyword_id: Keyword ID to link
            competitor_id: Competitor ID to link
            trigger_type: Type of trigger
            
        Returns:
            Dict with success status and message
        """
        try:
            # First get the RSS entry to get its content hash
            rss_entry_response = await self._make_request('GET', f'rss-entries/{rss_entry_id}')
            if not rss_entry_response or not rss_entry_response.get('success'):
                return {
                    'success': False,
                    'message': 'Could not retrieve RSS entry information'
                }
            
            rss_entry_hash = rss_entry_response.get('data', {}).get('content_hash')
            if not rss_entry_hash:
                return {
                    'success': False,
                    'message': 'RSS entry has no content hash for linking'
                }
            
            data = {
                'rss_entry_hash': rss_entry_hash,
            }
            
            # Add trigger context
            if keyword_id:
                data['keyword_id'] = keyword_id
            if competitor_id:
                data['competitor_id'] = competitor_id
            if trigger_type:
                data['trigger_type'] = trigger_type
                
            response = await self._make_request('POST', 'rss-entries/link-trigger-to-content', data)
            
            if response and response.get('success'):
                return response
            else:
                return {
                    'success': False,
                    'message': response.get('message', 'Unknown error during linking')
                }
                
        except Exception as e:
            logger.error(f"❌ Error linking trigger to existing content: {e}")
            return {
                'success': False,
                'message': f'Exception: {str(e)}'
            }

    def _get_canonical_rss_data(self, entry_data: Dict) -> Dict:
        """
        Get canonical RSS data that will be used consistently for hash generation
        and stored in both RSS entries and captured information.
        
        This is the single source of truth for RSS metadata.
        
        Args:
            entry_data: Raw RSS entry data
            
        Returns:
            Dict with canonical title, summary, source for consistent hash generation
        """
        # Clean up summary field - Google News RSS summary contains HTML with URLs
        raw_summary = entry_data.get('summary', '')
        clean_summary = self._clean_rss_summary(raw_summary)
        
        # Check if cleaned summary is essentially the same as title
        entry_title = entry_data.get('title', '')
        if clean_summary and entry_title:
            if clean_summary.lower().strip() in entry_title.lower().strip() or entry_title.lower().strip() in clean_summary.lower().strip():
                clean_summary = ''  # Avoid duplicate title/summary
        
        return {
            'title': entry_title,
            'summary': clean_summary,
            'source': entry_data.get('source', ''),
            'raw_summary': raw_summary  # Keep original for reference
        }

