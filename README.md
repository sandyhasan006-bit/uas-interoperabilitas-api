# Laporan UAS Praktikum Interoperabilitas

## NAMA : SANDY HASAN
## NIM : 362558302009
## KELAS : 2E TRPL

## Pendahuluan

Project ini berisi API katalog buku dan dashboard web sederhana. Pengguna bisa membuat akun, masuk, melihat katalog, lalu menambah atau mengelola buku melalui endpoint API. Autentikasi API menggunakan token Bearer dari Laravel Sanctum.

Tujuan pengerjaan ini adalah menerapkan autentikasi dan otorisasi, membuat CRUD buku, memvalidasi request, serta memeriksa perilaku aplikasi melalui integration test dan unit test.

## Teknologi yang dipakai

Versi di bawah ini diperiksa dari runtime dan package yang terpasang:

| Teknologi | Versi atau konfigurasi |
| --- | --- |
| PHP | 8.4.24 (runtime); kebutuhan project `^8.3` |
| Composer | 2.10.2 |
| Laravel Framework | 13.31.0 |
| Laravel Sanctum | 4.3.3 |
| PHPUnit | 12.5.35 |
| Database | SQLite; test menggunakan `:memory:` |
| UI | Blade, JavaScript, CSS, dan Poppins dari Google Fonts |

## Instalasi dan menjalankan aplikasi

