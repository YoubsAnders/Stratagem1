#!/bin/bash
# StratagemAI Health Monitor
# Automatically restarts services if they fail
set -e
API_PORT=${STRATAGEM_API_PORT:-5002}
LOG_FILE="logs/health_monitor.log"
log_message() { echo "$(date): $1" | tee -a "$LOG_FILE"; }
log_message "Health monitor started"
while true; do
    if ! curl -s http://localhost:$API_PORT/api/health > /dev/null 2>&1; then
        log_message "API health check failed, restarting..."
        ./manage_services.sh restart
        sleep 10
    fi
    if ! pgrep -f "continuous_crawler_service.py" > /dev/null 2>&1; then
        log_message "Continuous crawler not running, restarting..."
        ./manage_services.sh start
        sleep 5
    fi
    sleep 300
done
