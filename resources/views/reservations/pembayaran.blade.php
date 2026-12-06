@extends('layouts.app')
@section('title', 'Pembayaran '.$reservation->kode)
@section('content')
@php
  $isActive = in_array($reservation->status, ['menunggu', 'dikonfirmasi'], true);
  $isFinished = $reservation->status === 'selesai';
  $isPaid = $reservation->payment_status === 'paid';
  $isUnpaid = $reservation->payment_status === 'unpaid';
  $isExpired = $reservation->payment_status === 'expired';
  $isClosed = in_array($reservation->status, ['ditolak', 'dibatalkan'], true);
  $isCash = $reservation->payment_method === 'cash';
  $authUser = auth()->user();
  $isAdmin = $authUser?->canManageReservations();
  $isStaff = $authUser?->canAccessAdminPanel();
  $isOwner = $authUser?->isOwner();
  $canPay = ! $isOwner && $isUnpaid && $isActive && ! $isCash && filled($reservation->snap_token);
  $nominal = $reservation->nominalBayar();
  $waktuBayar = $reservation->paid_at ?? $reservation->updated_at;

  $payPillClass = match ($reservation->payment_status) {
      'paid' => 'is-paid',
      'expired' => 'is-expired',
      default => 'is-unpaid',
  };
  $payPillText = match ($reservation->payment_status) {
      'paid' => 'LUNAS',
      'expired' => 'KEDALUWARSA',
      default => 'BELUM DIBAYAR',
  };
  $rsvPillClass = match ($reservation->status) {
      'selesai' => 'is-paid',
      'dikonfirmasi' => 'is-info',
      'ditolak', 'dibatalkan' => 'is-expired',
      default => 'is-pending',
  };
  $pesanStatus = match (true) {
      $isPaid => 'Pembayaran Anda telah diterima! Tunjukkan nota atau kode reservasi saat datang ke bengkel.',
      $isClosed => 'Reservasi ini sudah '.$reservation->status.' sehingga tidak perlu dibayar.',
      $isFinished => 'Servis sudah selesai. Pembayaran QRIS online sudah ditutup; pelunasan hanya dapat dicatat secara Cash / Tunai oleh admin.',
      $isCash && $isUnpaid => 'Metode pembayaran dipilih Cash / Tunai. Silakan bayar langsung di bengkel saat kedatangan, atau beralih ke QRIS kapan saja.',
      $isExpired => 'Kode QRIS sudah kedaluwarsa. Buat kode QRIS baru untuk melanjutkan pembayaran.',
      $canPay => 'Silakan scan kode QRIS di bawah ini untuk menyelesaikan pembayaran reservasi Anda.',
      default => 'Kode QRIS belum dibuat. Klik tombol di bawah untuk membuat kode pembayaran QRIS.',
  };
@endphp

