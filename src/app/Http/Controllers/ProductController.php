<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private const CATEGORIES = ['食品', '日用品', '家電', '本'];

    private function rules(): array
    {
        return [
            'name'        => 'required|max:255',
            'price'       => 'required|integer|min:0',
            'description' => 'nullable|max:1000',
            'stock'       => 'required|integer|min:0',
            'category'    => 'required|in:' . implode(',', self::CATEGORIES),
        ];
    }

    public function index()
    {
        $products = Product::latest()->paginate(10);
        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.create', ['categories' => self::CATEGORIES]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        Product::create($validated);
        return redirect()->route('products.index')->with('success', '商品を登録しました');
    }

    public function show(Product $product)
    {
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        return view('products.edit', ['product' => $product, 'categories' => self::CATEGORIES]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate($this->rules());
        $product->update($validated);
        return redirect()->route('products.show', $product)->with('success', '商品を更新しました');
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('products.index')->with('success', '商品を削除しました');
    }
}