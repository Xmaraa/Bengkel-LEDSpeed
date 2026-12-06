@extends('layouts.app')
@section('title', 'Reservasi')
@section('main_class', 'wide')
@section('content')
@php
  $isAdmin = auth()->user()?->isAdmin();
  $selectedServiceId = old('service_id', request('service'));
  $selectedService = $services->firstWhere('id', (int) $selectedServiceId);
  $selectedKategori = $selectedService?->kategori === 'spesial' ? 'spesial' : 'umum';
  $selectedMethod = ($isAdmin && old('payment_method', 'qris') === 'cash') ? 'cash' : 'qris';
  $waNum = preg_replace('/\D+/', '', (string) config('services.whatsapp.number', '6282334226475'));
  if (str_starts_with($waNum, '0')) $waNum = '62'.substr($waNum, 1);
  $servicesJson = $services->map(fn ($s) => [
      'id' => $s->id,
      'kategori' => $s->kategori === 'spesial' ? 'spesial' : 'umum',
      'nama' => $s->nama,
      'harga' => (int) $s->harga,
      'label' => $s->nama.' – Rp'.number_format($s->harga, 0, ',', '.'),
  ])->values();
@endphp

<section class="ly-head ly-hero">
  @include('partials.hero-media')
  <div class="wrap">
    <p class="eyebrow">LED Speed #9thGarage</p>
    <h1>Reservasi <span>Servis Motor</span></h1>
    <p class="lead">Pilih layanan dan jam kedatangan dalam satu form. Slot yang penuh otomatis terkunci.</p>
    <ul class="rv-facts">
      <li><b>Senin–Sabtu</b><span>08.00–16.00 WIB</span></li>
      <li><b>{{ \App\Models\Reservation::KUOTA }} motor / jam</b><span>Kuota pengerjaan</span></li>
      <li><b>Minggu tutup</b><span>Libur operasional</span></li>
    </ul>
  </div>
</section>

