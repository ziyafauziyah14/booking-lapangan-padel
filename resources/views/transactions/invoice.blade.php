@extends('layouts.app')
@section('title','Riwayat Invoice | Padel Booking')
@section('content')
@include('transactions.styles')
@include('transactions.nav')
@include('transactions.flash')
<div class="card"><h2>Riwayat invoice</h2><p class="tx-muted">Lihat rincian booking dan status pembayaran Anda.</p>@include('transactions.history')</div>
@endsection
