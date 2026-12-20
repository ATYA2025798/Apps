@echo off
chcp 65001 > nul
rem Creates a "DevHub" shortcut on the Desktop (and in the Start menu) that runs devhub.bat minimised.
setlocal
set "HERE=%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$w = New-Object -ComObject WScript.Shell;" ^
  "foreach ($dir in @([Environment]::GetFolderPath('Desktop'), [Environment]::GetFolderPath('Programs'))) {" ^
  "  $s = $w.CreateShortcut((Join-Path $dir 'DevHub.lnk'));" ^
  "  $s.TargetPath = (Join-Path $env:HERE 'devhub.bat');" ^
  "  $s.WorkingDirectory = $env:HERE;" ^
  "  $s.WindowStyle = 7;" ^
  "  $s.IconLocation = (Join-Path $env:HERE 'public\devhub.ico');" ^
  "  $s.Description = 'DevHub - لوحة المطوّر المحلية';" ^
  "  $s.Save() }"
if errorlevel 1 (
  echo تعذّر إنشاء الاختصار.
) else (
  echo تم: اختصار DevHub على سطح المكتب وفي قائمة ابدأ.
)
pause
