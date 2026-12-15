@extends('layouts.app')
@section('title', 'Reschedule Booking')

@section('content')
<div class="card" style="max-width:600px;margin:0 auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <h2>🔄 Reschedule / Ubah Jadwal</h2>
    <a href="{{ route('bookings.index') }}" style="color:var(--hijau);font-size:14px;text-decoration:none;">← Kembali</a>
  </div>

  @if($errors->any())
    <div class="err">
      @foreach($errors->all() as $error)
        <div>• {{ $error }}</div>
      @endforeach
    </div>
  @endif

  <form method="POST" action="{{ route('bookings.update', $booking->id) }}">
    @csrf @method('PUT')
    <label>Lapangan</label>
    <select name="court_id" required>
      @foreach($courts as $court)
        <option value="{{ $court->id }}" {{ $booking->court_id == $court->id ? 'selected' : '' }}>
          {{ $court->nama }} ({{ ucfirst($court->tipe) }})
        </option>
      @endforeach
    </select>

    <label>Tanggal Baru</label>
    <input type="date" name="tanggal" value="{{ old('tanggal', $booking->tanggal) }}" required>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div>
        <label>Jam Mulai Baru</label>
        <input type="time" name="jam_mulai" value="{{ old('jam_mulai', substr($booking->jam_mulai,0,5)) }}" required>
      </div>
      <div>
        <label>Jam Selesai Baru</label>
        <input type="time" name="jam_selesai" value="{{ old('jam_selesai', substr($booking->jam_selesai,0,5)) }}" required>
      </div>
    </div>

    <button type="submit" class="btn">Simpan Perubahan Jadwal</button>
  </form>
</div>
@endsection
