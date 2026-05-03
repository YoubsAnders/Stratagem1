#!/usr/bin/env python3
"""
Script to start the Unified Crawler API with proper logging to file
"""

import logging
import sys
import os
from datetime import datetime
from utils.improved_logging_config import setup_service_logging

# Setup logging with rotation
log_filename = setup_service_logging("unified_api", "INFO")

logger = logging.getLogger(__name__)
logger.info(f"🚀 Starting Unified Crawler API with rotating logs: {log_filename}")

# Import and run the API
try:
    from api.unified_crawler_api import app
    logger.info("✅ API module imported successfully")
    
    if __name__ == '__main__':
        logger.info("🌐 Starting Flask development server...")
        app.run(host='0.0.0.0', port=5002, debug=True)
        
except Exception as e:
    logger.error(f"❌ Failed to start API: {e}")
    sys.exit(1)
