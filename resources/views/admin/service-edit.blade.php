@extends('layouts.app')
@section('title', 'Edit Layanan')
@section('content')
<h2>Edit layanan</h2>
<div class="card" style="margin-top:1rem">
  <form class="row" method="POST" action="{{ route('admin.layanan.update', $service) }}" style="margin-top:0">
    @csrf @method('PUT')
    <div><label for="nama">Nama layanan</label><input id="nama" name="nama" value="{{ old('nama', $service->nama) }}" required></div>
    <div>
      <label for="kategori">Kategori</label>
      <select id="kategori" name="kategori" required>
        @foreach(\App\Models\Service::KATEGORI as $key => $label)
          <option value="{{ $key }}" @selected(old('kategori', $service->kategori ?? 'umum') === $key)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div><label for="harga">Harga (Rp)</label><input id="harga" name="harga" type="number" min="0" step="1000" value="{{ old('harga', $service->harga) }}" required></div>
    <div style="flex:1 1 100%">
      <label for="deskripsi">Deskripsi layanan (opsional)</label>
      <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000" placeholder="Jelaskan cakupan pengerjaan, manfaat, atau detail layanan...">{{ old('deskripsi', $service->deskripsi) }}</textarea>
    </div>
    <button class="btn sm" style="padding:.65rem 1rem" type="submit">Simpan</button>
    <a class="btn sm ghost link" style="padding:.65rem 1rem" href="{{ route('admin.layanan') }}">Batal</a>
  </form>
  @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
</div>
@endsection
