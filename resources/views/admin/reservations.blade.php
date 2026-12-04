@extends('layouts.app')
@section('title', 'Admin')
@section('content')
<h2>Panel admin</h2>

{{-- Ringkasan utama dashboard --}}
<div class="kpi-grid">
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
  <div class="card kpi kpi-ok">
    <span class="kpi-lbl">Total pembayaran masuk</span>
    <b>Rp{{ number_format($ringkasan['pembayaran_masuk'], 0, ',', '.') }}</b>
    <small>{{ $ringkasan['transaksi_lunas'] }} transaksi lunas</small>
  </div>
</div>

{{-- Statistik status lainnya --}}
<div class="stats">
  @foreach($stats as $label => $n)
    <div class="card"><b>{{ $n }}</b>{{ ucfirst($label) }}</div>
  @endforeach
</div>

{{-- Filter status pembayaran --}}
<div class="adm-filter" role="group" aria-label="Filter status pembayaran">
  <span class="adm-filter-lbl">Filter pembayaran:</span>
  <div class="chips">
    <a href="{{ route('admin.reservasi') }}" @if(!$paymentFilter) aria-current="true" @endif>
      Semua ({{ $hitungBayar['all'] }})
    </a>
    @foreach($paymentStatuses as $key => $label)
      <a href="{{ route('admin.reservasi', ['pembayaran' => $key]) }}" @if($paymentFilter === $key) aria-current="true" @endif>
        {{ $label }} ({{ $hitungBayar[$key] ?? 0 }})
      </a>
    @endforeach
  </div>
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
        <th></th>
      </tr>
    </thead>
    <tbody>
      @forelse($reservations as $r)
        <tr>
          <td>{{ $r->kode }}</td>
          <td>{{ $r->user->name }}<br><small>{{ $r->user->phone }}</small></td>
          <td>{{ ucfirst($r->vehicle->jenis) }}<br><small>{{ $r->vehicle->plat_nomor }}</small></td>
          <td>{{ $r->service->nama }}<br><small>Rp{{ number_format($r->nominalBayar(), 0, ',', '.') }}</small></td>
          <td>{{ $r->tanggal->format('Y-m-d') }}<br><small>{{ $r->jam }} WIB</small></td>
          <td>
            <span class="badge p-{{ $r->payment_status }}">{{ $r->paymentLabel() }}</span>
            @if($r->payment_status === 'paid')
              <div><small style="color:var(--muted)">{{ $r->payment_method === 'cash' ? 'Cash / Tunai' : 'QRIS' }}</small></div>
              <div style="margin-top:.25rem">
                <a class="nota-link" href="{{ route('riwayat.nota', $r) }}">Lihat nota</a>
              </div>
            @elseif(! in_array($r->status, ['ditolak', 'dibatalkan'], true))
              <form method="POST" action="{{ route('admin.reservasi.cash', $r) }}" style="margin-top:.35rem" onsubmit="return confirm('Tandai reservasi {{ $r->kode }} sebagai LUNAS (Cash / Tunai di bengkel)?')">
                @csrf @method('PATCH')
                <button class="btn sm ghost" type="submit">Bayar Cash</button>
              </form>
            @endif
          </td>
          <td>
            <form method="POST" action="{{ route('admin.reservasi.status', $r) }}">
              @csrf @method('PATCH')
              <select name="status" aria-label="Status {{ $r->kode }}" onchange="this.form.submit()">
                @foreach($statuses as $s)<option value="{{ $s }}" @selected($r->status === $s)>{{ ucfirst($s) }}</option>@endforeach
              </select>
            </form>
          </td>
          <td>
            <form method="POST" action="{{ route('admin.reservasi.hapus', $r) }}" onsubmit="return confirm('Hapus reservasi ini?')">
              @csrf @method('DELETE')
              <button class="btn sm danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="8"><div class="empty">Belum ada reservasi{{ $paymentFilter ? ' dengan status pembayaran '.strtolower($paymentStatuses[$paymentFilter]) : ' masuk' }}.</div></td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
