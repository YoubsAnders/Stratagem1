#!/bin/bash

# StratagemAI Crawler Dependencies Installation Script
# This script installs all required dependencies for the crawler

set -e  # Exit on any error

echo "🚀 Installing StratagemAI Crawler Dependencies..."
echo "=================================================="

# Check if Python 3 is installed
if ! command -v python3 &> /dev/null; then
    echo "❌ Python 3 is not installed. Please install Python 3.8 or higher."
    exit 1
fi

# Check Python version
PYTHON_VERSION=$(python3 -c "import sys; print(f'{sys.version_info.major}.{sys.version_info.minor}')")
echo "✅ Python version: $PYTHON_VERSION"

# Create virtual environment if it doesn't exist
if [ ! -d "venv" ]; then
    echo "📦 Creating virtual environment..."
    python3 -m venv venv
else
    echo "✅ Virtual environment already exists"
fi

# Activate virtual environment
echo "🔧 Activating virtual environment..."
source venv/bin/activate

# Upgrade pip
echo "⬆️ Upgrading pip..."
pip install --upgrade pip

# Install Python dependencies
echo "📚 Installing Python dependencies..."
pip install -r requirements.txt

# Install spaCy models
echo "🧠 Installing spaCy language models..."
python -m spacy download en_core_web_md
python -m spacy download fr_core_news_md

# Install Playwright browsers
echo "🎭 Installing Playwright browsers..."
playwright install chromium

# Create necessary directories
echo "📁 Creating necessary directories..."
mkdir -p data
mkdir -p logs
mkdir -p cache

# Set permissions
echo "🔐 Setting permissions..."
chmod +x production_main.py
chmod +x main.py

echo ""
echo "✅ Installation completed successfully!"
echo ""
echo "To activate the virtual environment and run the crawler:"
echo "  source venv/bin/activate"
echo "  python3 production_main.py --mode=keywords --limit=1"
echo ""
echo "Or run the original main crawler:"
echo "  python3 main.py --mode=keywords --limit=1"
echo ""
echo "📋 Available modes:"
echo "  --mode=keywords    : Crawl based on keywords from Laravel API"
echo "  --mode=competitors : Crawl competitor websites"
echo "  --mode=both        : Crawl both keywords and competitors"
echo ""
echo "📋 Additional options:"
echo "  --limit=N         : Limit to N results per keyword/competitor"
echo "  --config=file.yaml : Use custom config file"
echo ""
