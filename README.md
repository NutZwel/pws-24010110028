# PWS — REST API Wilayah (Province, City, District)

**Nama:** Ida Bagus Dwija Raditya
**NIM:** 24010110028
**Kelas:** A — S1 Ilmu Komputer, Universitas Mataram
**Mata Kuliah:** Pemrograman Web Service
**Framework:** Laravel 13 · Database `webservice-laravel` (MariaDB/XAMPP)

Project ini merupakan lanjutan praktikum Pertemuan 9 & 10 (CRUD Province) dan dikembangkan untuk
**Tugas 1 (City)** dan **Tugas 2 (District)**.

---

## Perhitungan Nomor Provinsi (Ketentuan Bagian A)

Rumus: `nomor provinsi = (dua digit terakhir NIM mod 38) + 1`

```
NIM                : 24010110028
Dua digit terakhir : 28
28 mod 38          : 28
Nomor provinsi     : 28 + 1 = 29
```

Nomor **29** pada tabel provinsi = **Gorontalo**, dengan kode wilayah Kemendagri **75**.

## Data Seeder

* `ProvinceSeeder` menambahkan **Gorontalo** (kode `GORONTALO`) di samping NTB dan NTT dari praktikum.
* `CitySeeder` mengisi **6 kabupaten/kota** Provinsi Gorontalo (kode Kemendagri):

  | Kode | Kabupaten/Kota |
  |---|---|
  | 75.01 | Kabupaten Gorontalo |
  | 75.02 | Kabupaten Boalemo |
  | 75.03 | Kabupaten Bone Bolango |
  | 75.04 | Kabupaten Pohuwato |
  | 75.05 | Kabupaten Gorontalo Utara |
  | 75.71 | Kota Gorontalo |

* `DistrictSeeder` mengisi **14 kecamatan** (minimal 2 untuk setiap kota), contoh: `75.01.01` Limboto,
  `75.01.02` Telaga, `75.02.01` Paguyaman, `75.71.01` Kota Barat.
* `DatabaseSeeder` memanggil ketiga seeder berurutan dari induk ke anak:

  ```php
  $this->call([
      ProvinceSeeder::class,
      CitySeeder::class,
      DistrictSeeder::class,
  ]);
  ```

## Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Database default: `webservice-laravel` (driver `mariadb`, host `127.0.0.1`, user `root` tanpa password).
Semua request API dikirim dengan header `Accept: application/json`.

---

## Daftar Endpoint

Semua URL diawali `/api`.

### Province

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | `/provinces` | Daftar provinsi (paginasi 10) | 200 |
| GET | `/provinces/{province}` | Detail provinsi | 200 / 404 |
| POST | `/provinces` | Tambah provinsi | 201 / 422 |
| PUT / PATCH | `/provinces/{province}` | Ubah provinsi (PATCH boleh sebagian) | 200 / 422 |
| DELETE | `/provinces/{province}` | Hapus provinsi; ditolak **409** bila masih punya kota | 204 / 409 |
| GET | `/provinces/{province}/cities` | Daftar kota pada satu provinsi | 200 / 404 |

### City (Tugas 1)

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | `/cities` | Daftar kota, paginasi 10, urut `code` | 200 |
| GET | `/cities/{city}` | Detail kota beserta `province` | 200 / 404 |
| POST | `/cities` | Tambah kota | 201 / 422 |
| PUT / PATCH | `/cities/{city}` | Ubah kota (PUT wajib lengkap, PATCH sebagian) | 200 / 422 |
| DELETE | `/cities/{city}` | Hapus kota (soft delete); ditolak **409** bila masih punya kecamatan | 204 / 409 |

**Field validasi City:** `province_id` (required, integer, ada di `provinces` & belum dihapus),
`code` (required, string, max 10, unik), `name` (required, string, max 100).

### District (Tugas 2)

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | `/districts` | Daftar kecamatan, paginasi 10, urut `code` | 200 |
| GET | `/districts/{district}` | Detail kecamatan beserta `city` | 200 / 404 |
| POST | `/districts` | Tambah kecamatan | 201 / 422 |
| PUT / PATCH | `/districts/{district}` | Ubah kecamatan | 200 / 422 |
| DELETE | `/districts/{district}` | Hapus kecamatan (soft delete) | 204 |
| GET | `/cities/{city}/districts` | Daftar kecamatan pada satu kota | 200 / 404 |

**Field validasi District:** `city_id` (required, integer, ada di `cities` & belum dihapus),
`code` (required, string, max 10, unik), `name` (required, string, max 100).

### Format respons error

```json
{ "message": "Data not found." }                       // data tidak ada (404)
{ "message": "Endpoint not found." }                   // URL tidak ada (404)
{ "message": "The code field is required.", "errors": { ... } }  // validasi gagal (422)
{ "message": "City still has districts." }             // tolak hapus (409)
{ "message": "Province still has cities." }            // tolak hapus (409)
```

## Contoh Respons

`GET /api/cities/1` → 200:

```json
{
  "data": {
    "id": 1,
    "province_id": 3,
    "code": "75.01",
    "name": "Kabupaten Gorontalo",
    "province": { "id": 3, "code": "GORONTALO", "name": "Gorontalo" },
    "created_at": "...",
    "updated_at": "..."
  }
}
```

## Struktur Kode

| Bagian | File |
|---|---|
| Migration | `database/migrations/*_create_cities_table.php`, `*_create_districts_table.php` |
| Model | `app/Models/City.php`, `app/Models/District.php`, `app/Models/Province.php` |
| Form Request | `app/Http/Requests/{Province,City,District}Request.php` |
| API Resource | `app/Http/Resources/{Province,City,District}Resource.php` |
| Controller | `app/Http/Controllers/Api/{Province,City,District}Controller.php` |
| Seeder | `database/seeders/{Province,City,District}Seeder.php` |
| Route | `routes/api.php` |
| JSON error handler | `bootstrap/app.php` |
