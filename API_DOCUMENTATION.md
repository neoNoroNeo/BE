# 📡 API Documentation - Complete Routes & Endpoints

## Base URL

```
http://localhost:8000/api/v1
```

---

## 🔐 Authentication Endpoints

### Register User (Superadmin Only)

```
POST /register
Throttle: 5 requests/minute
Auth Required: Yes (Superadmin)
```

**Request:**

```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "role": "user" // optional: user, admin, superadmin
}
```

**Response (201):**

```json
{
  "success": true,
  "message": "User created",
  "data": {
    "user": { id, name, email, role },
    "token": "sanctum_token"
  }
}
```

### Login

```
POST /login
Throttle: 5 requests/minute
Auth Required: No
```

**Request:**

```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

**Response (200):**

```json
{
  "success": true,
  "message": "Logged in",
  "data": {
    "user": { id, name, email, role },
    "token": "sanctum_token"
  }
}
```

### Logout

```
POST /logout
Throttle: 60 requests/minute
Auth Required: Yes
```

**Response (200):**

```json
{
    "success": true,
    "message": "Logged out"
}
```

### Get Current User Profile

```
GET /me
Throttle: 60 requests/minute
Auth Required: Yes
```

**Response (200):**

```json
{
  "success": true,
  "message": "User info",
  "data": { id, name, email, role }
}
```

### Refresh Token

```
POST /refresh
Throttle: 60 requests/minute
Auth Required: Yes
```

**Response (200):**

```json
{
  "success": true,
  "message": "Token refreshed",
  "data": {
    "user": { id, name, email, role },
    "token": "new_sanctum_token"
  }
}
```

---

## 📦 Product Endpoints

### List Products (Public)

```
GET /products
Throttle: 60 requests/minute
Auth Required: No

Query Parameters:
- page: int (default: 1)
- per_page: int (default: 15)
- category_id: int (filter by category)
- min_price: int (filter by minimum price in rupiah)
- max_price: int (filter by maximum price in rupiah)
- search: string (search by name)
- sort: string (name, price, created_at)
- order: asc|desc (default: desc)
```

**Response (200):**

```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Product Name",
            "description": "...",
            "price": 100000,
            "stock": 10,
            "image": "product/timestamp_random.jpg",
            "image_url": "http://localhost:8000/storage/product/timestamp_random.jpg",
            "category_id": 1,
            "user_id": 1,
            "created_at": "2026-01-27T10:00:00Z"
        }
    ],
    "meta": {
        "total": 100,
        "per_page": 15,
        "current_page": 1,
        "last_page": 7
    }
}
```

### Create Product (Authenticated)

```
POST /products
Throttle: 60 requests/minute
Auth Required: Yes

