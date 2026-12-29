@echo off
:: Run as Administrator. Stops D:\xampp Apache service, starts C:\xampp74 Apache + MySQL 3307.
net session >nul 2>&1
if %errorLevel% neq 0 (
  echo Right-click this file - Run as administrator
  pause
  exit /b 1
)

echo Stopping D:\xampp Apache Windows service...
net stop Apache2.4 >nul 2>&1
taskkill /F /IM httpd.exe >nul 2>&1
timeout /t 2 /nobreak >nul

echo Starting C:\xampp74 Apache PHP 7.4...
start "Apache74" /D "C:\xampp74\apache\bin" C:\xampp74\apache\bin\httpd.exe

netstat -ano | findstr ":3307" | findstr LISTENING >nul
if errorlevel 1 (
  echo Starting C:\xampp74 MySQL on port 3307...
  start "MySQL74" /D "C:\xampp74\mysql\bin" C:\xampp74\mysql\bin\mysqld.exe --defaults-file=C:\xampp74\mysql\bin\my.ini --standalone
) else (
  echo MySQL 3307 already running.
)

echo.
echo Open: http://localhost/cake3app/employees/login
echo Footer must say PHP/7.4.33 not 8.2.12
pause
