@extends('layouts.app')
@section('title', 'Beranda')
@section('main_class', 'wide')
@section('content')
@php
  $pakets = $pakets ?? collect();
  $pkIcons = [
    'M22.7 19l-9.1-9.1c.9-2.3.4-5-1.5-6.9-2-2-5-2.4-7.4-1.3L9 6 6 9 1.6 4.7C.4 7.1.9 10.1 2.9 12.1c1.9 1.9 4.6 2.4 6.9 1.5l9.1 9.1c.4.4 1 .4 1.4 0l2.3-2.3c.5-.4.5-1.1.1-1.4z',
    'M3 17v2h6v-2H3zM3 5v2h10V5H3zm10 16v-2h8v-2h-8v-2h-2v6h2zM7 9v2H3v2h4v2h2V9H7zm14 4v-2H11v2h10zm-6-4h2V7h4V5h-4V3h-2v6z',
    'M23 12l-2.44-2.79.34-3.69-3.61-.82-1.89-3.2L12 2.96 8.6 1.5 6.71 4.69 3.1 5.5l.34 3.7L1 12l2.44 2.79-.34 3.7 3.61.82L8.6 22.5l3.4-1.47 3.4 1.46 1.89-3.19 3.61-.82-.34-3.69L23 12zm-12.91 4.72l-3.8-3.81 1.48-1.48 2.32 2.33 5.85-5.87 1.48 1.48-7.33 7.35z',
  ];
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
    ['Rem kurang pakem', 'Tuas rem terasa dalam, kampas berdecit, atau jarak pengereman mulai panjang.', 'Servis rem', 'reservasi.create'],
    ['Oli sudah lewat jadwal', 'Mesin terasa lebih kasar, cepat panas, dan perpindahan gigi mulai keras.', 'Ganti oli', 'reservasi.create'],
    ['Mesin brebet & kurang halus', 'Tarikan tersendat di putaran bawah, langsam tidak stabil, atau tenaga turun.', 'Tune up', 'reservasi.create'],
    ['CVT gredeg & tarikan slip', 'Bodi bergetar saat akselerasi awal di kemacetan atau area CVT berisik.', 'Servis CVT', 'reservasi.create'],
    ['Ban aus atau licin', 'Kembang ban mulai tipis sehingga cengkeraman berkurang terutama saat hujan.', 'Ganti ban', 'produk'],
    ['Tarikan berat saat boncengan', 'Motor terasa ngos-ngosan di tanjakan dan konsumsi bensin jadi lebih boros.', 'Servis berkala', 'reservasi.create'],
  ];
  $waHomeNum = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
  if (str_starts_with($waHomeNum, '0')) $waHomeNum = '62'.substr($waHomeNum, 1);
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
    <div class="h-hero-copy">
      <p class="eyebrow">LED Speed #9thGarage</p>
      <h1>Servis Motor &amp; Sparepart<br><span>Booking Online Tanpa Antre</span></h1>
      <p class="lead">Pilih jam servis lewat reservasi online, cek harga ban, oli, dan sparepart di katalog produk sebelum datang, lalu pantau status pengerjaan dari akun Anda.</p>
      <div class="cta">
        <a class="btn link" href="{{ route('reservasi.create') }}">Reservasi sekarang</a>
        <a class="btn link ghost-dark" href="#layanan">Lihat layanan</a>
        <a class="btn link ghost-dark" href="#produk">Lihat produk</a>
      </div>
    </div>
  </div>
</section>

{{-- TRUST STRIP --}}
<section class="h-trust" aria-label="Keunggulan">
  <ul class="wrap">
    <li><b>Harga jelas di awal</b><span>Estimasi jasa &amp; suku cadang terbuka sebelum datang</span></li>
    <li><b>Kuota 2 motor / jam</b><span>Pengerjaan lebih fokus tanpa menumpuk antrean</span></li>
    <li><b>Pantau status servis</b><span>Update langsung dari Menunggu hingga Selesai</span></li>
    <li><b>QRIS &amp; Tunai di bengkel</b><span>Bayar praktis via QRIS atau langsung di kasir</span></li>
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

