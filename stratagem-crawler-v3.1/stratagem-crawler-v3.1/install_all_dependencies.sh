#!/bin/bash

# StratagemAI Crawler v3.1 - Complete Installation Script
# This script installs all dependencies, spaCy models, and Playwright browsers

set -e  # Exit on any error

echo "🚀 Starting StratagemAI Crawler v3.1 Complete Installation"
echo "=========================================================="

# Parse command line arguments
FRESH_INSTALL=false
SKIP_BACKUP=false

while [[ $# -gt 0 ]]; do
    case $1 in
        --fresh)
            FRESH_INSTALL=true
            shift
            ;;
        --no-backup)
            SKIP_BACKUP=true
            shift
            ;;
        --help|-h)
            echo "Usage: $0 [options]"
            echo "Options:"
            echo "  --fresh      Force fresh installation (remove existing venv)"
            echo "  --no-backup  Skip creating backup of existing installation"
            echo "  --help       Show this help message"
            exit 0
            ;;
        *)
            print_error "Unknown option: $1"
            exit 1
            ;;
    esac
done

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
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

# Function to manage port conflicts
manage_ports() {
    API_PORT=5002
    print_status "Managing port conflicts..."
    
    if lsof -ti:$API_PORT > /dev/null 2>&1; then
        print_warning "Port $API_PORT is in use. Stopping conflicting processes..."
        lsof -ti:$API_PORT | xargs kill -9 2>/dev/null || true
        sleep 2
    fi
    
    # Find available port
    while lsof -ti:$API_PORT > /dev/null 2>&1; do
        API_PORT=$((API_PORT + 1))
        if [ $API_PORT -gt 5010 ]; then
            print_error "No available ports found in range 5002-5010"
            exit 1
        fi
    done
    
    export STRATAGEM_API_PORT=$API_PORT
    print_success "Using port: $API_PORT"
}

# Function to validate environment
validate_environment() {
    print_status "Validating system environment..."
    
    # Check available memory
    if command -v free &> /dev/null; then
        AVAILABLE_MEMORY=$(free -m | awk 'NR==2{printf "%.0f", $7}')
        if [ $AVAILABLE_MEMORY -lt 2048 ]; then
            print_warning "Low available memory: ${AVAILABLE_MEMORY}MB (recommended: 2GB+)"
        else
            print_success "Available memory: ${AVAILABLE_MEMORY}MB"
        fi
    fi
    
    # Check disk space
    AVAILABLE_SPACE=$(df -BG . | awk 'NR==2{print $4}' | sed 's/G//')
    if [ $AVAILABLE_SPACE -lt 10 ]; then
        print_warning "Low disk space: ${AVAILABLE_SPACE}GB (recommended: 10GB+)"
    else
        print_success "Available disk space: ${AVAILABLE_SPACE}GB"
    fi
    
    # Check if running as root
    if [ "$EUID" -eq 0 ]; then
        print_warning "Running as root is not recommended for security"
    fi
}

# Function to check and resolve dependency conflicts
resolve_conflicts() {
    print_status "Resolving dependency conflicts..."
    
    # Remove only brotlipy (conflicts with brotli)
    pip uninstall -y brotlipy 2>/dev/null || true  # We use brotli instead
    
    # Fix common import issues
    pip install --force-reinstall beautifulsoup4 2>/dev/null || true
    
    # Ensure essential dependencies are present (don't uninstall urllib3)
    pip install --force-reinstall urllib3 requests 2>/dev/null || true
    
    print_success "Dependency conflicts resolved"
}

# Function to generate default configuration
generate_config() {
    if [ ! -f "config.yaml" ]; then
        print_status "Generating default configuration..."
        cat > config.yaml << CONFIG_EOF
# StratagemAI Crawler Configuration
# Generated on $(date)
laravel_api:
  base_url: "http://localhost:8000/api/v1"
  bearer_token: "your-api-token-here"
crawler:
  interval_hours: 3
  max_concurrent_executions: 2
  memory_limit_mb: 6144
  cpu_limit_percent: 80
  execution_timeout_minutes: 120
  max_retries: 3
  retry_delay_minutes: 15
  failure_threshold: 3
  peak_hours_enabled: true
  peak_start_hour: 22
  peak_end_hour: 6
  peak_reduced_interval_hours: 6
logging:
  level: "INFO"
  file: "logs/crawler.log"
  max_size_mb: 50
  backup_count: 10
supervisor:
  enabled: true
  auto_start: true
  auto_restart: true
CONFIG_EOF
        print_success "Default configuration created: config.yaml"
        print_warning "Please update the Laravel API token in config.yaml"
    fi
}

