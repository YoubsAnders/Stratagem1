#!/bin/bash

# StratagemAI Complete Installation Script for Ubuntu Server
# This script installs and configures both Laravel application and Python crawler
# Author: StratagemAI Team
# Version: 1.0
# Date: September 2025

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration variables
STRATAGEMAI_USER="stratagemai"
STRATAGEMAI_HOME="/opt/stratagemai"
LARAVEL_APP_DIR="$STRATAGEMAI_HOME/stratagemai-tool"
CRAWLER_DIR="$STRATAGEMAI_HOME/stratagem-crawler-v3.1"
NGINX_SITES_DIR="/etc/nginx/sites-available"
NGINX_ENABLED_DIR="/etc/nginx/sites-enabled"
PHP_VERSION="8.2"
PYTHON_VERSION="3.11"
DOMAIN_NAME=""
DB_NAME="stratagemai"
DB_USER="stratagemai"
DB_PASSWORD=""
ADMIN_EMAIL=""
ADMIN_PASSWORD=""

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

# Function to check if running as root
check_root() {
    if [[ $EUID -ne 0 ]]; then
        print_error "This script must be run as root (use sudo)"
        exit 1
    fi
}

# Function to get user input
get_user_input() {
    echo -e "${BLUE}=== StratagemAI Installation Configuration ===${NC}"
    echo
    
    # Domain name
    while [[ -z "$DOMAIN_NAME" ]]; do
        read -p "Enter your domain name (e.g., stratagemai.yourdomain.com): " DOMAIN_NAME
        if [[ -z "$DOMAIN_NAME" ]]; then
            print_warning "Domain name cannot be empty"
        fi
    done
    
    # Database password
    while [[ -z "$DB_PASSWORD" ]]; do
        read -s -p "Enter database password for user '$DB_USER': " DB_PASSWORD
        echo
        if [[ -z "$DB_PASSWORD" ]]; then
            print_warning "Database password cannot be empty"
        fi
    done
    
    # Admin email
    while [[ -z "$ADMIN_EMAIL" ]]; do
        read -p "Enter admin email address: " ADMIN_EMAIL
        if [[ -z "$ADMIN_EMAIL" ]]; then
            print_warning "Admin email cannot be empty"
        fi
    done
    
    # Admin password
    while [[ -z "$ADMIN_PASSWORD" ]]; do
        read -s -p "Enter admin password: " ADMIN_PASSWORD
        echo
        if [[ -z "$ADMIN_PASSWORD" ]]; then
            print_warning "Admin password cannot be empty"
        fi
    done
    
    echo
    print_status "Configuration completed. Proceeding with installation..."
    echo
}

# Function to update system packages
update_system() {
    print_status "Updating system packages..."
    apt update && apt upgrade -y
    print_success "System packages updated"
}

# Function to install required packages
install_packages() {
    print_status "Installing required packages..."
    
    # Essential packages
    apt install -y curl wget git unzip software-properties-common apt-transport-https ca-certificates gnupg lsb-release
    
    # PHP and extensions
    add-apt-repository ppa:ondrej/php -y
    apt update
    apt install -y php$PHP_VERSION php$PHP_VERSION-fpm php$PHP_VERSION-cli php$PHP_VERSION-common php$PHP_VERSION-mysql php$PHP_VERSION-zip php$PHP_VERSION-gd php$PHP_VERSION-mbstring php$PHP_VERSION-curl php$PHP_VERSION-xml php$PHP_VERSION-bcmath php$PHP_VERSION-intl php$PHP_VERSION-redis php$PHP_VERSION-imagick
    
    # Composer
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    
    # Node.js and npm
    curl -fsSL https://deb.nodesource.com/setup_18.x | bash -
    apt install -y nodejs
    
    # Python and pip
    apt install -y python$PYTHON_VERSION python$PYTHON_VERSION-pip python$PYTHON_VERSION-venv python$PYTHON_VERSION-dev
    
    # Additional Python packages
    apt install -y build-essential libssl-dev libffi-dev libxml2-dev libxslt1-dev zlib1g-dev libjpeg-dev libpng-dev libfreetype6-dev
    
    # Nginx
    apt install -y nginx
    
    # MySQL
    apt install -y mysql-server
    
    # Redis
    apt install -y redis-server
    
    # Supervisor for process management
    apt install -y supervisor
    
    # Additional utilities
    apt install -y htop vim nano ufw fail2ban
    
    print_success "All packages installed"
}

