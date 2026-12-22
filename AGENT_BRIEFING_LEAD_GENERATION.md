# Lead Generation Agent Briefing — Alcoholvrij CRM

**Purpose:** This document instructs the external lead generation agent on how to parse lead data (text or voice-converted) from your marketeer and push it to the Alcoholvrij CRM API as a new prospect record.

The agent must make API calls to **one endpoint**:

| Endpoint | Purpose |
|----------|---------|
| `POST /api/v1/prospects` | Create a new prospect from lead data |

---

## 1. Authentication

### 1.1 Obtain a Sanctum API Token

Run this Artisan command on the CRM server to issue a token for the agent:

```bash
php artisan api:token <email> marketing --name="lead-gen-agent"
```

Example output:
```
API token issued for marketeer@alcoholvrij.be (profile: marketing)
Token: |plain-text-token|
Scopes: marketing:read, marketing:write, clients:read, campaigns:write, signals:read, prospects:write
Save this token now — it will not be shown again.
```

### 1.2 Use the Token

Include the token in every request header:

```http
Authorization: Bearer |plain-text-token|
Content-Type: application/json
```

The `marketing` profile includes the `prospects:write` ability required to create prospects.

---

## 2. Endpoint: Create Prospect

**URL:** `POST https://<your-domain>/api/v1/prospects`

This endpoint creates a new prospect record in the CRM from lead data provided by your marketeer (text or voice-converted).

### 2.1 Request Body

```json
{
  "name": "Jan Jansen",
  "company": "B&B Racks BVBA",
  "email": "jan@bbracks.be",
  "phone": "+32 470 12 34 56",
  "source": "voice_campaign",
  "score": 75,
  "pipeline_status": "new",
  "target_group": "SME",
  "call_results": [],
  "responsible_sales": null,
  "enrichment": {
    "voice_transcript": "Interested in alcohol-free beer options for their events",
    "sentiment": "positive",
    "call_duration": 180,
    "called_at": "2026-12-22T10:30:00Z"
  },
  "is_converted_to_client": false
}
```

### 2.2 Field Reference

| Field | Type | Required | Description | Example |
|-------|------|----------|-------------|---------|
| `name` | string | **Yes** | Contact person's full name | `"Jan Jansen"` |
| `company` | string | No | Company name | `"B&B Racks BVBA"` |
| `email` | string | No | Email address | `"jan@bbracks.be"` |
| `phone` | string | No | Phone number | `"+32 470 12 34 56"` |
| `source` | string | No | Lead source channel | `"voice_campaign"`, `"website"`, `"cold_call"`, `"event"`, `"referral"` |
| `score` | integer | No | Lead score (0-100) | `75` |
| `pipeline_status` | string | No | Pipeline stage | `"new"`, `"called"`, `"appointment"`, `"proposal"`, `"won"`, `"lost"` |
| `target_group` | string | No | Target market segment | `"SME"`, `"enterprise"`, `"retail"` |
| `call_results` | array | No | History of call outcomes | `[{ "outcome": "connected", "notes": "...", "called_at": "..." }]` |
| `responsible_sales` | integer | No | ID of responsible sales user | `1` (must exist in `users` table) |
| `enrichment` | array | No | Additional lead data (voice transcript, sentiment, etc.) | `{ "voice_transcript": "...", "sentiment": "positive" }` |
| `is_converted_to_client` | boolean | No | Whether prospect converted to client | `false` |

### 2.3 Response

**Success (201 Created):**

```json
{
  "id": 1,
  "name": "Jan Jansen",
  "company": "B&B Racks BVBA",
  "email": "jan@bbracks.be",
  "phone": "+32 470 12 34 56",
  "source": "voice_campaign",
  "score": 75,
  "pipeline_status": "new",
  "target_group": "SME",
  "call_results": [],
  "responsible_sales": null,
  "enrichment": {
    "voice_transcript": "Interested in alcohol-free beer options for their events",
    "sentiment": "positive"
  },
  "is_converted_to_client": false,
  "created_at": "2026-12-22T15:44:47.000000Z",
  "updated_at": "2026-12-22T15:44:47.000000Z"
}
```

**Error (422 Unprocessable Entity):**

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

**Error (401 Unauthorized):**

```json
{
  "message": "Unauthenticated."
}
```

---

## 3. Example: Voice-to-Lead Flow

When your marketeer gives a voice message to the external agent:

1. **Agent receives voice message** from marketeer (e.g., "Call Jan Jansen at B&B Racks, he's interested in alcohol-free beer, very positive, score him high")
2. **Agent converts voice to text** and extracts lead fields
3. **Agent POSTs to the API:**

```http
POST /api/v1/prospects
Authorization: Bearer |plain-text-token|
Content-Type: application/json

{
  "name": "Jan Jansen",
  "company": "B&B Racks BVBA",
  "phone": "+32 470 12 34 56",
  "source": "voice_campaign",
  "score": 85,
  "pipeline_status": "new",
  "target_group": "SME",
  "enrichment": {
    "voice_transcript": "Jan Jansen from B&B Racks is interested in alcohol-free beer options for their events. Very positive sentiment.",
    "sentiment": "positive",
    "source_channel": "voice_message_from_marketeer"
  }
}
```

---

## 4. Example: Text-to-Lead Flow

When your marketeer sends a text message with lead details:

```http
POST /api/v1/prospects
Authorization: Bearer |plain-text-token|
Content-Type: application/json

{
  "name": "Marie De Smet",
  "company": "De Smet Distributors",
  "email": "marie@desmet.be",
  "phone": "+32 480 98 76 54",
  "source": "email_campaign",
  "score": 60,
  "pipeline_status": "new",
  "target_group": "retail",
  "enrichment": {
    "original_message": "Interested in our non-alcoholic wine range, please call back next week",
    "campaign_id": "WINTER-2026-01"
  }
}
```

---

## 5. Best Practices

- **Always include `name`** — it is the only required field.
- **Use `enrichment` for voice transcripts** — store the full voice-to-text transcript and any sentiment analysis here.
- **Set `source` appropriately** — helps with reporting and filtering (e.g., `"voice_campaign"`, `"email"`, `"website"`, `"referral"`).
- **Use `score` to prioritize** — higher scores (0-100) indicate warmer leads; the telemarketing team uses this for call prioritization.
- **Handle errors gracefully** — if you receive a 422, check the `errors` object and fix the payload before retrying.
- **Store the token securely** — never commit it to version control; rotate it periodically.

---

## 6. Related Endpoints (for reference)

Once a prospect is created, other agents can interact with it:

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/v1/prospects` | GET | List/filter all prospects |
| `/api/v1/prospects/{id}` | GET | Get full prospect details |
| `/api/v1/prospects/{id}` | PATCH | Update pipeline status, score, etc. |
| `/api/v1/telemarketing/calls` | POST | Log call outcomes (updates pipeline status automatically) |
| `/api/v1/appointments` | POST | Book an appointment for a prospect |
