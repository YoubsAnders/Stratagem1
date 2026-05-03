#!/bin/bash

# StratagemAI Crawler API Startup Script
# This script manages the crawler API service with health checks and auto-restart

set -e

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
CRAWLER_DIR="$PROJECT_ROOT/../stratagem-crawler-v3.1"
API_FILE="$CRAWLER_DIR/api/unified_crawler_api.py"
PID_FILE="$PROJECT_ROOT/storage/logs/crawler_api.pid"
LOG_FILE="$PROJECT_ROOT/storage/logs/crawler_api.log"
HEALTH_CHECK_URL="http://localhost:5002/api/crawl-health"
MAX_RESTART_ATTEMPTS=5
RESTART_DELAY=10

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Logging functions
log_info() {
    echo -e "${BLUE}[INFO]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1" | tee -a "$LOG_FILE"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1" | tee -a "$LOG_FILE"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1" | tee -a "$LOG_FILE"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1" | tee -a "$LOG_FILE"
}

# Check if crawler directory exists
check_crawler_directory() {
    if [ ! -d "$CRAWLER_DIR" ]; then
        log_error "Crawler directory not found: $CRAWLER_DIR"
        exit 1
    fi
    
    if [ ! -f "$API_FILE" ]; then
        log_error "Crawler API file not found: $API_FILE"
        exit 1
    fi
    
    log_info "Crawler directory verified: $CRAWLER_DIR"
}

# Check if port 5002 is available
check_port_availability() {
    if lsof -i :5002 >/dev/null 2>&1; then
        log_warning "Port 5002 is already in use"
        return 1
    fi
    return 0
}

# Kill existing process if running
kill_existing_process() {
    if [ -f "$PID_FILE" ]; then
        local pid=$(cat "$PID_FILE")
        if ps -p "$pid" > /dev/null 2>&1; then
            log_info "Stopping existing crawler API process (PID: $pid)"
            kill "$pid" 2>/dev/null || true
            sleep 2
            
            # Force kill if still running
            if ps -p "$pid" > /dev/null 2>&1; then
                log_warning "Force killing process $pid"
                kill -9 "$pid" 2>/dev/null || true
            fi
        fi
        rm -f "$PID_FILE"
    fi
}

# Start the crawler API
start_crawler_api() {
    log_info "Starting crawler API service..."
    
    # Change to crawler directory
    cd "$CRAWLER_DIR"
    
    # Activate virtual environment if it exists
    if [ -d "venv" ]; then
        log_info "Activating virtual environment..."
        source venv/bin/activate
    fi
    
    # Start the API in background
    nohup python3 "$API_FILE" > "$LOG_FILE" 2>&1 &
    local pid=$!
    
    # Save PID
    echo "$pid" > "$PID_FILE"
    
    log_info "Crawler API started with PID: $pid"
    
    # Wait a moment for startup
    sleep 3
    
    # Verify it's running
    if ps -p "$pid" > /dev/null 2>&1; then
        log_success "Crawler API process is running (PID: $pid)"
        return 0
    else
        log_error "Failed to start crawler API process"
        return 1
    fi
}

# Health check function
health_check() {
    local max_attempts=10
    local attempt=1
    
    log_info "Performing health check..."
    
    while [ $attempt -le $max_attempts ]; do
        if curl -s -f "$HEALTH_CHECK_URL" >/dev/null 2>&1; then
            log_success "Health check passed (attempt $attempt/$max_attempts)"
            return 0
        fi
        
        log_info "Health check failed (attempt $attempt/$max_attempts), retrying in 2 seconds..."
        sleep 2
        ((attempt++))
    done
    
    log_error "Health check failed after $max_attempts attempts"
    return 1
}

