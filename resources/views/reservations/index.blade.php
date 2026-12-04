@extends('layouts.app')
@section('title', 'Riwayat')
@section('content')
<h2>Riwayat reservasi</h2>
<div class="list" style="margin-top:1rem">
  @forelse($reservations as $r)
    <article class="card rsv">
      <div><h3>{{ $r->service->nama }}</h3></div>
      <span class="badge s-{{ ucfirst($r->status) }}">{{ ucfirst($r->status) }}</span>
      <p>{{ $r->tanggal->translatedFormat('l, j F Y') }}, pukul {{ $r->jam }} WIB<br>
        {{ ucfirst($r->vehicle->jenis) }} {{ $r->vehicle->plat_nomor }} · {{ $r->kode }} · Rp{{ number_format($r->harga_saat_booking, 0, ',', '.') }}
        @if($r->keluhan)<br>Keluhan: {{ $r->keluhan }}@endif
        <br>Pembayaran:
        <b>{{ ['paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'unpaid' => 'Belum dibayar'][$r->payment_status] ?? $r->payment_status }}</b>
      </p>
      <div>
        @if($r->payment_status === 'unpaid' && in_array($r->status, ['menunggu', 'dikonfirmasi']))
          @if($r->snap_token)
            <button class="btn sm" type="button" data-snap-token="{{ $r->snap_token }}" data-cek-url="{{ route('riwayat.cek', $r) }}">Bayar QRIS</button>
          @else
            <form method="POST" action="{{ route('riwayat.bayar', $r) }}">
              @csrf
              <button class="btn sm" type="submit">Buat pembayaran</button>
            </form>
          @endif
        @endif
        @if($r->status === 'menunggu')
          <form method="POST" action="{{ route('riwayat.batal', $r) }}" onsubmit="return confirm('Batalkan reservasi {{ $r->kode }}?')">
            @csrf @method('PATCH')
            <button class="btn sm danger" type="submit">Batalkan</button>
          </form>
        @endif
      </div>

      @if($r->status === 'selesai')
        @php $rv = $r->review; @endphp
        <div class="rv-box">
          @if($rv)
            <div class="rv-done">
              <div>@include('partials.stars', ['rating' => $rv->rating]) <b>Ulasan Anda</b>
                @unless($rv->is_visible)<span class="rv-hid">disembunyikan admin</span>@endunless
                @if($rv->komentar)<p>{{ $rv->komentar }}</p>@endif
              </div>
              <button class="btn sm ghost" type="button" data-rv-toggle="rv-{{ $r->id }}">Ubah</button>
            </div>
          @else
            <p class="rv-ask"><b>Bagaimana servisnya?</b> Beri rating agar pelanggan lain terbantu.</p>
            <button class="btn sm" type="button" data-rv-toggle="rv-{{ $r->id }}">Beri ulasan</button>
          @endif

          <form id="rv-{{ $r->id }}" class="rv-form" method="POST" action="{{ route('ulasan.simpan', $r) }}"
                @if(! $errors->has('rating') && ! $errors->has('komentar') || old('rsv') != $r->id) hidden @endif>
            @csrf
            <input type="hidden" name="rsv" value="{{ $r->id }}">
            @php $nilai = (int) (old('rsv') == $r->id ? old('rating') : ($rv->rating ?? 0)); @endphp
            <fieldset class="rate">
              <legend>Rating</legend>
              @for($i = 5; $i >= 1; $i--)
                <input type="radio" id="rt-{{ $r->id }}-{{ $i }}" name="rating" value="{{ $i }}" @checked($nilai === $i)>
                <label for="rt-{{ $r->id }}-{{ $i }}" title="{{ $i }} bintang"><span class="sr">{{ $i }} bintang</span>★</label>
              @endfor
            </fieldset>
            @if(old('rsv') == $r->id) @error('rating')<p class="err">{{ $message }}</p>@enderror @endif
            <label for="kmt-{{ $r->id }}">Ulasan (opsional)</label>
            <textarea id="kmt-{{ $r->id }}" name="komentar" maxlength="500" placeholder="Ceritakan pengalaman servis Anda">{{ old('rsv') == $r->id ? old('komentar') : ($rv->komentar ?? '') }}</textarea>
            @if(old('rsv') == $r->id) @error('komentar')<p class="err">{{ $message }}</p>@enderror @endif
            <div class="rv-actions">
              <button class="btn sm" type="submit">Simpan ulasan</button>
            </div>
          </form>
          @if($rv)
            <form class="rv-del" method="POST" action="{{ route('ulasan.hapus', $r) }}" onsubmit="return confirm('Hapus ulasan ini?')">
              @csrf @method('DELETE')
              <button class="btn sm danger" type="submit">Hapus ulasan</button>
            </form>
          @endif
        </div>
      @endif
    </article>
  @empty
    <div class="empty">Belum ada reservasi. Buat yang pertama di menu Reservasi.</div>
  @endforelse
</div>
@endsection

@push('scripts')
<script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="{{ config('services.midtrans.client_key') }}"></script>
<script>
  document.addEventListener('click', function (e) {
    const tg = e.target.closest('[data-rv-toggle]');
    if (tg) { const f = document.getElementById(tg.dataset.rvToggle); f.hidden = !f.hidden; return; }
  });
</script>
<script>
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-snap-token]');
    if (!btn) return;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    // Tanya status ke server (yang bertanya ke Midtrans), lalu muat ulang halaman.
    const segarkan = () => fetch(btn.dataset.cekUrl, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    }).finally(() => location.reload());

    snap.pay(btn.dataset.snapToken, {
      onSuccess: segarkan,
      onClose: segarkan,
    });
  });
</script>
@endpush