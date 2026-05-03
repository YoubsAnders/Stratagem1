"""
System-Wide Cooldown Manager for StratagemAI v3.1
=================================================

This module implements system-wide cooldown mechanisms that can pause
the entire crawler service and resume it after a period of time.
"""

import json
import time
import logging
from typing import Dict, Any, Optional, List
from dataclasses import dataclass, asdict
from pathlib import Path

logger = logging.getLogger(__name__)


@dataclass
class SystemCooldownState:
    """Represents the current state of system cooldown"""
    is_active: bool = False
    cooldown_start_time: float = 0.0
    cooldown_end_time: float = 0.0
    cooldown_duration: int = 0
    cooldown_reason: str = ""
    consecutive_failures: int = 0
    total_failures: int = 0
    escalation_level: int = 0
    last_cycle_time: float = 0.0
    last_success_time: float = 0.0


class SystemCooldownManager:
    """Manages system-wide cooldown mechanisms"""
    
    def __init__(self, config):
        self.config = config
        self.state = SystemCooldownState()
        self.state_file = Path(config.cooldown_state_file)
        
        # Load persisted state if available
        if config.persist_cooldown_state:
            self._load_state()
    
    def _load_state(self) -> None:
        """Load cooldown state from file"""
        try:
            if self.state_file.exists():
                with open(self.state_file, 'r') as f:
                    data = json.load(f)
                    self.state = SystemCooldownState(**data)
                    
                # Check if cooldown has expired
                if self.state.is_active and time.time() >= self.state.cooldown_end_time:
                    logger.info("🔄 System cooldown expired, resuming service")
                    self._clear_cooldown()
                elif self.state.is_active:
                    remaining = int(self.state.cooldown_end_time - time.time())
                    logger.warning(f"🛑 System cooldown active, {remaining}s remaining")
                    
        except Exception as e:
            logger.error(f"❌ Error loading cooldown state: {e}")
            self.state = SystemCooldownState()
    
    def _save_state(self) -> None:
        """Save cooldown state to file"""
        try:
            if self.config.persist_cooldown_state:
                self.state_file.parent.mkdir(parents=True, exist_ok=True)
                with open(self.state_file, 'w') as f:
                    json.dump(asdict(self.state), f, indent=2)
        except Exception as e:
            logger.error(f"❌ Error saving cooldown state: {e}")
    
    def _clear_cooldown(self) -> None:
        """Clear the current cooldown state"""
        self.state.is_active = False
        self.state.cooldown_start_time = 0.0
        self.state.cooldown_end_time = 0.0
        self.state.cooldown_duration = 0
        self.state.cooldown_reason = ""
        self.state.consecutive_failures = 0
        self.state.escalation_level = 0
        self._save_state()
    
    def _trigger_cooldown(self, reason: str, duration: int) -> None:
        """Trigger system-wide cooldown"""
        current_time = time.time()
        
        # Apply escalation if enabled
        if self.config.escalation_enabled and self.state.escalation_level > 0:
            duration = int(duration * (self.config.escalation_multiplier ** self.state.escalation_level))
            duration = min(duration, self.config.max_cooldown_duration)
        
        self.state.is_active = True
        self.state.cooldown_start_time = current_time
        self.state.cooldown_end_time = current_time + duration
        self.state.cooldown_duration = duration
        self.state.cooldown_reason = reason
        self.state.escalation_level += 1
        
        self._save_state()
        
        logger.warning(f"🛑 SYSTEM COOLDOWN TRIGGERED: {reason}")
        logger.warning(f"   Duration: {duration}s ({duration/3600:.1f} hours)")
        logger.warning(f"   Escalation Level: {self.state.escalation_level}")
        logger.warning(f"   Service will resume at: {time.ctime(self.state.cooldown_end_time)}")
    
    def record_cycle_start(self) -> None:
        """Record the start of a new crawling cycle"""
        self.state.last_cycle_time = time.time()
    
    def record_cycle_success(self) -> None:
        """Record a successful crawling cycle"""
        self.state.last_success_time = time.time()
        self.state.consecutive_failures = 0  # Reset consecutive failures
        # Don't reset total_failures - keep track of historical failures
        self.state.escalation_level = 0
        
        # Clear cooldown if it was active
        if self.state.is_active:
            logger.info("✅ System cooldown cleared due to successful cycle")
            self._clear_cooldown()
        else:
            self._save_state()
    
    def record_critical_service_failure(self, service_name: str, failure_reason: str = "Critical service failure") -> None:
        """Record a critical service failure and trigger immediate system cooldown"""
        if service_name not in self.config.critical_services:
            logger.warning(f"⚠️ Service {service_name} is not marked as critical, treating as regular failure")
            self.record_cycle_failure(failure_reason)
            return
        
        logger.critical(f"🚨 CRITICAL SERVICE FAILURE: {service_name}")
        logger.critical(f"   Reason: {failure_reason}")
        logger.critical(f"   Triggering immediate system cooldown")
        
        # Trigger immediate system cooldown for critical service failure
        cooldown_duration = self.config.critical_service_cooldown_duration
        reason = f"Critical service failure: {service_name} - {failure_reason}"
        
        self._trigger_cooldown(reason, cooldown_duration)
        
        # Also increment failure counts
        self.state.consecutive_failures += 1
        self.state.total_failures += 1
        self._save_state()
    
    def is_critical_service(self, service_name: str) -> bool:
        """Check if a service is marked as critical"""
        return service_name in self.config.critical_services
    
    def get_critical_services(self) -> List[str]:
        """Get list of critical services"""
        return self.config.critical_services.copy()
    
    def record_cycle_failure(self, failure_reason: str = "Unknown") -> None:
        """Record a failed crawling cycle"""
        self.state.consecutive_failures += 1
        self.state.total_failures += 1
        
        logger.warning(f"❌ Crawling cycle failed: {failure_reason}")
        logger.warning(f"   Consecutive failures: {self.state.consecutive_failures}")
        logger.warning(f"   Total failures: {self.state.total_failures}")
        
        # Check if we should trigger cooldown
        should_cooldown = False
        cooldown_reason = ""
        cooldown_duration = 0
        
        if self.state.consecutive_failures >= self.config.consecutive_cycle_failures:
            should_cooldown = True
            cooldown_reason = f"Consecutive cycle failures ({self.state.consecutive_failures})"
            cooldown_duration = self.config.short_cooldown
            
        elif self.state.total_failures >= self.config.system_failure_threshold:
            should_cooldown = True
            cooldown_reason = f"System failure threshold reached ({self.state.total_failures})"
            cooldown_duration = self.config.medium_cooldown
        
        if should_cooldown:
            self._trigger_cooldown(cooldown_reason, cooldown_duration)
        else:
            self._save_state()
    
    def is_service_paused(self) -> bool:
        """Check if the service is currently paused due to cooldown"""
        if not self.state.is_active:
            return False
        
        current_time = time.time()
        if current_time >= self.state.cooldown_end_time:
            logger.info("🔄 System cooldown expired, resuming service")
            self._clear_cooldown()
            return False
        
        return True
    
    def get_cooldown_status(self) -> Dict[str, Any]:
        """Get current cooldown status"""
        current_time = time.time()
        
        if not self.state.is_active:
            return {
                'is_active': False,
                'consecutive_failures': self.state.consecutive_failures,
                'total_failures': self.state.total_failures,
                'escalation_level': self.state.escalation_level,
                'last_success_time': self.state.last_success_time,
                'last_cycle_time': self.state.last_cycle_time
            }
        
        remaining = int(self.state.cooldown_end_time - current_time)
        
        return {
            'is_active': True,
            'cooldown_reason': self.state.cooldown_reason,
            'cooldown_duration': self.state.cooldown_duration,
            'remaining_seconds': remaining,
            'remaining_hours': remaining / 3600,
            'cooldown_end_time': self.state.cooldown_end_time,
            'escalation_level': self.state.escalation_level,
            'consecutive_failures': self.state.consecutive_failures,
            'total_failures': self.state.total_failures
        }
    
    def force_resume(self) -> None:
        """Force resume the service (manual override)"""
        logger.warning("🔧 Manual service resume requested")
        self._clear_cooldown()
    
    def force_cooldown(self, duration: int, reason: str = "Manual cooldown") -> None:
        """Force trigger a cooldown (manual override)"""
        logger.warning(f"🔧 Manual cooldown triggered: {reason}")
        self._trigger_cooldown(reason, duration)
    
    def get_service_status(self) -> str:
        """Get human-readable service status"""
        if self.is_service_paused():
            status = self.get_cooldown_status()
            return f"PAUSED - {status['cooldown_reason']} ({status['remaining_hours']:.1f}h remaining)"
        else:
            return "RUNNING"
    
    def should_skip_cycle(self) -> bool:
        """Check if the current cycle should be skipped due to cooldown"""
        return self.is_service_paused()
    
    def log_status(self) -> None:
        """Log current system status"""
        status = self.get_cooldown_status()
        
        if status['is_active']:
            logger.warning(f"🛑 SYSTEM STATUS: {self.get_service_status()}")
        else:
            logger.info(f"✅ SYSTEM STATUS: {self.get_service_status()}")
            logger.info(f"   Consecutive failures: {status['consecutive_failures']}")
            logger.info(f"   Total failures: {status['total_failures']}")
            logger.info(f"   Escalation level: {status['escalation_level']}")
