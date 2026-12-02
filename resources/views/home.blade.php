@extends('layouts.app')
@section('title', 'Beranda')
@section('main_class', 'wide')
@section('content')
@php
  // Semua merek aktif; logo dibaca dari public/assets/brands/{nama-merek}.png|svg|webp|jpg
  $brands = ($brands ?? null) ?: $produk->flatMap(fn ($c) => $c->pluck('merek'))->unique()->values();
  $logoFor = function ($b) {
    $slug = \Illuminate\Support\Str::slug($b);
    foreach (['svg', 'png', 'webp', 'jpg', 'jpeg'] as $ext) {
      if (file_exists(public_path("assets/brands/{$slug}.{$ext}"))) return asset("assets/brands/{$slug}.{$ext}");
    }
    return null;
  };
  $brandItems = collect($brands)->map(fn ($b) => ['nama' => $b, 'logo' => $logoFor($b)])->values();
  $rep = max(1, (int) ceil(8 / max(1, $brandItems->count())));
  $keluhan = [
    ['Rem kurang pakem', 'Tuas atau pedal terasa dalam, rem berdecit, atau jarak pengereman jadi lebih panjang.', 'Servis rem', 'reservasi.create'],
    ['Oli sudah lama', 'Mesin terasa lebih kasar dan panas karena oli sudah melewati jadwal penggantian.', 'Ganti oli', 'reservasi.create'],
    ['Mesin kurang halus', 'Tarikan tersendat, putaran tidak stabil, atau tenaga terasa berkurang.', 'Tune up', 'reservasi.create'],
    ['Setir bergetar', 'Setir atau bodi bergetar saat melaju, umumnya berkaitan dengan roda.', 'Spooring & balancing', 'reservasi.create'],
    ['Ban sudah aus', 'Kembang ban menipis sehingga cengkeraman berkurang, terutama saat hujan.', 'Ganti ban', 'reservasi.create'],
    ['Tarikan berat', 'Motor terasa berat dan kurang responsif, terutama saat tanjakan atau berboncengan.', 'Servis berkala', 'reservasi.create'],
  ];
@endphp

{{-- HERO --}}
@php
  $heroVideo = file_exists(public_path('assets/hero.mp4'));
  $heroImg = collect(['hero.jpg', 'hero.jpeg', 'hero.webp', 'hero.png'])->first(fn ($f) => file_exists(public_path('assets/'.$f)));
@endphp
<section class="h-hero">
  @if($heroImg || $heroVideo)
  <div class="h-media" aria-hidden="true">
    @if($heroImg)<img src="{{ asset('assets/'.$heroImg) }}" alt="">@endif
    @if($heroVideo)<video autoplay muted loop playsinline @if($heroImg) poster="{{ asset('assets/'.$heroImg) }}" @endif><source src="{{ asset('assets/hero.mp4') }}" type="video/mp4"></video>@endif
  </div>
  @endif
  <div class="wrap h-hero-in">
    <div>
      <p class="eyebrow">LED Speed #9thGarage</p>
      <h1>Servis cepat.<br>Harga jelas.<br><span>Tanpa antre lama.</span></h1>
      <p class="lead">Pilih jam servis lewat reservasi online, cek harga ban, oli, dan sparepart lewat ikon keranjang di pojok kanan atas, lalu pantau status pengerjaan dari akun Anda.</p>
      <div class="cta">
        <a class="btn link" href="{{ route('reservasi.create') }}">Reservasi sekarang</a>
        <a class="btn link ghost-dark" href="#layanan">Lihat layanan</a>
      </div>
    </div>
    <aside class="h-panel" aria-label="Jam operasional">
      <p class="eyebrow">Jam operasional</p>
      <p class="h-big">08.00–16.00</p>
      <p>Senin–Sabtu WIB &middot; Minggu tutup</p>
      <hr>
      <p class="h-big sm">2 motor / jam</p>
      <p>Kuota slot dijaga agar pengerjaan tidak terburu-buru.</p>
    </aside>
  </div>
</section>

{{-- TRUST STRIP --}}
<section class="h-trust" aria-label="Keunggulan">
  <ul class="wrap">
    <li><b>Harga transparan</b><span>Daftar harga tampil sebelum Anda datang</span></li>
    <li><b>Slot terjadwal</b><span>Pilih tanggal &amp; jam yang masih tersedia</span></li>
    <li><b>Status real-time</b><span>Menunggu, Dikerjakan, Selesai</span></li>
    <li><b>Bayar online</b><span>Lanjutkan pembayaran dari halaman Riwayat</span></li>
  </ul>
</section>