<div class="inv-wrap">
  <div class="inv-bar no-print">
    <div class="inv-bar-acts">
      @if($isStaff)
        <a class="btn sm ghost link" href="{{ route('admin.reservasi') }}">&larr; {{ $isOwner ? 'Panel Owner' : 'Panel Admin' }}</a>
        <a class="btn sm ghost link" href="{{ route('riwayat', ['tab' => $isPaid ? 'selesai' : 'belum-bayar']) }}">{{ $isPaid ? 'Riwayat Selesai' : 'Riwayat Belum Bayar' }}</a>
      @else
        <a class="btn sm ghost link" href="{{ route('riwayat') }}">&larr; Kembali ke Riwayat</a>
      @endif
    </div>
    <div class="inv-bar-acts">
      @if($isPaid)
        <a class="btn sm link" href="{{ route('riwayat.nota', $reservation) }}">Lihat / Cetak Nota Lunas</a>
      @else
        <button class="btn sm ghost" type="button" onclick="window.print()">Cetak Nota Tagihan</button>
      @endif
    </div>
  </div>

  <div class="inv-grid">
    {{-- Kolom Kiri: Nota Pesanan, Rincian & Total Pembayaran --}}
    <div class="inv-left">
      <section class="card inv-account">
        <div class="inv-service-box">
          <div class="inv-brand-mark">
            <img class="inv-logo-l" src="{{ asset('assets/logo-light.png') }}?v=2" alt="LED Speed #9thGarage">
            <img class="inv-logo-d" src="{{ asset('assets/logo-dark.png') }}?v=2" alt="">
          </div>
          <span class="inv-svc-kat">{{ $reservation->service->kategori === 'spesial' ? 'Layanan Khusus' : 'Layanan Umum' }}</span>
          <h3>{{ $reservation->service->nama }}</h3>
          <small>LED Speed #9thGarage</small>
        </div>

        <div class="inv-account-info">
          <h4>Informasi Reservasi</h4>
          <dl class="inv-info-dl">
            <div>
              <dt>Pelanggan</dt>
              <dd>{{ $reservation->user->name }}</dd>
            </div>
            <div>
              <dt>No. HP</dt>
              <dd>{{ $reservation->user->phone ?: '–' }}</dd>
            </div>
            <div>
              <dt>Kendaraan</dt>
              <dd>{{ ucfirst($reservation->vehicle->jenis) }} · <b>{{ $reservation->vehicle->plat_nomor }}</b></dd>
            </div>
            <div>
              <dt>Jadwal</dt>
              <dd>{{ $reservation->tanggal->translatedFormat('l, j F Y') }}, {{ $reservation->jam }} WIB</dd>
            </div>
            @if($reservation->keluhan)
            <div>
              <dt>Keluhan</dt>
              <dd>{{ $reservation->keluhan }}</dd>
            </div>
            @endif
          </dl>
        </div>
      </section>

      <details class="card inv-details" open>
        <summary>
          <span>Rincian Pembayaran</span>
          <svg class="inv-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6z"/></svg>
        </summary>
        <div class="inv-details-body">
          <dl class="inv-price-dl">
            <div>
              <dt>Layanan</dt>
              <dd>{{ $reservation->service->nama }}</dd>
            </div>
            <div>
              <dt>Harga</dt>
              <dd>Rp{{ number_format($reservation->harga_saat_booking, 0, ',', '.') }}</dd>
            </div>
            <div>
              <dt>Jumlah</dt>
              <dd>1x</dd>
            </div>
            <div class="inv-sep">
              <dt>Subtotal</dt>
              <dd>Rp{{ number_format($nominal, 0, ',', '.') }}</dd>
            </div>
            <div>
              <dt>Biaya Admin</dt>
              <dd>Gratis (Rp0)</dd>
            </div>
          </dl>
        </div>
      </details>

      <div class="card inv-total">
        <span>Total Pembayaran</span>
        <div class="inv-total-val">
          <strong>Rp{{ number_format($nominal, 0, ',', '.') }}</strong>
          <button class="inv-copy no-print" type="button" data-copy="{{ $nominal }}" title="Salin nominal pembayaran" aria-label="Salin nominal pembayaran">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 1H4a2 2 0 00-2 2v14h2V3h12V1zm3 4H8a2 2 0 00-2 2v14a2 2 0 002 2h11a2 2 0 002-2V7a2 2 0 00-2-2zm0 16H8V7h11v14z"/></svg>
          </button>
        </div>
      </div>

      <details class="card inv-details inv-inst" open>
        <summary>
          <span>Instruksi Pembayaran</span>
          <svg class="inv-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6z"/></svg>
        </summary>
        <div class="inv-details-body">
          <ol class="inv-steps">
            <li>Buka aplikasi e-wallet atau mobile banking yang mendukung <b>QRIS</b> (GoPay, OVO, DANA, ShopeePay, BCA Mobile, Livin', BRImo, dll).</li>
            <li>Pilih menu <b>Scan / Bayar QRIS</b> lalu arahkan kamera ke kode QR di samping, atau unggah screenshot kode QR dari galeri.</li>
            <li>Pastikan total tagihan sebesar <b>Rp{{ number_format($nominal, 0, ',', '.') }}</b> sudah sesuai, lalu konfirmasi pembayaran.</li>
            <li>Setelah berhasil, klik <b>Cek Status Pembayaran</b> (atau tunggu beberapa detik hingga status berubah menjadi <b>LUNAS</b>).</li>
            <li>Ingin bayar tunai? Pembayaran <b>Cash / Tunai</b> hanya bisa dilakukan melalui <b>admin / langsung di bengkel</b> saat kedatangan.</li>
          </ol>
        </div>
      </details>
    </div>

    {{-- Kolom Kanan: Info Invoice, Status & Scan QRIS --}}
    <section class="card inv-right">
      <div class="inv-method-head">
        <p class="inv-label">Metode Pembayaran</p>
        <h2 class="inv-method">
          @if($isCash)
            CASH / TUNAI (DI BENGKEL)
          @else
            QRIS · OVO, DANA, GOPAY, SHOPEEPAY, M-BANKING
          @endif
        </h2>
      </div>

      <dl class="inv-meta">
        <div>
          <dt>Nomor Invoice</dt>
          <dd class="inv-code-row">
            <b>{{ $reservation->kode }}</b>
            <button class="inv-copy no-print" type="button" data-copy="{{ $reservation->kode }}" title="Salin nomor invoice" aria-label="Salin nomor invoice">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 1H4a2 2 0 00-2 2v14h2V3h12V1zm3 4H8a2 2 0 00-2 2v14a2 2 0 002 2h11a2 2 0 002-2V7a2 2 0 00-2-2zm0 16H8V7h11v14z"/></svg>
            </button>
          </dd>
        </div>
        @if($reservation->midtrans_order_id && $reservation->midtrans_order_id !== $reservation->kode)
        <div>
          <dt>ID Transaksi</dt>
          <dd class="inv-code-row">
            <span>{{ $reservation->midtrans_order_id }}</span>
            <button class="inv-copy no-print" type="button" data-copy="{{ $reservation->midtrans_order_id }}" title="Salin ID transaksi" aria-label="Salin ID transaksi">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 1H4a2 2 0 00-2 2v14h2V3h12V1zm3 4H8a2 2 0 00-2 2v14a2 2 0 002 2h11a2 2 0 002-2V7a2 2 0 00-2-2zm0 16H8V7h11v14z"/></svg>
            </button>
          </dd>
        </div>
        @endif
        <div>
          <dt>Status Pembayaran</dt>
          <dd><span class="inv-pill {{ $payPillClass }}">{{ $payPillText }}</span></dd>
        </div>
        <div>
          <dt>Status Reservasi</dt>
          <dd><span class="inv-pill {{ $rsvPillClass }}">{{ strtoupper($reservation->status) }}</span></dd>
        </div>
        @if($isPaid && $waktuBayar)
        <div>
          <dt>Waktu Bayar</dt>
          <dd>{{ $waktuBayar->timezone(config('app.timezone'))->translatedFormat('l, j F Y · H:i') }} WIB</dd>
        </div>
        @endif
        <div>
          <dt>Pesan</dt>
          <dd class="inv-msg">{{ $pesanStatus }}</dd>
        </div>
      </dl>

      <div class="inv-qr-section">
        @if($isPaid)
          <div class="inv-state-box is-ok">
            <div class="inv-state-ico" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M9.55 17.65L4.3 12.4l1.4-1.4 3.85 3.85 8.75-8.75 1.4 1.4-10.15 10.15z"/></svg>
            </div>
            <h3>Pembayaran Lunas</h3>
            <p>Metode: <b>{{ $reservation->paymentMethodLabel() }}</b>. Simpan atau cetak nota lunas untuk ditunjukkan saat servis.</p>
            <a class="btn link" href="{{ route('riwayat.nota', $reservation) }}">Lihat &amp; Cetak Nota Lunas</a>
          </div>
        @elseif($isClosed)
          <div class="inv-state-box is-muted">
            <h3>Reservasi {{ ucfirst($reservation->status) }}</h3>
            <p>Reservasi ini tidak lagi aktif dan tidak memerlukan pembayaran.</p>
            <a class="btn ghost link" href="{{ route('reservasi.create') }}">Buat Reservasi Baru</a>
          </div>
        @elseif($isOwner)
          <div class="inv-state-box is-muted">
            <h3>Mode Owner (Hanya Lihat)</h3>
            <p>Status pembayaran reservasi ini: <b>{{ $reservation->paymentLabel() }}</b>.</p>
          </div>
        @elseif($canPay)
          <div class="inv-snap-wrap no-print">
            <div id="snap-container"
                 class="inv-snap-embed"
                 data-snap-token="{{ $reservation->snap_token }}"
                 data-cek-url="{{ route('riwayat.cek', $reservation) }}">
              <p class="inv-snap-loading">Memuat kode QRIS Midtrans…</p>
            </div>
          </div>
          <p class="inv-qr-hint no-print">Screenshot halaman ini atau gunakan opsi unduh pada QRIS jika perlu mengunggah QR dari galeri.</p>

          <div class="inv-actions no-print">
            <form method="POST" action="{{ route('riwayat.cek', $reservation) }}">
              @csrf
              <button class="btn" type="submit">Cek Status Pembayaran</button>
            </form>
            <button class="btn ghost" type="button" id="btnPopupQris">Buka Popup QRIS</button>
          </div>
          @if($isAdmin)
            <form method="POST" action="{{ route('admin.reservasi.cash', $reservation) }}" class="no-print" style="margin-top:.65rem" onsubmit="return confirm('Tandai reservasi {{ $reservation->kode }} sebagai LUNAS (Cash / Tunai di bengkel)?')">
              @csrf @method('PATCH')
              <button class="btn ghost" type="submit" style="margin-top:0">Tandai Lunas (Cash / Tunai)</button>
            </form>
          @endif
        @elseif($isFinished)
          <div class="inv-state-box is-muted">
            <h3>Servis Sudah Selesai</h3>
            <p>Pembayaran QRIS tidak lagi tersedia untuk reservasi yang sudah selesai.</p>
            @if($isAdmin)
              <form method="POST" action="{{ route('admin.reservasi.cash', $reservation) }}" class="no-print" onsubmit="return confirm('Tandai reservasi {{ $reservation->kode }} sebagai LUNAS (Cash / Tunai di bengkel)?')">
                @csrf @method('PATCH')
                <button class="btn" type="submit">Tandai Lunas (Cash / Tunai)</button>
              </form>
            @endif
          </div>
        @elseif($isCash && $isUnpaid)
          <div class="inv-state-box is-muted">
            <h3>Pembayaran Cash / Tunai</h3>
            <p>Tagihan sebesar <b>Rp{{ number_format($nominal, 0, ',', '.') }}</b> akan dibayarkan secara tunai langsung di bengkel LED Speed #9thGarage.</p>
            @if($isAdmin)
              <form method="POST" action="{{ route('admin.reservasi.cash', $reservation) }}" class="no-print" onsubmit="return confirm('Tandai reservasi {{ $reservation->kode }} sebagai LUNAS (Cash / Tunai di bengkel)?')">
                @csrf @method('PATCH')
                <button class="btn" type="submit">Tandai Lunas (Cash / Tunai)</button>
              </form>
            @endif
            @if($isActive)
              <form method="POST" action="{{ route('riwayat.bayar', $reservation) }}" class="no-print" style="margin-top:.6rem">
                @csrf
                <button class="btn ghost" type="submit" style="margin-top:0">Bayar via QRIS saja</button>
              </form>
            @endif
          </div>
        @else
          <div class="inv-state-box {{ $isExpired ? 'is-bad' : 'is-muted' }}">
            <h3>{{ $isExpired ? 'Kode QRIS Kedaluwarsa' : 'Kode QRIS Belum Tersedia' }}</h3>
            <p>{{ $isExpired ? 'Batas waktu pembayaran QRIS sebelumnya telah habis. Buat kode QRIS baru untuk melanjutkan.' : 'Klik tombol di bawah untuk membuat kode pembayaran QRIS melalui Midtrans.' }}</p>
            @if($isActive)
              <form method="POST" action="{{ route('riwayat.bayar', $reservation) }}">
                @csrf
                <button class="btn" type="submit">{{ $isExpired ? 'Buat Kode QRIS Baru' : 'Buat Kode QRIS' }}</button>
              </form>
            @endif
            @if($isAdmin)
              <form method="POST" action="{{ route('admin.reservasi.cash', $reservation) }}" class="no-print" style="margin-top:.6rem" onsubmit="return confirm('Tandai reservasi {{ $reservation->kode }} sebagai LUNAS (Cash / Tunai di bengkel)?')">
                @csrf @method('PATCH')
                <button class="btn ghost" type="submit" style="margin-top:0">Tandai Lunas (Cash / Tunai)</button>
              </form>
            @endif
          </div>
        @endif
      </div>
    </section>
  </div>
</div>

<div class="toast" id="copyToast" role="status" aria-live="polite" hidden>Tersalin ke clipboard!</div>
@endsection

@push('scripts')
<script>
  (function () {
    const toast = document.getElementById('copyToast');
    let toastTimer = null;

    const showToast = (msg) => {
      if (!toast) return;
      toast.textContent = msg;
      toast.hidden = false;
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => { toast.hidden = true; }, 2000);
    };

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-copy]');
      if (!btn) return;
      const val = btn.dataset.copy || '';
      if (!val) return;

      const done = () => showToast('Berhasil disalin: ' + val);
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(val).then(done).catch(() => {
          const ta = document.createElement('textarea');
          ta.value = val;
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          try { document.execCommand('copy'); done(); } catch (err) {}
          ta.remove();
        });
      }
    });
  })();