# Function to setup health monitoring
setup_health_monitor() {
    print_status "Setting up health monitoring..."
    cat > monitor_health.sh << HEALTH_EOF
#!/bin/bash
# StratagemAI Health Monitor
# Automatically restarts services if they fail
set -e
API_PORT=\${STRATAGEM_API_PORT:-5002}
LOG_FILE="logs/health_monitor.log"
log_message() { echo "\$(date): \$1" | tee -a "\$LOG_FILE"; }
log_message "Health monitor started"
while true; do
    if ! curl -s http://localhost:\$API_PORT/api/health > /dev/null 2>&1; then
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
HEALTH_EOF
    chmod +x monitor_health.sh
    print_success "Health monitoring script created: monitor_health.sh"
}

# Function to install Python 3 if not available
install_python3() {
    print_status "Installing Python 3..."
    
    if [[ "$OSTYPE" == "linux-gnu"* ]]; then
        # Linux distributions
        if command -v apt-get &> /dev/null; then
            # Ubuntu/Debian
            sudo apt-get update
            sudo apt-get install -y python3 python3-pip python3-venv
        elif command -v yum &> /dev/null; then
            # CentOS/RHEL
            sudo yum install -y python3 python3-pip
        elif command -v dnf &> /dev/null; then
            # Fedora
            sudo dnf install -y python3 python3-pip
        elif command -v zypper &> /dev/null; then
            # openSUSE
            sudo zypper install -y python3 python3-pip
        elif command -v pacman &> /dev/null; then
            # Arch Linux
            sudo pacman -S --noconfirm python python-pip
        else
            print_error "Package manager not found. Please install Python 3 manually."
            return 1
        fi
    elif [[ "$OSTYPE" == "darwin"* ]]; then
        # macOS
        if command -v brew &> /dev/null; then
            brew install python3
        else
            print_error "Homebrew not found. Please install Python 3 manually or install Homebrew first."
            return 1
        fi
    else
        print_error "Unsupported operating system: $OSTYPE"
        return 1
    fi
    
    # Verify installation
    if command -v python3 &> /dev/null; then
        print_success "Python 3 installed successfully"
        return 0
    else
        print_error "Python 3 installation failed"
        return 1
    fi
}

