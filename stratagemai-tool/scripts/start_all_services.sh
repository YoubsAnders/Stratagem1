#!/bin/bash

# StratagemAI Complete Service Startup Script
# This script starts all required services for the StratagemAI platform

set -e

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
CRAWLER_API_SCRIPT="$SCRIPT_DIR/start_crawler_api.sh"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Logging functions
log_info() {
    echo -e "${BLUE}[INFO]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $(date '+%Y-%m-%d %H:%M:%S') - $1"
}

# Check if Docker is running
check_docker() {
    if ! docker info >/dev/null 2>&1; then
        log_error "Docker is not running. Please start Docker first."
        exit 1
    fi
    log_success "Docker is running"
}

# Start Laravel services (database, redis, etc.)
start_laravel_services() {
    log_info "Starting Laravel services..."
    
    cd "$PROJECT_ROOT"
    
    # Check if docker-compose.yml exists
    if [ ! -f "docker-compose.yml" ]; then
        log_error "docker-compose.yml not found in $PROJECT_ROOT"
        return 1
    fi
    
    # Start core services
    log_info "Starting core infrastructure services..."
    docker compose up -d db redis mongodb rabbitmq
    
    # Wait for services to be ready
    log_info "Waiting for services to be ready..."
    sleep 10
    
    # Start Laravel application
    log_info "Starting Laravel application..."
    docker compose up -d app
    
    # Start queue workers
    log_info "Starting queue workers..."
    docker compose up -d queue-worker-default queue-worker-high queue-worker-ai queue-worker-notifications
    
    # Start scheduler
    log_info "Starting scheduler..."
    docker compose up -d scheduler
    
    log_success "Laravel services started successfully"
}

# Start crawler API service
start_crawler_api() {
    log_info "Starting crawler API service..."
    
    if [ ! -f "$CRAWLER_API_SCRIPT" ]; then
        log_error "Crawler API script not found: $CRAWLER_API_SCRIPT"
        return 1
    fi
    
    bash "$CRAWLER_API_SCRIPT" start
    
    if [ $? -eq 0 ]; then
        log_success "Crawler API service started successfully"
    else
        log_error "Failed to start crawler API service"
        return 1
    fi
}

# Start crawler coordinator and workers
start_crawler_services() {
    log_info "Starting crawler coordinator and workers..."
    
    cd "$PROJECT_ROOT"
    
    # Start crawler coordinator
    log_info "Starting crawler coordinator..."
    docker compose up -d crawler-coordinator
    
    # Start crawler workers
    log_info "Starting crawler workers..."
    docker compose up -d crawler-worker
    
    log_success "Crawler services started successfully"
}

# Start nginx
start_nginx() {
    log_info "Starting nginx..."
    
    cd "$PROJECT_ROOT"
    docker compose up -d nginx
    
    log_success "Nginx started successfully"
}

# Health check all services
health_check_all() {
    log_info "Performing health checks..."
    
    local all_healthy=true
    
    # Check Laravel application
    if curl -s -f "http://localhost" >/dev/null 2>&1; then
        log_success "✅ Laravel application is healthy"
    else
        log_warning "⚠️  Laravel application health check failed"
        all_healthy=false
    fi
    
    # Check crawler API
    if curl -s -f "http://localhost:5002/api/crawl-health" >/dev/null 2>&1; then
        log_success "✅ Crawler API is healthy"
    else
        log_warning "⚠️  Crawler API health check failed"
        all_healthy=false
    fi
    
    # Check Docker services
    cd "$PROJECT_ROOT"
    local running_services=$(docker compose ps --services --filter "status=running" | wc -l)
    local total_services=$(docker compose ps --services | wc -l)
    
    log_info "Docker services: $running_services/$total_services running"
    
    if [ $all_healthy = true ]; then
        log_success "🎉 All services are healthy!"
        return 0
    else
        log_warning "⚠️  Some services failed health checks"
        return 1
    fi
}

# Show service status
show_status() {
    log_info "Service Status Summary:"
    echo ""
    
    # Docker services
    cd "$PROJECT_ROOT"
    echo "🐳 Docker Services:"
    docker compose ps
    echo ""
    
    # Crawler API
    echo "🐍 Crawler API Service:"
    if curl -s -f "http://localhost:5002/api/crawl-health" >/dev/null 2>&1; then
        echo "  ✅ Running on http://localhost:5002"
    else
        echo "  ❌ Not running"
    fi
    echo ""
    
    # URLs
    echo "🌐 Service URLs:"
    echo "  • Laravel Application: http://localhost"
    echo "  • Crawler API: http://localhost:5002"
    echo "  • Crawler Health: http://localhost:5002/api/crawl-health"
    echo ""
}

# Stop all services
stop_all_services() {
    log_info "Stopping all services..."
    
    # Stop crawler API
    if [ -f "$CRAWLER_API_SCRIPT" ]; then
        bash "$CRAWLER_API_SCRIPT" stop
    fi
    
    # Stop Docker services
    cd "$PROJECT_ROOT"
    docker compose down
    
    log_success "All services stopped"
}

# Main function
main() {
    case "${1:-start}" in
        "start")
            log_info "🚀 Starting StratagemAI services..."
            
            check_docker
            start_laravel_services
            start_crawler_api
            start_crawler_services
            start_nginx
            
            sleep 5
            health_check_all
            
            show_status
            
            log_success "🎉 StratagemAI services started successfully!"
            ;;
        "stop")
            stop_all_services
            ;;
        "restart")
            stop_all_services
            sleep 3
            main start
            ;;
        "status")
            show_status
            ;;
        "health")
            health_check_all
            ;;
        *)
            echo "Usage: $0 {start|stop|restart|status|health}"
            echo ""
            echo "Commands:"
            echo "  start   - Start all StratagemAI services"
            echo "  stop    - Stop all services"
            echo "  restart - Restart all services"
            echo "  status  - Show service status"
            echo "  health  - Perform health checks"
            exit 1
            ;;
    esac
}

# Run main function
main "$@"
