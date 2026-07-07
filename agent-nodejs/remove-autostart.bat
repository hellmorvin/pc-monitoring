@echo off
chcp 65001 >nul

schtasks /Delete /TN "PC Monitoring Agent" /F >nul 2>nul
reg delete "HKCU\Software\Microsoft\Windows\CurrentVersion\Run" /v "PC Monitoring Agent" /f >nul 2>nul
echo PC Monitoring Agent removed from Windows autostart.
