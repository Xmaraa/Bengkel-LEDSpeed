@extends('layouts.app')
@section('title', 'Ulasan')
@section('content')
@php $canManage = auth()->user()->canManageReviews(); @endphp
<div class="sec-head" style="margin-bottom:0">
  <h2>Ulasan pelanggan</h2>
  <div style="display:flex;gap:.5rem;align-items:center">
    @unless($canManage)<span class="m-badge m-qris">Mode Owner · Hanya Lihat</span>@endunless
    <a class="btn sm ghost link" href="{{ route('ulasan') }}">Lihat halaman publik Ulasan</a>
  </div>
</div>

<div class="stats">
  <div class="card"><b>{{ $stats['total'] }}</b>Total ulasan</div>
  <div class="card"><b>{{ $stats['rata'] ? number_format($stats['rata'], 1, ',', '') : '–' }}</b>Rata-rata rating</div>
  <div class="card"><b>{{ $stats['dibalas'] }}</b>Sudah dibalas</div>
  <div class="card"><b>{{ $stats['disembunyikan'] }}</b>Disembunyikan</div>
</div>

<div class="card scroll">
  <table>
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>Pelanggan</th>
        <th>Layanan</th>
        <th>Rating &amp; Ulasan</th>
        <th>Balasan Admin</th>
        <th>Status</th>
        @if($canManage)<th></th>@endif
      </tr>
    </thead>
    <tbody>
      @forelse($reviews as $v)
        <tr>
          <td>{{ $v->created_at->format('Y-m-d') }}</td>
          <td>{{ $v->user->name }}<br><small>{{ $v->reservation->kode }}</small></td>
          <td>{{ $v->service->nama }}</td>
          <td style="min-width:220px">
            <div>@include('partials.stars', ['rating' => $v->rating])</div>
            <p style="margin:.35rem 0 0">{{ $v->komentar ?: '–' }}</p>
            @if($v->foto)
              <a class="rv-mini-photo" href="{{ asset($v->foto) }}" target="_blank" rel="noopener noreferrer" title="Lihat foto bukti">
                <img src="{{ asset($v->foto) }}" alt="Foto bukti {{ $v->reservation->kode }}" loading="lazy">
              </a>
            @endif
          </td>
          <td style="min-width:240px">
            @if($v->balasan_admin)
              <div class="rv-reply" style="margin:0 0 .5rem">
                <p>{{ $v->balasan_admin }}</p>
                @if($v->balasan_at)<small style="color:var(--muted)">{{ $v->balasan_at->translatedFormat('j M Y, H:i') }} WIB</small>@endif
              </div>
            @elseif(! $canManage)
              <small style="color:var(--muted)">Belum dibalas</small>
            @endif
            @if($canManage)
              <details class="adm-reply-det">
                <summary class="btn sm ghost">{{ $v->balasan_admin ? 'Ubah balasan' : 'Balas komentar' }}</summary>
                <form class="adm-reply-form" method="POST" action="{{ route('admin.ulasan.balas', $v) }}">
                  @csrf @method('PATCH')
                  <textarea name="balasan_admin" maxlength="1000" placeholder="Tulis balasan resmi dari bengkel...">{{ $v->balasan_admin }}</textarea>
                  <div class="adm-reply-acts">
                    <button class="btn sm" type="submit">Kirim balasan</button>
                  </div>
                </form>
              </details>
            @endif
          </td>
          <td>
            <span class="badge {{ $v->is_visible ? 's-Selesai' : 's-Dibatalkan' }}">{{ $v->is_visible ? 'Tampil' : 'Disembunyikan' }}</span>
          </td>
          @if($canManage)
            <td class="rv-ops">
              <form method="POST" action="{{ route('admin.ulasan.toggle', $v) }}">
                @csrf @method('PATCH')
                <button class="btn sm ghost" type="submit">{{ $v->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button>
              </form>
              <form method="POST" action="{{ route('admin.ulasan.hapus', $v) }}" onsubmit="return confirm('Hapus ulasan ini?')">
                @csrf @method('DELETE')
                <button class="btn sm danger" type="submit">Hapus</button>
              </form>
            </td>
          @endif
        </tr>
      @empty
        <tr><td colspan="{{ $canManage ? 7 : 6 }}"><div class="empty">Belum ada ulasan.</div></td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div style="margin-top:1rem">{{ $reviews->links() }}</div>
@endsection
