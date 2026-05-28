@echo off
title Yomu - Weeb-CLI stream server
cd /d "%~dp0"

set "WEEB_PORT=8080"
set "WEEB_URL=http://127.0.0.1:%WEEB_PORT%"

REM Find Python
set "PY="
where py >nul 2>&1 && set "PY=py"
if not defined PY where python >nul 2>&1 && set "PY=python"
if not defined PY (
    echo [Yomu] Python not found. Install Python 3.10+ from https://www.python.org/downloads/
    echo        Check "Add python.exe to PATH" during install.
    exit /b 1
)

REM Install weeb-cli REST server if missing
%PY% -m pip show weeb-cli >nul 2>&1
if errorlevel 1 (
    echo [Yomu] Installing weeb-cli with REST server support...
    %PY% -m pip install "weeb-cli[serve-restful]"
    if errorlevel 1 (
        echo [Yomu] pip install failed. Try: %PY% -m pip install "weeb-cli[serve-restful]"
        exit /b 1
    )
)

REM Already running?
curl -s "%WEEB_URL%/health" >nul 2>&1
if not errorlevel 1 (
    echo [Yomu] Weeb-CLI already running on %WEEB_URL%
    exit /b 0
)

echo [Yomu] Starting Weeb-CLI REST server on %WEEB_URL% ...
echo [Yomu] Leave this window open while watching anime in Yomu.

REM Prefer Scripts\weeb-cli.exe, else python -m weeb_cli
set "WEEB_BIN="
for /f "delims=" %%i in ('%PY% -c "import sys,os; p=os.path.join(os.path.dirname(sys.executable),'Scripts','weeb-cli.exe'); print(p if os.path.isfile(p) else '')"') do set "WEEB_BIN=%%i"

if defined WEEB_BIN (
    start "Weeb-CLI" /MIN "%WEEB_BIN%" serve restful --port %WEEB_PORT% --cors
) else (
    start "Weeb-CLI" /MIN %PY% -m weeb_cli serve restful --port %WEEB_PORT% --cors
)

timeout /t 3 /nobreak >nul
curl -s "%WEEB_URL%/health" >nul 2>&1
if errorlevel 1 (
    echo [Yomu] Server is starting... If streams fail, wait a few seconds and refresh the episode page.
) else (
    echo [Yomu] Weeb-CLI ready at %WEEB_URL%
)

exit /b 0
