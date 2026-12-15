@extends('layouts.app')
@section('title', 'Kelola Lapangan')
@section('content')
<div class="card">
  <h2>Kelola Lapangan</h2>
  @if(session('sukses'))<div class="ok">{{ session('sukses') }}</div>@endif
  @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

  <form method="get" style="display:flex;gap:8px;margin:12px 0">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama lapangan">
    <button class="btn" style="width:auto;margin:0;padding:0 18px">Cari</button>
    <a class="btn" style="width:auto;margin:0;padding:11px 18px;text-decoration:none" href="{{ route('admin.courts.create') }}">+ Tambah</a>
  </form>

  <table>
    <tr><th>Nama</th><th>Tipe</th><th>Status</th><th>Mitra</th><th>Aksi</th></tr>
    @forelse($courts as $c)
    <tr>
      <td>{{ $c->nama }}</td><td>{{ $c->tipe }}</td><td>{{ $c->status }}</td>
      <td>{{ $c->mitra->name ?? '-' }}</td>
      <td>
        <a href="{{ route('admin.courts.edit', $c) }}">Ubah</a>
        <form method="post" action="{{ route('admin.courts.destroy', $c) }}" style="display:inline" onsubmit="return confirm('Hapus lapangan ini?')">
          @csrf @method('DELETE')<button style="border:0;background:none;color:#dc2626;cursor:pointer">Hapus</button>
        </form>
      </td>
    </tr>
    @empty
    <tr><td colspan="5">Belum ada data.</td></tr>
    @endforelse
  </table>
  <div style="margin-top:12px">{{ $courts->links() }}</div>
</div>
@endsection