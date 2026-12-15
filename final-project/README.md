# Sistem Pengaduan & Aspirasi Kampus (Complaint Management)

Final Project EAS Pemrograman Web 2026
Tim: AnoaParkour — Tristan Athala Rizqullah Al Farisi (5025251140)

## Teknologi
- HTML5, CSS3, Bootstrap 5 (CDN), JavaScript
- PHP Native (MySQLi Prepared Statements, Session, password_hash & password_verify)
- MySQL / MariaDB (XAMPP)
- Export PDF menggunakan library FPDF 1.86 (lib/fpdf/fpdf.php)

## Fitur Utama
1. Autentikasi Login, Register, dan Logout (password_hash & password_verify)
2. Manajemen Role (Admin dan User/Pelapor)
3. Dashboard ringkasan jumlah pengaduan per status dan daftar pengaduan terbaru
4. CRUD Pengaduan lengkap dengan Upload Foto bukti (JPG/PNG/WEBP, maks 2MB)
5. Pencarian (Search) dan Filter berdasarkan status dan kategori
6. Tanggapan dan pembaruan status tindak lanjut oleh Admin
7. CRUD Kategori Pengaduan dan CRUD Manajemen User (khusus Admin)
8. Export PDF untuk laporan rekap pengaduan dan berita acara detail pengaduan

## Cara Menjalankan (Ubuntu / Localhost)
1. Import database ke MySQL lewat terminal atau phpMyAdmin:
   ```bash
   mysql -u dbdev -p < database.sql
   ```
2. Salin db_config.example.php menjadi db_config.php lalu sesuaikan username dan password MySQL:
   ```bash
   cp db_config.example.php db_config.php
   ```
3. Pastikan folder uploads bisa ditulis lalu jalankan server PHP:
   ```bash
   chmod -R 775 uploads
   php -S localhost:8000
   ```
4. Buka http://localhost:8000 di browser. Akun demo otomatis dibuat saat pertama kali dibuka:
   - Admin: admin@kampus.ac.id / admin123
   - Pelapor: user@kampus.ac.id / user123
