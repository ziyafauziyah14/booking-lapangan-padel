@extends('layouts.app')
@section('title','Pembayaran | Padel Booking')
@section('content')
@include('transactions.styles')
@include('transactions.nav')
@include('transactions.flash')
<div class="card">
<h2>Pembayaran booking</h2>
<p class="tx-muted">Pilih booking dan metode pembayaran. Pembayaran diverifikasi manual oleh admin; halaman ini belum terhubung ke payment gateway. Hubungi pengelola untuk instruksi transfer atau E-Wallet.</p>
@if($available->isNotEmpty())
<form method="post" action="{{ route('user.payment.store') }}">
@csrf
<label for="booking_id">Booking yang belum dibayar</label>
<select id="booking_id" name="booking_id" required>
<option value="">-- Pilih booking --</option>
@foreach($available as $booking)
<option value="{{ $booking->id }}" @selected((string) old('booking_id',$selected) === (string) $booking->id)>{{ $booking->kode_booking }} · {{ $booking->court->nama }} · {{ $booking->tanggal }} · {{ substr($booking->jam_mulai,0,5) }}–{{ substr($booking->jam_selesai,0,5) }} · Rp{{ number_format($booking->total_harga,0,',','.') }}</option>
@endforeach
</select>
<label for="metode">Metode pembayaran</label>
<select id="metode" name="metode" required>
<option value="">-- Pilih metode --</option>
@foreach($methods as $key=>$label)<option value="{{ $key }}" @selected(old('metode')===$key)>{{ $label }}</option>@endforeach
</select>
<button class="btn" type="submit">Kirim permintaan pembayaran</button>
</form>
@else <p class="tx-muted">Tidak ada booking yang dapat dibayar. <a href="{{ route('user.booking') }}">Buat booking</a>.</p> @endif
</div>
@if($active->isNotEmpty())
<div class="card"><h2>Countdown pembayaran</h2>
<p class="tx-muted">Batas waktu mengikuti waktu kedaluwarsa booking. Jika belum ditentukan, 15 menit dimulai saat permintaan pembayaran dibuat.</p>
@foreach($active as $item)
<div class="tx-tile" style="margin-top:12px">
<strong style="font-size:16px">{{ $item->kode_booking }}</strong>
<p>{{ $item->court->nama }} · Rp{{ number_format($item->total_harga,0,',','.') }}</p>
<p class="tx-muted">{{ $item->latestPayment?->status === 'pending' ? 'Menunggu verifikasi admin' : 'Belum mengirim pembayaran' }} · {{ $item->latestPayment?->metode ?? '-' }}</p>
<div class="tx-count" data-seconds="{{ max(0,(int) ceil($item->expired_at->getTimestamp()-now()->getTimestamp())) }}" data-form="expire-{{ $item->id }}">--:--</div>
<form id="expire-{{ $item->id }}" method="post" action="{{ route('user.payment.expire',$item) }}">@csrf<button class="btn tx-btn" type="submit">Cek kedaluwarsa</button></form>
</div>
@endforeach
</div>
@endif
<div class="card"><h2>Riwayat pembayaran</h2>@include('transactions.history')</div>
<script>
(() => {
  const timers = [...document.querySelectorAll('[data-seconds]')].map(el => ({el, end: Date.now()+Number(el.dataset.seconds)*1000}));
  let submitting = false;
  function tick(){
    for(const {el,end} of timers){
      const s=Math.max(0,Math.ceil((end-Date.now())/1000));
      el.textContent=String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');
      if(s===0&&!submitting){submitting=true;document.getElementById(el.dataset.form).submit();return;}
    }
  }
  tick(); if(timers.length) setInterval(tick,500);
})();
</script>
@endsection