# Function to create manage_services.sh script
create_manage_services() {
    print_status "Creating manage_services.sh script..."
    cat > manage_services.sh << MANAGE_EOF
#!/bin/bash
# StratagemAI Crawler Service Management Script

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

print_status() {
    echo -e "\${BLUE}[INFO]\${NC} \$1"
}

print_success() {
    echo -e "\${GREEN}[SUCCESS]\${NC} \$1"
}

print_warning() {
    echo -e "\${YELLOW}[WARNING]\${NC} \$1"
}

print_error() {
    echo -e "\${RED}[ERROR]\${NC} \$1"
}

# Get current directory
CURRENT_DIR=\$(dirname "\$(realpath "\$0")")
cd "\$CURRENT_DIR" || exit 1

VENV_PYTHON="\$CURRENT_DIR/venv/bin/python"
API_PID_FILE="logs/api.pid"
CONTINUOUS_PID_FILE="logs/continuous_crawler.pid"
API_LOG_FILE="logs/unified_api_\$(date +%Y%m%d).log"
CONTINUOUS_LOG_FILE="logs/continuous_crawler.log"
SUPERVISOR_CONFIG="\$CURRENT_DIR/supervisor/supervisord.conf"

# Check if supervisor is installed and configured
use_supervisor=false
if command -v supervisorctl &> /dev/null && [ -f "/etc/supervisor/conf.d/stratagemai-unified-api.conf" ]; then
    use_supervisor=true
    print_status "Using system supervisor..."
elif [ -f "\$SUPERVISOR_CONFIG" ]; then
    use_supervisor=true
    print_status "Using local supervisor..."
else
    print_warning "Supervisor configuration not found. Services may be running manually."
fi

# Function to check if a process is running
is_running() {
    local pid_file=\$1
    if [ -f "\$pid_file" ]; then
        local pid=\$(cat "\$pid_file")
        if ps -p "\$pid" > /dev/null; then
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
    if [[ "\$OSTYPE" == "linux-gnu"* ]] && command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
        print_status "Starting services with Linux supervisor..."
        sudo supervisorctl start stratagemai-unified-api
        sudo supervisorctl start stratagemai-continuous-crawler
        print_success "Services started with Linux supervisor"
    elif [[ "\$OSTYPE" == "darwin"* ]] && command -v launchctl &> /dev/null; then
        print_status "Starting services with macOS launchd..."
        launchctl start com.stratagemai.unified-api
        launchctl start com.stratagemai.continuous-crawler
        print_success "Services started with launchd"
    else
        print_status "Starting services manually..."
        
        # Start Unified Crawler API
        if [ ! -f "logs/api.pid" ] || ! ps -p \$(cat logs/api.pid) > /dev/null 2>&1; then
            print_status "Starting Unified Crawler API..."
            nohup python start_api_with_logging.py > logs/api_startup.log 2>&1 &
            API_PID=\$!
            echo \$API_PID > logs/api.pid
            print_success "Unified Crawler API started with PID: \$API_PID"
        else
            print_warning "Unified Crawler API already running"
        fi
        
        # Wait a moment
        sleep 3
        
        # Start Continuous Crawler Service
        if [ ! -f "logs/continuous_crawler.pid" ] || ! ps -p \$(cat logs/continuous_crawler.pid) > /dev/null 2>&1; then
            print_status "Starting Continuous Crawler Service..."
            nohup python continuous_crawler_service.py > logs/continuous_crawler.log 2>&1 &
            CONTINUOUS_PID=\$!
            echo \$CONTINUOUS_PID > logs/continuous_crawler.pid
            print_success "Continuous Crawler Service started with PID: \$CONTINUOUS_PID"
        else
            print_warning "Continuous Crawler Service already running"
        fi
    fi
}

# Function to stop services
stop_services() {
    print_status "Stopping StratagemAI services..."
    
    # Check OS-specific services first
    if [[ "\$OSTYPE" == "linux-gnu"* ]] && command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
        print_status "Stopping services with Linux supervisor..."
        sudo supervisorctl stop stratagemai-unified-api
        sudo supervisorctl stop stratagemai-continuous-crawler
        print_success "Services stopped with Linux supervisor"
    elif [[ "\$OSTYPE" == "darwin"* ]] && command -v launchctl &> /dev/null; then
        print_status "Stopping services with macOS launchd..."
        launchctl stop com.stratagemai.unified-api
        launchctl stop com.stratagemai.continuous-crawler
        print_success "Services stopped with launchd"
    else
        print_status "Stopping services manually..."
        
        # Stop Unified Crawler API
        if [ -f "logs/api.pid" ]; then
            API_PID=\$(cat logs/api.pid)
            if ps -p \$API_PID > /dev/null 2>&1; then
                print_status "Stopping Unified Crawler API (PID: \$API_PID)..."
                kill \$API_PID
                rm -f logs/api.pid
                print_success "Unified Crawler API stopped"
            else
                print_warning "Unified Crawler API not running"
                rm -f logs/api.pid
            fi
        fi
        
        # Stop Continuous Crawler Service
        if [ -f "logs/continuous_crawler.pid" ]; then
            CONTINUOUS_PID=\$(cat logs/continuous_crawler.pid)
            if ps -p \$CONTINUOUS_PID > /dev/null 2>&1; then
                print_status "Stopping Continuous Crawler Service (PID: \$CONTINUOUS_PID)..."
                kill \$CONTINUOUS_PID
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
    if [[ "\$OSTYPE" == "linux-gnu"* ]] && command -v supervisorctl &> /dev/null && [ -d "/etc/supervisor/conf.d" ]; then
        print_status "Checking Linux supervisor services..."
        sudo supervisorctl status stratagemai-unified-api stratagemai-continuous-crawler
    elif [[ "\$OSTYPE" == "darwin"* ]] && command -v launchctl &> /dev/null; then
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
                    API_PID=\$(cat logs/api.pid)
                    if ps -p \$API_PID > /dev/null 2>&1; then
                        print_success "Unified Crawler API is running (PID: \$API_PID)"
                    else
                        print_warning "Unified Crawler API PID file exists but process not running"
                    fi
                else
                    print_warning "Unified Crawler API not running (no PID file)"
                fi
                
                if [ -f "logs/continuous_crawler.pid" ]; then
                    CONTINUOUS_PID=\$(cat logs/continuous_crawler.pid)
                    if ps -p \$CONTINUOUS_PID > /dev/null 2>&1; then
                        print_success "Continuous Crawler Service is running (PID: \$CONTINUOUS_PID)"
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
    local service_name=\$1
    if [ "\$service_name" == "api" ]; then
        tail -f "\$API_LOG_FILE"
    elif [ "\$service_name" == "continuous" ]; then
        tail -f "\$CONTINUOUS_LOG_FILE"
    elif [ "\$service_name" == "health" ]; then
        tail -f logs/health_monitor.log
    else
        print_error "Unknown service: \$service_name. Use 'api', 'continuous', or 'health'."
    fi
}

# Main logic
case "\$1" in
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
        show_logs "\$1"
        ;;
    *)
        echo "Usage: \$0 {start|stop|restart|status|logs [api|continuous|health]}"
        exit 1
        ;;
esac
MANAGE_EOF
    chmod +x manage_services.sh
    print_success "Service management script created: manage_services.sh"
}

