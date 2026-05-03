#!/bin/bash
# Script to monitor the Unified Crawler API logs in real-time

LOG_FILE="/Users/mbutuhescarter/Code/projects/StratagemAI/stratagem-crawler-v3.1/logs/unified_api_$(date +%Y%m%d).log"

echo "🔍 Monitoring Unified Crawler API logs..."
echo "📁 Log file: $LOG_FILE"
echo "📊 Press Ctrl+C to stop monitoring"
echo "=================================="

if [ ! -f "$LOG_FILE" ]; then
    echo "⚠️  Log file not found: $LOG_FILE"
    echo "💡 Make sure the API is running with logging enabled"
    exit 1
fi

# Monitor the log file in real-time
tail -f "$LOG_FILE"
