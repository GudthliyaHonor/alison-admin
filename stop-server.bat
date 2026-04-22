@echo off
setlocal EnableExtensions
chcp 936 >nul

set "NGINX_EXE=D:\Program Files\nginx\nginx-1.26.2\nginx.exe"
set "NGINX_PREFIX=D:\Program Files\nginx\nginx-1.26.2\"
set "NGINX_CONF=conf/nginx.conf"

echo ========================================
echo   Admin Project - One Click Stop
echo ========================================
echo.

echo [1/2] Stop Nginx...
if exist "%NGINX_EXE%" (
    "%NGINX_EXE%" -p "%NGINX_PREFIX%" -c "%NGINX_CONF%" -s quit >nul 2>&1
)
taskkill /F /IM nginx.exe >nul 2>&1
echo [OK] Nginx stop step done.
echo.

echo [2/2] Stop PHP-CGI...
taskkill /F /IM php-cgi.exe >nul 2>&1
echo [OK] PHP-CGI stop step done.
echo.

echo ========================================
echo   Done
echo ========================================
echo.
pause
exit /b 0
