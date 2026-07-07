@echo off
chcp 65001 >nul
setlocal

echo RDP registry state:
reg query "HKLM\SYSTEM\CurrentControlSet\Control\Terminal Server" /v fDenyTSConnections
echo.

echo Remote Desktop service:
sc query TermService
echo.

echo Local port 3389 check:
powershell -NoProfile -ExecutionPolicy Bypass -Command "Test-NetConnection -ComputerName 127.0.0.1 -Port 3389"

endlocal
