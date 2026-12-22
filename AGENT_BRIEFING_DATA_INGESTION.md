# Data Ingestion Agent Briefing — Alcoholvrij CRM

**Purpose:** This document instructs the external ingestion agent on how to parse daily export files (CSV/XLS) and push the data to the Alcoholvrij CRM API.

The agent must make API calls to **two endpoints**:

| Endpoint | Purpose |
|----------|---------|
| `POST /api/v1/sync/billit` | Clients, invoices, credit notes, invoice lines, products |
| `POST /api/v1/sync/bank-transactions` | Bank transactions |

---

## 1. Authentication

### 1.1 Obtain a Sanctum API Token

Run this Artisan command on the CRM server to issue a token for the agent:

```bash
php artisan api:token <email> hermes-sync --name="data-ingestion-agent"
```

Example output:
```
API token issued for agent@alcoholvrij.be (profile: hermes-sync)
Token: |plain-text-token|
Scopes: *
Save this token now — it will not be shown again.
```

### 1.2 Use the Token

Include the token in every request header:

```
Authorization: Bearer |plain-text-token|
Content-Type: application/json
```

The `hermes-sync` profile has `['*']` abilities (full access).

---

## 2. Endpoint A: Billit Sync — Clients, Invoices, Credit Notes, Products, Invoice Lines

**URL:** `POST https://<your-domain>/api/v1/sync/billit`

This endpoint handles the Billit export data (invoices, credit notes, products, clients, and invoice lines). It performs idempotent upserts — existing records are updated, new ones are created.

### 2.1 Request Body

```json
{
  "idempotency_key": "optional-unique-batch-key",
  "clients": [
    {
      "billit_id": "12345",
      "vat_number": "BE0833596620",
      "name": "B&B RACKS BVBA",
      "category": "customer",
      "is_active": true,
      "notes": null
    }
  ],
  "invoices": [
    {
      "invoice_id": "2026-01340",
      "invoice_number": "2026-01340",
      "client_id": "12345",
      "type": "Income",
      "status": "Paid",
      "invoice_date": "2026-12-19",
      "due_date": "2026-12-31",
      "shipment_date": "2026-12-19",
      "total_amount": 297.14,
      "total_vat": 52.30,
      "fiscal_year": 2027,
      "calendar_year": 2026,
      "notes": null
    }
  ],
  "credit_notes": [
    {
      "credit_note_id": "CN-2026-001",
      "credit_note_number": "CN-2026-001",
      "client_id": "12345",
      "invoice_id": "2026-01340",
      "credit_date": "2026-12-20",
      "total_amount": 50.00,
      "total_vat": 8.80,
      "status": "Issued",
      "notes": null
    }
  ],
  "invoice_lines": [
    {
      "invoice_id": "2026-01340",
      "product_sku": "PROD-001",
      "description": "CHALET",
      "reference": null,
      "ogm_reference": null,
      "quantity": 1,
      "unit_price": 297.14,
      "line_total": 297.14,
      "vat_rate": 21.00
    }
  ],
  "products": [
    {
      "sku": "PROD-001",
      "name": "Chalet Product",
      "barcode": null,
      "brand": null,
      "category": null,
      "supplier": null,
      "packaging": null,
      "purchase_price": 200.00,
      "sales_price": 297.14,
      "base_unit": "pcs",
      "unit_conversion_factor": 1,
      "shelf_life_days": null,
      "safety_stock": 0,
      "notes": null
    }
  ]
}
```

### 2.2 Field Reference — Clients

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `billit_id` | string | Optional* | Billit system ID — used for matching existing clients |
| `vat_number` | string | Optional* | VAT number — fallback matching key |
| `name` | string | Yes | Client company name |
| `category` | string | Optional | `customer` or `supplier` |
| `is_active` | boolean | Optional | Whether the client is active |
| `notes` | string | Optional | Free-text notes |

*At least one of `billit_id` or `vat_number` is required for matching.

**Matching logic:** Match by `billit_id` first, then `vat_number` fallback. If no match, a new client is created. Manual CRM fields (notes, category) are preserved on re-import.

### 2.3 Field Reference — Invoices

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `invoice_id` | string | Yes | Billit invoice ID — used for matching |
| `invoice_number` | string | Yes | Human-readable invoice number (e.g. `2026-01340`) |
| `client_id` | string | Yes | Billit client ID — matched to CRM client via `billit_id` |
| `type` | string | Optional | `Income` or `Cost` |
| `status` | string | Optional | `Draft`, `Paid`, `Credited`, `ToPay` |
| `invoice_date` | date | Optional | Invoice date (Y-m-d) |
| `due_date` | date | Optional | Due date (Y-m-d) |
| `shipment_date` | date | Optional | Shipment date (Y-m-d) |
| `total_amount` | float | Optional | Total amount including VAT |
| `total_vat` | float | Optional | Total VAT amount |
| `fiscal_year` | integer | Optional | Fiscal year |
| `calendar_year` | integer | Optional | Calendar year |
| `notes` | string | Optional | Free-text notes |

