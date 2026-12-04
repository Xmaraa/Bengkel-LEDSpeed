@extends('layouts.app')
@section('title', 'Reservasi')
@section('content')
@php
  $selectedServiceId = old('service_id', request('service'));
  $selectedService = $services->firstWhere('id', (int) $selectedServiceId);
  $selectedKategori = $selectedService?->kategori === 'spesial' ? 'spesial' : 'umum';
  $servicesJson = $services->map(fn ($s) => [
      'id' => $s->id,
      'kategori' => $s->kategori === 'spesial' ? 'spesial' : 'umum',
      'label' => $s->nama.' – Rp'.number_format($s->harga, 0, ',', '.'),
  ])->values();
@endphp
<div class="hero">
  <div>
    <h1>Pilih jam servis. Garasi siap tancap gas.</h1>
    <p class="lead">Booking layanan dan jadwal dalam satu form. Slot yang penuh otomatis tidak bisa dipilih.</p>
    <ul class="facts">
      <li><b>Senin–Sabtu</b>, 08.00–16.00 WIB</li>
      <li><b>{{ \App\Models\Reservation::KUOTA }} motor</b> per jam (kuota slot)</li>
      <li><b>Minggu</b> tutup</li>
    </ul>
    <div class="rsv-warn" role="note">
      <b>Perhatian sebelum reservasi:</b>
      <ul>
        <li>Ubah tanggal atau sesi hanya dapat dilakukan saat status masih <b>Menunggu</b>, maksimal <b>{{ \App\Models\Reservation::MAX_UBAH_JADWAL }} kali</b> ganti sesi.</li>
        <li>Pembayaran bisa melalui <b>QRIS</b> di halaman Riwayat atau <b>Cash / Tunai</b> langsung di bengkel.</li>
      </ul>
    </div>
  </div>
  <form class="card" id="form" method="POST" action="{{ route('reservasi.store') }}" novalidate>
    @csrf
    <h2>Buat reservasi</h2>
    <p class="note" style="margin:.4rem 0 0">Atas nama <b>{{ auth()->user()->name }}</b> · {{ auth()->user()->phone }}</p>
    <div class="grid2">
      <div>
        <label for="jenis">Jenis kendaraan</label>
        <input id="jenis" type="text" value="Motor" readonly>
        <input type="hidden" name="jenis" value="motor">
      </div>
      <div>
        <label for="plat">Plat nomor</label>
        <input id="plat" name="plat" value="{{ old('plat') }}" placeholder="L 1234 AB" maxlength="12">
      </div>
    </div>

    <label id="lbl-kat">Kategori layanan</label>
    <div class="kat-pick" id="katPick" role="group" aria-labelledby="lbl-kat">
      <button type="button" class="slot" data-kat="umum" aria-pressed="{{ $selectedKategori === 'umum' ? 'true' : 'false' }}">
        <b>Layanan Umum</b>
        <small>Perawatan harian &amp; paket</small>
      </button>
      <button type="button" class="slot" data-kat="spesial" aria-pressed="{{ $selectedKategori === 'spesial' ? 'true' : 'false' }}">
        <b>Layanan Khusus</b>
        <small>Bore up, tune up, CVT, ECU</small>
      </button>
    </div>

    <label for="layanan">Pilih layanan</label>
    <select id="layanan" name="service_id" data-selected="{{ $selectedServiceId }}">
      @foreach($services->filter(fn ($s) => ($s->kategori === 'spesial' ? 'spesial' : 'umum') === $selectedKategori) as $s)
        <option value="{{ $s->id }}" @selected($selectedServiceId == $s->id)>{{ $s->nama }} – Rp{{ number_format($s->harga, 0, ',', '.') }}</option>
      @endforeach
    </select>

    <label for="tgl">Tanggal</label>
    <input id="tgl" name="tanggal" type="date" min="{{ today()->toDateString() }}" value="{{ old('tanggal', today()->toDateString()) }}">
    <label id="lbl-slot">Jam</label>
    <div class="slots" id="slots" role="group" aria-labelledby="lbl-slot" data-url="{{ route('reservasi.slots') }}" data-jam="{{ old('jam') }}"></div>
    <input type="hidden" name="jam" id="jam" value="{{ old('jam') }}">
    <label for="keluhan">Keluhan (opsional)</label>
    <textarea id="keluhan" name="keluhan" maxlength="500" placeholder="Contoh: mesin kasar saat dingin">{{ old('keluhan') }}</textarea>
    @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
    <button class="btn" type="submit">Kirim reservasi</button>
  </form>
</div>
@endsection

@push('scripts')
<script>
  (function () {
    const allServices = @json($servicesJson);
    const pick = document.getElementById('katPick');
    const select = document.getElementById('layanan');
    if (!pick || !select) return;

    const renderOptions = (kat, keepId) => {
      const list = allServices.filter((s) => s.kategori === kat);
      select.innerHTML = '';
      if (list.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'Belum ada layanan di kategori ini';
        select.appendChild(opt);
        return;
      }
      list.forEach((s) => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = s.label;
        if (String(s.id) === String(keepId)) opt.selected = true;
        select.appendChild(opt);
      });
    };

    pick.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-kat]');
      if (!btn) return;
      const kat = btn.dataset.kat;
      pick.querySelectorAll('[data-kat]').forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
      renderOptions(kat, '');
    });
  })();
</script>
<script src="{{ asset('js/reservasi.js') }}"></script>
@endpush
