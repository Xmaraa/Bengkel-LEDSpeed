@extends('layouts.app')
@section('title', 'Nota '.$reservation->kode)
@section('content')
@php
  $waktuBayar = $reservation->paid_at ?? $reservation->updated_at;
  $kembaliUrl = auth()->user()->canAccessAdminPanel() ? route('admin.reservasi') : route('riwayat');
@endphp

<div class="nota-wrap">
  <div class="nota-bar no-print">
    <a class="btn sm ghost link" href="{{ $kembaliUrl }}">&larr; Kembali</a>
    <button class="btn sm" type="button" onclick="window.print()">Cetak nota</button>
  </div>

  <article class="card nota">
    <header class="nota-head">
      <div>
        <p class="eyebrow" style="margin-bottom:.25rem">Bukti Pembayaran</p>
        <h2>LED Speed #9thGarage</h2>
        <p class="nota-sub">Senin–Sabtu, 08.00–16.00 WIB</p>
      </div>
      <div class="nota-stamp">
        <span class="badge p-paid">LUNAS</span>
        <small>{{ $reservation->kode }}</small>
      </div>
    </header>

    <dl class="nota-dl">
      <div>
        <dt>Kode Reservasi</dt>
        <dd><b>{{ $reservation->kode }}</b></dd>
      </div>
      @if($reservation->midtrans_order_id)
      <div>
        <dt>ID Transaksi</dt>
        <dd>{{ $reservation->midtrans_order_id }}</dd>
      </div>
      @endif
      <div>
        <dt>Pelanggan</dt>
        <dd>{{ $reservation->user->name }}@if($reservation->user->phone) ({{ $reservation->user->phone }})@endif</dd>
      </div>
      <div>
        <dt>Kendaraan</dt>
        <dd>{{ ucfirst($reservation->vehicle->jenis) }} · {{ $reservation->vehicle->plat_nomor }}</dd>
      </div>
      <div>
        <dt>Layanan</dt>
        <dd>{{ $reservation->service->nama }}</dd>
      </div>
      <div>
        <dt>Jadwal Servis</dt>
        <dd>{{ $reservation->tanggal->translatedFormat('l, j F Y') }}, pukul {{ $reservation->jam }} WIB</dd>
      </div>
      @if($reservation->keluhan)
      <div>
        <dt>Keluhan</dt>
        <dd>{{ $reservation->keluhan }}</dd>
      </div>
      @endif
      <div>
        <dt>Status Reservasi</dt>
        <dd>{{ ucfirst($reservation->status) }}</dd>
      </div>
      <div>
        <dt>Metode Pembayaran</dt>
        <dd>{{ $reservation->paymentMethodLabel() }}</dd>
      </div>
      <div>
        <dt>Waktu Bayar</dt>
        <dd>{{ $waktuBayar ? $waktuBayar->timezone(config('app.timezone'))->translatedFormat('l, j F Y · H:i').' WIB' : '–' }}</dd>
      </div>
    </dl>

    <div class="nota-total">
      <span>Total Pembayaran</span>
      <strong>Rp{{ number_format($reservation->nominalBayar(), 0, ',', '.') }}</strong>
    </div>

    <footer class="nota-foot">
      <p>Tunjukkan bukti pembayaran atau kode reservasi <b>{{ $reservation->kode }}</b> saat datang ke bengkel.</p>
      <p class="nota-print-time">Dicetak pada {{ now()->translatedFormat('j F Y, H:i') }} WIB</p>
    </footer>
  </article>
</div>
@endsection
