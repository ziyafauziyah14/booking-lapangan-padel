@extends('layouts.app')
@section('title', 'Dashboard Mitra')

@section('content')
@php
    $user = auth()->user();
    // Ambil lapangan milik mitra (atau semua lapangan jika mitra_id belum diisi)
    $courts = \App\Models\Court::where('mitra_id', $user->id)->get();
    if ($courts->isEmpty()) {
        $courts = \App\Models\Court::all();
    }
    $courtIds = $courts->pluck('id');

    // Ambil transaksi booking yang masuk ke lapangan mitra tersebut
    $bookings = \App\Models\Booking::with(['user', 'court'])
        ->whereIn('court_id', $courtIds)
        ->latest()
        ->get();

    $totalPendapatan = $bookings->where('status', 'PAID')->sum('total_harga');
    $bookingAktif = $bookings->whereIn('status', ['PENDING', 'PAID'])->count();
@endphp

<div style="max-width: 1100px; margin: 0 auto; padding: 20px 0;">
    {{-- Header --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="margin: 0; color: #0f766e; font-size: 26px;">Dashboard Mitra</h2>
            <p style="margin: 4px 0 0; color: #64748b;">Selamat datang, <strong>{{ $user->name }}</strong>. Pantau performa lapangan dan jadwal booking masuk.</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="{{ url('/bookings') }}" style="background: #0f766e; color: white; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;">
                Kelola Semua Booking
            </a>
            <a href="{{ url('/bookings/export/csv') }}" style="background: white; color: #0f766e; border: 1px solid #0f766e; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px;">
                Export Laporan CSV
            </a>
        </div>
    </div>

    {{-- Ringkasan Statistik (3 Kartu) --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 28px;">
        <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border-left: 5px solid #0f766e;">
            <div style="font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase;">Total Lapangan Dikelola</div>
            <div style="font-size: 28px; font-weight: 700; color: #1e293b; margin-top: 6px;">{{ $courts->count() }} <span style="font-size: 14px; font-weight: 400; color: #64748b;">Lapangan</span></div>
        </div>

        <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border-left: 5px solid #0284c7;">
            <div style="font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase;">Total Booking Masuk</div>
            <div style="font-size: 28px; font-weight: 700; color: #1e293b; margin-top: 6px;">{{ $bookings->count() }} <span style="font-size: 14px; font-weight: 400; color: #64748b;">({{ $bookingAktif }} Aktif)</span></div>
        </div>

        <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border-left: 5px solid #16a34a;">
            <div style="font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase;">Pendapatan Lunas (PAID)</div>
            <div style="font-size: 28px; font-weight: 700; color: #16a34a; margin-top: 6px;">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Daftar Lapangan Milik Mitra --}}
    <div style="background: white; padding: 22px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); margin-bottom: 24px;">
        <h3 style="margin: 0 0 16px; color: #1e293b; font-size: 18px;">Daftar Lapangan Anda</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px;">
            @forelse($courts as $court)
                <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; background: #f8fafc;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <strong style="font-size: 16px; color: #0f172a;">{{ $court->nama ?? $court->name ?? 'Lapangan #' . $court->id }}</strong>
                        <span style="background: #dcfce7; color: #166534; font-size: 11px; padding: 3px 8px; border-radius: 99px; font-weight: 600;">
                            {{ strtoupper($court->status ?? 'AKTIF') }}
                        </span>
                    </div>
                    <div style="color: #64748b; font-size: 13px; margin-top: 6px;">
                        Tipe: {{ $court->tipe ?? 'Standard Padel' }}
                    </div>
                    <div style="color: #0f766e; font-weight: 700; font-size: 15px; margin-top: 8px;">
                        Rp {{ number_format($court->harga_per_jam ?? $court->price_per_hour ?? 150000, 0, ',', '.') }} / jam
                    </div>
                </div>
            @empty
                <p style="color: #64748b; margin: 0;">Belum ada data lapangan terdaftar.</p>
            @endforelse
        </div>
    </div>

    {{-- Tabel Booking Masuk Terbaru --}}
    <div style="background: white; padding: 22px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); overflow-x: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <h3 style="margin: 0; color: #1e293b; font-size: 18px;">Jadwal Booking Masuk Terbaru</h3>
            <span style="font-size: 13px; color: #64748b;">Menampilkan 10 transaksi terakhir</span>
        </div>

        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
            <thead>
                <tr style="background: #f1f5f9; text-align: left; color: #475569;">
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Kode Booking</th>
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Pemesan</th>
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Lapangan</th>
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Jadwal Main</th>
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Total</th>
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Status</th>
                    <th style="padding: 12px; border-bottom: 1px solid #e2e8f0;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings->take(10) as $booking)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 12px; font-weight: 600; color: #0f766e;">{{ $booking->kode_booking }}</td>
                        <td style="padding: 12px;">{{ $booking->user->name ?? 'Customer' }}</td>
                        <td style="padding: 12px;">{{ $booking->court->nama ?? $booking->court->name ?? '-' }}</td>
                        <td style="padding: 12px;">
                            <div>{{ \Carbon\Carbon::parse($booking->tanggal_booking)->format('d M Y') }}</div>
                            <small style="color: #64748b;">{{ substr($booking->jam_mulai, 0, 5) }} - {{ substr($booking->jam_selesai, 0, 5) }}</small>
                        </td>
                        <td style="padding: 12px; font-weight: 600;">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</td>
                        <td style="padding: 12px;">
                            @if($booking->status === 'PAID')
                                <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 99px; font-size: 12px; font-weight: 600;">PAID</span>
                            @elseif($booking->status === 'CANCELLED')
                                <span style="background: #fee2e2; color: #991b1b; padding: 4px 10px; border-radius: 99px; font-size: 12px; font-weight: 600;">CANCELLED</span>
                            @else
                                <span style="background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 99px; font-size: 12px; font-weight: 600;">{{ $booking->status }}</span>
                            @endif
                        </td>
                        <td style="padding: 12px;">
                            <a href="{{ url('/bookings/' . $booking->id) }}" style="color: #0284c7; text-decoration: none; font-weight: 600;">Detail</a>
                            @if($booking->status === 'PAID')
                                | <a href="{{ url('/bookings/' . $booking->id . '/invoice') }}" style="color: #0f766e; text-decoration: none; font-weight: 600;">Invoice</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 24px; text-align: center; color: #64748b;">Belum ada jadwal booking yang masuk.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection