<?php

namespace App\Http\Requests\Api\V1\Product;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Product;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $productId = $this->route('id');
        if (!$productId) {
            return false;
        }

        $product = Product::find($productId);
        if (!$product) {
            return false;
        }

        $user = $this->user();
        if (!$user) {
            return false;
        }

        return $user->id === $product->user_id || (method_exists($user, 'isAdmin') && $user->isAdmin());
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'image' => ['sometimes', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'category_id' => ['sometimes', 'exists:categories,id'],
        ];
    }
}