# Function to create OS-specific services
create_os_services() {
    print_status "Creating OS-specific services..."
    
    # Get current directory
    CURRENT_DIR=$(pwd)
    PYTHON_PATH="$CURRENT_DIR/venv/bin/python"
    USER_NAME=$(whoami)
    
    # Detect OS and create appropriate services
    if [[ "$OSTYPE" == "linux-gnu"* ]]; then
        create_linux_supervisor_services
    elif [[ "$OSTYPE" == "darwin"* ]]; then
        create_launchd_services
    else
        print_warning "OS-specific services not supported for $OSTYPE. Using supervisor only."
        return 0
    fi
}

# Function to create Linux-specific supervisor services
create_linux_supervisor_services() {
    print_status "Creating Linux-specific supervisor services..."
    
    # Install supervisor if not present
    if ! command -v supervisord &> /dev/null; then
        print_status "Installing supervisor..."
        if command -v apt-get &> /dev/null; then
            sudo apt-get update
            sudo apt-get install -y supervisor
        elif command -v yum &> /dev/null; then
            sudo yum install -y supervisor
        elif command -v dnf &> /dev/null; then
            sudo dnf install -y supervisor
        elif command -v zypper &> /dev/null; then
            sudo zypper install -y supervisor
        else
            print_warning "Package manager not found. Installing supervisor via pip..."
            pip install supervisor
        fi
    fi
    
    # Create system-wide supervisor configuration directory
    sudo mkdir -p /etc/supervisor/conf.d
    
    # Create unified crawler API service config for system supervisor
    cat > stratagemai-unified-api.conf << SUPERVISOR_EOF
[program:stratagemai-unified-api]
command=$PYTHON_PATH start_api_with_logging.py
directory=$CURRENT_DIR
user=$USER_NAME
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=$CURRENT_DIR/logs/supervisor-unified-api.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
stderr_logfile=$CURRENT_DIR/logs/supervisor-unified-api-error.log
stderr_logfile_maxbytes=50MB
stderr_logfile_backups=10
environment=PATH="$CURRENT_DIR/venv/bin"
priority=100
startsecs=10
stopwaitsecs=30
killasgroup=true
stopasgroup=true
SUPERVISOR_EOF

    # Create continuous crawler service config for system supervisor
    cat > stratagemai-continuous-crawler.conf << SUPERVISOR_EOF
[program:stratagemai-continuous-crawler]
command=$PYTHON_PATH continuous_crawler_service.py
directory=$CURRENT_DIR
user=$USER_NAME
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=$CURRENT_DIR/logs/supervisor-continuous-crawler.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
stderr_logfile=$CURRENT_DIR/logs/supervisor-continuous-crawler-error.log
stderr_logfile_maxbytes=50MB
stderr_logfile_backups=10
environment=PATH="$CURRENT_DIR/venv/bin"
priority=200
startsecs=10
stopwaitsecs=30
killasgroup=true
stopasgroup=true
SUPERVISOR_EOF

    # Install service configurations to system supervisor
    print_status "Installing supervisor service configurations..."
    sudo cp stratagemai-unified-api.conf /etc/supervisor/conf.d/
    sudo cp stratagemai-continuous-crawler.conf /etc/supervisor/conf.d/
    
    # Update supervisor configuration
    sudo supervisorctl reread
    sudo supervisorctl update
    
    # Start services
    sudo supervisorctl start stratagemai-unified-api
    sudo supervisorctl start stratagemai-continuous-crawler
    
    print_success "Linux supervisor services installed and started"
    print_status "Use these commands to manage services:"
    echo "  sudo supervisorctl start stratagemai-unified-api"
    echo "  sudo supervisorctl start stratagemai-continuous-crawler"
    echo "  sudo supervisorctl stop stratagemai-unified-api"
    echo "  sudo supervisorctl stop stratagemai-continuous-crawler"
    echo "  sudo supervisorctl restart stratagemai-unified-api"
    echo "  sudo supervisorctl restart stratagemai-continuous-crawler"
    echo "  sudo supervisorctl status"
    echo "  sudo supervisorctl tail -f stratagemai-unified-api"
    echo "  sudo supervisorctl tail -f stratagemai-continuous-crawler"
}

