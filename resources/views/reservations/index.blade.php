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