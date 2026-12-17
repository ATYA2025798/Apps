@echo off
chcp 65001 > nul
rem Clones the 10 portfolio apps (one folder per branch until the PRs are merged) into a projects folder.
rem Usage: clone-apps.bat C:\Projects     (already-cloned folders are updated with git pull)
setlocal
set "ROOT=%~1"
if "%ROOT%"=="" set "ROOT=C:\Projects"
if not exist "%ROOT%" mkdir "%ROOT%"
for %%A in (01-kafala 02-takiya 03-halaqat 04-eyadati 05-nabd 06-dukkani 07-wassel 08-siyanati 09-academia 10-liyaqa) do (
  if exist "%ROOT%\%%A\.git" (
    echo ==== تحديث %%A
    git -C "%ROOT%\%%A" pull --ff-only
  ) else (
    echo ==== نسخ %%A
    git clone --single-branch -b app/%%A https://github.com/ATYA2025798/Apps.git "%ROOT%\%%A"
  )
)
echo.
echo تم. افتح DevHub واكتب "%ROOT%" في مجلدات المشاريع.
pause
