@echo off
echo Demarrage de Stratagem...

:: Terminal 1 - Laravel
start "Laravel" cmd /k "set PATH=C:\xampp\php85;%PATH% && cd B:\Orbit\Projets\Stratagem\Stratagem\stratagemai-tool && php artisan serve"

:: Terminal 2 - Crawler API
start "Crawler API" cmd /k "cd B:\Orbit\Projets\Stratagem\Stratagem\stratagem-crawler-v3.1\stratagem-crawler-v3.1 && set PYTHONUTF8=1 && set CRAWLER_API_KEY=stratagem-secret-key-2026 && set CRAWLER_API_SECRET=stratagem-secret-2026 && .venv\Scripts\python.exe start_api_with_logging.py"

:: Terminal 3 - Crawler
start "Crawler" cmd /k "cd B:\Orbit\Projets\Stratagem\Stratagem\stratagem-crawler-v3.1\stratagem-crawler-v3.1 && set PYTHONUTF8=1 && .venv\Scripts\python.exe production_main.py"

echo Tous les services sont en cours de demarrage...
echo Attends 10 secondes puis ouvre http://127.0.0.1:8000