# Function to create launchd services (macOS)
create_launchd_services() {
    print_status "Creating launchd services for macOS..."
    
    # Create launchd plist files
    cat > com.stratagemai.unified-api.plist << LAUNCHD_EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>com.stratagemai.unified-api</string>
    
    <key>ProgramArguments</key>
    <array>
        <string>$PYTHON_PATH</string>
        <string>start_api_with_logging.py</string>
    </array>
    
    <key>WorkingDirectory</key>
    <string>$CURRENT_DIR</string>
    
    <key>StandardOutPath</key>
    <string>$CURRENT_DIR/logs/launchd-unified-api.log</string>
    
    <key>StandardErrorPath</key>
    <string>$CURRENT_DIR/logs/launchd-unified-api-error.log</string>
    
    <key>RunAtLoad</key>
    <true/>
    
    <key>KeepAlive</key>
    <true/>
    
    <key>ProcessType</key>
    <string>Background</string>
    
    <key>UserName</key>
    <string>$USER_NAME</string>
</dict>
</plist>
LAUNCHD_EOF

    cat > com.stratagemai.continuous-crawler.plist << LAUNCHD_EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>com.stratagemai.continuous-crawler</string>
    
    <key>ProgramArguments</key>
    <array>
        <string>$PYTHON_PATH</string>
        <string>continuous_crawler_service.py</string>
    </array>
    
    <key>WorkingDirectory</key>
    <string>$CURRENT_DIR</string>
    
    <key>StandardOutPath</key>
    <string>$CURRENT_DIR/logs/launchd-continuous-crawler.log</string>
    
    <key>StandardErrorPath</key>
    <string>$CURRENT_DIR/logs/launchd-continuous-crawler-error.log</string>
    
    <key>RunAtLoad</key>
    <true/>
    
    <key>KeepAlive</key>
    <true/>
    
    <key>ProcessType</key>
    <string>Background</string>
    
    <key>UserName</key>
    <string>$USER_NAME</string>
</dict>
</plist>
LAUNCHD_EOF

    # Install services to user LaunchAgents
    LAUNCHAGENTS_DIR="$HOME/Library/LaunchAgents"
    mkdir -p "$LAUNCHAGENTS_DIR"
    
    print_status "Installing launchd services..."
    cp com.stratagemai.unified-api.plist "$LAUNCHAGENTS_DIR/"
    cp com.stratagemai.continuous-crawler.plist "$LAUNCHAGENTS_DIR/"
    
    # Load services
    launchctl load "$LAUNCHAGENTS_DIR/com.stratagemai.unified-api.plist" 2>/dev/null || true
    launchctl load "$LAUNCHAGENTS_DIR/com.stratagemai.continuous-crawler.plist" 2>/dev/null || true
    
    print_success "Launchd services installed and loaded"
    print_status "Use these commands to manage services:"
    echo "  launchctl start com.stratagemai.unified-api"
    echo "  launchctl start com.stratagemai.continuous-crawler"
    echo "  launchctl stop com.stratagemai.unified-api"
    echo "  launchctl stop com.stratagemai.continuous-crawler"
    echo "  launchctl unload ~/Library/LaunchAgents/com.stratagemai.unified-api.plist"
    echo "  launchctl unload ~/Library/LaunchAgents/com.stratagemai.continuous-crawler.plist"
    echo "  launchctl list | grep stratagemai"
}

