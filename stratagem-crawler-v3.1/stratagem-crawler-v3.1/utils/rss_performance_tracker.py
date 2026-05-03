#!/usr/bin/env python3
"""
RSS Performance Tracker
Tracks RSS feed performance and statistics for the dashboard API
"""

import json
import os
from datetime import datetime
from typing import Dict, Any, List, Optional
import logging

logger = logging.getLogger(__name__)

class RSSPerformanceTracker:
    def __init__(self, data_file: str = 'data/rss_performance.json'):
        self.data_file = data_file
        self.data = self._load_data()
    
    def _load_data(self) -> Dict[str, Any]:
        """Load RSS performance data from file"""
        try:
            if os.path.exists(self.data_file):
                with open(self.data_file, 'r') as f:
                    return json.load(f)
            else:
                return {
                    'feeds': {},
                    'total_items': 0,
                    'total_matches': 0,
                    'last_update': None,
                    'feed_performance': {}
                }
        except Exception as e:
            logger.error(f"Error loading RSS performance data: {e}")
            return {
                'feeds': {},
                'total_items': 0,
                'total_matches': 0,
                'last_update': None,
                'feed_performance': {}
            }
    
    def _save_data(self):
        """Save RSS performance data to file"""
        try:
            self.data['last_update'] = datetime.now().isoformat()
            with open(self.data_file, 'w') as f:
                json.dump(self.data, f, indent=2)
        except Exception as e:
            logger.error(f"Error saving RSS performance data: {e}")
    
    def record_feed_crawl(self, feed_url: str, items_found: int, matches_found: int, 
                         status: str = 'success', error_message: str = None):
        """Record RSS feed crawl results"""
        try:
            if feed_url not in self.data['feeds']:
                self.data['feeds'][feed_url] = {
                    'url': feed_url,
                    'status': 'active',
                    'total_items': 0,
                    'total_matches': 0,
                    'total_crawls': 0,
                    'successful_crawls': 0,
                    'failed_crawls': 0,
                    'last_crawl': None,
                    'last_success': None,
                    'last_error': None,
                    'avg_items_per_crawl': 0,
                    'avg_matches_per_crawl': 0
                }
            
            feed_data = self.data['feeds'][feed_url]
            feed_data['total_crawls'] += 1
            feed_data['last_crawl'] = datetime.now().isoformat()
            
            if status == 'success':
                feed_data['successful_crawls'] += 1
                feed_data['last_success'] = datetime.now().isoformat()
                feed_data['total_items'] += items_found
                feed_data['total_matches'] += matches_found
                
                # Update averages
                if feed_data['successful_crawls'] > 0:
                    feed_data['avg_items_per_crawl'] = feed_data['total_items'] / feed_data['successful_crawls']
                    feed_data['avg_matches_per_crawl'] = feed_data['total_matches'] / feed_data['successful_crawls']
                
                # Update global totals
                self.data['total_items'] += items_found
                self.data['total_matches'] += matches_found
                
                logger.info(f"📡 RSS Feed {feed_url}: {items_found} items, {matches_found} matches")
            else:
                feed_data['failed_crawls'] += 1
                feed_data['last_error'] = datetime.now().isoformat()
                if error_message:
                    feed_data['last_error_message'] = error_message
                
                logger.warning(f"📡 RSS Feed {feed_url} failed: {error_message}")
            
            # Update feed status based on recent performance
            self._update_feed_status(feed_url)
            
            self._save_data()
            
        except Exception as e:
            logger.error(f"Error recording RSS feed crawl: {e}")
    
    def _update_feed_status(self, feed_url: str):
        """Update feed status based on recent performance"""
        try:
            feed_data = self.data['feeds'][feed_url]
            
            # Calculate success rate
            total_crawls = feed_data['total_crawls']
            successful_crawls = feed_data['successful_crawls']
            
            if total_crawls > 0:
                success_rate = successful_crawls / total_crawls
                
                # Update status based on success rate
                if success_rate >= 0.8:
                    feed_data['status'] = 'active'
                elif success_rate >= 0.5:
                    feed_data['status'] = 'unstable'
                else:
                    feed_data['status'] = 'inactive'
            
            # Update performance metrics
            self.data['feed_performance'][feed_url] = {
                'success_rate': success_rate if total_crawls > 0 else 0,
                'avg_items_per_crawl': feed_data['avg_items_per_crawl'],
                'avg_matches_per_crawl': feed_data['avg_matches_per_crawl'],
                'last_crawl': feed_data['last_crawl'],
                'status': feed_data['status']
            }
            
        except Exception as e:
            logger.error(f"Error updating feed status: {e}")
    
    def get_feed_stats(self, feed_url: str) -> Optional[Dict[str, Any]]:
        """Get statistics for a specific feed"""
        return self.data['feeds'].get(feed_url)
    
    def get_all_feeds_stats(self) -> Dict[str, Any]:
        """Get statistics for all feeds"""
        return {
            'feeds': self.data['feeds'],
            'total_feeds': len(self.data['feeds']),
            'active_feeds': len([f for f in self.data['feeds'].values() if f.get('status') == 'active']),
            'unstable_feeds': len([f for f in self.data['feeds'].values() if f.get('status') == 'unstable']),
            'inactive_feeds': len([f for f in self.data['feeds'].values() if f.get('status') == 'inactive']),
            'total_items': self.data['total_items'],
            'total_matches': self.data['total_matches'],
            'last_update': self.data['last_update']
        }
    
    def get_top_performing_feeds(self, limit: int = 10) -> List[Dict[str, Any]]:
        """Get top performing feeds by match rate"""
        try:
            feeds = []
            for url, feed_data in self.data['feeds'].items():
                if feed_data['total_items'] > 0:
                    match_rate = feed_data['total_matches'] / feed_data['total_items']
                    feeds.append({
                        'url': url,
                        'match_rate': match_rate,
                        'total_items': feed_data['total_items'],
                        'total_matches': feed_data['total_matches'],
                        'status': feed_data['status'],
                        'success_rate': feed_data['successful_crawls'] / feed_data['total_crawls'] if feed_data['total_crawls'] > 0 else 0
                    })
            
            # Sort by match rate descending
            feeds.sort(key=lambda x: x['match_rate'], reverse=True)
            return feeds[:limit]
            
        except Exception as e:
            logger.error(f"Error getting top performing feeds: {e}")
            return []
    
    def get_feed_performance_summary(self) -> Dict[str, Any]:
        """Get overall RSS feed performance summary"""
        try:
            total_feeds = len(self.data['feeds'])
            if total_feeds == 0:
                return {
                    'total_feeds': 0,
                    'active_feeds': 0,
                    'total_items': 0,
                    'total_matches': 0,
                    'overall_match_rate': 0,
                    'avg_success_rate': 0
                }
            
            active_feeds = len([f for f in self.data['feeds'].values() if f.get('status') == 'active'])
            total_items = self.data['total_items']
            total_matches = self.data['total_matches']
            
            # Calculate overall match rate
            overall_match_rate = (total_matches / total_items * 100) if total_items > 0 else 0
            
            # Calculate average success rate
            total_success_rate = 0
            for feed_data in self.data['feeds'].values():
                if feed_data['total_crawls'] > 0:
                    total_success_rate += feed_data['successful_crawls'] / feed_data['total_crawls']
            
            avg_success_rate = (total_success_rate / total_feeds * 100) if total_feeds > 0 else 0
            
            return {
                'total_feeds': total_feeds,
                'active_feeds': active_feeds,
                'unstable_feeds': len([f for f in self.data['feeds'].values() if f.get('status') == 'unstable']),
                'inactive_feeds': len([f for f in self.data['feeds'].values() if f.get('status') == 'inactive']),
                'total_items': total_items,
                'total_matches': total_matches,
                'overall_match_rate': overall_match_rate,
                'avg_success_rate': avg_success_rate,
                'last_update': self.data['last_update']
            }
            
        except Exception as e:
            logger.error(f"Error getting feed performance summary: {e}")
            return {
                'total_feeds': 0,
                'active_feeds': 0,
                'total_items': 0,
                'total_matches': 0,
                'overall_match_rate': 0,
                'avg_success_rate': 0
            }
    
    def reset_feed_data(self, feed_url: str = None):
        """Reset performance data for a specific feed or all feeds"""
        try:
            if feed_url:
                if feed_url in self.data['feeds']:
                    del self.data['feeds'][feed_url]
                if feed_url in self.data['feed_performance']:
                    del self.data['feed_performance'][feed_url]
                logger.info(f"Reset data for RSS feed: {feed_url}")
            else:
                self.data['feeds'] = {}
                self.data['feed_performance'] = {}
                self.data['total_items'] = 0
                self.data['total_matches'] = 0
                logger.info("Reset all RSS feed data")
            
            self._save_data()
            
        except Exception as e:
            logger.error(f"Error resetting RSS feed data: {e}")


# Global instance for easy access
rss_tracker = RSSPerformanceTracker()
