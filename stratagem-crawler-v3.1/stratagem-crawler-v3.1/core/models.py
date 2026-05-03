from dataclasses import dataclass, field
from datetime import datetime
from enum import Enum
from typing import List, Optional, Dict, Any
from pydantic import BaseModel


class CrawlPriority(Enum):
    URGENT = "urgent"
    HIGH = "high"
    MEDIUM = "medium"
    LOW = "low"
    CRITICAL = "critical"  # Keep for backward compatibility


class SourceType(Enum):
    RSS = "rss"
    RSS_FEED = "rss_feed"  # Added to match Laravel API response
    NEWS_API = "news_api"
    NEWS = "news"
    WEB = "web"
    WEB_SCRAPE = "web_scrape"
    SOCIAL = "social"
    SOCIAL_MEDIA = "social_media"
    SOCIAL_MEDIA_API = "social_media_api"  # Added to match Laravel API response
    COMPETITOR_SOCIAL = "competitor_social"


class ContentType(Enum):
    NEWS_ARTICLE = "news_article"
    BLOG_POST = "blog_post"
    SOCIAL_POST = "social_post"
    PRODUCT_PAGE = "product_page"
    LANDING_PAGE = "landing_page"


class SentimentType(Enum):
    POSITIVE = "positive"
    NEGATIVE = "negative"
    NEUTRAL = "neutral"


class CrawlStatus(Enum):
    PENDING = "pending"
    IN_PROGRESS = "in_progress"
    COMPLETED = "completed"
    FAILED = "failed"
    SKIPPED = "skipped"


@dataclass
class Source:
    id: Optional[int] = None
    name: str = ""
    url: str = ""  # Keep for backward compatibility
    base_url: str = ""  # Added to match Laravel API
    endpoint_path: Optional[str] = None  # Added to match Laravel API
    type: SourceType = SourceType.WEB
    is_active: bool = True
    priority: CrawlPriority = CrawlPriority.MEDIUM
    created_at: Optional[datetime] = None
    updated_at: Optional[datetime] = None


@dataclass
class Category:
    id: Optional[int] = None
    name: str = ""
    description: Optional[str] = None
    sources: List[Source] = field(default_factory=list)
    created_at: Optional[datetime] = None
    updated_at: Optional[datetime] = None


@dataclass
class Keyword:
    id: Optional[int] = None
    phrase: str = ""  # Changed from 'keyword' to 'phrase' to match API
    phrase_en: Optional[str] = None  # English variant
    phrase_fr: Optional[str] = None  # French variant
    category: Optional[Category] = None
    category_id: Optional[int] = None
    sources: List[Source] = field(default_factory=list)
    crawl_priority: CrawlPriority = CrawlPriority.MEDIUM
    priority: CrawlPriority = CrawlPriority.MEDIUM  # Keep for backward compatibility
    is_active: bool = True
    service_id: Optional[str] = None  # Add service_id field
    created_at: Optional[datetime] = None
    updated_at: Optional[datetime] = None

    # Language and geographic data (processed from Laravel)
    language_codes: List[str] = field(default_factory=lambda: ['fr','en'])
    country_codes: List[str] = field(
        default_factory=lambda: [
            "DZ",
            "AO",
            "BJ",
            "BW",
            "BF",
            "BI",
            "CM",
            "CV",
            "CF",
            "TD",
            "KM",
            "CG",
            "CD",
            "DJ",
            "EG",
            "GQ",
            "ER",
            "ET",
            "GA",
            "GM",
            "GH",
            "GN",
            "GW",
            "CI",
            "KE",
            "LS",
            "LR",
            "LY",
            "MG",
            "MW",
            "ML",
            "MR",
            "MU",
            "MA",
            "MZ",
            "NA",
            "NE",
            "NG",
            "RW",
            "ST",
            "SN",
            "SC",
            "SL",
            "SO",
            "ZA",
            "SS",
            "SD",
            "SZ",
            "TZ",
            "TG",
            "TN",
            "UG",
            "ZM",
            "ZW",
        ]
    )
    primary_language_code: str = 'fr'
    primary_country_code: str = 'CM'

    def get_phrase_for_language(self, language: str) -> str:
        """Get the appropriate phrase variant for a given language"""
        # Normalize language code
        lang = language.lower()[:2] if language else 'fr'
        
        if lang == 'en' and self.phrase_en:
            return self.phrase_en
        elif lang == 'fr' and self.phrase_fr:
            return self.phrase_fr
        else:
            # Fallback: try French first (Africa-focused), then English, then original
            return self.phrase_fr or self.phrase_en or self.phrase


