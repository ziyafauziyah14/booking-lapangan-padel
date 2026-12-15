@extends('layouts.app')
@section('title', 'Invoice ' . $booking->kode_booking)

@section('content')
<div class="card" style="max-width:600px;margin:0 auto;" id="area-invoice">
  <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid var(--hijau);padding-bottom:12px;">
    <div>
      <h2 style="color:var(--hijau);">🎾 INVOICE PADEL BOOKING</h2>
      <small style="color:#6b7280;">Bukti Resmi Reservasi Lapangan</small>
    </div>
    <div style="text-align:right;">
      <strong>{{ $booking->kode_booking }}</strong><br>
      <span style="color:#166534;font-weight:700;font-size:13px;">LUNAS ({{ strtoupper($booking->status) }})</span>
    </div>
  </div>

  <div style="margin:18px 0;line-height:1.9;font-size:14px;">
    <div><strong>Nama Pemesan:</strong> {{ $booking->user->name ?? '-' }}</div>
    <div><strong>No. HP:</strong> {{ $booking->user->no_hp ?? '-' }}</div>
    <div><strong>Lapangan:</strong> {{ $booking->court->nama ?? '-' }} ({{ ucfirst($booking->court->tipe ?? '') }})</div>
    <div><strong>Tanggal Main:</strong> {{ \Carbon\Carbon::parse($booking->tanggal)->format('d F Y') }}</div>
    <div><strong>Jam Main:</strong> {{ substr($booking->jam_mulai,0,5) }} - {{ substr($booking->jam_selesai,0,5) }} WIB</div>
    @if($booking->payments->last())
      <div><strong>Metode Bayar:</strong> {{ $booking->payments->last()->metode }}</div>
      <div><strong>Waktu Bayar:</strong> {{ $booking->payments->last()->paid_at }}</div>
    @endif
  </div>

  <div style="background:#f9fafb;padding:14px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;">
    <span style="font-weight:600;">Total Pembayaran</span>
    <span style="font-size:20px;font-weight:700;color:var(--hijau);">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</span>
  </div>

  <div style="display:flex;gap:10px;margin-top:18px;">
    <button onclick="window.print()" class="btn" style="margin-top:0;">🖨 Cetak / Simpan PDF</button>
    <a href="{{ route('bookings.index') }}" class="btn" style="margin-top:0;background:#6b7280;text-align:center;text-decoration:none;">Selesai</a>
  </div>
</div>
@endsection