{{-- MEREK (berjalan tanpa putus) --}}
@if($brandItems->count())
<section class="h-brands" aria-label="Merek produk">
  <p class="eyebrow">Merek yang tersedia</p>
  <div class="marquee-wrap">
    <div class="marquee" style="--n: {{ $brandItems->count() * $rep }}">
      @foreach([false, true] as $dup)
      <ul @if($dup) aria-hidden="true" @endif>
        @for($r = 0; $r < $rep; $r++)
          @foreach($brandItems as $it)
            @php $copy = $dup || $r > 0; @endphp
            <li class="{{ $it['logo'] ? 'has-img' : '' }} {{ $copy ? 'dup' : '' }}" title="{{ $it['nama'] }}">
              @if($it['logo'])<img src="{{ $it['logo'] }}" alt="{{ $copy ? '' : $it['nama'] }}" height="40">@else{{ $it['nama'] }}@endif
            </li>
          @endforeach
        @endfor
      </ul>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- PAKET SERVIS --}}
<section class="h-sec tint" id="layanan">
  <div class="wrap">
    <p class="eyebrow">Layanan &amp; servis</p>
    <h2>Paket servis pilihan</h2>
    <p class="sub">Tarif jasa ditampilkan di muka. Harga final tetap dikonfirmasi di bengkel.</p>
    <div class="cards">
      @forelse($services as $s)
        <article class="card pcard svc">
          <span class="chip-tag">Servis</span>
          <h3>{{ $s->nama }}</h3>
          <p class="price">Rp{{ number_format($s->harga, 0, ',', '.') }}</p>
          <a class="btn link sm" href="{{ route('reservasi.create') }}">Booking</a>
        </article>
      @empty
        <p class="empty">Belum ada layanan.</p>
      @endforelse
    </div>
  </div>
</section>

{{-- KELUHAN UMUM --}}
<section class="h-sec band">
  <div class="wrap">
    <p class="eyebrow tagbox">Keluhan umum</p>
    <h2 class="h-title">Kami punya <mark>solusinya</mark></h2>
    <p class="sub">Masalah yang umum pada motor, yang kami tangani setiap hari.</p>
    <div class="h-issues">
      @foreach($keluhan as $i => [$judul, $desc, $tag, $rute])
        <a class="h-issue" href="{{ route($rute) }}">
          <span class="no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
          <h3><span class="lbl">{{ $judul }}</span></h3>
          <p class="desc">{{ $desc }}</p>
          <span class="more"><b>{{ $tag }}</b> &rarr;</span>
        </a>
      @endforeach
    </div>
  </div>
</section>

{{-- CARA BOOKING --}}
<section class="h-sec alt">
  <div class="wrap">
    <p class="eyebrow">Cara kerja</p>
    <h2>Dari booking sampai selesai</h2>
    <ol class="h-steps">
      <li><b>Daftar / masuk</b><span>Gunakan email atau akun Google.</span></li>
      <li><b>Pilih layanan &amp; jam</b><span>Hanya slot yang masih tersedia yang bisa dipilih.</span></li>
      <li><b>Datang sesuai jadwal</b><span>Tunjukkan kode reservasi Anda.</span></li>
      <li><b>Pantau &amp; bayar</b><span>Lihat status dan bayar dari halaman Riwayat.</span></li>
    </ol>
  </div>
</section>

{{-- FAQ --}}
<section class="h-sec">
  <div class="wrap h-faq">
    <p class="eyebrow">Pertanyaan umum</p>
    <h2>Yang sering ditanyakan</h2>
    <details><summary>Jam buka bengkel?</summary><p>Senin–Sabtu pukul 08.00–16.00 WIB. Hari Minggu tutup.</p></details>
    <details><summary>Berapa motor yang bisa dilayani per jam?</summary><p>Kuota 2 motor per jam. Jika slot penuh, pilih jam lain pada form reservasi.</p></details>
    <details><summary>Apakah harga di situs sudah final?</summary><p>Harga bersifat contoh dan dapat berubah. Konfirmasi harga akhir di bengkel.</p></details>
    <details><summary>Bisa membatalkan reservasi?</summary><p>Bisa, lewat halaman Riwayat selama statusnya masih memungkinkan.</p></details>
  </div>
</section>

{{-- CTA --}}
<section class="h-cta">
  <div class="wrap">
    <h2>Jangan tunggu sampai mogok.</h2>
    <p>Amankan jam servis Anda sekarang, gratis tanpa antre.</p>
    <a class="btn link light" href="{{ route('reservasi.create') }}">Reservasi sekarang</a>
  </div>
</section>
@endsection