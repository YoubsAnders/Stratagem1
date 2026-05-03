#!/bin/bash

# Script to clean up old log files
# This script removes log files older than specified days

LOGS_DIR="/var/www/stratagem-crawler/logs"
DAYS_TO_KEEP=${1:-3}  # Default to 3 days if no argument provided

echo "$(date): Starting log cleanup - keeping logs for last $DAYS_TO_KEEP days"

# Count files before cleanup
FILES_BEFORE=$(find "$LOGS_DIR" -name "*.log*" -type f | wc -l)
SIZE_BEFORE=$(du -sh "$LOGS_DIR" 2>/dev/null | cut -f1)

# Remove log files older than specified days
find "$LOGS_DIR" -name "*.log*" -type f -mtime +$DAYS_TO_KEEP -delete

# Remove empty directories
find "$LOGS_DIR" -type d -empty -delete 2>/dev/null || true

# Count files after cleanup
FILES_AFTER=$(find "$LOGS_DIR" -name "*.log*" -type f | wc -l)
SIZE_AFTER=$(du -sh "$LOGS_DIR" 2>/dev/null | cut -f1)

echo "$(date): Cleanup complete"
echo "Files before: $FILES_BEFORE, after: $FILES_AFTER"
echo "Directory size before: $SIZE_BEFORE, after: $SIZE_AFTER"

# Log the cleanup action
echo "$(date): Log cleanup completed - removed $((FILES_BEFORE - FILES_AFTER)) files" >> "$LOGS_DIR/cleanup.log"