# Function to create supervisor configuration
create_supervisor_config() {
    print_status "Creating supervisor configuration files..."
    
    # Get current directory
    CURRENT_DIR=$(pwd)
    PYTHON_PATH="$CURRENT_DIR/venv/bin/python"
    
    # Create supervisor configuration directory
    mkdir -p supervisor
    
    # Create unified crawler API service config
    cat > supervisor/stratagemai-unified-api.conf << SUPERVISOR_EOF
[program:stratagemai-unified-api]
command=$PYTHON_PATH start_api_with_logging.py
directory=$CURRENT_DIR
user=$USER
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=$CURRENT_DIR/logs/supervisor-unified-api.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
stderr_logfile=$CURRENT_DIR/logs/supervisor-unified-api-error.log
stderr_logfile_maxbytes=50MB
stderr_logfile_backups=10
environment=PATH="$CURRENT_DIR/venv/bin:%(ENV_PATH)s"
priority=100
startsecs=10
stopwaitsecs=30
killasgroup=true
stopasgroup=true
SUPERVISOR_EOF

    # Create continuous crawler service config
    cat > supervisor/stratagemai-continuous-crawler.conf << SUPERVISOR_EOF
[program:stratagemai-continuous-crawler]
command=$PYTHON_PATH continuous_crawler_service.py
directory=$CURRENT_DIR
user=$USER
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=$CURRENT_DIR/logs/supervisor-continuous-crawler.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
stderr_logfile=$CURRENT_DIR/logs/supervisor-continuous-crawler-error.log
stderr_logfile_maxbytes=50MB
stderr_logfile_backups=10
environment=PATH="$CURRENT_DIR/venv/bin:%(ENV_PATH)s"
priority=200
startsecs=10
stopwaitsecs=30
killasgroup=true
stopasgroup=true
SUPERVISOR_EOF

    # Create main supervisor configuration
    cat > supervisor/supervisord.conf << SUPERVISOR_EOF
[unix_http_server]
file=supervisor/supervisord.sock

[supervisord]
logfile=logs/supervisord.log
logfile_maxbytes=50MB
logfile_backups=10
loglevel=info
pidfile=supervisor/supervisord.pid
nodaemon=false
minfds=1024
minprocs=200

[rpcinterface:supervisor]
supervisor.rpcinterface_factory = supervisor.rpcinterface:make_main_rpcinterface

[supervisorctl]
serverurl=unix://supervisor/supervisord.sock

[include]
files = supervisor/*.conf
SUPERVISOR_EOF

    print_success "Supervisor configuration files created"
    
    # Check if system supervisor is available
    if [ -d "/etc/supervisor/conf.d" ]; then
        print_status "System supervisor directory found. You can copy configs there:"
        echo "  sudo cp supervisor/*.conf /etc/supervisor/conf.d/"
        echo "  sudo supervisorctl reread"
        echo "  sudo supervisorctl update"
        echo "  sudo supervisorctl start stratagemai-unified-api"
        echo "  sudo supervisorctl start stratagemai-continuous-crawler"
        echo "  sudo supervisorctl status"
        echo "  sudo supervisorctl restart stratagemai-unified-api"
        echo "  sudo supervisorctl restart stratagemai-continuous-crawler"
    else
        print_status "System supervisor directory not found. Using local configuration."
        print_status "To start services with local supervisor:"
        echo "  supervisord -c supervisor/supervisord.conf"
        echo "  supervisorctl -c supervisor/supervisord.conf status"
        echo "  supervisorctl -c supervisor/supervisord.conf start all"
    fi
}

# Check if we're in the right directory
if [ ! -f "requirements.txt" ]; then
    print_error "requirements.txt not found. Please run this script from the stratagem-crawler-v3.1 directory."
    exit 1
fi

# Function to backup existing installation
backup_existing() {
    if [ "$SKIP_BACKUP" = true ]; then
        return 0
    fi
    
    if [ -d "venv" ] || [ -f "config.yaml" ] || [ -d "logs" ]; then
        BACKUP_DIR="backup_$(date +%Y%m%d_%H%M%S)"
        print_status "Creating backup: $BACKUP_DIR"
        
        mkdir -p "$BACKUP_DIR"
        [ -d "venv" ] && cp -r venv "$BACKUP_DIR/" 2>/dev/null || true
        [ -f "config.yaml" ] && cp config.yaml "$BACKUP_DIR/" 2>/dev/null || true
        [ -d "logs" ] && cp -r logs "$BACKUP_DIR/" 2>/dev/null || true
        [ -f "supervisor" ] && cp -r supervisor "$BACKUP_DIR/" 2>/dev/null || true
        
        print_success "Backup created in: $BACKUP_DIR"
    fi
}

# Check if we're in the right directory
if [ ! -f "requirements.txt" ]; then
    print_error "requirements.txt not found. Please run this script from the stratagem-crawler-v3.1 directory."
    exit 1
fi

# Main installation flow
print_status "🚀 Starting StratagemAI Crawler v3.1 Complete Installation"
echo "=========================================================="

# Parse command line arguments
FRESH_INSTALL=false
SKIP_BACKUP=false
while [[ $# -gt 0 ]]; do
    case $1 in
        --fresh)
            FRESH_INSTALL=true
            shift
            ;;
        --no-backup)
            SKIP_BACKUP=true
            shift
            ;;
        --help|-h)
            echo "Usage: $0 [options]"
            echo "Options:"
            echo "  --fresh      Force fresh installation (remove existing venv)"
            echo "  --no-backup  Skip creating backup of existing installation"
            echo "  --help       Show this help message"
            exit 0
            ;;
        *)
            print_error "Unknown option: $1"
            exit 1
            ;;
    esac
done

# Execute automatic management functions
validate_environment
manage_ports

if [ "$FRESH_INSTALL" = true ]; then
    print_status "Fresh installation requested. Cleaning existing environment..."
    ./manage_services.sh stop 2>/dev/null || true
    backup_existing
    rm -rf venv
    rm -rf logs/*.pid 2>/dev/null || true
    print_success "Environment cleaned for fresh installation"
fi

# Check if Python 3 is available and install if needed
if ! command -v python3 &> /dev/null; then
    print_warning "Python 3 is not installed. Attempting to install..."
    install_python3
fi

# Verify Python 3 installation
if ! command -v python3 &> /dev/null; then
    print_error "Failed to install Python 3. Please install it manually."
    print_status "Installation instructions:"
    echo "  Ubuntu/Debian: sudo apt-get install python3 python3-pip python3-venv"
    echo "  CentOS/RHEL: sudo yum install python3 python3-pip"
    echo "  macOS: brew install python3"
    exit 1
fi

# Check Python version
PYTHON_VERSION=$(python3 --version 2>&1 | cut -d' ' -f2 | cut -d'.' -f1,2)
print_status "Python version: $PYTHON_VERSION"

# Create virtual environment if it doesn't exist
if [ ! -d "venv" ]; then
    print_status "Creating virtual environment..."
    python3 -m venv venv
    print_success "Virtual environment created"
else
    print_status "Virtual environment already exists"
fi

# Activate virtual environment
print_status "Activating virtual environment..."
source venv/bin/activate

# Upgrade pip
print_status "Upgrading pip..."
pip install --upgrade pip

# Install Python dependencies
print_status "Installing Python dependencies from requirements.txt..."
if [ -f "requirements.txt" ]; then
    pip install -r requirements.txt
    if [ $? -eq 0 ]; then
        print_success "Python dependencies installed successfully"
    else
        print_error "Failed to install some Python dependencies"
        print_status "Attempting to install critical dependencies individually..."
        pip install flask pyyaml aiohttp requests beautifulsoup4 playwright scrapy twisted spacy psutil googlenewsdecoder
    fi
else
    print_error "requirements.txt not found!"
    exit 1
fi

# Resolve dependency conflicts
resolve_conflicts

print_success "All Python dependencies installed"

# Ensure essential dependencies for spaCy are available
print_status "Ensuring essential dependencies for spaCy..."
pip install --force-reinstall urllib3 requests 2>/dev/null || true

# Install spaCy models
print_status "Installing spaCy language models..."
python -m spacy download en_core_web_md
python -m spacy download fr_core_news_md
print_success "spaCy models installed"

# Install Playwright browsers
print_status "Installing Playwright browsers..."
playwright install
print_success "Playwright browsers installed"

# Install supervisor
print_status "Installing supervisor..."
if command -v brew &> /dev/null; then
    brew install supervisor
elif command -v apt-get &> /dev/null; then
    sudo apt-get update
    sudo apt-get install -y supervisor
elif command -v yum &> /dev/null; then
    sudo yum install -y supervisor
else
    pip install supervisor
fi
print_success "Supervisor installed"

# Verify installations
print_status "Verifying installations..."
print_status "Testing critical Python imports..."

# Test critical imports
python -c "
import sys
try:
    import flask, aiohttp, requests, bs4, playwright, scrapy, spacy, trafilatura, brotli, yaml, redis
    print('✅ All critical modules imported successfully')
except ImportError as e:
    print(f'❌ Import failed: {e}')
    sys.exit(1)
"

# Test spaCy models
print_status "Testing spaCy models..."
python -c "
import spacy
try:
    nlp_en = spacy.load('en_core_web_md')
    nlp_fr = spacy.load('fr_core_news_md')
    print('✅ English spaCy model loaded')
    print('✅ French spaCy model loaded')
except Exception as e:
    print(f'❌ spaCy model test failed: {e}')
    exit(1)
"

# Test Playwright
print_status "Testing Playwright..."
python -c "
from playwright.sync_api import sync_playwright
try:
    with sync_playwright() as p:
        browser = p.chromium.launch(headless=True)
        page = browser.new_page()
        page.goto('https://example.com')
        title = page.title()
        browser.close()
    print('✅ Playwright Chromium browser launched successfully')
except Exception as e:
    print(f'❌ Playwright test failed: {e}')
    exit(1)
"

print_success "Installation verification completed"

# Create test script
print_status "Creating test script..."
cat > test_installation.py << TEST_EOF
#!/usr/bin/env python3
"""
Test script to verify all crawler components are working
"""

import sys
import asyncio
from datetime import datetime

def test_imports():
    """Test all critical imports"""
    print("🧪 Testing imports...")
    
    try:
        import flask
        import aiohttp
        import requests
        from bs4 import BeautifulSoup
        from playwright.sync_api import sync_playwright
        import scrapy
        import spacy
        import trafilatura
        import brotli
        import yaml
        print("✅ All imports successful")
        return True
    except ImportError as e:
        print(f"❌ Import failed: {e}")
        return False

def test_spacy():
    """Test spaCy models"""
    print("🧪 Testing spaCy models...")
    
    try:
        import spacy
        nlp_en = spacy.load('en_core_web_md')
        nlp_fr = spacy.load('fr_core_news_md')
        
        # Test processing
        doc = nlp_en("This is a test sentence.")
        print(f"✅ spaCy processing: {len(doc)} tokens")
        return True
    except Exception as e:
        print(f"❌ spaCy test failed: {e}")
        return False

def test_playwright():
    """Test Playwright browser"""
    print("🧪 Testing Playwright...")
    
    try:
        from playwright.sync_api import sync_playwright
        with sync_playwright() as p:
            browser = p.chromium.launch(headless=True)
            page = browser.new_page()
            page.goto("https://example.com")
            title = page.title()
            browser.close()
        print(f"✅ Playwright test: Page title = '{title}'")
        return True
    except Exception as e:
        print(f"❌ Playwright test failed: {e}")
        return False

def test_api_components():
    """Test API components"""
    print("🧪 Testing API components...")
    
    try:
        # Test Flask app import
        sys.path.append('.')
        from api.unified_crawler_api import app
        print("✅ Flask API app imported successfully")
        return True
    except Exception as e:
        print(f"❌ API test failed: {e}")
        return False

def main():
    """Run all tests"""
    print("🚀 StratagemAI Crawler Installation Test")
    print("=" * 50)
    
    tests = [
        test_imports,
        test_spacy,
        test_playwright,
        test_api_components
    ]
    
    passed = 0
    total = len(tests)
    
    for test in tests:
        if test():
            passed += 1
        print()
    
    print("=" * 50)
    print(f"📊 Test Results: {passed}/{total} tests passed")
    
    if passed == total:
        print("🎉 All tests passed! Installation is complete.")
        return 0
    else:
        print("❌ Some tests failed. Please check the errors above.")
        return 1

if __name__ == "__main__":
    sys.exit(main())
TEST_EOF

chmod +x test_installation.py
print_success "Test script created: test_installation.py"

# Run installation test
print_status "Running installation test..."
python test_installation.py

if [ $? -eq 0 ]; then
    print_success "🎉 Installation completed successfully!"
else
    print_error "Installation test failed. Please check the errors above."
    exit 1
fi

# Start services
print_status "Starting StratagemAI services..."

# Start Unified Crawler API
print_status "Starting Unified Crawler API..."
nohup python start_api_with_logging.py > logs/unified_api_$(date +%Y%m%d).log 2>&1 &
API_PID=$!
echo $API_PID > logs/api.pid
print_success "Unified Crawler API started with PID: $API_PID"

# Start Continuous Crawler Service
print_status "Starting Continuous Crawler Service..."
nohup python continuous_crawler_service.py > logs/continuous_crawler.log 2>&1 &
CONTINUOUS_PID=$!
echo $CONTINUOUS_PID > logs/continuous_crawler.pid
print_success "Continuous Crawler Service started with PID: $CONTINUOUS_PID"

# Generate configuration file
generate_config

# Setup health monitoring
setup_health_monitor

# Create manage_services.sh script
create_manage_services

# Create OS-specific services
create_os_services

# Create supervisor configuration
print_status "Creating supervisor configuration..."
create_supervisor_config

print_status "Services are now running:"
echo "  📡 Unified Crawler API: http://localhost:${STRATAGEM_API_PORT:-5002}"
echo "  🔄 Continuous Crawler Service: Running in background"
echo ""
echo "📋 Service Management:"
echo "  ./manage_services.sh status     - Check service status"
echo "  ./manage_services.sh start      - Start all services"
echo "  ./manage_services.sh stop       - Stop all services"
echo "  ./manage_services.sh restart    - Restart all services"
echo "  ./manage_services.sh logs api   - Show API logs"
echo "  ./manage_services.sh monitor continuous - Monitor continuous crawler logs"
echo ""
echo "🔧 New Features:"
echo "  📁 config.yaml                  - Generated configuration file"
echo "  🏥 monitor_health.sh           - Health monitoring script"
echo "  💾 backup_*                    - Automatic backup created"
echo "  🔧 supervisor/                 - Service management configs"

# Show OS-specific service information
if [[ "$OSTYPE" == "linux-gnu"* ]]; then
    echo "  🐧 supervisor services         - System-wide Linux services created"
    echo ""
    echo "🐧 Linux Service Management:"
    echo "  sudo supervisorctl start stratagemai-unified-api"
    echo "  sudo supervisorctl start stratagemai-continuous-crawler"
    echo "  sudo supervisorctl status"
    echo "  sudo supervisorctl tail -f stratagemai-unified-api"
elif [[ "$OSTYPE" == "darwin"* ]]; then
    echo "  🍎 launchd services           - Native macOS services created"
    echo ""
    echo "🍎 macOS Service Management:"
    echo "  launchctl start com.stratagemai.unified-api"
    echo "  launchctl start com.stratagemai.continuous-crawler"
    echo "  launchctl list | grep stratagemai"
fi

echo ""
echo "🚀 Quick Start:"
echo "  1. Update config.yaml with your Laravel API token"
echo "  2. Start health monitoring: nohup ./monitor_health.sh &"
echo "  3. Check status: ./manage_services.sh status"
echo ""
echo "📊 Manual log monitoring:"
echo "  tail -f logs/unified_api_$(date +%Y%m%d).log"
echo "  tail -f logs/continuous_crawler.log"
echo "  tail -f logs/health_monitor.log"

