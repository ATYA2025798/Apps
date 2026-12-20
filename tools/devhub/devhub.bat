@echo off
chcp 65001 > nul
cd /d "%~dp0"
title DevHub

rem ---- already running? just open the page (one DevHub at a time)
netstat -ano -p tcp | findstr /R /C:"127.0.0.1:7777 .*LISTENING" >nul && (
  start "" "http://127.0.0.1:7777"
  exit /b 0
)

rem ---- find PHP: PATH, then Laragon, then XAMPP (edit DEVHUB_PHP below to force one) ----
set "DEVHUB_PHP="
where php >nul 2>nul && set "DEVHUB_PHP=php"
if not defined DEVHUB_PHP for /d %%D in ("C:\laragon\bin\php\php-8*") do set "DEVHUB_PHP=%%D\php.exe"
if not defined DEVHUB_PHP if exist "C:\xampp\php\php.exe" set "DEVHUB_PHP=C:\xampp\php\php.exe"
if not defined DEVHUB_PHP (
  echo لم أجد PHP. ثبّت PHP 8.2+ أو أضفه إلى PATH ثم أعد التشغيل.
  pause
  exit /b 1
)

echo DevHub: http://127.0.0.1:7777  (اترك هذه النافذة مفتوحة)
start "" "http://127.0.0.1:7777"
"%DEVHUB_PHP%" -S 127.0.0.1:7777 -t public
pause
