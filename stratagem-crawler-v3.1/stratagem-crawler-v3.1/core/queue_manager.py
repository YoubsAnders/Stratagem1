"""
Queue Manager for StratagemAI Crawler v3.1 MVP
Simple in-memory priority queue for crawl targets
"""

import asyncio
import logging
from typing import List, Optional
from datetime import datetime
from dataclasses import dataclass
from core.models import CrawlTarget, CrawlPriority

logger = logging.getLogger(__name__)


@dataclass
class QueueItem:
    """Queue item with priority and timestamp"""
    target: CrawlTarget
    priority: int
    added_at: datetime
    processed: bool = False


class QueueManager:
    """Simple in-memory priority queue manager for crawl targets"""
    
    def __init__(self):
        self.queue: List[QueueItem] = []
        self.processed_items: List[QueueItem] = []
        self._lock = asyncio.Lock()
    
    async def add_target(self, target: CrawlTarget) -> None:
        """Add a crawl target to the queue"""
        async with self._lock:
            priority_value = self._get_priority_value(target.priority)
            item = QueueItem(
                target=target,
                priority=priority_value,
                added_at=datetime.now()
            )
            
            # Insert in priority order (highest priority first)
            self._insert_sorted(item)
            logger.debug(f"Added target to queue: {target.source.name} (priority: {target.priority.value})")
    
    async def get_next_target(self) -> Optional[CrawlTarget]:
        """Get the next highest priority target from the queue"""
        async with self._lock:
            if not self.queue:
                return None
            
            item = self.queue.pop(0)
            item.processed = True
            self.processed_items.append(item)
            
            logger.debug(f"Retrieved target from queue: {item.target.source.name}")
            return item.target
    
    async def get_all_targets(self) -> List[CrawlTarget]:
        """Get all targets from the queue (for MVP, we process them all)"""
        async with self._lock:
            targets = [item.target for item in self.queue]
            self.queue.clear()
            return targets
    
    def _get_priority_value(self, priority: CrawlPriority) -> int:
        """Convert priority enum to numeric value for sorting"""
        priority_map = {
            CrawlPriority.URGENT: 5,
            CrawlPriority.CRITICAL: 4,
            CrawlPriority.HIGH: 3,
            CrawlPriority.MEDIUM: 2,
            CrawlPriority.LOW: 1
        }
        return priority_map.get(priority, 2)
    
    def _insert_sorted(self, item: QueueItem) -> None:
        """Insert item in priority order (highest first)"""
        for i, existing_item in enumerate(self.queue):
            if item.priority > existing_item.priority:
                self.queue.insert(i, item)
                return
        
        # If we get here, add to end
        self.queue.append(item)
    
    def get_stats(self) -> dict:
        """Get queue statistics"""
        return {
            'queue_size': len(self.queue),
            'processed_count': len(self.processed_items),
            'total_items': len(self.queue) + len(self.processed_items)
        }
    
    def clear(self) -> None:
        """Clear all items from the queue"""
        self.queue.clear()
        self.processed_items.clear()
