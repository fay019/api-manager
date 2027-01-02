# 📡 API Documentation

Complete reference for the API Manager REST API with authentication, rate limiting, endpoints, and client implementation examples.

---

## 🌐 Base URL

```
https://api.moussouni.dev/api/v1
```

All API requests are made to this base URL. Use HTTPS in production.

The public FayCast statistics endpoint uses the `/api/v2` base URL — see section 5.

---

## 🔐 Authentication

### API Key Authentication

Most endpoints require authentication via API key in the request header:

```
X-API-KEY: apk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

### Key Lifecycle & Status

Each API key has a lifecycle controlled by dates and manual toggle:

| Property | Description |
|----------|-------------|
| **Starts At** | Key is invalid before this date/time |
| **Expires At** | Key is invalid after this date/time |
| **is_active** | Manual toggle (true = usable, false = revoked) |
| **Client Status** | If client is disabled, all its keys are invalidated |

### Key Status Indicators

| Status | Color | Meaning |
|--------|-------|---------|
| 🟢 **Active** | Green | Key is valid and usable now |
| 🔵 **Scheduled** | Blue | Key will become active in the future |
| 🟠 **Expired** | Orange | `expires_at` date has passed |
| 🔴 **Revoked** | Red | Key manually disabled or client is inactive |

### Rate Limits

| Type | Limit | Notes |
|------|-------|-------|
| **Authenticated** | Per-client (default: 60/min) | Configured per API client |
| **Public** | 10 requests/min per IP | For unauthenticated requests |
| **Monthly Quota** | Configurable | Optional limit per client |

### Rate Limit Headers

Every response includes rate limit information:

```
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
Retry-After: 45
```

### Key Security

API keys are encrypted with AES-256 reversible encryption:
- ✅ Admins can view full key if lost
- ✅ Keys are never logged
- ✅ Raw key shown only once on creation
- ✅ Must be copied immediately

### Multi-Service Support

The API Manager supports **multiple service types** with isolated access control:

| Service | Icon | Authentication | Access Pattern |
|---------|------|----------------|-----------------|
| **🤖 IA** | 🤖 | API Key (X-API-KEY) | `/api/v1/ai/*` |
| **💳 Payment** | 💳 | API Key (X-API-KEY) | `/api/v1/payments/*` |
| **⚙️ Custom** | ⚙️ | API Key (X-API-KEY) | Custom patterns |

#### Service Type Configuration

Each API client is configured with a **service type** that determines:
- Which endpoints are accessible
- Which service the API requests belong to
- Logging and audit trail categorization

```
Example configurations:
- type: "ia" → Can access /api/v1/ai/* endpoints
- type: "payment" → Can access /api/v1/payments/* endpoints
- type: "custom" → Can access custom endpoints via allowed_endpoints list
```

### Endpoint Restrictions

API clients and keys can have **granular endpoint restrictions**:

#### Application-Level Restrictions (ApiClient)

```
Service Type: IA
Allowed Endpoints: (unrestricted)
Result: Can access all /api/v1/ai/* endpoints

Service Type: Payment
Allowed Endpoints: (unrestricted)
Result: Can access all /api/v1/payments/* endpoints

Service Type: Custom
Allowed Endpoints: ["api/v1/reports/*", "api/v1/export/*"]
Result: Can ONLY access those specific patterns
```

#### Key-Level Restrictions (ApiKey)

Individual keys can be further restricted, even if the application allows broader access:

```
Application Allowed: ["api/v1/ai/*"]
Key Allowed: ["api/v1/ai/generate"]
Result: Key can ONLY call /api/v1/ai/generate
(even though app allows other /api/v1/ai/* endpoints)
```

**Validation:** Both application AND key restrictions must be satisfied (AND logic, not OR).

---

## 📤 Response Format

### Success Response (2xx)

```json
{
  "success": true,
  "data": {
    "id": 1,
    "title": "Example",
    "status": "active"
  },
  "meta": {
    "request_id": "req_abc123",
    "timestamp": "2026-01-20T10:30:00Z"
  }
}
```

**Status:** 200 OK, 201 Created, etc.

### Error Response (4xx, 5xx)

```json
{
  "success": false,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable error message",
    "details": {
      "field_name": ["Validation error message"]
    }
  }
}
```

---

## ❌ Error Codes & Status

### Common Error Codes

| Code | Status | Description | Solution |
|------|--------|-------------|----------|
| `UNAUTHORIZED` | 401 | Invalid or missing API key | Verify X-API-KEY header is correct |
| `FORBIDDEN` | 403 | Key expired, revoked, or inactive | Regenerate or activate the key |
| `IP_NOT_ALLOWED` | 403 | IP address not in whitelist | Contact admin to whitelist your IP |
| `ENDPOINT_NOT_ALLOWED` | 403 | Endpoint access restricted | Check allowed_endpoints configuration |
| `NOT_FOUND` | 404 | Resource doesn't exist | Check resource ID exists |
| `VALIDATION_ERROR` | 422 | Invalid request body | Check parameter types and required fields |
| `RATE_LIMIT_EXCEEDED` | 429 | Too many requests | Wait and retry after `Retry-After` seconds |
| `INTERNAL_ERROR` | 500 | Server error | Contact support, check logs |

---

## 🔗 Endpoints

### 1. Health Check

**Public endpoint** - No authentication or rate limiting required

```
GET /health
```

#### Overview

The health check endpoint provides comprehensive system diagnostics for monitoring application health. It performs 9 configurable checks on:
- **Cache** - Write/read functionality test
- **Logs** - Directory writeability verification
- **Disk Space** - Usage monitoring (warns if > 90% used)
- **Storage** - All directories writeability check
- **Mail** - SMTP configuration validation
- **Database** - Connection and connectivity test
- **PHP Extensions** - Required extensions verification
- **API Response Time** - Latency measurement
- **Configuration** - Critical environment variables validation

#### Response Format

```json
{
  "success": true,
  "data": {
    "status": "ok",
    "timestamp": "2026-04-12T23:30:42Z",
    "checks": {
      "cache": {
        "status": "ok",
        "message": "Le cache fonctionne"
      },
      "logs": {
        "status": "ok",
        "message": "Le répertoire des journaux est inscriptible"
      },
      "disk_space": {
        "status": "ok",
        "message": "L'espace disque est sain",
        "free_gb": 644.01,
        "total_gb": 651.93,
        "percent_used": 1.21
      },
      "storage": {
        "status": "ok",
        "message": "Tous les répertoires de stockage sont inscriptibles"
      },
      "mail": {
        "status": "ok",
        "message": "Le courrier est configuré (smtp)"
      },
      "database": {
        "status": "ok",
        "message": "La connexion à la base de données fonctionne"
      },
      "php_extensions": {
        "status": "ok",
        "message": "Toutes les extensions PHP requises sont chargées"
      },
      "api_response_time": {
        "status": "ok",
        "message": "Temps de réponse de l'API : 0.35ms",
        "response_time_ms": 0.35
      },
      "environment_variables": {
        "status": "ok",
        "message": "Toute la configuration requise est définie"
      }
    }
  },
  "meta": []
}
```

*Note: This example shows French translations. The API returns messages in the user's language (FR, EN, or DE).*

#### Check Status Values

| Status | Meaning | Color |
|--------|---------|-------|
| **ok** | Check passed | 🟢 Green |
| **warning** | Check passed with concerns (e.g., disk > 90% used) | 🟠 Orange |
| **error** | Check failed | 🔴 Red |

#### Individual Checks

##### Cache Check
- **What it checks:** Tests cache write/read functionality
- **Response includes:** Status and message
- **Fails if:** Cache driver is not working

##### Logs Check
- **What it checks:** Verifies logs directory exists and is writable
- **Response includes:** Status and message
- **Fails if:** Directory missing or not writable

##### Disk Space Check
- **What it checks:** Monitors available disk space
- **Response includes:** Free GB, Total GB, Percent used
- **Warning if:** More than 90% of disk is used
- **Note:** Important for shared hosting environments

##### Storage Check
- **What it checks:** Verifies all storage directories are writable
- **Directories checked:**
  - `storage/logs`
  - `storage/app`
  - `storage/framework/cache`
  - `storage/framework/sessions`
- **Fails if:** Any directory is missing or not writable

##### Mail Check
- **What it checks:** Validates SMTP mail configuration
- **Response includes:** Status and configured mailer name
- **Fails if:** Mail driver or host not configured

##### Database Check
- **What it checks:** Tests database connection and accessibility
- **Response includes:** Status and connection message
- **Fails if:** Database connection fails or credentials invalid

##### PHP Extensions Check
- **What it checks:** Verifies all required PHP extensions are loaded
- **Extensions checked:**
  - `pdo` - Database abstraction
  - `json` - JSON processing
  - `openssl` - SSL/TLS encryption
  - `mbstring` - Multi-byte string handling
  - `tokenizer` - Code tokenization
  - `xml` - XML processing
  - `ctype` - Character type checking
- **Fails if:** Any required extension is not loaded

##### API Response Time Check
- **What it checks:** Measures API response latency
- **Response includes:** Response time in milliseconds
- **Status levels:**
  - **ok** - < 100ms
  - **warning** - 100-500ms
  - **error** - > 500ms

##### Configuration Check
- **What it checks:** Validates critical environment variables
- **Variables checked:**
  - `APP_KEY` - Application encryption key
  - `DB_HOST` - Database host
  - `DB_DATABASE` - Database name
  - `DB_USERNAME` - Database user
- **Fails if:** Any critical variable is not set

#### Multilingual Support

All health check messages are **fully translated** in:
- 🇫🇷 **French** (FR)
- 🇬🇧 **English** (EN)
- 🇩🇪 **Deutsch** (DE)

The API returns messages in the user's preferred language.

#### Configuration

The health checks are configurable from the admin panel at `/admin/health-check-settings`. You can enable/disable individual checks as needed.

**To configure:**
1. Login to admin panel (`/admin`)
2. Go to System → Health Check Settings
3. Toggle each check on/off
4. Click "Test Health Check" to run tests and view results in real-time

#### Example Usage

```bash
# Test endpoint
curl https://api.example.com/api/v1/health

# Monitor specific checks
curl https://api.example.com/api/v1/health | jq '.data.checks.disk_space'

# Check in CI/CD pipeline
curl -f https://api.example.com/api/v1/health || exit 1
```

#### Use Cases
- ✅ Health monitoring services (Uptime Robot, New Relic)
- ✅ Load balancer liveness probes
- ✅ Kubernetes health checks
- ✅ CI/CD pipeline verification
- ✅ Shared hosting diagnostics
- ✅ System monitoring dashboards

---

### 2. Get Active Promo Banner

Returns the active promotional banner for this client.

```
GET /promo/banner.json
```

**Authentication:** Required (X-API-KEY header)

**Query Parameters:**
- `lang` (optional): The language code (`fr`, `en`, `de`, `ar`). Defaults to `fr`.
- `all_langs` (optional): If set to `true`, returns all available translations in a `translations` object instead of single fields.

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "version": 3,
    "locale": "en",
    "title": "Summer Sale",
    "content": "Get 50% off on selected items",
    "image_url": "https://cdn.example.com/summer-banner.jpg",
    "cta_text": "Shop Now",
    "cta_url": "https://example.com/summer-sale",
    "priority": 10,
    "max_impressions": 5,
    "cooldown_seconds": 86400,
    "display_mode": "fixed_count",
    "start_date": "2026-01-25",
    "end_date": "2026-02-25"
  }
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| **id** | integer | Unique identifier |
| **version** | integer | Version number of the promo |
| **locale** | string | Language code of the returned content (absent if `all_langs=true`) |
| **translations** | object | All available translations (only if `all_langs=true`) |
| **max_impressions** | integer | Max number of views before disappearing |
| **cooldown_seconds** | integer | Wait time (seconds) after manual close |
| **display_mode** | string | `fixed_count`, `unlimited`, `once_per_day`, `once_per_week` |
| **start_date** | string | Campaign start date (YYYY-MM-DD) |
| **end_date** | string | Campaign end date (YYYY-MM-DD) |

**Response (404 - No active promo):**
```json
{
  "success": false,
  "error": {
    "code": "NOT_FOUND",
    "message": "No active promo available",
    "details": {}
  }
}
```

**Caching:** Results cached for 60 seconds

**Selection Logic:**
- Status must be `published`
- `starts_at` ≤ current time (or NULL)
- `ends_at` ≥ current time (or NULL)
- Highest priority first
- Newest creation date as tiebreaker

**Use Case:** Display banners in mobile apps or websites

---

### 3. Track Promo Event

Records user interactions with promotional banners.

```
POST /promo/event
```

**Authentication:** Required (X-API-KEY header)

**Content-Type:** `application/json`

**Request Body:**
```json
{
  "promo_id": 1,
  "event_type": "impression",
  "session_id": "user-session-abc123",
  "url": "https://client-site.com/landing"
}
```

### Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `promo_id` | integer | ✅ Yes | ID of promo to track |
| `event_type` | string | ✅ Yes | `impression` \| `click` \| `dismiss` |
| `session_id` | string | ❌ No | Session identifier (will be hashed) |
| `url` | string | ❌ No | Referring URL |

**Event Types:**
- **impression**: Promo was displayed
- **click**: User clicked the CTA button
- **dismiss**: User closed/dismissed the promo

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "message": "Event tracked successfully"
  }
}
```

**Error Responses:**

| Status | Code | Reason |
|--------|------|--------|
| 422 | `VALIDATION_ERROR` | Invalid `promo_id` or `event_type` |
| 404 | `NOT_FOUND` | Promo with given ID doesn't exist |
| 429 | `RATE_LIMIT_EXCEEDED` | Too many requests for this IP/key |
| 401 | `UNAUTHORIZED` | Invalid API key |
| 403 | `FORBIDDEN` | Origin not in allowed list |

**Privacy Protection:**
- Session ID hashed: `SHA256(session_id)`
- IP address hashed: `SHA256(ip_address)`
- User-Agent hashed: `SHA256(user_agent)`
- Raw data never stored in database

**Use Case:** Analytics, conversion tracking, user engagement metrics

---

### 4. Public Statistics — Legacy Flat Format (Public)

> **Legacy format.** This endpoint is kept for backward compatibility. FayCast Hub detects and displays it as legacy. New integrations should use `/api/v2/stats` (section 5).

Read-only endpoint designed for project portfolios and dashboards. It requires no API key, no cookie and no CSRF token. Base path: `/api/v1` (full URL: `https://api.moussouni.dev/api/v1/stats`).

```
GET /stats
```

**Authentication:** None

**Rate limit:** 10 requests/minute per IP (public API limit)

**Response (200 OK):** a JSON object directly at the root — there is no `data` wrapper.

```json
{
  "updated_at": "2027-01-01T17:40:28+00:00",
  "site": {
    "name": "API Manager",
    "url": "https://api.moussouni.dev",
    "description": "API Manager est une plateforme modulaire développée avec Laravel pour centraliser la gestion, la sécurisation et l’analyse de services API REST.",
    "descriptions": {
      "fr": "API Manager est une plateforme modulaire développée avec Laravel pour centraliser la gestion, la sécurisation et l’analyse de services API REST.",
      "en": "Production-Ready API Hub",
      "de": "Produktionsreife API-Hub"
    }
  },
  "api_requests": 364277,
  "api_services": 0,
  "api_clients": 0,
  "api_keys": 0,
  "documentation_pages": 2,
  "published_promos": 1,
  "languages": 3
}
```

**Fields:**

| Key | Type | Description |
|-----|------|-------------|
| `updated_at` | string \| null | Date of the latest real data change (logs, services, clients, keys, documentation, promos, site settings), **not** the request time. ISO 8601 with timezone; UTC in production. |
| `site.name` | string | Public site name (`site_settings.site_name`, otherwise `APP_NAME`). |
| `site.url` | string | Absolute site URL from `APP_URL`, without a trailing slash. |
| `site.description` | string | Short default description: the French reference description, falling back to the application locale if it is missing. |
| `site.descriptions` | object | Short plain-text descriptions for the translations that actually exist (`fr`, `en`, `de`). A missing language is omitted, never invented. |
| `api_requests` | integer | Total logged API calls, current table plus archive, excluding calls to this endpoint. |
| `api_services` | integer | Active API services. |
| `api_clients` | integer | Active API clients. |
| `api_keys` | integer | Active, currently valid API keys belonging to an active API client. |
| `documentation_pages` | integer | Visible documentation pages. |
| `published_promos` | integer | Promotional banners with the `published` status. |
| `languages` | integer | Number of available site description translations. |

**Caching:** the response is cached for **5 minutes** (key `public_stats_v1`). A data change may therefore take up to 5 minutes to appear.

**Errors:** any internal failure returns HTTP **500** with a JSON body — never an empty or invalid JSON with status 200:

```json
{
  "error": "stats_unavailable",
  "message": "Statistics are temporarily unavailable."
}
```

Technical details are logged server-side and are never exposed in the response.

**Example:**

```bash
curl -i -H "Accept: application/json" https://api.moussouni.dev/api/v1/stats
```

**Notes:**
- A counter equal to `0` is a real value, not missing data.
- The endpoint reads the database on cache misses, so availability depends on the database.
- No personal data, API key or secret is returned.
- Calls to `/api/v1/stats` and `/api/v2/stats` are excluded from `api_requests` and from `updated_at`.

---

### 5. FayCast Stats v1 — Public Statistics (Public, recommended)

Full URL:

```
GET https://api.moussouni.dev/api/v2/stats
```

This endpoint exposes the **FayCast Stats v1** contract expected by FayCast Hub. It is public, read-only and requires no API key, cookie or CSRF token. `/api/v1/stats` (section 4) remains available as a legacy flat format; new integrations should use this endpoint. The response follows the official `faycast-stats-v1.json` schema.

**Response (200 OK):** a closed JSON object at the root, with only `version`, `updated_at`, `site` and `stats`.

```json
{
  "version": "1.0",
  "updated_at": "2027-01-02T14:49:27+00:00",
  "site": {
    "name": "API Manager",
    "url": "https://api.moussouni.dev",
    "description": "API Manager est une plateforme modulaire développée avec Laravel pour centraliser la gestion, la sécurisation et l’analyse de services API REST.",
    "descriptions": {
      "fr": "API Manager est une plateforme modulaire développée avec Laravel pour centraliser la gestion, la sécurisation et l’analyse de services API REST.",
      "en": "Production-Ready API Hub",
      "de": "Produktionsreife API-Hub"
    }
  },
  "stats": {
    "api_requests": {
      "value": 364279,
      "type": "integer",
      "format": "counter",
      "priority": 1,
      "icon": "chart-bar",
      "labels": {
        "fr": "Requêtes API",
        "en": "API requests",
        "de": "API-Anfragen"
      }
    },
    "documentation_pages": {
      "value": 2,
      "type": "integer",
      "format": "counter",
      "priority": 2,
      "icon": "document-text",
      "labels": {
        "fr": "Pages de documentation",
        "en": "Documentation pages",
        "de": "Dokumentationsseiten"
      }
    }
  }
}
```

Example simplified: the live response contains all 7 statistics below.

**Statistics:**

| Key | Type / format | Priority | Labels (fr / en / de) | Icon suggestion |
|-----|---------------|----------|------------------------|-----------------|
| `api_requests` | `integer` / `counter` | 1 | Requêtes API / API requests / API-Anfragen | `chart-bar` |
| `documentation_pages` | `integer` / `counter` | 2 | Pages de documentation / Documentation pages / Dokumentationsseiten | `document-text` |
| `published_promos` | `integer` / `counter` | 3 | Promos publiées / Published promos / Veröffentlichte Promos | `star` |
| `languages` | `integer` / `counter` | 4 | Langues / Languages / Sprachen | `language` |
| `api_services` | `integer` / `counter` | 5 | Services API / API services / API-Dienste | `squares-2x2` |
| `api_clients` | `integer` / `counter` | 6 | Clients API / API clients / API-Clients | `users` |
| `api_keys` | `integer` / `counter` | 7 | Clés API / API keys / API-Schlüssel | `shield-check` |

- `version` is the FayCast contract version (`"1.0"`), not the endpoint URL version (`/api/v2`).
- `updated_at` is the latest real data change in ISO 8601, omitted if no data timestamp exists.
- `priority` 1 is the most important; ties are sorted alphabetically by key. The order above puts the currently non-zero KPIs first. FayCast Hub's administration can reorder, hide or override them.
- `icon` and `labels` are suggestions. Icons are short names resolved by FayCast Hub against its local catalog; `ar` labels are omitted because this project has no Arabic translation.
- Zero values are included in `stats`; FayCast Hub never hides `0` automatically.
- `site.descriptions` only contains translations that exist (FR, EN, DE); a missing language is omitted rather than invented.

**Caching:** the response is cached for **5 minutes** (key `public_stats_faycast_v1`).

**Rate limit:** 10 requests/minute per IP (public API limit).

**Error:** any internal failure returns HTTP **500** with a JSON body — never an empty or invalid JSON with status 200:

```json
{
  "error": "stats_unavailable",
  "message": "Statistics are temporarily unavailable."
}
```

**Migration to FayCast Hub:** in the FayCast Hub administration, replace the project statistics URL with `https://api.moussouni.dev/api/v2/stats`. The legacy badge disappears after the first valid v1 reading. Keep `/api/v1/stats` available for backward compatibility.

**Example:**

```bash
curl -i -H "Accept: application/json" https://api.moussouni.dev/api/v2/stats
```

---

## 🌍 CORS (Cross-Origin Resource Sharing)

### Browser Requests

When making requests from a browser, CORS is enforced:

**Request:**
```
Origin: https://example.com
```

**Response (if origin allowed):**
```
Access-Control-Allow-Origin: https://example.com
Access-Control-Allow-Credentials: true
Access-Control-Allow-Methods: GET, POST, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY
Access-Control-Max-Age: 3600
```

**Response (if origin blocked):**
```
HTTP/1.1 403 Forbidden

{
  "success": false,
  "error": {
    "code": "FORBIDDEN",
    "message": "Origin not allowed"
  }
}
```

### Server-to-Server Requests

No Origin header needed - only API key validation. CORS origins list is ignored.

### Managing CORS

Edit your API client in admin panel:
1. Go to **API Management** → **API Clients**
2. Edit your client
3. Set **Allowed Origins** (e.g., `https://example.com`, `https://app.example.com`)
4. Leave empty to allow all origins ⚠️ (not recommended for production)

---

## 💻 Client Implementation Examples

### JavaScript (Fetch API)

```javascript
// Get banner
async function getPromo() {
  const response = await fetch('https://api.moussouni.dev/api/v1/promo/banner.json', {
    headers: {
      'X-API-KEY': 'apk_your_key_here'
    }
  });

  const data = await response.json();

  if (data.success) {
    // Display banner
    document.getElementById('banner').innerHTML = `
      <div class="promo-card">
        <img src="${data.data.image_url}" alt="${data.data.title}">
        <h2>${data.data.title}</h2>
        <p>${data.data.content}</p>
        <a href="${data.data.cta_url}" class="cta-button">
          ${data.data.cta_text}
        </a>
      </div>
    `;

    // Track impression
    trackEvent(data.data.id, 'impression');
  }
}

// Track event
async function trackEvent(promoId, eventType) {
  await fetch('https://api.moussouni.dev/api/v1/promo/event', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-API-KEY': 'apk_your_key_here'
    },
    body: JSON.stringify({
      promo_id: promoId,
      event_type: eventType,
      session_id: sessionStorage.getItem('session-id'),
      url: window.location.href
    })
  });
}

getPromo();
```

### cURL

```bash
# Check health
curl https://api.moussouni.dev/api/v1/health

# Get banner
curl -H "X-API-KEY: apk_xxx" \
  https://api.moussouni.dev/api/v1/promo/banner.json

# Track event
curl -X POST https://api.moussouni.dev/api/v1/promo/event \
  -H "Content-Type: application/json" \
  -H "X-API-KEY: apk_xxx" \
  -d '{
    "promo_id": 1,
    "event_type": "impression",
    "session_id": "abc123",
    "url": "https://example.com"
  }'
```

### PHP (Guzzle HTTP Client)

```php
use GuzzleHttp\Client;

$client = new Client();

// Get health
$response = $client->get('https://api.moussouni.dev/api/v1/health');
$health = json_decode($response->getBody(), true);

// Get banner
$response = $client->get('https://api.moussouni.dev/api/v1/promo/banner.json', [
    'headers' => [
        'X-API-KEY' => 'apk_your_key'
    ]
]);

$promo = json_decode($response->getBody(), true);

if ($promo['success']) {
    echo "Banner: " . $promo['data']['title'];

    // Track event
    $client->post('https://api.moussouni.dev/api/v1/promo/event', [
        'headers' => [
            'X-API-KEY' => 'apk_your_key',
            'Content-Type' => 'application/json'
        ],
        'json' => [
            'promo_id' => $promo['data']['id'],
            'event_type' => 'impression',
            'session_id' => session_id(),
            'url' => $_SERVER['HTTP_REFERER'] ?? null
        ]
    ]);
}
```

### Python (Requests)

```python
import requests

api_url = "https://api.moussouni.dev/api/v1"
api_key = "apk_your_key_here"

headers = {
    "X-API-KEY": api_key
}

# Get banner
response = requests.get(f"{api_url}/promo/banner.json", headers=headers)
promo = response.json()

if promo['success']:
    print(f"Banner: {promo['data']['title']}")

    # Track event
    event_data = {
        "promo_id": promo['data']['id'],
        "event_type": "impression",
        "session_id": "user123",
        "url": "https://example.com"
    }

    response = requests.post(
        f"{api_url}/promo/event",
        json=event_data,
        headers=headers
    )
    print(f"Event tracked: {response.json()}")
```

---

## 📊 Rate Limiting & Quotas

### How Rate Limiting Works

1. **Per-client limit** (default: 60 requests/minute)
   - Applies to all requests using that API key
   - Configurable per client in admin panel

2. **Monthly quota** (optional, per-client)
   - Total requests allowed per month
   - Once exceeded, client gets 403 error

3. **Public/unauthenticated** (10 requests/minute per IP)
   - Applies to requests without API key
   - Based on client IP address

### When Rate Limited

```
HTTP/1.1 429 Too Many Requests

{
  "success": false,
  "error": {
    "code": "RATE_LIMIT_EXCEEDED",
    "message": "Rate limit exceeded. Please try again after 45 seconds",
    "details": {}
  }
}
```

**Header:**
```
Retry-After: 45
X-RateLimit-Remaining: 0
X-RateLimit-Reset: 1674150645
```

### Tips

- ✅ Always check `X-RateLimit-Remaining` header
- ✅ Wait `Retry-After` seconds before retrying
- ✅ Implement exponential backoff for retries
- ✅ Cache responses locally to reduce requests

---

## 🔄 Versioning

The API is versioned at `/api/v1/`.

**Future compatibility:**
- `v2`, `v3`, etc. will be additive
- Existing `v1` endpoints never change
- No breaking changes to current version
- Deprecated endpoints provided with migration path

---

## 🔗 API Client Management

Each API client is configured with:
- **Name** & **Type** (MOBILE, WEB, PARTNER, INTERNAL)
- **Rate Limit** (requests per minute)
- **Monthly Quota** (optional)
- **Allowed Origins** (CORS)
- **Contact Info** (name, email, website)

For detailed client management, see **[CLIENTS.md](./CLIENTS.md)**

---

## 📚 Request Logging & Analytics

Every API request is logged with:

- Request method & path
- Client information
- Response status code
- IP address (hashed)
- User-Agent (hashed)
- Response time in milliseconds
- Timestamp

Access logs from **Admin Panel** → **API Management** → **Request Logs**

---

## 🆘 Troubleshooting

### 401 Unauthorized

**Problem:** `"Invalid or missing API key"`

**Solutions:**
1. ✅ Verify header name: must be `X-API-KEY` (case-sensitive)
2. ✅ Verify API key is correct (starts with `apk_`)
3. ✅ Check key hasn't expired (`expires_at` date)
4. ✅ Check key is active (not revoked)
5. ✅ Check client is active (not disabled)

### 403 Forbidden

**Problem:** `"Origin not allowed"`

**Solutions:**
1. ✅ Add your domain to client's `Allowed Origins`
2. ✅ Or verify request is server-to-server (no Origin header)

### 429 Rate Limited

**Problem:** Too many requests

**Solutions:**
1. ✅ Wait `Retry-After` seconds
2. ✅ Check monthly quota not exceeded
3. ✅ Implement request caching
4. ✅ Contact support to increase limit

### CORS Not Working

**Problem:** Browser blocks request with CORS error

**Solutions:**
1. ✅ API must return proper `Access-Control-Allow-*` headers
2. ✅ Client's `Allowed Origins` must match request origin
3. ✅ Request must include proper headers (Content-Type, etc.)

---

## 📞 Support

For API issues:
1. Check this documentation
2. Review application logs
3. Test with curl first
4. Check admin panel for client settings
5. Contact your system administrator

---

**Last Updated:** 2026-01-25
**Version:** v1.1
**Base URL:** https://api.moussouni.dev/api/v1
