@extends('layouts.app')
@section('title', 'Reservasi')
@section('content')
@php
  $isAdmin = auth()->user()?->isAdmin();
  $selectedServiceId = old('service_id', request('service'));
  $selectedService = $services->firstWhere('id', (int) $selectedServiceId);
  $selectedKategori = $selectedService?->kategori === 'spesial' ? 'spesial' : 'umum';
  $selectedMethod = ($isAdmin && old('payment_method', 'qris') === 'cash') ? 'cash' : 'qris';
  $servicesJson = $services->map(fn ($s) => [
      'id' => $s->id,
      'kategori' => $s->kategori === 'spesial' ? 'spesial' : 'umum',
      'nama' => $s->nama,
      'harga' => (int) $s->harga,
      'label' => $s->nama.' – Rp'.number_format($s->harga, 0, ',', '.'),
  ])->values();
@endphp
<div class="hero">
  <div>
    <h1>Pilih jam servis. Garasi siap tancap gas.</h1>
    <p class="lead">Booking layanan dan jadwal dalam satu form. Slot yang penuh otomatis tidak bisa dipilih.</p>
    <ul class="facts">
      <li><b>Senin–Sabtu</b>, 08.00–16.00 WIB</li>
      <li><b>{{ \App\Models\Reservation::KUOTA }} motor</b> per jam (kuota slot)</li>
      <li><b>Minggu</b> tutup</li>
    </ul>
    <div class="rsv-warn" role="note">
      <b>Perhatian sebelum reservasi:</b>
      <ul>
        <li>Ubah tanggal atau sesi hanya dapat dilakukan saat status masih <b>Menunggu</b>, maksimal <b>{{ \App\Models\Reservation::MAX_UBAH_JADWAL }} kali</b> ganti sesi.</li>
        <li>Pembayaran online melalui <b>QRIS</b>. Jika ingin membayar <b>Cash / Tunai</b>, hanya bisa dilakukan melalui <b>admin / langsung di bengkel</b>.</li>
      </ul>
    </div>
  </div>
  <form class="card" id="form" method="POST" action="{{ route('reservasi.store') }}" novalidate>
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
      <div class="rsv-warn" role="note" style="margin:.25rem 0 0;padding:.7rem .85rem">
        <b>QRIS (OVO, DANA, GoPay, ShopeePay, M-Banking)</b>
        <p style="margin:.25rem 0 0;color:var(--muted);font-size:.86rem">
          Jika ingin membayar <b>Cash / Tunai</b>, pembayaran hanya bisa dilakukan melalui <b>admin / langsung di bengkel</b>.
        </p>
      </div>
      <input type="hidden" name="payment_method" id="payment_method" value="qris">
    @endif

    <label for="keluhan">Keluhan (opsional)</label>
    <textarea id="keluhan" name="keluhan" maxlength="500" placeholder="Contoh: mesin kasar saat dingin">{{ old('keluhan') }}</textarea>
    <p class="err" id="formErr" role="alert">@if($errors->any()){{ $errors->first() }}@endif</p>
    <button class="btn" type="submit">Kirim reservasi</button>
  </form>
</div>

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
@endsection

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
