@echo off
chcp 65001 > nul
rem Clones (or updates) the Apps repository — all 10 apps are merged into main — into a projects folder.
rem Usage: clone-apps.bat C:\Projects
setlocal
set "ROOT=%~1"
if "%ROOT%"=="" set "ROOT=C:\Projects"
if not exist "%ROOT%" mkdir "%ROOT%"
if exist "%ROOT%\Apps\.git" (
  echo ==== تحديث Apps
  git -C "%ROOT%\Apps" pull --ff-only
) else (
  echo ==== نسخ Apps
  git clone https://github.com/ATYA2025798/Apps.git "%ROOT%\Apps"
)
echo.
echo تم. افتح DevHub واكتب "%ROOT%" في مجلدات المشاريع.
pause
