@echo off
rem ==========================================================================
rem  Caisse LM - lanceur pour Windows
rem  Auteur : LM-Code (https://lm-code.be)
rem
rem  Double-cliquez sur ce fichier : la caisse demarre et s'ouvre dans le
rem  navigateur. Laissez la fenetre ouverte pendant l'utilisation.
rem  (Fichier volontairement sans accents : cmd.exe les interprete mal.)
rem ==========================================================================
setlocal EnableExtensions EnableDelayedExpansion
title Caisse LM
cd /d "%~dp0"

set "PORT=8000"
set "PHP="

rem 1. Recherche de PHP : dossier "php" du projet, PATH, XAMPP, WampServer, Laragon.
if exist "%~dp0php\php.exe" set "PHP=%~dp0php\php.exe"
if not defined PHP (
    where php >nul 2>nul
    if !errorlevel! equ 0 set "PHP=php"
)
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for /d %%D in ("C:\wamp64\bin\php\php8*") do if exist "%%D\php.exe" set "PHP=%%D\php.exe"
if not defined PHP for /d %%D in ("C:\laragon\bin\php\php-8*") do if exist "%%D\php.exe" set "PHP=%%D\php.exe"

if not defined PHP (
    echo.
    echo  PHP est introuvable sur cet ordinateur.
    echo.
    echo  Solution la plus simple :
    echo   1. Telechargez PHP pour Windows : https://windows.php.net/download
    echo      version 8.2 ou plus recente, "VS16 x64 Thread Safe", fichier Zip
    echo   2. Decompressez-le dans un dossier nomme "php" a cote de ce fichier.
    echo   3. Relancez demarrer.bat.
    echo.
    pause
    exit /b 1
)

rem 2. Verification de la version de PHP et des extensions necessaires.
"%PHP%" -r "exit(PHP_VERSION_ID >= 80200 ? 0 : 1);"
if errorlevel 1 (
    echo.
    echo  Cette application necessite PHP 8.2 ou plus recent.
    "%PHP%" -v
    pause
    exit /b 1
)
"%PHP%" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);"
if errorlevel 1 (
    echo.
    echo  Les extensions PHP pdo_sqlite et mbstring doivent etre activees.
    echo  Dans le dossier de PHP, copiez php.ini-production en php.ini, puis
    echo  retirez le point-virgule au debut des lignes suivantes :
    echo      extension_dir = "ext"
    echo      extension=pdo_sqlite
    echo      extension=mbstring
    echo.
    pause
    exit /b 1
)

rem 3. Demarrage du serveur et ouverture du navigateur.
echo.
echo  ============================================
echo    Caisse LM est en cours d'execution
echo    Adresse : http://localhost:%PORT%
echo  ============================================
echo.
echo  Laissez cette fenetre ouverte pendant l'utilisation.
echo  Pour arreter la caisse : fermez cette fenetre.
echo.
start "" "http://localhost:%PORT%"
"%PHP%" -S localhost:%PORT% -t public
