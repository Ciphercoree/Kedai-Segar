@echo off
rem Sets the staff password for the shop on this computer.
cd /d "%~dp0"
set PHP=php
if exist C:\xampp\php\php.exe set PHP=C:\xampp\php\php.exe
"%PHP%" backend/setup.php password
pause
