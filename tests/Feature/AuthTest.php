<?php

use App\Models\User;
use App\Enums\UserRole;

describe('Authentication API', function () {

    describe('Register', function () {
        test('superadmin can register new user', function () {
            $superadmin = User::factory()->create(['role' => UserRole::SUPERADMIN]);
            $token = $superadmin->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/register', [
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => UserRole::ADMIN->value,
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(201);
            $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
        });

        test('admin cannot register new user', function () {
            $admin = User::factory()->create(['role' => UserRole::ADMIN]);
            $token = $admin->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/register', [
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(403);
        });

        test('regular user cannot register new user', function () {
            $user = User::factory()->create(['role' => UserRole::USER]);
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/register', [
                'name' => 'New User',
                'email' => 'newuser@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(403);
        });

        test('validates required fields', function () {
            $superadmin = User::factory()->create(['role' => UserRole::SUPERADMIN]);
            $token = $superadmin->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/register', [
                // Missing name, email, password
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors(['name', 'email', 'password']);
        });

        test('validates email uniqueness', function () {
            $superadmin = User::factory()->create(['role' => UserRole::SUPERADMIN]);
            $existingUser = User::factory()->create();
            $token = $superadmin->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/register', [
                'name' => 'Another User',
                'email' => $existingUser->email, // Already exists
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors(['email']);
        });
    });

    describe('Login', function () {
        test('user can login with valid credentials', function () {
            $user = User::factory()->create([
                'email' => 'test@example.com',
                'password' => bcrypt('password123'),
            ]);

            $response = $this->postJson('/api/v1/login', [
                'email' => 'test@example.com',
                'password' => 'password123',
            ]);

            $response->assertStatus(200);
            $response->assertJsonStructure(['data' => ['token', 'user']]);
            $this->assertNotEmpty($response['data']['token']);
        });

        test('login fails with invalid password', function () {
            User::factory()->create([
                'email' => 'test@example.com',
                'password' => bcrypt('password123'),
            ]);

            $response = $this->postJson('/api/v1/login', [
                'email' => 'test@example.com',
                'password' => 'wrongpassword',
            ]);

            $response->assertStatus(422);
        });

        test('login fails with non-existent email', function () {
            $response = $this->postJson('/api/v1/login', [
                'email' => 'nonexistent@example.com',
                'password' => 'password123',
            ]);

            $response->assertStatus(422);
        });
    });

    describe('Logout', function () {
        test('authenticated user can logout', function () {
            $user = User::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/logout', [], [
                'Authorization' => "Bearer $token"
            ]);

            $response->assertStatus(200);
        });

        test('unauthenticated user cannot logout', function () {
            $response = $this->postJson('/api/v1/logout');

            $response->assertStatus(401);
        });
    });

    describe('Get Current User', function () {
        test('authenticated user can get their profile', function () {
            $user = User::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->getJson('/api/v1/me', [
                'Authorization' => "Bearer $token"
            ]);

            $response->assertStatus(200);
            $response->assertJsonPath('data.id', $user->id);
            $response->assertJsonPath('data.email', $user->email);
        });

        test('unauthenticated user cannot get profile', function () {
            $response = $this->getJson('/api/v1/me');

            $response->assertStatus(401);
        });
    });

    describe('Refresh Token', function () {
        test('authenticated user can refresh token', function () {
            $user = User::factory()->create();
            $token = $user->createToken('test-token')->plainTextToken;

            $response = $this->postJson('/api/v1/refresh', [], [
                'Authorization' => "Bearer $token"
            ]);

            $response->assertStatus(200);
            $response->assertJsonStructure(['data' => ['token', 'user']]);
        });
    });
});
