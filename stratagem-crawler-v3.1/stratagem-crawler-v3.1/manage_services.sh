#!/bin/bash
# StratagemAI Crawler Service Management Script

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

print_status() {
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

VENV_PYTHON="$CURRENT_DIR/venv/bin/python"
API_PID_FILE="logs/api.pid"
CONTINUOUS_PID_FILE="logs/continuous_crawler.pid"
API_LOG_FILE="logs/unified_api_$(date +%Y%m%d).log"
CONTINUOUS_LOG_FILE="logs/continuous_crawler.log"
SUPERVISOR_CONFIG="$CURRENT_DIR/supervisor/supervisord.conf"

# Check if supervisor is installed and configured
use_supervisor=false
if command -v supervisorctl &> /dev/null && [ -f "/etc/supervisor/conf.d/stratagemai-unified-api.conf" ]; then
    use_supervisor=true
    print_status "Using system supervisor..."
elif [ -f "$SUPERVISOR_CONFIG" ]; then
    use_supervisor=true
    print_status "Using local supervisor..."
else
    print_warning "Supervisor configuration not found. Services may be running manually."
fi

# Function to check if a process is running
is_running() {
    local pid_file=$1
    if [ -f "$pid_file" ]; then
        local pid=$(cat "$pid_file")
        if ps -p "$pid" > /dev/null; then
            return 0 # Running
        fi
    fi
    return 1 # Not running
}

# Function to start services
start_services() {
    print_status "Starting StratagemAI services..."
    
    # Activate virtual environment
    source venv/bin/activate
    
    # Check OS-specific services first
    if [[ "$OSTYPE" == "linux-gnu"* ]] && command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
        print_status "Starting services with Linux supervisor..."
        sudo supervisorctl start stratagemai-unified-api
        sudo supervisorctl start stratagemai-continuous-crawler
        print_success "Services started with Linux supervisor"
    elif [[ "$OSTYPE" == "darwin"* ]] && command -v launchctl &> /dev/null; then
        print_status "Starting services with macOS launchd..."
        launchctl start com.stratagemai.unified-api
        launchctl start com.stratagemai.continuous-crawler
        print_success "Services started with launchd"
    else
        print_status "Starting services manually..."
        
        # Start Unified Crawler API
        if [ ! -f "logs/api.pid" ] || ! ps -p $(cat logs/api.pid) > /dev/null 2>&1; then
            print_status "Starting Unified Crawler API..."
            nohup python start_api_with_logging.py > logs/api_startup.log 2>&1 &
            API_PID=$!
            echo $API_PID > logs/api.pid
            print_success "Unified Crawler API started with PID: $API_PID"
        else
            print_warning "Unified Crawler API already running"
        fi
        
        # Wait a moment
        sleep 3
        
        # Start Continuous Crawler Service
        if [ ! -f "logs/continuous_crawler.pid" ] || ! ps -p $(cat logs/continuous_crawler.pid) > /dev/null 2>&1; then
            print_status "Starting Continuous Crawler Service..."
            nohup python continuous_crawler_service.py > logs/continuous_crawler.log 2>&1 &
            CONTINUOUS_PID=$!
            echo $CONTINUOUS_PID > logs/continuous_crawler.pid
            print_success "Continuous Crawler Service started with PID: $CONTINUOUS_PID"
        else
            print_warning "Continuous Crawler Service already running"
        fi
    fi
}

# Function to stop services
stop_services() {
    print_status "Stopping StratagemAI services..."
    
    # Check OS-specific services first
    if [[ "$OSTYPE" == "linux-gnu"* ]] && command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
        print_status "Stopping services with Linux supervisor..."
        sudo supervisorctl stop stratagemai-unified-api
        sudo supervisorctl stop stratagemai-continuous-crawler
        print_success "Services stopped with Linux supervisor"
    elif [[ "$OSTYPE" == "darwin"* ]] && command -v launchctl &> /dev/null; then
        print_status "Stopping services with macOS launchd..."
        launchctl stop com.stratagemai.unified-api
        launchctl stop com.stratagemai.continuous-crawler
        print_success "Services stopped with launchd"
    else
        print_status "Stopping services manually..."
        
        # Stop Unified Crawler API
        if [ -f "logs/api.pid" ]; then
            API_PID=$(cat logs/api.pid)
            if ps -p $API_PID > /dev/null 2>&1; then
                print_status "Stopping Unified Crawler API (PID: $API_PID)..."
                kill $API_PID
                rm -f logs/api.pid
                print_success "Unified Crawler API stopped"
            else
                print_warning "Unified Crawler API not running"
                rm -f logs/api.pid
            fi
        fi
        
        # Stop Continuous Crawler Service
        if [ -f "logs/continuous_crawler.pid" ]; then
            CONTINUOUS_PID=$(cat logs/continuous_crawler.pid)
            if ps -p $CONTINUOUS_PID > /dev/null 2>&1; then
                print_status "Stopping Continuous Crawler Service (PID: $CONTINUOUS_PID)..."
                kill $CONTINUOUS_PID
                rm -f logs/continuous_crawler.pid
                print_success "Continuous Crawler Service stopped"
            else
                print_warning "Continuous Crawler Service not running"
                rm -f logs/continuous_crawler.pid
            fi
        fi
    fi
}

# Function to restart services
restart_services() {
    print_status "Restarting StratagemAI services..."
    stop_services
    sleep 2
    start_services
}

# Function to check status
check_status() {
    print_status "Checking service status..."
    
    # Check OS-specific services first
    if [[ "$OSTYPE" == "linux-gnu"* ]] && command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
        print_status "Checking Linux supervisor services..."
        sudo supervisorctl status stratagemai-unified-api stratagemai-continuous-crawler
    elif [[ "$OSTYPE" == "darwin"* ]] && command -v launchctl &> /dev/null; then
        print_status "Checking launchd services..."
        launchctl list | grep stratagemai || print_warning "No launchd services found"
    else
        # Fallback to supervisor or manual checking
        if command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
            print_status "Using system supervisor..."
            supervisorctl status stratagemai-unified-api stratagemai-continuous-crawler
        else
            print_status "Using local supervisor..."
            if [ -f "supervisor/supervisord.conf" ]; then
                supervisorctl -c supervisor/supervisord.conf status
            else
                print_warning "Supervisor configuration not found. Services may be running manually."
                
                # Check for PID files
                if [ -f "logs/api.pid" ]; then
                    API_PID=$(cat logs/api.pid)
                    if ps -p $API_PID > /dev/null 2>&1; then
                        print_success "Unified Crawler API is running (PID: $API_PID)"
                    else
                        print_warning "Unified Crawler API PID file exists but process not running"
                    fi
                else
                    print_warning "Unified Crawler API not running (no PID file)"
                fi
                
                if [ -f "logs/continuous_crawler.pid" ]; then
                    CONTINUOUS_PID=$(cat logs/continuous_crawler.pid)
                    if ps -p $CONTINUOUS_PID > /dev/null 2>&1; then
                        print_success "Continuous Crawler Service is running (PID: $CONTINUOUS_PID)"
                    else
                        print_warning "Continuous Crawler Service PID file exists but process not running"
                    fi
                else
                    print_warning "Continuous Crawler Service not running (no PID file)"
                fi
            fi
        fi
    fi
}

# Function to show logs
show_logs() {
    local service_name=$1
    if [ "$service_name" == "api" ]; then
        tail -f "$API_LOG_FILE"
    elif [ "$service_name" == "continuous" ]; then
        tail -f "$CONTINUOUS_LOG_FILE"
    elif [ "$service_name" == "health" ]; then
        tail -f logs/health_monitor.log
    elif [ "$service_name" == "detailed" ]; then
        # Show detailed production_main logs
        local detailed_log="logs/crawler_$(date +%Y%m%d).log"
        if [ -f "$detailed_log" ]; then
            tail -f "$detailed_log"
        else
            print_error "Detailed crawler log not found: $detailed_log"
        fi
    elif [ "$service_name" == "all" ]; then
        # Use the comprehensive log monitor
        ./monitor_all_logs.sh
    else
        print_error "Unknown service: $service_name. Use 'api', 'continuous', 'health', 'detailed', or 'all'."
        print_info "Available options:"
        print_info "  api        - Unified API logs"
        print_info "  continuous - Continuous crawler service logs"
        print_info "  health     - Health monitor logs"
        print_info "  detailed   - Detailed production_main logs"
        print_info "  all        - Interactive log monitor for all logs"
    fi
}

# Main logic
case "$1" in
    start)
        start_services
        ;;
    stop)
        stop_services
        ;;
    restart)
        restart_services
        ;;
    status)
        check_status
        ;;
    logs)
        shift
        show_logs "$1"
        ;;
    *)
        echo "Usage: $0 {start|stop|restart|status|logs [api|continuous|health|detailed|all]}"
        echo ""
        echo "Log monitoring options:"
        echo "  api        - Unified API logs"
        echo "  continuous - Continuous crawler service logs"
        echo "  health     - Health monitor logs"
        echo "  detailed   - Detailed production_main logs"
        echo "  all        - Interactive log monitor for all logs"
        exit 1
        ;;
esac
