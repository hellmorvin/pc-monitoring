@echo off
cd /d "%~dp0"
start /B node agent-final.js > agent.log 2>&1
exit