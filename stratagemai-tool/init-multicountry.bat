@echo off
REM Multi-Country System Initialization Script for Windows
REM This script sets up the multi-country functionality for StratagemAI

echo 🚀 Initializing Multi-Country System for StratagemAI
echo ==================================================

REM Colors for output (Windows CMD)
set "RED=[91m"
set "GREEN=[92m"
set "YELLOW=[93m"
set "BLUE=[94m"
set "NC=[0m"

:print_status
echo [INFO] %~1
goto :eof

:print_success
echo [SUCCESS] %~1
goto :eof

:print_warning
echo [WARNING] %~1
goto :eof

:print_error
echo [ERROR] %~1
goto :eof

REM Check if we're in the right directory
if not exist "artisan" (
    echo [ERROR] Please run this script from the Laravel project root directory
    pause
    exit /b 1
)

echo [INFO] Checking PHP and Composer...
php --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] PHP is not installed or not in PATH
    pause
    exit /b 1
)

composer --version >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Composer is not installed or not in PATH
    pause
    exit /b 1
)

echo [SUCCESS] PHP and Composer are available

REM Install dependencies if needed
if not exist "vendor" (
    echo [INFO] Installing Composer dependencies...
    composer install --no-interaction
    if %errorlevel% neq 0 (
        echo [ERROR] Failed to install Composer dependencies
        pause
        exit /b 1
    )
    echo [SUCCESS] Composer dependencies installed
)

REM Copy environment file if it doesn't exist
if not exist ".env" (
    echo [INFO] Creating .env file from .env.example...
    copy .env.example .env
    echo [WARNING] Please configure your .env file with database credentials
    echo [WARNING] Press any key to continue after configuration...
    pause
)

REM Generate application key if not set
findstr /r "APP_KEY=.*[^=]" .env >nul
if %errorlevel% neq 0 (
    echo [INFO] Generating application key...
    php artisan key:generate
    echo [SUCCESS] Application key generated
)

REM Run migrations
echo [INFO] Running database migrations...
php artisan migrate --force
if %errorlevel% neq 0 (
    echo [ERROR] Failed to run migrations
    pause
    exit /b 1
)
echo [SUCCESS] Database migrations completed

REM Run seeders
echo [INFO] Running database seeders...

REM Country Configuration Seeder
echo [INFO] Seeding country configurations...
php artisan db:seed --class=CountryConfigurationSeeder --force
if %errorlevel% neq 0 (
    echo [ERROR] Failed to seed country configurations
    pause
    exit /b 1
)
echo [SUCCESS] Country configurations seeded

REM Geographic Focus Seeder
echo [INFO] Seeding geographic focus data...
php artisan db:seed --class=GeographicFocusSeeder --force
if %errorlevel% neq 0 (
    echo [ERROR] Failed to seed geographic focus
    pause
    exit /b 1
)
echo [SUCCESS] Geographic focus seeded

REM Other essential seeders
echo [INFO] Seeding other essential data...
php artisan db:seed --class=UserSeeder --force
php artisan db:seed --class=CategorySeeder --force
php artisan db:seed --class=SourceSeeder --force
php artisan db:seed --class=CompetitorSeeder --force
echo [SUCCESS] Essential data seeded

REM Country-specific seeders
echo [INFO] Seeding country-specific data...

echo [INFO] Seeding Cameroon data...
php artisan db:seed --class=CountrySpecificSeeder --force --country=CM

echo [INFO] Seeding Central African Republic data...
php artisan db:seed --class=CountrySpecificSeeder --force --country=CF

echo [INFO] Seeding Chad data...
php artisan db:seed --class=CountrySpecificSeeder --force --country=TD

echo [SUCCESS] Country-specific data seeded

REM Clear and cache config
echo [INFO] Clearing and caching configuration...
php artisan config:clear
php artisan config:cache
php artisan route:clear
php artisan route:cache
php artisan view:clear
php artisan view:cache
echo [SUCCESS] Configuration cached

REM Run tests
echo [INFO] Running multi-country system tests...
php test-multicountry.php
if %errorlevel% neq 0 (
    echo [WARNING] Some tests failed - please check the output above
) else (
    echo [SUCCESS] All tests passed!
)

echo.
echo ==================================================
echo [SUCCESS] Multi-Country System Initialization Complete!
echo.
echo Next steps:
echo 1. Access the application at your configured URL
echo 2. Go to /admin/configurations/country-selector to switch countries
echo 3. Test keyword creation with different geographic focus options
echo 4. Verify that data adapts automatically when switching countries
echo.
echo [INFO] Default active country: Cameroon (CM)
echo [INFO] Available countries: Cameroon (CM), Central African Republic (CF), Chad (TD)

pause