<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
        'description',
        'price',
        'stock',
        'user_id',
        'category_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships: one product belongs to one category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Product owner (user)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
