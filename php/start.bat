@echo off
set "PROJECT_ROOT=judolsim"

echo Membuat direktori utama: %PROJECT_ROOT%
mkdir "%PROJECT_ROOT%"
cd "%PROJECT_ROOT%"

echo Membuat subdirektori...
mkdir "includes"
mkdir "css"
mkdir "js"
mkdir "assets"
mkdir "assets\images"
mkdir "assets\icons"
mkdir "data"

echo Membuat file utama di root proyek (.php dan lainnya)...
type nul > index.php
type nul > .htaccess
type nul > config.php
type nul > dashboard.php
type nul > deposit.php
type nul > shop.php
type nul > slot.php
type nul > login.php
type nul > register.php
type nul > logout.php
type nul > profile.php
type nul > admin.php
type nul > api.php
type nul > robots.txt

echo Membuat file inti PHP di folder includes/...
type nul > includes\Database.php
type nul > includes\User.php
type nul > includes\GameManager.php
type nul > includes\Session.php
type nul > includes\Auth.php

echo Membuat file CSS di folder css/...
type nul > css\style.css
type nul > css\dashboard.css
type nul > css\game.css

echo Membuat file JS di folder js/...
type nul > js\main.js
type nul > js\game.js
type nul > js\chart.js

echo Membuat file placeholder di folder assets/images/...
type nul > assets\images\logo.png
type nul > assets\images\casino-bg.jpg
type nul > assets\images\chips-icon.png

echo Membuat file placeholder di folder assets/icons/...
type nul > assets\icons\favicon.ico
type nul > assets\icons\apple-touch-icon.png

echo Membuat file .htaccess di folder data/ (untuk keamanan)...
echo Deny From All > data\.htaccess

echo.
echo Struktur proyek "%PROJECT_ROOT%" telah dibuat dengan sukses!
echo.
pause