@echo off
setlocal EnableExtensions EnableDelayedExpansion
chcp 936 >nul

cd /d "%~dp0"

set "PHP_CGI=D:\php-8.1.34-Win32-vs16-x64\php-cgi.exe"
set "NGINX_EXE=D:\Program Files\nginx\nginx-1.26.2\nginx.exe"
set "NGINX_PREFIX=D:\Program Files\nginx\nginx-1.26.2\"
set "NGINX_CONF=conf/nginx.conf"
set "PHP_HOST=127.0.0.1"
set "PHP_PORT=9000"
set "API_URL=http://localhost/api/test/hello"

echo ========================================
echo   Admin Project - One Click Start
echo ========================================
echo.

echo [1/5] Clear laravel caches...
if exist "app\base\bootstrap\cache\modules.php" del /f /q "app\base\bootstrap\cache\modules.php" >nul 2>&1
where php >nul 2>&1
if %errorlevel% equ 0 (
    php artisan optimize:clear >nul 2>&1
)
echo [OK] Cache step done.
echo.

echo [2/5] Ensure PHP-CGI listening at %PHP_HOST%:%PHP_PORT% ...
call :is_listening
if "!LISTENING!"=="1" (
    echo [OK] Port %PHP_PORT% is already listening.
) else (
    if not exist "%PHP_CGI%" (
        echo [X] php-cgi.exe not found: %PHP_CGI%
        goto :fail
    )
    powershell -NoProfile -ExecutionPolicy Bypass -Command ^
      "Start-Process -FilePath '%PHP_CGI%' -ArgumentList '-b %PHP_HOST%:%PHP_PORT%' -WindowStyle Hidden"
    call :wait_for_port
    if "!LISTENING!"=="1" (
        echo [OK] PHP-CGI started.
    ) else (
        echo [X] PHP-CGI failed to start or bind port %PHP_PORT%.
        goto :fail
    )
)
echo.

echo [3/5] Start or reload Nginx...
if not exist "%NGINX_EXE%" (
    echo [X] nginx.exe not found: %NGINX_EXE%
    goto :fail
)

tasklist | findstr /i "nginx.exe" >nul 2>&1
if %errorlevel% neq 0 (
    "%NGINX_EXE%" -p "%NGINX_PREFIX%" -c "%NGINX_CONF%"
) else (
    "%NGINX_EXE%" -p "%NGINX_PREFIX%" -c "%NGINX_CONF%" -s reload >nul 2>&1
)
echo [OK] Nginx step done.
echo.

echo [4/5] Check route list...
where php >nul 2>&1
if %errorlevel% equ 0 (
    php artisan route:list >nul 2>&1
    if %errorlevel% equ 0 (
        echo [OK] route:list passed.
    ) else (
        echo [!] route:list failed. Check laravel logs.
    )
) else (
    echo [!] php command not found in PATH, skip route:list.
)
echo.

echo [5/5] API smoke test...
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "try { $r=Invoke-WebRequest -Uri '%API_URL%' -Method POST -ContentType 'application/json' -Body '{}' -UseBasicParsing; Write-Host ('StatusCode: ' + $r.StatusCode); Write-Host $r.Content } catch { if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode; Write-Host ('StatusCode: ' + $code); try { $sr = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream()); Write-Host $sr.ReadToEnd() } catch { Write-Host $_.Exception.Message } } else { Write-Host ('RequestFailed: ' + $_.Exception.Message) } }"

echo.
echo ========================================
echo   Done
echo ========================================
echo   Project dir: %CD%
echo   Site URL: http://localhost
echo.
pause
exit /b 0

:is_listening
set "LISTENING=0"
netstat -ano | findstr /R /C:":%PHP_PORT% .*LISTENING" >nul 2>&1
if %errorlevel% equ 0 set "LISTENING=1"
exit /b 0

:wait_for_port
set "LISTENING=0"
for /l %%I in (1,1,5) do (
    call :is_listening
    if "!LISTENING!"=="1" exit /b 0
    timeout /t 1 >nul
)
exit /b 0

:fail
echo.
echo ========================================
echo   Start Failed
echo ========================================
echo   Please check nginx and php-cgi paths in this script.
echo.
pause
exit /b 1
