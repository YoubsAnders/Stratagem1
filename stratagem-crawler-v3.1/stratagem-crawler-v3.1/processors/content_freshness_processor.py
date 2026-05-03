"""
Content Freshness Processor

This processor filters content based on publication date freshness
as part of the NLP pipeline.
"""

import logging
from datetime import datetime
from typing import Optional, Dict, Any
from dateutil.relativedelta import relativedelta

from core.models import CrawlResult, CrawlTarget
from core.config import Config

logger = logging.getLogger(__name__)


class ContentFreshnessProcessor:
    """Processor that filters content based on publication date freshness"""
    
    def __init__(self, config: Config):
        """
        Initialize the freshness processor with configuration
        
        Args:
            config: Configuration object
        """
        self.config = config
        
        # Get freshness configuration
        freshness_config = getattr(config, 'content_freshness', None)
        if freshness_config:
            self.enabled = freshness_config.enabled
            self.max_age_months = freshness_config.max_age_months
            self.fallback_to_current_date = freshness_config.fallback_to_current_date
            self.strict_mode = freshness_config.strict_mode
        else:
            # Fallback defaults if config not found
            self.enabled = True
            self.max_age_months = 6
            self.fallback_to_current_date = True
            self.strict_mode = False
        
        # Calculate the cutoff date
        self.cutoff_date = datetime.now() - relativedelta(months=self.max_age_months)
        
        logger.info(f"📅 Content Freshness Processor initialized:")
        logger.info(f"   Enabled: {self.enabled}")
        logger.info(f"   Max age: {self.max_age_months} months")
        logger.info(f"   Cutoff date: {self.cutoff_date.strftime('%Y-%m-%d')}")
        logger.info(f"   Fallback to current date: {self.fallback_to_current_date}")
        logger.info(f"   Strict mode: {self.strict_mode}")
    
    async def process_content_freshness(self, result: CrawlResult, target: CrawlTarget) -> Optional[CrawlResult]:
        """
        Process content freshness filtering
        
        Args:
            result: CrawlResult to process
            target: CrawlTarget context
            
        Returns:
            CrawlResult if content is fresh enough, None if filtered out
        """
        if not self.enabled:
            logger.debug(f"📅 Freshness filter disabled, including content: {result.url}")
            return result
        
        # Get publication date
        published_at = result.published_at
        
        # Handle missing publication date
        if published_at is None:
            if self.strict_mode:
                logger.info(f"📅 No published date found, strict mode enabled - excluding: {result.url}")
                return None
            elif self.fallback_to_current_date:
                logger.info(f"📅 No published date found, using current date - including: {result.url}")
                return result
            else:
                logger.info(f"📅 No published date found, fallback disabled - excluding: {result.url}")
                return None
        
        # Check if content is within the allowed timeframe
        is_fresh = published_at >= self.cutoff_date
        
        if is_fresh:
            age_days = (datetime.now() - published_at).days
            logger.info(f"📅 Content is fresh ({age_days} days old) - including: {result.url}")
            
            # Add freshness metadata to the result
            if not hasattr(result, 'metadata') or result.metadata is None:
                result.metadata = {}
            
            result.metadata['freshness_info'] = {
                'is_fresh': True,
                'age_days': age_days,
                'age_months': round(age_days / 30.44, 1),
                'published_at': published_at.isoformat(),
                'cutoff_date': self.cutoff_date.isoformat(),
                'max_age_months': self.max_age_months
            }
            
            return result
        else:
            age_days = (datetime.now() - published_at).days
            logger.info(f"📅 Content is too old ({age_days} days old, cutoff: {self.max_age_months} months) - excluding: {result.url}")
            return None
    
    def get_freshness_info(self, published_at: Optional[datetime]) -> Dict[str, Any]:
        """
        Get detailed freshness information for a piece of content
        
        Args:
            published_at: Publication date of the content
            
        Returns:
            Dictionary with freshness information
        """
        info = {
            'has_published_date': published_at is not None,
            'published_at': published_at,
            'is_fresh': False,
            'age_days': None,
            'age_months': None,
            'cutoff_date': self.cutoff_date,
            'max_age_months': self.max_age_months
        }
        
        if published_at:
            age_delta = datetime.now() - published_at
            info['age_days'] = age_delta.days
            info['age_months'] = round(age_delta.days / 30.44, 1)  # Average days per month
            info['is_fresh'] = published_at >= self.cutoff_date
        else:
            info['is_fresh'] = not self.strict_mode and self.fallback_to_current_date
        
        return info
