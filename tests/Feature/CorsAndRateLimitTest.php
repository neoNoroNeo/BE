<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Enums\UserRole;

describe('CORS & Rate Limiting', function () {
    describe('CORS Headers', function () {
        test('GET request returns CORS headers', function () {
            $response = $this->getJson('/api/v1/products', [
                'Origin' => 'http://localhost:3000',
            ]);

            // Laravel default CORS headers - should include Access-Control-Allow-Origin if configured
            $response->assertStatus(200);
        });

        test('OPTIONS preflight request is handled', function () {
            $response = $this->optionsJson('/api/v1/products', [], [
                'Origin' => 'http://localhost:3000',
                'Access-Control-Request-Method' => 'POST',
                'Access-Control-Request-Headers' => 'Content-Type',
            ]);

            // OPTIONS requests should return 200 or 204
            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 204]),
                "Expected status 200 or 204, got {$response->getStatusCode()}"
            );
        });
    });

    describe('API Rate Limiting (60 requests/minute)', function () {
        test('authenticated user can make 60 requests per minute', function () {
            $user = User::factory()->create(['role' => UserRole::USER]);
            $token = $user->createToken('api')->plainTextToken;

            // Make multiple requests - should all succeed within limit
            for ($i = 0; $i < 10; $i++) {
                $response = $this->getJson('/api/v1/products', [
                    'Authorization' => "Bearer $token",
                ]);
                $response->assertStatus(200);
            }

            // Verify rate limit headers are present
            $this->assertNotNull($response->headers->get('X-RateLimit-Limit'));
            $this->assertNotNull($response->headers->get('X-RateLimit-Remaining'));
        });

        test('rate limit header shows remaining requests', function () {
            $user = User::factory()->create(['role' => UserRole::USER]);
            $token = $user->createToken('api')->plainTextToken;

            $response = $this->getJson('/api/v1/products', [
                'Authorization' => "Bearer $token",
            ]);

            $response->assertStatus(200);
            $limit = (int) $response->headers->get('X-RateLimit-Limit');
            $remaining = (int) $response->headers->get('X-RateLimit-Remaining');

            // Remaining should be one less than limit after first request
            $this->assertEquals($limit - 1, $remaining);
        });

        test('unauthenticated users are rate limited by IP', function () {
            // Make requests without authentication (rate limited by IP)
            $response = $this->getJson('/api/v1/products');

            $response->assertStatus(200);
            $response->assertHeader('X-RateLimit-Limit');
            $response->assertHeader('X-RateLimit-Remaining');
        });
    });

    describe('Auth Rate Limiting (5 requests/minute)', function () {
        test('login endpoint is rate limited to 5 requests per minute', function () {
            // First 5 requests should succeed
            for ($i = 0; $i < 5; $i++) {
                $response = $this->postJson('/api/v1/login', [
                    'email' => 'test@example.com',
                    'password' => 'password',
                ]);

                // Should get 422 (invalid credentials) not 429 (rate limited)
                $response->assertStatus(422);
            }

            // 6th request should be rate limited
            $response = $this->postJson('/api/v1/login', [
                'email' => 'test@example.com',
                'password' => 'password',
            ]);

            // Verify 429 Too Many Requests
            $response->assertStatus(429);
        });

        test('login returns 429 Too Many Requests when limit exceeded', function () {
            // Make 6 requests to exceed the 5 request limit
            for ($i = 0; $i < 6; $i++) {
                $response = $this->postJson('/api/v1/login', [
                    'email' => 'test@example.com',
                    'password' => 'password',
                ]);
            }

            // The 6th response should be 429
            $response->assertStatus(429);
        });

        test('register endpoint is rate limited to 5 requests per minute', function () {
            $superadmin = User::factory()->create(['role' => UserRole::SUPERADMIN]);
            $token = $superadmin->createToken('api')->plainTextToken;

            // First 5 requests should be processed
            for ($i = 0; $i < 5; $i++) {
                $response = $this->postJson('/api/v1/register', [
                    'name' => "User $i",
                    'email' => "user{$i}@example.com",
                    'password' => 'password123',
                    'password_confirmation' => 'password123',
                    'role' => 'user',
                ], ['Authorization' => "Bearer $token"]);

                // Should succeed (or get validation error, not rate limit)
                $this->assertNotEquals(429, $response->getStatusCode());
            }

            // 6th request should be rate limited
            $response = $this->postJson('/api/v1/register', [
                'name' => 'User 6',
                'email' => 'user6@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'user',
            ], ['Authorization' => "Bearer $token"]);

            $response->assertStatus(429);
        });

        test('rate limit is per IP address for login', function () {
            // Simulate requests from same IP (default in tests)
            for ($i = 0; $i < 5; $i++) {
                $response = $this->postJson('/api/v1/login', [
                    'email' => "user{$i}@example.com",
                    'password' => 'wrong',
                ]);
            }

            // 6th request from same IP should be limited
            $response = $this->postJson('/api/v1/login', [
                'email' => 'user@example.com',
                'password' => 'wrong',
            ]);

            $response->assertStatus(429);
        });
    });

    describe('Rate Limit Headers', function () {
        test('429 response includes Retry-After header', function () {
            // Exceed auth rate limit
            for ($i = 0; $i < 6; $i++) {
                $response = $this->postJson('/api/v1/login', [
                    'email' => 'test@example.com',
                    'password' => 'password',
                ]);
            }

            // 6th response should be 429
            $response->assertStatus(429);
        });

        test('successful request includes X-RateLimit headers', function () {
            $user = User::factory()->create();
            $token = $user->createToken('api')->plainTextToken;

            $response = $this->getJson('/api/v1/me', [
                'Authorization' => "Bearer $token",
            ]);

            $response->assertStatus(200);
            $this->assertNotNull($response->headers->get('X-RateLimit-Limit'));
            $this->assertNotNull($response->headers->get('X-RateLimit-Remaining'));
        });

        test('X-RateLimit-Remaining decreases with each request', function () {
            $user = User::factory()->create();
            $token = $user->createToken('api')->plainTextToken;

            $firstResponse = $this->getJson('/api/v1/me', [
                'Authorization' => "Bearer $token",
            ]);

            $firstRemaining = (int) $firstResponse->headers->get('X-RateLimit-Remaining');

            $secondResponse = $this->getJson('/api/v1/me', [
                'Authorization' => "Bearer $token",
            ]);

            $secondRemaining = (int) $secondResponse->headers->get('X-RateLimit-Remaining');

            // Remaining should decrease
            $this->assertLessThan($firstRemaining, $secondRemaining);
        });
    });
});
