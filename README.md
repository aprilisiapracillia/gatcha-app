# 🎰 Sistem Gacha Event

Backend + frontend sederhana untuk simulasi sistem gacha berbasis koin, dibangun dengan **Laravel 11** (REST API) dan **PostgreSQL**, dengan frontend Blade + vanilla JS yang mengonsumsi API tersebut.

## Daftar Isi
- [Fitur](#fitur)
- [Arsitektur & Struktur File](#arsitektur--struktur-file)
- [Panduan Instalasi](#panduan-instalasi)
  - [Opsi A — Docker](#opsi-a--docker-direkomendasikan)
  - [Opsi B — Manual / Local Development](#opsi-b--manual--local-development)
- [Akun Demo](#akun-demo)
- [Dokumentasi API](#dokumentasi-api)
- [Desain Database (ERD)](#desain-database-erd)
- [Catatan Keamanan & Konkurensi](#catatan-keamanan--konkurensi)

---

## Fitur

- Registrasi & login dengan token API (Laravel Sanctum), modal awal 500 koin otomatis.
- Profil user: sisa koin + riwayat gacha pribadi (paginasi).
- Event gacha dengan item & drop rate yang dikonfigurasi Admin (total wajib 100%).
- **Weighted random sampling** yang adil sesuai drop rate, dijalankan di backend.
- Pengurangan koin & penentuan hadiah bersifat **atomic** (DB transaction + row lock) — aman dari race condition saat klik gacha beruntun/spam.
- Dashboard Admin: kelola event & item (CRUD, aktif/nonaktif), lihat riwayat gacha seluruh user (paginasi).
- REST API terpisah penuh dari frontend.

## Arsitektur & Struktur File

Repo ini berisi **file-file kustom aplikasi** (bukan seluruh skeleton Laravel, agar repo ringkas). Struktur mengikuti konvensi standar Laravel:

```
app/
  Models/            User, GachaEvent, GachaItem, GachaLog
  Services/
    GachaService.php     <-- inti algoritma gacha (weighted random + transaction)
  Http/
    Controllers/Api/     AuthController, GachaController, ProfileController
    Controllers/Api/Admin/  EventController, ItemController, HistoryController
    Middleware/EnsureUserIsAdmin.php
  Exceptions/          InsufficientCoinsException, GachaEventUnavailableException
database/
  migrations/          users (add coins/role), gacha_events, gacha_items, gacha_logs
  seeders/DatabaseSeeder.php   <-- admin + demo user + contoh event (1% / 19% / 80%)
routes/
  api.php              <-- semua endpoint REST
  web.php              <-- 2 halaman: "/" (login/register) dan "/app" (dashboard)
resources/views/       welcome.blade.php, app.blade.php
public/js/app.js       <-- seluruh logic frontend (fetch ke REST API)
public/css/app.css
bootstrap/app.php       <-- registrasi middleware "admin" alias & routing
config/cors.php, config/sanctum.php
docker-compose.yml, docker/Dockerfile
```

## Panduan Instalasi

### Opsi A — Docker (direkomendasikan)

Prasyarat: Docker & Docker Compose terpasang.

```bash
# 1. Clone repo ini
git clone <repo-url> gacha-app
cd gacha-app

# 2. Siapkan file env
cp .env.example .env

# 3. Jalankan semua service (Postgres + App + Adminer)
docker compose up --build
```

Container `app` otomatis menjalankan `composer install`, `key:generate`, `migrate`, dan `db:seed` saat pertama kali start. Setelah selesai:

- Aplikasi: **http://127.0.0.1:8000**
- Adminer (DB GUI): **http://127.0.0.1:8080** (System: PostgreSQL, Server: `postgres`, User: `gacha_user`, Pass: `secret`, DB: `gacha_db`)

Untuk menjalankan ulang migrasi/seed secara manual:
```bash
docker compose exec app php artisan migrate:fresh --seed
```

### Opsi B — Manual / Local Development

Prasyarat: PHP >= 8.2, Composer, PostgreSQL >= 13, Node (opsional, hanya jika ingin build asset tambahan).

```bash
# 1. Buat project Laravel baru sebagai basis skeleton
composer create-project laravel/laravel gacha-backend "^11.0"
cd gacha-backend

# 2. Install Sanctum untuk autentikasi API berbasis token
composer require laravel/sanctum

# 3. Salin seluruh file kustom dari repo ini ke dalam project
#    (app/, database/, routes/, resources/views/, public/js, public/css,
#     bootstrap/app.php, config/cors.php, config/sanctum.php)
#    -> timpa file yang sudah ada di skeleton bawaan Laravel

# 4. Buat database PostgreSQL
psql -U postgres -c "CREATE DATABASE gacha_db;"
psql -U postgres -c "CREATE USER gacha_user WITH PASSWORD 'secret';"
psql -U postgres -c "GRANT ALL PRIVILEGES ON DATABASE gacha_db TO gacha_user;"

# 5. Konfigurasi environment
cp .env.example .env
php artisan key:generate
# sesuaikan DB_* di .env jika perlu

# 6. Migrasi & seed data awal (admin, demo user, contoh event)
php artisan migrate --seed

# 7. Jalankan server
php artisan serve
# -> buka http://localhost:8000
```

## Akun Demo

Dibuat otomatis oleh seeder (`php artisan db:seed`):

| Role  | Email             | Password |
|-------|-------------------|----------|
| Admin | admin@gacha.test  | password |
| User  | user@gacha.test   | password |

Sebuah event contoh **"Event Musim Panas"** juga dibuat otomatis dengan 3 item sesuai contoh di spesifikasi (Legendaris 1%, Langka 19%, Biasa 80%).

## Dokumentasi API

Base URL: `/api`. Semua endpoint (kecuali register/login) memerlukan header:
`Authorization: Bearer <token>`

### Auth

| Method | Endpoint | Deskripsi |
|---|---|---|
| POST | `/api/register` | Registrasi user baru (otomatis dapat 500 koin) |
| POST | `/api/login` | Login, mengembalikan token |
| POST | `/api/logout` | Revoke token yang sedang dipakai |
| GET  | `/api/me` | Data user yang sedang login |

**POST `/api/register`**
```json
// Request
{ "name": "Budi", "email": "budi@mail.com", "password": "password123", "password_confirmation": "password123" }

// Response 201
{ "message": "Registrasi berhasil.", "user": { "id": 5, "name": "Budi", "coins": 500, "role": "user", ... }, "token": "1|xxxxx" }
```

**POST `/api/login`**
```json
// Request
{ "email": "budi@mail.com", "password": "password123" }
// Response 200
{ "message": "Login berhasil.", "user": {...}, "token": "2|xxxxx" }
```

### Gacha

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET  | `/api/gacha` | List semua event yang aktif & siap dimainkan (drop rate total = 100%), termasuk daftar item |
| GET  | `/api/gacha/{event}` | Detail 1 event |
| POST | `/api/gacha/{event}/pull` | Eksekusi 1x tarikan gacha (memotong koin sesuai `cost_per_pull`) |

**POST `/api/gacha/1/pull`**
```json
// Response 200 (sukses)
{
  "message": "Gacha berhasil!",
  "result": {
    "item": { "id": 2, "name": "Perisai Langka", "rarity": "rare", "drop_rate": "19.00" },
    "coins_spent": 10,
    "coins_balance_after": 490,
    "created_at": "2026-07-07T10:00:00.000000Z"
  }
}

// Response 422 (koin tidak cukup)
{ "message": "Koin Anda tidak cukup untuk melakukan gacha ini." }

// Response 422 (event tidak aktif / drop rate belum 100%)
{ "message": "Event gacha ini tidak aktif atau konfigurasi drop rate belum lengkap (total harus 100%)." }
```

### Profil & Riwayat User

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET | `/api/user/profile` | Data profil (nama, email, sisa koin) |
| GET | `/api/user/history?page=1&per_page=15` | Riwayat gacha milik user sendiri, terpaginasi |

### Admin — Kelola Event & Item
*(butuh user dengan `role = admin`, kena middleware `admin` → 403 jika bukan admin)*

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET    | `/api/admin/events` | List semua event + total drop rate & status siap main |
| POST   | `/api/admin/events` | Buat event baru (nonaktif secara default) |
| GET    | `/api/admin/events/{event}` | Detail event |
| PUT    | `/api/admin/events/{event}` | Update event |
| DELETE | `/api/admin/events/{event}` | Hapus event (cascade ke item & log) |
| PATCH  | `/api/admin/events/{event}/toggle-active` | Aktifkan/nonaktifkan (ditolak jika total drop rate ≠ 100%) |
| GET    | `/api/admin/events/{event}/items` | List item pada event |
| POST   | `/api/admin/events/{event}/items` | Tambah item (ditolak bila membuat total > 100%) |
| PUT    | `/api/admin/events/{event}/items/{item}` | Update item |
| DELETE | `/api/admin/events/{event}/items/{item}` | Hapus item |

**POST `/api/admin/events`**
```json
// Request
{ "name": "Event Halloween", "description": "Event spesial", "cost_per_pull": 10 }
// Response 201
{ "message": "Event dibuat.", "data": { "id": 2, "name": "Event Halloween", "is_active": false, ... } }
```

**POST `/api/admin/events/2/items`**
```json
// Request
{ "name": "Labu Ajaib", "rarity": "legendary", "drop_rate": 1.00 }
// Response 422 (bila total akan melebihi 100%)
{ "message": "The drop rate field is invalid.", "errors": { "drop_rate": ["Total drop rate akan menjadi 105%. Total drop rate dalam satu event tidak boleh melebihi 100%."] } }
```

**PATCH `/api/admin/events/2/toggle-active`**
```json
// Request
{ "is_active": true }
// Response 422 (bila total drop rate belum 100%)
{ "message": "Event tidak bisa diaktifkan. Total drop rate saat ini 80%, harus tepat 100%." }
```

### Admin — Riwayat Semua User

| Method | Endpoint | Deskripsi |
|---|---|---|
| GET | `/api/admin/history?page=1&per_page=20&user_id=&gacha_event_id=` | Riwayat gacha seluruh user, terpaginasi, dengan filter opsional |

## Desain Database (ERD)

```
┌───────────────────┐        ┌────────────────────┐        ┌───────────────────┐
│      users         │        │   gacha_events      │        │   gacha_items      │
├───────────────────┤        ├────────────────────┤        ├───────────────────┤
│ id (PK)            │        │ id (PK)             │        │ id (PK)            │
│ name                │        │ name                │        │ gacha_event_id (FK)│───┐
│ email (unique)      │        │ description         │◄───────│ name               │   │
│ password            │        │ cost_per_pull        │        │ rarity             │   │
│ coins (default 500) │        │ is_active            │        │ image_url          │   │
│ role (user/admin)    │        │ starts_at / ends_at   │        │ drop_rate (0-100)  │   │
│ timestamps           │        │ timestamps            │        │ timestamps          │   │
└─────────┬───────────┘        └──────────┬──────────┘        └──────────┬─────────┘   │
          │ 1                              │ 1                            │ 1           │
          │                                 │                              │             │
          │                                 │                              │             │
          │            ┌────────────────────▼───────────────────────────────▼──┐         │
          └───────────►│                     gacha_logs                          │◄────────┘
                        ├─────────────────────────────────────────────────────────┤
                        │ id (PK)                                                  │
                        │ user_id (FK -> users.id)                                 │
                        │ gacha_event_id (FK -> gacha_events.id)                   │
                        │ gacha_item_id (FK -> gacha_items.id)                     │
                        │ coins_spent                                              │
                        │ coins_balance_after                                      │
                        │ created_at                                               │
                        └───────────────────────────────────────────────────────────┘
```

**Relasi:**
- `users` 1—N `gacha_logs` (satu user punya banyak riwayat tarikan)
- `gacha_events` 1—N `gacha_items` (satu event punya banyak item hadiah)
- `gacha_events` 1—N `gacha_logs`, `gacha_items` 1—N `gacha_logs` (setiap log mencatat event & item mana yang keluar)
- Constraint bisnis: `SUM(gacha_items.drop_rate) WHERE gacha_event_id = X` harus `= 100.00` agar event tersebut boleh `is_active = true` (divalidasi di application layer: `GachaEvent::isPlayable()` dan `EventController::toggleActive`).

## Catatan Keamanan & Konkurensi

- **Modal awal 500 koin** ditentukan tetap di server (`AuthController::register`), tidak pernah menerima nilai koin dari input client.
- **Biaya gacha & drop rate** hanya bisa diubah lewat endpoint Admin yang divalidasi (`role = admin` via middleware, validasi `sum(drop_rate) <= 100`).
- **Atomicity**: `GachaService::pull()` membungkus pengecekan saldo, pemilihan item, pengurangan koin, dan pencatatan log dalam satu `DB::transaction()`, dengan `lockForUpdate()` pada baris `users` dan `gacha_events` yang relevan. Ini mencegah race condition ketika user melakukan banyak request gacha secara bersamaan (misalnya double-click atau request yang dipercepat secara terprogram) — saldo koin tidak akan pernah menjadi negatif atau ganda terpotong.
- **Random generator**: menggunakan `random_int()` (CSPRNG bawaan PHP), bukan `rand()`/`mt_rand()`, agar hasil gacha tidak bisa ditebak/diprediksi oleh client.
- Semua endpoint gacha & admin diautentikasi via Sanctum token; endpoint admin tambahan dilindungi middleware `admin`.
