#!/bin/bash
# Smart Meter Weather Widget Setup Script

echo "=================================="
echo "Weather Widget Setup"
echo "=================================="
echo ""

# Step 1: Create database migration
echo "Step 1: Running database migration..."
php migrate_db.php

if [ $? -eq 0 ]; then
    echo "✓ Database migration completed successfully"
else
    echo "✗ Database migration failed - Please check the error above"
    exit 1
fi

echo ""
echo "=================================="
echo "Setup Complete!"
echo "=================================="
echo ""
echo "Next steps:"
echo "1. Clear your browser cache and cookies"
echo "2. Log in to your dashboard"
echo "3. Click 'Enable Weather' button to set up location"
echo "4. Choose either 'Get Device Location' or 'Open Map'"
echo "5. Weather widget will appear with real-time data"
echo ""
echo "Configuration:"
echo "- API Key: ac7e7cc1183fb05ac69789eb5e3c13e8"
echo "- API Name: Energix"
echo "- Service: OpenWeatherMap"
echo ""
echo "For more details, see WEATHER_WIDGET_README.md"
