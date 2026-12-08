## Cara Menjalankan

1. Jika database db_ppdb_smk sudah ada dari pertemuan sebelumnya, jalankan skrip upgrade agar kolom role diperluas menjadi 4 role dan akun contoh panitia serta verifikator ditambahkan tanpa menghapus data lama.
   ```bash
   mysql -u dbdev -p < database/upgrade_m13.sql
   ```
   Jika ingin membuat database dari awal, import file utama.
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
- Panitia: panitia@smknusantara.sch.id / panitia123
- Verifikator: verifikator@smknusantara.sch.id / verifikator123
- Siswa: rizky@gmail.com / rizky123
- Siswa: dewi@gmail.com / dewi123
- Siswa: triplet@gmail.com / triplet123
