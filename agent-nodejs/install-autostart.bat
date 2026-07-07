@echo off
chcp 65001 >nul
setlocal

set "AGENT_DIR=%~dp0"
set "STARTER=%AGENT_DIR%start-agent-hidden.vbs"
set "TASK_NAME=PC Monitoring Agent"

net session >nul 2>nul
if errorlevel 1 (
    echo Requesting administrator rights to install elevated autostart...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    endlocal
    exit /b 0
)

if not exist "%STARTER%" (
    echo start-agent-hidden.vbs not found.
    exit /b 1
)

schtasks /Delete /TN "%TASK_NAME%" /F >nul 2>nul
schtasks /Create /TN "%TASK_NAME%" /SC ONLOGON /RL HIGHEST /TR "wscript.exe %STARTER%" /F >nul 2>nul
if not errorlevel 1 (
    echo PC Monitoring Agent added to Windows Task Scheduler.
    echo It will run hidden after Windows logon.
    endlocal
    exit /b 0
)

reg add "HKCU\Software\Microsoft\Windows\CurrentVersion\Run" /v "%TASK_NAME%" /t REG_SZ /d "wscript.exe %STARTER%" /f >nul
if errorlevel 1 (
    echo Failed to add autostart entry.
    exit /b 1
)

echo PC Monitoring Agent added to Windows registry autostart.
echo It will run hidden after Windows logon.
endlocal
