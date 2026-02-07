@echo off
title Residential Association - Auto Setup
echo.
echo Starting automated setup...
echo.
powershell -ExecutionPolicy Bypass -File "%~dp0setup.ps1"
echo.
echo Press any key to exit (servers will keep running)...
pause >nul
