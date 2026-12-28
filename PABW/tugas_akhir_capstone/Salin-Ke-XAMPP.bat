@echo off
setlocal
set "SRC=%~dp0"
set "DST=C:\xampp\htdocs\ocean-dream"

if not exist "C:\xampp\htdocs" (
  echo Folder C:\xampp\htdocs tidak ditemukan. Pastikan XAMPP sudah terpasang.
  pause
  exit /b 1
)

echo Menyalin proyek Ocean Dream Samudra ke %DST% ...
if not exist "%DST%" mkdir "%DST%"
robocopy "%SRC%." "%DST%" /E /XF desktop.ini Thumbs.db database.prod.php Salin-Ke-XAMPP.bat Jalankan-PHP-Lokal.bat /XD .git >nul

echo Selesai! Pastikan Apache dan MySQL berjalan di XAMPP Control Panel.
echo Buka: http://localhost/ocean-dream/
start "" "http://localhost/ocean-dream/"
pause
