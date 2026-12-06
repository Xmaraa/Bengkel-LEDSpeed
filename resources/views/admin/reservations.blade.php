@extends('layouts.app')
@section('title', 'Admin')
@section('content')
@php
  $authUser = auth()->user();
  $canManage = $authUser->canManageReservations();
  $isOwner = $authUser->isOwner();
@endphp
<div class="adm-sec-head" style="margin-top:0">
  <h2>{{ $isOwner ? 'Monitoring Owner' : 'Panel admin' }}</h2>
  <span class="m-badge {{ $isOwner ? 'm-qris' : 'm-cash' }}">{{ $authUser->roleLabel() }}</span>
</div>

@if($isOwner)
  <div class="rsv-warn" role="note" style="margin:.4rem 0 .8rem">
    <b>Mode Owner (Hanya Lihat):</b> Anda dapat melihat seluruh pendapatan, reservasi, layanan, produk, dan ulasan, namun tidak dapat mengubah, menambah, atau menghapus data.
  </div>
@endif

{{-- Ringkasan operasional --}}
<div class="kpi-grid kpi-grid-2">
  <div class="card kpi">
    <span class="kpi-lbl">Reservasi hari ini</span>
    <b>{{ $ringkasan['hari_ini'] }}</b>
    <small>{{ today()->translatedFormat('l, j F Y') }}</small>
  </div>
  <div class="card kpi kpi-warn">
    <span class="kpi-lbl">Menunggu konfirmasi</span>
    <b>{{ $ringkasan['menunggu'] }}</b>
    <small>Perlu ditinjau admin</small>
  </div>
</div>

{{-- Ringkasan total pendapatan (Keseluruhan, Cash, dan QRIS) --}}
<div class="kpi-grid kpi-rev">
  <div class="card kpi kpi-ok">
    <span class="kpi-lbl">Total pendapatan</span>
    <b>Rp{{ number_format($ringkasan['pembayaran_masuk'], 0, ',', '.') }}</b>
    <small>{{ $ringkasan['transaksi_lunas'] }} transaksi lunas (Cash &amp; QRIS)</small>
  </div>
  <div class="card kpi kpi-cash">
    <span class="kpi-lbl">Pendapatan Cash / Tunai</span>
    <b>Rp{{ number_format($ringkasan['pendapatan_cash'], 0, ',', '.') }}</b>
    <small>{{ $ringkasan['transaksi_cash'] }} transaksi lunas via Cash</small>
  </div>
  <div class="card kpi kpi-qris">
    <span class="kpi-lbl">Pendapatan QRIS</span>
    <b>Rp{{ number_format($ringkasan['pendapatan_qris'], 0, ',', '.') }}</b>
    <small>{{ $ringkasan['transaksi_qris'] }} transaksi lunas via QRIS</small>
  </div>
</div>

{{-- Statistik status lainnya --}}
<div class="stats">
  <div class="card"><b>{{ $stats['total'] }}</b>Total</div>
  <div class="card"><b>{{ $stats['dikonfirmasi'] }}</b>Dikonfirmasi</div>
  <div class="card"><b>{{ $stats['dikerjakan'] }}</b>Dikerjakan</div>
  <a class="card stat-link" href="{{ route('riwayat', ['tab' => 'selesai']) }}" title="Lihat reservasi selesai (lunas) di halaman Riwayat">
    <b>{{ $stats['selesai'] }}</b>Selesai (Lunas)
    <small style="display:block;color:var(--primary);font-size:.78rem;margin-top:.15rem">Lihat di Riwayat &rarr;</small>
  </a>
  <a class="card stat-link" href="{{ route('riwayat', ['tab' => 'belum-bayar']) }}" title="Lihat bukti reservasi yang belum dibayar / belum divalidasi">
    <b>{{ $stats['belum_bayar'] }}</b>Belum dibayar
    <small style="display:block;color:#c98a00;font-size:.78rem;margin-top:.15rem">Bukti Belum Bayar &rarr;</small>
  </a>
</div>

