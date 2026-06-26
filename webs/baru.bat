@echo off
set "PROJECT_ROOT=casino_web"

echo Membuat direktori utama: %PROJECT_ROOT%
mkdir "%PROJECT_ROOT%"
cd "%PROJECT_ROOT%"

echo Membuat subdirektori...
mkdir "static"
mkdir "static\css"
mkdir "static\js"
mkdir "templates"
mkdir "data"

echo Membuat file utama di root proyek...
type nul > app.py
type nul > requirements.txt

echo Membuat file CSS dan JS...
type nul > static\css\style.css
type nul > static\js\script.js

echo Membuat file HTML di folder templates...
type nul > templates\base.html
type nul > templates\index.html
type nul > templates\login.html
type nul > templates\register.html
type nul > templates\dashboard.html
type nul > templates\deposit.html
type nul > templates\shop.html
type nul > templates\slot.html
type nul > templates\profile.html
type nul > templates\admin.html

echo Membuat file data...
type nul > data\akun.txt

echo.
echo Struktur proyek "%PROJECT_ROOT%" telah dibuat dengan sukses!
echo.
pause