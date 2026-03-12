@echo off
REM Smart Meter Weather Widget Setup for Windows

echo ==================================
echo Weather Widget Setup
echo ==================================
echo.

REM Step 1: Create database migration
echo Step 1: Running database migration...
cd /d "%~dp0"

REM Check if PHP is available
where php >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo × PHP not found in PATH
    echo Please ensure PHP is installed and added to your system PATH
    pause
    exit /b 1
)

REM Run migration
php migrate_db.php

if %ERRORLEVEL% EQU 0 (
    echo Database migration completed successfully
) else (
    echo × Database migration failed - Please check the error above
    pause
    exit /b 1
)

echo.
echo ==================================
echo Setup Complete!
echo ==================================
echo.
echo Next steps:
echo 1. Clear your browser cache and cookies
echo 2. Log in to your dashboard
echo 3. Click 'Enable Weather' button to set up location
echo 4. Choose either 'Get Device Location' or 'Open Map'
echo 5. Weather widget will appear with real-time data
echo.
echo Configuration:
echo - API Key: ac7e7cc1183fb05ac69789eb5e3c13e8
echo - API Name: Energix
echo - Service: OpenWeatherMap
echo.
echo For more details, see WEATHER_WIDGET_README.md
echo.
pause
