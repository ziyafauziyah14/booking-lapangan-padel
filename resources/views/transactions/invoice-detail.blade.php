@extends('layouts.app')
@section('title','Invoice '.$booking->kode_booking)
@section('content')
@include('transactions.styles')
@include('transactions.nav')
<div class="card tx-invoice">
<div class="tx-invoice-title"><strong style="color:#0f766e">PADEL BOOKING</strong><h2>Invoice booking</h2><p class="tx-muted">Rincian pemesanan lapangan padel</p></div>
@php($payment = $booking->latestPayment)
@if(!in_array($booking->status,['paid','completed'],true) || $payment?->status !== 'success')
<div class="err" style="margin-bottom:12px">Invoice ini bukan bukti pembayaran lunas.</div>
@endif
<table><tbody>
<tr><th>Kode invoice</th><td>{{ $booking->kode_booking }}</td></tr>
<tr><th>Tanggal dibuat</th><td>{{ $booking->created_at }}</td></tr>
<tr><th>Nama</th><td>{{ $booking->user->name }}</td></tr>
<tr><th>Email</th><td>{{ $booking->user->email }}</td></tr>
<tr><th>Lapangan</th><td>{{ $booking->court->nama }}</td></tr>
<tr><th>Tanggal booking</th><td>{{ $booking->tanggal }}</td></tr>
<tr><th>Waktu</th><td>{{ substr($booking->jam_mulai,0,5) }}–{{ substr($booking->jam_selesai,0,5) }}</td></tr>
<tr><th>Total</th><td><strong>Rp{{ number_format($booking->total_harga,0,',','.') }}</strong></td></tr>
<tr><th>Jumlah pembayaran</th><td>{{ $payment ? 'Rp'.number_format($payment->jumlah,0,',','.') : '-' }}</td></tr>
<tr><th>Status booking</th><td>@include('transactions.status',['status'=>$booking->status])</td></tr>
<tr><th>Status pembayaran</th><td>@include('transactions.status',['status'=>$payment?->status])</td></tr>
<tr><th>Metode</th><td>{{ $payment?->metode ?? '-' }}</td></tr>
<tr><th>Waktu pembayaran</th><td>{{ $payment?->paid_at ?? '-' }}</td></tr>
</tbody></table>
<div class="tx-actions no-print" style="margin-top:18px">
<a href="{{ route('user.invoice') }}">Kembali</a>
<button class="btn tx-btn" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
@if($booking->status==='pending' && $payment?->status!=='pending')<a href="{{ route('user.payment',['booking_id'=>$booking->id]) }}">Lanjut pembayaran</a>@endif
</div></div>
@endsection
