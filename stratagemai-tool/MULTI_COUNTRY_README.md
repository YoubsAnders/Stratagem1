# Multi-Country System Documentation

## Overview

The StratagemAI project has been adapted to support multi-country functionality, specifically for Cameroon (CM), Central African Republic (CF), and Chad (TD). This system allows users to switch between countries and automatically adapts all data and configurations accordingly.

## Features

### Country Selection Interface
- **Location**: `/admin/configurations/country-selector`
- **Functionality**: Visual country selection with flag icons
- **Automatic Adaptation**: All data and options change based on selected country

### Geographic Focus Filtering
- Keywords are filtered by the active country's geographic focus
- Only relevant geographic options are shown in forms
- Data isolation ensures country-specific information

### Database Structure
- `country_configurations` table stores country settings
- Active country is cached for performance
- Country-specific seeders for initial data

## Installation & Setup

### Automated Setup (Recommended)
Run the initialization script:

**Windows:**
```batch
init-multicountry.bat
```

**Linux/Mac:**
```bash
./init-multicountry.sh
```

### Manual Setup
If you prefer manual setup:

1. **Run Migrations:**
   ```bash
   php artisan migrate
   ```

2. **Seed Country Configurations:**
   ```bash
   php artisan db:seed --class=CountryConfigurationSeeder
   ```

3. **Seed Geographic Focus:**
   ```bash
   php artisan db:seed --class=GeographicFocusSeeder
   ```

4. **Seed Country-Specific Data:**
   ```bash
   php artisan db:seed --class=CountrySpecificSeeder --country=CM
   php artisan db:seed --class=CountrySpecificSeeder --country=CF
   php artisan db:seed --class=CountrySpecificSeeder --country=TD
   ```

5. **Clear Cache:**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

## Testing

### Automated Tests
Run the comprehensive test suite:
```bash
php test-multicountry.php
```

### Manual Testing Steps

1. **Access Country Selector:**
   - Navigate to `/admin/configurations/country-selector`
   - Verify all three countries are displayed with flags

2. **Test Country Switching:**
   - Click on "République Centrafricaine (RCA)"
   - Confirm the active country changes
   - Check that you're redirected appropriately

3. **Test Keyword Creation:**
   - Go to keyword creation form
   - Verify geographic focus options match the active country
   - Create a test keyword and confirm it saves correctly

4. **Test Data Adaptation:**
   - Switch between countries
   - Verify that keyword lists and options change accordingly
   - Check that geographic focus filters work properly

## Architecture

### Core Components

#### CountryConfiguration Model
- **Location**: `app/Models/CountryConfiguration.php`
- **Purpose**: Manages country settings and active state
- **Key Methods**:
  - `getActiveCountry()`: Returns current active country
  - `switchToCountry($code)`: Changes active country
  - `getAllowedCountries()`: Returns available countries

#### CountrySelector Livewire Component
- **Location**: `app/Livewire/Admin/Configurations/CountrySelector.php`
- **Purpose**: Provides country selection UI
- **Features**: Authorization, confirmation dialogs, redirects

#### Geographic Focus Integration
- **Modified**: `app/Livewire/Admin/Keywords/Index.php`
- **Function**: Filters geographic options by active country
- **Method**: `getAllowedGeographicFocusCodes()`

### Database Schema

#### country_configurations Table
```sql
- id (primary key)
- country_code (unique, e.g., 'CM', 'CF', 'TD')
- country_name (e.g., 'Cameroun', 'République Centrafricaine')
- flag (emoji flag)
- currency (e.g., 'XAF', 'XAF', 'XAF')
- language (e.g., 'french', 'french', 'french')
- is_active (boolean, only one true at a time)
- settings (JSON, additional configuration)
- created_at, updated_at
```

### Country Codes & Settings

| Country Code | Country Name | Flag | Currency | Language |
|-------------|-------------|------|----------|----------|
| CM | Cameroun | 🇨🇲 | XAF | french |
| CF | République Centrafricaine | 🇨🇫 | XAF | french |
| TD | Tchad | 🇹🇩 | XAF | french |

## API Integration

The system automatically adapts API responses based on the active country:

- Geographic focus options are filtered
- Country-specific data is prioritized
- Language and currency settings are applied

## Security Considerations

- Country switching requires proper authorization
- Data isolation prevents cross-country data leakage
- Active country is cached per session/user

## Troubleshooting

### Common Issues

1. **Country Not Switching:**
   - Check database connection
   - Verify CountryConfigurationSeeder ran successfully
   - Clear application cache

2. **Geographic Options Not Filtering:**
   - Ensure GeographicFocusSeeder completed
   - Check active country in cache
   - Verify keyword component modifications

3. **Seeder Failures:**
   - Run migrations first
   - Check database permissions
   - Verify foreign key constraints

### Debug Commands

```bash
# Check active country
php artisan tinker
>>> App\Models\CountryConfiguration::getActiveCountry()

# List all countries
>>> App\Models\CountryConfiguration::getAllowedCountries()

# Clear all cache
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

## Future Enhancements

- **Additional Countries**: Easy to extend by adding to CountryConfigurationSeeder
- **Country-Specific Settings**: JSON settings field allows customization
- **User Preferences**: Per-user country preferences
- **API Endpoints**: RESTful endpoints for country management
- **Audit Logging**: Track country switches for compliance

## Support

For issues or questions about the multi-country system:
1. Run the test script: `php test-multicountry.php`
2. Check logs in `storage/logs/laravel.log`
3. Verify database state with phpMyAdmin or similar
4. Review this documentation and code comments