<section class="rv-body">
  <div class="wrap rv-layout">
    <div class="rv-main">
      @guest
        <div class="card rsv-auth-gate" role="alert">
          <div class="rsv-auth-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 2L1 21h22L12 2zm1 15h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
          </div>
          <span class="rsv-auth-badge">Peringatan · Login Diperlukan</span>
          <h2>Silakan masuk akun terlebih dahulu</h2>
          <p class="rsv-auth-desc">Untuk membuat reservasi servis, Anda harus masuk ke akun terlebih dahulu agar jadwal, data motor, nota, dan status pengerjaan tersimpan di halaman Riwayat.</p>
          @if($selectedService)
            <p class="rsv-auth-picked">Layanan dipilih: <b>{{ $selectedService->nama }}</b> (Rp{{ number_format($selectedService->harga, 0, ',', '.') }})</p>
          @endif
          <div class="rsv-auth-acts">
            <a class="btn link" href="{{ route('login') }}">Masuk ke Halaman Login</a>
            <a class="btn link ghost" href="{{ route('register') }}">Daftar Akun Baru</a>
          </div>
          <p class="note" style="margin:.9rem 0 0">Setelah berhasil login, Anda akan langsung diarahkan kembali ke halaman reservasi ini.</p>
        </div>
      @else
      <form class="card rv-form" id="form" method="POST" action="{{ route('reservasi.store') }}" novalidate>
    @csrf
    <h2>Buat reservasi</h2>
    <p class="note" style="margin:.4rem 0 0">Atas nama <b>{{ auth()->user()->name }}</b> · {{ auth()->user()->phone }}</p>
    <div class="grid2">
      <div>
        <label for="jenis">Jenis kendaraan</label>
        <input id="jenis" type="text" value="Motor" readonly>
        <input type="hidden" name="jenis" value="motor">
      </div>
      <div>
        <label for="plat">Plat nomor</label>
        <input id="plat" name="plat" value="{{ old('plat') }}" placeholder="L 1234 AB" maxlength="12">
      </div>
    </div>

    <label id="lbl-kat">Kategori layanan</label>
    <div class="kat-pick" id="katPick" role="group" aria-labelledby="lbl-kat">
      <button type="button" class="slot" data-kat="umum" aria-pressed="{{ $selectedKategori === 'umum' ? 'true' : 'false' }}">
        <b>Layanan Umum</b>
        <small>Perawatan harian &amp; paket</small>
      </button>
      <button type="button" class="slot" data-kat="spesial" aria-pressed="{{ $selectedKategori === 'spesial' ? 'true' : 'false' }}">
        <b>Layanan Khusus</b>
        <small>Bore up, tune up, CVT, ECU</small>
      </button>
    </div>

    <label for="layanan">Pilih layanan</label>
    <select id="layanan" name="service_id" data-selected="{{ $selectedServiceId }}">
      @foreach($services->filter(fn ($s) => ($s->kategori === 'spesial' ? 'spesial' : 'umum') === $selectedKategori) as $s)
        <option value="{{ $s->id }}" @selected($selectedServiceId == $s->id)>{{ $s->nama }} – Rp{{ number_format($s->harga, 0, ',', '.') }}</option>
      @endforeach
    </select>

    <label for="tgl">Tanggal</label>
    <input id="tgl" name="tanggal" type="date" min="{{ today()->toDateString() }}" value="{{ old('tanggal', today()->toDateString()) }}">
    <label id="lbl-slot">Jam</label>
    <div class="slots" id="slots" role="group" aria-labelledby="lbl-slot" data-url="{{ route('reservasi.slots') }}" data-jam="{{ old('jam') }}"></div>
    <input type="hidden" name="jam" id="jam" value="{{ old('jam') }}">
    @if($isAdmin)
      <label id="lbl-metode">Metode pembayaran</label>
      <div class="kat-pick" id="metodePick" role="group" aria-labelledby="lbl-metode">
        <button type="button" class="slot" data-metode="qris" aria-pressed="{{ $selectedMethod === 'qris' ? 'true' : 'false' }}">
          <b>QRIS</b>
          <small>OVO, DANA, GoPay, M-Banking</small>
        </button>
        <button type="button" class="slot" data-metode="cash" aria-pressed="{{ $selectedMethod === 'cash' ? 'true' : 'false' }}">
          <b>Cash / Tunai</b>
          <small>Bayar langsung di bengkel</small>
        </button>
      </div>
      <input type="hidden" name="payment_method" id="payment_method" value="{{ $selectedMethod }}">
    @else
      <label>Metode pembayaran</label>
      <div class="rsv-pay-note" role="note">
        <b>QRIS</b> (OVO, DANA, GoPay, ShopeePay, M-Banking)
        <small>Cash / Tunai hanya bisa dilakukan melalui <b>admin / langsung di bengkel</b>.</small>
      </div>
      <input type="hidden" name="payment_method" id="payment_method" value="qris">
    @endif

    <label for="keluhan">Keluhan (opsional)</label>
    <textarea id="keluhan" name="keluhan" maxlength="500" placeholder="Contoh: mesin kasar saat dingin">{{ old('keluhan') }}</textarea>
    <p class="err" id="formErr" role="alert">@if($errors->any()){{ $errors->first() }}@endif</p>
      <button class="btn" type="submit">Kirim reservasi</button>
    </form>
    @endguest
    </div>

    <aside class="rv-side">
      <div class="rsv-warn" role="note" style="margin-top:0">
        <b>Perhatian sebelum reservasi</b>
        <ul>
          <li>Ubah jadwal berlaku saat status <b>Menunggu</b>, maksimal <b>{{ \App\Models\Reservation::MAX_UBAH_JADWAL }} kali</b>.</li>
          <li>Bayar online via <b>QRIS</b>; bayar <b>Cash</b> hanya bisa dilakukan melalui <b>admin / langsung di bengkel</b>.</li>
        </ul>
      </div>

      <div class="card rv-help">
        <h3>Butuh saran servis?</h3>
        <p>Belum yakin paket mana yang cocok untuk motor Anda? Cek daftar layanan atau tanya mekanik via WhatsApp.</p>
        <div class="rv-help-acts">
          <a class="btn sm ghost link" href="{{ route('layanan') }}">Lihat daftar layanan</a>
          <a class="btn sm link" href="https://wa.me/{{ $waNum }}?text={{ rawurlencode('Halo LED Speed, saya mau konsultasi sebelum reservasi.') }}" target="_blank" rel="noopener noreferrer">Tanya via WA</a>
        </div>
      </div>
    </aside>
  </div>
