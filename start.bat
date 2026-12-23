@echo off
rem Starts the shop without Apache. Close this window to stop it.
cd /d "%~dp0"
set PHP=php
if exist C:\xampp\php\php.exe set PHP=C:\xampp\php\php.exe
start "" http://localhost:8000/
"%PHP%" -S localhost:8000 -t . backend/router.php
