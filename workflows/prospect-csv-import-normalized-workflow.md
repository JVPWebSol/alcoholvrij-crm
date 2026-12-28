# Prospect CSV Import — Normalized Workflow

**Project:** Alcoholvrij CRM  
**Source file:** `01-drafts/Prospectielijst - Piqceur.csv`  
**Target model:** `App\Models\Prospect`  
**Approach:** Normalized — action data stored in related models (`Task`, `Appointment`, `Transcript`), only `supplier` column added to `prospects` table  
**Status:** Proposal / Ready for implementation

---

## 1. Overview

The CSV file `01-drafts/Prospectielijst - Piqceur.csv` contains 119 prospect records with 17 semicolon-delimited columns. The current `ImportProspects` command maps only 8 of those columns to the `prospects` table. The remaining 9 columns contain action-oriented data (contact dates, appointments, follow-ups, feedback) that should be stored in existing related models rather than denormalized onto the `prospects` table.

This workflow defines the normalized implementation: create one new column on `prospects` (`supplier`), and store all date/feedback/follow-up data as child records in `Task`, `Appointment`, and `Transcript`. It also describes the end-user workflow for managing prospects through the Filament admin panel.

---

## 2. CSV Column Analysis

### Columns Already Mapped (✅)

| CSV Column | Sample Values | Target | Mapping Method |
|---|---|---|---|
| `Soort` | `Via via contact` | `prospects.source` | `SOURCE_MAP` constant in `ImportProspects` |
| `Status` | `Geen interesse`, `Reeds klant`, `Afspraak` | `prospects.pipeline_status` | `PIPELINE_STATUS_MAP` constant |
| `Wie?` | `Cedric`, `Davy`, `Nadine`, `Stephanie` | `prospects.responsible_sales` | Matched to `User::name` |
| `Klant` | `Afspanning De Jaeger` | `prospects.name` + `prospects.company` | Direct |
| `Plaats` | `Lede`, `Aalst` | `prospects.enrichment.csv_city` | Stored in JSON enrichment |
| `Telefoon` | (mostly empty) | `prospects.phone` | Direct |
| `Email` | (mostly empty) | `prospects.email` | Direct |
| `Type` | `Bar/Café`, `Restaurant/Brasserie`, `Overige` | `prospects.type` | `TYPE_MAP` constant |

### Columns to Map in Normalized Approach

| CSV Column | Sample Values | Target Model | Target Field | Rationale |
|---|---|---|---|---|
| `Leverancier` | `Picqueur` | `prospects` | `supplier` (NEW) | Prospect metadata, not an action |
| `Datum eerste contact` | `12/06/2025` | `tasks` | `due_at`, `type='prospecting'` | First contact = prospecting action |
| `Datum 2e contact` | `13/05/2025` | `tasks` | `due_at`, `type='prospecting'` | Second contact = prospecting action |
| `Datum afspraak` | `26/06/2025` | `appointments` | `starts_at` | An appointment is an appointment |
| `Datum follow up` | `18/06/2025` | `tasks` | `due_at`, `type='auto_followup'` | Follow-up = follow-up task |
| `Status follow up` | `Geen actie` | `tasks` | `status` | Follow-up status → task status |
| `Eerste feedback` | (free text) | `transcripts` | `transcript_text`, `source='call'` | Call feedback = transcript |
| `Follow up` | (free text notes) | `tasks` | `notes` | Follow-up notes belong on task |
| `Datum laatste bestelling` | (empty in all rows) | — | — | Skip (no data) |

### Columns to Skip

| CSV Column | Reason |
|---|---|
| `Datum laatste bestelling` | Empty in all 119 rows |
| `Email` | Empty in all rows (already mapped but no data) |

---

## 3. Model Relationships

### Existing Relationships on `Prospect` (`app/Models/Prospect.php`)

```php
public function responsibleSales(): BelongsTo  // User
public function appointments(): HasMany        // Appointment (prospect_id)
public function tasks(): HasMany               // Task (prospect_id)
```

### Related Models with `prospect_id` Foreign Key

| Model | File | Foreign Key | Key Fields |
|---|---|---|---|
| `Appointment` | `app/Models/Appointment.php` | `prospect_id` | `starts_at`, `ends_at`, `status`, `sales_rep`, `notes`, `title`, `description` |
| `Task` | `app/Models/Task.php` | `prospect_id` | `due_at`, `completed_at`, `type`, `status`, `assigned_to`, `notes`, `title`, `description` |
| `Transcript` | `app/Models/Transcript.php` | `prospect_id` | `transcript_text`, `source`, `audio_file_path` |

