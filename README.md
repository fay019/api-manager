# 🚀 API Manager - Laravel 13 + Filament v5

A production-ready, modular API hub system for centralizing multiple APIs with secure API key authentication, CORS per-client control, comprehensive logging, and a Filament v5 admin panel on shared hosting.

**📦 GitHub Repository**: [fay019/api-manager](https://github.com/fay019/api-manager)
**🔗 Clone & Deploy**: `git clone https://github.com/fay019/api-manager.git`
**⭐ Version**: 1.0.0 | **✨ Installation**: assistant `/setup`

---

## ⚙️ Application Lifecycle: Binary State Switch

The application operates in two mutually exclusive modes based on the presence of `storage/app/installed.lock`.

### 1. PRE-INSTALL Mode (Setup Wizard)
*   **Trigger**: `installed.lock` is missing.
*   **Behavior**: 
    *   Only `routes/setup.php` is loaded.
    *   Standard app routes are **not registered**, preventing conflicts with Livewire v3.
    *   **Stateless architecture**: No standard Laravel sessions or encrypted cookies are used to avoid `DECRYPT_FAILED` errors when `APP_KEY` changes.
    *   Progress is stored in `storage/app/setup/progress_[token].json`.

### 2. POST-INSTALL Mode (Standard Laravel)
*   **Trigger**: `installed.lock` exists.
*   **Behavior**: Normal Laravel lifecycle with Filament and Livewire fully enabled. The setup wizard is physically inaccessible.

---

## 🛑 Resetting the Application

If you need to restart the installation process, use the dedicated CLI command (forbidden in production):

```bash
php artisan app:danger-reset
```

*You can also reset the application from the **Admin Panel > Settings > Danger Zone**.*

---

## ✨ Core Features

| Feature | Description |
|---------|-------------|
| 🔌 **Modular API Architecture** | `/api/v1/` versioning with independent module structure |
| 🤖 **Multi-Service Support** | Support for IA, Payment, Custom services with isolated access control |
| 🔐 **Secure API Keys** | Encrypted keys with per-client & per-key endpoint restrictions, IP whitelisting |
| 🛡️ **Unified Authentication** | `UniversalAuthentication` middleware with service-based access control |
| 🌍 **CORS Control** | Per-client allowed origins list with strict validation |
| 📊 **Request Logging** | Complete audit trail with service/endpoint tracking and performance metrics |
| 🎨 **Filament v5 Admin** | Comprehensive dashboard for managing clients, keys, logs, and services |
| 👥 **User Management** | Public login/profile pages + Filament admin resource for user CRUD |
| 🎯 **Promo API Module** | Multilingual banners (FR, EN, DE, AR), smart selection, tracking, version history |
| 📦 **Shared Hosting Ready** | No Node.js, minimal dependencies, SQLite/MySQL support |
| 📚 **Dynamic Documentation** | Markdown to HTML conversion with beautiful styling |
| 🌐 **Multilingual Support** | Full i18n with FR, EN, DE translations for UI, admin, errors, and public pages |
| 🌙 **Dark Mode** | Full CSS dark mode support across all pages (login, profile, error pages) |
| 🏥 **Health Check API** | Comprehensive system health monitoring with configurable checks and full multilingual support |

---

## 🌐 Multilingual Support (i18n)

The application is **fully internationalized** with support for **French, English, and German**.

### Supported Languages
- 🇫🇷 **Français** (FR) - Default
- 🇬🇧 **English** (EN)
- 🇩🇪 **Deutsch** (DE)

### Features
- ✅ **Automatic Detection** - Browser language preference automatically detected via `Accept-Language` header
- ✅ **User Selection** - Language selector buttons (FR/EN/DE) in navbar
- ✅ **Session Persistence** - Selected language persists across pages
- ✅ **No URL Prefixes** - Clean URLs `/admin` instead of `/en/admin`
- ✅ **Complete Coverage**:
  - 📖 Setup Wizard (multilingual installation)
  - 📖 Public pages (home, docs, footer)
  - ⚙️ Admin panel (all resources, pages, forms)
  - ❌ Error pages (401, 403, 404, 419, 500, 503)
  - 📧 Contact form and notifications
  - 🎨 All UI labels and buttons
- ✅ **Dark Mode Aware** - Translations respect light/dark theme
- ✅ **V4 Styles** - Modernized CSS for setup and public pages

### Language Files Structure
```
lang/
├── fr/
│   ├── app.php          # Public pages, navbar, footer, theme
│   ├── errors.php       # Error pages
│   ├── filament.php     # Admin panel, resources
│   ├── contact.php      # Contact form
│   └── setup.php        # Installation wizard
├── en/
│   ├── app.php
│   ├── errors.php
│   ├── filament.php
│   ├── contact.php
│   └── setup.php
└── de/
    ├── app.php
    ├── errors.php
    ├── filament.php
    ├── contact.php
    └── setup.php
```

### Switching Languages
- **Setup Wizard**: Choose language on welcome page (Step 1)
- **Admin Panel**: Click language button (FR/EN/DE) in top navbar
- **Public Pages**: Click locale switcher in navbar
- **Programmatically**: `POST /locale/{locale}` where locale is `fr`, `en`, or `de`

### Developer Notes
- Use `__('app.key.nested')` for translations in Blade templates
- Locale middleware (`SetLocale`) auto-loads based on session > browser preference > config
- New strings automatically fallback to English if translation missing
- All forms and validation messages translated

---

## 🤖 Multi-Service API Support

The application supports **multiple service types** with isolated access control, allowing you to expose different APIs (IA, Payment, Custom) with fine-grained permission management.

### Service Types

```
🤖 IA Service
   ├─ Endpoint: /api/v1/ai/*
   ├─ Use Case: AI/ML models, LLM calls
   └─ Example: /api/v1/ai/generate, /api/v1/ai/models

💳 Payment Service
   ├─ Endpoint: /api/v1/payments/*
   ├─ Use Case: Payment processing, billing
   └─ Example: /api/v1/payments/charge, /api/v1/payments/refund

⚙️ Custom Service
   ├─ Endpoint: Flexible (configurable)
   ├─ Use Case: Custom APIs with multi-endpoint access
   └─ Example: ["api/v1/reports/*", "api/v1/export/*"]
```

### Features

✅ **Service-Based Access Control** - Each service type has isolated access  
✅ **Application-Level Restrictions** - Services can define which endpoints are accessible  
✅ **Key-Level Restrictions** - Individual keys can be further restricted  
✅ **Unified Authentication** - Single `UniversalAuthentication` middleware for all services  
✅ **Complete Audit Trail** - Service type, endpoint, and organization tracked in logs  
✅ **Extensible** - Easy to add new service types (Payment, Custom, etc.)

### Configuration

**Create an IA Service:**
```
Navigate to /admin → API Clients → Create
  Name: "My IA Application"
  Type: 🤖 IA Service
  Allowed Endpoints: (leave empty or specify: api/v1/ai/*)
```

**Create a Key:**
```
Navigate to /admin → API Keys → Create
  Application: "My IA Application"
  Type: API Key
  Allowed Endpoints: (leave empty or restrict to specific endpoints)
  IP Whitelist: (optional: restrict to specific IPs)
```

**Use the Key:**
```bash
curl -X POST https://api-manager.test/api/v1/ai/generate \
  -H "X-API-KEY: sk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{"prompt": "Hello!", "model": "llama3.2:3b"}'
```

### Logging & Analytics

Every API request logs:
- **Service** - Which service was accessed (ia, payment, custom)
- **Organization** - Which client/company made the request
- **Endpoint** - Specific endpoint called (api/v1/ai/generate)
- **Duration** - Request execution time (ms)
- **Request/Response Size** - Traffic analytics
- **Status** - Success (2xx) or error (4xx, 5xx)

Navigate to `/admin → API Request Logs` to:
- Filter by service type
- Filter by organization
- Filter by endpoint
- Analyze performance metrics

---

## 👥 Public Authentication & User Management

The application features a complete public authentication system separate from the Filament admin panel, with user profile management and admin user management capabilities.

### User Roles

- 🔓 **Public Users** - Can login and manage their own profiles at `/profile`
- 👨‍💼 **Admin Users** - Have access to Filament admin panel at `/admin` + all public features

### Public Authentication

**Login Page:** `GET /login` (or `POST /login` to authenticate)

- Responsive design with gradient header
- Form validation with helpful error messages
- Dark mode compatible
- Multilingual (FR, EN, DE)
- Redirects admins to `/admin`, regular users to `/profile`

**Profile Page:** `GET /profile` (protected, requires login)

- Edit profile name and email
- Change password securely
- Form validation and success messages
- Dark mode compatible
- Multilingual (FR, EN, DE)

### Admin User Management

**Filament Resource:** `/admin/resources/users`

Admins can:
- ✅ Create new users (auto-generated temporary password)
- ✅ Edit user details (name, email)
- ✅ Change user passwords securely
- ✅ Delete users
- ✅ Assign admin roles
- ✅ View user creation/update timestamps

**Password Security:**
- Passwords always hashed with bcrypt (never stored in plain text)
- Passwords required on user creation
- Passwords optional on user edit (only update if changed)
- Separate password field with secure hashing on save

### Authentication Flow

```
Public User → GET /login → Form → POST /login → Redirect to /profile
           ↓
Admin User → GET /login → Form → POST /login → Redirect to /admin

Profile Edit → POST /profile → Validate → Save → Redirect with success message
Password Change → Hash with bcrypt → Save → Validate → Success
```

---

## 🎨 Dark Mode Support

The application includes **complete dark mode support** across all pages with CSS-based theme switching:

### Features

✅ **Automatic Detection** - Respects browser's `prefers-color-scheme` preference  
✅ **User Toggle** - Theme switcher button in navbar (☀️/🌙)  
✅ **Persistent** - Theme preference stored in `localStorage`  
✅ **No Flash** - Applies theme before page renders (no white flash)  
✅ **Complete Coverage** - All pages support dark mode:
  - Login page with dark gradient header
  - Profile page with dark form styling
  - Home page with dark background and text
  - Error pages (404, 403, 401, 419, 500, 503)
  - Admin panel (Filament v5)

### Dark Mode Implementation

Uses CSS with `html.dark` selector:

```css
/* Light mode (default) */
.header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

/* Dark mode */
html.dark .header {
    background: rgb(30, 41, 59);
    color: #f3f4f6;
}
```

### Testing Dark Mode

1. Click the theme toggle (☀️/🌙) in navbar
2. Verify all text is readable in both light and dark modes
3. Verify backgrounds contrast is sufficient
4. Verify form inputs are visible
5. Verify buttons have proper styling

---

## 🎯 Quick Start

### Prerequisites

- **PHP 8.2+** with required extensions (bcmath, ctype, json, mbstring, openssl, pdo, tokenizer, xml)
- **MySQL 5.7+** or **SQLite** (for local development)
- **Composer** installed globally
- **Node.js** 18+ (optional, for frontend assets)

### Installation from GitHub (Recommended)

```bash
# 1. Clone from GitHub
git clone https://github.com/fay019/api-manager.git
cd api-manager

# 2. Install dependencies
composer install

# 3. Automated installation (handles everything in 9 steps!)
php artisan install
```

**That's it!** Your application is ready. ✨

### Start Development Server

```bash
php artisan serve
# Or use composer dev (includes queue + logs)
composer dev
```

**Access the application:**
- 🌐 **Frontend**: http://localhost:8000
- 🔧 **Admin Panel**: http://localhost:8000/admin
- 📚 **Documentation**: http://localhost:8000/docs

**Default Admin Credentials:**
```
Email: admin@moussouni.dev
Password: password

⚠️ IMPORTANT: Change this password immediately in production!
```

**Access:**
- 🏠 **Public Pages**: `/` (no login required)
- 🔐 **User Login**: `/login` (public users)
- 👤 **User Profile**: `/profile` (requires login)
- 🔧 **Admin Panel**: `/admin` (admin users only)

---

## ⚙️ Installation System

### 🆘 Bootstrap Diagnostics (If Something Goes Wrong)

If you see a **500 error on first access**, visit one of these completely independent pages:

**Plain Text Diagnostic** (ultra-simple, works if HTML fails):
```
https://your-domain.com/diagnostic.php
```

**Full HTML Installation Page** (interactive with UI):
```
https://your-domain.com/install.php
```

Both pages will:
- ✅ **Show diagnostic information** (PHP version, extensions, permissions)
- ✅ **Create missing directories** automatically
- ✅ **Create .env file** from .env.example
- ✅ **Test filesystem permissions** and report issues
- ✅ **Detect Composer status** and run install if needed
- ✅ **Create SQLite database** and sessions table
- ✅ **Write detailed logs** to `storage/logs/install-diagnostic.log`
- ✅ **Work even if Laravel is completely broken!**

**Why these exist:**
- These files have **zero Laravel dependencies**
- They run **before Laravel bootstraps**
- They execute **even if .env is missing or directories don't exist**
- They **capture all PHP errors** and log them for debugging

### Web-Based Setup Wizard (Recommended)

**Automatic detection:** Visit any page → Setup Wizard appears if not installed

The wizard asks for:
1. **Site Information** + **Database Type** (SQLite/MySQL/PostgreSQL)
2. **Database Details** (if MySQL/PostgreSQL - skipped for SQLite)
3. **Confirmation** → Installation completes automatically

**Automated tasks:**
- ✅ Installs Composer dependencies
- ✅ Generates APP_KEY encryption key
- ✅ Creates all required directories
- ✅ Creates SQLite database file (if chosen)
- ✅ Updates .env with all settings
- ✅ Runs all database migrations
- ✅ Initializes modules
- ✅ Seeds initial data
- ✅ Creates admin user account

### One-Command Installation (CLI Alternative)

```bash
php artisan install
```

For servers without web access or CI/CD pipelines.

### Useful Commands

```bash
# Validate installation
php artisan validate:install

# Discover modules
php artisan discover:modules

# Step-by-step installation (for CI/CD)
php artisan install --step=requirements
php artisan install --step=database
php artisan install --step=modules

# Development
php artisan serve
composer dev        # Concurrent: server + queue + logs + Vite

# Testing
composer test
```

### Creating New Modules

The architecture is **fully modular**. Add features by creating modules:

```bash
mkdir -p app/Modules/YourModule/Models
mkdir -p app/Modules/YourModule/Migrations
mkdir -p app/Modules/YourModule/Http/Controllers

# Create YourModuleModule.php (extends BaseModule)
# Add migrations - auto-discovered!
# Add routes - auto-registered!

# Reinstall
php artisan install
```

See [MODULE_CREATION.md](./docs/MODULE_CREATION.md) for complete guide.

---

## 📡 API Endpoints Overview

### Health Check (Public)
```bash
GET /api/v1/health
```

Returns comprehensive system health status including:
- **Cache** - Write/read functionality
- **Logs** - Directory writability
- **Disk Space** - Usage and warnings
- **Storage** - All directories writability
- **Mail** - SMTP configuration
- **Database** - Connection status
- **PHP Extensions** - Required extensions loaded
- **API Response Time** - Response latency measurement
- **Configuration** - Critical environment variables

Response: `{"success": true, "data": {"status": "ok", "timestamp": "...", "checks": {...}}}`

**Full multilingual support (FR, EN, DE)** - All messages display in the user's language.

### FayCast Stats v1 (Public, recommended)
```bash
GET /api/v2/stats
```

Returns the FayCast Stats v1 envelope expected by FayCast Hub: `version: "1.0"`, `updated_at`, `site` and a `stats` object. No API key, cookie or CSRF token is required.

Stats keys: `api_requests`, `documentation_pages`, `published_promos`, `languages`, `api_services`, `api_clients`, `api_keys`. Each entry is an `integer` / `counter` with `value`, `priority`, `icon` and `labels` (FR/EN/DE).

```bash
curl -i -H "Accept: application/json" https://api.moussouni.dev/api/v2/stats
```

- **Contract version:** `"1.0"` (the URL is `/api/v2`, the FayCast contract is v1.0)
- **Cache:** 5 minutes (`public_stats_faycast_v1`)
- **Rate limit:** 10 requests/minute per IP (public API limit)
- **Error:** HTTP 500 with `{"error":"stats_unavailable","message":"Statistics are temporarily unavailable."}`
- **Closed contract:** root contains only `version`, `updated_at`, `site` and `stats`; no flat counters, no `data` wrapper.
- **Zero values:** kept in `stats`; FayCast Hub's administration can hide them.
- **Excluded calls:** `/api/v1/stats` and `/api/v2/stats` are not counted in `api_requests` and do not move `updated_at`.

See [API.md](./docs/API.md) for the complete contract and the legacy endpoint.

### Legacy Flat Format (Public, backward compatibility)
```bash
GET /api/v1/stats
```

Kept for backward compatibility. FayCast Hub detects and displays this flat format as **legacy**; new integrations should use `/api/v2/stats` above.

Returns a flat JSON object (no `data` wrapper) with real, read-only KPIs. Keys: `updated_at`, `site` (`name`, `url`, `description`, `descriptions`), and the integer counters `api_requests`, `api_services`, `api_clients`, `api_keys`, `documentation_pages`, `published_promos`, `languages`.

```bash
curl -i -H "Accept: application/json" https://api.moussouni.dev/api/v1/stats
```

- **Cache:** 5 minutes (`public_stats_v1`)
- **Rate limit:** 10 requests/minute per IP (public API limit)
- **Error:** HTTP 500 with `{"error":"stats_unavailable","message":"Statistics are temporarily unavailable."}`
- **Languages:** `site.descriptions` only contains translations that exist (FR, EN, DE); Arabic is omitted rather than invented.

### Get Active Promo Banner
```bash
GET /api/v1/promo/banner.json
X-API-KEY: apk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

### Track Promo Event
```bash
POST /api/v1/promo/event
X-API-KEY: apk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx

Body: {
  "promo_id": 1,
  "event_type": "impression|click|dismiss",
  "session_id": "abc123",
  "url": "https://example.com"
}
```

For complete API documentation, see **[API.md](./docs/API.md)**

---

## 🏥 Health Check Administration

### Health Check Page

Located at `/admin/health-check-settings`, the Health Check administration page allows you to:

**1. Configure Health Checks**
- Toggle individual checks on/off (9 available checks)
- Each check has its own toggle button with description
- Settings persist to the database

**2. Run Tests**
- Click "Test Health Check" button to run all enabled checks
- Results display without page refresh (AJAX)
- Shows individual check status (✓ ok, ⚠ warning, ✕ error)
- View raw JSON response for detailed analysis

**3. Supported Health Checks**

| Check | Purpose | Languages |
|-------|---------|-----------|
| **Cache** | Verify cache write/read functionality | FR, EN, DE |
| **Logs** | Check logs directory writability | FR, EN, DE |
| **Disk Space** | Monitor disk usage (warns if > 90%) | FR, EN, DE |
| **Storage** | Verify all storage directories writable | FR, EN, DE |
| **Mail** | Validate SMTP configuration | FR, EN, DE |
| **Database** | Test database connectivity | FR, EN, DE |
| **PHP Extensions** | Check required extensions loaded | FR, EN, DE |
| **API Response Time** | Measure API latency | FR, EN, DE |
| **Configuration** | Validate critical environment variables | FR, EN, DE |

### API Endpoint

**Public endpoint** (no authentication required):
```bash
curl https://api.moussouni.dev/api/v1/health
```

**Admin test endpoint** (requires login):
```bash
POST /admin/health-check/test
X-CSRF-Token: [token]
```

Both endpoints return identical multilingual health data.

---

## 🔑 Creating API Clients & Keys

### Via Admin Panel (Recommended)

1. **Login** to `/admin`
2. **Go to** API Management → API Clients
3. **Create new client** with:
   - Name (e.g., "Mobile App", "Web Dashboard")
   - Type (MOBILE, WEB, PARTNER, INTERNAL)
   - Contact info
   - Rate limit (default: 60 req/min)
   - Allowed origins (CORS)
4. **Save client**
5. **Go to** API Keys tab
6. **Create API key** - Copy it immediately (won't be shown again)

### Via API (Programmatically)

See **[CLIENTS.md](./docs/CLIENTS.md)** for detailed client management documentation.

---

## 📁 Project Structure

```
api-manager/
├── app/
│   ├── Enums/                          # Application enums
│   ├── Filament/                       # Filament admin resources
│   │   ├── Pages/                      # Custom pages
│   │   └── Resources/                  # CRUD resources
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                    # API controllers
│   │   │   └── DocsController.php      # Documentation
│   │   ├── Middleware/                 # Authentication, CORS, rate limiting
│   │   └── Responses/                  # Standard API responses
│   ├── Models/                         # Eloquent models
│   ├── Modules/
│   │   └── Promo/                      # Promo module
│   ├── Services/                       # Business logic
│   ├── Observers/                      # Model observers
│   └── Providers/                      # Service providers
│
├── config/
│   └── api.php                         # API configuration
│
├── database/
│   ├── migrations/                     # Database tables
│   └── seeders/                        # Database seeders
│
├── routes/
│   ├── api.php                         # API route definitions
│   ├── api/
│   │   └── v1.php                      # API v1 routes
│   └── web.php                         # Web routes
│
├── resources/
│   ├── views/
│   │   ├── docs/                       # Documentation views
│   │   └── home.blade.php              # Homepage
│   └── css/                            # Stylesheets
│
├── docs/                               # Markdown documentation
│   ├── API.md                          # API reference
│   ├── DATABASE.md                     # Database schema
│   ├── DEPLOYMENT.md                   # Deployment guide
│   ├── CLIENTS.md                      # Client management
│   └── PROMOS.md                       # Promotions system
│
├── public/                             # Web server root
├── storage/                            # Logs, cache, uploads
├── .env.example                        # Environment template
├── artisan                             # Laravel CLI
└── composer.json                       # PHP dependencies
```

---

## 🔧 Adding New API Modules

To create a new API module:

1. **Create module structure:**
   ```bash
   mkdir -p app/Modules/YourModule/Http/Controllers
   ```

2. **Create controller:**
   ```php
   // app/Modules/YourModule/Http/Controllers/YourController.php
   namespace App\Modules\YourModule\Http\Controllers;

   use App\Http\Responses\ApiResponse;

   class YourController {
       public function index() {
           return ApiResponse::success([
               'message' => 'Hello from YourModule'
           ]);
       }
   }
   ```

3. **Create routes file:**
   ```php
   // routes/api/modules/yourmodule.php
   Route::get('/your-endpoint', [\App\Modules\YourModule\Http\Controllers\YourController::class, 'index']);
   ```

4. **Include in v1 routes:**
   ```php
   // routes/api/v1.php
   require __DIR__ . '/modules/yourmodule.php';
   ```

**Automatic Benefits:**
- ✅ API key authentication
- ✅ CORS validation
- ✅ Rate limiting
- ✅ Request logging
- ✅ Standard error handling

---

## 📊 Database Schema

The system uses 8 interconnected tables:

```
┌─────────────────────────────────────────────┐
│                   users                     │
├─────────────────────────────────────────────┤
│ - Admin user management                     │
│ - Password stored as bcrypt hash            │
└──────────┬──────────────────────────────────┘
           │
           ├─── api_clients ──────────────────────┐
           │                                      │
           ├─── promos ──────────────┐            │
           │                         │            │
           └─── promo_versions       └─ promo_events
                                     └─ api_keys ────┬─── api_request_logs
                                                     │
                                                     └─ documentation_settings
```

For detailed schema information, see **[DATABASE.md](./docs/DATABASE.md)**

---

## 🚀 Deployment

### Deploy from GitHub (Recommended)

```bash
# 1. Clone from GitHub
git clone https://github.com/fay019/api-manager.git
cd api-manager

# 2. Install dependencies (production mode)
composer install --no-dev --optimize-autoloader

# 3. Configure environment
cp .env.example .env
nano .env  # Set DB_CONNECTION=mysql, DB_HOST, etc.

# 4. Run installation
php artisan install --force --skip-seeds=dev

# 5. Optimize for production
php artisan optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Set permissions
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data .
```

### Production Deployment

For complete deployment guide to shared hosting:

See **[DEPLOYMENT.md](./docs/DEPLOYMENT.md)** for:
- ✅ PHP requirements verification
- ✅ Database setup & configuration
- ✅ Environment configuration
- ✅ File permissions
- ✅ HTTPS & security hardening
- ✅ Cron jobs setup
- ✅ Monitoring & logging
- ✅ Troubleshooting

### Quick Deploy Checklist

```bash
# Before pushing to production:
- [ ] PHP 8.2+ with all extensions
- [ ] Database created and accessible
- [ ] .env configured for production
- [ ] php artisan install --force completed
- [ ] Storage permissions: chmod -R 755 storage bootstrap/cache
- [ ] Cron job configured (runs every minute)
- [ ] HTTPS enabled
- [ ] Admin password changed
- [ ] APP_DEBUG = false
- [ ] APP_ENV = production
```

### Docker Deployment

```dockerfile
FROM php:8.2-fpm

RUN docker-php-ext-install bcmath json pdo pdo_mysql

COPY . /var/www/html
WORKDIR /var/www/html

RUN composer install --no-dev --optimize-autoloader
RUN php artisan install --force

RUN chown -R www-data:www-data /var/www/html/storage

EXPOSE 9000
```

---

## 🆘 Maintenance Page & Error Recovery

### Static Maintenance Page

If Laravel encounters an error during installation or operation, a **static maintenance page** is available:

**URL:** `https://your-domain.com/maintenance.html`

This page works **independently of Laravel** and provides:
- ✅ Confirmation that the domain is accessible
- ℹ️ Current server time and status
- 🔗 Link to installation wizard (`/setup`)
- 📋 Troubleshooting steps
- 💾 Common solutions (cache clear, permissions, etc.)
- 🔄 Auto-refreshes every 10 seconds to detect recovery

### Bootstrap-Level Protection

The application prepares itself automatically on first request:

**1. In `public/index.php` (BEFORE Laravel loads):**
- ✅ Creates required directories (`storage/`, `bootstrap/cache/`, etc.)
- ✅ Creates `.env` file from `.env.example` if missing
- Eliminates "No environment file" and "Permission denied" errors

**2. In middleware `EnsureDatabaseExists` (BEFORE session loading):**
- ✅ Creates SQLite file if chosen database type
- ✅ Creates sessions table automatically
- Prevents "Sessions table not found" errors

These protections run before Laravel's configuration loads, ensuring the application is ready for anything.

**Result:** Zero 500 errors on first deployment! ✅

### When Static Page Is Useful

- **First deployment**: Domain works but Laravel not yet configured
- **500 errors**: Shows that web server is fine, Laravel has issues
- **Installation failures**: Guides user through troubleshooting
- **Maintenance mode**: Can be manually activated if needed

See **[TROUBLESHOOTING.md](./docs/TROUBLESHOOTING.md)** for detailed error recovery procedures.

---

## 📚 Documentation

### Complete Documentation Suite

| Document | Purpose |
|----------|---------|
| [**AUTH.md**](./docs/AUTH.md) | 🆕 Public authentication, user management, profiles |
| [**MULTILINGUAL.md**](./docs/MULTILINGUAL.md) | Internationalization (i18n) with FR, EN, DE |
| [**TROUBLESHOOTING.md**](./docs/TROUBLESHOOTING.md) | Common issues, debugging, error solutions |
| [**INSTALLATION.md**](./docs/INSTALLATION.md) | Complete installation guide, deployment, troubleshooting |
| [**MODULE_CREATION.md**](./docs/MODULE_CREATION.md) | Create custom modules (tutorial + examples) |
| [**API.md**](./docs/API.md) | Complete API reference with endpoints, authentication, examples |
| [**DATABASE.md**](./docs/DATABASE.md) | Database schema, relationships, migrations, queries |
| [**DEPLOYMENT.md**](./docs/DEPLOYMENT.md) | Production deployment guide for shared hosting |
| [**CLIENTS.md**](./docs/CLIENTS.md) | API client management and configuration |
| [**PROMOS.md**](./docs/PROMOS.md) | Promotional banners system |
| [**ANALYTICS.md**](./docs/ANALYTICS.md) | API analytics, monitoring, request logs |

### Accessing Documentation

1. **In Application**: Visit `/docs` in your browser
2. **In Admin Panel**: Settings → Documentation Settings (manage visibility)
3. **View Raw**: Check `/docs/` directory for markdown files

---

## 🔐 Security Features

| Security Feature | Implementation |
|-----------------|----------------|
| **API Key Hashing** | Bcrypt hashing - raw keys shown only once |
| **Data Privacy** | Session ID, IP, User-Agent hashed with SHA256 |
| **CORS Protection** | Per-client origin whitelist validation |
| **Rate Limiting** | Per-client rate limits (configurable, default 60 req/min) |
| **Request Logging** | Complete audit trail for security monitoring |
| **Input Validation** | All endpoints validate input before processing |
| **HTTPS** | SSL/TLS enforcement for all API calls |
| **Admin Access** | Protected admin panel with login required |

---

## 📊 Monitoring & Analytics

### Admin Dashboard

Track everything from the admin panel:

- **Request Logs**: Filter by client, method, status, date range
- **API Clients**: Monitor active clients and their usage
- **API Keys**: Track key lifecycle (active, expired, revoked, scheduled)
- **Promo Analytics**: Monitor banner impressions, clicks, dismissals
- **Error Tracking**: Identify and troubleshoot failed requests

### Command Line Monitoring

```bash
# Prune old request logs (default: 90 days)
php artisan api:prune-logs --days=90

# Prune old promo events (default: 180 days)
php artisan promo:prune-events --days=180

# View application logs
tail -f storage/logs/laravel.log
```

---

## 🛠️ Configuration

### API Configuration

Edit `config/api.php`:

```php
return [
    // Default rate limit (requests per minute)
    'default_rate_limit' => env('API_DEFAULT_RATE_LIMIT', 60),

    // Public request rate limit (per IP)
    'unauth_rate_limit' => env('API_UNAUTH_RATE_LIMIT', 10),

    // Promo cache duration (seconds)
    'promo_cache_ttl' => env('PROMO_CACHE_TTL', 3600),

    // Request log retention (days)
    'log_retention_days' => env('API_LOG_RETENTION_DAYS', 90),
];
```

### Environment Variables

Key `.env` variables:

```env
# Application
APP_NAME="API Manager"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com

# Reverse proxy (optional; explicit IPs/CIDRs only, comma-separated)
TRUSTED_PROXIES=
# Additional trusted host names, comma-separated
TRUSTED_HOSTS=

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=api_manager
DB_USERNAME=user
DB_PASSWORD=password

# API Configuration
API_DEFAULT_RATE_LIMIT=60
API_UNAUTH_RATE_LIMIT=10
PROMO_CACHE_TTL=3600
API_LOG_RETENTION_DAYS=90
PROMO_EVENT_RETENTION_DAYS=180
```

---

## 🤝 Support & Troubleshooting

### Getting Help

**For detailed troubleshooting guides, see:** [**TROUBLESHOOTING.md**](./docs/TROUBLESHOOTING.md)

That document covers:
- ✅ 500 errors and Laravel crashes
- ✅ Database connection issues
- ✅ Permission problems
- ✅ Installation failures
- ✅ API issues (401, 429, etc.)
- ✅ Server configuration (Nginx, Apache)
- ✅ Debugging with logs and commands

### Quick Common Issues

**500 Error on Admin Panel**
```bash
# Clear cache
php artisan config:clear
php artisan cache:clear

# Verify permissions
chmod -R 755 storage bootstrap/cache
```

**API Endpoints Return 404**
```bash
# Clear and recache routes
php artisan route:clear
php artisan route:cache
```

**Database Connection Error**
```bash
# Verify .env configuration
grep DB_ .env

# Test connection
php artisan tinker
>>> DB::connection()->getPdo();
```

**Domain works but getting 500 error?**
→ Visit `https://your-domain.com/maintenance.html` for guided troubleshooting

---

## 📝 License

Private - Internal use only

---

## 🐛 Debugging & Troubleshooting

### Enhanced Error Pages

The application includes **custom error pages** that provide clear, multilingual information when something goes wrong:

| Error Code | Page | What It Shows |
|-----------|------|---------------|
| **500** | Server Error | Recent logs when `APP_DEBUG=true` |
| **404** | Not Found | Page doesn't exist |
| **403** | Forbidden | Permission denied |
| **401** | Unauthorized | Authentication required |
| **419** | Session Expired | CSRF token expired |
| **503** | Service Unavailable | Application in maintenance |

**Features:**
- ✅ Gradient header background (dark mode compatible)
- ✅ Two navigation buttons:
  - "← Back to Home" - Returns to homepage (`/`)
  - "← Previous Page" - Returns to previous page
- ✅ Fully translated in FR, EN, DE
- ✅ Responsive design (mobile & desktop)
- ✅ Dark mode support with proper contrast

### Enabling Debug Mode

To see detailed error information and logs in the browser:

```bash
# In .env file
APP_DEBUG=true
```

**When enabled:**
- ✅ Error pages display the last 20 log entries
- ✅ Shows exception class, message, file, and line number
- ✅ Displays request URL, method, and user information
- ✅ Links to the complete log file

**Important:** Disable in production:
```bash
# In .env file
APP_DEBUG=false
```

### Viewing Logs

**Real-time logs:**
```bash
tail -f storage/logs/laravel.log
```

**Last 50 lines:**
```bash
tail -50 storage/logs/laravel.log
```

**Search for errors:**
```bash
grep -i "error" storage/logs/laravel.log
grep -i "exception" storage/logs/laravel.log
```

### Common Issues

| Issue | Solution |
|-------|----------|
| 500 error on first visit | Enable APP_DEBUG=true to see details in error page |
| Logs not showing | Check file permissions: `chmod 666 storage/logs/laravel.log` |
| Page keeps redirecting | Check if already installed: `storage/app/installed.lock` exists |
| Database connection error | Verify DB_* values in .env or check `/admin/manage-app-settings` |

---

## 🙋 Need Help?

1. **Enable Debug Mode** - Set `APP_DEBUG=true` in .env to see detailed errors
2. **Check Error Pages** - Visit the page that errors to see logs in browser
3. **Review Application Logs** - `tail -f storage/logs/laravel.log`
4. **Check Documentation** - See relevant documentation files above
5. **Check Admin Panel** - Review detailed error messages in `/admin`
6. **Contact Administrator** - Reach out for production support

---

---

## 🔗 Quick Links

- **GitHub Repository**: [fay019/api-manager](https://github.com/fay019/api-manager)
- **Clone**: `git clone https://github.com/fay019/api-manager.git`
- **Issues & Bugs**: [GitHub Issues](https://github.com/fay019/api-manager/issues)
- **Start Installation**: `php artisan install`

---

## 📊 Project Stats

| Metric | Value |
|--------|-------|
| **Version** | 1.0.0 |
| **Framework** | Laravel 13 |
| **Admin Panel** | Filament v5 |
| **PHP Minimum** | 8.5 |
| **Database** | MySQL 5.7+ / SQLite |
| **Installation Steps** | 9 (automated) |
| **Installation Time** | < 2 minutes |
| **Modules** | Promo (built-in) + Custom |
| **Commands** | 50+ Artisan commands |

---

**Last Updated:** 2026-04-12
**Installation System**: v1.1.0 (Modular, Idempotent, Auto-Discovery)
**Authentication System**: v2.0.0 (Public + Admin, Full i18n, Dark Mode)
**Health Check System**: v2.1.0 (9 Checks, Full i18n, AJAX Testing)
**Status**: ✅ Production Ready

---

## 📝 Recent Changes (v2.1.0 - 2026-04-12)

### ✨ New Features

- **Complete Health Check Translations** (v2.1.0)
  - ✅ All 9 health check messages now translated (FR, EN, DE)
  - ✅ Cache, logs, disk space, storage, mail, database, PHP extensions, API response time
  - ✅ Configuration validation with dynamic environment variables
  - ✅ AJAX test button (no page refresh) with real-time results display
  - ✅ Full multilingual support in admin panel and public API

- **Health Check API Improvements** (v2.1.0)
  - ✅ Refactored `checkEnvironmentVariables()` to use `config()` instead of `env()`
  - ✅ Better compatibility with `php artisan optimize` caching
  - ✅ Database column migrations for 5 new health checks
  - ✅ Configurable per-check toggles in admin panel

- **Public Authentication System** (v1.0)
  - Public login page at `/login` (separate from Filament admin)
  - User profile management at `/profile` (name, email, password change)
  - Automatic role-based redirects (admins → `/admin`, users → `/profile`)

- **Filament User Management Resource** (v1.0)
  - Create, read, update, delete users from admin panel
  - Password hashing with bcrypt (secure, never stored plain)
  - Admin role assignment
  - User creation/update timestamps

- **Complete Dark Mode Support** (v1.0)
  - All pages now support dark mode (login, profile, home, errors)
  - Automatic detection of browser preference
  - Manual toggle via theme switcher button
  - Persistent theme preference in `localStorage`
  - No white flash on page load

- **i18n Translations for Auth** (v1.0)
  - Complete `auth.php` translation files (FR, EN, DE)
  - Login page fully translated
  - Profile page fully translated
  - Password change validation messages

- **Error Page Button Improvements** (v1.0)
  - Separated "Back to Home" vs "Previous Page" buttons
  - Both buttons with separate translation keys
  - Proper routing: `url('/')` vs `url()->previous()`
  - All error pages (401, 403, 404, 419, 500, 503) updated

### 🐛 Fixed

- Dark mode CSS visibility issues
- Login/profile header backgrounds in dark mode
- Button styling contrast in dark mode
- Error page button messages (no longer identical)
- Unicode quote issues in footer translations
- Footer CSS isolation (prevented cross-page styling issues)

### 📚 Documentation Updated

- README.md: Added User Management and Dark Mode sections
- MULTILINGUAL.md: Added auth.php section with key examples
- Updated translation keys documentation
