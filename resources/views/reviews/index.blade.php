@extends('layouts.app')
@section('title', 'Ulasan Pelanggan')
@section('main_class', 'wide')
@section('content')
@php
  $heroVideo = file_exists(public_path('assets/hero.mp4'));
  $heroImg = collect(['hero.jpg', 'hero.jpeg', 'hero.webp', 'hero.png'])->first(fn ($f) => file_exists(public_path('assets/'.$f)));
  $selesaiJson = $selesaiReservations->map(fn ($r) => [
      'id' => $r->id,
      'rating' => $r->review?->rating ?? 0,
      'komentar' => $r->review?->komentar ?? '',
      'foto' => $r->review?->foto ? asset($r->review->foto) : null,
  ])->keyBy('id');
  $firstResId = old('reservation_id', ($selectedReservasiId && $selesaiReservations->contains('id', $selectedReservasiId)) ? $selectedReservasiId : $selesaiReservations->first()?->id);
  $firstRes = $selesaiReservations->firstWhere('id', (int) $firstResId);
  $initRating = (int) old('rating', $firstRes?->review?->rating ?? 0);
  $initKomentar = old('komentar', $firstRes?->review?->komentar ?? '');
  $initFoto = $firstRes?->review?->foto ? asset($firstRes->review->foto) : null;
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
    <h1>Rating &amp; <span>Ulasan</span></h1>
    <p class="lead">Pengalaman nyata dan foto bukti hasil pengerjaan pelanggan kami. Berikan rating, foto, dan komentar setelah servis selesai.</p>
  </div>
</section>

