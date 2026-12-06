@extends('layouts.app')
@section('title', 'Edit Produk')
@section('content')
<h2>Edit produk</h2>
<div class="card" style="margin-top:1rem">
  <form class="row" method="POST" action="{{ route('admin.produk.update.full', $product) }}" enctype="multipart/form-data" style="margin-top:0">
    @csrf @method('PUT')
    <div>
      <label for="kategori">Kategori</label>
      <select id="kategori" name="kategori" required>
        @foreach(\App\Models\Product::KATEGORI as $key => $label)
          <option value="{{ $key }}" @selected(old('kategori', $product->kategori) === $key)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div><label for="merek">Merek</label><input id="merek" name="merek" value="{{ old('merek', $product->merek) }}" required></div>
    <div><label for="nama">Nama produk</label><input id="nama" name="nama" value="{{ old('nama', $product->nama) }}" required></div>
    <div><label for="spesifikasi">Ukuran / spesifikasi</label><input id="spesifikasi" name="spesifikasi" value="{{ old('spesifikasi', $product->spesifikasi) }}"></div>
    <div><label for="harga">Harga (Rp)</label><input id="harga" name="harga" type="number" min="0" step="1000" value="{{ old('harga', $product->harga) }}" required></div>
    <div style="flex:1 1 100%">
      <label for="deskripsi">Deskripsi produk (opsional)</label>
      <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="1000" placeholder="Jelaskan keunggulan, kecocokan motor, atau detail produk...">{{ old('deskripsi', $product->deskripsi) }}</textarea>
    </div>
    <div>
      <label for="foto">Foto produk (JPG/PNG/WebP, maks 2 MB)</label>
      @if($product->foto)<img src="{{ asset($product->foto) }}" alt="" style="display:block;width:96px;height:96px;object-fit:cover;border-radius:8px;margin:.3rem 0">@endif
      <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
      @if($product->foto)<label style="display:flex;gap:.4rem;align-items:center;margin-top:.4rem"><input type="checkbox" name="hapus_foto" value="1" style="width:auto"> Hapus foto</label>@endif
    </div>
    <button class="btn sm" style="padding:.65rem 1rem" type="submit">Simpan</button>
    <a class="btn sm ghost link" style="padding:.65rem 1rem" href="{{ route('admin.produk') }}">Batal</a>
  </form>
  @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
</div>
@endsection
