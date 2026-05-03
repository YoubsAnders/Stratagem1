#!/bin/bash

# Multi-Country System Initialization Script
# This script sets up the multi-country functionality for StratagemAI

echo "🚀 Initializing Multi-Country System for StratagemAI"
echo "=================================================="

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

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    print_error "Please run this script from the Laravel project root directory"
    exit 1
fi

print_status "Checking PHP and Composer..."
php --version > /dev/null 2>&1
if [ $? -ne 0 ]; then
    print_error "PHP is not installed or not in PATH"
    exit 1
fi

composer --version > /dev/null 2>&1
if [ $? -ne 0 ]; then
    print_error "Composer is not installed or not in PATH"
    exit 1
fi

print_success "PHP and Composer are available"

# Install dependencies if needed
if [ ! -d "vendor" ]; then
    print_status "Installing Composer dependencies..."
    composer install --no-interaction
    if [ $? -ne 0 ]; then
        print_error "Failed to install Composer dependencies"
        exit 1
    fi
    print_success "Composer dependencies installed"
fi

# Copy environment file if it doesn't exist
if [ ! -f ".env" ]; then
    print_status "Creating .env file from .env.example..."
    cp .env.example .env
    print_warning "Please configure your .env file with database credentials"
    print_warning "Press Enter to continue after configuration..."
    read
fi

# Generate application key if not set
if ! grep -q "APP_KEY=.*[^=]" .env; then
    print_status "Generating application key..."
    php artisan key:generate
    print_success "Application key generated"
fi

# Run migrations
print_status "Running database migrations..."
php artisan migrate --force
if [ $? -ne 0 ]; then
    print_error "Failed to run migrations"
    exit 1
fi
print_success "Database migrations completed"

# Run seeders
print_status "Running database seeders..."

# Country Configuration Seeder
print_status "Seeding country configurations..."
php artisan db:seed --class=CountryConfigurationSeeder --force
if [ $? -ne 0 ]; then
    print_error "Failed to seed country configurations"
    exit 1
fi
print_success "Country configurations seeded"

# Geographic Focus Seeder
print_status "Seeding geographic focus data..."
php artisan db:seed --class=GeographicFocusSeeder --force
if [ $? -ne 0 ]; then
    print_error "Failed to seed geographic focus"
    exit 1
fi
print_success "Geographic focus seeded"

# Other essential seeders
print_status "Seeding other essential data..."
php artisan db:seed --class=UserSeeder --force
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=SourceSeeder --force
php artisan db:seed --class=CompetitorSeeder --force
print_success "Essential data seeded"

# Country-specific seeders
print_status "Seeding country-specific data..."

print_status "Seeding Cameroon data..."
php artisan db:seed --class=CountrySpecificSeeder --force -- --country=CM

print_status "Seeding Central African Republic data..."
php artisan db:seed --class=CountrySpecificSeeder --force -- --country=CF

print_status "Seeding Chad data..."
php artisan db:seed --class=CountrySpecificSeeder --force -- --country=TD

print_success "Country-specific data seeded"

# Clear and cache config
print_status "Clearing and caching configuration..."
php artisan config:clear
php artisan config:cache
php artisan route:clear
php artisan route:cache
php artisan view:clear
php artisan view:cache
print_success "Configuration cached"

# Run tests
print_status "Running multi-country system tests..."
php test-multicountry.php
if [ $? -ne 0 ]; then
    print_warning "Some tests failed - please check the output above"
else
    print_success "All tests passed!"
fi

echo ""
echo "=================================================="
print_success "Multi-Country System Initialization Complete!"
echo ""
echo "Next steps:"
echo "1. Access the application at your configured URL"
echo "2. Go to /admin/configurations/country-selector to switch countries"
echo "3. Test keyword creation with different geographic focus options"
echo "4. Verify that data adapts automatically when switching countries"
echo ""
print_status "Default active country: Cameroon (CM)"
print_status "Available countries: Cameroon (CM), Central African Republic (CF), Chad (TD)"