<section class="rv-page">
  <div class="wrap">
    <div class="rv-top-grid">
      {{-- Ringkasan rating --}}
      <div class="card rv-summary">
        <div class="rv-score-row">
          <div class="rv-score-big">
            <strong>{{ $rata !== null ? number_format($rata, 1, ',', '') : '–' }}</strong>
            <div>@include('partials.stars', ['rating' => $rata ?? 0])</div>
            <small>{{ $total }} ulasan · {{ $denganFoto }} dengan foto</small>
          </div>
          <div class="rv-bars">
            @for($i = 5; $i >= 1; $i--)
              @php $pct = $total > 0 ? round(($distribusi[$i] / $total) * 100) : 0; @endphp
              <a class="rv-bar-row" href="{{ route('ulasan', array_filter(['bintang' => $i, 'layanan' => $serviceId, 'foto' => $hanyaFoto ? 1 : null])) }}">
                <span>{{ $i }} ★</span>
                <div class="rv-bar-track"><i style="width:{{ $pct }}%"></i></div>
                <small>{{ $distribusi[$i] }}</small>
              </a>
            @endfor
          </div>
        </div>
      </div>

      {{-- Form tulis ulasan --}}
      <div class="card rv-write" id="tulis-ulasan" style="scroll-margin-top:84px">
        @guest
          <h3>Sudah pernah servis di sini?</h3>
          <p class="note" style="margin:.4rem 0 1rem">Masuk ke akun Anda untuk menulis ulasan, memberi rating bintang, dan mengunggah foto bukti hasil servis.</p>
          <a class="btn link" href="{{ route('login') }}">Masuk untuk menulis ulasan</a>
        @elseif(auth()->user()->canAccessAdminPanel())
          <h3>{{ auth()->user()->isOwner() ? 'Mode Owner' : 'Mode Admin' }}</h3>
          <p class="note" style="margin:.4rem 0 1rem">
            {{ auth()->user()->isOwner()
              ? 'Anda login sebagai Owner (hanya lihat). Pantau seluruh ulasan pelanggan melalui Panel Ulasan.'
              : 'Anda login sebagai admin. Kelola visibilitas dan balas komentar pelanggan dari panel Admin Ulasan.' }}
          </p>
          <a class="btn link" href="{{ route('admin.ulasan') }}">{{ auth()->user()->isOwner() ? 'Lihat Panel Ulasan' : 'Buka Panel Balas Ulasan' }}</a>
        @elseif($selesaiReservations->isEmpty())
          <h3>Tulis ulasan Anda</h3>
          <p class="note" style="margin:.4rem 0 1rem">Ulasan dapat dikirim setelah Anda memiliki reservasi servis berstatus <b>Selesai</b>.</p>
          <a class="btn link" href="{{ route('reservasi.create') }}">Buat reservasi sekarang</a>
        @else
          <h3>Tulis / ubah ulasan</h3>
          <form method="POST" action="{{ route('ulasan.kirim') }}" enctype="multipart/form-data">
            @csrf
            <label for="rv-res-select">Pilih reservasi selesai</label>
            <select id="rv-res-select" name="reservation_id" required>
              @foreach($selesaiReservations as $res)
                <option value="{{ $res->id }}" @selected((int) $firstResId === $res->id)>
                  {{ $res->service->nama }} · {{ $res->tanggal->translatedFormat('j M Y') }} ({{ $res->kode }}){{ $res->review ? ' ✓ Sudah diulas' : '' }}
                </option>
              @endforeach
            </select>
            @error('reservation_id')<p class="err">{{ $message }}</p>@enderror

            <label>Rating</label>
            <fieldset class="rate" id="rv-rate-set">
              <legend>Rating</legend>
              @for($i = 5; $i >= 1; $i--)
                <input type="radio" id="pg-rt-{{ $i }}" name="rating" value="{{ $i }}" @checked($initRating === $i)>
                <label for="pg-rt-{{ $i }}" title="{{ $i }} bintang"><span class="sr">{{ $i }} bintang</span>★</label>
              @endfor
            </fieldset>
            @error('rating')<p class="err">{{ $message }}</p>@enderror

            <label for="pg-komentar">Komentar</label>
            <textarea id="pg-komentar" name="komentar" maxlength="500" placeholder="Ceritakan pengalaman servis, hasil pengerjaan, atau pelayanan mekanik">{{ $initKomentar }}</textarea>
            @error('komentar')<p class="err">{{ $message }}</p>@enderror

            <label for="pg-foto">Foto bukti (opsional, JPG/PNG/WebP maks 2 MB)</label>
            <div id="pg-foto-wrap" class="rv-foto-preview" @if(! $initFoto) hidden @endif>
              <img id="pg-foto-img" src="{{ $initFoto ?? '' }}" alt="Preview foto bukti">
              <label id="pg-hapus-wrap" class="rv-chk" @if(! $initFoto) hidden @endif>
                <input type="checkbox" name="hapus_foto" value="1" style="width:auto"> Hapus foto lama
              </label>
            </div>
            <input id="pg-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
            @error('foto')<p class="err">{{ $message }}</p>@enderror

            <button class="btn" type="submit">Simpan ulasan</button>
          </form>
        @endguest
      </div>
    </div>

    {{-- Filter daftar ulasan --}}
    <div class="rv-filter-bar">
      <div class="chips" role="group" aria-label="Filter ulasan">
        <a href="{{ route('ulasan', array_filter(['layanan' => $serviceId])) }}" @if(! $bintang && ! $hanyaFoto) aria-current="true" @endif>Semua ({{ $total }})</a>
        <a href="{{ route('ulasan', array_filter(['foto' => 1, 'bintang' => $bintang, 'layanan' => $serviceId])) }}" @if($hanyaFoto) aria-current="true" @endif>Dengan Foto ({{ $denganFoto }})</a>
        @for($i = 5; $i >= 1; $i--)
          <a href="{{ route('ulasan', array_filter(['bintang' => $i, 'foto' => $hanyaFoto ? 1 : null, 'layanan' => $serviceId])) }}" @if($bintang === $i) aria-current="true" @endif>{{ $i }} ★</a>
        @endfor
      </div>
      <form class="rv-svc-filter" method="GET" action="{{ route('ulasan') }}">
        @if($bintang)<input type="hidden" name="bintang" value="{{ $bintang }}">@endif
        @if($hanyaFoto)<input type="hidden" name="foto" value="1">@endif
        <select name="layanan" aria-label="Filter layanan" onchange="this.form.submit()">
          <option value="">Semua layanan</option>
          @foreach($services as $svc)
            <option value="{{ $svc->id }}" @selected($serviceId === $svc->id)>{{ $svc->nama }}</option>
          @endforeach
        </select>
      </form>
    </div>

    {{-- Daftar kartu ulasan --}}
    @if($reviews->count())
      <div class="rv-grid-list">
        @foreach($reviews as $rv)
          <article class="card rv-card">
            <header class="rv-card-head">
              <div class="rv-author">
                <span class="rv-avatar" aria-hidden="true">{{ strtoupper(mb_substr($rv->namaPublik(), 0, 1)) }}</span>
                <div>
                  <b>{{ $rv->namaPublik() }}</b>
                  <small>{{ $rv->created_at->translatedFormat('j M Y') }}</small>
                </div>
              </div>
              <div class="rv-card-meta">
                @include('partials.stars', ['rating' => $rv->rating])
                <span class="rv-svc-tag">{{ $rv->service->nama }}</span>
              </div>
            </header>

            @if($rv->komentar)
              <p class="rv-card-text">{{ $rv->komentar }}</p>
            @else
              <p class="rv-card-text muted">Memberikan rating {{ $rv->rating }} bintang.</p>
            @endif

            @if($rv->foto)
              <button type="button" class="rv-thumb-btn" data-zoom-img="{{ asset($rv->foto) }}" aria-label="Perbesar foto bukti">
                <img src="{{ asset($rv->foto) }}" alt="Foto bukti servis {{ $rv->service->nama }}" loading="lazy">
                <span>Lihat foto</span>
              </button>
            @endif

            @if($rv->balasan_admin)
              <div class="rv-reply">
                <div class="rv-reply-head">
                  <b>Balasan Admin · LED Speed #9thGarage</b>
                  @if($rv->balasan_at)<small>{{ $rv->balasan_at->translatedFormat('j M Y') }}</small>@endif
                </div>
                <p>{{ $rv->balasan_admin }}</p>
              </div>
            @endif
          </article>
        @endforeach
      </div>

      @if($reviews->lastPage() > 1)
        <nav class="pg" aria-label="Halaman ulasan">
          @if($reviews->currentPage() > 1)<a href="{{ $reviews->previousPageUrl() }}" aria-label="Sebelumnya">&larr;</a>@endif
          @foreach(range(max(1, $reviews->currentPage() - 2), min($reviews->lastPage(), $reviews->currentPage() + 2)) as $n)
            <a href="{{ $reviews->url($n) }}" @if($n === $reviews->currentPage()) aria-current="page" @endif>{{ $n }}</a>
          @endforeach
          @if($reviews->hasMorePages())<a href="{{ $reviews->nextPageUrl() }}" aria-label="Berikutnya">&rarr;</a>@endif
        </nav>
      @endif
    @else
      <div class="empty">Belum ada ulasan yang cocok dengan filter ini.</div>
    @endif
  </div>
