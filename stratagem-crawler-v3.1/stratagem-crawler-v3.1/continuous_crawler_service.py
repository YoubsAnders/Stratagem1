#!/usr/bin/env python3
"""
Continuous Crawler Service

This service runs the production crawler continuously with configurable intervals,
resource management, and smart scheduling based on results.
"""

import asyncio
import logging
import json
import time
import psutil
import threading
import subprocess
import signal
import sys
import os
import yaml
import traceback
from datetime import datetime, timedelta, timezone
from typing import Dict, List, Optional, Any
from dataclasses import dataclass, asdict
from enum import Enum
import uuid

from integrations.laravel_client import LaravelAPIClient
from core.config import LaravelAPIConfig
from integrations.crawler_stats_integration import CrawlerExecutionTracker, track_crawl_start, track_crawl_update, track_crawl_complete
from integrations.stats_sender import initialize_stats_sender, start_stats_sender, stop_stats_sender

# Setup logging
logging.basicConfig(
    level=logging.DEBUG,
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler('logs/continuous_crawler.log'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)


class ExecutionStatus(Enum):
    PENDING = "pending"
    RUNNING = "running"
    COMPLETED = "completed"
    FAILED = "failed"
    CANCELLED = "cancelled"


@dataclass
class ExecutionConfig:
    """Configuration for continuous crawler service"""
    interval_hours: int = 3
    max_concurrent_executions: int = 2
    memory_limit_mb: int = 6144
    cpu_limit_percent: int = 80
    execution_timeout_minutes: int = 720  # 12 hours for large batches
    max_retries: int = 3
    retry_delay_minutes: int = 15
    failure_threshold: int = 3
    peak_hours_enabled: bool = True
    peak_start_hour: int = 22  # 10 PM
    peak_end_hour: int = 6      # 6 AM
    peak_reduced_interval_hours: int = 6
    priority_weights: Dict[str, float] = None
    
    def __post_init__(self):
        if self.priority_weights is None:
            self.priority_weights = {
                'high': 1.0,
                'medium': 1.5,
                'low': 2.0
            }


@dataclass
class ExecutionResult:
    """Result of a crawl execution"""
    execution_id: str
    status: ExecutionStatus
    targets_processed: List[Dict]
    results_found: int
    results_saved: int
    execution_time_seconds: float
    memory_usage_mb: float
    cpu_usage_percent: float
    error_message: Optional[str] = None


class ResourceManager:
    """Manages system resources and execution limits"""
    
    def __init__(self, config: ExecutionConfig, loaded_config=None):
        self.config = config
        self.loaded_config = loaded_config
        self.active_executions: Dict[str, subprocess.Popen] = {}
        self.execution_lock = threading.Lock()
    
    def can_start_execution(self) -> bool:
        """Check if we can start a new execution based on resource limits"""
        with self.execution_lock:
            # Check concurrent execution limit
            active_count = len(self.active_executions)
            max_concurrent = self.config.max_concurrent_executions
            logger.info(f"ResourceManager: Active executions: {active_count}/{max_concurrent}")
            if active_count >= max_concurrent:
                logger.warning(f"Max concurrent executions reached: {active_count}")
                return False
            
            # Check system memory
            memory_percent = psutil.virtual_memory().percent
            logger.info(f"ResourceManager: System memory usage: {memory_percent}%")
            if memory_percent > 85:  # System-wide memory check
                logger.warning(f"System memory usage too high: {memory_percent}%")
                return False
            
            # Check system CPU
            cpu_percent = psutil.cpu_percent(interval=1)
            logger.info(f"ResourceManager: System CPU usage: {cpu_percent}%")
            if cpu_percent > 90:  # System-wide CPU check
                logger.warning(f"System CPU usage too high: {cpu_percent}%")
                return False
            
            logger.info(f"ResourceManager: All resource checks passed")
            return True
    
    def _can_start_execution_unlocked(self) -> bool:
        """Check if we can start a new execution based on resource limits (without lock)"""
        # Check concurrent execution limit
        active_count = len(self.active_executions)
        max_concurrent = self.config.max_concurrent_executions
        logger.info(f"ResourceManager: Active executions: {active_count}/{max_concurrent}")
        if active_count >= max_concurrent:
            logger.warning(f"Max concurrent executions reached: {active_count}")
            return False
        
        # Check system memory
        memory_percent = psutil.virtual_memory().percent
        logger.info(f"ResourceManager: System memory usage: {memory_percent}%")
        if memory_percent > 85:  # System-wide memory check
            logger.warning(f"System memory usage too high: {memory_percent}%")
            return False
        
        # Check system CPU
        cpu_percent = psutil.cpu_percent(interval=1)
        logger.info(f"ResourceManager: System CPU usage: {cpu_percent}%")
        if cpu_percent > 90:  # System-wide CPU check
            logger.warning(f"System CPU usage too high: {cpu_percent}%")
            return False
        
        logger.info(f"ResourceManager: All resource checks passed")
        return True
    
    def start_execution(self, execution_id: str, targets: List[Dict]) -> subprocess.Popen:
        """Start a new execution process"""
        logger.info(f"ResourceManager: Starting execution {execution_id}")
        
        # Check if we can start execution (without lock to avoid deadlock)
        logger.info(f"ResourceManager: Checking if can start execution")
        if not self._can_start_execution_unlocked():
            logger.error(f"ResourceManager: Cannot start execution due to resource limits")
            raise RuntimeError("Cannot start execution due to resource limits")
        
        with self.execution_lock:
            
            # Build command for production_main.py with environment variables
            env = os.environ.copy()
            if self.loaded_config and hasattr(self.loaded_config, 'laravel_api'):
                env['LARAVEL_API_URL'] = self.loaded_config.laravel_api.base_url
                env['LARAVEL_API_TOKEN'] = self.loaded_config.laravel_api.bearer_token
            else:
                logger.warning("No loaded config available, using default environment variables")
                env['LARAVEL_API_URL'] = 'http://localhost:8000/api/v1'
                env['LARAVEL_API_TOKEN'] = 'your-api-token-here'
            
            cmd = [
                sys.executable, 'production_main.py',
                '--mode', 'both',
                '--limit', '10',  # Process up to 10 targets per execution (30-50 minutes)
                '--execution-id', execution_id,
                '--targets', json.dumps(targets),
                '--config-source', 'laravel',  # Use Laravel API config
                '--laravel-url', env['LARAVEL_API_URL'],
                '--laravel-token', env['LARAVEL_API_TOKEN']
            ]
            
            # Start process with resource limits and environment
            process = subprocess.Popen(
                cmd,
                stdout=subprocess.PIPE,
                stderr=subprocess.PIPE,
                text=True,
                cwd='.',
                env=env
            )
            
            self.active_executions[execution_id] = process
            logger.info(f"Started execution {execution_id} with PID {process.pid}")
            return process
    
    def stop_execution(self, execution_id: str) -> bool:
        """Stop an active execution"""
        with self.execution_lock:
            if execution_id in self.active_executions:
                process = self.active_executions[execution_id]
                try:
                    process.terminate()
                    process.wait(timeout=10)
                    logger.info(f"Stopped execution {execution_id}")
                except subprocess.TimeoutExpired:
                    process.kill()
                    logger.warning(f"Force killed execution {execution_id}")
                except Exception as e:
                    logger.error(f"Error stopping execution {execution_id}: {e}")
                
                del self.active_executions[execution_id]
                return True
            return False
    
    def cleanup_completed_executions(self):
        """Remove completed executions from tracking"""
        with self.execution_lock:
            completed_ids = []
            for execution_id, process in self.active_executions.items():
                if process.poll() is not None:  # Process has terminated
                    completed_ids.append(execution_id)
            
            for execution_id in completed_ids:
                del self.active_executions[execution_id]
                logger.info(f"Cleaned up completed execution {execution_id}")


class ContinuousCrawlerService:
    """Main continuous crawler service"""
    
    def __init__(self, config_path: str = 'config.yaml'):
        self.config = ExecutionConfig()
        self.loaded_config = None  # Store the loaded config for later use
        self.resource_manager = ResourceManager(self.config, self.loaded_config)
        
        # Initialize Laravel API client - will be updated after config loading
        self.api_client = None
        self.is_running = False
        self.execution_history: List[ExecutionResult] = []
        self.service_lock = threading.Lock()
        
        # Initialize stats sender - will be updated after config loading
        self.stats_sender = None
        
        # Load configuration from Laravel API
        self._load_configuration()
    
    def _load_configuration(self):
        """Load configuration from Laravel API"""
        try:
            # Use YAML config for now to avoid async issues
            from core.config import Config
            loaded_config = Config.from_yaml('config.yaml')
            
            # Update ExecutionConfig with values from loaded config
            # Map the continuous crawler specific settings
            if hasattr(loaded_config, 'crawler'):
                crawler_config = loaded_config.crawler
                self.config.interval_hours = getattr(crawler_config, 'interval_hours', 3)
                self.config.max_concurrent_executions = getattr(crawler_config, 'max_concurrent_executions', 2)
                self.config.memory_limit_mb = getattr(crawler_config, 'memory_limit_mb', 6144)
                self.config.cpu_limit_percent = getattr(crawler_config, 'cpu_limit_percent', 80)
                self.config.execution_timeout_minutes = getattr(crawler_config, 'execution_timeout_minutes', 60)
                self.config.max_retries = getattr(crawler_config, 'max_retries', 3)
                self.config.retry_delay_minutes = getattr(crawler_config, 'retry_delay_minutes', 15)
                self.config.failure_threshold = getattr(crawler_config, 'failure_threshold', 3)
            
            # Store the loaded config for later use
            self.loaded_config = loaded_config
            
            # Update resource manager with loaded config
            self.resource_manager.loaded_config = loaded_config
            
            # Initialize Laravel API client with loaded config
            self.api_client = LaravelAPIClient(loaded_config.laravel_api)
            
            # Initialize stats sender with Laravel API config
            self.stats_sender = initialize_stats_sender(loaded_config.laravel_api)
            
            logger.info("Loaded configuration from YAML")
        except Exception as e:
            logger.warning(f"Could not load configuration: {e}")
            logger.info("Using default configuration")
            
            # Initialize with default config
            api_config = LaravelAPIConfig(
                base_url=os.getenv('LARAVEL_API_URL', 'http://localhost:8000/api/v1'),
                bearer_token=os.getenv('LARAVEL_API_TOKEN', 'your-api-token-here')
            )
            self.api_client = LaravelAPIClient(api_config)
    
    def _is_peak_hours(self) -> bool:
        """Check if current time is within peak hours"""
        if not self.config.peak_hours_enabled:
            return False
        
        current_hour = datetime.now().hour
        start_hour = self.config.peak_start_hour
        end_hour = self.config.peak_end_hour
        
        if start_hour <= end_hour:
            return start_hour <= current_hour < end_hour
        else:  # Peak hours cross midnight
            return current_hour >= start_hour or current_hour < end_hour
    
    def _get_interval_for_priority(self, priority) -> int:
        """Get crawl interval based on priority"""
        # Handle string priorities from API
        if isinstance(priority, str):
            priority_key = priority.lower()
        else:
            # Handle numeric priorities
            priority_key = 'high' if priority >= 3 else 'medium' if priority >= 2 else 'low'
        
        multiplier = self.config.priority_weights.get(priority_key, 1.0)
        
        base_interval = self.config.interval_hours
        if self._is_peak_hours():
            base_interval = self.config.peak_reduced_interval_hours
        
        return int(base_interval * multiplier)
    
    async def _get_targets_for_crawling(self) -> List[Dict]:
        """Get keywords and competitors ready for crawling"""
        try:
            # Get targets from Laravel API using async context manager
            async with self.api_client as client:
                targets = await client.get_targets_for_crawling()
            
            # Filter and prioritize targets
            ready_targets = []
            current_time = datetime.now(timezone.utc)
            
            for target in targets:
                target_type = target.get('type')  # 'keyword' or 'competitor'
                target_id = target.get('id')
                priority = target.get('priority', 1)
                next_crawl_at = target.get('next_crawl_at')
                consecutive_failures_raw = target.get('consecutive_failures', 0)
                consecutive_failures = int(consecutive_failures_raw)
                crawl_status = target.get('crawl_status', 'pending')
                
                # Skip disabled targets
                if crawl_status == 'disabled':
                    continue
                
                # Skip targets that have exceeded failure threshold
                if consecutive_failures >= self.config.failure_threshold:
                    logger.warning(f"Target {target_id} ({target_type}) exceeded failure threshold: {consecutive_failures}")
                    continue
                
                # Check if target is ready for crawling
                if next_crawl_at:
                    next_crawl_time = datetime.fromisoformat(next_crawl_at.replace('Z', '+00:00'))
                    if current_time < next_crawl_time:
                        continue  # Not ready yet
                
                # Calculate next crawl time based on priority
                interval_hours = self._get_interval_for_priority(priority)
                next_crawl_time = current_time + timedelta(hours=interval_hours)
                
                target['next_crawl_at'] = next_crawl_time.isoformat()
                target['interval_hours'] = interval_hours
                ready_targets.append(target)
            
            # Sort by priority (high priority first)
            ready_targets.sort(key=lambda x: x.get('priority', 1), reverse=True)
            
            logger.info(f"Found {len(ready_targets)} targets ready for crawling")
            return ready_targets
            
        except Exception as e:
            import traceback
            logger.error(f"Error getting targets for crawling: {e}")
            logger.error(f"Traceback: {traceback.format_exc()}")
            return []
    
    async def _execute_crawl(self, targets: List[Dict]) -> ExecutionResult:
        """Execute a single crawl with the given targets"""
        execution_id = str(uuid.uuid4())
        start_time = time.time()
        
        logger.info(f"Starting execution {execution_id} with {len(targets)} targets")
        
        # Start stats tracking for continuous crawler execution
        stats_execution_id = track_crawl_start("continuous", "batch", execution_id)
        
        try:
            # Update target statuses to 'in_progress'
            logger.info(f"Updating target statuses to 'in_progress' for execution {execution_id}")
            await self._update_target_statuses(targets, 'in_progress')
            
            # Create initial execution record with "running" status
            try:
                await self._create_execution_record(execution_id, targets, ExecutionStatus.RUNNING)
                logger.info(f"Created execution record for {execution_id} with running status")
            except Exception as e:
                logger.error(f"Failed to create execution record for {execution_id}: {e}")
            
            # Start the execution process
            logger.info(f"Starting execution process for {execution_id}")
            process = self.resource_manager.start_execution(execution_id, targets)
            logger.info(f"Started process {process.pid} for execution {execution_id}")
            
            # Monitor the process
            try:
                logger.info(f"Waiting for execution {execution_id} to complete (timeout: {self.config.execution_timeout_minutes} minutes)")
                stdout, stderr = process.communicate(timeout=self.config.execution_timeout_minutes * 60)
                
                if process.returncode == 0:
                    # Parse results from stdout
                    results = self._parse_execution_results(stdout)
                    status = ExecutionStatus.COMPLETED
                    error_message = None
                else:
                    status = ExecutionStatus.FAILED
                    error_message = stderr
                    results = {'results_found': 0, 'results_saved': 0}
                
            except subprocess.TimeoutExpired:
                logger.warning(f"Execution {execution_id} timed out")
                process.kill()
                status = ExecutionStatus.FAILED
                error_message = "Execution timed out"
                results = {'results_found': 0, 'results_saved': 0}
            
            # Calculate execution metrics
            execution_time = time.time() - start_time
            memory_usage = psutil.Process(process.pid).memory_info().rss / 1024 / 1024 if process.poll() is None else 0
            cpu_usage = psutil.Process(process.pid).cpu_percent() if process.poll() is None else 0
            
            # Update stats during execution
            track_crawl_update(
                stats_execution_id,
                results_found=results.get('results_found', 0),
                results_saved=results.get('results_saved', 0),
                memory_usage_mb=memory_usage,
                cpu_usage_percent=cpu_usage,
                duration_seconds=execution_time
            )
            
            # Create execution result
            result = ExecutionResult(
                execution_id=execution_id,
                status=status,
                targets_processed=targets,
                results_found=results.get('results_found', 0),
                results_saved=results.get('results_saved', 0),
                execution_time_seconds=execution_time,
                memory_usage_mb=memory_usage,
                cpu_usage_percent=cpu_usage,
                error_message=error_message
            )
            
            # Update target statuses based on results
            await self._update_target_statuses_after_execution(targets, result)
            
            # Update execution record with final status
            try:
                await self._update_execution_record(execution_id, status, results, execution_time, memory_usage, cpu_usage, error_message)
                logger.info(f"Updated execution record for {execution_id} with {status.value} status")
            except Exception as e:
                logger.error(f"Failed to update execution record for {execution_id}: {e}")
            
            # Store execution result for stats
            await self._store_execution_result(result)
            
            logger.info(f"Execution {execution_id} completed: {status.value}, "
                       f"found {result.results_found} results, saved {result.results_saved}")
            
            # Complete stats tracking
            track_crawl_complete(
                stats_execution_id,
                status.value,
                results_found=result.results_found,
                results_saved=result.results_saved,
                memory_usage_mb=result.memory_usage_mb,
                cpu_usage_percent=result.cpu_usage_percent,
                duration_seconds=result.execution_time_seconds,
                error_message=result.error_message
            )
            
            return result
            
        except Exception as e:
            logger.error(f"Error in execution {execution_id}: {e}")
            logger.error(f"Traceback: {traceback.format_exc()}")
            
            # Update execution record with failed status
            try:
                await self._update_execution_record(execution_id, ExecutionStatus.FAILED, {'results_found': 0, 'results_saved': 0}, time.time() - start_time, 0, 0, str(e))
                logger.info(f"Updated execution record for {execution_id} with failed status")
            except Exception as update_error:
                logger.error(f"Failed to update execution record for {execution_id}: {update_error}")
            
            # Complete stats tracking with error
            track_crawl_complete(
                stats_execution_id,
                "failed",
                results_found=0,
                results_saved=0,
                memory_usage_mb=0,
                cpu_usage_percent=0,
                duration_seconds=time.time() - start_time,
                error_message=str(e)
            )
            
            return ExecutionResult(
                execution_id=execution_id,
                status=ExecutionStatus.FAILED,
                targets_processed=targets,
                results_found=0,
                results_saved=0,
                execution_time_seconds=time.time() - start_time,
                memory_usage_mb=0,
                cpu_usage_percent=0,
                error_message=str(e)
            )
    
    def _parse_execution_results(self, stdout: str) -> Dict[str, int]:
        """Parse execution results from stdout"""
        try:
            # Look for JSON results in stdout
            lines = stdout.strip().split('\n')
            for line in reversed(lines):  # Check from end
                if line.startswith('{"results_found":'):
                    return json.loads(line)
        except Exception as e:
            logger.warning(f"Could not parse execution results: {e}")
        
        return {'results_found': 0, 'results_saved': 0}
    
    async def _update_target_statuses(self, targets: List[Dict], status: str):
        """Update target statuses in Laravel"""
        try:
            async with self.api_client as client:
                await client.update_target_statuses(
                    [target['id'] for target in targets],
                    status
                )
        except Exception as e:
            logger.error(f"Error updating target statuses: {e}")
    
    async def _update_target_statuses_after_execution(self, targets: List[Dict], result: ExecutionResult):
        """Update target statuses after execution based on results"""
        try:
            async with self.api_client as client:
                for target in targets:
                    target_id = target['id']
                    target_type = target['type']
                    
                    if result.status == ExecutionStatus.COMPLETED:
                        if result.results_found > 0:
                            # Successful execution with results
                            await client.update_target_after_successful_crawl(
                                target_id, target_type, result.results_found, target.get('next_crawl_at')
                            )
                        else:
                            # Successful execution but no results
                            await client.update_target_after_empty_crawl(
                                target_id, target_type
                            )
                    else:
                        # Failed execution
                        await client.update_target_after_failed_crawl(
                            target_id, target_type, result.error_message
                        )
        except Exception as e:
            logger.error(f"Error updating target statuses after execution: {e}")
    
    async def _create_execution_record(self, execution_id: str, targets: List[Dict], status: ExecutionStatus):
        """Create initial execution record with running status"""
        try:
            async with self.api_client as client:
                await client.create_execution_record({
                    'execution_id': execution_id,
                    'status': status.value,
                    'targets_processed': targets,
                    'results_found': 0,
                    'results_saved': 0,
                    'execution_time_seconds': 0,
                    'memory_usage_mb': 0,
                    'cpu_usage_percent': 0,
                    'error_message': None
                })
        except Exception as e:
            logger.error(f"Error creating execution record: {e}")

    async def _update_execution_record(self, execution_id: str, status: ExecutionStatus, results: Dict, execution_time_seconds: float, memory_usage_mb: float, cpu_usage_percent: float, error_message: str = None):
        """Update existing execution record with final status"""
        try:
            async with self.api_client as client:
                await client.update_execution_record(execution_id, {
                    'status': status.value,
                    'results_found': results.get('results_found', 0),
                    'results_saved': results.get('results_saved', 0),
                    'execution_time_seconds': execution_time_seconds,
                    'memory_usage_mb': memory_usage_mb,
                    'cpu_usage_percent': cpu_usage_percent,
                    'error_message': error_message
                })
        except Exception as e:
            logger.error(f"Error updating execution record: {e}")

    async def _store_execution_result(self, result: ExecutionResult):
        """Store execution result in Laravel"""
        try:
            async with self.api_client as client:
                await client.store_execution_result(asdict(result))
        except Exception as e:
            logger.error(f"Error storing execution result: {e}")
    
    async def _send_notification(self, notification_type: str, title: str, message: str, metadata: Dict = None):
        """Send notification to Laravel"""
        try:
            async with self.api_client as client:
                await client.send_notification(notification_type, title, message, metadata)
        except Exception as e:
            logger.error(f"Error sending notification: {e}")
    
    async def start_service(self):
        """Start the continuous crawler service"""
        logger.info("🚀 Starting Continuous Crawler Service")
        self.is_running = True
        
        # Start stats sender if available
        if self.stats_sender:
            try:
                await self.stats_sender.start()
                logger.info("📊 Stats sender started")
            except Exception as e:
                logger.warning(f"Failed to start stats sender: {e}")
        
        try:
            while self.is_running:
                try:
                    # Clean up completed executions
                    self.resource_manager.cleanup_completed_executions()
                    
                    # Get targets ready for crawling
                    targets = await self._get_targets_for_crawling()
                    
                    if targets and self.resource_manager.can_start_execution():
                        # Execute crawl
                        result = await self._execute_crawl(targets)
                        self.execution_history.append(result)
                        
                        # Send notification if execution failed
                        if result.status == ExecutionStatus.FAILED:
                            await self._send_notification(
                                'execution_failure',
                                f'Crawl Execution Failed',
                                f'Execution {result.execution_id} failed: {result.error_message}',
                                {'execution_id': result.execution_id, 'targets_count': len(targets)}
                            )
                    
                    # Wait before next check
                    await asyncio.sleep(60)  # Check every minute
                    
                except Exception as e:
                    logger.error(f"Error in service loop: {e}")
                    await self._send_notification(
                        'service_failure',
                        'Continuous Crawler Service Error',
                        f'Service encountered an error: {str(e)}',
                        {'error': str(e)}
                    )
                    await asyncio.sleep(300)  # Wait 5 minutes before retrying
                    
        except KeyboardInterrupt:
            logger.info("🛑 Service interrupted by user")
        except Exception as e:
            logger.error(f"💥 Service crashed: {e}")
            await self._send_notification(
                'service_failure',
                'Continuous Crawler Service Crashed',
                f'Service crashed: {str(e)}',
                {'error': str(e)}
            )
        finally:
            self.is_running = False
            logger.info("🛑 Continuous Crawler Service stopped")
    
    def stop_service(self):
        """Stop the continuous crawler service"""
        logger.info("🛑 Stopping Continuous Crawler Service")
        self.is_running = False
        
        # Stop stats sender if available
        if self.stats_sender:
            try:
                asyncio.create_task(self.stats_sender.stop())
                logger.info("📊 Stats sender stopped")
            except Exception as e:
                logger.warning(f"Failed to stop stats sender: {e}")
        
        # Stop all active executions
        with self.resource_manager.execution_lock:
            for execution_id in list(self.resource_manager.active_executions.keys()):
                self.resource_manager.stop_execution(execution_id)
    
    def get_service_status(self) -> Dict[str, Any]:
        """Get current service status"""
        return {
            'is_running': self.is_running,
            'active_executions': len(self.resource_manager.active_executions),
            'max_concurrent': self.config.max_concurrent_executions,
            'execution_history_count': len(self.execution_history),
            'config': asdict(self.config),
            'system_memory_percent': psutil.virtual_memory().percent,
            'system_cpu_percent': psutil.cpu_percent(interval=1)
        }


def signal_handler(signum, frame):
    """Handle shutdown signals"""
    logger.info(f"Received signal {signum}, shutting down...")
    if 'service' in globals():
        service.stop_service()
    sys.exit(0)


async def main():
    """Main entry point"""
    parser = argparse.ArgumentParser(description='Continuous Crawler Service')
    parser.add_argument('--config', default='config.yaml', help='Configuration file path')
    parser.add_argument('--daemon', action='store_true', help='Run as daemon')
    
    args = parser.parse_args()
    
    # Setup signal handlers
    signal.signal(signal.SIGINT, signal_handler)
    signal.signal(signal.SIGTERM, signal_handler)
    
    # Initialize and start service
    global service
    service = ContinuousCrawlerService(args.config)
    
    try:
        await service.start_service()
    except KeyboardInterrupt:
        logger.info("Service interrupted")
    finally:
        service.stop_service()


if __name__ == "__main__":
    import argparse
    asyncio.run(main())
