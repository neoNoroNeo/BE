<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Http\Requests\Api\V1\Product\StoreProductRequest;
use App\Http\Requests\Api\V1\Product\UpdateProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\ProductCollection;
use App\Helpers\FileUploadHelper;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['user', 'category']);

        // filtering
        if ($name = $request->query('name')) {
            $query->where('name', 'like', "%{$name}%");
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!is_null($min = $request->query('price_min'))) {
            $query->where('price', '>=', $min);
        }

        if (!is_null($max = $request->query('price_max'))) {
            $query->where('price', '<=', $max);
        }

        if ($request->query('in_stock') === 'true') {
            $query->where('stock', '>', 0);
        }

        if ($cat = $request->query('category_id')) {
            $query->where('category_id', $cat);
        }

        // sorting
        if ($sort = $request->query('sort')) {
            $order = strtolower($request->query('order', 'asc')) === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sort, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $isPaginated = $request->query('isPaginated', 'true') !== 'false';

        if (!$isPaginated) {
            $items = $query->get();
            return (new ProductCollection($items))->response()->setStatusCode(200);
        }

        $limit = (int) $request->query('limit', 10);
        $paginator = $query->paginate($limit)->appends($request->query());

        return (new ProductCollection($paginator))->response()->setStatusCode(200);
    }

    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        // Check if request has image file
        if ($request->hasFile('image')) {
            $data['image'] = FileUploadHelper::upload($request->file('image'), 'products', 'product');
        }

        $product = Product::create($data);

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product->load(['user', 'category'])),
        ], 201);
    }

    public function show($id)
    {
        $product = Product::with(['user', 'category'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
        ]);
    }

    public function update(UpdateProductRequest $request, $id)
    {
        $product = Product::findOrFail($id);

        $this->authorize('update', $product);

        $data = $request->validated();

        // Check if request has new image file
        if ($request->hasFile('image')) {
            // Use FileUploadHelper::update() to delete old image and upload new one
            $data['image'] = FileUploadHelper::update(
                $request->file('image'),
                $product->image,
                'products',
                'product'
            );
        }

        $product->update($data);

        return response()->json([
            'success' => true,
            'data' => new ProductResource($product->fresh()->load(['user', 'category'])),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $this->authorize('delete', $product);

        // Delete image file before deleting product
        if ($product->image) {
            FileUploadHelper::delete($product->image);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted',
        ]);
    }
}