</section>

{{-- Lightbox perbesar foto bukti --}}
<dialog class="rv-lightbox" id="rvLightbox" aria-label="Foto bukti ulasan">
  <button type="button" class="pk-close rv-lb-close" data-lb-close aria-label="Tutup foto">&times;</button>
  <img id="rvLightboxImg" src="" alt="Foto bukti ulasan">
</dialog>
@endsection

@push('scripts')
<script>
  (function () {
    // Sinkronisasi form saat mengganti pilihan reservasi selesai
    const map = @json($selesaiJson);
    const sel = document.getElementById('rv-res-select');
    const txt = document.getElementById('pg-komentar');
    const wrap = document.getElementById('pg-foto-wrap');
    const img = document.getElementById('pg-foto-img');
    const hps = document.getElementById('pg-hapus-wrap');
    const fileInput = document.getElementById('pg-foto');

    if (sel) {
      sel.addEventListener('change', () => {
        const d = map[sel.value] || { rating: 0, komentar: '', foto: null };
        document.querySelectorAll('#rv-rate-set input[name="rating"]').forEach((r) => {
          r.checked = Number(r.value) === Number(d.rating);
        });
        if (txt) txt.value = d.komentar || '';
        if (fileInput) fileInput.value = '';
        if (d.foto) {
          img.src = d.foto;
          wrap.hidden = false;
          hps.hidden = false;
        } else {
          img.src = '';
          wrap.hidden = true;
          hps.hidden = true;
        }
      });
    }

    // Preview foto bukti sebelum upload
    if (fileInput) {
      fileInput.addEventListener('change', () => {
        const f = fileInput.files && fileInput.files[0];
        if (!f) return;
        img.src = URL.createObjectURL(f);
        wrap.hidden = false;
        hps.hidden = true;
      });
    }

    // Lightbox perbesar foto
    const lb = document.getElementById('rvLightbox');
    const lbImg = document.getElementById('rvLightboxImg');
    document.addEventListener('click', (e) => {
      const z = e.target.closest('[data-zoom-img]');
      if (z && lb && lbImg) {
        lbImg.src = z.dataset.zoomImg;
        lb.showModal();
        return;
      }
      if (e.target.closest('[data-lb-close]') || e.target === lb) {
        lb?.close();
      }
    });
  })();
</script>
@endpush
