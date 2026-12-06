@extends('layouts.app')
@section('title', 'Riwayat')
@section('main_class', 'wide')
@section('content')
@if($isAdminRiwayat ?? false)
  @php
    $canManage = auth()->user()->canManageReservations();
    $isOwner = auth()->user()->isOwner();
  @endphp
  <section class="ly-head ly-hero">
    @include('partials.hero-media')
    <div class="wrap rv-head-row">
      <div>
        <p class="eyebrow">{{ $isOwner ? 'Mode Owner · Hanya Lihat' : 'Arsip Operasional' }}</p>
        <h1>{{ $activeTab === 'belum-bayar' ? 'Riwayat belum dibayar / belum divalidasi' : 'Riwayat reservasi selesai' }}</h1>
        <p class="lead">
          @if($activeTab === 'belum-bayar')
            Bukti transaksi Cash maupun QRIS yang belum lunas.{{ $canManage ? ' Validasi tunai langsung dari tombol di tabel.' : '' }}
          @else
            Arsip reservasi berstatus Selesai dan Lunas dari Panel Admin.
          @endif
        </p>
      </div>
      <a class="btn sm ghost-dark link" href="{{ route('admin.reservasi') }}">&larr; {{ $isOwner ? 'Panel Owner' : 'Panel Admin' }}</a>
    </div>
  </section>

  <section class="rv-body">
  <div class="wrap">

  {{-- Tab utama Riwayat Admin: Selesai (Lunas) vs Belum Dibayar --}}
  <div class="adm-filters" style="margin-top:0">
    <div class="adm-filter" role="tablist" aria-label="Kategori riwayat admin">
      <span class="adm-filter-lbl">Kategori riwayat:</span>
      <div class="chips">
        <a href="{{ route('riwayat', array_filter(['tab' => 'selesai', 'metode' => $methodFilter])) }}" @if($activeTab === 'selesai') aria-current="true" @endif>
          Selesai &amp; Lunas ({{ $hitungTab['selesai'] }})
        </a>
        <a href="{{ route('riwayat', array_filter(['tab' => 'belum-bayar', 'metode' => $methodFilter])) }}" @if($activeTab === 'belum-bayar') aria-current="true" @endif>
          Belum Dibayar ({{ $hitungTab['belum_bayar'] }})
        </a>
      </div>
    </div>

    <div class="adm-filter" role="group" aria-label="Filter metode pembayaran riwayat">
      <span class="adm-filter-lbl">Filter metode:</span>
      <div class="chips">
        <a href="{{ route('riwayat', ['tab' => $activeTab]) }}" @if(!$methodFilter) aria-current="true" @endif>
          Semua ({{ $hitungMetode['all'] }})
        </a>
        <a href="{{ route('riwayat', ['tab' => $activeTab, 'metode' => 'cash']) }}" @if($methodFilter === 'cash') aria-current="true" @endif>
          Cash / Tunai ({{ $hitungMetode['cash'] }})
        </a>
        <a href="{{ route('riwayat', ['tab' => $activeTab, 'metode' => 'qris']) }}" @if($methodFilter === 'qris') aria-current="true" @endif>
          QRIS ({{ $hitungMetode['qris'] }})
        </a>
      </div>
    </div>
  </div>

  @if($activeTab === 'belum-bayar')
    <div class="rsv-warn" role="note" style="margin:.4rem 0 1rem">
      <b>Arsip belum lunas:</b> Menyimpan bukti transaksi Cash/QRIS yang belum tervalidasi agar tetap bisa dicek dan ditandai lunas sewaktu-waktu.
    </div>

    <div class="card scroll">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Pelanggan</th>
            <th>Kendaraan</th>
            <th>Layanan</th>
            <th>Jadwal</th>
            <th>Metode</th>
            <th>Pembayaran</th>
            <th>Status</th>
            @if($canManage)<th></th>@endif
          </tr>
        </thead>
        <tbody>
          @forelse($riwayatBelumBayar as $r)
            @php
              $bisaValidasiCash = $canManage && ! in_array($r->status, ['ditolak', 'dibatalkan'], true);
              $bisaBayarQris = $canManage && in_array($r->status, ['menunggu', 'dikonfirmasi'], true);
            @endphp
            <tr>
              <td>{{ $r->kode }}</td>
              <td>{{ $r->user->name }}<br><small>{{ $r->user->phone }}</small></td>
              <td>{{ ucfirst($r->vehicle->jenis) }}<br><small>{{ $r->vehicle->plat_nomor }}</small></td>
              <td>{{ $r->service->nama }}<br><small>Rp{{ number_format($r->nominalBayar(), 0, ',', '.') }}</small></td>
              <td>{{ $r->tanggal->format('Y-m-d') }}<br><small>{{ $r->jam }} WIB</small></td>
              <td>
                <span class="m-badge {{ $r->payment_method === 'cash' ? 'm-cash' : 'm-qris' }}">
                  {{ $r->payment_method === 'cash' ? 'Cash / Tunai' : 'QRIS' }}
                </span>
              </td>
              <td>
                <span class="badge p-{{ $r->payment_status }}">{{ $r->paymentLabel() }}</span>
                @if($bisaValidasiCash)
                  <div style="display:flex;flex-wrap:wrap;gap:.35rem;margin-top:.35rem;align-items:center">
                    <form method="POST" action="{{ route('admin.reservasi.cash', $r) }}" onsubmit="return confirm('Validasi pembayaran Cash untuk {{ $r->kode }} sebagai LUNAS?')">
                      @csrf @method('PATCH')
                      <button class="btn sm" type="submit">Validasi Cash</button>
                    </form>
                    @if($bisaBayarQris)
                      <a class="btn sm ghost link" href="{{ route('riwayat.pembayaran', $r) }}">Bayar QRIS</a>
                    @endif
                  </div>
                @endif
              </td>
              <td><span class="badge s-{{ ucfirst($r->status) }}">{{ ucfirst($r->status) }}</span></td>
              @if($canManage)
                <td>
                  <form method="POST" action="{{ route('admin.reservasi.hapus', $r) }}" onsubmit="return confirm('Hapus permanen data reservasi {{ $r->kode }}?')">
                    @csrf @method('DELETE')
                    <button class="btn sm danger" type="submit">Hapus</button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="{{ $canManage ? 9 : 8 }}"><div class="empty">Tidak ada reservasi yang belum dibayar{{ $methodFilter ? ' dengan metode '.($methodFilter === 'cash' ? 'Cash / Tunai' : 'QRIS') : '' }}.</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @else
    <div class="card scroll">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Pelanggan</th>
            <th>Kendaraan</th>
            <th>Layanan</th>
            <th>Jadwal</th>
            <th>Metode</th>
            <th>Pembayaran</th>
            <th>Status</th>
            @if($canManage)<th></th>@endif
          </tr>
        </thead>
        <tbody>
          @forelse($riwayatSelesai as $r)
            <tr>
              <td>{{ $r->kode }}</td>
              <td>{{ $r->user->name }}<br><small>{{ $r->user->phone }}</small></td>
              <td>{{ ucfirst($r->vehicle->jenis) }}<br><small>{{ $r->vehicle->plat_nomor }}</small></td>
              <td>{{ $r->service->nama }}<br><small>Rp{{ number_format($r->nominalBayar(), 0, ',', '.') }}</small></td>
              <td>{{ $r->tanggal->format('Y-m-d') }}<br><small>{{ $r->jam }} WIB</small></td>
              <td>
                <span class="m-badge {{ $r->payment_method === 'cash' ? 'm-cash' : 'm-qris' }}">
                  {{ $r->payment_method === 'cash' ? 'Cash / Tunai' : 'QRIS' }}
                </span>
              </td>
              <td>
                <span class="badge p-{{ $r->payment_status }}">{{ $r->paymentLabel() }}</span>
                <div style="margin-top:.25rem">
                  <a class="nota-link" href="{{ route('riwayat.nota', $r) }}">Lihat nota</a>
                </div>
              </td>
              <td><span class="badge s-Selesai">Selesai</span></td>
              @if($canManage)
                <td>
                  <form method="POST" action="{{ route('admin.reservasi.hapus', $r) }}" onsubmit="return confirm('Hapus riwayat reservasi ini?')">
                    @csrf @method('DELETE')
                    <button class="btn sm danger" type="submit">Hapus</button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="{{ $canManage ? 9 : 8 }}"><div class="empty">Belum ada reservasi selesai yang lunas{{ $methodFilter ? ' dengan metode '.($methodFilter === 'cash' ? 'Cash / Tunai' : 'QRIS') : '' }}.</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @endif

  @if($reservations->isNotEmpty())
    <h3 style="margin-top:2rem">Reservasi aktif saya (Lunas)</h3>
    <div class="list" style="margin-top:.8rem">
  @endif
