@extends('layouts.app')
@section('title', 'Layanan')
@section('content')
<h2>Layanan &amp; harga</h2>
<div class="card" style="margin-top:1rem">
  <form class="row" method="POST" action="{{ route('admin.layanan.simpan') }}" style="margin-top:0">
    @csrf
    <div><label for="nama">Nama layanan</label><input id="nama" name="nama" value="{{ old('nama') }}" required></div>
    <div>
      <label for="kategori">Kategori</label>
      <select id="kategori" name="kategori" required>
        @foreach(\App\Models\Service::KATEGORI as $key => $label)
          <option value="{{ $key }}" @selected(old('kategori', 'umum') === $key)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div><label for="harga">Harga (Rp)</label><input id="harga" name="harga" type="number" min="0" step="1000" value="{{ old('harga') }}" required></div>
    <button class="btn sm" style="padding:.65rem 1rem" type="submit">Tambah layanan</button>
  </form>
  @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
  <div class="scroll">
    <table>
      <thead><tr><th>Layanan</th><th>Kategori</th><th>Harga</th><th>Status</th><th style="text-align:right">Aksi</th></tr></thead>
      <tbody>
        @forelse($services as $s)
          <tr>
            <td>{{ $s->nama }}</td>
            <td><span class="badge {{ $s->kategori === 'spesial' ? 's-Ditolak' : 's-Dikonfirmasi' }}">{{ $s->kategoriLabel() }}</span></td>
            <td>Rp{{ number_format($s->harga, 0, ',', '.') }}</td>
            <td><span class="badge {{ $s->is_active ? 's-Selesai' : 's-Dibatalkan' }}">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td style="text-align:right;white-space:nowrap">
              <form method="POST" action="{{ route('admin.layanan.toggle', $s) }}" style="display:inline">
                @csrf @method('PATCH')
                <button class="btn sm ghost" type="submit">{{ $s->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
              </form>
              <a class="btn sm ghost link" href="{{ route('admin.layanan.edit', $s) }}">Edit</a>
              <form method="POST" action="{{ route('admin.layanan.hapus', $s) }}" style="display:inline" onsubmit="return confirm('Hapus layanan ini?')">
                @csrf @method('DELETE')
                <button class="btn sm danger" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="5">Belum ada layanan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
