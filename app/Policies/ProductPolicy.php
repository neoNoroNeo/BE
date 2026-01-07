<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Product $product): bool
    {
        return true;
    }

    public function create(?User $user): bool
    {
        return $user !== null;
    }

    public function update(User $user, Product $product): bool
    {
        return $user->id === $product->user_id || (method_exists($user, 'isAdmin') && $user->isAdmin());
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->id === $product->user_id || (method_exists($user, 'isAdmin') && $user->isAdmin());
    }
}
