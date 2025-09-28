# Product API — Laravel 11 + Sail + MySQL

A minimal REST API for products, built on **Laravel 11** and **Docker (Laravel Sail)** with **OpenAPI/Swagger** docs. Designed to be consumed by a separate React frontend.

---

## Prerequisites

- **Docker Desktop**
- **.env** file (copy from `.env.example`) — do **not** commit `.env`.

---

## Quick Start

```bash
# 0) Install dependencies (inside containers via Sail)
./vendor/bin/sail composer install

# 1) Start the stack (nginx + php-fpm + mysql)
./vendor/bin/sail up -d

# 2) App key (first run)
./vendor/bin/sail artisan key:generate

# 3) Database
./vendor/bin/sail artisan migrate
# (optional) seed sample data:
# ./vendor/bin/sail artisan db:seed
```

Now open:

- **API base** → http://localhost:8000  
- **Swagger UI** → http://localhost:8000/api/documentation  
- **OpenAPI JSON** → http://localhost:8000/api/documentation.json

> If port 8000 is busy, set `APP_PORT=8080` in `.env`, then `./vendor/bin/sail down && ./vendor/bin/sail up -d`, and use `http://localhost:8080`.

---

## Environment (.env)

Minimal values you’ll care about:

```dotenv
APP_NAME=Product API
APP_ENV=local
APP_KEY= # filled by artisan key:generate
APP_DEBUG=true
APP_URL=http://localhost:8000     # match exposed port

DB_CONNECTION=mysql
DB_HOST=mysql                      # container hostname
DB_PORT=3306                       # internal container port
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

# Optional: forward DB to host for GUI (TablePlus/DBeaver)
FORWARD_DB_PORT=3307
```

After editing `.env`:
```bash
./vendor/bin/sail artisan config:clear
```

---

## Scripts (npm)

These convenience scripts are already in `package.json`:

```json
{
  "scripts": {
    "dev:api": "./vendor/bin/sail up -d && echo 'API running on http://localhost:8000'",
    "down:api": "./vendor/bin/sail down",
    "dev:all": "concurrently -k -n API,WEB -c auto ". ./vendor/bin/sail up -d && sleep 1 && echo API" "npm --prefix client run dev"",
    "docs:gen": "./vendor/bin/sail artisan l5-swagger:generate",
    "docs:clear": "./vendor/bin/sail artisan optimize:clear && ./vendor/bin/sail artisan l5-swagger:generate"
  }
}
```

Usage:
```bash
npm run dev:api
npm run down:api
npm run docs:gen
npm run docs:clear
```

---

## API Overview

**Resource:** `/api/products`

- `GET    /api/products` — List (paginated + filters)
- `POST   /api/products` — Create
- `GET    /api/products/{id}` — Show
- `PATCH  /api/products/{id}` — Update (partial)
- `DELETE /api/products/{id}` — Delete (returns confirmation JSON)

### Query Parameters (GET /api/products)

- `page` — integer ≥ 1 (default 1)
- `limit` — integer 1–100 (default 20)
- `min_price` — number ≥ 0
- `max_price` — number ≥ `min_price`
- `created_from` — date `YYYY-MM-DD` or ISO 8601
- `created_to` — date `YYYY-MM-DD` or ISO 8601 (inclusive)

### Response Shapes

- **List (Laravel paginator envelope)**
  ```json
  {
    "data": [ { "id": 1, "name": "...", "...": "..." } ],
    "links": { "...": "..." },
    "meta":  { "current_page": 1, "per_page": 20, "total": 42, "...": "..." }
  }
  ```

- **Show/Create/Update**
  ```json
  { "data": { "id": 1, "name": "Demo Shoe", "price": 79.99, "stock": 25, "...": "..." } }
  ```

- **Delete**
  ```json
  { "message": "Deleted successfully", "id": 21, "deleted": true }
  ```

- **Errors**
  - Validation (422):
    ```json
    { "message": "The given data was invalid.", "errors": { "name": ["The name field is required."] } }
    ```
  - Not found (404):
    ```json
    { "message": "Product not found" }
    ```

> Full OpenAPI is available at `/api/documentation` (Swagger UI).

---

## cURL Examples

```bash
# Create a product
curl -X POST http://localhost:8000/api/products   -H 'Content-Type: application/json'   -d '{"name":"Demo Shoe","price":79.99,"stock":25,"description":"Nice","image_url":"https://picsum.photos/seed/1/400"}'

# List with filters
curl "http://localhost:8000/api/products?limit=5&min_price=10&created_from=2025-09-01"

# Show one
curl http://localhost:8000/api/products/1

# Update (partial)
curl -X PATCH http://localhost:8000/api/products/1   -H 'Content-Type: application/json' -d '{"stock":40}'

# Delete
curl -X DELETE http://localhost:8000/api/products/1
```

---

## Database Access

- **Interactive shell**
  ```bash
  ./vendor/bin/sail mysql
  ```

- **One-off query**
  ```bash
  ./vendor/bin/sail mysql -e "USE laravel; SHOW TABLES;"
  ```

- **GUI (optional)**  
  If `FORWARD_DB_PORT=3307`:
  - Host: `127.0.0.1`
  - Port: `3307`
  - User: `sail`
  - Pass: `password`
  - DB: `laravel`

---

## CORS (for React dev)

Allowed origins in `config/cors.php`:
- `http://localhost:5173`
- `http://127.0.0.1:5173`
- `http://localhost:3000`

After changing CORS:
```bash
./vendor/bin/sail artisan config:clear
```

---

## Troubleshooting

- **“Site can’t be reached” / connection reset**  
  Port clash. Set `APP_PORT=8000` (or 8080), then:
  ```bash
  ./vendor/bin/sail down && ./vendor/bin/sail up -d
  ```

- **`Table 'laravel.products' doesn't exist` (500)**  
  Migrations missing or volume is new:
  ```bash
  ./vendor/bin/sail artisan migrate
  # or rebuild:
  ./vendor/bin/sail artisan migrate:fresh --seed
  ```

- **403 “This action is unauthorized.” on POST/PATCH**  
  Ensure Form Requests’ `authorize()` return `true`.

- **Swagger UI blank/white**  
  Regenerate docs:
  ```bash
  npm run docs:clear
  ```
  Then hard refresh. Ensure `APP_URL` matches the exposed port.

- **MySQL port already allocated**  
  Another service uses 3306 on host. Set `FORWARD_DB_PORT=3307` in `.env`, then:
  ```bash
  ./vendor/bin/sail down -v && ./vendor/bin/sail up -d
  ```

---

## License

MIT
