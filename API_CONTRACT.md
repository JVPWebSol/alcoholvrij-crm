# Alcoholvrij CRM API Contract

**Version:** 1.0.0  
**Base URL:** `https://crm.alcoholvrij.be/api/v1`  
**Last Updated:** 2026-12-22  
**Status:** Production  
**Contact:** api-support@alcoholvrij.be

---

## Table of Contents

1. [Overview](#overview)
2. [Authentication](#authentication)
3. [Rate Limiting](#rate-limiting)
4. [Error Handling](#error-handling)
5. [Request & Response Format](#request--response-format)
6. [Pagination](#pagination)
7. [Idempotency](#idempotency)
8. [Versioning Policy](#versioning-policy)
9. [Endpoints](#endpoints)
   - [Sync & Ingestion](#sync--ingestion)
   - [Clients](#clients)
   - [Invoices](#invoices)
   - [Stock & Inventory](#stock--inventory)
   - [Prospects & Telemarketing](#prospects--telemarketing)
   - [Appointments](#appointments)
   - [Tasks](#tasks)
   - [Marketing](#marketing)
   - [Management & Reporting](#management--reporting)
   - [Approvals](#approvals)
   - [Briefing](#briefing)
10. [Data Models](#data-models)
11. [Integration Examples](#integration-examples)
12. [Security Best Practices](#security-best-practices)
13. [Changelog](#changelog)

---

## Overview

The Alcoholvrij CRM API provides programmatic access to customer relationship management data including clients, invoices, products, stock movements, prospects, appointments, tasks, and marketing campaigns. The API is designed for external systems (e.g., Hermes agent backend, third-party integrations) to synchronize data and trigger business processes.

All API traffic is over HTTPS. The API follows RESTful principles and returns JSON responses.

---

## Authentication

### Token-Based Authentication (Laravel Sanctum)

All API endpoints require authentication via Laravel Sanctum personal access tokens. Tokens are scoped by **abilities** which control access to specific resource groups.

### Obtaining a Token

Tokens are generated within the CRM admin panel or via the `IssueApiToken` Artisan command:

```bash
php artisan api:token --user=1 --ability="clients:read,invoices:read"
```

### Request Header

Include the token in the `Authorization` header on every request:

```http
Authorization: Bearer <your-sanctum-token>
Accept: application/json
Content-Type: application/json
```

### Token Abilities

| Ability | Description |
|---------|-------------|
| `hermes-sync` | Full sync access (Billit, bank transactions) |
| `clients:read` | Read client data |
| `clients:write` | Create/update clients |
| `invoices:read` | Read invoice data |
| `invoices:write` | Create/update invoices |
| `stock:read` | Read stock/inventory data |
| `stock:write` | Create stock movements |
| `prospects:read` | Read prospect data |
| `prospects:write` | Create/update prospects |
| `telemarketing:read` | Read telemarketing call lists |
| `telemarketing:write` | Log call outcomes |
| `appointments:read` | Read appointments |
| `appointments:write` | Create/update appointments |
| `tasks:write` | Read/create/update tasks |
| `marketing:read` | Read marketing data |
| `marketing:write` | Create/update campaigns |
| `signals:read` | Read marketing signals |
| `sales:read` | Read management reports |
| `admin` | Full administrative access |

### Abilities Middleware

Routes are protected by the `abilities:ability-name` middleware. A token must possess the required ability to access the endpoint. Multiple abilities can be required (comma-separated).

---

## Rate Limiting

| Tier | Requests per Minute | Burst |
|------|---------------------|-------|
| Standard | 100 | 20 |
| Premium | 500 | 100 |
| Enterprise | Unlimited | N/A |

Rate limit headers are included in every response:

```http
X-RateLimit-Limit: 100
X-RateLimit-Remaining: 95
X-RateLimit-Reset: 1734873600
```

When the limit is exceeded, the API returns HTTP **429 Too Many Requests** with a `Retry-After` header.

---

## Error Handling

The API uses standard HTTP status codes and returns a consistent JSON error body:

### Error Response Format

```json
{
  "error": {
    "code": "validation_error",
    "message": "The given data was invalid.",
    "details": {
      "email": ["The email field is required."],
      "amount": ["The amount must be a number."]
    },
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  }
}
```

### HTTP Status Codes

| Code | Meaning | Description |
|------|---------|-------------|
| 200 | OK | Request succeeded |
| 201 | Created | Resource created successfully |
| 204 | No Content | Request succeeded, no content to return |
| 400 | Bad Request | Invalid request parameters |
| 401 | Unauthorized | Missing or invalid authentication token |
| 403 | Forbidden | Token lacks required ability |
| 404 | Not Found | Resource does not exist |
| 409 | Conflict | Resource conflict (e.g., duplicate) |
| 422 | Unprocessable Entity | Validation failed |
| 429 | Too Many Requests | Rate limit exceeded |
| 500 | Internal Server Error | Server error |

### Error Codes

| Code | Description |
|------|-------------|
| `authentication_required` | No valid token provided |
| `insufficient_ability` | Token lacks required ability |
| `validation_error` | Request validation failed |
| `not_found` | Requested resource not found |
| `duplicate_resource` | Resource already exists (unique constraint) |
| `rate_limit_exceeded` | Too many requests |
| `server_error` | Unexpected server error |
| `maintenance_mode` | API temporarily unavailable |

---

## Request & Response Format

### Content-Type

All requests and responses use `application/json`.

### Date/Time Format

All timestamps are in **ISO 8601 UTC format**: `YYYY-MM-DDTHH:MM:SSZ`

Example: `2026-12-22T10:30:00Z`

### Success Response Format

#### Single Resource

```json
{
  "data": { ... },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  }
}
```

#### Collection (Paginated)

```json
{
  "data": [ ... ],
  "meta": {
    "current_page": 1,
    "per_page": 25,
    "total": 150,
    "last_page": 6,
    "from": 1,
    "to": 25,
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  },
  "links": {
    "first": "?page=1",
    "last": "?page=6",
    "prev": null,
    "next": "?page=2"
  }
}
```

---

## Pagination

List endpoints support pagination via query parameters:

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `page` | integer | 1 | Page number |
| `per_page` | integer | 25 | Items per page (max 100) |

Response includes pagination metadata in the `meta` object and navigation links in the `links` object.

---

## Idempotency

For POST/PATCH endpoints that create or update resources, an optional `idempotency_key` header or body field can be provided to prevent duplicate processing on retry.

**Header:** `Idempotency-Key: <unique-uuid>`

The key is stored and if the same key is used again within 24 hours, the original response is returned without reprocessing.

---

## Versioning Policy

The API is versioned in the URL path (`/api/v1/`). Breaking changes will result in a new version (e.g., `/api/v2/`). Previous versions are supported for at least 12 months after a new version is released.

Deprecation notices are communicated via:
- `Deprecation` response header
- API documentation updates
- Email to registered integration contacts

---

## Endpoints

### Sync & Ingestion

These endpoints are used by the Hermes agent backend to push data into the CRM.

#### POST /sync/billit

Idempotent batch upsert of clients, invoices, credit notes, invoice lines, and products from Billit CSV exports.

**Authentication:** `hermes-sync`

**Request Body:**

```json
{
  "idempotency_key": "optional-unique-key",
  "clients": [
    {
      "billit_id": "12345",
      "vat_number": "BE0123456789",
      "name": "BODE-VINO BV",
      "bank_name": "BNP Paribas",
      "bank_iban": "BE28738049450420",
      "category": "customer",
      "notes": "Optional manual notes"
    }
  ],
  "invoices": [
    {
      "invoice_id": "INV-2026-001",
      "invoice_number": "2026-001",
      "client_id": 1,
      "invoice_date": "2026-12-01",
      "shipment_date": "2026-12-01",
      "due_date": "2026-12-15",
      "total_amount": 297.14,
      "total_vat": 62.40,
      "status": "paid",
      "fiscal_year": 2026,
      "calendar_year": 2026,
      "type": "Income",
      "notes": null
    }
  ],
  "credit_notes": [
    {
      "credit_note_id": "CN-2026-001",
      "credit_note_number": "CN-2026-001",
      "client_id": 1,
      "invoice_id": 1,
      "credit_date": "2026-12-10",
      "total_amount": 50.00,
      "total_vat": 10.50,
      "status": "issued",
      "notes": "Customer return"
    }
  ],
  "invoice_lines": [
    {
      "invoice_id": 1,
      "product_id": 1,
      "product_sku": "SKU-001",
      "description": "Non-alcoholic wine",
      "quantity": 6,
      "unit_price": 49.52,
      "line_total": 297.14,
      "vat_rate": 21.00
    }
  ],
  "products": [
    {
      "sku": "SKU-001",
      "barcode": "5412345678901",
      "name": "Non-alcoholic Red Wine",
      "brand": "Vino Zero",
      "category": "Wine",
      "supplier": "Vino Zero BV",
      "packaging": "750ml bottle",
      "purchase_price": 25.00,
      "sales_price": 49.52,
      "base_unit": "bottle",
      "unit_conversion_factor": 1,
      "shelf_life_days": 730,
      "safety_stock": 12,
      "notes": "Manual notes preserved on re-import"
    }
  ]
}
```

**Response (200 OK):**

```json
{
  "data": {
    "idempotency_key": "uuid-here",
    "status": "completed",
    "log": {
      "id": 1,
      "idempotency_key": "uuid-here",
      "started_at": "2026-12-22T10:30:00Z",
      "completed_at": "2026-12-22T10:30:05Z",
      "clients_created": 1,
      "clients_updated": 0,
      "clients_skipped": 0,
      "invoices_created": 1,
      "invoices_updated": 0,
      "invoices_skipped": 0,
      "credit_notes_created": 1,
      "credit_notes_updated": 0,
      "credit_notes_skipped": 0,
      "invoice_lines_created": 1,
      "invoice_lines_updated": 0,
      "invoice_lines_skipped": 0,
      "products_created": 1,
      "products_updated": 0,
      "products_skipped": 0,
      "errors_count": 0,
      "error_details": []
    }
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:05Z"
  }
}
```

#### GET /admin/billit/logs

Retrieve Billit sync history with optional date filtering.

**Authentication:** `hermes-sync`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `from` | date | Filter logs from this date |
| `to` | date | Filter logs to this date |
| `page` | integer | Page number (default: 1) |
| `per_page` | integer | Items per page (default: 20) |

**Response (200 OK):** Paginated list of `BillitSyncLog` objects.

---

#### POST /sync/bank-transactions

Idempotent daily batch upsert for bank transactions from parsed CSV/XLS data.

**Authentication:** `hermes-sync`

**Request Body:**

```json
{
  "idempotency_key": "optional-unique-key",
  "transactions": [
    {
      "transaction_date": "2026-12-19",
      "bank_name": "ALCOHOLVRIJ.BE VOF",
      "company_iban": "BE29731057112864",
      "counterparty_name": "BODE-VINO BV",
      "counterparty_iban": "BE28738049450420",
      "note": "6,01395E+11",
      "description": "BODE-VINO BV GENTSTRAAT 193 9700 OUDENAARDE",
      "internal_info": null,
      "transaction_type": "Credit",
      "total_amount": 297.14,
      "total_amount_assigned": 297.14,
      "currency": "EUR",
      "is_processed": true,
      "is_assigned": true,
      "linked_invoices_or_creditnotes": "2026-01395",
      "import_reference": "2026-12-19|BE28738049450420|297.14|6,01395E+11"
    }
  ]
}
```

**Response (200 OK):**

```json
{
  "data": {
    "idempotency_key": "uuid-here",
    "status": "completed",
    "summary": {
      "imported": 1,
      "skipped": 0,
      "clients_matched": 1,
      "invoices_matched": 1
    },
    "log": {
      "id": 1,
      "idempotency_key": "uuid-here",
      "started_at": "2026-12-22T10:30:00Z",
      "completed_at": "2026-12-22T10:30:05Z",
      "errors_count": 0,
      "error_details": []
    }
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:05Z"
  }
}
```

---

#### POST /sync/prospects/import

Import prospects from a remote CSV or JSON source. Accepts either a parsed `prospects` JSON array or raw `csv_content` (semicolon-delimited, same format as the `prospects:import` Artisan command). Creates Prospect records along with related Tasks, Appointments, and Transcripts, and enriches with Google Places data.

**Authentication:** `prospects:write`

**Request Body:**

Option A — Parsed JSON array (recommended):

```json
{
  "idempotency_key": "import-2026-12-31-001",
  "responsible_sales_id": 1,
  "prospects": [
    {
      "Klant": "De Gulden Kroeg",
      "Plaats": "Antwerpen",
      "Soort": "Cold calling",
      "Status": "Te contacteren",
      "Type": "Bar/Café",
      "Wie?": "Jan Pieters",
      "Telefoon": "03 123 45 67",
      "Email": "info@deguldenkroeg.be",
      "Leverancier": null,
      "Datum eerste contact": "15/01/2026",
      "Eerste feedback": "Geïnteresseerd in aanbod",
      "Datum 2e contact": null,
      "Datum afspraak": null,
      "Datum follow up": null,
      "Status follow up": null,
      "Follow up": null
    }
  ]
}
```

Option B — Raw CSV content:

```json
{
  "idempotency_key": "import-2026-12-31-002",
  "responsible_sales_id": 1,
  "csv_content": "Klant;Plaats;Soort;Status;Type;Wie?;Telefoon;Email;Leverancier;Datum eerste contact;Eerste feedback;Datum 2e contact;Datum afspraak;Datum follow up;Status follow up;Follow up\nDe Gulden Kroeg;Antwerpen;Cold calling;Te contacteren;Bar/Café;Jan Pieters;03 123 45 67;info@deguldenkroeg.be;;15/01/2026;Geïnteresseerd in aanbod;;;;;"
}
```

**CSV Column Reference:**

| Column | Description | Example |
|--------|-------------|---------|
| `Klant` | Company name (required) | De Gulden Kroeg |
| `Plaats` | City | Antwerpen |
| `Soort` | Source (Dutch, mapped internally) | Cold calling |
| `Status` | Pipeline status (Dutch) | Te contacteren |
| `Type` | Business type (Dutch) | Bar/Café |
| `Wie?` | Contact person (matched to sales user) | Jan Pieters |
| `Telefoon` | Phone number | 03 123 45 67 |
| `Email` | Email address | info@example.be |
| `Leverancier` | Supplier name | null |
| `Datum eerste contact` | First contact date (d/m/Y) | 15/01/2026 |
| `Eerste feedback` | First feedback / transcript | Geïnteresseerd |
| `Datum 2e contact` | Second contact date (d/m/Y) | null |
| `Datum afspraak` | Appointment date (d/m/Y) | null |
| `Datum follow up` | Follow-up date (d/m/Y) | null |
| `Status follow up` | Follow-up status (Dutch) | null |
| `Follow up` | Follow-up notes | null |

**Response (200 OK):**

```json
{
  "data": {
    "idempotency_key": "import-2026-12-31-001",
    "status": "completed",
    "summary": {
      "imported": 1,
      "skipped": 0,
      "enriched": 1,
      "matched_by_wie": 1
    },
    "log": {
      "id": 1,
      "idempotency_key": "import-2026-12-31-001",
      "started_at": "2026-12-31T10:30:00Z",
      "completed_at": "2026-12-31T10:30:05Z",
      "errors_count": 0,
      "error_details": []
    }
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-31T10:30:05Z"
  }
}
```

**Deduplication:** Prospects are deduplicated by company name + city. If a prospect with the same company and city already exists, it is skipped.

**Idempotency:** Provide an `idempotency_key` to safely retry imports without creating duplicate records. The key is stored in `billit_sync_logs` and reused responses are returned for duplicate keys within 24 hours.

---

### Clients

#### GET /clients

List all clients with optional filtering.

**Authentication:** `clients:read`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `page` | integer | Page number (default: 1) |
| `per_page` | integer | Items per page (default: 25) |
| `is_active` | boolean | Filter by active status |
| `category` | string | Filter by client category |
| `client_category_id` | string | Filter by client category ID (comma-separated for multiple, include) |
| `exclude_client_category_id` | string | Exclude clients with these category IDs (comma-separated for multiple) |
| `category_name` | string | Filter by client category name |
| `search` | string | Search by name or VAT number |

**Response (200 OK):** Paginated list of Client objects.

#### GET /clients/{client}

Get a single client by ID.

**Authentication:** `clients:read`

**URL Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `client` | integer | Client ID |

**Response (200 OK):** Single Client object with relations (branches, contacts, invoices).

#### GET /clients/{client}/purchase-behavior

Get purchase behavior analytics for a client.

**Authentication:** `clients:read`

**Response (200 OK):**

```json
{
  "data": {
    "client_id": 1,
    "total_revenue": 15000.00,
    "last_purchase_at": "2026-11-15",
    "invoice_count": 24,
    "average_order_value": 625.00,
    "purchase_frequency": "monthly"
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  }
}
```

#### POST /clients/{client}/visit-reports

Submit a visit report for a client.

**Authentication:** `sales:write`

**Request Body:**

```json
{
  "visit_date": "2026-12-20",
  "summary": "Discussed Q1 ordering",
  "outcome": "positive",
  "next_actions": ["Send quote", "Follow up in 2 weeks"]
}
```

**Response (201 Created):** Visit report confirmation.

---

### Invoices

#### GET /invoices

List all invoices.

**Authentication:** `invoices:read`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `page` | integer | Page number (default: 1) |
| `per_page` | integer | Items per page (default: 25) |
| `client_id` | integer | Filter by client |
| `status` | string | Filter by status (draft, topay, paid, overdue, cancelled) |
| `type` | string | Filter by type (Income, Cost) |
| `from` | date | Filter from invoice date |
| `to` | date | Filter to invoice date |

**Response (200 OK):** Paginated list of Invoice objects with lines.

#### GET /invoices/{invoice}

Get a single invoice by ID.

**Authentication:** `invoices:read`

**Response (200 OK):** Single Invoice object with lines and client details.

#### GET /clients/{client}/invoices

List invoices for a specific client.

**Authentication:** `invoices:read`

**Response (200 OK):** Paginated list of Invoice objects.

---

### Stock & Inventory

#### GET /stock

Get stock dashboard overview.

**Authentication:** `stock:read`

**Response (200 OK):**

```json
{
  "data": {
    "total_products": 150,
    "low_stock_items": 12,
    "out_of_stock_items": 3,
    "total_inventory_value": 45000.00,
    "movements_today": 24
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  }
}
```

#### GET /stock/alerts

Get stock alert items (low stock, out of stock, expiry).

**Authentication:** `stock:read`

**Response (200 OK):** List of stock alert objects.

#### GET /stock/reorder-proposals

Get reorder proposals based on safety stock levels.

**Authentication:** `stock:read`

**Response (200 OK):** List of reorder proposal objects.

#### POST /stock/movements

Record a stock movement.

**Authentication:** `stock:write`

**Request Body:**

```json
{
  "product_id": 1,
  "movement_type": "in|out|adjustment",
  "quantity": 10,
  "movement_date": "2026-12-22",
  "reference": "PO-2026-001",
  "notes": "Received from supplier"
}
```

**Response (201 Created):** Created StockMovement object.

---

### Prospects & Telemarketing

#### GET /prospects

List all prospects.

**Authentication:** `prospects:read`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `page` | integer | Page number (default: 1) |
| `per_page` | integer | Items per page (default: 25) |
| `pipeline_status` | string | Filter by pipeline status |
| `target_group` | string | Filter by target group |
| `min_score` | integer | Minimum score filter |
| `responsible_sales` | integer | Filter by responsible sales user |

**Response (200 OK):** Paginated list of Prospect objects.

#### GET /prospects/{prospect}

Get a single prospect by ID.

**Authentication:** `prospects:read`

**Response (200 OK):** Single Prospect object with call results and appointments.

#### POST /prospects

Create a new prospect.

**Authentication:** `prospects:write`

**Request Body:**

```json
{
  "name": "Jan Jansen",
  "company": "De Wijnkelder BV",
  "email": "jan@dewijnkelder.be",
  "phone": "+32 470 12 34 56",
  "source": "website",
  "score": 85,
  "pipeline_status": "new",
  "target_group": "HORECA",
  "responsible_sales": 1
}
```

**Response (201 Created):** Created Prospect object.

#### PATCH /prospects/{prospect}

Update a prospect.

**Authentication:** `telemarketing:write`

**Request Body:** Partial prospect fields.

**Response (200 OK):** Updated Prospect object.

#### GET /telemarketing/bellist

Get prioritized prospect call list.

**Authentication:** `telemarketing:read`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `target_group` | string | Filter by target group |
| `min_score` | integer | Minimum score |
| `responsible_sales` | integer | Filter by sales rep |

**Response (200 OK):**

```json
{
  "data": {
    "prospects": [ ... ],
    "count": 42
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  }
}
```

#### POST /telemarketing/calls

Log a call outcome for a prospect.

**Authentication:** `telemarketing:write`

**Request Body:**

```json
{
  "prospect_id": 1,
  "outcome": "no_answer|voicemail|connected|not_interested|callback_requested|appointment_booked",
  "notes": "Left voicemail",
  "call_duration": 0,
  "called_at": "2026-12-22T10:30:00Z"
}
```

**Response (200 OK):**

```json
{
  "data": {
    "message": "Call logged.",
    "prospect": { ... }
  },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000",
    "timestamp": "2026-12-22T10:30:00Z"
  }
}
```

---

### Appointments

#### GET /appointments

List all appointments.

**Authentication:** `appointments:read`

**Response (200 OK):** Paginated list of Appointment objects.

#### POST /appointments

Create a new appointment.

**Authentication:** `appointments:write`

**Request Body:**

```json
{
  "client_id": 1,
  "prospect_id": null,
  "sales_rep": 1,
  "title": "Quarterly review",
  "description": "Discuss annual contract",
  "starts_at": "2026-12-23T14:00:00Z",
  "ends_at": "2026-12-23T15:00:00Z",
  "status": "scheduled",
  "notes": "Bring product samples"
}
```

**Response (201 Created):** Created Appointment object.

#### PATCH /appointments/{appointment}

Update an appointment.

**Authentication:** `appointments:write`

**Response (200 OK):** Updated Appointment object.

---

### Tasks

#### GET /tasks

List tasks with filters.

**Authentication:** `tasks:write`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `status` | string | Filter by status (open, overdue, completed) |
| `assigned_to` | integer | Filter by assignee user ID |
| `client_id` | integer | Filter by client |
| `type` | string | Filter by type (auto_followup, visit_report, manual, prospecting) |
| `created_from` | date | Filter from creation date |

**Response (200 OK):** Paginated list of Task objects.

#### POST /tasks

Create a new task.

**Authentication:** `tasks:write`

**Request Body:**

```json
{
  "title": "Follow up on quote",
  "description": "Client requested revised pricing",
  "type": "manual",
  "status": "open",
  "assigned_to": 1,
  "client_id": 1,
  "prospect_id": null,
  "appointment_id": null,
  "due_at": "2026-12-25T17:00:00Z",
  "notes": "Send revised quote by EOD"
}
```

**Response (201 Created):** Created Task object with relations.

#### PATCH /tasks/{task}

Update a task.

**Authentication:** `tasks:write`

**Response (200 OK):** Updated Task object.

---

### Marketing

#### GET /marketing/lists

List mailing lists.

**Authentication:** `marketing:read`

**Response (200 OK):** Paginated list of MailingList objects.

#### GET /marketing/campaigns

List marketing campaigns.

**Authentication:** `marketing:read`

**Response (200 OK):** Paginated list of Campaign objects.

#### POST /marketing/campaigns

Create a marketing campaign.

**Authentication:** `marketing:write`

**Request Body:**

```json
{
  "name": "Winter Promotion 2026",
  "slug": "winter-promotion-2026",
  "description": "Seasonal non-alcoholic wine promotion",
  "status": "draft",
  "recipient_count": 150
}
```

**Response (201 Created):** Created Campaign object.

#### GET /marketing/signals

Get marketing signals.

**Authentication:** `signals:read`

**Response (200 OK):** List of marketing signal objects.

#### GET /marketing/calendar

Get marketing calendar items.

**Authentication:** `marketing:read`

**Response (200 OK):** List of MarketingCalendarItem objects.

---

### Management & Reporting

#### GET /management/dashboard

Get management dashboard data.

**Authentication:** `sales:read`

**Response (200 OK):** Dashboard metrics object.

#### GET /management/reports/weekly

Get weekly sales report.

**Authentication:** `sales:read`

**Response (200 OK):** Weekly report object.

#### GET /management/reports/monthly

Get monthly sales report.

**Authentication:** `sales:read`

**Response (200 OK):** Monthly report object.

#### GET /management/anomalies

Get detected anomalies in sales data.

**Authentication:** `sales:read`

**Response (200 OK):** List of anomaly objects.

---

### Approvals

#### GET /approvals

List approval requests.

**Authentication:** `admin`

**Response (200 OK):** Paginated list of ApprovalLog objects.

#### PATCH /approvals/{approval}

Update an approval request (approve/reject).

**Authentication:** `admin`

**Request Body:**

```json
{
  "status": "approved|rejected",
  "rejection_reason": "Optional reason if rejected"
}
```

**Response (200 OK):** Updated ApprovalLog object.

---

### Briefing

#### GET /briefing/daily

Get the daily briefing with optional sections and filters.

**Authentication:** `briefing:read`

**Query Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `date` | date | Briefing date (default: today) |
| `sections` | string | Comma-separated section names (default: overview,clients,stock,tasks,appointments) |
| `sales_rep` | string | Filter by sales rep |
| `category` | string | Filter by client category (manual string) |
| `client_category_id` | string | Filter by client category ID (comma-separated for multiple, include) |
| `exclude_client_category_id` | string | Exclude clients with these category IDs (comma-separated for multiple) |
| `category_name` | string | Filter by client category name |
| `inactive_days` | integer | Days of inactivity threshold (default: 30) |
| `inactive_limit` | integer | Max inactive clients to return (default: 20) |
| `min_score` | integer | Minimum prospect score (default: 70) |
| `prospect_limit` | integer | Max prospects to return (default: 10) |

**Response (200 OK):** Briefing data object with requested sections.

#### GET /briefing/sections

List available briefing sections.

**Authentication:** `briefing:read`

**Response (200 OK):** List of available briefing sections.

---

## Data Models

### Client

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| name | string | No | Client company name |
| billit_id | string | Yes | External Billit ID |
| vat_number | string | Yes | VAT number |
| bank_name | string | Yes | Bank name |
| bank_iban | string | Yes | IBAN |
| responsible_aftersales | string | Yes | Aftersales contact |
| client_category_id | integer | Yes | Category FK |
| client_subcategory_id | integer | Yes | Subcategory FK |
| category | string | Yes | Manual category (customer/supplier) |
| notes | text | Yes | Manual notes |
| is_prospect_converted | boolean | Yes | Converted from prospect |
| is_active | boolean | Yes | Active status |
| last_purchase_at | date | Yes | Last purchase date |
| total_revenue | decimal | Yes | Calculated total revenue |
| created_at | timestamp | No | Creation timestamp |
| updated_at | timestamp | No | Last update timestamp |
| deleted_at | timestamp | Yes | Soft delete timestamp |

**Relations:** clientCategory, subcategory, branches, contacts, invoices, creditNotes, appointments, tasks

### Invoice

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| client_id | integer | No | Client FK |
| invoice_id | string | Yes | External invoice ID |
| invoice_number | string | Yes | Invoice number |
| invoice_date | date | Yes | Invoice date |
| shipment_date | date | Yes | Shipment date |
| due_date | date | Yes | Due date |
| total_amount | decimal | No | Total amount |
| total_vat | decimal | Yes | Total VAT |
| status | string | Yes | draft, topay, paid, overdue, cancelled |
| fiscal_year | integer | Yes | Fiscal year |
| calendar_year | integer | Yes | Calendar year |
| notes | text | Yes | Notes |
| type | string | Yes | Income, Cost |

**Relations:** client, lines, creditNotes

### InvoiceLine

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| invoice_id | integer | No | Invoice FK |
| product_id | integer | Yes | Product FK |
| product_sku | string | Yes | Product SKU |
| description | string | Yes | Line description |
| quantity | decimal | No | Quantity |
| unit_price | decimal | No | Unit price |
| line_total | decimal | No | Line total |
| vat_rate | decimal | Yes | VAT rate percentage |

**Relations:** invoice, product

### Product

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| sku | string | Yes | Stock keeping unit |
| barcode | string | Yes | Barcode |
| name | string | Yes | Product name |
| brand | string | Yes | Brand |
| category | string | Yes | Category |
| supplier | string | Yes | Supplier |
| packaging | string | Yes | Packaging info |
| purchase_price | decimal | Yes | Purchase price |
| sales_price | decimal | Yes | Sales price |
| base_unit | string | Yes | Base unit |
| unit_conversion_factor | decimal | Yes | Conversion factor |
| shelf_life_days | integer | Yes | Shelf life in days |
| safety_stock | integer | Yes | Safety stock level |
| notes | text | Yes | Manual notes |

**Relations:** stockMovements, invoiceLines

### StockMovement

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| product_id | integer | No | Product FK |
| movement_type | string | No | in, out, adjustment |
| quantity | decimal | No | Quantity moved |
| movement_date | date | No | Movement date |
| reference | string | Yes | Reference (PO number, etc.) |
| notes | text | Yes | Notes |

**Relations:** product

### Prospect

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| name | string | Yes | Contact name |
| company | string | Yes | Company name |
| email | string | Yes | Email address |
| phone | string | Yes | Phone number |
| source | string | Yes | Lead source |
| score | integer | Yes | Lead score |
| pipeline_status | string | Yes | new, called, appointment, won, lost |
| target_group | string | Yes | Target group |
| call_results | array | Yes | JSON array of call results |
| responsible_sales | integer | Yes | Responsible sales user ID |
| enrichment | array | Yes | Enrichment data |
| is_converted_to_client | boolean | Yes | Converted flag |

**Relations:** responsibleSales, appointments, tasks

### Appointment

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| client_id | integer | Yes | Client FK |
| prospect_id | integer | Yes | Prospect FK |
| sales_rep | integer | Yes | Sales rep user ID |
| title | string | Yes | Appointment title |
| description | text | Yes | Description |
| starts_at | datetime | Yes | Start time |
| ends_at | datetime | Yes | End time |
| status | string | Yes | scheduled, completed, cancelled |
| google_event_id | string | Yes | Google Calendar event ID |
| notes | text | Yes | Notes |

**Relations:** client, prospect, salesRep

### Task

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| title | string | No | Task title |
| description | text | Yes | Description |
| type | string | Yes | auto_followup, visit_report, manual, prospecting |
| status | string | Yes | open, overdue, completed |
| assigned_to | integer | No | Assigned user ID |
| client_id | integer | Yes | Client FK |
| prospect_id | integer | Yes | Prospect FK |
| appointment_id | integer | Yes | Appointment FK |
| due_at | datetime | Yes | Due date |
| completed_at | datetime | Yes | Completion date |
| notes | text | Yes | Notes |

**Relations:** assignedTo, client, prospect, appointment

### BankTransaction

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| transaction_date | date | No | Transaction date |
| bank_name | string | Yes | Bank name |
| company_iban | string | Yes | Company IBAN |
| counterparty_name | string | Yes | Counterparty name |
| counterparty_iban | string | Yes | Counterparty IBAN |
| note | string | Yes | Bank note |
| description | string | Yes | Description |
| internal_info | string | Yes | Internal info |
| transaction_type | string | Yes | Credit, Debet |
| total_amount | decimal | Yes | Total amount |
| total_amount_assigned | decimal | Yes | Assigned amount |
| currency | string | Yes | Currency (3 chars) |
| is_processed | boolean | Yes | Processed flag |
| is_assigned | boolean | Yes | Assigned flag |
| linked_invoices_or_creditnotes | string | Yes | Comma-separated IDs |
| import_reference | string | Yes | Unique import reference |
| client_id | integer | Yes | Matched client FK |
| invoice_id | integer | Yes | Matched invoice FK |

**Relations:** client, invoice

### CreditNote

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| client_id | integer | No | Client FK |
| invoice_id | integer | Yes | Related invoice FK |
| credit_note_id | string | Yes | External credit note ID |
| credit_note_number | string | Yes | Credit note number |
| credit_date | date | Yes | Credit date |
| total_amount | decimal | No | Total amount |
| total_vat | decimal | Yes | Total VAT |
| status | string | Yes | issued, applied, cancelled |
| notes | text | Yes | Notes |

**Relations:** client, invoice

### Campaign

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| name | string | No | Campaign name |
| slug | string | Yes | URL slug |
| description | text | Yes | Description |
| status | string | Yes | draft, approved, sent, archived |
| approved_by | integer | Yes | Approving user ID |
| approved_at | datetime | Yes | Approval timestamp |
| sent_at | datetime | Yes | Send timestamp |
| recipient_count | integer | Yes | Number of recipients |

**Relations:** approvedBy

### MailingList

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| name | string | No | List name |
| slug | string | Yes | URL slug |
| description | text | Yes | Description |
| total_contacts | integer | Yes | Total contacts |
| consented_contacts | integer | Yes | Consented contacts |
| unsubscribed_contacts | integer | Yes | Unsubscribed contacts |

**Relations:** consents

### Consent

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| email | string | No | Email address |
| mailing_list_id | integer | No | Mailing list FK |
| consent_type | string | Yes | Type of consent |
| is_unsubscribed | boolean | Yes | Unsubscribed flag |
| consented_at | datetime | Yes | Consent timestamp |
| unsubscribed_at | datetime | Yes | Unsubscribe timestamp |
| source | string | Yes | Consent source |

**Relations:** mailingList

### ApprovalLog

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| type | string | No | Approval type |
| title | string | No | Approval title |
| description | text | Yes | Description |
| status | string | Yes | pending, approved, rejected |
| requested_by | integer | Yes | Requesting user ID |
| approved_by | integer | Yes | Approving user ID |
| approved_at | datetime | Yes | Approval timestamp |
| rejection_reason | text | Yes | Rejection reason |
| related_id | integer | Yes | Related record ID |
| related_type | string | Yes | Related record type |

**Relations:** requestedBy, approvedBy

### Transcript

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| audio_file_path | string | Yes | Audio file path |
| transcript_text | text | Yes | Transcribed text |
| source | string | Yes | Transcript source |
| client_id | integer | Yes | Client FK |
| prospect_id | integer | Yes | Prospect FK |

**Relations:** client, prospect

### TaskProposal

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| title | string | No | Proposal title |
| description | text | Yes | Description |
| status | string | Yes | pending, approved, rejected |
| client_id | integer | Yes | Client FK |
| prospect_id | integer | Yes | Prospect FK |
| proposed_by | integer | Yes | Proposing user ID |
| approved_by | integer | Yes | Approving user ID |
| approved_at | datetime | Yes | Approval timestamp |
| rejection_reason | text | Yes | Rejection reason |

**Relations:** client, prospect, proposedBy, approvedBy

### MarketingCalendarItem

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| title | string | No | Item title |
| description | text | Yes | Description |
| type | string | Yes | Item type |
| date | date | Yes | Calendar date |
| approval_status | string | Yes | Approval status |
| related_id | integer | Yes | Related record ID |
| related_type | string | Yes | Related record type |

### ClientBranch

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| client_id | integer | No | Client FK |
| name | string | Yes | Branch name |
| address | string | Yes | Address |
| postal_code | string | Yes | Postal code |
| city | string | Yes | City |
| country | string | Yes | Country |
| phone | string | Yes | Phone |
| email | string | Yes | Email |
| is_primary | boolean | Yes | Primary branch flag |

**Relations:** client, contacts

### ClientContact

| Field | Type | Nullable | Description |
|-------|------|----------|-------------|
| id | integer | No | Primary key |
| client_id | integer | No | Client FK |
| client_branch_id | integer | Yes | Branch FK |
| first_name | string | Yes | First name |
| last_name | string | Yes | Last name |
| email | string | Yes | Email |
| phone | string | Yes | Phone |
| role | string | Yes | Job role |
| is_primary | boolean | Yes | Primary contact flag |

**Relations:** client, branch

---

## Integration Examples

### cURL Example - List Clients

```bash
curl -X GET "https://api.alcoholvrij.be/api/v1/clients?page=1&per_page=25" \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN" \
  -H "Accept: application/json"
```

### cURL Example - Create Prospect

```bash
curl -X POST "https://api.alcoholvrij.be/api/v1/prospects" \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{
    "name": "Jan Jansen",
    "company": "De Wijnkelder BV",
    "email": "jan@dewijnkelder.be",
    "phone": "+32 470 12 34 56",
    "source": "website",
    "score": 85,
    "pipeline_status": "new",
    "target_group": "HORECA",
    "responsible_sales": 1
  }'
```

### cURL Example - Billit Sync

```bash
curl -X POST "https://api.alcoholvrij.be/api/v1/sync/billit" \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: sync-2026-12-22-001" \
  -d '{
    "clients": [...],
    "invoices": [...],
    "products": [...]
  }'
```

### PHP Example (Guzzle)

```php
<?php

use GuzzleHttp\Client;

$client = new Client([
    'base_uri' => 'https://api.alcoholvrij.be/api/v1',
    'headers' => [
        'Authorization' => 'Bearer YOUR_SANCTUM_TOKEN',
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
    ],
]);

$response = $client->get('/clients', [
    'query' => ['page' => 1, 'per_page' => 25]
]);

$data = json_decode($response->getBody(), true);
```

### JavaScript Example (fetch)

```javascript
const API_BASE = 'https://api.alcoholvrij.be/api/v1';
const TOKEN = 'YOUR_SANCTUM_TOKEN';

async function getClients(page = 1) {
  const response = await fetch(`${API_BASE}/clients?page=${page}`, {
    headers: {
      'Authorization': `Bearer ${TOKEN}`,
      'Accept': 'application/json',
    },
  });
  
  if (!response.ok) {
    throw new Error(`API error: ${response.status}`);
  }
  
  return response.json();
}
```

---

## Security Best Practices

1. **Never expose tokens** in client-side code or public repositories.
2. **Use HTTPS** for all API requests.
3. **Rotate tokens** regularly (recommended: every 90 days).
4. **Store tokens securely** using environment variables or secret management.
5. **Implement idempotency keys** for write operations to prevent duplicates.
6. **Validate webhook signatures** if using webhooks (future feature).
7. **Log all API access** for audit purposes.
8. **Respect rate limits** and implement exponential backoff on 429 responses.

---

## Changelog

### v1.0.1 (2026-12-31)
- Added `POST /sync/prospects/import` endpoint for remote prospect CSV/JSON ingestion
- Idempotency key support for safe prospect import retries
- Google Places enrichment integrated into remote import flow

### v1.0.0 (2026-12-22)
- Initial API release
- Sanctum token-based authentication with ability-based authorization
- Full CRUD for clients, invoices, products, prospects, appointments, tasks
- Sync endpoints for Billit and bank transaction ingestion
- Marketing and management reporting endpoints
- Pagination, idempotency, and standardized error responses

---

## Support

For API support, integration questions, or to report issues:

- **Email:** api-support@alcoholvrij.be
- **Documentation:** This document
- **Status Page:** https://status.alcoholvrij.be
