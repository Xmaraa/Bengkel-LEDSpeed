@extends('layouts.app')
@section('title', 'Layanan')
@section('main_class', 'wide')
@section('content')
@php
  $heroVideo = file_exists(public_path('assets/hero.mp4'));
  $heroImg = collect(['hero.jpg', 'hero.jpeg', 'hero.webp', 'hero.png'])->first(fn ($f) => file_exists(public_path('assets/'.$f)));
@endphp
<section class="ly-head ly-hero">
  @if($heroImg || $heroVideo)
  <div class="h-media" aria-hidden="true">
    @if($heroImg)<img src="{{ asset('assets/'.$heroImg) }}" alt="">@endif
    @if($heroVideo)<video autoplay muted loop playsinline @if($heroImg) poster="{{ asset('assets/'.$heroImg) }}" @endif><source src="{{ asset('assets/hero.mp4') }}" type="video/mp4"></video>@endif
  </div>
  @endif
  <div class="wrap">
    <p class="eyebrow">LED Speed #9thGarage</p>
    <h1>Daftar <span>Layanan</span></h1>
    <p class="lead">Pilih perawatan harian atau upgrade performa motor Anda. Cek cakupan pekerjaan, estimasi waktu, dan harga transparan sebelum booking.</p>
  </div>
</section>

<section class="ly-body">
  <div class="wrap ly-wrap">
    {{-- Tab filter cepat --}}
    <div class="ly-tabs" role="tablist" aria-label="Kategori layanan">
      <button type="button" class="ly-tab" data-ly-tab="semua" aria-selected="true">
        Semua ({{ $layananUmum->count() + $layananSpesial->count() }})
      </button>
      <button type="button" class="ly-tab" data-ly-tab="umum" aria-selected="false">
        Layanan Umum ({{ $layananUmum->count() }})
      </button>
      <button type="button" class="ly-tab" data-ly-tab="spesial" aria-selected="false">
        Layanan Spesial ({{ $layananSpesial->count() }})
      </button>
    </div>

    {{-- BAGIAN 1: LAYANAN UMUM --}}
    <div class="ly-sec" id="umum" data-ly-sec="umum">
      <header class="ly-sec-head">
        <span class="ly-sec-no">01 · Perawatan Harian</span>
        <h2>Layanan Umum</h2>
        <p>Paket servis rutin, ganti oli, kampas rem, dan perawatan berkala agar motor selalu prima untuk pemakaian sehari-hari.</p>
      </header>
      <div class="ly-list">
        @forelse($layananUmum as $s)
          @include('partials.service-card', ['s' => $s, 'ulasan' => $ulasan])
        @empty
          <p class="empty">Belum ada layanan umum.</p>
        @endforelse
      </div>
    </div>

    {{-- BAGIAN 2: LAYANAN SPESIAL --}}
    <div class="ly-sec special" id="spesial" data-ly-sec="spesial">
      <header class="ly-sec-head">
        <span class="ly-sec-no">02 · Upgrade &amp; Performa</span>
        <h2>Layanan Spesial</h2>
        <p>Pengerjaan khusus peningkatan tenaga dan karakter mesin — mulai dari Tune Up performa, Upgrade CVT, Porting &amp; Polish, Remap ECU, hingga Bore Up harian &amp; touring.</p>
      </header>
      <div class="ly-list">
        @forelse($layananSpesial as $s)
          @include('partials.service-card', ['s' => $s, 'ulasan' => $ulasan])
        @empty
          <p class="empty">Belum ada layanan spesial.</p>
        @endforelse
      </div>
    </div>
  </div>
</section>

<section class="h-cta">
  <div class="wrap">
    <h2>Booking Sekarang</h2>
    <p>Amankan jam servis motor Anda. Kuota {{ \App\Models\Reservation::KUOTA }} motor per jam agar pengerjaan tetap teliti dan tanpa antre lama.</p>
    <a class="btn link light" href="{{ route('reservasi.create') }}">Buat reservasi</a>
  </div>
</section>
@endsection

@push('scripts')
<script>
  (function () {
    const tabs = document.querySelectorAll('[data-ly-tab]');
    const secs = document.querySelectorAll('[data-ly-sec]');
    const setTab = (val) => {
      tabs.forEach((t) => t.setAttribute('aria-selected', t.dataset.lyTab === val ? 'true' : 'false'));
      secs.forEach((s) => { s.hidden = val !== 'semua' && s.dataset.lySec !== val; });
    };
    tabs.forEach((t) => t.addEventListener('click', () => setTab(t.dataset.lyTab)));
    const h = location.hash.replace('#', '');
    if (h === 'umum' || h === 'spesial') setTab(h);

    const openModal = (id) => {
      const dlg = document.getElementById(id);
      if (dlg && typeof dlg.showModal === 'function') dlg.showModal();
    };

    document.addEventListener('click', (e) => {
      const closeBtn = e.target.closest('[data-ly-close]');
      if (closeBtn) {
        const dlg = closeBtn.closest('dialog');
        if (dlg) dlg.close();
        return;
      }

      if (e.target.tagName === 'DIALOG' && e.target.classList.contains('ly-modal')) {
        const rect = e.target.getBoundingClientRect();
        const inside = rect.top <= e.clientY && e.clientY <= rect.bottom && rect.left <= e.clientX && e.clientX <= rect.right;
        if (!inside) e.target.close();
        return;
      }

      if (e.target.closest('a, button')) return;
      const card = e.target.closest('[data-ly-modal]');
      if (card) openModal(card.dataset.lyModal);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      const card = e.target.closest('[data-ly-modal]');
      if (!card || e.target.closest('a, button')) return;
      e.preventDefault();
      openModal(card.dataset.lyModal);
    });
  })();
</script>
@endpush
