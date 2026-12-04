<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::with(['user', 'service', 'reservation'])->latest()->paginate(20);

        $stats = [
            'total' => Review::count(),
            'rata' => Review::where('is_visible', true)->avg('rating'),
            'dibalas' => Review::whereNotNull('balasan_admin')->count(),
            'disembunyikan' => Review::where('is_visible', false)->count(),
        ];

        return view('admin.reviews', compact('reviews', 'stats'));
    }

    public function reply(Request $request, Review $review)
    {
        $data = $request->validate([
            'balasan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'balasan_admin.max' => 'Balasan maksimal 1000 karakter.',
        ]);

        $teks = filled($data['balasan_admin'] ?? null) ? trim($data['balasan_admin']) : null;

        $review->update([
            'balasan_admin' => $teks,
            'balasan_at' => $teks ? now() : null,
        ]);

        return back()->with('ok', $teks ? 'Balasan admin tersimpan.' : 'Balasan admin dihapus.');
    }

    public function toggle(Review $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with('ok', $review->is_visible ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan.');
    }

    public function destroy(Review $review)
    {
        if ($review->foto && is_file(public_path($review->foto))) {
            @unlink(public_path($review->foto));
        }
        $review->delete();

        return back()->with('ok', 'Ulasan dihapus.');
    }
}
