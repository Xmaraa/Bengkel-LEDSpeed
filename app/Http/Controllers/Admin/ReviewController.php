<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::with(['user', 'service', 'reservation'])->latest()->paginate(20);

        $stats = [
            'total' => Review::count(),
            'rata' => Review::where('is_visible', true)->avg('rating'),
            'disembunyikan' => Review::where('is_visible', false)->count(),
        ];

        return view('admin.reviews', compact('reviews', 'stats'));
    }

    public function toggle(Review $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with('ok', $review->is_visible ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('ok', 'Ulasan dihapus.');
    }
}