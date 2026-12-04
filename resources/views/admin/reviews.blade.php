@extends('layouts.app')
@section('title', 'Ulasan')
@section('content')
<h2>Ulasan pelanggan</h2>
<div class="stats">
  <div class="card"><b>{{ $stats['total'] }}</b>Total ulasan</div>
  <div class="card"><b>{{ $stats['rata'] ? number_format($stats['rata'], 1, ',', '') : '–' }}</b>Rata-rata rating</div>
  <div class="card"><b>{{ $stats['disembunyikan'] }}</b>Disembunyikan</div>
</div>
<div class="card scroll">
  <table>
    <thead><tr><th>Tanggal</th><th>Pelanggan</th><th>Layanan</th><th>Rating</th><th>Ulasan</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @forelse($reviews as $v)
        <tr>
          <td>{{ $v->created_at->format('Y-m-d') }}</td>
          <td>{{ $v->user->name }}<br><small>{{ $v->reservation->kode }}</small></td>
          <td>{{ $v->service->nama }}</td>
          <td>@include('partials.stars', ['rating' => $v->rating])</td>
          <td>{{ $v->komentar ?: '–' }}</td>
          <td>{{ $v->is_visible ? 'Tampil' : 'Disembunyikan' }}</td>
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
        </tr>
      @empty
        <tr><td colspan="7"><div class="empty">Belum ada ulasan.</div></td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div style="margin-top:1rem">{{ $reviews->links() }}</div>
@endsection