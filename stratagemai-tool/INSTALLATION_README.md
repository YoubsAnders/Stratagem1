# StratagemAI Installation Guide

## Overview

This guide provides comprehensive instructions for installing StratagemAI on an Ubuntu server. The installation script automates the setup of both the Laravel application and Python crawler components.

## Prerequisites

### System Requirements

- **Operating System**: Ubuntu 20.04 LTS or later
- **RAM**: Minimum 4GB (8GB recommended for production)
- **Storage**: Minimum 20GB free space
- **CPU**: 2 cores minimum (4 cores recommended)
- **Network**: Internet connection for package downloads

### Required Access

- Root access to the server
- Domain name pointing to the server (optional for initial setup)
- Basic knowledge of Linux command line

## Quick Installation

### 1. Download the Installation Script

```bash
# Clone the repository or download the installation script
git clone <your-repository-url>
cd stratagemai-tool

# Make the script executable
chmod +x install-stratagemai-ubuntu.sh
```

### 2. Run the Installation Script

```bash
# Run as root
sudo ./install-stratagemai-ubuntu.sh
```

The script will prompt you for:
- Domain name (e.g., stratagemai.yourdomain.com)
- Database password
- Admin email address
- Admin password

### 3. Wait for Installation

The installation process typically takes 10-15 minutes and includes:
- System package updates
- PHP 8.2, MySQL, Redis, Nginx installation
- Laravel application setup
- Python crawler installation
- Service configuration
- SSL certificate generation

## Manual Installation Steps

If you prefer to install manually or need to troubleshoot, follow these steps:

### 1. Update System Packages

```bash
sudo apt update && sudo apt upgrade -y
```

### 2. Install Required Packages

```bash
# Essential packages
sudo apt install -y curl wget git unzip software-properties-common

# PHP 8.2 and extensions
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.2 php8.2-fpm php8.2-cli php8.2-common php8.2-mysql php8.2-zip php8.2-gd php8.2-mbstring php8.2-curl php8.2-xml php8.2-bcmath php8.2-intl php8.2-redis php8.2-imagick

# Composer
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer

# Node.js and npm
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo bash -
sudo apt install -y nodejs

# Python 3.11
sudo apt install -y python3.11 python3.11-pip python3.11-venv python3.11-dev

# Additional Python packages
sudo apt install -y build-essential libssl-dev libffi-dev libxml2-dev libxslt1-dev zlib1g-dev libjpeg-dev libpng-dev libfreetype6-dev

# Web server and database
sudo apt install -y nginx mysql-server redis-server supervisor
```

### 3. Configure MySQL

```bash
# Start MySQL
sudo systemctl start mysql
sudo systemctl enable mysql

# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -e "CREATE DATABASE stratagemai;"
sudo mysql -e "CREATE USER 'stratagemai'@'localhost' IDENTIFIED BY 'your_password';"
sudo mysql -e "GRANT ALL PRIVILEGES ON stratagemai.* TO 'stratagemai'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

### 4. Configure Redis

```bash
# Start Redis
sudo systemctl start redis-server
sudo systemctl enable redis-server

# Configure Redis
sudo sed -i 's/^# maxmemory <bytes>/maxmemory 256mb/' /etc/redis/redis.conf
sudo sed -i 's/^# maxmemory-policy noeviction/maxmemory-policy allkeys-lru/' /etc/redis/redis.conf
sudo systemctl restart redis-server
```

### 5. Install Laravel Application

```bash
# Create application directory
sudo mkdir -p /opt/stratagemai/stratagemai-tool
sudo chown -R stratagemai:stratagemai /opt/stratagemai

# Copy application files
sudo cp -r . /opt/stratagemai/stratagemai-tool/

# Install dependencies
cd /opt/stratagemai/stratagemai-tool
composer install --no-dev --optimize-autoloader
npm install
npm run build

# Configure environment
cp .env.example .env
php artisan key:generate

# Update .env with your database credentials
# Run migrations
php artisan migrate --force

