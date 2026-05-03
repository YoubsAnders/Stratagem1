#!/bin/bash

echo "Testing systemd approach for StratagemAI services..."

# Test if we can run systemctl commands
echo "1. Testing systemctl access..."
if sudo systemctl --version > /dev/null 2>&1; then
    echo "   ✓ systemctl is available"
else
    echo "   ✗ systemctl is not available or requires sudo"
    exit 1
fi

# Test if services are installed
echo "2. Checking if services are installed..."
if sudo systemctl list-unit-files | grep -q "stratagem-crawler-api"; then
    echo "   ✓ stratagem-crawler-api service is installed"
else
    echo "   ✗ stratagem-crawler-api service is not installed"
    echo "   Run: ./install-systemd-services.sh"
fi

if sudo systemctl list-unit-files | grep -q "stratagem-continuous-crawler"; then
    echo "   ✓ stratagem-continuous-crawler service is installed"
else
    echo "   ✗ stratagem-continuous-crawler service is not installed"
    echo "   Run: ./install-systemd-services.sh"
fi

# Test service status
echo "3. Checking service status..."
echo "   API Service: $(sudo systemctl is-active stratagem-crawler-api 2>/dev/null || echo 'not installed')"
echo "   Crawler Service: $(sudo systemctl is-active stratagem-continuous-crawler 2>/dev/null || echo 'not installed')"

echo ""
echo "To install services: ./install-systemd-services.sh"
echo "To start services: sudo systemctl start stratagem-crawler-api stratagem-continuous-crawler"
echo "To check status: sudo systemctl status stratagem-crawler-api stratagem-continuous-crawler"
