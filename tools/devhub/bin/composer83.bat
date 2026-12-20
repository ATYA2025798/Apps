@echo off
rem Composer on Laragon PHP 8.3 (the PATH php is XAMPP 8.2, too old for the projects)
setlocal DISABLEDELAYEDEXPANSION
"C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe" "C:\ProgramData\ComposerSetup\bin\composer.phar" %*
