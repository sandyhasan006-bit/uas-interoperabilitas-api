# Laporan Pengembangan API Buku

Proyek UAS Praktikum Interoperabilitas ini menyediakan REST API Laravel untuk registrasi/login/logout menggunakan token Bearer Laravel Sanctum dan pengelolaan data buku.

## Hasil Pengerjaan

- Menambahkan endpoint autentikasi register, login, dan logout. Logout mencabut token aktif.
- Melindungi seluruh endpoint buku dengan middleware `auth:sanctum`.
- Menambahkan policy kepemilikan: semua pengguna terautentikasi dapat membaca daftar/detail, sedangkan perubahan dan penghapusan hanya dapat dilakukan pemilik buku.
- Melengkapi CRUD buku dan menyimpan `user_id` pembuat dari pengguna yang terautentikasi.
- Menggunakan Form Request untuk input register, login, pembuatan buku, dan pembaruan buku. Pesan validasi API tersedia dalam JSON 422 berbahasa Indonesia.
- Menambahkan integration test HTTP dengan `RefreshDatabase`, factory, dan Bearer token; serta unit test policy tanpa HTTP/database.
- Merapikan `.env.example` tanpa kredensial dan memastikan `.env` diabaikan Git.
- Menyusun panduan praktikum endpoint, instalasi, implementasi, dan hasil pengujian di `README.md`.
- Membuat dashboard web responsif untuk register/login, pencarian katalog, dan CRUD buku yang terhubung ke API Sanctum.

## Verifikasi

`php artisan test` berhasil: **7 tes lulus, 50 assertion**. `php artisan route:list --path=api` menampilkan 8 route, termasuk seluruh endpoint autentikasi dan CRUD buku.

Dokumentasi praktikum lengkap: [README.md](README.md).
