@echo off
chcp 65001 >nul
cd /d "%~dp0"

if not exist "config.json" (
    echo config.json not found.
    echo Create config.json from config.json.example and run this file again.
    pause
    exit /b 1
)

if not exist "node_modules" (
    echo node_modules not found.
    echo Run: npm install
    pause
    exit /b 1
)

node "%~dp0agent.js"
pause
