@extends('layouts.app')
@section('title', 'Ubah Jadwal')
@section('content')
<div class="hero">
  <div>
    <a class="btn sm ghost link" href="{{ route('riwayat') }}" style="margin-bottom:1rem">&larr; Kembali ke Riwayat</a>
    <h1>Ubah jadwal reservasi</h1>
    <p class="lead">Pilih tanggal dan jam baru selama status reservasi masih menunggu konfirmasi.</p>
    <ul class="facts">
      <li><b>Kode:</b> {{ $reservation->kode }}</li>
      <li><b>Layanan:</b> {{ $reservation->service->nama }} (Rp{{ number_format($reservation->harga_saat_booking, 0, ',', '.') }})</li>
      <li><b>Kendaraan:</b> {{ ucfirst($reservation->vehicle->jenis) }} {{ $reservation->vehicle->plat_nomor }}</li>
      <li><b>Jadwal saat ini:</b> {{ $reservation->tanggal->translatedFormat('l, j F Y') }}, pukul {{ $reservation->jam }} WIB</li>
      <li><b>Kesempatan ubah jadwal:</b> sudah dipakai {{ $reservation->reschedule_count }} dari {{ \App\Models\Reservation::MAX_UBAH_JADWAL }} kali (sisa <b>{{ $reservation->sisaUbahJadwal() }}×</b>)</li>
    </ul>
    <div class="rsv-warn" role="note">
      <b>Perhatian:</b> Perubahan tanggal atau sesi hanya bisa dilakukan selama status masih <b>Menunggu</b>, maksimal <b>{{ \App\Models\Reservation::MAX_UBAH_JADWAL }} kali</b> ganti sesi.
    </div>
  </div>

  <form class="card" id="form" method="POST" action="{{ route('riwayat.jadwal.update', $reservation) }}" novalidate>
    @csrf
    @method('PATCH')
    <h2>Pilih jadwal baru</h2>
    <p class="note" style="margin:.4rem 0 0">Kuota {{ \App\Models\Reservation::KUOTA }} kendaraan per jam. Hari Minggu tutup.</p>

    <label for="tgl">Tanggal baru</label>
    <input id="tgl" name="tanggal" type="date"
           min="{{ today()->toDateString() }}"
           value="{{ old('tanggal', $reservation->tanggal->lt(today()) ? today()->toDateString() : $reservation->tanggal->toDateString()) }}">

    <label id="lbl-slot">Jam baru</label>
    <div class="slots" id="slots" role="group" aria-labelledby="lbl-slot"
         data-url="{{ route('reservasi.slots', ['except' => $reservation->id]) }}"
         data-jam="{{ old('jam', $reservation->jam) }}"></div>
    <input type="hidden" name="jam" id="jam" value="{{ old('jam', $reservation->jam) }}">

    @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
    <button class="btn" type="submit">Simpan jadwal baru</button>
  </form>
</div>
@endsection
@push('scripts')<script src="{{ asset('js/reservasi.js') }}"></script>@endpush