# Create admin user
php artisan tinker --execute="
\$user = new App\\Models\\User();
\$user->name = 'Admin';
\$user->email = 'admin@yourdomain.com';
\$user->password = Hash::make('your_password');
\$user->email_verified_at = now();
\$user->save();
"

# Seed database
php artisan db:seed --force

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Install Python Crawler

```bash
# Create crawler directory
sudo mkdir -p /opt/stratagemai/stratagem-crawler-v3.1
sudo chown -R stratagemai:stratagemai /opt/stratagemai

# Copy crawler files
sudo cp -r ../stratagem-crawler-v3.1/* /opt/stratagemai/stratagem-crawler-v3.1/

# Setup Python environment
cd /opt/stratagemai/stratagem-crawler-v3.1
python3.11 -m venv venv
source venv/bin/activate
pip install --upgrade pip
pip install -r requirements.txt

# Install spaCy models
python -m spacy download en_core_web_sm
python -m spacy download fr_core_news_sm

# Create necessary directories
mkdir -p logs data
```

### 7. Configure Nginx

```bash
# Create Nginx configuration
sudo tee /etc/nginx/sites-available/stratagemai > /dev/null << 'EOF'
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

    # SSL Configuration
    ssl_certificate /etc/ssl/certs/stratagemai.crt;
    ssl_certificate_key /etc/ssl/private/stratagemai.key;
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
EOF

# Enable the site
sudo ln -sf /etc/nginx/sites-available/stratagemai /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default

# Test configuration
sudo nginx -t

# Restart Nginx
sudo systemctl restart nginx
sudo systemctl enable nginx
```

### 8. Configure Supervisor Services

```bash
# Crawler API service
sudo tee /etc/supervisor/conf.d/stratagemai-crawler-api.conf > /dev/null << 'EOF'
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
EOF

# Continuous crawler service
sudo tee /etc/supervisor/conf.d/stratagemai-continuous-crawler.conf > /dev/null << 'EOF'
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
EOF

# Laravel Horizon service
sudo tee /etc/supervisor/conf.d/stratagemai-horizon.conf > /dev/null << 'EOF'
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
EOF

# Reload Supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start all
```

### 9. Create SSL Certificate

```bash
# Generate self-signed certificate
sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout /etc/ssl/private/stratagemai.key \
    -out /etc/ssl/certs/stratagemai.crt \
    -subj "/C=US/ST=State/L=City/O=Organization/CN=yourdomain.com"

# Reload Nginx
sudo systemctl reload nginx
```

## Service Management

The installation script creates several management commands:

### Start All Services
```bash
sudo stratagemai-start
```

### Stop All Services
```bash
sudo stratagemai-stop
```

### Restart All Services
```bash
sudo stratagemai-restart
```

### Check Service Status
```bash
sudo stratagemai-status
```

### View Logs
```bash
# Laravel application logs
sudo stratagemai-logs laravel

# Crawler API logs
sudo stratagemai-logs crawler-api

# Continuous crawler logs
sudo stratagemai-logs continuous-crawler

# Laravel Horizon logs
sudo stratagemai-logs horizon

# Nginx access logs
sudo stratagemai-logs nginx

# Nginx error logs
sudo stratagemai-logs error
```

## Configuration

### Laravel Configuration

The Laravel application is configured through the `.env` file located at `/opt/stratagemai/stratagemai-tool/.env`. Key settings include:

```env
APP_NAME="StratagemAI"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=stratagemai
DB_USERNAME=stratagemai
DB_PASSWORD=your_password

CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### Python Crawler Configuration

The Python crawler is configured through the `config.yaml` file located at `/opt/stratagemai/stratagem-crawler-v3.1/config.yaml`. Key settings include:

```yaml
laravel_api:
  base_url: "https://yourdomain.com/api/v1"
  bearer_token: "your_bearer_token"
  timeout: 30
  max_retries: 3
  retry_delay: 5

