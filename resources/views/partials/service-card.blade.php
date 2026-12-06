@php
  $fitur = $s->fiturList();
  $cocok = $s->cocokList();
  $ulas = $ulasan[$s->id] ?? collect();
  $isSpesial = ($s->kategori ?? 'umum') === 'spesial';
  $waNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
  if (str_starts_with($waNumber, '0')) {
    $waNumber = '62'.substr($waNumber, 1);
  }
  $waText = 'Halo CS LED Speed, saya ingin konsultasi layanan khusus: '.$s->nama.'.';
  $waConsultUrl = 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waText);
@endphp

<article
  class="ly-card {{ $s->populer ? 'pop' : '' }}"
  data-ly-modal="ly-modal-{{ $s->id }}"
  tabindex="0"
  role="button"
  aria-haspopup="dialog"
  aria-label="Lihat detail {{ $s->nama }}"
>
  <div class="ly-row">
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
      <span class="ly-hint">Klik untuk detail</span>
    </div>
  </div>
</article>

<dialog
  class="pk-modal ly-modal {{ $s->populer || $isSpesial ? 'pop' : '' }}"
  id="ly-modal-{{ $s->id }}"
  aria-labelledby="ly-modal-title-{{ $s->id }}"
>
  <div class="pk-modal-in">
    <div class="pk-modal-head">
      <div class="pk-modal-badges">
        <span class="pk-badge">{{ $isSpesial ? 'Layanan Spesial' : 'Layanan Umum' }}</span>
        @if($s->badge)<span class="ly-modal-tag">{{ $s->badge }}</span>@endif
      </div>
      <button class="pk-close" type="button" data-ly-close aria-label="Tutup detail">&times;</button>
    </div>

    <h3 id="ly-modal-title-{{ $s->id }}">{{ $s->nama }}</h3>
    <strong class="pk-modal-price">Rp{{ number_format($s->harga, 0, ',', '.') }}</strong>

    @if($s->jumlahUlasan() > 0)
      <p class="ly-rate" style="margin:0 0 .8rem">
        @include('partials.stars', ['rating' => $s->ratingRata()])
        <b>{{ number_format($s->ratingRata(), 1, ',', '') }}</b>
        <span>({{ $s->jumlahUlasan() }} ulasan)</span>
      </p>
    @endif

    @if($s->deskripsi)
      <p class="pk-modal-desc">{{ $s->deskripsi }}</p>
    @else
      <p class="pk-modal-desc">
        {{ $isSpesial
          ? 'Pengerjaan performa khusus dengan pengecekan teliti. Spesifikasi komponen dan biaya final dikonfirmasi bersama mekanik sesuai kondisi motor Anda.'
          : 'Layanan perawatan standar bengkel LED Speed #9thGarage dengan harga transparan dan pengerjaan terjadwal tanpa antre lama.' }}
      </p>
    @endif

    @if($s->estimasi || $s->rekomendasi_km)
      <div class="pk-meta">
        @if($s->estimasi)<div><span>Perkiraan waktu</span><b>{{ $s->estimasi }}</b></div>@endif
        @if($s->rekomendasi_km)<div><span>Rekomendasi KM</span><b>{{ $s->rekomendasi_km }}</b></div>@endif
      </div>
    @endif

    @if($fitur)
      <h4 class="pk-modal-sub">Cakupan pekerjaan</h4>
      <ul class="pk-list">@foreach($fitur as $f)<li>{{ $f }}</li>@endforeach</ul>
    @endif

    @if($cocok)
      <h4 class="pk-modal-sub">Cocok untuk</h4>
      <ul class="pk-list">@foreach($cocok as $c)<li>{{ $c }}</li>@endforeach</ul>
    @endif

    @if($ulas->isNotEmpty())
      <h4 class="pk-modal-sub">Kata pelanggan</h4>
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

    <div class="pk-modal-acts">
      <a class="btn link" href="{{ route('reservasi.create', ['service' => $s->id]) }}">Booking layanan ini</a>
      @if($isSpesial)
        <a class="btn link ly-wa-btn" href="{{ $waConsultUrl }}" target="_blank" rel="noopener noreferrer">Konsultasi WA</a>
      @endif
      <button class="btn ghost" type="button" data-ly-close>Tutup</button>
    </div>
  </div>
</dialog>