{{-- REKOMENDASI BERDASARKAN RATING & POPULARITAS --}}
@if(($rekomendasi ?? collect())->count())
<section class="h-sec" id="rekomendasi">
  <div class="wrap">
    <div class="h-prod-head">
      <div>
        <p class="eyebrow">Rekomendasi pelanggan</p>
        <h2>Layanan terpopuler &amp; rating tertinggi</h2>
        <p class="sub">Dipilih otomatis berdasarkan rating ulasan pelanggan dan jumlah reservasi terbanyak di bengkel.</p>
      </div>
      <a class="btn link ghost h-prod-all" href="{{ route('ulasan') }}">Lihat semua ulasan &rarr;</a>
    </div>

    <div class="rec-grid">
      @foreach($rekomendasi as $idx => $rec)
        @php
          $rata = $rec->ratingRata();
          $jmlUlas = $rec->jumlahUlasan();
          $jmlBook = (int) ($rec->total_booking ?? 0);
          if ($jmlUlas > 0 && $rata >= 4.5 && $idx === 0) {
            $recTag = 'Rating Tertinggi';
          } elseif ($jmlBook > 0) {
            $recTag = 'Paling Populer';
          } elseif ($jmlUlas > 0) {
            $recTag = 'Rating '.$rata.'/5';
          } else {
            $recTag = 'Rekomendasi Garasi';
          }
        @endphp
        <article class="card rec-card {{ $idx === 0 ? 'is-top' : '' }}">
          <div class="rec-top">
            <span class="rec-badge">{{ $recTag }}</span>
            <span class="rec-kat">{{ $rec->kategoriLabel() }}</span>
          </div>
          <h3>{{ $rec->nama }}</h3>
          <div class="rec-stats">
            @if($jmlUlas > 0)
              <span class="rec-rate">
                @include('partials.stars', ['rating' => $rata])
                <b>{{ number_format($rata, 1, ',', '') }}</b>
                <small>({{ $jmlUlas }} ulasan)</small>
              </span>
            @else
              <span class="rec-rate muted">Belum ada ulasan</span>
            @endif
            @if($jmlBook > 0)
              <span class="rec-book">{{ $jmlBook }}× dibooking</span>
            @endif
          </div>
          @if($rec->deskripsi)
            <p class="rec-desc">{{ \Illuminate\Support\Str::limit($rec->deskripsi, 105) }}</p>
          @endif
          <div class="rec-foot">
            <strong class="rec-price">Rp{{ number_format($rec->harga, 0, ',', '.') }}</strong>
            <a class="btn sm link" href="{{ route('reservasi.create', ['service' => $rec->id]) }}">Booking</a>
          </div>
        </article>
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
    <p class="sub">Isi paket dan harga ditampilkan di muka. Harga final tetap dikonfirmasi di bengkel.</p>

    @if($pakets->count())
    <div class="pk-grid">
      @foreach($pakets as $i => $p)
        <article class="pk {{ $p->populer ? 'pop' : '' }}" data-pk-modal="pk-modal-{{ $p->id }}" tabindex="0" role="button" aria-haspopup="dialog" aria-label="Lihat detail {{ $p->nama }}">
          <div class="pk-top">
            @if($p->badge)<span class="pk-badge">{{ $p->badge }}</span>@else<span></span>@endif
            <span class="pk-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $pkIcons[$i % 3] }}"/></svg></span>
          </div>
          <h3>{{ $p->nama }}</h3>
          @if($p->deskripsi)<p class="pk-desc">{{ $p->deskripsi }}</p>@endif
          <ul class="pk-list">@foreach($p->fiturList() as $f)<li>{{ $f }}</li>@endforeach</ul>
          <div class="pk-foot">
            <div class="pk-foot-top">
              <span class="pk-label">Harga</span>
              <span class="pk-hint">Klik untuk detail</span>
            </div>
            <strong class="pk-price">Rp{{ number_format($p->harga, 0, ',', '.') }}</strong>
            <a class="btn link pk-btn" href="{{ route('reservasi.create', ['service' => $p->id]) }}">Booking sekarang</a>
          </div>
        </article>
      @endforeach
    </div>

    @foreach($pakets as $i => $p)
      @php $cocok = $p->cocokList(); @endphp
      <dialog class="pk-modal {{ $p->populer ? 'pop' : '' }}" id="pk-modal-{{ $p->id }}" aria-labelledby="pk-title-{{ $p->id }}">
        <div class="pk-modal-in">
          <div class="pk-modal-head">
            <div class="pk-modal-badges">
              @if($p->badge)<span class="pk-badge">{{ $p->badge }}</span>@endif
              <span class="pk-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $pkIcons[$i % 3] }}"/></svg></span>
            </div>
            <button class="pk-close" type="button" data-pk-close aria-label="Tutup detail">&times;</button>
          </div>

          <h3 id="pk-title-{{ $p->id }}">{{ $p->nama }}</h3>
          <strong class="pk-modal-price">Rp{{ number_format($p->harga, 0, ',', '.') }}</strong>
          @if($p->deskripsi)<p class="pk-modal-desc">{{ $p->deskripsi }}</p>@endif

          @if($p->estimasi || $p->rekomendasi_km)
            <div class="pk-meta">
              @if($p->estimasi)<div><span>Estimasi waktu</span><b>{{ $p->estimasi }}</b></div>@endif
              @if($p->rekomendasi_km)<div><span>Rekomendasi KM</span><b>{{ $p->rekomendasi_km }}</b></div>@endif
            </div>
          @endif

          @if($p->fiturList())
            <h4 class="pk-modal-sub">Cakupan pekerjaan</h4>
            <ul class="pk-list">@foreach($p->fiturList() as $f)<li>{{ $f }}</li>@endforeach</ul>
          @endif

          @if($cocok)
            <h4 class="pk-modal-sub">Cocok untuk</h4>
            <ul class="pk-list">@foreach($cocok as $c)<li>{{ $c }}</li>@endforeach</ul>
          @endif

          <div class="pk-modal-acts">
            <a class="btn link" href="{{ route('reservasi.create', ['service' => $p->id]) }}">Booking paket ini</a>
            <button class="btn ghost" type="button" data-pk-close>Tutup</button>
          </div>
        </div>
      </dialog>
    @endforeach
    @endif

    @if($services->count() || ! $pakets->count())
      @if($pakets->count())<h3 class="h-subhead">Layanan satuan</h3>@endif
      <div class="cards">
        @forelse($services as $s)
          <article class="card pcard svc">
            <span class="chip-tag">{{ $s->kategori === 'spesial' ? 'Layanan Khusus' : 'Servis' }}</span>
            <h3>{{ $s->nama }}</h3>
            <p class="price">Rp{{ number_format($s->harga, 0, ',', '.') }}</p>
            <a class="btn link sm" href="{{ route('reservasi.create', ['service' => $s->id]) }}">Booking</a>
          </article>
        @empty
          <p class="empty">Belum ada layanan.</p>
        @endforelse
      </div>
    @endif
  </div>
