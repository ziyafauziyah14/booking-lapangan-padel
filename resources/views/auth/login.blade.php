@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="auth"><div class="card">
  <h2>🎾 Login</h2>
  @if(session('sukses'))<div class="ok">{{ session('sukses') }}</div>@endif
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ route('login') }}">@csrf
    <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>
    <label>Password</label><input type="password" name="password" required>
    <button class="btn" type="submit">Login</button>
  </form>
  <p style="margin-top:14px;font-size:14px">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
</div></div>
@endsection