<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Product list',
            'data' => Product::with('category')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'category_id' => ['required', 'exists:categories,id'],
        ]);

        $product = Product::create([
            'name' => $request->name,
            'image' => $request->image ?? null,
            'description' => $request->description ?? null,
            'price' => $request->price,
            'stock' => $request->stock ?? 0,
            'category_id' => $request->category_id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product created',
            'data' => $product,
        ], 201);
    }

    public function show($id)
    {
        $product = Product::with('category')->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Product detail',
            'data' => $product,
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $user = $request->user();

        if (!$user) {
            throw new AuthorizationException('Forbidden');
        }

        // owner or admin
        if ($product->user_id !== $user->id && (!method_exists($user, 'isAdmin') || !$user->isAdmin())) {
            throw new AuthorizationException('Forbidden');
        }

        $this->validate($request, [
            'name' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'category_id' => ['sometimes', 'exists:categories,id'],
        ]);

        $product->update($request->only(['name', 'image', 'description', 'price', 'stock', 'category_id']));

        return response()->json([
            'success' => true,
            'message' => 'Product updated',
            'data' => $product->fresh(),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $user = $request->user();

        if (!$user) {
            throw new AuthorizationException('Forbidden');
        }

        // owner or admin
        if ($product->user_id !== $user->id && (!method_exists($user, 'isAdmin') || !$user->isAdmin())) {
            throw new AuthorizationException('Forbidden');
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted',
        ]);
    }
}