**Matching logic:** Match by `invoice_id`. If no match, a new invoice is created.

### 2.4 Field Reference — Credit Notes

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `credit_note_id` | string | Yes | Billit credit note ID — used for matching |
| `credit_note_number` | string | Yes | Human-readable credit note number |
| `client_id` | string | Yes | Billit client ID — matched to CRM client via `billit_id` |
| `invoice_id` | string | Optional | Related invoice ID — matched to CRM invoice via `invoice_id` |
| `credit_date` | date | Optional | Credit note date (Y-m-d) |
| `total_amount` | float | Optional | Total credit amount |
| `total_vat` | float | Optional | Total VAT amount |
| `status` | string | Optional | Credit note status |
| `notes` | string | Optional | Free-text notes |

**Matching logic:** Match by `credit_note_id`. If no match, a new credit note is created.

### 2.5 Field Reference — Invoice Lines

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `invoice_id` | string | Yes | Billit invoice ID — matched to CRM invoice via `invoice_id` |
| `product_sku` | string | Optional | Product SKU — matched to CRM product via `sku` |
| `description` | string | Optional | Line description |
| `reference` | string | Optional | Line reference |
| `ogm_reference` | string | Optional | OGM reference |
| `quantity` | float | Optional | Quantity (default: 1) |
| `unit_price` | float | Optional | Unit price |
| `line_total` | float | Optional | Line total |
| `vat_rate` | float | Optional | VAT rate percentage |

**Matching logic:** Skips if an identical line already exists (same invoice, product_sku, description, quantity, unit_price). Otherwise creates a new line.

### 2.6 Field Reference — Products

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `sku` | string | Yes | Product SKU — used for matching |
| `name` | string | Optional | Product name |
| `barcode` | string | Optional | Barcode |
| `brand` | string | Optional | Brand |
| `category` | string | Optional | Product category |
| `supplier` | string | Optional | Supplier name |
| `packaging` | string | Optional | Packaging info |
| `purchase_price` | float | Optional | Purchase price |
| `sales_price` | float | Optional | Sales price |
| `base_unit` | string | Optional | Base unit (e.g. `pcs`) |
| `unit_conversion_factor` | float | Optional | Unit conversion factor |
| `shelf_life_days` | integer | Optional | Shelf life in days |
| `safety_stock` | integer | Optional | Safety stock level |
| `notes` | string | Optional | Free-text notes |

**Matching logic:** Match by `sku`. Manual CRM notes and category are preserved on re-import.

### 2.7 Processing Order

The endpoint processes entities in this order:
1. **Products** (invoice_lines reference them)
2. **Clients** (invoices reference them)
3. **Invoices** (credit notes and invoice lines reference them)
4. **Credit notes**
5. **Invoice lines**

### 2.8 Idempotency

- `idempotency_key` prevents duplicate batch processing (unique constraint)
- Each entity type has its own matching key for deduplication within a batch

---

## 3. Endpoint B: Bank Transaction Ingestion

**URL:** `POST https://<your-domain>/api/v1/sync/bank-transactions`

This endpoint handles parsed bank export data. It mirrors the `ImportBankTransactions` console command logic.

### 3.1 Request Body

