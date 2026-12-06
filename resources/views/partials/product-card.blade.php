<article class="pr-card">
  <div class="pr-img">
    @if($p->foto)
      <img src="{{ asset($p->foto) }}" alt="{{ $p->merek }} {{ $p->nama }}" loading="lazy">
    @else
      <span class="pr-ph" aria-hidden="true">{{ strtoupper(mb_substr($p->merek, 0, 2)) }}</span>
    @endif
    <span class="pr-badge">{{ $p->kategori_label }}</span>
  </div>
  <div class="pr-info">
    <h3>{{ $p->merek }} {{ $p->nama }}</h3>
    @if($p->spesifikasi)<p class="pr-spec">{{ $p->spesifikasi }}</p>@endif
    @if($p->deskripsi)<p class="pr-desc">{{ $p->deskripsi }}</p>@endif
    <p class="pr-price">Rp{{ number_format($p->harga, 0, ',', '.') }}</p>
  </div>
</article>
