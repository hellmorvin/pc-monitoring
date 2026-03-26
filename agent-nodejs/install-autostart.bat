@echo off
title Установка PC Monitoring Agent в автозагрузку
color 0A
echo ========================================
echo    УСТАНОВКА АВТОЗАПУСКА
echo ========================================
echo.

cd /d "%~dp0"

:: Создаем VBS скрипт для скрытого запуска
echo CreateObject("Wscript.Shell").Run "node agent-final.js", 0, False > "%CD%\start-hidden.vbs"

:: Создаем ярлык в автозагрузке
set "STARTUP=%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup"
set "SHORTCUT=%STARTUP%\PC Monitoring Agent.lnk"

echo.
echo Создание ярлыка в папке автозагрузки...
echo.

:: Создаем ярлык через PowerShell
powershell -Command "$WScriptShell = New-Object -ComObject WScript.Shell; $Shortcut = $WScriptShell.CreateShortcut('%SHORTCUT%'); $Shortcut.TargetPath = 'wscript.exe'; $Shortcut.Arguments = '%CD%\start-hidden.vbs'; $Shortcut.WorkingDirectory = '%CD%'; $Shortcut.Description = 'PC Monitoring Agent'; $Shortcut.Save()"

if exist "%SHORTCUT%" (
    echo ✅ Автозапуск успешно установлен!
    echo.
    echo Ярлык создан: %SHORTCUT%
) else (
    echo ❌ Ошибка при создании ярлыка
)

echo.
echo ========================================
echo    ГОТОВО!
echo ========================================
echo.
echo Для запуска агента:
echo   - Вручную: запустите start.bat
echo   - Скрыто: запустите start-hidden.vbs
echo   - При старте Windows: агент запустится автоматически
echo.
echo Логи работы: agent.log
echo.
pause