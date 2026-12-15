@extends('layouts.app')
@section('title', 'Buat Booking Baru')

@section('content')
<div class="card" style="max-width:600px;margin:0 auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <h2>➕ Buat Booking Lapangan</h2>
    <a href="{{ route('bookings.index') }}" style="color:var(--hijau);font-size:14px;text-decoration:none;">← Kembali</a>
  </div>

  @if($errors->any())
    <div class="err">
      @foreach($errors->all() as $error)
        <div>• {{ $error }}</div>
      @endforeach
    </div>
  @endif

  <!-- Info Tarif Dynamic Pricing -->
  <div style="background:var(--muda);padding:12px;border-radius:8px;margin-top:12px;font-size:13px;color:var(--gelap);">
    <strong>Daftar Tarif Dinamis (Per Jam):</strong>
    <ul style="margin-left:18px;margin-top:4px;">
      @forelse($pricingRules as $rule)
        <li>{{ ucfirst($rule->tipe_hari) }} ({{ substr($rule->jam_mulai,0,5) }} - {{ substr($rule->jam_selesai,0,5) }}): <strong>Rp {{ number_format($rule->harga_per_jam,0,',','.') }}</strong></li>
      @empty
        <li>Tarif Standar: Rp 150.000 / jam</li>
      @endforelse
    </ul>
  </div>

  <form method="POST" action="{{ route('bookings.store') }}">
    @csrf
    <label>Pilih Lapangan</label>
    <select name="court_id" required>
      <option value="">-- Pilih Lapangan --</option>
      @foreach($courts as $court)
        <option value="{{ $court->id }}" {{ old('court_id') == $court->id ? 'selected' : '' }}>
          {{ $court->nama }} ({{ ucfirst($court->tipe) }})
        </option>
      @endforeach
    </select>

    <label>Tanggal Main</label>
    <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
      <div>
        <label>Jam Mulai</label>
        <input type="time" name="jam_mulai" value="{{ old('jam_mulai', '08:00') }}" step="3600" required>
      </div>
      <div>
        <label>Jam Selesai</label>
        <input type="time" name="jam_selesai" value="{{ old('jam_selesai', '10:00') }}" step="3600" required>
      </div>
    </div>

    <button type="submit" class="btn">Cek Jadwal & Lanjut ke Pembayaran</button>
  </form>
</div>
@endsection