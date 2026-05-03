#!/usr/bin/env python3
import sys
sys.path.append('.')

from core.config import Config

print('Testing configuration loading...')
try:
    config = Config.from_yaml('config.production.yaml')
    print(f'✅ Config loaded successfully')
    print(f'Laravel API URL: {config.laravel_api.base_url}')
    print(f'Bearer token: {config.laravel_api.bearer_token[:20]}...')
except Exception as e:
    print(f'❌ Error loading config: {e}')
    import traceback
    traceback.print_exc()
