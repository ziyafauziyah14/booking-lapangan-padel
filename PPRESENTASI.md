# Panduan Presentasi dan Demo: Padel Booking

Platform booking lapangan padel berbasis Laravel dengan tiga peran: **admin**, **mitra** (pemilik lapangan), dan **user** (pemain).

## Daftar isi
1. Pembagian tugas dan gambaran sistem
2. Bagian Orang 1: Fondasi, autentikasi, data master
3. Bagian Orang 2: Transaksi, pembayaran, laporan
4. Bagian Orang 3: Dashboard analitik dan prediksi
5. Alur gabungan satu transaksi
6. Persiapan dan urutan demo

---

## 1. Pembagian tugas dan gambaran sistem

| Orang | Bagian | File utama |
|---|---|---|
| **Orang 1** | Setup proyek, migration dan seeder, autentikasi, middleware role, CRUD lapangan dan tarif | `AuthController`, `RoleMiddleware`, `CourtController`, `PricingRuleController` |
| **Orang 2** | Booking, validasi anti-bentrok, harga dinamis, pembayaran, reschedule, pembatalan, invoice, ekspor CSV | `BookingController`, `PaymentController`, `InvoiceController`, `routes/transactions-*.php` |
| **Orang 3** | Dashboard analitik, grafik tren 6 bulan, filter periode, prediksi | `DashboardController`, `admin/dashboard.blade.php` |

Pola aplikasi: **Route, Middleware, Controller, Model, View**. Semua query lewat Model Eloquent, tampilan memakai satu layout bersama (`layouts/app.blade.php`), dan konfigurasi database ada di `.env`.

```mermaid
flowchart LR
    A[Browser] --> B[routes/web.php]
    B --> C[Middleware auth dan role]
    C --> D[Controller]
    D --> E[Model]
    E --> F[(MySQL)]
    D --> G[View Blade]
    G --> A
```

Tabel database: `users`, `courts`, `pricing_rules`, `bookings`, `payments`.

---

## 2. Bagian Orang 1: Fondasi, autentikasi, data master

### 2.1 Database
- Skema dibuat lewat **migration** (kode, bukan impor SQL), sehingga bisa diulang di komputer mana pun.
- Relasi memakai **foreign key**: `courts.mitra_id` ke `users.id`, `bookings.user_id` ke `users.id`, `bookings.court_id` ke `courts.id`, `payments.booking_id` ke `bookings.id`. `pricing_rules` berdiri sendiri karena hanya dibaca saat menghitung harga.
- **Seeder** mengisi 5 user, 3 lapangan, 3 aturan harga, dan 42 booking (Juli sampai Desember 2026), tersebar enam bulan agar dapat dianalisis dan diprediksi.

### 2.2 Registrasi dan login
- Pendaftaran sebagai **user** atau **mitra**. User langsung `aktif`, mitra `pending` sampai diaktifkan admin.
- Validasi: email unik, password minimal 6 karakter, tipe hanya `in:user,mitra`. Admin tidak bisa mendaftar lewat web.
- Password di-hash (`Hash::make`). Setelah login, `session()->regenerate()` mencegah session fixation. Form memakai `@csrf`.

| Peran | Tujuan setelah login |
|---|---|
| admin | `/admin` |
| mitra | `/mitra` |
| user | `/booking` |

### 2.3 Middleware role
`RoleMiddleware` (alias `role` di `bootstrap/app.php`) membandingkan role di sesi dengan role yang diizinkan rute. Belum login diarahkan ke `/login`, peran tidak cocok dikembalikan ke halamannya sendiri. Pengecekan di server, tidak bisa dimanipulasi dari browser.

### 2.4 CRUD data master
- **Lapangan:** tambah, ubah, hapus, cari, paginasi, tampil nama mitra lewat relasi `belongsTo`. Lapangan yang sudah punya booking **tidak bisa dihapus** (`bookings()->exists()`).
- **Aturan tarif:** jam selesai harus setelah jam mulai, harga minimal Rp1.000.

### 2.5 Penelusuran request: route hingga view

**Login**
| Langkah | File | Yang terjadi |
|---|---|---|
| 1 | `routes/web.php` | `GET /login` (grup `guest`) memanggil `AuthController@showLogin` |
| 2 | `AuthController` | Mengembalikan view `auth.login` |
| 3 | `auth/login.blade.php` | Memakai layout bersama, form berisi `@csrf` |
| 4 | `routes/web.php` | `POST /login` memanggil `AuthController@login` |
| 5 | `AuthController@login` | `validate()`, cek status pending, `Auth::attempt()`, `regenerate()`, redirect lewat `halamanRole()` |

**Tambah lapangan:** `GET /admin/courts/create`, lalu `CourtController@create`, lalu view `admin/courts/form`. Kirim form lewat `POST /admin/courts`, lalu `CourtController@store`, lalu `validate()`, lalu `Court::create()`, lalu redirect dengan pesan sukses.

