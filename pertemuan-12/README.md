## Cara Menjalankan

1. Import database/db_ppdb_smk.sql lewat phpMyAdmin atau terminal jika belum ada.
   ```bash
   mysql -u dbdev -p < database/db_ppdb_smk.sql
   ```
2. Salin config/database.example.php menjadi config/database.php lalu sesuaikan username dan password MySQL.
3. Pastikan folder uploads/foto bisa ditulis oleh PHP.
4. Jalankan server PHP dari folder ini.
   ```bash
   php -S localhost:8000
   ```
5. Buka http://localhost:8000 di browser.

## Akun Contoh

- Admin: admin@smknusantara.sch.id / admin123
- Siswa: rizky@gmail.com / rizky123 (belum ada pas foto)
- Siswa: dewi@gmail.com / dewi123 (belum ada pas foto)
- Siswa: triplet@gmail.com / triplet123 (belum ada pas foto)