# Monitor the service
monitor_service() {
    local restart_count=0
    
    log_info "Starting service monitoring..."
    
    while true; do
        if [ -f "$PID_FILE" ]; then
            local pid=$(cat "$PID_FILE")
            
            if ! ps -p "$pid" > /dev/null 2>&1; then
                log_error "Crawler API process died (PID: $pid)"
                
                if [ $restart_count -lt $MAX_RESTART_ATTEMPTS ]; then
                    ((restart_count++))
                    log_info "Restarting service (attempt $restart_count/$MAX_RESTART_ATTEMPTS)..."
                    
                    sleep $RESTART_DELAY
                    start_crawler_api
                    
                    if [ $? -eq 0 ]; then
                        health_check
                        if [ $? -eq 0 ]; then
                            restart_count=0  # Reset counter on successful restart
                        fi
                    fi
                else
                    log_error "Max restart attempts reached. Service monitoring stopped."
                    exit 1
                fi
            else
                # Process is running, do a health check every 30 seconds
                sleep 30
                if ! health_check; then
                    log_warning "Health check failed, but process is still running"
                fi
            fi
        else
            log_error "PID file not found, restarting service..."
            start_crawler_api
            sleep 5
        fi
    done
}

# Stop the service
stop_service() {
    log_info "Stopping crawler API service..."
    
    if [ -f "$PID_FILE" ]; then
        local pid=$(cat "$PID_FILE")
        if ps -p "$pid" > /dev/null 2>&1; then
            log_info "Stopping process $pid"
            kill "$pid"
            
            # Wait for graceful shutdown
            local count=0
            while ps -p "$pid" > /dev/null 2>&1 && [ $count -lt 10 ]; do
                sleep 1
                ((count++))
            done
            
            # Force kill if still running
            if ps -p "$pid" > /dev/null 2>&1; then
                log_warning "Force killing process $pid"
                kill -9 "$pid"
            fi
        fi
        rm -f "$PID_FILE"
    fi
    
    log_success "Crawler API service stopped"
}

# Status check
check_status() {
    if [ -f "$PID_FILE" ]; then
        local pid=$(cat "$PID_FILE")
        if ps -p "$pid" > /dev/null 2>&1; then
            if health_check; then
                log_success "Crawler API is running and healthy (PID: $pid)"
                return 0
            else
                log_warning "Crawler API is running but unhealthy (PID: $pid)"
                return 1
            fi
        else
            log_error "Crawler API is not running (stale PID file)"
            return 1
        fi
    else
        log_error "Crawler API is not running (no PID file)"
        return 1
    fi
}

# Main function
main() {
    # Create logs directory
    mkdir -p "$(dirname "$LOG_FILE")"
    
    case "${1:-start}" in
        "start")
            check_crawler_directory
            kill_existing_process
            start_crawler_api
            
            if [ $? -eq 0 ]; then
                health_check
                if [ $? -eq 0 ]; then
                    log_success "Crawler API service started successfully!"
                    log_info "Service is running on http://localhost:5002"
                    log_info "Health check endpoint: $HEALTH_CHECK_URL"
                    log_info "Logs: $LOG_FILE"
                    log_info "PID file: $PID_FILE"
                else
                    log_error "Service started but health check failed"
                    exit 1
                fi
            else
                log_error "Failed to start crawler API service"
                exit 1
            fi
            ;;
        "stop")
            stop_service
            ;;
        "restart")
            stop_service
            sleep 2
            main start
            ;;
        "status")
            check_status
            ;;
        "monitor")
            check_crawler_directory
            kill_existing_process
            start_crawler_api
            
            if [ $? -eq 0 ]; then
                health_check
                if [ $? -eq 0 ]; then
                    log_success "Starting service monitoring..."
                    monitor_service
                else
                    log_error "Service started but health check failed"
                    exit 1
                fi
            else
                log_error "Failed to start crawler API service"
                exit 1
            fi
            ;;
        *)
            echo "Usage: $0 {start|stop|restart|status|monitor}"
            echo ""
            echo "Commands:"
            echo "  start   - Start the crawler API service"
            echo "  stop    - Stop the crawler API service"
            echo "  restart - Restart the crawler API service"
            echo "  status  - Check the status of the service"
            echo "  monitor - Start the service with monitoring and auto-restart"
            exit 1
            ;;
    esac
}

# Run main function
main "$@"
