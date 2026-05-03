#!/bin/bash
# StratagemAI Complete Log Monitor
# Monitors both continuous crawler service logs and detailed production_main logs

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
PURPLE='\033[0;35m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

print_header() {
    echo -e "${CYAN}========================================${NC}"
    echo -e "${CYAN}  StratagemAI Complete Log Monitor${NC}"
    echo -e "${CYAN}========================================${NC}"
    echo ""
}

print_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Get current directory
CURRENT_DIR=$(dirname "$(realpath "$0")")
cd "$CURRENT_DIR" || exit 1

# Log file paths
CONTINUOUS_LOG="logs/continuous_crawler.log"
CRAWLER_LOG="logs/crawler_$(date +%Y%m%d).log"
API_LOG="logs/unified_api_$(date +%Y%m%d).log"

print_header

# Check which logs exist
print_info "Checking available log files..."

if [ -f "$CONTINUOUS_LOG" ]; then
    print_success "✅ Continuous crawler log: $CONTINUOUS_LOG"
    CONTINUOUS_SIZE=$(du -h "$CONTINUOUS_LOG" | cut -f1)
    print_info "   Size: $CONTINUOUS_SIZE"
else
    print_warning "⚠️  Continuous crawler log not found: $CONTINUOUS_LOG"
fi

if [ -f "$CRAWLER_LOG" ]; then
    print_success "✅ Detailed crawler log: $CRAWLER_LOG"
    CRAWLER_SIZE=$(du -h "$CRAWLER_LOG" | cut -f1)
    print_info "   Size: $CRAWLER_SIZE"
else
    print_warning "⚠️  Detailed crawler log not found: $CRAWLER_LOG"
fi

if [ -f "$API_LOG" ]; then
    print_success "✅ Unified API log: $API_LOG"
    API_SIZE=$(du -h "$API_LOG" | cut -f1)
    print_info "   Size: $API_SIZE"
else
    print_warning "⚠️  Unified API log not found: $API_LOG"
fi

echo ""
print_info "Available monitoring options:"
echo "  1. Monitor continuous crawler service logs"
echo "  2. Monitor detailed production_main logs"
echo "  3. Monitor unified API logs"
echo "  4. Monitor all logs (multiplexed)"
echo "  5. Show recent activity from all logs"
echo "  6. Exit"
echo ""

read -p "Choose an option (1-6): " choice

case $choice in
    1)
        print_info "Monitoring continuous crawler service logs..."
        print_info "Press Ctrl+C to stop"
        echo ""
        if [ -f "$CONTINUOUS_LOG" ]; then
            tail -f "$CONTINUOUS_LOG"
        else
            print_error "Continuous crawler log not found!"
        fi
        ;;
    2)
        print_info "Monitoring detailed production_main logs..."
        print_info "Press Ctrl+C to stop"
        echo ""
        if [ -f "$CRAWLER_LOG" ]; then
            tail -f "$CRAWLER_LOG"
        else
            print_error "Detailed crawler log not found!"
        fi
        ;;
    3)
        print_info "Monitoring unified API logs..."
        print_info "Press Ctrl+C to stop"
        echo ""
        if [ -f "$API_LOG" ]; then
            tail -f "$API_LOG"
        else
            print_error "Unified API log not found!"
        fi
        ;;
    4)
        print_info "Monitoring all logs (multiplexed)..."
        print_info "Press Ctrl+C to stop"
        echo ""
        
        # Create temporary files for each log
        TEMP_DIR="/tmp/stratagemai_logs_$$"
        mkdir -p "$TEMP_DIR"
        
        # Function to clean up on exit
        cleanup() {
            rm -rf "$TEMP_DIR"
            exit 0
        }
        trap cleanup INT TERM
        
        # Start tail processes for each log file
        if [ -f "$CONTINUOUS_LOG" ]; then
            tail -f "$CONTINUOUS_LOG" | sed 's/^/[CONTINUOUS] /' > "$TEMP_DIR/continuous" &
        fi
        
        if [ -f "$CRAWLER_LOG" ]; then
            tail -f "$CRAWLER_LOG" | sed 's/^/[DETAILED] /' > "$TEMP_DIR/crawler" &
        fi
        
        if [ -f "$API_LOG" ]; then
            tail -f "$API_LOG" | sed 's/^/[API] /' > "$TEMP_DIR/api" &
        fi
        
        # Wait a moment for processes to start
        sleep 1
        
        # Monitor all logs
        tail -f "$TEMP_DIR"/* 2>/dev/null || {
            print_error "No log files available for monitoring"
            cleanup
        }
        ;;
    5)
        print_info "Recent activity from all logs:"
        echo ""
        
        if [ -f "$CONTINUOUS_LOG" ]; then
            echo -e "${PURPLE}=== CONTINUOUS CRAWLER SERVICE (Last 20 lines) ===${NC}"
            tail -20 "$CONTINUOUS_LOG"
            echo ""
        fi
        
        if [ -f "$CRAWLER_LOG" ]; then
            echo -e "${PURPLE}=== DETAILED PRODUCTION_MAIN (Last 20 lines) ===${NC}"
            tail -20 "$CRAWLER_LOG"
            echo ""
        fi
        
        if [ -f "$API_LOG" ]; then
            echo -e "${PURPLE}=== UNIFIED API (Last 20 lines) ===${NC}"
            tail -20 "$API_LOG"
            echo ""
        fi
        ;;
    6)
        print_info "Exiting..."
        exit 0
        ;;
    *)
        print_error "Invalid option. Please choose 1-6."
        exit 1
        ;;
esac