@else
<section class="ly-head ly-hero">
  @include('partials.hero-media')
  <div class="wrap rv-head-row">
    <div>
      <p class="eyebrow">LED Speed #9thGarage</p>
      <h1>Riwayat <span>Reservasi</span></h1>
      <p class="lead">Pantau status pengerjaan, ubah jadwal, cetak nota, atau beri ulasan servis motor Anda.</p>
    </div>
    @unless(auth()->user()->isOwner())
      <a class="btn sm link" href="{{ route('reservasi.create') }}">+ Buat reservasi</a>
    @endunless
  </div>
</section>
<section class="rv-body">
<div class="wrap">
<div class="list">
@endif
@if(!($isAdminRiwayat ?? false) || $reservations->isNotEmpty())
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
          @if($r->payment_method === 'cash')
            <a class="btn sm ghost link" href="{{ route('riwayat.pembayaran', $r) }}">Detail Pembayaran</a>
            <form method="POST" action="{{ route('riwayat.bayar', $r) }}">
              @csrf
              <button class="btn sm" type="submit">Bayar QRIS</button>
            </form>
          @elseif($r->snap_token)
            <a class="btn sm link" href="{{ route('riwayat.pembayaran', $r) }}">Bayar QRIS</a>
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
@endif
</div>
</section>
@endsection
