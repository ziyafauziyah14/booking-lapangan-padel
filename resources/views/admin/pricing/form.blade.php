@extends('layouts.app')
@section('title', 'Form Harga')
@section('content')
<div class="card" style="max-width:500px">
  <h2>{{ $rule->exists ? 'Ubah' : 'Tambah' }} Aturan Harga</h2>
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ $rule->exists ? route('admin.pricing.update', $rule) : route('admin.pricing.store') }}">
    @csrf @if($rule->exists) @method('PUT') @endif
    <label>Tipe hari</label>
    <select name="tipe_hari">
      @foreach(['weekday','weekend'] as $t)<option value="{{ $t }}" @selected(old('tipe_hari', $rule->tipe_hari)===$t)>{{ $t }}</option>@endforeach
    </select>
    <label>Jam mulai</label><input type="time" name="jam_mulai" value="{{ old('jam_mulai', substr($rule->jam_mulai ?? '',0,5)) }}" required>
    <label>Jam selesai</label><input type="time" name="jam_selesai" value="{{ old('jam_selesai', substr($rule->jam_selesai ?? '',0,5)) }}" required>
    <label>Harga per jam (Rp)</label><input type="number" name="harga_per_jam" value="{{ old('harga_per_jam', $rule->harga_per_jam) }}" required>
    <button class="btn" type="submit">Simpan</button>
  </form>
</div>
@endsection