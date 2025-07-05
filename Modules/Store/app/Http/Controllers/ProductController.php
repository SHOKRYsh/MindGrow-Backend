<?php

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Store\Models\Product;
use Modules\Store\Models\Store;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['store','reviews'])->where('is_active', true);

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('created_at', 'desc')->paginate();

        return $this->respondOk($products, 'Products fetched successfully.');
    }

    public function store(Request $request)
    {
        $store = Store::where('user_id', Auth::id())->firstOrFail();
        if ( !$store->is_active) {
           return $this->respondNotFound(null,'Your store is not active yet. Please contact admin.');
        }
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'category_id' => 'nullable|exists:categories,id',
        ]);

        $data = $request->only(['name', 'description', 'price', 'stock','category_id']);
        $data['store_id'] = $store->id;

        if ($request->hasFile('image')) {
            $imageName = 'Product_' . time() . '.' . $request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs('Products', $imageName, 'public');
            $data['image'] = Storage::url($path);
        }

        $product = Product::create($data);

        return $this->respondOk($product, 'Product created successfully.');
    }

    public function show($id)
    {
        $product = Product::with(['store','category'])->find($id);

        if (!$product) {
            return $this->respondNotFound(null, 'Product not found.');
        }

        return $this->respondOk($product, 'Product fetched successfully.');
    }

    public function update(Request $request, $id)
    {
        $store = Store::where('user_id', Auth::id())->firstOrFail();
        $product = Product::where('store_id', $store->id)->findOrFail($id);

        $request->validate([
            'name'        => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'nullable|numeric|min:0',
            'stock'       => 'nullable|integer|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'category_id' => 'nullable|exists:categories,id',
            'is_active'   => 'nullable|boolean',
        ]);

        $product->update($request->only(['name', 'description', 'price', 'stock','category_id','is_active']));

        if ($request->hasFile('image')) {
            $imageName = 'Product_' . time() . '.' . $request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs('Products', $imageName, 'public');
            $product->image = Storage::url($path);
            $product->save();
        }

        return $this->respondOk($product, 'Product updated successfully.');
    }

    public function destroy($id)
    {
        $store = Store::where('user_id', Auth::id())->firstOrFail();
        $product = Product::where('store_id', $store->id)->findOrFail($id);

        $product->delete();

        return $this->respondOk(null, 'Product deleted successfully.');
    }
}