Jalankan dari folder project di PowerShell:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
if (-not (Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
php artisan migrate
php artisan serve
```

Dashboard bisa dibuka di `http://127.0.0.1:8000`. File `.env.example` berisi konfigurasi contoh tanpa application key atau kredensial rahasia. File `.env` lokal masuk daftar abaikan Git.

Untuk memakai API, kirim `Accept: application/json`. Setelah register atau login, gunakan token yang diterima pada header berikut:

```http
Authorization: Bearer <token>
```

Jalankan pengujian dengan:

```powershell
php artisan test
```

## Endpoint API

Berikut route yang muncul saat `php artisan route:list --path=api` dijalankan:

```text
GET|HEAD api/buku .. BukuController@index
POST api/buku .. BukuController@store
GET|HEAD api/buku/{buku} .. BukuController@show
PATCH api/buku/{buku} .. BukuController@update
DELETE api/buku/{buku} .. BukuController@destroy
POST api/login .. AuthController@login
POST api/logout .. AuthController@logout
POST api/register .. AuthController@register
Showing [8] routes
```

Contoh response pada tabel diambil dengan mengirim request ke API pada database sementara. Token pada response autentikasi disamarkan. Nilai ID dan waktu adalah nilai yang dikembalikan oleh request tersebut.

| Method | URL | Auth | Body | Contoh response |
| --- | --- | --- | --- | --- |
| POST | `/api/register` | Tidak | `name`, `email`, `password`, `password_confirmation` | `201` `{"user":{"name":"Ayu","email":"ayu@example.com","updated_at":"2026-12-03T22:38:12.000000Z","created_at":"2026-12-03T22:38:12.000000Z","id":1},"token":"<disamarkan>"}` |
| POST | `/api/login` | Tidak | `email`, `password` | `200` `{"user":{"id":1,"name":"Ayu","email":"ayu@example.com","email_verified_at":null,"created_at":"2026-12-03T22:38:12.000000Z","updated_at":"2026-12-03T22:38:12.000000Z"},"token":"<disamarkan>"}` |
| POST | `/api/logout` | Bearer token | Tidak ada | `200` `{"message":"Berhasil logout."}` |
| GET | `/api/buku` | Bearer token | Tidak ada | `200` `[]` (katalog kosong) |
| GET | `/api/buku/{buku}` | Bearer token | Tidak ada | `200` `{"id":1,"judul":"Laravel Dasar","penulis":"Dewi","stok":3,"created_at":"2026-12-03T22:38:12.000000Z","updated_at":"2026-12-03T22:38:12.000000Z","user_id":1}` |
| POST | `/api/buku` | Bearer token | `judul`, `penulis`, `stok` | `201` `{"judul":"Laravel Dasar","penulis":"Dewi","stok":3,"user_id":1,"updated_at":"2026-12-03T22:38:12.000000Z","created_at":"2026-12-03T22:38:12.000000Z","id":1}` |
| PATCH | `/api/buku/{buku}` | Bearer token | Kolom yang diubah: `judul`, `penulis`, dan/atau `stok` | `200` `{"id":1,"judul":"Laravel Dasar","penulis":"Dewi","stok":5,"created_at":"2026-12-03T22:38:12.000000Z","updated_at":"2026-12-03T22:38:13.000000Z","user_id":1}` |
| DELETE | `/api/buku/{buku}` | Bearer token | Tidak ada | `200` `{"message":"Buku berhasil dihapus."}` |

Contoh body untuk register:

```json
{
  "name": "Ayu",
  "email": "ayu@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Contoh body untuk menambahkan buku:

```json
{
  "judul": "Laravel Dasar",
  "penulis": "Dewi",
  "stok": 3
}
```

Request tanpa token pada route yang dilindungi mendapat `401`. Jika pengguna mencoba mengubah atau menghapus buku milik pengguna lain, API mengembalikan `403`. Input yang tidak lolos validasi menghasilkan `422` dengan pesan dan daftar error dalam JSON.

## Implementasi

### 1. Autentikasi

Model `User` memakai trait `HasApiTokens`. Saat register, user dibuat dari data tervalidasi lalu Sanctum membuat token. Login memeriksa password menggunakan `Hash::check()`. Logout menghapus token yang sedang dipakai.

```php
$user = User::create($request->validated());
$token = $user->createToken('api')->plainTextToken;

return response()->json(['user' => $user, 'token' => $token], 201);
```

Kode logout di `AuthController`:

```php
$request->user()->currentAccessToken()->delete();
```

### 2. Otorisasi

Route buku memakai middleware `auth:sanctum`, jadi request tanpa token ditolak. `BukuPolicy` membandingkan `user_id` buku dengan ID user. Controller memanggil `authorize()` sebelum update dan delete; Laravel mengirim `403` jika user bukan pemilik.

```php
public function update(User $user, Buku $buku): bool
{
    return $buku->user_id === $user->id;
}

public function delete(User $user, Buku $buku): bool
{
    return $buku->user_id === $user->id;
}
```

Di kode yang ada, semua user yang sudah login boleh melihat daftar dan detail buku. Pembatasan pemilik berlaku untuk update dan delete. Saat membuat buku, `user_id` diambil dari relasi user yang login, bukan dari body request.

### 3. CRUD buku

`BukuController` menangani lima operasi: `index`, `show`, `store`, `update`, dan `destroy`. Route model binding menghubungkan `{buku}` dengan model. Daftar buku diurutkan dari yang terbaru.

Pembuatan buku memakai data tervalidasi dan relasi user:

```php
$buku = $request->user()->bukus()->create($request->validated());

return response()->json($buku, 201);
```

Kelima endpoint buku berada di dalam grup `auth:sanctum` pada `routes/api.php`.

### 4. Validasi

Input register, login, tambah buku, dan ubah buku masing-masing memakai `RegisterRequest`, `LoginRequest`, `StoreBukuRequest`, dan `UpdateBukuRequest`. Contoh aturan saat menambah buku:

```php
return [
    'judul' => ['required', 'string', 'max:255'],
    'penulis' => ['required', 'string', 'max:255'],
    'stok' => ['required', 'integer', 'min:0'],
];
```

Aturan update memakai `sometimes`, sehingga hanya kolom yang dikirim yang diperiksa. Pesan validasi ditulis dalam Bahasa Indonesia. `bootstrap/app.php` mengatur exception pada route `api/*` agar dirender sebagai JSON.

### 5. Integration testing

`tests/Feature/ApiTest.php` menggunakan `RefreshDatabase` dan `UserFactory`. Request dikirim melalui helper HTTP Laravel seperti `postJson()` dan `getJson()`. `withToken()` dipakai untuk mengirim header Bearer. Konfigurasi test di `phpunit.xml` memakai SQLite in-memory.

Test feature dan tujuan masing-masing:

| Nama test | Yang diperiksa |
| --- | --- |
| `test_user_can_register_login_and_logout` | Register, akses dengan token, login, logout, dan penghapusan token logout. |
| `test_buku_endpoints_require_authentication` | Index, show, store, update, dan delete memberi `401` tanpa token. |
| `test_auth_endpoints_return_json_validation_errors` | Input register dan login yang tidak valid memberi `422`. |
| `test_authenticated_user_can_create_read_update_and_delete_their_buku` | Alur CRUD melalui HTTP menggunakan Bearer token. |
| `test_validation_rejects_invalid_buku_data` | Validasi create dan update buku, termasuk stok negatif. |
| `test_user_cannot_change_or_delete_another_users_buku` | Update dan delete oleh bukan pemilik memberi `403`. |

### 6. Unit testing

`tests/Unit/BukuPolicyTest.php` memanggil policy secara langsung. Test ini tidak mengirim HTTP dan tidak membutuhkan database; model dibuat di memori.

| Nama test | Yang diperiksa |
| --- | --- |
| `test_only_the_owner_can_update_or_delete_a_buku` | Pemilik boleh update/delete, sedangkan user lain ditolak. |

## Hasil pengujian

Saya menjalankan `php artisan test`. Output yang diterima dari runner:

```text
{"tool":"phpunit","result":"passed","tests":7,"passed":7,"assertions":50,"duration_ms":17004}
```

Ketujuh test lulus dengan total 50 assertion.

## Kesimpulan

Project ini sudah mencakup autentikasi Sanctum, otorisasi untuk perubahan data, CRUD buku, validasi Form Request, integration test, dan unit test. Daftar route yang diperiksa memuat delapan endpoint API. Hasil pengujian terakhir menunjukkan semua test lulus.
