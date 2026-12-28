@echo off
setlocal
set "PHP_BIN=C:\xampp\php\php.exe"

if not exist "%PHP_BIN%" (
  echo File %PHP_BIN% tidak ditemukan. Pastikan XAMPP sudah terpasang di C:\xampp.
  pause
  exit /b 1
)

echo Menjalankan server PHP lokal di http://localhost:8080/
echo Pastikan layanan MySQL sudah aktif di XAMPP Control Panel.
echo Tekan Ctrl+C untuk menghentikan server.
start "" "http://localhost:8080/"
"%PHP_BIN%" -S localhost:8080 -t "%~dp0."
