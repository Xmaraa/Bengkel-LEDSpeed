@extends('layouts.app')
@section('title', 'Layanan')
@section('main_class', 'wide')
@section('body_class', 'nav-bottom')
@section('content')
<section class="ly-head">
  <div class="wrap">
    <a class="ly-back" href="{{ route('home') }}">&larr; Kembali</a>
    <p class="ly-kicker">LED Speed #9thGarage</p>
    <h1>Daftar <mark>Layanan</mark></h1>
    <p class="lead">Pilih perawatan yang sesuai kebutuhan motor Anda. Lihat cakupan pekerjaan, estimasi, dan harga sebelum booking.</p>
  </div>
</section>

<section class="ly-body">
  <div class="wrap ly-list">
    @forelse($layanan as $s)
      @php
        $fitur = $s->fiturList(); $cocok = $s->cocokList();
        $ulas = $ulasan[$s->id] ?? collect();
        $ada = $fitur || $cocok || $s->estimasi || $s->rekomendasi_km || $ulas->isNotEmpty();
        $tag = $ada ? 'details' : 'div';
        $rowTag = $ada ? 'summary' : 'div';
      @endphp
      <{{ $tag }} class="ly-card {{ $s->populer ? 'pop' : '' }}">
        <{{ $rowTag }} class="ly-row">
          <div class="ly-main">
            @if($s->badge)<span class="ly-badge">{{ $s->badge }}</span>@endif
            <h3>{{ $s->nama }}</h3>
            @if($s->deskripsi)<p class="ly-desc">{{ $s->deskripsi }}</p>@endif
            @if($s->jumlahUlasan() > 0)
              <p class="ly-rate">@include('partials.stars', ['rating' => $s->ratingRata()]) <b>{{ number_format($s->ratingRata(), 1, ',', '') }}</b> <span>({{ $s->jumlahUlasan() }} ulasan)</span></p>
            @endif
            <a class="btn link ly-book" href="{{ route('reservasi.create', ['service' => $s->id]) }}">Booking servis</a>
          </div>
          <div class="ly-side">
            <span class="ly-pricetag">Rp {{ number_format($s->harga, 0, ',', '.') }}</span>
            <small>Est. Harga</small>
            @if($ada)<span class="ly-tog"><span class="t-open">Detail</span><span class="t-close">Tutup</span></span>@endif
          </div>
        </{{ $rowTag }}>
        @if($ada)
        <div class="ly-more">
          @if($fitur)
            <h4>Cakupan pekerjaan</h4>
            <ul>@foreach($fitur as $f)<li>{{ $f }}</li>@endforeach</ul>
          @endif
          @if($s->estimasi || $s->rekomendasi_km)
            <h4>Estimasi</h4>
            <dl>
              @if($s->estimasi)<div><dt>Perkiraan waktu</dt><dd>{{ $s->estimasi }}</dd></div>@endif
              @if($s->rekomendasi_km)<div><dt>Rekomendasi KM</dt><dd>{{ $s->rekomendasi_km }}</dd></div>@endif
            </dl>
          @endif
          @if($cocok)
            <h4>Cocok untuk</h4>
            <ul>@foreach($cocok as $c)<li>{{ $c }}</li>@endforeach</ul>
          @endif
          @if($ulas->isNotEmpty())
            <h4>Kata pelanggan</h4>
            <div class="ly-reviews">
              @foreach($ulas as $u)
                <blockquote>
                  @include('partials.stars', ['rating' => $u->rating])
                  @if($u->komentar)<p>{{ $u->komentar }}</p>@endif
                  <footer>{{ $u->namaPublik() }} · {{ $u->created_at->translatedFormat('j M Y') }}</footer>
                </blockquote>
              @endforeach
            </div>
          @endif
        </div>
        @endif
      </{{ $tag }}>
    @empty
      <p class="empty">Belum ada layanan.</p>
    @endforelse
  </div>
</section>

<section class="h-cta">
  <div class="wrap">
    <h2 class="h-title"><mark>Booking Sekarang</mark></h2>
    <p>Amankan jam servis motor Anda. Kuota {{ \App\Models\Reservation::KUOTA }} motor per jam agar pengerjaan tidak terburu-buru.</p>
    <a class="btn link light" href="{{ route('reservasi.create') }}">Buat reservasi</a>
  </div>
</section>
@endsection