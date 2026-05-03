#!/usr/bin/env python3
"""
Redis-based Memory Optimizer for StratagemAI Crawler v3.1
This module implements Redis caching to reduce memory usage and improve efficiency
"""

import redis
import pickle
import json
import logging
import gc
from typing import List, Dict, Any, Optional, Union
from datetime import datetime, timedelta

logger = logging.getLogger(__name__)

class RedisMemoryOptimizer:
    """Redis-based memory optimization for crawler data"""
    
    def __init__(self, redis_config, db: int = None):
        # Handle both URL strings and config objects
        if isinstance(redis_config, str):
            # Legacy URL string format
            self.redis_client = redis.Redis.from_url(redis_config, db=db or 1, decode_responses=False)
        else:
            # Config object format
            config = redis_config
            if not config.enabled:
                logger.warning("⚠️ Redis is disabled in configuration")
                self.redis_client = None
                return
            
            self.redis_client = redis.Redis(
                host=config.host,
                port=config.port,
                db=db or config.db,
                password=config.password,
                socket_timeout=config.timeout,
                decode_responses=False
            )
        
        self.cache_prefix = "crawler_v31:"
        self.ttl = 3600  # 1 hour TTL
        self.batch_size = 50  # Process in smaller batches
        
        # Test Redis connection
        if self.redis_client:
            try:
                self.redis_client.ping()
                logger.info("✅ Redis connection established successfully")
            except Exception as e:
                logger.error(f"❌ Redis connection failed: {e}")
                raise
    
    def _get_key(self, key_type: str, identifier: str) -> str:
        """Generate Redis key with prefix"""
        return f"{self.cache_prefix}{key_type}:{identifier}"
    
    def cache_targets(self, targets: List[Dict], execution_id: str) -> bool:
        """Cache targets in Redis instead of keeping in memory"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, skipping target caching")
            return False
        
        try:
            key = self._get_key("targets", execution_id)
            serialized = pickle.dumps(targets)
            self.redis_client.setex(key, self.ttl, serialized)
            logger.info(f"📦 Cached {len(targets)} targets for execution {execution_id}")
            return True
        except Exception as e:
            logger.error(f"❌ Error caching targets: {e}")
            return False
    
    def get_targets(self, execution_id: str) -> Optional[List[Dict]]:
        """Retrieve targets from Redis"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, cannot retrieve targets")
            return None
        
        try:
            key = self._get_key("targets", execution_id)
            data = self.redis_client.get(key)
            if data:
                targets = pickle.loads(data)
                logger.info(f"📦 Retrieved {len(targets)} targets for execution {execution_id}")
                return targets
            return None
        except Exception as e:
            logger.error(f"❌ Error retrieving targets: {e}")
            return None
    
    def cache_results_batch(self, results: List[Dict], batch_id: str) -> bool:
        """Cache results in batches to avoid large memory usage"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, skipping results caching")
            return False
        
        try:
            key = self._get_key("results", batch_id)
            serialized = pickle.dumps(results)
            self.redis_client.setex(key, self.ttl, serialized)
            logger.info(f"📦 Cached {len(results)} results in batch {batch_id}")
            return True
        except Exception as e:
            logger.error(f"❌ Error caching results batch: {e}")
            return False
    
    def get_results_batch(self, batch_id: str) -> Optional[List[Dict]]:
        """Retrieve results batch from Redis"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, cannot retrieve results")
            return None
        
        try:
            key = self._get_key("results", batch_id)
            data = self.redis_client.get(key)
            if data:
                return pickle.loads(data)
            return None
        except Exception as e:
            logger.error(f"❌ Error retrieving results batch: {e}")
            return None
    
    def clear_execution_cache(self, execution_id: str) -> bool:
        """Clear all cached data for an execution"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, cannot clear cache")
            return False
        
        try:
            pattern = f"{self.cache_prefix}*:{execution_id}"
            keys = self.redis_client.keys(pattern)
            if keys:
                self.redis_client.delete(*keys)
                logger.info(f"🗑️ Cleared {len(keys)} cache entries for execution {execution_id}")
            return True
        except Exception as e:
            logger.error(f"❌ Error clearing execution cache: {e}")
            return False
    
    def clear_cache(self, pattern: str = "*") -> bool:
        """Clear cached data by pattern"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, cannot clear cache")
            return False
        
        try:
            full_pattern = f"{self.cache_prefix}{pattern}"
            keys = self.redis_client.keys(full_pattern)
            if keys:
                self.redis_client.delete(*keys)
                logger.info(f"🗑️ Cleared {len(keys)} cache entries matching pattern: {pattern}")
            return True
        except Exception as e:
            logger.error(f"❌ Error clearing cache: {e}")
            return False
    
    def get_memory_stats(self) -> Dict[str, Any]:
        """Get Redis memory usage statistics"""
        if not self.redis_client:
            return {'redis_disabled': True}
        
        try:
            info = self.redis_client.info('memory')
            return {
                'used_memory': info.get('used_memory', 0),
                'used_memory_human': info.get('used_memory_human', '0B'),
                'used_memory_peak': info.get('used_memory_peak', 0),
                'used_memory_peak_human': info.get('used_memory_peak_human', '0B'),
                'keys_count': self.redis_client.dbsize(),
                'connected_clients': info.get('connected_clients', 0)
            }
        except Exception as e:
            logger.error(f"❌ Error getting memory stats: {e}")
            return {}
    
    def get_cached_results(self, execution_id: str) -> Optional[List[Dict]]:
        """Get cached results for an execution"""
        if not self.redis_client:
            logger.warning("⚠️ Redis disabled, cannot retrieve cached results")
            return None
        
        try:
            # Try to get results from cache
            pattern = f"{self.cache_prefix}results:*:{execution_id}"
            keys = self.redis_client.keys(pattern)
            
            if keys:
                # Get the first batch of results
                data = self.redis_client.get(keys[0])
                if data:
                    results = pickle.loads(data)
                    logger.info(f"📦 Retrieved {len(results)} cached results for execution {execution_id}")
                    return results
            
            logger.debug(f"No cached results found for execution {execution_id}")
            return None
            
        except Exception as e:
            logger.error(f"❌ Error retrieving cached results: {e}")
            return None

    def optimize_memory_usage(self):
        """Force garbage collection and memory optimization"""
        try:
            # Force garbage collection
            collected = gc.collect()
            logger.info(f"🧹 Garbage collection freed {collected} objects")
            return True
        except Exception as e:
            logger.error(f"❌ Error optimizing memory: {e}")
            return False


# Utility functions for memory optimization
def optimize_memory_usage():
    """Apply memory optimizations to the current process"""
    logger.info("🧹 Applying memory optimizations")
    
    # Force garbage collection
    collected = gc.collect()
    logger.info(f"🧹 Garbage collection freed {collected} objects")
    
    logger.info("✅ Memory optimizations applied")


if __name__ == "__main__":
    # Test Redis connection and memory optimizer
    try:
        optimizer = RedisMemoryOptimizer()
        stats = optimizer.get_memory_stats()
        print(f"✅ Redis Memory Stats: {stats}")
        
        # Test caching
        test_data = [{"test": "data", "id": i} for i in range(10)]
        optimizer.cache_targets(test_data, "test_execution")
        retrieved = optimizer.get_targets("test_execution")
        print(f"✅ Cache test: {len(retrieved)} items retrieved")
        
        print("✅ Memory optimizer test completed successfully")
        
    except Exception as e:
        print(f"❌ Memory optimizer test failed: {e}")
