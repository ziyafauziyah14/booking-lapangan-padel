@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="auth"><div class="card">
  <h2>🎾 Buat Akun</h2>
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ route('register') }}">@csrf
    <label>Nama lengkap</label><input name="name" value="{{ old('name') }}" required>
    <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
    <label>No. HP</label><input name="no_hp" value="{{ old('no_hp') }}">
    <label>Password</label><input type="password" name="password" required>
    <label>Daftar sebagai</label>
    <select name="tipe">
      <option value="user" @selected(old('tipe')==='user')>Pemain (user)</option>
      <option value="mitra" @selected(old('tipe')==='mitra')>Mitra (pemilik lapangan)</option>
    </select>
    <button class="btn" type="submit">Daftar</button>
  </form>
  <p style="margin-top:14px;font-size:14px">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
</div></div>
@endsection