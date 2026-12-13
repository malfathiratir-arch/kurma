@echo off
title Kurma Sistem Modern (Laragon + Native Rust API)
echo ======================================================
echo   KURMA SISTEM MODERN - LARAGON + RUST AXUM (NO DOCKER)
echo ======================================================
echo Pastikan MySQL di Laragon sudah Start (port 3306).
echo.

start "Kurma Rust API (8088)" cmd /k "cd /d D:\belajar\kurma-sistem-modern\rust-api && set PORT=8088 && set DATABASE_URL=mysql://root@127.0.0.1:3306/kurma_modern && set JWT_SECRET=kurma_modern_rust_jwt_secret_2026_change_in_prod && set UPLOAD_DIR=D:/belajar/kurma-sistem-modern/rust-api/uploads && target\release\kurma-rust-api.exe"

timeout /t 2 /nobreak >nul

start "Kurma Laravel Web (8000)" cmd /k "set PATH=C:\laragon\bin\php\php-8.3.24-Win32-vs16-x64;%PATH% && cd /d D:\belajar\kurma-sistem-modern\laravel-web && php artisan serve --host=0.0.0.0 --port=8000"

echo.
echo [OK] Rust API berjalan di http://0.0.0.0:8088 (Laragon MySQL 3306)
echo [OK] Web Kurma berjalan di http://127.0.0.1:8000 (dan IP Wi-Fi lokal port 8000)
echo.
pause