</script>
@if($canPay)
<script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}"></script>
<script>
  (function () {
    const box = document.getElementById('snap-container');
    const popupBtn = document.getElementById('btnPopupQris');
    if (!box) return;

    const token = box.dataset.snapToken;
    const cekUrl = box.dataset.cekUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let sudah = false;

    const segarkan = () => {
      if (sudah) return;
      sudah = true;
      fetch(cekUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      }).finally(() => location.reload());
    };

    // Saat popup/tampilan QRIS ditutup tanpa selesai bayar, cek status secara diam-diam:
    // hanya reload jika status benar-benar berubah (paid/expired); jika masih unpaid, tampilkan kembali QRIS tanpa keluar halaman.
    const cekSetelahTutup = () => {
      if (sudah) return;
      fetch(cekUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      })
        .then((r) => (r.ok ? r.json() : null))
        .then((data) => {
          if (data && data.payment_status && data.payment_status !== 'unpaid') {
            sudah = true;
            location.reload();
          } else {
            mountEmbed();
          }
        })
        .catch(() => mountEmbed());
    };

    const callbacks = {
      onSuccess: segarkan,
      onPending: cekSetelahTutup,
      onError: cekSetelahTutup,
      onClose: cekSetelahTutup,
    };

    const mountEmbed = () => {
      if (!window.snap || typeof window.snap.embed !== 'function') {
        box.innerHTML = '<p class="inv-snap-loading">Tampilan QRIS tertanam belum tersedia. Klik <b>Buka Popup QRIS</b> di bawah untuk memunculkan kode QR.</p>';
        return;
      }
      box.innerHTML = '';
      try {
        window.snap.embed(token, Object.assign({ embedId: 'snap-container' }, callbacks));
      } catch (err) {
        box.innerHTML = '<p class="inv-snap-loading">Gagal memuat QRIS tertanam. Klik <b>Buka Popup QRIS</b> di bawah.</p>';
      }
    };

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', mountEmbed);
    } else {
      mountEmbed();
    }

    popupBtn?.addEventListener('click', () => {
      if (!window.snap || typeof window.snap.pay !== 'function') {
        alert('Layanan QRIS Midtrans sedang dimuat. Coba lagi sebentar atau muat ulang halaman.');
        return;
      }
      try {
        if (typeof window.snap.hide === 'function') window.snap.hide();
      } catch (e) {}
      window.snap.pay(token, callbacks);
    });

    // Polling ringan tiap 10 detik saat halaman aktif agar status otomatis berubah ke LUNAS setelah scan.
    let checks = 0;
    const poll = setInterval(() => {
      if (sudah || checks >= 30) {
        clearInterval(poll);
        return;
      }
      if (document.visibilityState !== 'visible') return;
      checks++;
      fetch(cekUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      })
        .then((r) => (r.ok ? r.json() : null))
        .then((data) => {
          if (data && data.payment_status && data.payment_status !== 'unpaid') {
            clearInterval(poll);
            location.reload();
          }
        })
        .catch(() => {});
    }, 10000);
  })();
</script>
@endif
@endpush
