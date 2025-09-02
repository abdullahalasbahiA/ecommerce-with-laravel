<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Color;
use App\Models\Feature;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{

    public function index()
    {
        return view('products.index', [
            'products' => Product::all(),
            'features' => Feature::all(),
        ]);
    }

    // Reflection: I am using route model binding (Product $product) which already gives me the product instance
    // [no need for calling Product::find() again]
    public function show(Product $product)
    {
        $userRating = auth()->check()
            ? $product->ratings()->where('user_id', auth()->id())->first()
            : null;

        return view('products.show', compact('product', 'userRating'));
    }

    public function create()
    {
        return view('products.create', [
            'brands' => Brand::all(),
            'types' => ProductType::all(),
            'features' => Feature::all(),
            'colors' => Color::all()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'brand_id' => 'required|exists:brands,id',
            'features' => 'nullable|array',
            'features.*' => 'exists:features,id'
        ]);

        // Handle image upload
        $imagePath = $request->file('image')->store('products', 'public');

        // Create product (ensure features is in $fillable)
        // Create the product
        $product = Product::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'stock_quantity' => $validated['stock_quantity'] ?? 0,
            'image_url' => $imagePath,

        ]);

        // Attach features if they exist
        if ($request->has('features')) {
            $product->features()->sync($request->features);
        }

        Mail::to(auth()->user()->email)->send(new \App\Mail\PostMail(['name' => $product->name, 'title' => 'New Product Created']));

        return redirect()->route('products.index')
            ->with('success', 'Product created successfully');
    }

    public function edit(Product $product)
    {
        $features = Feature::all();
        return view('products.edit', compact('product', 'features'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'features' => 'nullable|array',
            'features.*' => 'exists:features,id'
        ]);

        $updateData = [
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
        ];

        $product->features()->sync($validated['features'] ?? []);

        // Handle new image upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($product->image_url && Storage::disk('public')->exists($product->image_url)) {
                Storage::disk('public')->delete($product->image_url);
            }

            // Store new image
            $updateData['image_url'] = $request->file('image')->store('products', 'public');
        }

        $product->update($updateData);

        return redirect()->route('products.show', $product->id)
            ->with('success', 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        // Delete the image from storage
        if ($product->image_url && Storage::disk('public')->exists($product->image_url)) {
            Storage::disk('public')->delete($product->image_url);
        }

        // Delete the product from database
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully');
    }

    public function search(Request $request)
    {
        $query = Product::latest()->with(['features']);

        if ($request->filled('features')) {
            $query->whereHas('features', function ($q) use ($request) {
                $q->whereIn('features.id', $request->features);
            }, '>=', count($request->features));
        }

        if ($request->filled('price_min')) {
            $query->where('price', '>=', $request->price_min);
        }

        if ($request->filled('price_max')) {
            $query->where('price', '<=', $request->price_max);
        }

        $products = $query->paginate(10); // Use normal paginate()

        return response()->json([
            'data' => $products->items(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
        ]);
    }
}