```json
{
  "idempotency_key": "optional-unique-batch-key",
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

### 3.2 Field Reference — Transactions

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `transaction_date` | date (Y-m-d) | Yes | Transaction date |
| `bank_name` | string | Optional | Bank name |
| `company_iban` | string | Optional | Our company IBAN |
| `counterparty_name` | string | Optional | Counterparty name |
| `counterparty_iban` | string | Optional | Counterparty IBAN — used for client matching |
| `note` | string | Optional | Transaction note — may contain invoice reference |
| `description` | string | Optional | Transaction description — may contain address |
| `internal_info` | string | Optional | Internal bank info |
| `transaction_type` | enum | Optional | `Credit` or `Debet` |
| `total_amount` | float | Optional | Transaction amount |
| `total_amount_assigned` | float | Optional | Assigned amount |
| `currency` | string | Optional | 3-letter currency code (default: `EUR`) |
| `is_processed` | boolean | Optional | Whether processed |
| `is_assigned` | boolean | Optional | Whether assigned |
| `linked_invoices_or_creditnotes` | string | Optional | Comma-separated invoice/credit note references |
| `import_reference` | string | Optional | Unique import reference — used for deduplication |

### 3.3 `import_reference` Construction

Build a unique reference per transaction to prevent duplicates:

```
{transaction_date}|{counterparty_iban}|{total_amount}|{note_or_description_truncated}
```

Example: `2026-12-19|BE28738049450420|297.14|6,01395E+11`

If omitted, deduplication is skipped for that record.

### 3.4 Client Matching Logic

The API attempts to match each transaction to a client in this order:

1. **By counterparty IBAN** — matches `counterparty_iban` against `clients.bank_iban`
2. **By counterparty name** — `LIKE` match on `clients.name`
3. **By invoice reference in note** — extracts invoice ref from `note`, finds invoice, returns its client
4. **By linked invoices field** — matches `linked_invoices_or_creditnotes` against invoice numbers

If a client is matched:
- The transaction is linked to that client (`client_id`)
- If the client has no `bank_iban` set and the transaction has a `counterparty_iban`, the client's bank info is auto-updated
- The API then attempts to match an invoice for that client

### 3.5 Invoice Reference Extraction

Patterns extracted from the `note` field (in order):

| Pattern | Example | Extracted |
|---------|---------|-----------|
| `2026-XXXXX` | `2026-01395` | `2026-01395` |
| `factuur XXXXX` | `factuur 2026-01344` | `2026-01344` |
| `/INV/XXXXX` | `/INV/2026-01322` | `2026-01322` |

---

## 4. CSV Parsing Rules (from `01-drafts/`)

### 4.1 Bank CSV Format

File: `01-drafts/ExportReport_Bankoverzicht_20261222_050808.csv`

| Property | Value |
|----------|-------|
| Delimiter | Semicolon (`;`) |
| Encoding | UTF-8 with possible BOM — strip if present |
| Header | First row contains column names |
| Decimal format | European (comma decimal, dot thousands) |
| Scientific notation | Values like `6,01395E+11` — cast to float directly |
| Multi-line fields | Quoted fields may contain newlines — use proper CSV parser |

### 4.2 Bank CSV Column Mapping

| CSV Column | API Field | Notes |
|------------|-----------|-------|
| `Transactiedatum` | `transaction_date` | Date format: `Y-m-d` |
| `BankName` | `bank_name` | |
| `CompanyIban` | `company_iban` | Our IBAN |
| `CompanyNameCounterParty` | `counterparty_name` | |
| `IBAN tegenpartij` | `counterparty_iban` | Used for client matching |
| `Notitie` | `note` | May contain invoice reference |
| `Omschrijving` | `description` | May contain address, multi-line |
| `Interne informatie` | `internal_info` | |
| `TransactionTypeTC` | `transaction_type` | `Credit` or `Debet` |
| `Totaal bedrag` | `total_amount` | European decimal format |
| `TotalAmountAssigned` | `total_amount_assigned` | European decimal format |
| `Munteenheid` | `currency` | Default `EUR` |
| `Verwerkt` | `is_processed` | Boolean (`True`/`False`) |
| `IsAssigned` | `is_assigned` | Boolean (`True`/`False`) |
| `LinkedInvoicesOrCreditnotes` | `linked_invoices_or_creditnotes` | Comma-separated IDs |

### 4.3 Amount Parsing (European Format)

```php
function parseAmount(string $value): float {
    $value = trim($value);
    if ($value === '' || $value === '0') return 0.0;
    if (stripos($value, 'E') !== false) {
        return (float) $value;
    }
    $value = str_replace('.', '', $value);   // remove thousand separator
    $value = str_replace(',', '.', $value);  // comma → dot for decimal
    return (float) $value;
}
```

### 4.4 Invoice CSV Format

File: `01-drafts/ExportReport_Facturen en creditnota's_20261222_050733.csv`

Same format rules (semicolon-delimited, BOM, European decimals). See [`01-drafts/billit_mapping_demo.php`](01-drafts/billit_mapping_demo.php) for the complete column-to-model mapping.

---

## 5. Idempotency & Deduplication

### 5.1 Batch Idempotency

Provide a unique `idempotency_key` per daily batch per endpoint. If the same key is reused, the batch is rejected (unique constraint on `billit_sync_logs.idempotency_key`).

### 5.2 Record Deduplication

- **Billit sync:** Each entity matched by its natural key (`billit_id`, `invoice_id`, `credit_note_id`, `sku`, etc.)
- **Bank transactions:** Each transaction checked by `import_reference` (unique index on `bank_transactions.import_reference`)

### 5.3 Recommended Practice

- Generate a new `idempotency_key` (UUID) for each daily run per endpoint
- Build `import_reference` deterministically so re-running the same file produces the same references and skips already-imported records

---

## 6. Response Format

### 6.1 Success Response (HTTP 200)

