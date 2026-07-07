@echo off
chcp 65001 >nul
setlocal

net session >nul 2>nul
if errorlevel 1 (
    echo Requesting administrator rights to run the agent...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    endlocal
    exit /b 0
)

cd /d "%~dp0"

if not exist "config.json" (
    echo config.json not found.
    exit /b 1
)

if not exist "node_modules" (
    echo node_modules not found.
    echo Run: npm install
    exit /b 1
)

node "%~dp0agent.js"
endlocal
