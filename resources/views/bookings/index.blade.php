@extends('layouts.app')
@section('title', 'Daftar Booking Lapangan')

@section('content')
<style>
  .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
  .filter-bar { display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px; margin-top: 14px; }
  .btn-sm { padding: 7px 12px; border-radius: 6px; font-size: 13px; text-decoration: none; font-weight: 600; display: inline-block; border: 0; cursor: pointer; }
  .btn-primary { background: var(--hijau); color: #fff; }
  .btn-outline { background: #fff; color: var(--hijau); border: 1px solid var(--hijau); }
  .btn-warn { background: #f59e0b; color: #fff; }
  .btn-danger { background: #dc2626; color: #fff; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 14px; }
  th, td { padding: 10px 8px; border-bottom: 1px solid var(--garis); text-align: left; }
  th { background: #f9fafb; font-weight: 600; }
  .badge { padding: 3px 8px; border-radius: 99px; font-size: 12px; font-weight: 600; }
  .badge-pending { background: #fef3c7; color: #92400e; }
  .badge-paid, .badge-completed { background: #dcfce7; color: #166534; }
  .badge-cancelled, .badge-expired { background: #fee2e2; color: #991b1b; }
  @media(max-width:700px){ .filter-bar { grid-template-columns: 1fr; } }
</style>

@if(session('success'))
  <div class="ok" style="margin-bottom:16px;">{{ session('success') }}</div>
@endif

<div class="card">
  <div class="flex-between">
    <div>
      <h2>🎾 Transaksi Booking Lapangan</h2>
      <p style="font-size:13px;color:#6b7280;">Kelola jadwal sewa lapangan padel, pembayaran, dan cetak invoice.</p>
    </div>
    <div style="display:flex;gap:8px;">
      <a href="{{ route('bookings.exportCsv') }}" class="btn-sm btn-outline">⬇ Ekspor CSV</a>
      <a href="{{ route('bookings.create') }}" class="btn-sm btn-primary">+ Buat Booking Baru</a>
    </div>
  </div>

  <!-- Form Pencarian & Filter -->
  <form method="GET" action="{{ route('bookings.index') }}" class="filter-bar">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode booking atau nama pemesan...">
    <select name="status">
      <option value="">-- Semua Status --</option>
      @foreach(['pending', 'paid', 'completed', 'cancelled', 'expired'] as $st)
        <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
      @endforeach
    </select>
    <input type="date" name="tanggal" value="{{ request('tanggal') }}">
    <button type="submit" class="btn-sm btn-primary">Filter</button>
  </form>

  <!-- Tabel Daftar Booking -->
  <div style="overflow-x:auto;">
    <table>
      <thead>
        <tr>
          <th>Kode Booking</th>
          <th>Pemesan</th>
          <th>Lapangan</th>
          <th>Jadwal Main</th>
          <th>Total Harga</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($bookings as $b)
        <tr>
          <td><strong>{{ $b->kode_booking }}</strong></td>
          <td>{{ $b->user->name ?? '-' }}</td>
          <td>{{ $b->court->nama ?? '-' }} ({{ ucfirst($b->court->tipe ?? '') }})</td>
          <td>
            {{ \Carbon\Carbon::parse($b->tanggal)->format('d M Y') }}<br>
            <small style="color:#6b7280;">{{ substr($b->jam_mulai, 0, 5) }} - {{ substr($b->jam_selesai, 0, 5) }}</small>
          </td>
          <td><strong>Rp {{ number_format($b->total_harga, 0, ',', '.') }}</strong></td>
          <td><span class="badge badge-{{ $b->status }}">{{ strtoupper($b->status) }}</span></td>
          <td style="display:flex;gap:5px;flex-wrap:wrap;">
            @if($b->status === 'pending')
              <a href="{{ route('bookings.show', $b->id) }}" class="btn-sm btn-primary">Bayar</a>
              <a href="{{ route('bookings.edit', $b->id) }}" class="btn-sm btn-warn">Reschedule</a>
              <form method="POST" action="{{ route('bookings.destroy', $b->id) }}" onsubmit="return confirm('Yakin batalkan booking ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn-sm btn-danger">Batal</button>
              </form>
            @elseif($b->status === 'paid' || $b->status === 'completed')
              <a href="{{ route('bookings.invoice', $b->id) }}" class="btn-sm btn-outline">🧾 Invoice</a>
              <a href="{{ route('bookings.edit', $b->id) }}" class="btn-sm btn-warn">Reschedule</a>
            @else
              <a href="{{ route('bookings.show', $b->id) }}" class="btn-sm btn-outline">Detail</a>
            @endif
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="7" style="text-align:center;padding:24px;color:#6b7280;">Belum ada data transaksi booking.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <!-- Paginasi -->
  <div style="margin-top:16px;">
    {{ $bookings->links() }}
  </div>
</div>
@endsection