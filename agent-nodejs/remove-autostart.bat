@echo off
title Удаление PC Monitoring Agent из автозагрузки
color 0C
echo ========================================
echo    УДАЛЕНИЕ АВТОЗАПУСКА
echo ========================================
echo.

set "STARTUP=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup"
set "SHORTCUT=%STARTUP%\PC Monitoring Agent.lnk"

if exist "%SHORTCUT%" (
    del "%SHORTCUT%"
    echo ✅ Автозапуск удален!
) else (
    echo ℹ️ Автозапуск не найден
)

echo.
pause