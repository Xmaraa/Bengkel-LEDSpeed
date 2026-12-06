@extends('layouts.app')
@section('title', 'Produk & Harga')
@section('main_class', 'wide')
@section('content')
@php
  $whatsapp = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
  if (str_starts_with($whatsapp, '0')) {
    $whatsapp = '62'.substr($whatsapp, 1);
  }
  $kat = \App\Models\Product::KATEGORI;
  $cur = $produk->currentPage(); $last = $produk->lastPage();
@endphp

<section class="ly-head ly-hero">
  @include('partials.hero-media')
  <div class="wrap">
    <p class="eyebrow">LED Speed #9thGarage</p>
    <h1>Daftar <span>Produk</span></h1>
    <p class="lead">Ban, oli, dan sparepart untuk motor Anda. Cek spesifikasi dan harga transparan sebelum datang ke bengkel.</p>
  </div>
</section>

<section class="pr-body">
  <div class="wrap">
    <form class="pr-search" method="GET" action="{{ route('produk') }}">
      @if($kategori)<input type="hidden" name="kategori" value="{{ $kategori }}">@endif
      <input type="search" name="q" value="{{ $q }}" placeholder="Cari merek, nama, atau ukuran (mis. 80/90-14)" aria-label="Cari produk">
      <button class="btn sm" type="submit">Cari</button>
    </form>

    <div class="pr-chips" role="group" aria-label="Kategori">
      <a href="{{ route('produk', array_filter(['q' => $q])) }}" @if(!$kategori) aria-current="true" @endif>Semua</a>
      @foreach($kat as $key => $label)
        <a href="{{ route('produk', array_filter(['kategori' => $key, 'q' => $q])) }}" @if($kategori === $key) aria-current="true" @endif>{{ $label }}</a>
      @endforeach
    </div>

    @if($produk->count())
      <div class="pr-grid">
        @foreach($produk as $p)
          @include('partials.product-card', ['p' => $p])
        @endforeach
      </div>

      @if($last > 1)
      <nav class="pg" aria-label="Halaman produk">
        @if($cur > 1)<a href="{{ $produk->url($cur - 1) }}" aria-label="Sebelumnya">&larr;</a>@endif
        @foreach(range(max(1, $cur - 2), min($last, $cur + 2)) as $n)
          <a href="{{ $produk->url($n) }}" @if($n === $cur) aria-current="page" @endif>{{ $n }}</a>
        @endforeach
        @if($produk->hasMorePages())<a href="{{ $produk->nextPageUrl() }}" aria-label="Berikutnya">&rarr;</a>@endif
      </nav>
      @endif
    @else
      <p class="empty">Tidak ada produk yang cocok.</p>
    @endif

    <div class="pr-info-grid">
      <section class="pr-panel" aria-labelledby="kt">
        <h2 id="kt">Kategori Produk</h2>
        <ul class="pr-cats">
          <li><a href="{{ route('produk', array_filter(['q' => $q])) }}" @if(!$kategori) aria-current="true" @endif><span>Semua</span><small>{{ $hitung->sum() }}</small></a></li>
          @foreach($kat as $key => $label)
            <li><a href="{{ route('produk', array_filter(['kategori' => $key, 'q' => $q])) }}" @if($kategori === $key) aria-current="true" @endif><span>{{ $label }}</span><small>{{ $hitung[$key] ?? 0 }}</small></a></li>
          @endforeach
        </ul>
      </section>

      <section class="pr-panel" aria-labelledby="mk">
        <h2 id="mk">Mengapa Produk Kami?</h2>
        <ul class="pr-why">
          <li><span class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.4 11.6l-9-9A2 2 0 0011 2H4a2 2 0 00-2 2v7c0 .5.2 1 .6 1.4l9 9a2 2 0 002.8 0l7-7a2 2 0 000-2.8zM6.5 8a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/></svg></span><div><b>Harga transparan</b><span>Harga tampil di muka. Harga akhir tetap dikonfirmasi di bengkel.</span></div></li>
          <li><span class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z"/></svg></span><div><b>Bisa dipasang langsung</b><span>Reservasi servis, lalu produk dipasang saat motor Anda dikerjakan.</span></div></li>
          <li><span class="ic"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23 12l-2.44-2.79.34-3.69-3.61-.82-1.89-3.2L12 2.96 8.6 1.5 6.71 4.69 3.1 5.5l.34 3.7L1 12l2.44 2.79-.34 3.7 3.61.82L8.6 22.5l3.4-1.47 3.4 1.46 1.89-3.19 3.61-.82-.34-3.69L23 12zm-12.91 4.72l-3.8-3.81 1.48-1.48 2.32 2.33 5.85-5.87 1.48 1.48-7.33 7.35z"/></svg></span><div><b>Khusus motor</b><span>Pilihan produk untuk kebutuhan motor Anda.</span></div></li>
        </ul>
      </section>

      <section class="pr-panel pr-order" aria-labelledby="od">
        <h2 id="od">Mau Order Produk?</h2>
        <p>Hubungi kami via WhatsApp untuk ketersediaan dan pemesanan.</p>
        <div class="acts">
          <a class="btn link" href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Halo LED Speed, saya mau tanya ketersediaan produk.') }}" target="_blank" rel="noopener noreferrer">Order via WA</a>
          <a class="btn link ghost" href="{{ route('reservasi.create') }}">Reservasi pemasangan</a>
        </div>
      </section>
    </div>
    <p class="note" style="margin-top:1.2rem">Harga dapat berubah sewaktu-waktu mengikuti ketersediaan stok. Konfirmasi harga akhir dilakukan di bengkel sebelum pemasangan.</p>
  </div>
</section>
@endsection
