@echo off
rem Makes the upload folder for a web host.
cd /d "%~dp0"
set PHP=php
if exist C:\xampp\php\php.exe set PHP=C:\xampp\php\php.exe
"%PHP%" backend/setup.php upload
pause