### Migration Files

| Model | Migration File |
|---|---|
| `prospects` | `database/migrations/2026_12_17_154747_create_prospects_table.php` |
| `appointments` | `database/migrations/2026_12_17_154748_create_appointments_table.php` |
| `tasks` | `database/migrations/2026_12_17_154749_create_tasks_table.php` |
| `transcripts` | `database/migrations/2026_12_17_154754_create_transcripts_table.php` |

---

## 4. File Changes Required

### 4.1 Migration: Add `supplier` column to `prospects`

**File:** `database/migrations/2026_12_17_154747_create_prospects_table.php`

Add after the existing columns (before `timestamps()`):

```php
$table->string('supplier')->nullable(); // Leverancier from CSV
```

### 4.2 Model: Add `supplier` to `$fillable` and `$casts`

**File:** `app/Models/Prospect.php`

Update `#[Fillable]` and `$fillable` to include `'supplier'`.

No new casts needed for `supplier` (it's a plain string).

### 4.3 Import Command: `app/Console/Commands/ImportProspects.php`

#### A. Add `parseCsvDate()` helper method

```php
private function parseCsvDate(?string $value): ?string
{
    if (empty($value)) {
        return null;
    }
    $date = \DateTime::createFromFormat('d/m/Y', trim($value));
    return $date ? $date->format('Y-m-d') : null;
}
```

#### B. Add `mapFollowUpStatus()` helper method

Map Dutch follow-up statuses to Task status enum values (`open`, `overdue`, `completed`):

```php
private const FOLLOW_UP_STATUS_MAP = [
    'Geen actie' => 'open',
    'Geen interesse' => 'completed',
    'Afspraak' => 'completed',
    'Opnieuw contacteren' => 'open',
    'Follow up plannen' => 'open',
    'Mail gestuurd' => 'completed',
    '' => 'open',
];

private function mapFollowUpStatus(?string $status): string
{
    return self::FOLLOW_UP_STATUS_MAP[$status] ?? 'open';
}
```

#### C. Update `Prospect::create()` call

Add `'supplier' => trim($row['Leverancier'] ?? null)` to the create array.

#### D. After `Prospect::create()`, create child records

For each imported prospect, after the `Prospect::create()` call and before/after Google Places enrichment:

1. **Task — First contact** (if `Datum eerste contact` is present)
2. **Task — Second contact** (if `Datum 2e contact` is present)
3. **Appointment** (if `Datum afspraak` is present)
4. **Task — Follow-up** (if `Datum follow up` is present)
5. **Transcript** (if `Eerste feedback` is present)

#### E. Duplicate detection improvement

Currently checks `Prospect::where('company', $company)->exists()`. Since `Onder den Toren` appears in both `Gijzegem` and `Oudegem` (rows 82 and 83), change to:

```php
if (Prospect::where('company', $company)
    ->where('enrichment->csv_city', $city)
    ->exists()) {
    $skipped++;
    continue;
}
```

### 4.4 Filament Panel Adaptations

#### A. ProspectResource — Add `supplier` to Form

**File:** `app/Filament/Resources/ProspectResource.php`

Add to the "Prospect Information" section, after `is_converted_to_client`:

```php
Forms\Components\TextInput::make('supplier')
    ->label('Leverancier / Supplier')
    ->maxLength(255),
```

#### B. ProspectResource — Add Relation Managers

**File:** `app/Filament/Resources/ProspectResource.php`

Update `getRelations()` to return relation managers:

```php
public static function getRelations(): array
{
    return [
        RelationManagers\TasksRelationManager::class,
        RelationManagers\AppointmentsRelationManager::class,
        RelationManagers\TranscriptsRelationManager::class,
    ];
}
```

#### C. Create Relation Manager Classes

Create three new files:

**`app/Filament/Resources/ProspectResource/RelationManagers/TasksRelationManager.php`:**
- Fields: title, type, status, assigned_to, due_at, completed_at, notes
- Table columns: title, type, status, assignedTo.name, due_at, completed_at
- Filters: status
- Header action: Create

**`app/Filament/Resources/ProspectResource/RelationManagers/AppointmentsRelationManager.php`:**
- Fields: title, description, sales_rep, starts_at, ends_at, status, google_event_id, notes
- Table columns: title, salesRep.name, starts_at, ends_at, status
- Filters: status
- Header action: Create

**`app/Filament/Resources/ProspectResource/RelationManagers/TranscriptsRelationManager.php`:**
- Fields: transcript_text, source, audio_file_path
- Table columns: source, transcript_text, created_at
- Header action: Create

---

## 5. Detailed Implementation Steps

### Step 1: Create Migration

Create a new migration file (or edit the existing one if it hasn't been run yet):

```bash
php artisan make:migration add_supplier_to_prospects_table --table=prospects
```

In the `up()` method:

```php
Schema::table('prospects', function (Blueprint $table) {
    $table->string('supplier')->nullable()->after('is_converted_to_client');
});
```

### Step 2: Update Prospect Model

**File:** `app/Models/Prospect.php`

Add `'supplier'` to both the `#[Fillable]` attribute and the `$fillable` array.

### Step 3: Update ImportProspects Command

**File:** `app/Console/Commands/ImportProspects.php`

Changes:
1. Add `parseCsvDate()` private method
2. Add `FOLLOW_UP_STATUS_MAP` constant and `mapFollowUpStatus()` method
3. Add `'supplier'` to `Prospect::create()` array
4. After `Prospect::create()`, insert child records:
   - `Task::create()` for first contact date
   - `Task::create()` for second contact date
   - `Appointment::create()` for appointment date
   - `Task::create()` for follow-up date
   - `Transcript::create()` for first feedback
5. Update duplicate check to include city

### Step 4: Run Migration

```bash
php artisan migrate
```

### Step 5: Test Import

```bash
php artisan prospects:import "01-drafts/Prospectielijst - Piqceur.csv" --responsible-sales=<USER_ID>
```

---

## 6. Child Record Creation Logic (Pseudocode)

```php
// After $prospect = Prospect::create([...]);

// 1. First contact → Task
$firstContactDate = $this->parseCsvDate($row['Datum eerste contact'] ?? null);
if ($firstContactDate) {
    Task::create([
        'prospect_id' => $prospect->id,
        'title' => 'Eerste contact',
        'type' => 'prospecting',
        'status' => 'completed',
        'due_at' => $firstContactDate,
        'assigned_to' => $resolvedSalesId,
    ]);
}

// 2. Second contact → Task
$secondContactDate = $this->parseCsvDate($row['Datum 2e contact'] ?? null);
if ($secondContactDate) {
    Task::create([
        'prospect_id' => $prospect->id,
        'title' => 'Tweede contact',
        'type' => 'prospecting',
        'status' => 'completed',
        'due_at' => $secondContactDate,
        'assigned_to' => $resolvedSalesId,
    ]);
}

// 3. Appointment → Appointment
$appointmentDate = $this->parseCsvDate($row['Datum afspraak'] ?? null);
if ($appointmentDate) {
    Appointment::create([
        'prospect_id' => $prospect->id,
        'sales_rep' => $resolvedSalesId,
        'title' => 'Afspraak',
        'starts_at' => \Carbon\Carbon::parse($appointmentDate),
        'status' => 'scheduled',
        'notes' => trim($row['Eerste feedback'] ?? null),
    ]);
}

// 4. Follow-up → Task
$followUpDate = $this->parseCsvDate($row['Datum follow up'] ?? null);
if ($followUpDate) {
    Task::create([
        'prospect_id' => $prospect->id,
        'title' => 'Follow up',
        'type' => 'auto_followup',
        'status' => $this->mapFollowUpStatus($row['Status follow up'] ?? null),
        'due_at' => $followUpDate,
        'notes' => trim($row['Follow up'] ?? null),
        'assigned_to' => $resolvedSalesId,
    ]);
}

// 5. First feedback → Transcript
$firstFeedback = trim($row['Eerste feedback'] ?? null);
if ($firstFeedback) {
    Transcript::create([
        'prospect_id' => $prospect->id,
        'transcript_text' => $firstFeedback,
        'source' => 'call',
    ]);
}
```

---

## 7. End-User Workflow (Filament Admin Panel)

### Phase 1: Import Prospects from CSV

1. **Navigate** to Filament Admin → Prospects → Import
2. **Upload** the CSV file (semicolon-delimited, e.g. `Prospectielijst - Piqceur.csv`)
3. **Select** a responsible sales user (optional — defaults to the user running the import)
4. **Run** the import
5. **Result:** Each CSV row becomes a `Prospect` record. Action columns are automatically created as child records:
   - `Datum eerste contact` → Task (type: Prospecting)
   - `Datum 2e contact` → Task (type: Prospecting)
   - `Datum afspraak` → Appointment
   - `Datum follow up` → Task (type: Auto Follow-up)
   - `Eerste feedback` → Transcript (source: Call)
   - `Follow up` → Task notes
   - `Leverancier` → Prospect.supplier field

### Phase 2: Manage a Prospect's Lifecycle (via Filament UI)

Open a prospect from the Prospects list → View or Edit.

#### Step A: Add 1st Contact & Notes
- Go to the **Taken / Tasks** relation manager on the prospect's view/edit page
- Click **Create Task**
- Fill in:
  - Title: "Eerste contact"
  - Type: Prospecting
  - Status: Completed
  - Due Date: (the contact date)
  - Assigned To: (sales rep)
  - Notes: (any notes from the first contact)
- Save

#### Step B: Add 2nd Contact & Notes
- Go to the **Taken / Tasks** relation manager
- Click **Create Task**
- Fill in:
  - Title: "Tweede contact"
  - Type: Prospecting
  - Status: Completed
  - Due Date: (the second contact date)
  - Assigned To: (sales rep)
  - Notes: (any notes from the second contact)
- Save

#### Step C: Schedule an Appointment
- Go to the **Afspraken / Appointments** relation manager
- Click **Create Appointment**
- Fill in:
  - Title: (e.g., "Afspraak bij klant")
  - Sales Rep: (responsible user)
  - Starts At: (appointment date/time)
  - Ends At: (optional)
  - Status: Scheduled
  - Notes: (appointment notes / first feedback)
- Save

#### Step D: Add Follow-up
- Go to the **Taken / Tasks** relation manager
- Click **Create Task**
- Fill in:
  - Title: "Follow up"
  - Type: Auto Follow-up
  - Status: Open
  - Due Date: (follow-up date)
  - Assigned To: (sales rep)
  - Notes: (follow-up notes)
- Save

#### Step E: Add Call Feedback / Transcript
- Go to the **Transcripties / Transcripts** relation manager
- Click **Create Transcript**
- Fill in:
  - Transcript Text: (the feedback/call notes)
  - Source: Call
  - Audio File Path: (optional, if recording exists)
- Save

### Phase 3: Update Prospect Status

As the prospect moves through the pipeline, update the main prospect record:
- Edit the prospect → change `pipeline_status` (e.g., from `te_contacteren` to `afspraak` to `won`/`lost`)
- Update `score` if needed
- Change `responsible_sales` if ownership changes
- Toggle `is_converted_to_client` when the prospect becomes a client

---

## 8. Google Places Enrichment (Unchanged)

The existing `ProspectEnrichmentService` integration remains unchanged. It enriches the `prospects.enrichment` JSON with Google Places data and optionally updates `phone` and `type` on the prospect. No changes needed to this service.

---

## 9. Files Summary

| File | Action |
|---|---|
| `database/migrations/2026_12_17_154747_create_prospects_table.php` | Add `$table->string('supplier')->nullable()` |
| `app/Models/Prospect.php` | Add `'supplier'` to `$fillable` |
| `app/Console/Commands/ImportProspects.php` | Add date parsing, child record creation, updated duplicate check |
| `app/Filament/Resources/ProspectResource.php` | Add `supplier` form field, add relation managers |
| `app/Filament/Resources/ProspectResource/RelationManagers/TasksRelationManager.php` | NEW — Task relation manager |
| `app/Filament/Resources/ProspectResource/RelationManagers/AppointmentsRelationManager.php` | NEW — Appointment relation manager |
| `app/Filament/Resources/ProspectResource/RelationManagers/TranscriptsRelationManager.php` | NEW — Transcript relation manager |
| `workflows/prospect-csv-import-normalized-workflow.md` | This document |

---

## 10. Rollback / Reversal

If the migration needs to be rolled back:

```bash
php artisan migrate:rollback
```

The `down()` method of the new migration should drop the `supplier` column:

```php
Schema::table('prospects', function (Blueprint $table) {
    $table->dropColumn('supplier');
});
```

No data loss occurs for child records since they are in separate tables.

---

## 11. Notes for Next Agent

- **Do not** add 14 columns to the `prospects` table. Only add `supplier`.
- All date fields in CSV are `DD/MM/Y` format — use `DateTime::createFromFormat('d/m/Y', ...)`.
- The `Wie?` column maps to `User::name` — ensure users exist with matching names before import.
- Duplicate check should consider both `company` and `city` to avoid false positives (e.g., `Onder den Toren` in two cities).
- Google Places enrichment runs after prospect creation and can update `phone` and `type` if empty in CSV.
- Child records (`Task`, `Appointment`, `Transcript`) are created per prospect and linked via `prospect_id`.
- Filament relation managers allow users to add/edit 1st contact, 2nd contact, appointments, follow-ups, and feedback through the UI after import.