### 2.6 Modifikasi kecil (latihan)

| Permintaan | Letak perubahan |
|---|---|
| Password minimal 8 karakter | `AuthController@register`, `'min:8'` |
| Tarif minimal Rp5.000 | `PricingRuleController::aturan()`, `'min:5000'` |
| Ubah jumlah data per halaman | `paginate(10)` di `CourtController@index` |
| Ubah tujuan setelah login | `AuthController::halamanRole()` |
| Tambah kolom alamat di lapangan | Migration baru, `$fillable` Model `Court`, input di `courts/form.blade.php`, aturan di `CourtController::aturan()` |
| Filter lapangan berdasarkan status | `CourtController@index`: `->when($request->status, ...)` dan select di view |
| Ubah warna tema | Variabel `--hijau` di `layouts/app.blade.php` |

### 2.7 Perkiraan pertanyaan

| Pertanyaan | Jawaban |
|---|---|
| Bagaimana sistem tahu role? | Kolom `role` di `users`, disimpan di sesi saat login, dibaca `RoleMiddleware` tiap request. |
| Mengapa tidak bisa dimanipulasi? | Dicek di server dari sesi. Register hanya menerima `user` atau `mitra`. |
| Bagaimana password disimpan? | Hash bcrypt lewat `Hash::make()`. |
| Fungsi `@csrf`? | Token anti permintaan palsu, tanpa token POST ditolak (419). |
| Mengapa mitra pending tidak bisa login? | `AuthController@login` memeriksa `status === 'pending'` sebelum `Auth::attempt()`. |
| Beda migration dan seeder? | Migration membuat struktur tabel, seeder mengisi data awal. |
| Mengapa lapangan berbooking tidak bisa dihapus? | Menjaga riwayat transaksi dan integritas foreign key. |
| Fungsi `$fillable`? | Daftar kolom yang boleh diisi massal (perlindungan mass assignment). |

---

## 3. Bagian Orang 2: Transaksi, pembayaran, laporan

### 3.1 Alur booking
1. User membuka `/booking` (`BookingController@index`), memilih lapangan, tanggal, dan jam.
2. Sistem memeriksa **anti-bentrok**: booking yang jamnya tumpang tindih ditolak. Booking yang dimulai tepat saat booking lain selesai diterima.
3. **Harga dinamis:** total dihitung per jam dari tabel `pricing_rules` (weekday atau weekend, jam normal atau peak).
4. Booking dibuat berstatus `pending` dengan batas bayar `expired_at` (30 menit).

### 3.2 Pembayaran dan verifikasi
1. User mengajukan pembayaran (membuat data `payments` berstatus `pending`).
2. Admin memverifikasi di dashboard:
   - **Setujui:** payment `success`, booking `paid`.
   - **Tolak:** payment `failed`, booking `cancelled`.
3. Aturan pengaman: nominal harus sama dengan total booking, pembayaran ganda ditolak, dan persetujuan setelah tenggat membuat booking `expired`.

```mermaid
flowchart TD
    A[Booking dibuat: pending] --> B{Dibayar sebelum batas waktu?}
    B -- Tidak --> C[expired]
    B -- Ya --> D[User ajukan pembayaran: pending]
    D --> E{Verifikasi admin}
    E -- Setujui --> F[paid]
    E -- Tolak --> G[cancelled]
    F --> H[completed]
```

### 3.3 Reschedule, pembatalan, invoice, CSV
- **Reschedule dan pembatalan:** user mengubah jadwal ke slot kosong atau membatalkan, sesuai aturan status.
- **Invoice:** halaman rincian transaksi dengan tombol **Cetak / Simpan PDF**. Booking pending menampilkan keterangan belum lunas.
- **Ekspor CSV:** daftar booking terunduh dalam CSV. User hanya mengekspor miliknya sendiri.
- **Keamanan data:** user tidak bisa melihat atau mengubah booking akun lain.

### 3.4 Penelusuran request
`POST /bookings` lalu `routes/transactions-user.php` (middleware `auth` dan `role`), lalu `BookingController@store`, lalu validasi, cek bentrok, hitung harga dari `PricingRule`, lalu `Booking::create()`, lalu redirect dengan pesan sukses.

### 3.5 Perkiraan pertanyaan

| Pertanyaan | Jawaban |
|---|---|
| Bagaimana mencegah double booking? | Sebelum menyimpan, query memeriksa booking lain di lapangan dan tanggal sama yang jamnya tumpang tindih. |
| Bagaimana harga dihitung? | Per jam, membaca `pricing_rules` sesuai tipe hari dan jam. |
| Apa yang terjadi jika terlambat bayar? | Booking menjadi `expired` dan slot terbuka kembali. |
| Mengapa admin memverifikasi pembayaran? | Dana dicek manual lewat kanal pembayaran sebelum status menjadi `paid`. |
| Bagaimana user dicegah melihat data orang lain? | Query dibatasi ke `user_id` pengguna yang login. |

