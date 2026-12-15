@extends('layouts.app')
@section('title', 'Form Lapangan')
@section('content')
<div class="card" style="max-width:500px">
  <h2>{{ $court->exists ? 'Ubah' : 'Tambah' }} Lapangan</h2>
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ $court->exists ? route('admin.courts.update', $court) : route('admin.courts.store') }}">
    @csrf @if($court->exists) @method('PUT') @endif
    <label>Nama</label><input name="nama" value="{{ old('nama', $court->nama) }}" required>
    <label>Tipe</label>
    <select name="tipe">
      @foreach(['indoor','outdoor'] as $t)<option value="{{ $t }}" @selected(old('tipe', $court->tipe)===$t)>{{ $t }}</option>@endforeach
    </select>
    <label>Status</label>
    <select name="status">
      @foreach(['aktif','nonaktif'] as $s)<option value="{{ $s }}" @selected(old('status', $court->status)===$s)>{{ $s }}</option>@endforeach
    </select>
    <label>Mitra pemilik</label>
    <select name="mitra_id">
      <option value="">-- Tanpa mitra --</option>
      @foreach($mitras as $m)<option value="{{ $m->id }}" @selected(old('mitra_id', $court->mitra_id)==$m->id)>{{ $m->name }}</option>@endforeach
    </select>
    <button class="btn" type="submit">Simpan</button>
  </form>
</div>
@endsection