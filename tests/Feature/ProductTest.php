<?php

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Enums\UserRole;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

describe('Product API', function () {

    beforeEach(function () {
        Storage::fake('public');
    });

    describe('Index (List Products)', function () {
        test('can list products without authentication', function () {
            Product::factory(5)->create();

            $response = $this->getJson('/api/v1/products');

            $response->assertStatus(200);
            $response->assertJsonStructure(['data' => ['*' => ['id', 'name', 'price']]]);
        });

        test('can paginate products', function () {
            Product::factory(15)->create();

            $response = $this->getJson('/api/v1/products?limit=5&isPaginated=true');

            $response->assertStatus(200);
            $response->assertJsonStructure(['data', 'meta']);
        });

        test('can filter products by category', function () {
            $category = Category::factory()->create();
            Product::factory(3)->create(['category_id' => $category->id]);
            Product::factory(2)->create();

            $response = $this->getJson("/api/v1/products?category_id={$category->id}");

            $response->assertStatus(200);
            $response->assertJsonCount(3, 'data');
        });

        test('can filter products by price range', function () {
            Product::factory()->create(['price' => 10000]);
            Product::factory()->create(['price' => 50000]);
            Product::factory()->create(['price' => 100000]);

            $response = $this->getJson('/api/v1/products?price_min=30000&price_max=80000');

            $response->assertStatus(200);
            $response->assertJsonCount(1, 'data');
        });

        test('can search products by name', function () {
            Product::factory()->create(['name' => 'Laptop Dell']);
            Product::factory()->create(['name' => 'Mouse Logitech']);
            Product::factory()->create(['name' => 'Keyboard Mechanical']);

            $response = $this->getJson('/api/v1/products?search=Laptop');

            $response->assertStatus(200);
            $response->assertJsonCount(1, 'data');
        });

        test('can sort products', function () {
            Product::factory()->create(['name' => 'Product A', 'price' => 100000]);
            Product::factory()->create(['name' => 'Product B', 'price' => 50000]);

            $response = $this->getJson('/api/v1/products?sort=price&order=asc');

            $response->assertStatus(200);
            $this->assertEquals(50000, $response->json('data.0.price'));
        });
    });

    describe('Store (Create Product)', function () {
        test('authenticated user can create product', function () {
            $user = User::factory()->create();
            $category = Category::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/products', [
                'name' => 'New Product',
                'description' => 'Product description',
                'price' => 50000,
                'stock' => 10,
                'category_id' => $category->id,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(201);
            $this->assertDatabaseHas('products', ['name' => 'New Product']);
        });

        test('can create product with image upload', function () {
            $user = User::factory()->create();
            $category = Category::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;
            $image = UploadedFile::fake()->image('product.jpg');

            $response = $this->postJson('/api/v1/products', [
                'name' => 'Product with Image',
                'description' => 'Description',
                'price' => 75000,
                'stock' => 5,
                'category_id' => $category->id,
                'image' => $image,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(201);
            Storage::disk('public')->assertExists($response->json('data.image'));
        });

        test('validates image file type - reject non-image', function () {
            $user = User::factory()->create();
            $category = Category::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;
            $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

            $response = $this->postJson('/api/v1/products', [
                'name' => 'Product with invalid image',
                'description' => 'Description',
                'price' => 50000,
                'stock' => 5,
                'category_id' => $category->id,
                'image' => $file,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors(['image']);
        });

        test('validates image max size - reject > 2MB', function () {
            $user = User::factory()->create();
            $category = Category::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;
            $image = UploadedFile::fake()->image('large.jpg')->size(3000); // 3000 KB = 3MB

            $response = $this->postJson('/api/v1/products', [
                'name' => 'Product with large image',
                'description' => 'Description',
                'price' => 50000,
                'stock' => 5,
                'category_id' => $category->id,
                'image' => $image,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors(['image']);
        });

        test('unauthenticated user cannot create product', function () {
            $category = Category::factory()->create();

            $response = $this->postJson('/api/v1/products', [
                'name' => 'New Product',
                'description' => 'Description',
                'price' => 50000,
                'stock' => 10,
                'category_id' => $category->id,
            ]);

            $response->assertStatus(401);
        });

        test('validates required fields', function () {
            $user = User::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/products', [
                // Missing required fields
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors(['name', 'price', 'stock', 'category_id']);
        });
    });

    describe('Show (Get Product)', function () {
        test('can get single product without authentication', function () {
            $product = Product::factory()->create();

            $response = $this->getJson("/api/v1/products/{$product->id}");

            $response->assertStatus(200);
            $response->assertJsonPath('data.id', $product->id);
        });

        test('returns 404 for non-existent product', function () {
            $response = $this->getJson('/api/v1/products/99999');

            $response->assertStatus(404);
        });
    });

    describe('Update Product', function () {
        test('owner can update their product', function () {
            $user = User::factory()->create();
            $product = Product::factory()->create(['user_id' => $user->id]);
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->patchJson("/api/v1/products/{$product->id}", [
                'name' => 'Updated Product Name',
                'price' => 75000,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(200);
            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'name' => 'Updated Product Name',
            ]);
        });

        test('admin can update any product', function () {
            $admin = User::factory()->create(['role' => UserRole::ADMIN]);
            $product = Product::factory()->create();
            $token = $admin->createToken('test-token')->plainTextToken;

            $response = $this->patchJson("/api/v1/products/{$product->id}", [
                'name' => 'Admin Updated',
                'price' => 100000,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(200);
        });

        test('can update product image', function () {
            $user = User::factory()->create();
            $product = Product::factory()->create(['user_id' => $user->id]);
            $token = $user->createToken('test-token')->plainTextToken;
            $newImage = UploadedFile::fake()->image('new-image.jpg');

            $response = $this->patchJson("/api/v1/products/{$product->id}", [
                'image' => $newImage,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(200);
        });

        test('user cannot update other user\'s product', function () {
            $user1 = User::factory()->create();
            $user2 = User::factory()->create();
            $product = Product::factory()->create(['user_id' => $user1->id]);
            $token = $user2->createToken('test-token')->plainTextToken;

            $response = $this->patchJson("/api/v1/products/{$product->id}", [
                'name' => 'Hacked Name',
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(403);
        });

        test('unauthenticated user cannot update product', function () {
            $product = Product::factory()->create();

            $response = $this->patchJson("/api/v1/products/{$product->id}", [
                'name' => 'Updated',
            ]);

            $response->assertStatus(401);
        });
    });

    describe('Delete Product', function () {
        test('owner can delete their product', function () {
            $user = User::factory()->create();
            $product = Product::factory()->create(['user_id' => $user->id]);
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->deleteJson("/api/v1/products/{$product->id}", [], [
                'Authorization' => "Bearer $token"
            ]);

            $response->assertStatus(200);
            $this->assertDatabaseMissing('products', ['id' => $product->id]);
        });

        test('admin can delete any product', function () {
            $admin = User::factory()->create(['role' => UserRole::ADMIN]);
            $product = Product::factory()->create();
            $token = $admin->createToken('test-token')->plainTextToken;

            $response = $this->deleteJson("/api/v1/products/{$product->id}", [], [
                'Authorization' => "Bearer $token"
            ]);

            $response->assertStatus(200);
        });

        test('deletes associated image when product is deleted', function () {
            $user = User::factory()->create();
            $image = UploadedFile::fake()->image('product.jpg');
            $product = Product::factory()->create(['user_id' => $user->id]);
            $token = $user->createToken('test-token')->plainTextToken;

            // Upload image first
            $uploadResponse = $this->postJson('/api/v1/products', [
                'name' => 'Product to Delete',
                'description' => 'Description',
                'price' => 50000,
                'stock' => 5,
                'category_id' => $product->category_id,
                'image' => $image,
            ], ['Authorization' => "Bearer $token"]);

            $productId = $uploadResponse->json('data.id');
            $imagePath = $uploadResponse->json('data.image');

            $this->deleteJson("/api/v1/products/{$productId}", [], [
                'Authorization' => "Bearer $token"
            ]);

            Storage::disk('public')->assertMissing($imagePath);
        });

        test('user cannot delete other user\'s product', function () {
            $user1 = User::factory()->create();
            $user2 = User::factory()->create();
            $product = Product::factory()->create(['user_id' => $user1->id]);
            $token = $user2->createToken('test-token')->plainTextToken;

            $response = $this->deleteJson("/api/v1/products/{$product->id}", [], [
                'Authorization' => "Bearer $token"
            ]);

            $response->assertStatus(403);
        });

        test('unauthenticated user cannot delete product', function () {
            $product = Product::factory()->create();

            $response = $this->deleteJson("/api/v1/products/{$product->id}");

            $response->assertStatus(401);
        });
    });
});