---

## 4. Bagian Orang 3: Dashboard analitik dan prediksi

### 4.1 Dashboard admin (`DashboardController`, `/admin`)
- **Ringkasan:** jumlah pengguna, mitra, total booking, dan pembayaran menunggu verifikasi.
- **Analitik bulanan:** admin memilih bulan (filter periode). Tampil jumlah booking per status dan pendapatan bulan itu.
- **Tren pendapatan 6 bulan:** grafik batang dari data enam periode terakhir.
- **Tabel kelola:** data pembayaran (tombol Setujui dan Tolak), data pengguna dan mitra (tombol **Aktifkan mitra**), dan data booking.

### 4.2 Aturan perhitungan
- Jumlah booking dihitung berdasarkan **tanggal main**.
- Pendapatan dihitung dari pembayaran berstatus `success` berdasarkan **`paid_at`**.
- Parameter bulan divalidasi. Format tidak sah (misal `2026-13`) ditolak.

### 4.3 Prediksi
Metode yang dirancang adalah **Single Moving Average (SMA) 3 bulan**: prediksi bulan berikutnya adalah rata-rata pendapatan tiga bulan terakhir. Ukuran galat memakai **MAPE**. Hasil hitung manual pada data simulasi di laporan: prediksi Januari Rp1.450.000, MAPE 50,03%.

> Catatan jujur: pada pemeriksaan laporan, fitur prediksi belum ditemukan di controller, rute, maupun view aplikasi. Orang 3 perlu memastikan statusnya sebelum presentasi dan menyampaikannya apa adanya.

### 4.4 Perkiraan pertanyaan

| Pertanyaan | Jawaban |
|---|---|
| Mengapa pendapatan memakai `paid_at`? | Pendapatan diakui saat uang diterima, bukan saat jadwal main. |
| Bagaimana filter periode bekerja? | Parameter `bulan` divalidasi lalu dipakai di query agregasi (SUM, COUNT, GROUP BY) pada Model. |
| Mengapa SMA? | Sederhana, mudah dihitung manual dan dijelaskan, cocok untuk data enam periode. |
| Apa kelemahan SMA? | Tidak menangkap tren dan musiman, galat bisa besar jika data berfluktuasi. |
| Apa arti MAPE? | Rata-rata persentase selisih prediksi terhadap nilai aktual. |

---

## 5. Alur gabungan satu transaksi

| Tahap | Pelaku | Bagian |
|---|---|---|
| Daftar dan login | Pemain | Orang 1 |
| Aktivasi mitra, kelola lapangan dan tarif | Admin | Orang 1 |
| Pilih jadwal, cek bentrok, hitung harga, booking `pending` | Pemain | Orang 2 |
| Ajukan bayar, admin verifikasi, booking `paid` | Pemain dan admin | Orang 2 |
| Invoice dan ekspor CSV | Pemain dan admin | Orang 2 |
| Pendapatan masuk ke dashboard dan tren | Admin | Orang 3 |

Orang 1 menyediakan **fondasi** (siapa boleh masuk dan datanya), Orang 2 menjalankan **transaksi**, Orang 3 mengolahnya menjadi **informasi bisnis**.

---

## 6. Persiapan dan urutan demo

### Menjalankan aplikasi
```bash
git clone https://github.com/ziyafauziyah14/booking-lapangan-padel.git
cd booking-lapangan-padel
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```
Pastikan `.env` memakai `DB_CONNECTION=mysql` dan `DB_DATABASE=padel_laravel`, dan MySQL XAMPP menyala.

| Peran | Email | Password |
|---|---|---|
| Admin | admin@padel.test | password |
| Mitra | mitra@padel.test | password |
| User | budi@padel.test | password |

### Urutan demo (sekitar 10 menit)
1. **Orang 1:** hasil seeder di phpMyAdmin, daftar mitra lalu login ditolak, admin aktifkan mitra, user buka `/admin` dialihkan, CRUD lapangan dan tarif (hapus lapangan berbooking ditolak, tarif Rp999 ditolak).
2. **Orang 2:** user membuat booking, coba jadwal bentrok (ditolak), ajukan pembayaran, admin menyetujui, buka invoice dan unduh CSV.
3. **Orang 3:** buka dashboard, pilih bulan, tunjukkan angka dan tren, jelaskan metode prediksi.
4. **Semua:** telusuri satu alur dari `routes/web.php` sampai view.

### Checklist sebelum demo
- [ ] `php artisan migrate:fresh --seed` berhasil di komputer demo
- [ ] Semua anggota sudah `git pull` dari `main`
- [ ] XAMPP MySQL menyala dan `php artisan serve` berjalan
- [ ] Akun demo siap dan satu jendela Incognito terbuka
- [ ] Setiap anggota hafal alur bagiannya tanpa catatan