# Function to configure MySQL
configure_mysql() {
    print_status "Configuring MySQL..."
    
    # Start and enable MySQL
    systemctl start mysql
    systemctl enable mysql
    
    # Secure MySQL installation
    mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY '${DB_PASSWORD}';"
    mysql -e "DELETE FROM mysql.user WHERE User='';"
    mysql -e "DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');"
    mysql -e "DROP DATABASE IF EXISTS test;"
    mysql -e "DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';"
    mysql -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME};"
    mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';"
    mysql -e "GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';"
    mysql -e "FLUSH PRIVILEGES;"
    
    print_success "MySQL configured"
}

# Function to configure Redis
configure_redis() {
    print_status "Configuring Redis..."
    
    # Configure Redis
    sed -i 's/^# maxmemory <bytes>/maxmemory 256mb/' /etc/redis/redis.conf
    sed -i 's/^# maxmemory-policy noeviction/maxmemory-policy allkeys-lru/' /etc/redis/redis.conf
    
    # Start and enable Redis
    systemctl start redis-server
    systemctl enable redis-server
    
    print_success "Redis configured"
}

# Function to create stratagemai user
create_user() {
    print_status "Creating stratagemai user..."
    
    # Create user if it doesn't exist
    if ! id "$STRATAGEMAI_USER" &>/dev/null; then
        useradd -r -s /bin/bash -d "$STRATAGEMAI_HOME" -m "$STRATAGEMAI_USER"
        usermod -aG www-data "$STRATAGEMAI_USER"
    fi
    
    # Create directories
    mkdir -p "$STRATAGEMAI_HOME"
    mkdir -p "$LARAVEL_APP_DIR"
    mkdir -p "$CRAWLER_DIR"
    
    # Set ownership
    chown -R "$STRATAGEMAI_USER:$STRATAGEMAI_USER" "$STRATAGEMAI_HOME"
    
    print_success "User and directories created"
}

