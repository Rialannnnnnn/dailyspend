# Catatan Keuangan Harian

Aplikasi pencatat pengeluaran: kalender, jenis + jumlah + catatan, grafik, batas bulanan, ekspor CSV.

## Isi
- `index.html`: tampilan (satu file, tanpa instal apa pun)
- `api.php`: penyimpan data (PHP 7.4 atau lebih baru)
- `data/keuangan.json`: tempat data tersimpan
- `data/.htaccess`: melarang file data dibuka lewat browser (Apache)

## Cara menjalankan
**Di komputer sendiri:** buka terminal di folder ini, jalankan `php -S localhost:8000`, lalu buka http://localhost:8000.

**Di hosting:** unggah seluruh folder, pastikan folder `data/` dan file `keuangan.json` bisa ditulis (chmod 775/664), lalu buka alamatnya.

**Tanpa PHP:** buka `index.html` langsung. Aplikasi otomatis memakai mode lokal (data di browser).

## Penting
- Tidak ada login. Siapa pun yang tahu alamatnya bisa melihat dan mengubah data. Pasang password lewat hosting (misalnya Directory Privacy di cPanel) atau jangan buka ke internet.
- Cadangan: salin `data/keuangan.json`, atau pakai tombol "Unduh semua catatan (CSV)" di tab Grafik.
- Jika memakai Nginx, `.htaccess` tidak berlaku: blokir akses ke folder `data/` di konfigurasi server.
