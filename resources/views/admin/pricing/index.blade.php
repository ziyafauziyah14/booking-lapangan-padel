@extends('layouts.app')
@section('title', 'Aturan Harga')
@section('content')
<div class="card">
  <h2>Aturan Harga</h2>
  @if(session('sukses'))<div class="ok">{{ session('sukses') }}</div>@endif
  <p style="margin:12px 0"><a class="btn" style="display:inline-block;width:auto;padding:10px 18px;text-decoration:none" href="{{ route('admin.pricing.create') }}">+ Tambah</a></p>
  <table>
    <tr><th>Tipe hari</th><th>Jam</th><th>Harga/jam</th><th>Aksi</th></tr>
    @forelse($rules as $r)
    <tr>
      <td>{{ $r->tipe_hari }}</td>
      <td>{{ substr($r->jam_mulai,0,5) }} - {{ substr($r->jam_selesai,0,5) }}</td>
      <td>Rp{{ number_format($r->harga_per_jam,0,',','.') }}</td>
      <td>
        <a href="{{ route('admin.pricing.edit', $r) }}">Ubah</a>
        <form method="post" action="{{ route('admin.pricing.destroy', $r) }}" style="display:inline" onsubmit="return confirm('Hapus aturan ini?')">
          @csrf @method('DELETE')<button style="border:0;background:none;color:#dc2626;cursor:pointer">Hapus</button>
        </form>
      </td>
    </tr>
    @empty
    <tr><td colspan="4">Belum ada data.</td></tr>
    @endforelse
  </table>
  <div style="margin-top:12px">{{ $rules->links() }}</div>
</div>
@endsection