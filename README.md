# Residential Association Management System

A full-stack web application for managing residential communities — handling members, subscriptions, payments, maintenance requests, complaints, notifications, dashboards, and reports through a REST API backend and a responsive frontend.

> **Author:** Ahmed Fahmy — [fhmy8308@gmail.com](mailto:fhmy8308@gmail.com)

---

## Table of Contents

1. [Tech Stack](#tech-stack)
2. [Project Structure](#project-structure)
3. [Prerequisites](#prerequisites)
4. [Quick Start](#quick-start)
5. [Manual Setup](#manual-setup)
6. [URLs & Default Accounts](#urls--default-accounts)
7. [Architecture Overview](#architecture-overview)
8. [Database Schema](#database-schema)
9. [API Reference](#api-reference)
10. [Frontend Pages](#frontend-pages)
11. [Authentication & Authorization](#authentication--authorization)
12. [Services Layer](#services-layer)
13. [Validation Rules](#validation-rules)
14. [Seed Data](#seed-data)
15. [Configuration](#configuration)
16. [Scripts](#scripts)
17. [License](#license)

---

## Tech Stack

| Layer        | Technology                                   |
| ------------ | -------------------------------------------- |
| Backend      | Laravel 11 (PHP 8.2+) + Laravel Sanctum      |
| Frontend     | Vanilla HTML / CSS / JavaScript (no frameworks) |
| Database     | MySQL 8.x (via XAMPP)                         |
| API Docs     | Swagger / OpenAPI 3.0 (L5-Swagger)            |
| Auth         | Token-based (Laravel Sanctum personal tokens)  |
| Server       | XAMPP (Apache + MySQL + PHP built-in server)   |

### Key Dependencies

**Production:** `laravel/framework ^11.0`, `laravel/sanctum ^4.0`, `darkaonline/l5-swagger ^10.1`

**Dev:** `phpunit/phpunit ^11.0`, `fakerphp/faker ^1.23`, `mockery/mockery ^1.6`, `laravel/pint ^1.13`

---

## Project Structure

```
Residential Association Management/
│
├── Api/                          # Laravel REST API backend
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/      # API controllers (Auth, Members, Payments, etc.)
│   │   │   ├── Middleware/        # CheckRole middleware
│   │   │   └── Requests/         # Form request validation classes
│   │   ├── Models/               # Eloquent models (User, Payment, Complaint, etc.)
│   │   └── Services/             # Business logic layer
│   ├── bootstrap/                # App bootstrapping & cache
│   ├── config/                   # Laravel config (auth, cors, sanctum, swagger, etc.)
│   ├── database/
│   │   ├── migrations/           # 8 migration files defining all tables
│   │   └── seeders/              # DatabaseSeeder with realistic test data
│   ├── public/                   # Entry point (index.php)
│   ├── routes/
│   │   └── api.php               # All API route definitions
│   ├── storage/
│   │   ├── api-docs/             # Generated Swagger JSON
│   │   ├── framework/            # Cache, sessions, views
│   │   └── logs/                 # Application logs
│   └── vendor/                   # Composer dependencies
│
├── Front/                        # Static frontend (HTML/CSS/JS)
│   ├── index.html                # Entry — redirects to dashboard or login
│   ├── login.html                # Login page
│   ├── css/
│   │   └── style.css             # Full design system (1150+ lines)
│   ├── js/
│   │   ├── api.js                # HTTP client with token management
│   │   ├── auth.js               # Auth guards & session management
│   │   └── app.js                # UI framework (sidebar, header, modals, alerts)
│   └── pages/
│       ├── dashboard.html        # Statistics & recent activity
│       ├── members.html          # Member CRUD (admin)
│       ├── subscriptions.html    # Subscription management (admin)
│       ├── payments.html         # Payment tracking (admin)
│       ├── maintenance.html      # Maintenance requests (all users)
│       ├── complaints.html       # Complaint system (all users)
│       ├── notifications.html    # Notifications & broadcasts
│       └── reports.html          # Financial & member reports (admin)
│
├── scripts/                      # Setup & server management
│   ├── START.bat                 # Double-click to start everything
│   ├── STOP.bat                  # Double-click to stop all servers
│   ├── setup.ps1                 # Automated setup (PowerShell, 455 lines)
│   └── stop.ps1                  # Kill all PHP server processes
│
├── README.md
└── LICENSE
```

---

## Prerequisites

| Requirement | Details |
| ----------- | ------- |
| **XAMPP**   | Installed at `C:\xampp` with Apache, MySQL, and PHP 8.2+ |
| **Composer** | Available in system PATH |
| **PHP Extensions** | `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `zip` |

---

## Quick Start

1. **Clone** or extract the project.
2. **Start XAMPP** — ensure Apache and MySQL are running.
3. **Double-click** `scripts/START.bat`.

The automated setup script will:

- Verify PHP, Apache, and MySQL are available
- Create the `residential_management` database (if missing)
- Run all migrations and seed test data
- Install Composer dependencies (if `vendor/` is missing)
- Generate `.env` and `APP_KEY` (if missing)
- Check all required PHP extensions
- Clear and optimize Laravel caches
- Start the Laravel API server on port **8000**
- Start the frontend PHP server on port **5500**
- Run an API health check
- Open the frontend and Swagger UI in your browser

To stop: double-click `scripts/STOP.bat`.

---

## Manual Setup

```bash
# 1. Install backend dependencies
cd Api
composer install

# 2. Configure environment
copy .env.example .env        # Windows
# cp .env.example .env        # Linux/Mac
php artisan key:generate

# 3. Create database (run in MySQL CLI or phpMyAdmin)
# CREATE DATABASE residential_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 4. Run migrations and seed
php artisan migrate
php artisan db:seed

# 5. Clear caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear

# 6. Start backend server
php artisan serve --host=127.0.0.1 --port=8000

# 7. Start frontend (in another terminal)
cd Front
php -S 127.0.0.1:5500
```

---

## URLs & Default Accounts

### URLs

| Service         | URL                                     |
| --------------- | --------------------------------------- |
| Frontend        | http://127.0.0.1:5500                   |
| Backend API     | http://127.0.0.1:8000/api               |
| Swagger UI      | http://127.0.0.1:8000/api/documentation |

### Default Accounts

| Role   | Email                   | Password    |
| ------ | ----------------------- | ----------- |
| Admin  | admin@residential.com   | password123 |
| Member | member@residential.com  | password123 |

Additional test members: `ahmed@residential.com`, `sara@residential.com`, `omar@residential.com`, `fatma@residential.com`, `khaled@residential.com`, `nour@residential.com`, `hassan@residential.com`, `mona@residential.com` (all use `password123`).

---

## Architecture Overview

```
┌─────────────────┐       HTTP/JSON        ┌──────────────────────────┐
│     Frontend     │ ◄───────────────────► │     Laravel API          │
│  (HTML/CSS/JS)   │    Bearer Token Auth   │                          │
│  Port 5500       │                        │  Controllers → Services  │
└─────────────────┘                        │  Services → Models       │
                                            │  Models → MySQL          │
                                            │  Port 8000               │
                                            └──────────────────────────┘
```

**Design pattern:** Controller → Service → Model (thin controllers, fat services)

- **Controllers** handle HTTP concerns (request/response, status codes)
- **Services** contain business logic (queries, transactions, calculations)
- **Models** define relationships, scopes, casts, and database interaction
- **Form Requests** handle input validation with custom messages
- **Middleware** handles role-based access control

**API response format** (standardized):
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

---

## Database Schema

### `users`

| Column             | Type                     | Constraints                |
| ------------------ | ------------------------ | -------------------------- |
| id                 | bigint                   | PK, auto-increment         |
| name               | string                   |                            |
| email              | string                   | unique                     |
| email_verified_at  | timestamp                | nullable                   |
| password           | string                   | hashed                     |
| role               | enum(admin, member)      | default: member, indexed   |
| phone              | string                   | nullable                   |
| is_active          | boolean                  | default: true, indexed     |
| remember_token     | string                   |                            |
| timestamps         | created_at, updated_at   |                            |
| deleted_at         | softDeletes              |                            |

### `member_profiles`

| Column            | Type                                    | Constraints                     |
| ----------------- | --------------------------------------- | ------------------------------- |
| id                | bigint                                  | PK                              |
| user_id           | FK → users                              | unique, cascadeOnDelete          |
| unit_number       | string                                  | indexed                         |
| building          | string                                  | nullable                        |
| floor             | integer                                 | nullable                        |
| national_id       | string                                  | nullable                        |
| date_of_birth     | date                                    | nullable                        |
| family_members    | integer                                 | default: 1                      |
| address           | text                                    | nullable                        |
| membership_status | enum(active, inactive, suspended)       | default: active, indexed         |
| move_in_date      | date                                    | nullable                        |
| move_out_date     | date                                    | nullable                        |
| timestamps        | created_at, updated_at                  |                                 |

### `subscriptions`

| Column     | Type                                          | Constraints                     |
| ---------- | --------------------------------------------- | ------------------------------- |
| id         | bigint                                        | PK                              |
| user_id    | FK → users                                    | cascadeOnDelete                  |
| type       | enum(monthly, quarterly, yearly)              | default: monthly                |
| amount     | decimal(10,2)                                 |                                 |
| start_date | date                                          | indexed (composite w/ end_date) |
| end_date   | date                                          |                                 |
| status     | enum(active, expired, cancelled, pending)     | default: pending, indexed        |
| notes      | text                                          | nullable                        |
| timestamps | created_at, updated_at                        |                                 |

### `payments`

| Column          | Type                                          | Constraints                    |
| --------------- | --------------------------------------------- | ------------------------------ |
| id              | bigint                                        | PK                             |
| user_id         | FK → users                                    | cascadeOnDelete                 |
| subscription_id | FK → subscriptions                            | nullable, nullOnDelete          |
| amount          | decimal(10,2)                                 |                                |
| payment_date    | date                                          | indexed                        |
| payment_method  | enum(cash, bank_transfer, online, check)      | default: cash, indexed          |
| status          | enum(paid, pending, failed, refunded)         | default: pending, indexed       |
| receipt_number  | string                                        | nullable, unique                |
| notes           | text                                          | nullable                       |
| timestamps      | created_at, updated_at                        |                                |

### `maintenance_requests`

| Column      | Type                                                                               | Constraints          |
| ----------- | ---------------------------------------------------------------------------------- | -------------------- |
| id          | bigint                                                                             | PK                   |
| user_id     | FK → users                                                                         | cascadeOnDelete       |
| title       | string                                                                             |                      |
| description | text                                                                               |                      |
| category    | enum(plumbing, electrical, structural, cleaning, elevator, parking, other)         | default: other, indexed |
| priority    | enum(low, medium, high, urgent)                                                    | default: medium, indexed |
| status      | enum(pending, in_progress, completed, rejected)                                    | default: pending, indexed |
| location    | string                                                                             | nullable              |
| admin_notes | text                                                                               | nullable              |
| resolved_at | date                                                                               | nullable              |
| timestamps  | created_at, updated_at                                                             |                       |

### `complaints`

| Column         | Type                                                                                           | Constraints            |
| -------------- | ---------------------------------------------------------------------------------------------- | ---------------------- |
| id             | bigint                                                                                         | PK                     |
| user_id        | FK → users                                                                                     | cascadeOnDelete         |
| subject        | string                                                                                         |                        |
| description    | text                                                                                           |                        |
| category       | enum(noise, parking, cleanliness, security, neighbor_dispute, rule_violation, other)            | default: other, indexed |
| status         | enum(open, under_review, resolved, closed)                                                     | default: open, indexed  |
| admin_response | text                                                                                           | nullable               |
| resolved_at    | date                                                                                           | nullable               |
| timestamps     | created_at, updated_at                                                                         |                        |

### `notifications`

| Column       | Type                                                                                                                    | Constraints            |
| ------------ | ----------------------------------------------------------------------------------------------------------------------- | ---------------------- |
| id           | bigint                                                                                                                  | PK                     |
| user_id      | FK → users                                                                                                              | nullable, cascadeOnDelete |
| title        | string                                                                                                                  |                        |
| message      | text                                                                                                                    |                        |
| type         | enum(info, warning, success, danger, payment_reminder, maintenance_update, complaint_update, announcement)              | default: info, indexed  |
| is_read      | boolean                                                                                                                 | default: false, indexed |
| is_broadcast | boolean                                                                                                                 | default: false, indexed |
| timestamps   | created_at, updated_at                                                                                                  |                        |

### Additional Tables

- **password_reset_tokens** — email (PK), token, created_at
- **sessions** — id (PK), user_id (FK), ip_address, user_agent, payload, last_activity
- **personal_access_tokens** — Sanctum token storage (tokenable morphs, token hash, abilities, expiry)

---

## API Reference

All routes are prefixed with `/api`. Protected routes require: `Authorization: Bearer <token>`.

### Authentication

| Method | Endpoint        | Auth     | Description                        |
| ------ | --------------- | -------- | ---------------------------------- |
| POST   | /api/login      | Public   | Login, returns user object + token |
| POST   | /api/logout     | Bearer   | Revoke current access token        |
| GET    | /api/me         | Bearer   | Current user profile with relations |

### Members (Admin Only)

| Method | Endpoint           | Description                                      |
| ------ | ------------------ | ------------------------------------------------ |
| GET    | /api/members       | Paginated list (search, status, per_page params) |
| POST   | /api/members       | Create member + profile (transaction)            |
| GET    | /api/members/{id}  | Member details with profile                      |
| PUT    | /api/members/{id}  | Update member + profile                          |
| DELETE | /api/members/{id}  | Soft-delete member                               |

### Subscriptions (Admin Only)

| Method | Endpoint                          | Description                     |
| ------ | --------------------------------- | ------------------------------- |
| GET    | /api/subscriptions                | Filtered list (status, type)    |
| POST   | /api/subscriptions                | Create subscription             |
| GET    | /api/subscriptions/{id}           | Details with user & payments    |
| PUT    | /api/subscriptions/{id}           | Update subscription             |
| DELETE | /api/subscriptions/{id}           | Cancel subscription             |
| GET    | /api/subscriptions/user/{userId}  | All subscriptions for a user    |

### Payments (Admin Only)

| Method | Endpoint                       | Description                                        |
| ------ | ------------------------------ | -------------------------------------------------- |
| GET    | /api/payments                  | Filtered list (status, method, date range)         |
| POST   | /api/payments                  | Record payment (auto-generates receipt number)     |
| GET    | /api/payments/{id}             | Payment with user & subscription                   |
| PUT    | /api/payments/{id}             | Update payment                                     |
| DELETE | /api/payments/{id}             | Delete payment                                     |
| GET    | /api/payments/user/{userId}    | All payments for a user                            |
| GET    | /api/payments/summary          | Aggregated totals (collected, pending, counts)     |

### Maintenance Requests (All Authenticated Users)

| Method | Endpoint                     | Auth          | Description                              |
| ------ | ---------------------------- | ------------- | ---------------------------------------- |
| GET    | /api/maintenance             | Bearer        | Members: own only; Admin: all. Filterable |
| POST   | /api/maintenance             | Bearer        | Submit request (auto user_id)            |
| GET    | /api/maintenance/{id}        | Bearer        | Members can only view own                |
| PUT    | /api/maintenance/{id}        | Admin         | Update status; sends notification        |
| DELETE | /api/maintenance/{id}        | Bearer        | Members: own pending only                |
| GET    | /api/maintenance-summary     | Admin         | Stats: total, pending, in_progress, etc. |

### Complaints (All Authenticated Users)

| Method | Endpoint                     | Auth          | Description                              |
| ------ | ---------------------------- | ------------- | ---------------------------------------- |
| GET    | /api/complaints              | Bearer        | Members: own only; Admin: all. Filterable |
| POST   | /api/complaints              | Bearer        | File complaint (auto user_id)            |
| GET    | /api/complaints/{id}         | Bearer        | Members can only view own                |
| PUT    | /api/complaints/{id}         | Admin         | Update status; sends notification        |
| DELETE | /api/complaints/{id}         | Bearer        | Members: own open only                   |
| GET    | /api/complaints-summary      | Admin         | Stats: total, open, under_review, etc.   |

### Notifications

| Method | Endpoint                           | Auth          | Description                          |
| ------ | ---------------------------------- | ------------- | ------------------------------------ |
| GET    | /api/notifications                 | Bearer        | Admin: all; Member: own + broadcasts |
| POST   | /api/notifications                 | Admin         | Send targeted or broadcast           |
| GET    | /api/notifications/unread-count    | Bearer        | Unread notification count            |
| PUT    | /api/notifications/{id}/read       | Bearer        | Mark single as read                  |
| POST   | /api/notifications/read-all        | Bearer        | Mark all as read                     |
| DELETE | /api/notifications/{id}            | Admin         | Delete notification                  |

### Dashboard & Reports (Admin Only)

| Method | Endpoint                  | Description                                                   |
| ------ | ------------------------- | ------------------------------------------------------------- |
| GET    | /api/dashboard/stats      | Aggregated stats (members, subscriptions, payments, requests) |
| GET    | /api/dashboard/activity   | Recent payments, maintenance, complaints (limit param)        |
| GET    | /api/reports/financial    | Date-range financial report with method & monthly breakdowns  |
| GET    | /api/reports/members      | Member status report (active, inactive, subscriptions)        |

> Full request/response schemas with examples are available in the **Swagger UI** at http://127.0.0.1:8000/api/documentation.

---

## Frontend Pages

| Page                  | Access   | Features                                                                                         |
| --------------------- | -------- | ------------------------------------------------------------------------------------------------ |
| **Login**             | Public   | Email/password form, pre-filled demo credentials, loading states                                  |
| **Dashboard**         | All      | Admin: 7 stat cards + recent activity tables. Member: unit info + own requests                    |
| **Members**           | Admin    | Search, status filter, CRUD with modal forms (account info + unit info), view details, soft-delete |
| **Subscriptions**     | Admin    | Type/status filters, CRUD, auto-calculated amounts (monthly=500, quarterly=1400, yearly=5000 EGP) |
| **Payments**          | Admin    | Summary cards, status/method filters, CRUD, auto receipt numbers, member & subscription selection  |
| **Maintenance**       | All      | Status/priority/category filters, submit requests, admin updates with notes & notifications       |
| **Complaints**        | All      | Status/category filters, file complaints, admin response with notifications                       |
| **Notifications**     | All      | Read/unread filter, mark read, admin: send targeted or broadcast notifications                    |
| **Reports**           | Admin    | Date picker, financial report (by method + monthly), member report, maintenance & complaint stats, print support |

### Frontend Architecture

- **api.js** — HTTP client wrapper with automatic Bearer token injection, 401 auto-redirect, and JSON parsing
- **auth.js** — Session management (`localStorage`), page guards (`requireAuth`, `requireAdmin`), role checking
- **app.js** — UI framework: dynamic sidebar with role-based navigation, notification polling (30s), toast alerts, modal management, delete confirmation dialogs, pagination, currency formatting (EGP), XSS prevention
- **style.css** — Complete design system with CSS custom properties, responsive breakpoints, and 35+ component styles

---

## Authentication & Authorization

### Token Flow

1. `POST /api/login` with `{email, password}` → returns `{user, token}`
2. Store token in `localStorage` as `auth_token`
3. All subsequent requests include `Authorization: Bearer <token>`
4. `POST /api/logout` revokes the token server-side

### Role-Based Access

| Role   | Capabilities                                                              |
| ------ | ------------------------------------------------------------------------- |
| Admin  | Full CRUD on all resources, dashboard stats, reports, send notifications  |
| Member | View own maintenance/complaints, submit requests, receive notifications   |

Enforced by `CheckRole` middleware: `->middleware('role:admin')` on admin routes. Members attempting admin routes receive a 403 response.

---

## Services Layer

Each domain has a dedicated service class encapsulating business logic:

| Service                | Key Responsibilities                                                                 |
| ---------------------- | ------------------------------------------------------------------------------------ |
| **AuthService**        | Credential validation, token creation/revocation, profile loading                    |
| **MemberService**      | Paginated member listing with search, user+profile creation in DB transaction        |
| **SubscriptionService**| Filtered listing, CRUD, cancellation, expired subscription auto-detection            |
| **PaymentService**     | Filtered listing, CRUD, auto receipt number generation (`RCP-YYYYMMDD-XXXXXX`)       |
| **MaintenanceService** | Filtered listing, CRUD, auto-set `resolved_at` on completion, summary statistics     |
| **ComplaintService**   | Filtered listing, CRUD, auto-set `resolved_at` on resolution, summary statistics     |
| **NotificationService**| User + broadcast notifications, read/unread management, admin broadcast capabilities |
| **DashboardService**   | Aggregated stats, recent activity feed, financial reports with breakdowns             |

---

## Validation Rules

### Login
- `email`: required, email format
- `password`: required, string, min 6 characters

### Create Member
- **Account:** `name` (required, max 255), `email` (required, unique), `password` (required, min 6), `phone` (optional, max 20), `is_active` (optional, boolean)
- **Profile:** `unit_number` (required, max 50), `building` (optional, max 100), `floor` (optional, integer ≥ 0), `national_id` (optional, max 50), `date_of_birth` (optional, date), `family_members` (optional, integer ≥ 1), `address` (optional, max 500), `membership_status` (optional, in: active/inactive/suspended), `move_in_date` (optional, date)

### Create Subscription
- `user_id` (required, must exist), `type` (required, in: monthly/quarterly/yearly), `amount` (required, numeric ≥ 0), `start_date` (required, date), `end_date` (required, date, after start_date), `status` (optional, in: active/expired/cancelled/pending), `notes` (optional, max 1000)

### Create Payment
- `user_id` (required, must exist), `subscription_id` (optional, must exist), `amount` (required, numeric ≥ 0), `payment_date` (required, date), `payment_method` (required, in: cash/bank_transfer/online/check), `status` (optional, in: paid/pending/failed/refunded), `notes` (optional, max 1000)

### Create Maintenance Request
- `title` (required, max 255), `description` (required, max 2000), `category` (required, in: plumbing/electrical/structural/cleaning/elevator/parking/other), `priority` (optional, in: low/medium/high/urgent), `location` (optional, max 255)

### Create Complaint
- `subject` (required, max 255), `description` (required, max 2000), `category` (required, in: noise/parking/cleanliness/security/neighbor_dispute/rule_violation/other)

### Send Notification
- `user_id` (optional, must exist), `title` (required, max 255), `message` (required, max 2000), `type` (optional, in: info/warning/success/danger/payment_reminder/maintenance_update/complaint_update/announcement), `is_broadcast` (optional, boolean)

---

## Seed Data

The database seeder creates realistic test data:

| Data Type              | Count | Details                                                            |
| ---------------------- | ----- | ------------------------------------------------------------------ |
| Admin user             | 1     | System Admin                                                       |
| Member users           | 9     | Across Buildings A, B, C with profiles                             |
| Member profiles        | 9     | Units A-001 through C-201, varied floors and family sizes          |
| Subscriptions          | 9     | Mix of monthly (500 EGP), quarterly (1400 EGP), yearly (5000 EGP) |
| Payments               | ~12   | Paid + pending, various methods, auto receipt numbers              |
| Maintenance requests   | 6     | Water leak, elevator, broken light, wall crack, parking, AC        |
| Complaints             | 5     | Noise, parking, garbage, broken gate, neighbor dispute             |
| Notifications          | ~7    | 2 broadcasts + targeted payment reminders                          |

---

## Configuration

### Key Environment Variables (`.env`)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=residential_management
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,127.0.0.1,127.0.0.1:8000
FRONTEND_URL=http://localhost:5500
L5_SWAGGER_GENERATE_ALWAYS=true
```

### CORS (`config/cors.php`)

Allowed origins: `http://localhost:5500`, `http://localhost:3000`, `http://127.0.0.1:5500`, `http://127.0.0.1:3000`. All methods and headers allowed. Credentials supported.

### Auth (`config/auth.php`)

Default guard: `sanctum`. Provider: Eloquent with `App\Models\User`.

---

## Scripts

| Script          | Purpose                                                                             |
| --------------- | ----------------------------------------------------------------------------------- |
| `START.bat`     | Double-click launcher — runs `setup.ps1` with PowerShell execution policy bypass    |
| `STOP.bat`      | Double-click — runs `stop.ps1` to kill all servers                                   |
| `setup.ps1`     | Full automated setup: checks 8 prerequisites, starts services, seeds DB, runs health check |
| `stop.ps1`      | Finds and kills all running PHP processes (backend + frontend servers)                |

### Setup Script Steps (setup.ps1)

1. Check PHP installation
2. Check & start Apache (XAMPP)
3. Check & start MySQL (XAMPP)
4. Check & create database + run migrations & seeders
5. Check Composer dependencies
6. Check `.env` & generate `APP_KEY`
7. Create required storage directories
8. Verify PHP extensions
9. Clear & optimize Laravel caches
10. Start backend server (port 8000)
11. Start frontend server (port 5500)
12. Run API health check
13. Open browser

---

## License

This project is licensed under the MIT License. See [LICENSE](LICENSE) for details.

---

**Built by Ahmed Fahmy** — [fhmy8308@gmail.com](mailto:fhmy8308@gmail.com)
