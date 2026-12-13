# Kurma Sistem Modern (Laravel 13 + Rust Axum + Flutter Android)

Platform terpadu **Organisasi Kurma** berbasis web **Liquid Glass**, backend berkecepatan tinggi **Rust Axum**, database **MySQL 8 (Laragon / Cloud MySQL)**, serta aplikasi mobile **Android (Flutter)** yang dapat diunduh langsung dari situs.

## Arsitektur
- **Web Portal & BFF (`laravel-web`)**: Laravel 13 (PHP 8.3), Blade, Alpine.js, Tailwind CSS v4, Lucide Icons.
- **Core API (`rust-api`)**: Rust Axum + SQLx (`mysql`, `tls-rustls`) dengan auto-migrasi & seeding.
- **Aplikasi Android (`mobile-app`)**: Flutter native (`com.wikrama.kurma.kurma_mobile`) yang terhubung langsung ke Core API (`/api/*`).

---

## Menjalankan Secara Lokal (Laragon — Tanpa Docker)

1. Nyalakan **MySQL** di Laragon (port `3306`, database `kurma_modern`).
2. Jalankan `start-laragon.bat` (atau jalankan manual):
   - Core API Rust berjalan di `http://0.0.0.0:8088` (`GET /api/health`)
   - Portal Laravel berjalan di `http://0.0.0.0:8000` (akses lokal `http://127.0.0.1:8000`)
3. Unduh & pasang APK Android langsung lewat halaman **`/aplikasi`** (`GET /download/kurma-app.apk`).

---

## Deploy ke Render (`https://kurma-sistem.onrender.com`)

Blueprint lengkap tersedia pada `render.yaml` dengan dua layanan Web Docker:
1. **`kurma-sistem-api`** (`rust-api/Dockerfile`) — API & unggah media (`https://kurma-sistem-api.onrender.com`).
2. **`kurma-sistem`** (`laravel-web/Dockerfile`) — Portal Web + Unduhan APK (`https://kurma-sistem.onrender.com`).

### Langkah Deployment Render
1. **Siapkan Database MySQL Cloud Gratis** (misalnya **TiDB Cloud Serverless** atau **Aiven for MySQL** — karena Render tidak menyediakan MySQL gratis bawaan, sedangkan `rust-api` mendukung TLS `tls-rustls` secara penuh).
   Salin connection string dengan format:
   ```text
   mysql://USER:PASSWORD@HOST:PORT/kurma_modern?ssl-mode=REQUIRED
   ```
2. **Push folder `D:\belajar\kurma-sistem-modern` ke repository GitHub (`https://github.com/malfathiratir-arch/kurma`)** (`.gitignore` sudah mengecualikan `.env` & toolchain lokal serta menjaga file `laravel-web/public/downloads/kurma-sistem.apk` tetap ikut ter-commit):
   ```powershell
   cd D:\belajar\kurma-sistem-modern
   git push -u origin main
   ```
3. Buka **Render Dashboard -> New -> Blueprint**, hubungkan repository GitHub tersebut:
   - Pastikan nama service web adalah `kurma-sistem` (jika ingin sub-domain `https://kurma-sistem.onrender.com`) dan API `kurma-sistem-api`.
   - Masukkan `DATABASE_URL` pada service `kurma-sistem-api`.
   - Setelah kedua service berstatus *Live*, tabel database dan data awal akan dibuat otomatis saat startup (`seed.rs`).
4. Pada aplikasi Android di HP, buka tab **Akun -> Koneksi Server**, masukkan `https://kurma-sistem-api.onrender.com`, lalu tekan **Simpan & Tes Koneksi**.

---

## Akun Bawaan (Auto-Seed Fresh Database)
- **Super Admin**: `admin` / `admin123`
- **Panitia**: `panitia` / `panitia123`
- **Ketua Kelas**: `ketua1` / `ketua123`

*(Disarankan segera mengganti password bawaan melalui menu **Kelola Pengguna** setelah deploy online.)*
