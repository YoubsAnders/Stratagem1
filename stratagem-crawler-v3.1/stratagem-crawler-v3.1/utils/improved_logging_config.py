"""
Improved logging configuration with proper log rotation for StratagemAI Crawler v3.1
"""

import logging
import logging.handlers
import os
from datetime import datetime


def setup_rotating_logging(level: str = "INFO", max_bytes: int = 50*1024*1024, backup_count: int = 5) -> None:
    """Setup logging configuration with rotation"""
    
    # Create logs directory if it doesn't exist
    os.makedirs('logs', exist_ok=True)
    
    # Configure logging format
    log_format = '%(asctime)s - %(name)s - %(levelname)s - %(message)s'
    
    # Create rotating file handler
    rotating_handler = logging.handlers.RotatingFileHandler(
        f'logs/crawler_{datetime.now().strftime("%Y%m%d")}.log',
        maxBytes=max_bytes,
        backupCount=backup_count
    )
    rotating_handler.setFormatter(logging.Formatter(log_format))
    
    # Create console handler
    console_handler = logging.StreamHandler()
    console_handler.setFormatter(logging.Formatter(log_format))
    
    # Configure root logger
    root_logger = logging.getLogger()
    root_logger.setLevel(getattr(logging, level.upper()))
    root_logger.handlers.clear()  # Clear existing handlers
    root_logger.addHandler(rotating_handler)
    root_logger.addHandler(console_handler)
    
    # Set specific logger levels
    logging.getLogger('aiohttp').setLevel(logging.WARNING)
    logging.getLogger('asyncio').setLevel(logging.WARNING)
    logging.getLogger('urllib3').setLevel(logging.WARNING)


def setup_service_logging(service_name: str, level: str = "INFO", max_bytes: int = 50*1024*1024, backup_count: int = 5) -> None:
    """Setup logging for a specific service with rotation"""
    
    # Create logs directory if it doesn't exist
    os.makedirs('logs', exist_ok=True)
    
    # Configure logging format
    log_format = '%(asctime)s - %(name)s - %(levelname)s - %(message)s'
    
    # Create rotating file handler for the service
    log_filename = f'logs/{service_name}_{datetime.now().strftime("%Y%m%d")}.log'
    rotating_handler = logging.handlers.RotatingFileHandler(
        log_filename,
        maxBytes=max_bytes,
        backupCount=backup_count
    )
    rotating_handler.setFormatter(logging.Formatter(log_format))
    
    # Create console handler
    console_handler = logging.StreamHandler()
    console_handler.setFormatter(logging.Formatter(log_format))
    
    # Configure root logger
    root_logger = logging.getLogger()
    root_logger.setLevel(getattr(logging, level.upper()))
    root_logger.handlers.clear()  # Clear existing handlers
    root_logger.addHandler(rotating_handler)
    root_logger.addHandler(console_handler)
    
    # Set specific logger levels
    logging.getLogger('aiohttp').setLevel(logging.WARNING)
    logging.getLogger('asyncio').setLevel(logging.WARNING)
    logging.getLogger('urllib3').setLevel(logging.WARNING)
    
    return log_filename
