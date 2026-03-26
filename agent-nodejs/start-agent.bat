@echo off
title PC Monitoring Agent - Автозапуск
color 0A
echo ========================================
echo    PC MONITORING AGENT v3.0
echo    Установка и запуск
echo ========================================
echo.

cd /d "%~dp0"

:: Проверка наличия Node.js
where node >nul 2>nul
if %errorlevel% neq 0 (
    echo ❌ Node.js не найден!
    echo.
    echo Пожалуйста, установите Node.js с сайта:
    echo https://nodejs.org/
    echo.
    pause
    exit /b 1
)

echo ✅ Node.js найден

:: Проверка наличия package.json
if not exist package.json (
    echo ❌ package.json не найден!
    echo.
    pause
    exit /b 1
)

:: Установка зависимостей если нет папки node_modules
if not exist node_modules (
    echo.
    echo 📦 Установка зависимостей...
    call npm install
)

:: Удаление старого config.json если нужно перерегистрироваться
if exist config.json (
    echo.
    echo ⚠️ Найден существующий config.json
    choice /C YN /M "Удалить и перерегистрировать компьютер? "
    if errorlevel 2 (
        echo ✅ Оставляем существующую конфигурацию
    ) else (
        del config.json
        echo ✅ Конфигурация удалена, будет выполнена новая регистрация
    )
)

echo.
echo 🚀 Запуск агента...
echo.

:: Запуск агента
node agent-final.js

pause