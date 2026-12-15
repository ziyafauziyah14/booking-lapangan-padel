<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $pass = Hash::make('password');

        // Users: 1 admin, 1 mitra, 3 user
        DB::table('users')->insert([
            ['name' => 'Admin', 'email' => 'admin@padel.test', 'no_hp' => '081111111111', 'password' => $pass, 'role' => 'admin', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Mitra Satu', 'email' => 'mitra@padel.test', 'no_hp' => '082222222222', 'password' => $pass, 'role' => 'mitra', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Budi', 'email' => 'budi@padel.test', 'no_hp' => '083333333333', 'password' => $pass, 'role' => 'user', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sinta', 'email' => 'sinta@padel.test', 'no_hp' => '084444444444', 'password' => $pass, 'role' => 'user', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Rafi', 'email' => 'rafi@padel.test', 'no_hp' => '085555555555', 'password' => $pass, 'role' => 'user', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Courts (pemilik: mitra, id 2)
        DB::table('courts')->insert([
            ['mitra_id' => 2, 'nama' => 'Lapangan 1', 'tipe' => 'indoor', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['mitra_id' => 2, 'nama' => 'Lapangan 2', 'tipe' => 'indoor', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
            ['mitra_id' => 2, 'nama' => 'Lapangan 3', 'tipe' => 'outdoor', 'status' => 'aktif', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Aturan harga
        DB::table('pricing_rules')->insert([
            ['tipe_hari' => 'weekday', 'jam_mulai' => '06:00:00', 'jam_selesai' => '17:00:00', 'harga_per_jam' => 150000, 'created_at' => $now, 'updated_at' => $now],
            ['tipe_hari' => 'weekday', 'jam_mulai' => '17:00:00', 'jam_selesai' => '22:00:00', 'harga_per_jam' => 250000, 'created_at' => $now, 'updated_at' => $now],
            ['tipe_hari' => 'weekend', 'jam_mulai' => '06:00:00', 'jam_selesai' => '22:00:00', 'harga_per_jam' => 300000, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 42 booking: 7 per bulan, Juli sampai Desember 2026
        $no = 1;
        for ($bulan = 7; $bulan <= 12; $bulan++) {
            foreach ([2, 5, 9, 13, 18, 22, 26] as $i => $hari) {
                $tanggal = Carbon::create(2026, $bulan, $hari);
                $mulai = 6 + (($no * 3) % 15);      // jam 6 sampai 20
                $durasi = ($no % 3 === 0) ? 2 : 1;  // 1 atau 2 jam
                $selesai = $mulai + $durasi;

                // total harga dihitung per jam
                $total = 0;
                for ($h = $mulai; $h < $selesai; $h++) {
                    if ($tanggal->isWeekend()) {
                        $total += 300000;
                    } else {
                        $total += ($h >= 17) ? 250000 : 150000;
                    }
                }

                $status = ($bulan < 12) ? 'completed' : (($i % 2 === 0) ? 'paid' : 'pending');

                $bookingId = DB::table('bookings')->insertGetId([
                    'kode_booking' => 'PDL-' . $tanggal->format('Ymd') . '-' . str_pad($no, 3, '0', STR_PAD_LEFT),
                    'user_id' => 3 + ($no % 3),
                    'court_id' => 1 + ($no % 3),
                    'tanggal' => $tanggal->toDateString(),
                    'jam_mulai' => sprintf('%02d:00:00', $mulai),
                    'jam_selesai' => sprintf('%02d:00:00', $selesai),
                    'total_harga' => $total,
                    'status' => $status,
                    'created_at' => $tanggal->copy()->subDays(2),
                    'updated_at' => $tanggal->copy()->subDays(2),
                ]);

                if ($status !== 'pending') {
                    DB::table('payments')->insert([
                        'booking_id' => $bookingId,
                        'jumlah' => $total,
                        'metode' => ($no % 2 === 0) ? 'QRIS' : 'Transfer',
                        'status' => 'success',
                        'paid_at' => $tanggal->copy()->subDays(2),
                        'created_at' => $tanggal->copy()->subDays(2),
                        'updated_at' => $tanggal->copy()->subDays(2),
                    ]);
                }
                $no++;
            }
        }
    }
}