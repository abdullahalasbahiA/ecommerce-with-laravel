<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Review;

class ReviewController extends Controller
{


    public function store(Request $request, Product $product)
    {
        // Check if user purchased the product
        $hasPurchased = auth()->user()
            ->payments()
            ->whereHas('items', fn($q) => $q->where('product_id', $product->id))
            ->exists();

        if (! $hasPurchased) {
            abort(403, 'You can only review products you purchased.');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $review = new Review($validated);
        $review->user_id = auth()->id();
        $review->product_id = $product->id;
        $review->save();

        return redirect()->back()->with('success', 'Review added successfully.');
    }
}