**Billit sync:**
```json
{
  "idempotency_key": "uuid-string",
  "status": "completed",
  "log": {
    "id": 123,
    "idempotency_key": "uuid-string",
    "started_at": "2026-12-22T14:30:00.000000Z",
    "completed_at": "2026-12-22T14:30:05.000000Z",
    "clients_created": 2,
    "clients_updated": 5,
    "clients_skipped": 0,
    "invoices_created": 10,
    "invoices_updated": 3,
    "invoices_skipped": 0,
    "credit_notes_created": 1,
    "credit_notes_updated": 0,
    "credit_notes_skipped": 0,
    "invoice_lines_created": 15,
    "invoice_lines_updated": 0,
    "invoice_lines_skipped": 2,
    "products_created": 3,
    "products_updated": 0,
    "products_skipped": 0,
    "errors_count": 0,
    "error_details": []
  }
}
```

**Bank transactions:**
```json
{
  "idempotency_key": "uuid-string",
  "status": "completed",
  "summary": {
    "imported": 42,
    "skipped": 3,
    "clients_matched": 38,
    "invoices_matched": 12
  },
  "log": {
    "id": 124,
    "idempotency_key": "uuid-string",
    "started_at": "2026-12-22T14:30:00.000000Z",
    "completed_at": "2026-12-22T14:30:02.000000Z",
    "errors_count": 0,
    "error_details": []
  }
}
```

### 6.2 Error Response (HTTP 422 — Validation)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "transactions.0.transaction_date": ["The transaction date field is required."]
  }
}
```

### 6.3 Error Response (HTTP 401 — Unauthorized)

Returned if the Sanctum token is missing, invalid, or lacks the `hermes-sync` ability.

---

## 7. Daily Workflow

1. **Fetch** the latest export files from the bank portal and Billit
2. **Parse** the CSVs using the rules in Section 4
3. **Build** transaction/invoice/client records with all required fields
4. **Generate** `import_reference` for each bank transaction
5. **POST** to `POST /api/v1/sync/billit` (clients, invoices, credit notes, products, invoice lines)
6. **POST** to `POST /api/v1/sync/bank-transactions` (bank transactions)
7. **Check** responses — review `summary`/`log` for imported/skipped counts and errors
8. **Retry** failed batches with a new `idempotency_key` if needed

---

## 8. Example cURL Requests

### 8.1 Billit Sync

```bash
curl -X POST https://crm.alcoholvrij.be/api/v1/sync/billit \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer |plain-text-token|" \
  -d '{
    "idempotency_key": "billit-daily-2026-12-22",
    "clients": [
      {
        "billit_id": "12345",
        "vat_number": "BE0833596620",
        "name": "B&B RACKS BVBA",
        "category": "customer",
        "is_active": true
      }
    ],
    "invoices": [
      {
        "invoice_id": "2026-01340",
        "invoice_number": "2026-01340",
        "client_id": "12345",
        "type": "Income",
        "status": "Paid",
        "invoice_date": "2026-12-19",
        "total_amount": 297.14,
        "total_vat": 52.30
      }
    ]
  }'
```

### 8.2 Bank Transactions

```bash
curl -X POST https://crm.alcoholvrij.be/api/v1/sync/bank-transactions \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer |plain-text-token|" \
  -d '{
    "idempotency_key": "bank-daily-2026-12-22",
    "transactions": [
      {
        "transaction_date": "2026-12-19",
        "bank_name": "ALCOHOLVRIJ.BE VOF",
        "company_iban": "BE29731057112864",
        "counterparty_name": "BODE-VINO BV",
        "counterparty_iban": "BE28738049450420",
        "note": "6,01395E+11",
        "description": "BODE-VINO BV GENTSTRAAT 193 9700 OUDENAARDE",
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
  }'
```

---

## 9. Reference Files

| File | Purpose |
|------|---------|
| `01-drafts/ExportReport_Bankoverzicht_20261222_050808.csv` | Sample bank export (CSV) |
| `01-drafts/ExportReport_Facturen en creditnota's_20261222_050733.csv` | Sample invoice/credit note export (CSV) |
| `01-drafts/billit_import_to_db.php` | Reference import script (CLI) |
| `01-drafts/billit_mapping_demo.php` | Field mapping reference |
| `app/Console/Commands/ImportBankTransactions.php` | Existing CLI import command (same logic as bank transactions API) |
| `app/Http/Controllers/Api/V1/Sync/BillitSyncController.php` | Existing Billit sync controller |
| `app/Http/Controllers/Api/V1/Sync/BankTransactionIngestionController.php` | New bank transaction ingestion controller |

---

## 10. Support

If the agent encounters issues:
- Check `storage/logs/laravel.log` for server-side errors
- Query `billit_sync_logs` table for batch history and error details
- Verify the Sanctum token has the `hermes-sync` ability
- Ensure `import_reference` values are unique per bank transaction
- Ensure `invoice_id`, `credit_note_id`, `sku`, `billit_id` are present for matching in Billit sync
