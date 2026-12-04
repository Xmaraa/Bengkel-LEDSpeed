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
        <span class="badge p-{{ $r->payment_status }}">{{ $r->paymentLabel() }}</span>
        @if($r->payment_status === 'paid')
          <small style="margin-left:.35rem">{{ $r->payment_method === 'cash' ? 'Cash' : 'QRIS' }}{{ $r->paid_at ? ' · '.$r->paid_at->translatedFormat('j M Y, H:i').' WIB' : '' }}</small>
        @endif
      </p>
      <div class="rsv-acts">
        @if($r->payment_status === 'paid')
          <a class="btn sm ghost link" href="{{ route('riwayat.nota', $r) }}">Lihat / Cetak Nota</a>
        @elseif($r->payment_status === 'unpaid' && in_array($r->status, ['menunggu', 'dikonfirmasi']))
          @if($r->snap_token)
            <button class="btn sm" type="button" data-snap-token="{{ $r->snap_token }}" data-cek-url="{{ route('riwayat.cek', $r) }}">Bayar QRIS</button>
            <form method="POST" action="{{ route('riwayat.cek', $r) }}">
              @csrf
              <button class="btn sm ghost" type="submit">Cek status</button>
            </form>
          @else
            <form method="POST" action="{{ route('riwayat.bayar', $r) }}">
              @csrf
              <button class="btn sm" type="submit">Buat pembayaran</button>
            </form>
          @endif
        @elseif($r->payment_status === 'expired' && in_array($r->status, ['menunggu', 'dikonfirmasi']))
          <form method="POST" action="{{ route('riwayat.bayar', $r) }}">
            @csrf
            <button class="btn sm" type="submit">Buat pembayaran baru</button>
          </form>
        @endif

        @if($r->status === 'menunggu')
          @if($r->sisaUbahJadwal() > 0)
            <a class="btn sm ghost link" href="{{ route('riwayat.jadwal.edit', $r) }}">Ubah jadwal (sisa {{ $r->sisaUbahJadwal() }}×)</a>
          @else
            <span class="badge s-Dibatalkan" title="Maksimal {{ \App\Models\Reservation::MAX_UBAH_JADWAL }} kali ganti sesi sudah tercapai">Batas ubah jadwal habis ({{ \App\Models\Reservation::MAX_UBAH_JADWAL }}/{{ \App\Models\Reservation::MAX_UBAH_JADWAL }})</span>
          @endif
          @if($r->payment_status !== 'paid')
            <form method="POST" action="{{ route('riwayat.batal', $r) }}" onsubmit="return confirm('Batalkan reservasi {{ $r->kode }}?')">
              @csrf @method('PATCH')
              <button class="btn sm danger" type="submit">Batalkan</button>
            </form>
          @endif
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
                @if($rv->foto)
                  <a class="rv-mini-photo" href="{{ asset($rv->foto) }}" target="_blank" rel="noopener noreferrer">
                    <img src="{{ asset($rv->foto) }}" alt="Foto bukti ulasan" loading="lazy">
                  </a>
                @endif
                @if($rv->balasan_admin)
                  <div class="rv-reply" style="margin-top:.6rem">
                    <div class="rv-reply-head">
                      <b>Balasan Admin · LED Speed #9thGarage</b>
                      @if($rv->balasan_at)<small>{{ $rv->balasan_at->translatedFormat('j M Y') }}</small>@endif
                    </div>
                    <p>{{ $rv->balasan_admin }}</p>
                  </div>
                @endif
              </div>
              <div class="rsv-acts">
                <a class="btn sm ghost link" href="{{ route('ulasan', ['reservasi' => $r->id]) }}#tulis-ulasan">Ubah ulasan</a>
                <form method="POST" action="{{ route('ulasan.hapus', $r) }}" onsubmit="return confirm('Hapus ulasan ini?')">
                  @csrf @method('DELETE')
                  <button class="btn sm danger" type="submit">Hapus</button>
                </form>
              </div>
            </div>
          @else
            <div class="rv-done">
              <p class="rv-ask" style="margin:0"><b>Bagaimana servisnya?</b> Beri rating, foto bukti, dan komentar di halaman Ulasan.</p>
              <a class="btn sm link" href="{{ route('ulasan', ['reservasi' => $r->id]) }}#tulis-ulasan">Beri ulasan</a>
            </div>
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
<script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}"></script>
<script>
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-snap-token]');
    if (!btn) return;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let sudah = false;
    // Tanya status ke server (yang bertanya ke Midtrans), lalu muat ulang halaman.
    const segarkan = () => {
      if (sudah) return;
      sudah = true;
      fetch(btn.dataset.cekUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      }).finally(() => location.reload());
    };

    snap.pay(btn.dataset.snapToken, {
      onSuccess: segarkan,
      onPending: segarkan,
      onError: segarkan,
      onClose: segarkan,
    });
  });
</script>
@endpush
