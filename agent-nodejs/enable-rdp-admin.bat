@echo off
chcp 65001 >nul
setlocal

net session >nul 2>nul
if errorlevel 1 (
    echo Requesting administrator rights to enable Remote Desktop...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b 0
)

echo Enabling Remote Desktop...
reg add "HKLM\SYSTEM\CurrentControlSet\Control\Terminal Server" /v fDenyTSConnections /t REG_DWORD /d 0 /f
if errorlevel 1 (
    echo Failed to enable RDP in registry. Run this file as administrator.
    exit /b 1
)
reg add "HKLM\SYSTEM\CurrentControlSet\Control\Terminal Server\WinStations\RDP-Tcp" /v UserAuthentication /t REG_DWORD /d 1 /f

echo Enabling Remote Desktop firewall rules...
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
    "$groups = @('Remote Desktop','Удаленный рабочий стол','@FirewallAPI.dll,-28752');" ^
    "foreach ($group in $groups) { Enable-NetFirewallRule -DisplayGroup $group -ErrorAction SilentlyContinue };" ^
    "Get-NetFirewallRule -Name 'RemoteDesktop*' -ErrorAction SilentlyContinue | Enable-NetFirewallRule -ErrorAction SilentlyContinue"

echo Starting TermService...
sc config TermService start= demand
net start TermService >nul 2>nul

echo Checking RDP port...
powershell -NoProfile -ExecutionPolicy Bypass -Command "Test-NetConnection -ComputerName 127.0.0.1 -Port 3389"

echo Done.
endlocal