@dataclass
class Competitor:
    id: Optional[int] = None
    name: str = ""
    name_en: Optional[str] = None  # English variant
    name_fr: Optional[str] = None  # French variant
    website: str = ""  # Changed from 'website_url' to 'website' to match API
    website_url: str = ""  # Keep for backward compatibility
    category: Optional[Category] = None
    category_id: Optional[int] = None
    sources: List[Source] = field(default_factory=list)
    social_media_handles: List[str] = field(default_factory=list)
    social_media_urls: Dict[str, str] = field(default_factory=dict)  # Keep for backward compatibility
    key_products_services: List[str] = field(default_factory=list)
    industry: Optional[str] = None
    track_financial_info: bool = False
    key_personnel: List[str] = field(default_factory=list)
    social_platforms: List[str] = field(default_factory=list)
    crawl_priority: CrawlPriority = CrawlPriority.MEDIUM
    is_active: bool = True
    service_id: Optional[str] = None  # Add service_id field
    created_at: Optional[datetime] = None
    updated_at: Optional[datetime] = None
    # Language and geographic data from Laravel computed attributes
    language_codes: List[str] = field(default_factory=lambda: ['fr'])
    country_codes: List[str] = field(default_factory=lambda: ['CM'])
    primary_language_code: str = 'fr'
    primary_country_code: str = 'CM'

    def get_name_for_language(self, language: str) -> str:
        """Get the appropriate name variant for a given language"""
        # Normalize language code
        lang = language.lower()[:2] if language else 'fr'
        
        if lang == 'en' and self.name_en:
            return self.name_en
        elif lang == 'fr' and self.name_fr:
            return self.name_fr
        else:
            # Fallback: try French first (Africa-focused), then English, then original
            return self.name_fr or self.name_en or self.name


@dataclass
class CrawlTarget:
    source: Source
    keywords: List[Keyword] = field(default_factory=list)
    competitors: List[Competitor] = field(default_factory=list)
    priority: CrawlPriority = CrawlPriority.MEDIUM
    created_at: datetime = field(default_factory=datetime.now)
    # For RSS entries: store original Google News URL for RSS status matching
    rss_original_url: Optional[str] = None
    # For RSS entries: store canonical RSS data for content fallback
    canonical_rss_data: Optional[Dict] = None


@dataclass
class CrawlResult:
    id: Optional[int] = None
    source_id: Optional[int] = None
    source_name: str = ""
    source_type: SourceType = SourceType.WEB
    source_url: str = ""
    title: str = ""
    content: str = ""
    summary: str = ""  # Added missing summary field
    url: str = ""
    keyword_ids: List[int] = field(default_factory=list)
    competitor_ids: List[int] = field(default_factory=list)
    published_at: Optional[datetime] = None
    content_type: ContentType = ContentType.NEWS_ARTICLE
    sentiment: SentimentType = SentimentType.NEUTRAL
    entities: List[str] = field(default_factory=list)
    topics: List[str] = field(default_factory=list)
    language: str = "en"
    metadata: Dict[str, Any] = field(default_factory=dict)
    crawl_status: CrawlStatus = CrawlStatus.COMPLETED
    captured_at: datetime = field(default_factory=datetime.now)
    created_at: datetime = field(default_factory=datetime.now)
    updated_at: Optional[datetime] = None


@dataclass
class TargetedCrawlResult:
    """Result from targeted crawling"""
    url: str
    title: str
    content: str
    source: str
    language: str
    relevance_score: float
    published_at: Optional[datetime] = None
    analysis_result: Optional[Dict] = None
    crawl_success: bool = True
    error_message: Optional[str] = None



