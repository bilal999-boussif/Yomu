@echo off
title Yomu - Manga & Anime
cd /d "%~dp0"

REM Start Weeb-CLI for ad-free anime streams (requires Python 3.10+)
call "%~dp0start-weeb.bat"

start "" http://127.0.0.1:8000
php artisan serve
pause