</section>

{{-- KATALOG PRODUK --}}
<section class="h-sec" id="produk">
  <div class="wrap">
    <div class="h-prod-head">
      <div>
        <p class="eyebrow">Produk &amp; suku cadang</p>
        <h2>Ban, oli, dan sparepart</h2>
        <p class="sub">Daftar harga produk motor yang tersedia di bengkel. Bisa langsung dipasang saat jadwal servis Anda.</p>
      </div>
      <a class="btn link ghost h-prod-all" href="{{ route('produk') }}">Lihat semua produk &rarr;</a>
    </div>

    <div class="cats">
      @foreach(\App\Models\Product::KATEGORI as $key => $label)
        @php $jml = ($produkCount[$key] ?? ($produk[$key] ?? collect())->count()); @endphp
        <a class="card cat" href="{{ route('produk', ['kategori' => $key]) }}">
          <h3>{{ $label }}</h3>
          <p>{{ $jml ? $jml.' produk tersedia' : 'Segera hadir' }} &rarr;</p>
        </a>
      @endforeach
    </div>

    @php $adaProduk = $produk->flatten()->count() > 0; @endphp
    @if($adaProduk)
      @foreach(\App\Models\Product::KATEGORI as $key => $label)
        @if(isset($produk[$key]) && $produk[$key]->count())
        <div class="sec-head h-subhead">
          <h3>{{ $label }}</h3>
          <a href="{{ route('produk', ['kategori' => $key]) }}">Lihat semua &rarr;</a>
        </div>
        <div class="pr-grid">
          @foreach($produk[$key] as $p)
            @include('partials.product-card', ['p' => $p])
          @endforeach
        </div>
        @endif
      @endforeach
    @else
      <p class="empty" style="margin-top:1.2rem">Belum ada produk yang ditampilkan.</p>
    @endif
  </div>