</section>

@auth
{{-- Modal konfirmasi pesanan sebelum lanjut ke halaman nota & scan QRIS --}}
<dialog class="rsv-confirm-modal" id="rsvConfirmModal" aria-labelledby="rsvConfirmTitle">
  <div class="rsv-confirm-in">
    <div class="rsv-confirm-ico" aria-hidden="true">
      <span class="rsv-dot d1"></span>
      <span class="rsv-dot d2"></span>
      <span class="rsv-dot d3"></span>
      <span class="rsv-dot d4"></span>
      <div class="rsv-check-circle">
        <svg viewBox="0 0 24 24"><path d="M9.55 17.65L4.3 12.4l1.4-1.4 3.85 3.85 8.75-8.75 1.4 1.4-10.15 10.15z"/></svg>
      </div>
    </div>

    <h3 id="rsvConfirmTitle">Buat Reservasi</h3>
    <p class="rsv-confirm-sub">Pastikan data kendaraan dan layanan yang Anda pilih valid dan sesuai.</p>

    <dl class="rsv-confirm-list">
      <div>
        <dt>Pelanggan</dt>
        <dd>{{ auth()->user()->name }}</dd>
      </div>
      <div>
        <dt>No. HP</dt>
        <dd>{{ auth()->user()->phone ?: '–' }}</dd>
      </div>
      <div>
        <dt>Kendaraan</dt>
        <dd id="cfKendaraan">–</dd>
      </div>
      <div>
        <dt>Kategori</dt>
        <dd id="cfKategori">–</dd>
      </div>
      <div>
        <dt>Layanan</dt>
        <dd id="cfLayanan">–</dd>
      </div>
      <div>
        <dt>Jadwal Servis</dt>
        <dd id="cfJadwal">–</dd>
      </div>
      <div id="cfKeluhanRow" hidden>
        <dt>Keluhan</dt>
        <dd id="cfKeluhan">–</dd>
      </div>
      <div>
        <dt>Pembayaran</dt>
        <dd id="cfMetode">QRIS (OVO, DANA, GoPay, ShopeePay, M-Banking)</dd>
      </div>
      <div class="is-total">
        <dt>Total Pembayaran</dt>
        <dd id="cfTotal">–</dd>
      </div>
    </dl>

    <label class="rsv-confirm-agree">
      <input type="checkbox" id="rsvConfirmAgree" checked>
      <span>Dengan mengklik <b>Pesan Sekarang</b>, saya memastikan data reservasi &amp; jadwal sudah sesuai.</span>
    </label>

    <div class="rsv-confirm-acts">
      <button type="button" class="btn" id="rsvConfirmSubmit">Pesan Sekarang!</button>
      <button type="button" class="btn ghost" id="rsvConfirmCancel">Batalkan</button>
    </div>
  </div>
</dialog>
@endauth
@endsection

