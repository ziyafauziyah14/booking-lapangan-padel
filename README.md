# Padel Booking

Platform booking lapangan padel berbasis Laravel (peran: admin, mitra, user).

## Kebutuhan
- PHP 8.2 atau lebih baru
- Composer
- MySQL / MariaDB (contoh: XAMPP)

## Instalasi
1. Clone repositori:
   git clone https://github.com/ziyafauziyah14/booking-lapangan-padel.git
   cd booking-lapangan-padel
2. Pasang dependensi:
   composer install
3. Salin konfigurasi:
   copy .env.example .env      (Windows)
   cp .env.example .env        (Linux/Mac)
4. Buat database kosong bernama padel_laravel di phpMyAdmin.
5. Ubah bagian database di file .env:
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=padel_laravel
   DB_USERNAME=root
   DB_PASSWORD=
6. Buat kunci aplikasi:
   php artisan key:generate
7. Buat tabel dan isi data awal:
   php artisan migrate --seed
8. Jalankan aplikasi:
   php artisan serve
   Buka http://127.0.0.1:8000

## Akun demo (password: password)
| Peran | Email |
|---|---|
| Admin | admin@padel.test |
| Mitra | mitra@padel.test |
| User  | budi@padel.test |

## Data awal
Seeder membuat 5 pengguna, 3 lapangan, 3 aturan harga, dan 42 booking (Juli sampai Desember 2026).

## Struktur singkat
- app/Models, app/Http/Controllers, app/Http/Middleware
- resources/views (layout bersama di layouts/app.blade.php)
- routes/web.php
- database/migrations, database/seeders