</section>

{{-- KELUHAN UMUM --}}
<section class="h-sec band">
  <div class="wrap">
    <p class="eyebrow tagbox">Keluhan harian motor</p>
    <h2 class="h-title">Gejala yang paling sering <mark>masuk garasi</mark></h2>
    <p class="sub">Kenali gejala umum pada motor harian sebelum merembet ke komponen lain.</p>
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
    <details><summary>Apakah harga di situs sudah final?</summary><p>Harga yang tertera adalah estimasi standar bengkel. Jika ditemukan komponen tambahan yang perlu diganti saat pengecekan, mekanik akan mengonfirmasi biayanya terlebih dahulu.</p></details>
    <details><summary>Bisa membatalkan reservasi?</summary><p>Bisa, lewat halaman Riwayat selama statusnya masih memungkinkan.</p></details>
  </div>
</section>

{{-- CTA --}}
<section class="h-cta">
  <div class="wrap">
    <h2>Siap servis tanpa antre di garasi?</h2>
    <p>Booking jam kedatangan sekarang atau konsultasi langsung dengan mekanik kami via WhatsApp (0823-3422-6475).</p>
    <div class="cta" style="justify-content:center">
      <a class="btn link light" href="{{ route('reservasi.create') }}">Reservasi sekarang</a>
      <a class="btn link ghost-dark" href="https://wa.me/{{ $waHomeNum }}?text={{ rawurlencode('Halo LED Speed, saya mau tanya jadwal servis motor.') }}" target="_blank" rel="noopener noreferrer">Chat WhatsApp</a>
      <a class="btn link ghost-dark" href="https://maps.app.goo.gl/5xihvaeztJssq1am6" target="_blank" rel="noopener noreferrer">Lokasi Google Maps</a>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
  (function () {
    const openModal = (id) => {
      const dlg = document.getElementById(id);
      if (dlg && typeof dlg.showModal === 'function') dlg.showModal();
    };

    document.addEventListener('click', (e) => {
      const closeBtn = e.target.closest('[data-pk-close]');
      if (closeBtn) {
        const dlg = closeBtn.closest('dialog');
        if (dlg) dlg.close();
        return;
      }

      if (e.target.tagName === 'DIALOG' && e.target.classList.contains('pk-modal')) {
        const rect = e.target.getBoundingClientRect();
        const inside = e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom;
        if (!inside) e.target.close();
        return;
      }

      if (e.target.closest('a, button')) return;
      const card = e.target.closest('[data-pk-modal]');
      if (card) openModal(card.dataset.pkModal);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      const card = document.activeElement?.closest?.('[data-pk-modal]');
      if (!card || document.activeElement.tagName === 'A' || document.activeElement.tagName === 'BUTTON') return;
      e.preventDefault();
      openModal(card.dataset.pkModal);
    });
  })();
</script>
@endpush