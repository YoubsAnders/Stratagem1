#!/bin/bash
# StratagemAI Continuous Crawler Service Runner
# Ensures virtual environment is activated before running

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

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Get current directory
CURRENT_DIR=$(dirname "$(realpath "$0")")
cd "$CURRENT_DIR" || exit 1

print_status "Starting StratagemAI Continuous Crawler Service..."

# Check if virtual environment exists
if [ ! -d "venv" ]; then
    print_error "Virtual environment not found. Please run ./install_all_dependencies.sh first."
    exit 1
fi

# Activate virtual environment
print_status "Activating virtual environment..."
source venv/bin/activate

# Check if continuous_crawler_service.py exists
if [ ! -f "continuous_crawler_service.py" ]; then
    print_error "continuous_crawler_service.py not found in current directory."
    exit 1
fi

# Create logs directory if it doesn't exist
mkdir -p logs

print_success "Virtual environment activated"
print_status "Starting continuous crawler service..."
print_status "Press Ctrl+C to stop the service"
echo ""

# Run the continuous crawler service
python3 continuous_crawler_service.py "$@"
