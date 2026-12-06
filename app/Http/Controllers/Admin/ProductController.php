<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::orderBy('kategori')->orderBy('merek')->orderBy('nama')->get();

        return view('admin.products', compact('products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::in(array_keys(Product::KATEGORI))],
            'merek' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:120'],
            'spesifikasi' => ['nullable', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'integer', 'min:0'],
        ]);
        Product::create($data);

        return back()->with('ok', 'Produk ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('admin.product-edit', compact('product'));
    }

    public function updateFull(Request $request, Product $product)
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::in(array_keys(Product::KATEGORI))],
            'merek' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:120'],
            'spesifikasi' => ['nullable', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga' => ['required', 'integer', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);
        $data = Arr::except($data, ['foto']);

        if ($request->hasFile('foto')) {
            $this->hapusFoto($product);
            $file = $request->file('foto');
            $nama = uniqid('p'.$product->id.'_').'.'.$file->extension();
            $file->move(public_path('uploads/produk'), $nama);
            $data['foto'] = 'uploads/produk/'.$nama;
        } elseif ($request->boolean('hapus_foto')) {
            $this->hapusFoto($product);
            $data['foto'] = null;
        }

        $product->update($data);

        return redirect()->route('admin.produk')->with('ok', 'Produk diperbarui.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['harga' => ['required', 'integer', 'min:0']]);
        $product->update($data);

        return back()->with('ok', 'Harga diperbarui.');
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('ok', 'Status produk diperbarui.');
    }

    public function destroy(Product $product)
    {
        $this->hapusFoto($product);
        $product->delete();

        return back()->with('ok', 'Produk dihapus.');
    }

    private function hapusFoto(Product $product): void
    {
        if ($product->foto && is_file(public_path($product->foto))) {
            @unlink(public_path($product->foto));
        }
    }
} // halo dipa//