@auth
@push('scripts')
<script>
  (function () {
    const allServices = @json($servicesJson);
    const pick = document.getElementById('katPick');
    const select = document.getElementById('layanan');
    if (!pick || !select) return;

    const renderOptions = (kat, keepId) => {
      const list = allServices.filter((s) => s.kategori === kat);
      select.innerHTML = '';
      if (list.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = 'Belum ada layanan di kategori ini';
        select.appendChild(opt);
        return;
      }
      list.forEach((s) => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = s.label;
        if (String(s.id) === String(keepId)) opt.selected = true;
        select.appendChild(opt);
      });
    };

    pick.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-kat]');
      if (!btn) return;
      const kat = btn.dataset.kat;
      pick.querySelectorAll('[data-kat]').forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
      renderOptions(kat, '');
    });

    const metodePick = document.getElementById('metodePick');
    const metodeInput = document.getElementById('payment_method');
    metodePick?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-metode]');
      if (!btn) return;
      const m = btn.dataset.metode === 'cash' ? 'cash' : 'qris';
      metodePick.querySelectorAll('[data-metode]').forEach((b) => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
      if (metodeInput) metodeInput.value = m;
    });

    const form = document.getElementById('form');
    const modal = document.getElementById('rsvConfirmModal');
    const errEl = document.getElementById('formErr');
    const agreeEl = document.getElementById('rsvConfirmAgree');
    const submitBtn = document.getElementById('rsvConfirmSubmit');
    const cancelBtn = document.getElementById('rsvConfirmCancel');

    if (form && modal && typeof modal.showModal === 'function') {
      const formatRupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');
      const formatTanggal = (iso) => {
        const parts = String(iso || '').split('-').map(Number);
        if (parts.length !== 3 || parts.some(Number.isNaN)) return iso;
        const dt = new Date(parts[0], parts[1] - 1, parts[2]);
        try {
          return new Intl.DateTimeFormat('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
          }).format(dt);
        } catch (e) {
          return iso;
        }
      };

      const setErr = (msg, focusEl) => {
        if (errEl) errEl.textContent = msg;
        if (focusEl && typeof focusEl.focus === 'function') focusEl.focus();
      };

      form.addEventListener('submit', (e) => {
        if (form.dataset.confirmed === '1') return;

        const platEl = document.getElementById('plat');
        const tglEl = document.getElementById('tgl');
        const jamEl = document.getElementById('jam');
        const keluhanEl = document.getElementById('keluhan');

        const plat = (platEl?.value || '').trim().toUpperCase();
        const serviceId = select.value;
        const tanggal = tglEl?.value || '';
        const jam = jamEl?.value || '';
        const keluhan = (keluhanEl?.value || '').trim();

        if (!plat) {
          e.preventDefault();
          setErr('Isi plat nomor kendaraan.', platEl);
          return;
        }
        if (!serviceId) {
          e.preventDefault();
          setErr('Pilih layanan terlebih dahulu.', select);
          return;
        }
        if (!tanggal) {
          e.preventDefault();
          setErr('Pilih tanggal servis.', tglEl);
          return;
        }
        if (!jam) {
          e.preventDefault();
          setErr('Pilih jam yang masih tersedia.', document.getElementById('slots'));
          return;
        }

        const svc = allServices.find((s) => String(s.id) === String(serviceId));
        if (!svc) return;

        e.preventDefault();
        setErr('');

        document.getElementById('cfKendaraan').textContent = 'Motor · ' + plat;
        document.getElementById('cfKategori').textContent = svc.kategori === 'spesial' ? 'Layanan Khusus' : 'Layanan Umum';
        document.getElementById('cfLayanan').textContent = svc.nama;
        document.getElementById('cfJadwal').textContent = formatTanggal(tanggal) + ', pukul ' + jam + ' WIB';
        const cfMetode = document.getElementById('cfMetode');
        if (cfMetode) {
          cfMetode.textContent = (metodeInput?.value === 'cash')
            ? 'Cash / Tunai (Bayar di Bengkel)'
            : 'QRIS (OVO, DANA, GoPay, ShopeePay, M-Banking)';
        }
        document.getElementById('cfTotal').textContent = formatRupiah(svc.harga);

        const keluhanRow = document.getElementById('cfKeluhanRow');
        if (keluhan) {
          document.getElementById('cfKeluhan').textContent = keluhan;
          keluhanRow.hidden = false;
        } else {
          keluhanRow.hidden = true;
        }

        if (agreeEl) agreeEl.checked = true;
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Pesan Sekarang!';
        }

        modal.showModal();
      });

      agreeEl?.addEventListener('change', () => {
        if (submitBtn) submitBtn.disabled = !agreeEl.checked;
      });

      cancelBtn?.addEventListener('click', () => modal.close());

      modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.close();
      });

      submitBtn?.addEventListener('click', () => {
        if (agreeEl && !agreeEl.checked) return;
        form.dataset.confirmed = '1';
        submitBtn.disabled = true;
        submitBtn.textContent = 'Memproses…';
        form.submit();
      });
    }
  })();
</script>
<script src="{{ asset('js/reservasi.js') }}"></script>
@endpush
@endauth