# Function to install Laravel application
install_laravel() {
    print_status "Installing Laravel application..."
    
    # Copy Laravel application files
    if [[ -d "stratagemai-tool" ]]; then
        cp -r stratagemai-tool/* "$LARAVEL_APP_DIR/"
    else
        print_error "Laravel application directory not found. Please ensure you're running this script from the StratagemAI project root."
        exit 1
    fi
    
    # Set ownership
    chown -R "$STRATAGEMAI_USER:$STRATAGEMAI_USER" "$LARAVEL_APP_DIR"
    
    # Switch to stratagemai user for Laravel setup
    sudo -u "$STRATAGEMAI_USER" bash << EOF
cd "$LARAVEL_APP_DIR"

# Install PHP dependencies
composer install --no-dev --optimize-autoloader

# Install Node.js dependencies
npm install
npm run build

# Create .env file
cp .env.example .env 2>/dev/null || echo "Creating new .env file"

# Configure .env file
cat > .env << 'ENVEOF'
APP_NAME="StratagemAI"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_URL=https://${DOMAIN_NAME}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
APP_MAINTENANCE_STORE=database

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=${DB_NAME}
DB_USERNAME=${DB_USER}
DB_PASSWORD=${DB_PASSWORD}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis

CACHE_STORE=redis
CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="\${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="\${APP_NAME}"

# StratagemAI specific settings
STRATAGEMAI_CRAWLER_API_URL=http://127.0.0.1:5000
STRATAGEMAI_CRAWLER_API_KEY=stratagem-crawler-api-key-2025
STRATAGEMAI_CRAWLER_FOLDER_PATH=${CRAWLER_DIR}
ENVEOF

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate --force

# Create admin user
php artisan tinker --execute="
\$user = new App\\Models\\User();
\$user->name = 'Admin';
\$user->email = '${ADMIN_EMAIL}';
\$user->password = Hash::make('${ADMIN_PASSWORD}');
\$user->email_verified_at = now();
\$user->save();
"

# Seed database
php artisan db:seed --force

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

EOF
    
    print_success "Laravel application installed and configured"
}

# Function to install Python crawler
install_crawler() {
    print_status "Insturing Python crawler..."
    
    # Copy crawler files
    if [[ -d "stratagem-crawler-v3.1" ]]; then
        cp -r stratagem-crawler-v3.1/* "$CRAWLER_DIR/"
    else
        print_error "Crawler directory not found. Please ensure you're running this script from the StratagemAI project root."
        exit 1
    fi
    
    # Set ownership
    chown -R "$STRATAGEMAI_USER:$STRATAGEMAI_USER" "$CRAWLER_DIR"
    
    # Switch to stratagemai user for crawler setup
    sudo -u "$STRATAGEMAI_USER" bash << EOF
cd "$CRAWLER_DIR"

# Create virtual environment
python$PYTHON_VERSION -m venv venv
source venv/bin/activate

# Upgrade pip
pip install --upgrade pip

# Install Python dependencies
pip install -r requirements.txt

# Install spaCy models
python -m spacy download en_core_web_sm
python -m spacy download fr_core_news_sm

# Create necessary directories
mkdir -p logs data

# Configure crawler
cat > config.yaml << 'CONFIGEOF'
# StratagemAI Crawler v3.1 Configuration

# Laravel API Configuration
laravel_api:
  base_url: "https://${DOMAIN_NAME}/api/v1"
  bearer_token: "2|DpcCEpQU0BrHDYidBKMkky7ylP1SqKkywT2r4fec332b0720"
  timeout: 30
  max_retries: 3
  retry_delay: 5

# Crawler Settings
crawler:
  max_concurrent_requests: 5
  request_timeout: 30
  max_retries_per_request: 3
  delay_between_requests: 2

# Dynamic Crawler Selection Configuration
min_samples_for_decision: 2
confidence_threshold: 0.6
adaptation_rate: 0.2
performance_window_hours: 24
performance_data_file: "data/crawler_performance.json"
selector_data_file: "data/selector_performance.json"

# Anti-ban Configuration
anti_ban:
  enabled: true
  rate_limit_per_domain: 50
  global_rate_limit: 300
  max_retries: 3
  max_proxy_failures: 5
  proxies: []
  user_agents:
    - "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
    - "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
    - "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
  vary_sec_ch_ua: true
  rotate_accept_language: true
  randomize_viewport: true
  add_referrer: true
  add_sec_fetch_headers: true
  session_persistence: true
  random_delays:
    min: 0.2
    max: 0.8
  rotate_headers: true
  simulate_mouse_movement: false
  handle_javascript: false
  fingerprint_randomization: true
  rotate_fingerprints: true
  fingerprint_consistency: true

# Logging Configuration
logging:
  level: "INFO"
  format: "%(asctime)s - %(name)s - %(levelname)s - %(message)s"
  file: "logs/crawler.log"

# NLP Configuration
nlp:
  language_detection: true
  entity_extraction: true
  sentiment_analysis: true
  topic_tagging: true
  content_summarization: false

# Content Extraction
content_extraction:
  use_trafilatura: true
  fallback_to_beautifulsoup: true
  extract_metadata: true
  clean_html: true

# Content Freshness Filter
content_freshness:
  enabled: true
  max_age_months: 6
  fallback_to_current_date: true
  strict_mode: false
CONFIGEOF

# Set permissions
chmod 755 logs data
chmod 644 config.yaml

EOF
    
    print_success "Python crawler installed and configured"
}

# Function to configure Nginx
configure_nginx() {
    print_status "Configuring Nginx..."
    
    # Create Nginx configuration
    cat > "$NGINX_SITES_DIR/stratagemai" << 'NGINXEOF'
server {
    listen 80;
    listen [::]:80;
    server_name _;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name _;
    root /opt/stratagemai/stratagemai-tool/public;
    index index.php;

    # SSL Configuration (self-signed for now)
    ssl_certificate /etc/ssl/certs/ssl-cert-snakeoil.pem;
    ssl_certificate_key /etc/ssl/private/ssl-cert-snakeoil.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512:ECDHE-RSA-AES256-GCM-SHA384:DHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied expired no-cache no-store private must-revalidate auth;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;

    # Main location block
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Static files caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff|woff2|ttf|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    # Deny access to sensitive files
    location ~ /\.(?!well-known).* {
        deny all;
    }

    location ~ /\.env {
        deny all;
    }

    location ~ /storage {
        deny all;
    }

    # API endpoints for crawler
    location /api/v1/ {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Health check endpoint
    location /health {
        access_log off;
        return 200 "healthy\n";
        add_header Content-Type text/plain;
    }
}
NGINXEOF

    # Enable the site
    ln -sf "$NGINX_SITES_DIR/stratagemai" "$NGINX_ENABLED_DIR/"
    
    # Remove default site
    rm -f "$NGINX_ENABLED_DIR/default"
    
    # Test Nginx configuration
    nginx -t
    
    # Restart Nginx
    systemctl restart nginx
    systemctl enable nginx
    
    print_success "Nginx configured"
}

# Function to configure PHP-FPM
configure_php_fpm() {
    print_status "Configuring PHP-FPM..."
    
    # Configure PHP-FPM pool
    cat > "/etc/php/$PHP_VERSION/fpm/pool.d/stratagemai.conf" << 'PHPEOF'
[stratagemai]
user = stratagemai
group = www-data
listen = /var/run/php/php8.2-fpm.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 1000

php_admin_value[error_log] = /var/log/php8.2-fpm-stratagemai.log
php_admin_flag[log_errors] = on
php_admin_value[memory_limit] = 512M
php_admin_value[max_execution_time] = 300
php_admin_value[upload_max_filesize] = 100M
php_admin_value[post_max_size] = 100M
PHPEOF

    # Configure PHP settings
    sed -i 's/;cgi.fix_pathinfo=1/cgi.fix_pathinfo=0/' "/etc/php/$PHP_VERSION/fpm/php.ini"
    sed -i 's/memory_limit = 128M/memory_limit = 512M/' "/etc/php/$PHP_VERSION/fpm/php.ini"
    sed -i 's/max_execution_time = 30/max_execution_time = 300/' "/etc/php/$PHP_VERSION/fpm/php.ini"
    sed -i 's/upload_max_filesize = 2M/upload_max_filesize = 100M/' "/etc/php/$PHP_VERSION/fpm/php.ini"
    sed -i 's/post_max_size = 8M/post_max_size = 100M/' "/etc/php/$PHP_VERSION/fpm/php.ini"
    
    # Restart PHP-FPM
    systemctl restart php$PHP_VERSION-fpm
    systemctl enable php$PHP_VERSION-fpm
    
    print_success "PHP-FPM configured"
}

# Function to configure Supervisor for crawler services
configure_supervisor() {
    print_status "Configuring Supervisor for crawler services..."
    
    # Crawler API service
    cat > "/etc/supervisor/conf.d/stratagemai-crawler-api.conf" << 'SUPERVISOREOF'
[program:stratagemai-crawler-api]
command=/opt/stratagemai/stratagem-crawler-v3.1/venv/bin/python /opt/stratagemai/stratagem-crawler-v3.1/api/unified_crawler_api.py
directory=/opt/stratagemai/stratagem-crawler-v3.1
user=stratagemai
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/supervisor/stratagemai-crawler-api.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
environment=PATH="/opt/stratagemai/stratagem-crawler-v3.1/venv/bin:%(ENV_PATH)s"
SUPERVISOREOF

    # Continuous crawler service
    cat > "/etc/supervisor/conf.d/stratagemai-continuous-crawler.conf" << 'SUPERVISOREOF'
[program:stratagemai-continuous-crawler]
command=/opt/stratagemai/stratagem-crawler-v3.1/venv/bin/python /opt/stratagemai/stratagem-crawler-v3.1/continuous_crawler_service.py --daemon
directory=/opt/stratagemai/stratagem-crawler-v3.1
user=stratagemai
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/supervisor/stratagemai-continuous-crawler.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
environment=PATH="/opt/stratagemai/stratagem-crawler-v3.1/venv/bin:%(ENV_PATH)s"
SUPERVISOREOF

    # Laravel Horizon for queue processing
    cat > "/etc/supervisor/conf.d/stratagemai-horizon.conf" << 'SUPERVISOREOF'
[program:stratagemai-horizon]
command=/usr/bin/php /opt/stratagemai/stratagemai-tool/artisan horizon
directory=/opt/stratagemai/stratagemai-tool
user=stratagemai
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/supervisor/stratagemai-horizon.log
stdout_logfile_maxbytes=50MB
stdout_logfile_backups=10
SUPERVISOREOF

    # Reload Supervisor configuration
    supervisorctl reread
    supervisorctl update
    
    # Start services
    supervisorctl start stratagemai-crawler-api
    supervisorctl start stratagemai-continuous-crawler
    supervisorctl start stratagemai-horizon
    
    print_success "Supervisor configured and services started"
}

# Function to configure firewall
configure_firewall() {
    print_status "Configuring firewall..."
    
    # Enable UFW
    ufw --force enable
    
    # Allow SSH
    ufw allow ssh
    
    # Allow HTTP and HTTPS
    ufw allow 80/tcp
    ufw allow 443/tcp
    
    # Allow crawler API (internal only)
    ufw allow from 127.0.0.1 to any port 5000
    
    print_success "Firewall configured"
}

# Function to configure fail2ban
configure_fail2ban() {
    print_status "Configuring fail2ban..."
    
    # Create jail for Nginx
    cat > "/etc/fail2ban/jail.d/nginx.conf" << 'FAIL2BANEOF'
[nginx-http-auth]
enabled = true
filter = nginx-http-auth
port = http,https
logpath = /var/log/nginx/error.log

[nginx-limit-req]
enabled = true
filter = nginx-limit-req
port = http,https
logpath = /var/log/nginx/error.log
maxretry = 10
FAIL2BANEOF

    # Restart fail2ban
    systemctl restart fail2ban
    systemctl enable fail2ban
    
    print_success "Fail2ban configured"
}

# Function to create systemd services
create_systemd_services() {
    print_status "Creating systemd services..."
    
    # Create systemd service for Laravel
    cat > "/etc/systemd/system/stratagemai-laravel.service" << 'SYSTEMDEOF'
[Unit]
Description=StratagemAI Laravel Application
After=network.target mysql.service redis.service

[Service]
Type=simple
User=stratagemai
Group=www-data
WorkingDirectory=/opt/stratagemai/stratagemai-tool
ExecStart=/usr/bin/php artisan serve --host=0.0.0.0 --port=8000
Restart=always
RestartSec=10
Environment=PATH=/usr/bin:/usr/local/bin
Environment=APP_ENV=production

[Install]
WantedBy=multi-user.target
SYSTEMDEOF

    # Reload systemd and enable service
    systemctl daemon-reload
    systemctl enable stratagemai-laravel.service
    
    print_success "Systemd services created"
}

# Function to create management scripts
create_management_scripts() {
    print_status "Creating management scripts..."
    
    # Create start script
    cat > "/usr/local/bin/stratagemai-start" << 'STARTEOF'
#!/bin/bash
echo "Starting StratagemAI services..."
supervisorctl start stratagemai-crawler-api
supervisorctl start stratagemai-continuous-crawler
supervisorctl start stratagemai-horizon
systemctl start stratagemai-laravel
echo "All services started!"
STARTEOF

    # Create stop script
    cat > "/usr/local/bin/stratagemai-stop" << 'STOPEOF'
#!/bin/bash
echo "Stopping StratagemAI services..."
supervisorctl stop stratagemai-crawler-api
supervisorctl stop stratagemai-continuous-crawler
supervisorctl stop stratagemai-horizon
systemctl stop stratagemai-laravel
echo "All services stopped!"
STOPEOF

    # Create status script
    cat > "/usr/local/bin/stratagemai-status" << 'STATUSEOF'
#!/bin/bash
echo "=== StratagemAI Service Status ==="
echo
echo "Supervisor Services:"
supervisorctl status stratagemai-crawler-api
supervisorctl status stratagemai-continuous-crawler
supervisorctl status stratagemai-horizon
echo
echo "Systemd Services:"
systemctl status stratagemai-laravel --no-pager -l
echo
echo "Web Server:"
systemctl status nginx --no-pager -l
echo
echo "Database:"
systemctl status mysql --no-pager -l
echo
echo "Cache:"
systemctl status redis-server --no-pager -l
STATUSEOF

    # Create restart script
    cat > "/usr/local/bin/stratagemai-restart" << 'RESTARTEOF'
#!/bin/bash
echo "Restarting StratagemAI services..."
/usr/local/bin/stratagemai-stop
sleep 5
/usr/local/bin/stratagemai-start
echo "All services restarted!"
RESTARTEOF

    # Create logs script
    cat > "/usr/local/bin/stratagemai-logs" << 'LOGSEOF'
#!/bin/bash
case "$1" in
    "laravel")
        tail -f /opt/stratagemai/stratagemai-tool/storage/logs/laravel.log
        ;;
    "crawler-api")
        tail -f /var/log/supervisor/stratagemai-crawler-api.log
        ;;
    "continuous-crawler")
        tail -f /var/log/supervisor/stratagemai-continuous-crawler.log
        ;;
    "horizon")
        tail -f /var/log/supervisor/stratagemai-horizon.log
        ;;
    "nginx")
        tail -f /var/log/nginx/access.log
        ;;
    "error")
        tail -f /var/log/nginx/error.log
        ;;
    *)
        echo "Usage: stratagemai-logs {laravel|crawler-api|continuous-crawler|horizon|nginx|error}"
        echo "Available logs:"
        echo "  laravel - Laravel application logs"
        echo "  crawler-api - Crawler API service logs"
        echo "  continuous-crawler - Continuous crawler service logs"
        echo "  horizon - Laravel Horizon queue logs"
        echo "  nginx - Nginx access logs"
        echo "  error - Nginx error logs"
        ;;
esac
LOGSEOF

    # Make scripts executable
    chmod +x /usr/local/bin/stratagemai-*
    
    print_success "Management scripts created"
}

# Function to create SSL certificate
create_ssl_certificate() {
    print_status "Creating SSL certificate..."
    
    # Generate self-signed certificate
    openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
        -keyout /etc/ssl/private/stratagemai.key \
        -out /etc/ssl/certs/stratagemai.crt \
        -subj "/C=US/ST=State/L=City/O=Organization/CN=$DOMAIN_NAME"
    
    # Update Nginx configuration to use the new certificate
    sed -i 's|ssl_certificate /etc/ssl/certs/ssl-cert-snakeoil.pem;|ssl_certificate /etc/ssl/certs/stratagemai.crt;|' "$NGINX_SITES_DIR/stratagemai"
    sed -i 's|ssl_certificate_key /etc/ssl/private/ssl-cert-snakeoil.key;|ssl_certificate_key /etc/ssl/private/stratagemai.key;|' "$NGINX_SITES_DIR/stratagemai"
    
    # Reload Nginx
    systemctl reload nginx
    
    print_success "SSL certificate created"
}

# Function to run final setup
final_setup() {
    print_status "Running final setup..."
    
    # Set proper permissions
    chown -R "$STRATAGEMAI_USER:$STRATAGEMAI_USER" "$STRATAGEMAI_HOME"
    chmod -R 755 "$STRATAGEMAI_HOME"
    
    # Create log directories
    mkdir -p /var/log/supervisor
    chown -R "$STRATAGEMAI_USER:$STRATAGEMAI_USER" /var/log/supervisor
    
    # Start all services
    systemctl start mysql redis-server nginx php$PHP_VERSION-fpm
    supervisorctl start all
    
    # Wait for services to start
    sleep 10
    
    # Test services
    if curl -s http://localhost/health > /dev/null; then
        print_success "Web server is responding"
    else
        print_warning "Web server may not be responding correctly"
    fi
    
    print_success "Final setup completed"
}

# Function to display installation summary
display_summary() {
    echo
    echo -e "${GREEN}=== StratagemAI Installation Complete ===${NC}"
    echo
    echo -e "${BLUE}Installation Summary:${NC}"
    echo "  • Domain: https://$DOMAIN_NAME"
    echo "  • Admin Email: $ADMIN_EMAIL"
    echo "  • Database: $DB_NAME"
    echo "  • Installation Directory: $STRATAGEMAI_HOME"
    echo "  • Laravel App: $LARAVEL_APP_DIR"
    echo "  • Python Crawler: $CRAWLER_DIR"
    echo
    echo -e "${BLUE}Service Management Commands:${NC}"
    echo "  • Start all services: stratagemai-start"
    echo "  • Stop all services: stratagemai-stop"
    echo "  • Restart all services: stratagemai-restart"
    echo "  • Check service status: stratagemai-status"
    echo "  • View logs: stratagemai-logs {service}"
    echo
    echo -e "${BLUE}Available Log Commands:${NC}"
    echo "  • stratagemai-logs laravel"
    echo "  • stratagemai-logs crawler-api"
    echo "  • stratagemai-logs continuous-crawler"
    echo "  • stratagemai-logs horizon"
    echo "  • stratagemai-logs nginx"
    echo "  • stratagemai-logs error"
    echo
    echo -e "${BLUE}Next Steps:${NC}"
    echo "  1. Update your DNS to point $DOMAIN_NAME to this server"
    echo "  2. Visit https://$DOMAIN_NAME to access the application"
    echo "  3. Login with email: $ADMIN_EMAIL"
    echo "  4. Configure your crawler settings in the admin panel"
    echo "  5. Set up SSL certificate with Let's Encrypt (recommended)"
    echo
    echo -e "${YELLOW}Important Notes:${NC}"
    echo "  • The system is using a self-signed SSL certificate"
    echo "  • For production, replace with a proper SSL certificate"
    echo "  • Monitor logs regularly for any issues"
    echo "  • Keep the system updated with security patches"
    echo
    echo -e "${GREEN}Installation completed successfully!${NC}"
}

# Main installation function
main() {
    echo -e "${BLUE}StratagemAI Complete Installation Script for Ubuntu${NC}"
    echo -e "${BLUE}===================================================${NC}"
    echo
    
    # Check if running as root
    check_root
    
    # Get user input
    get_user_input
    
    # Run installation steps
    update_system
    install_packages
    configure_mysql
    configure_redis
    create_user
    install_laravel
    install_crawler
    configure_nginx
    configure_php_fpm
    configure_supervisor
    configure_firewall
    configure_fail2ban
    create_systemd_services
    create_management_scripts
    create_ssl_certificate
    final_setup
    
    # Display summary
    display_summary
}

# Run main function
main "$@"
