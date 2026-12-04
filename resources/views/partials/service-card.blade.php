@php
  $fitur = $s->fiturList();
  $cocok = $s->cocokList();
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
            @if($u->foto)
              <a class="rv-mini-photo" href="{{ asset($u->foto) }}" target="_blank" rel="noopener noreferrer">
                <img src="{{ asset($u->foto) }}" alt="Foto bukti servis {{ $s->nama }}" loading="lazy">
              </a>
            @endif
            @if($u->balasan_admin)
              <div class="rv-reply" style="margin-top:.5rem">
                <div class="rv-reply-head"><b>Balasan Admin</b></div>
                <p>{{ $u->balasan_admin }}</p>
              </div>
            @endif
            <footer>{{ $u->namaPublik() }} · {{ $u->created_at->translatedFormat('j M Y') }}</footer>
          </blockquote>
        @endforeach
      </div>
    @endif
  </div>
  @endif
</{{ $tag }}>
