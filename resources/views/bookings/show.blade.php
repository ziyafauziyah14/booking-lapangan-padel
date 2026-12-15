@extends('layouts.app')
@section('title', 'Detail & Pembayaran Booking')

@section('content')
<div class="card" style="max-width:600px;margin:0 auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;">
    <h2>💳 Detail & Pembayaran</h2>
    <a href="{{ route('bookings.index') }}" style="color:var(--hijau);font-size:14px;text-decoration:none;">← Kembali</a>
  </div>

  @if(session('success'))
    <div class="ok">{{ session('success') }}</div>
  @endif

  <div style="margin-top:16px;line-height:1.8;font-size:14px;border-bottom:1px solid var(--garis);padding-bottom:14px;">
    <div><strong>Kode Booking:</strong> {{ $booking->kode_booking }}</div>
    <div><strong>Pemesan:</strong> {{ $booking->user->name ?? '-' }}</div>
    <div><strong>Lapangan:</strong> {{ $booking->court->nama ?? '-' }}</div>
    <div><strong>Tanggal & Jam:</strong> {{ \Carbon\Carbon::parse($booking->tanggal)->format('d M Y') }} ({{ substr($booking->jam_mulai,0,5) }} - {{ substr($booking->jam_selesai,0,5) }})</div>
    <div><strong>Status:</strong> {{ strtoupper($booking->status) }}</div>
    <div style="font-size:18px;margin-top:6px;"><strong>Total Tagihan: Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</strong></div>
  </div>

  @if($booking->status === 'pending')
    <form method="POST" action="{{ route('bookings.pay', $booking->id) }}" enctype="multipart/form-data">
      @csrf
      <label>Metode Pembayaran</label>
      <select name="metode" required>
        <option value="QRIS">QRIS</option>
        <option value="Transfer Bank BCA">Transfer Bank BCA</option>
        <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
        <option value="Tunai di Tempat">Tunai di Tempat</option>
      </select>

      <label>Upload Bukti Pembayaran (Opsional)</label>
      <input type="file" name="bukti_url" accept="image/*">

      <button type="submit" class="btn">Konfirmasi Pembayaran Sekarang</button>
    </form>
  @else
    <a href="{{ route('bookings.invoice', $booking->id) }}" class="btn" style="display:block;text-align:center;text-decoration:none;">Lihat & Cetak Invoice</a>
  @endif
</div>
@endsection
