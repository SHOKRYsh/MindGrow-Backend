<?php

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Store\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('created_at', 'desc')->paginate();
        return $this->respondOk($categories, 'Categories fetched successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $category = Category::create($request->only(['name', 'description']));

        return $this->respondOk($category, 'Category created successfully.');
    }

    public function show($id)
    {
        $category = Category::with('products')->find($id);

        if (!$category) {
            return $this->respondNotFound(null, 'Category not found.');
        }

        return $this->respondOk($category, 'Category fetched successfully.');
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'name'        => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $category->update($request->only(['name', 'description']));

        return $this->respondOk($category, 'Category updated successfully.');
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        $category->delete();

        return $this->respondOk(null, 'Category deleted successfully.');
    }
}
