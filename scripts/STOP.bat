@echo off
title Residential Association - Stop Servers
echo.
powershell -ExecutionPolicy Bypass -File "%~dp0stop.ps1"
echo.
pause
