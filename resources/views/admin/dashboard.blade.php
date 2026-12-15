@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="card">
  <h2>Dashboard Admin</h2>
  <p>Dashboard analitik dikerjakan Orang 3.</p>
  <p style="margin-top:12px">
    <a href="{{ route('admin.courts.index') }}">Kelola Lapangan</a> |
    <a href="{{ route('admin.pricing.index') }}">Aturan Harga</a>
  </p>
</div>
@endsection