Headers:
- Content-Type: multipart/form-data
```

**Request:**

```
name: "Product Name" (required, string)
description: "..." (required, string)
price: 100000 (required, integer)
stock: 10 (required, integer)
category_id: 1 (required, integer)
image: <file> (optional, file|image|mimes:jpeg,jpg,png,webp|max:2048)
```

**Response (201):**

```json
{
  "success": true,
  "message": "Product created",
  "data": { id, name, description, price, stock, image, image_url, category_id }
}
```

### Get Single Product (Public)

```
GET /products/{id}
Throttle: 60 requests/minute
Auth Required: No
```

**Response (200):**

```json
{
  "success": true,
  "data": { id, name, description, price, stock, image, image_url, ... }
}
```

### Update Product (Owner or Admin)

```
PATCH /products/{id}
Throttle: 60 requests/minute
Auth Required: Yes
Authorization: Owner of product OR Admin/Superadmin
```

**Request:** (same as Create, but all fields optional)
**Response (200):**

```json
{
  "success": true,
  "message": "Product updated",
  "data": { id, name, description, price, stock, image, image_url, ... }
}
```

### Delete Product (Owner or Admin)

```
DELETE /products/{id}
Throttle: 60 requests/minute
Auth Required: Yes
Authorization: Owner of product OR Admin/Superadmin
```

**Response (200):**

```json
{
    "success": true,
    "message": "Product deleted"
}
```

---

## 📂 Category Endpoints

### List Categories (Public)

```
GET /categories
Throttle: 60 requests/minute
Auth Required: No
```

**Response (200):**

```json
{
  "success": true,
  "data": [
    { id, name, slug, description, is_active }
  ]
}
```

### Get Single Category (Public)

```
GET /categories/{id}
Throttle: 60 requests/minute
Auth Required: No
```

### Create Category (Admin/Superadmin)

```
POST /categories
Throttle: 60 requests/minute
Auth Required: Yes
Authorization: Admin OR Superadmin
```

**Request:**

```json
{
    "name": "Category Name",
    "description": "Description"
}
```

### Update Category (Admin/Superadmin)

```
PATCH /categories/{id}
Throttle: 60 requests/minute
Auth Required: Yes
Authorization: Admin OR Superadmin
```

### Delete Category (Admin/Superadmin)

```
DELETE /categories/{id}
Throttle: 60 requests/minute
Auth Required: Yes
Authorization: Admin OR Superadmin
```

---

## ⚠️ Error Responses

### 401 Unauthorized

```json
{
    "success": false,
    "message": "Unauthenticated",
    "error": "..."
}
```

### 403 Forbidden

```json
{
    "success": false,
    "message": "Forbidden",
    "error": "..."
}
```

### 404 Not Found

```json
{
    "success": false,
    "message": "Resource not found",
    "error": "..."
}
```

### 422 Unprocessable Entity

```json
{
    "success": false,
    "message": "The given data was invalid.",
    "errors": {
        "email": ["The email field is required."],
        "password": ["The password must be at least 8 characters."]
    }
}
```

### 429 Too Many Requests

```json
{
    "success": false,
    "message": "Too Many Requests"
}
```

Headers:

- `Retry-After`: Seconds to wait before next request
- `X-RateLimit-Limit`: Total requests allowed
- `X-RateLimit-Remaining`: Requests remaining

### 500 Internal Server Error

```json
{
    "success": false,
    "message": "Internal server error",
    "error": "..."
}
```

---

## 🔑 Authentication

### Bearer Token

All authenticated requests require header:

```
Authorization: Bearer <sanctum_token>
```

### Token Expiration

- Tokens last for as long as session is valid
- Use `/refresh` endpoint to get new token
- Old token is invalidated when refreshed

---

## 📊 Rate Limiting

### API Rate Limits

- **General API**: 60 requests/minute (per user ID or IP)
- **Auth Endpoints**: 5 requests/minute (per IP - brute force protection)

### Headers

```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
X-RateLimit-Reset: 1643279400
Retry-After: 60
```

---

## 🗂️ File Upload

### Storage Location

- **Base**: `storage/app/public`
- **Access URL**: `/storage/product/filename.jpg`
- **Full URL**: `http://localhost:8000/storage/product/filename.jpg`

### File Naming

- Format: `{timestamp}_{random}.{extension}`
- Example: `1643279400_a1b2c3d4.jpg`

### Restrictions

- **File Types**: JPEG, JPG, PNG, WebP
- **Max Size**: 2MB
- **Storage Disk**: public (symlinked to public/storage)

---

## 📖 API Documentation

**Interactive API Docs**: `http://localhost:8000/docs/api`

Features:

- View all endpoints with parameters
- Try it out directly from docs
- See request/response examples
- OpenAPI 3.0 specification

---

## 🧪 Testing

Run all tests:

```bash
php artisan test
```

Test specific file:

```bash
php artisan test tests/Feature/AuthTest.php
php artisan test tests/Feature/ProductTest.php
php artisan test tests/Feature/CorsAndRateLimitTest.php
```

Test coverage: **51 tests, 130 assertions**

---

## 🌐 CORS Configuration

### Allowed Origins (Development)

- `http://localhost:3000`
- `http://localhost:3001`
- `http://127.0.0.1:3000`
- `http://127.0.0.1:3001`
- Pattern: `http://localhost:*`

### Exposed Headers

- `X-RateLimit-Limit`
- `X-RateLimit-Remaining`
- `X-RateLimit-Reset`
- `Retry-After`

### Credentials

- Enabled (`supports_credentials: true`)
- Allow cookies in cross-origin requests

---
