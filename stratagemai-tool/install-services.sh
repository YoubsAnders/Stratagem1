#!/bin/bash

# Cross-platform service installation script for StratagemAI crawler services

echo "Installing StratagemAI crawler services..."

# Detect OS
if [[ "$OSTYPE" == "darwin"* ]]; then
    echo "Detected macOS - using launchd..."
    
    # Create LaunchAgents directory if it doesn't exist
    mkdir -p ~/Library/LaunchAgents
    
    # Copy plist files
    cp launchd/com.stratagemai.crawler-api.plist ~/Library/LaunchAgents/
    cp launchd/com.stratagemai.continuous-crawler.plist ~/Library/LaunchAgents/
    
    # Load the services
    launchctl load ~/Library/LaunchAgents/com.stratagemai.crawler-api.plist
    launchctl load ~/Library/LaunchAgents/com.stratagemai.continuous-crawler.plist
    
    echo "✓ Launchd services installed successfully!"
    echo ""
    echo "To start services:"
    echo "  launchctl start com.stratagemai.crawler-api"
    echo "  launchctl start com.stratagemai.continuous-crawler"
    echo ""
    echo "To check status:"
    echo "  launchctl list | grep stratagemai"
    echo ""
    echo "To stop services:"
    echo "  launchctl stop com.stratagemai.crawler-api"
    echo "  launchctl stop com.stratagemai.continuous-crawler"
    
elif [[ "$OSTYPE" == "linux-gnu"* ]]; then
    echo "Detected Linux - using systemd..."
    
    # Copy service files to systemd directory
    sudo cp systemd/stratagem-crawler-api.service /etc/systemd/system/
    sudo cp systemd/stratagem-continuous-crawler.service /etc/systemd/system/
    
    # Reload systemd daemon
    sudo systemctl daemon-reload
    
    # Enable services (but don't start them yet)
    sudo systemctl enable stratagem-crawler-api.service
    sudo systemctl enable stratagem-continuous-crawler.service
    
    echo "✓ Systemd services installed successfully!"
    echo ""
    echo "To start services:"
    echo "  sudo systemctl start stratagem-crawler-api"
    echo "  sudo systemctl start stratagem-continuous-crawler"
    echo ""
    echo "To check status:"
    echo "  sudo systemctl status stratagem-crawler-api"
    echo "  sudo systemctl status stratagem-continuous-crawler"
    echo ""
    echo "To stop services:"
    echo "  sudo systemctl stop stratagem-crawler-api"
    echo "  sudo systemctl stop stratagem-continuous-crawler"
    
else
    echo "Unsupported OS: $OSTYPE"
    echo "This script supports macOS and Linux only."
    exit 1
fi

echo ""
echo "Services are now ready to be managed from the Laravel UI!"
