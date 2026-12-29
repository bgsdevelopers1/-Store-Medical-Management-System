# Medical Store Management System

A full-stack PHP 8.2 web application for pharmacy and medical store inventory, category, supplier, billing/invoicing, and sales reporting management, backed by **Cloudflare D1 (SQLite)** over REST and containerized with **Apache + Docker** for deployment on **Render**.

## Features

- **Role-Based Authentication**:
  - Secure login (`login.php`) and staff self-registration (`register.php`) using bcrypt (`password_hash()` / `password_verify()`).
  - Server-side session & role authorization (`admin` vs `staff`) enforced on every page and AJAX endpoint.
  - Secure session cookies (`HttpOnly`, `SameSite=Lax`, proxy-aware `Secure`) and CSRF token validation on all mutations.
- **Inventory & Category Management**:
  - Dashboard overview (`index.php`) with live D1 stats and category cards.
  - Searchable, DataTables-enabled inventory browser (`inventeries.php`) with stock status badges.
  - Admin controls for adding medicines (`addnew.php`), managing categories (`manageCat.php`), managing suppliers (`suppliers.php`), and deleting records (`delete.php`).
- **Point-of-Sale Billing & Atomic Stock Updates**:
  - AJAX cart management (`called.php`, `clear.php`, `billing.php`).
  - Printable invoice generation (`billout.php`) that verifies authoritative prices/stock from D1, records `sold` + `sold_items`, and decrements inventory stock atomically via Cloudflare D1 `batch()`.
- **Sales Reporting & Settings**:
  - Detailed sales history with itemized breakdowns (`reports.php`).
  - User profile & password management (`profile.php`, `accountSetting.php`) and store branding settings (`sitesetting.php`).
- **Health Check**:
  - `/health.php` pings Cloudflare D1 (`SELECT 1`) and returns HTTP `200` JSON `{"status":"ok","database":"connected"}`.

## Tech Stack

- **Backend**: PHP 8.2 (Apache)
- **Database**: Cloudflare D1 (SQLite REST API `/query` + `/batch`)
- **Frontend**: Bootstrap 3, jQuery, Font Awesome, DataTables
- **Deployment**: Docker (`Dockerfile`, `render.yaml`)

## Seeded Demo Accounts

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@gmail.com` | `Admin@2026!` |
| **Staff** | `staff@gmail.com` | `Staff@2026!` |

> Change these default passwords after first login via **Account Setting**.

## Project Structure

- `includes/env.php` — `.env` loader supporting `CF_*` and `CLOUDFLARE_*` variables without overwriting runtime env vars.
- `includes/D1Client.php` — Cloudflare D1 REST API client with `?` parameterized bindings, atomic `batch()`, `curl` + TLS stream fallback, and `ping()`.
- `includes/security.php` — Session security, CSRF protection, role checks (`requireAuth`, `requireAdmin`), `?page=` allowlist, safe redirects, and image upload validation.
- `includes/layout.php` — Shared sidebar, top navbar, and DataTables footer.
- `schema.sql` — SQLite schema, foreign keys, check constraints, indexes, and seed data for Cloudflare D1.
- `health.php` — Health check endpoint for Render.
- `Dockerfile`, `.dockerignore`, `render.yaml`, `.htaccess` — Production container & Apache configuration.

## Local Development Setup

1. Copy `.env.example` to `.env` and fill in your Cloudflare D1 credentials:
   ```env
   CF_ACCOUNT_ID=your_cloudflare_account_id
   CF_API_TOKEN=your_cloudflare_api_token
   CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
   APP_ENV=local
   ```
2. Apply `schema.sql` to your Cloudflare D1 database (via Wrangler CLI or Cloudflare D1 Query API).
3. Start the local PHP server:
   ```bash
   php -S 127.0.0.1:8080
   ```
4. Open `http://127.0.0.1:8080/login.php` (or check `http://127.0.0.1:8080/health.php`).

## Deploying on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In Render, create a new **Web Service** (or **Blueprint** using `render.yaml`) connected to the repository with **Docker** runtime.
3. Set the Health Check Path to `/health.php`.
4. Under **Environment**, add your credentials (`CF_ACCOUNT_ID`, `CF_API_TOKEN`, `CF_D1_DATABASE_ID`, `APP_ENV=production`).
5. Deploy and verify `/health.php` returns `{"status":"ok","database":"connected"}`.