{{-- Filter metode pembayaran (khusus transaksi lunas aktif) --}}
<div class="adm-filters">
  <div class="adm-filter" role="group" aria-label="Filter metode pembayaran">
    <span class="adm-filter-lbl">Metode pembayaran:</span>
    <div class="chips">
      <a href="{{ route('admin.reservasi') }}" @if(!$methodFilter) aria-current="true" @endif>
        Semua Metode ({{ $hitungMetode['all'] }})
      </a>
      <a href="{{ route('admin.reservasi', ['metode' => 'cash']) }}" @if($methodFilter === 'cash') aria-current="true" @endif>
        Cash / Tunai ({{ $hitungMetode['cash'] }})
      </a>
      <a href="{{ route('admin.reservasi', ['metode' => 'qris']) }}" @if($methodFilter === 'qris') aria-current="true" @endif>
        QRIS ({{ $hitungMetode['qris'] }})
      </a>
    </div>
  </div>
</div>

@php
  $tabelKelompok = [];
  if ($methodFilter !== 'qris') {
      $tabelKelompok[] = [
          'id' => 'cash',
          'judul' => 'Pembayaran Cash / Tunai',
          'badge' => 'm-cash',
          'items' => $reservationsCash,
          'empty' => 'Belum ada reservasi lunas aktif dengan metode Cash / Tunai',
      ];
  }
  if ($methodFilter !== 'cash') {
      $tabelKelompok[] = [
          'id' => 'qris',
          'judul' => 'Pembayaran QRIS',
          'badge' => 'm-qris',
          'items' => $reservationsQris,
          'empty' => 'Belum ada reservasi lunas aktif dengan metode QRIS',
      ];
  }
@endphp

@foreach($tabelKelompok as $grp)
  <section class="adm-sec">
    <div class="adm-sec-head">
      <h3>
        <span class="m-badge {{ $grp['badge'] }}">{{ $grp['judul'] }}</span>
        <small>{{ $grp['items']->count() }} reservasi lunas aktif</small>
      </h3>
      <small class="adm-sec-note">
        Hanya menampilkan reservasi <b>Lunas</b>. Data <a href="{{ route('riwayat', ['tab' => 'selesai']) }}">Selesai</a> &amp; <a href="{{ route('riwayat', ['tab' => 'belum-bayar']) }}">Belum dibayar</a> ada di halaman Riwayat.
      </small>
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
            <th>Pembayaran</th>
            <th>Status</th>
            @if($canManage)<th></th>@endif
          </tr>
        </thead>
        <tbody>
          @forelse($grp['items'] as $r)
            <tr>
              <td>{{ $r->kode }}</td>
              <td>{{ $r->user->name }}<br><small>{{ $r->user->phone }}</small></td>
              <td>{{ ucfirst($r->vehicle->jenis) }}<br><small>{{ $r->vehicle->plat_nomor }}</small></td>
              <td>{{ $r->service->nama }}<br><small>Rp{{ number_format($r->nominalBayar(), 0, ',', '.') }}</small></td>
              <td>{{ $r->tanggal->format('Y-m-d') }}<br><small>{{ $r->jam }} WIB</small></td>
              <td>
                <span class="badge p-{{ $r->payment_status }}">{{ $r->paymentLabel() }}</span>
                <div style="margin-top:.25rem">
                  <a class="nota-link" href="{{ route('riwayat.nota', $r) }}">Lihat nota</a>
                </div>
              </td>
              <td>
                @if($canManage)
                  <form method="POST" action="{{ route('admin.reservasi.status', $r) }}">
                    @csrf @method('PATCH')
                    <select name="status" aria-label="Status {{ $r->kode }}" onchange="this.form.submit()">
                      @foreach($statuses as $s)<option value="{{ $s }}" @selected($r->status === $s)>{{ ucfirst($s) }}</option>@endforeach
                    </select>
                  </form>
                @else
                  <span class="badge s-{{ ucfirst($r->status) }}">{{ ucfirst($r->status) }}</span>
                @endif
              </td>
              @if($canManage)
                <td>
                  <form method="POST" action="{{ route('admin.reservasi.hapus', $r) }}" onsubmit="return confirm('Hapus reservasi ini?')">
                    @csrf @method('DELETE')
                    <button class="btn sm danger" type="submit">Hapus</button>
                  </form>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="{{ $canManage ? 8 : 7 }}"><div class="empty">{{ $grp['empty'] }}.</div></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endforeach
@endsection