crawler:
  max_concurrent_requests: 5
  request_timeout: 30
  max_retries_per_request: 3
  delay_between_requests: 2

anti_ban:
  enabled: true
  rate_limit_per_domain: 50
  global_rate_limit: 300
```

## Security Considerations

### Firewall Configuration

The installation script configures UFW with the following rules:
- SSH access allowed
- HTTP (80) and HTTPS (443) allowed
- Crawler API (5000) restricted to localhost

### SSL Certificates

For production environments, replace the self-signed certificate with a proper SSL certificate:

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Obtain certificate
sudo certbot --nginx -d yourdomain.com

# Auto-renewal
sudo crontab -e
# Add: 0 12 * * * /usr/bin/certbot renew --quiet
```

### Fail2ban Protection

The installation includes fail2ban protection for:
- SSH brute force attacks
- Nginx HTTP authentication failures
- Rate limiting violations

## Troubleshooting

### Common Issues

#### 1. Services Not Starting

```bash
# Check service status
sudo stratagemai-status

# Check specific service logs
sudo stratagemai-logs crawler-api
sudo stratagemai-logs continuous-crawler
```

#### 2. Database Connection Issues

```bash
# Test MySQL connection
sudo mysql -u stratagemai -p stratagemai

# Check Laravel database configuration
cd /opt/stratagemai/stratagemai-tool
php artisan tinker
# Test: DB::connection()->getPdo();
```

#### 3. Permission Issues

```bash
# Fix ownership
sudo chown -R stratagemai:stratagemai /opt/stratagemai

# Fix permissions
sudo chmod -R 755 /opt/stratagemai
sudo chmod -R 775 /opt/stratagemai/stratagemai-tool/storage
sudo chmod -R 775 /opt/stratagemai/stratagemai-tool/bootstrap/cache
```

#### 4. Nginx Configuration Issues

```bash
# Test Nginx configuration
sudo nginx -t

# Check Nginx error logs
sudo tail -f /var/log/nginx/error.log

# Reload Nginx
sudo systemctl reload nginx
```

### Log Locations

- **Laravel Logs**: `/opt/stratagemai/stratagemai-tool/storage/logs/laravel.log`
- **Crawler API Logs**: `/var/log/supervisor/stratagemai-crawler-api.log`
- **Continuous Crawler Logs**: `/var/log/supervisor/stratagemai-continuous-crawler.log`
- **Laravel Horizon Logs**: `/var/log/supervisor/stratagemai-horizon.log`
- **Nginx Access Logs**: `/var/log/nginx/access.log`
- **Nginx Error Logs**: `/var/log/nginx/error.log`

## Maintenance

### Regular Updates

```bash
# Update system packages
sudo apt update && sudo apt upgrade -y

# Update Laravel dependencies
cd /opt/stratagemai/stratagemai-tool
composer update
npm update

# Update Python dependencies
cd /opt/stratagemai/stratagem-crawler-v3.1
source venv/bin/activate
pip install --upgrade pip
pip list --outdated
pip install --upgrade package_name
```

### Backup Procedures

```bash
# Database backup
sudo mysqldump -u stratagemai -p stratagemai > stratagemai_backup_$(date +%Y%m%d).sql

# Application backup
sudo tar -czf stratagemai_app_backup_$(date +%Y%m%d).tar.gz /opt/stratagemai/stratagemai-tool

# Crawler backup
sudo tar -czf stratagemai_crawler_backup_$(date +%Y%m%d).tar.gz /opt/stratagemai/stratagem-crawler-v3.1
```

### Monitoring

```bash
# Check system resources
htop

# Check disk usage
df -h

# Check memory usage
free -h

# Check service status
sudo stratagemai-status
```

## Support

For additional support or issues:

1. Check the logs using the provided log commands
2. Review the configuration files
3. Check system resources and performance
4. Consult the StratagemAI documentation
5. Contact the development team

## License

This installation script and documentation are provided under the same license as the StratagemAI project.
