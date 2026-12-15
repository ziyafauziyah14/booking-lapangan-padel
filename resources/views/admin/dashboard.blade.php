@extends('layouts.app')
@section('title','Dashboard Admin')
@section('content')
@include('transactions.styles')
@include('transactions.flash')
<div class="card">
<h2>Dashboard Admin</h2>
<nav class="tx-nav" style="margin-top:14px"><a href="{{ route('admin.courts.index') }}">Kelola lapangan</a><a href="{{ route('admin.pricing.index') }}">Aturan harga</a><a href="#payments">Verifikasi pembayaran</a><a href="#users">Data pengguna</a></nav>
<div class="tx-grid">@foreach($summary as $label=>$value)<div class="tx-tile">{{ $label }}<strong>{{ $value }}</strong></div>@endforeach</div>
</div>
<div class="card"><h2>Analitik bulanan</h2>
<form method="get" action="{{ route('admin.dashboard') }}" class="tx-form-inline"><div class="tx-field"><label for="bulan">Pilih bulan</label><input id="bulan" type="month" name="bulan" value="{{ $month }}" required></div><button class="btn tx-btn" type="submit">Tampilkan</button></form>
<div class="tx-grid"><div class="tx-tile">Booking bulan terpilih<strong>{{ $monthlyCounts->sum() }}</strong></div><div class="tx-tile">Pembayaran berhasil bulan terpilih<strong style="font-size:20px">Rp{{ number_format($revenue,0,',','.') }}</strong></div></div>
<p class="tx-muted">Booking berdasarkan tanggal main; pendapatan berdasarkan tanggal pembayaran berhasil (paid_at).</p>
<div class="tx-actions" style="margin-top:14px">@foreach(['pending','paid','completed','cancelled','expired'] as $status)<div>@include('transactions.status',['status'=>$status]) <strong>{{ $monthlyCounts[$status] ?? 0 }}</strong></div>@endforeach</div>
<h3 style="margin-top:24px">Tren pendapatan 6 bulan</h3>
@php($max = max(1,$trend->max('total')))
@foreach($trend as $row)<div class="tx-row"><span>{{ $row['label'] }}</span><div class="tx-bar"><span style="width:{{ 100*$row['total']/$max }}%"></span></div><span style="text-align:right">Rp{{ number_format($row['total'],0,',','.') }}</span></div>@endforeach
</div>
<div class="card" id="payments"><h2>Data pembayaran</h2><p class="tx-muted">Periksa dana melalui kanal pembayaran sebelum menyetujui transaksi. Penolakan membatalkan booking.</p>
<div class="tx-scroll"><table><thead><tr><th>Kode / pengguna</th><th>Jumlah / metode</th><th>Status pembayaran</th><th>Status booking / batas waktu</th><th>Waktu bayar</th><th>Aksi</th></tr></thead><tbody>
@forelse($payments as $payment)
<tr><td>{{ $payment->booking->kode_booking }}<br>{{ $payment->booking->user->name }}</td><td>Rp{{ number_format($payment->jumlah,0,',','.') }}<br>{{ $payment->metode ?? '-' }}</td><td>@include('transactions.status',['status'=>$payment->status])</td><td>@include('transactions.status',['status'=>$payment->booking->status])<br>{{ $payment->booking->expired_at ?? '-' }}</td><td>{{ $payment->paid_at ?? '-' }}</td><td>
@if($payment->status==='pending' && $payment->booking->status==='pending')
<div class="tx-actions"><form method="post" action="{{ route('admin.payments.verify',$payment) }}" onsubmit="return confirm('Dana sudah diterima dan nominal sesuai?')">@csrf<input type="hidden" name="keputusan" value="success"><button class="btn tx-btn" type="submit">Setujui</button></form><form method="post" action="{{ route('admin.payments.verify',$payment) }}" onsubmit="return confirm('Tolak pembayaran dan batalkan booking?')">@csrf<input type="hidden" name="keputusan" value="failed"><button class="btn tx-btn tx-danger" type="submit">Tolak</button></form></div>
@else - @endif
</td></tr>
@empty <tr><td colspan="6">Belum ada pembayaran.</td></tr> @endforelse
</tbody></table></div>@include('transactions.pagination',['paginator'=>$payments])</div>
<div class="card" id="users"><h2>Data pengguna dan mitra</h2>
<div class="tx-scroll"><table><thead><tr><th>Nama</th><th>Email / No. HP</th><th>Role</th><th>Status</th><th>Terdaftar</th><th>Aksi</th></tr></thead><tbody>
@forelse($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}<br>{{ $user->no_hp ?? '-' }}</td><td>{{ ucfirst($user->role) }}</td><td>@include('transactions.status',['status'=>$user->status])</td><td>{{ $user->created_at }}</td><td>@if($user->role==='mitra' && $user->status==='pending')<form method="post" action="{{ route('admin.mitra.activate',$user) }}">@csrf<button class="btn tx-btn" type="submit">Aktifkan mitra</button></form>@else - @endif</td></tr>
@empty <tr><td colspan="6">Belum ada pengguna.</td></tr> @endforelse
</tbody></table></div>@include('transactions.pagination',['paginator'=>$users])</div>
<div class="card"><h2>Data booking</h2><div class="tx-scroll"><table><thead><tr><th>Kode</th><th>Pengguna</th><th>Lapangan</th><th>Tanggal / Jam</th><th>Total</th><th>Status</th></tr></thead><tbody>
@forelse($bookings as $booking)<tr><td>{{ $booking->kode_booking }}</td><td>{{ $booking->user->name }}</td><td>{{ $booking->court->nama }}</td><td>{{ $booking->tanggal }}<br>{{ substr($booking->jam_mulai,0,5) }}–{{ substr($booking->jam_selesai,0,5) }}</td><td>Rp{{ number_format($booking->total_harga,0,',','.') }}</td><td>@include('transactions.status',['status'=>$booking->status])</td></tr>
@empty <tr><td colspan="6">Belum ada booking.</td></tr> @endforelse
</tbody></table></div>@include('transactions.pagination',['paginator'=>$bookings])</div>
@endsection
