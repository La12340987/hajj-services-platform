# Hajjk (حجك) - Entity Relationship Architecture & Trust Model

Hajjk is an informational discovery and comparison platform for domestic Hajj pilgrims in Saudi Arabia. It strictly adheres to the **Critical Trust Rule**: never treat unverified information as factual.

## 1. Domain Overview (27 Tables)

The relational schema is divided into 6 cohesive domains:

### Group 1: Identity, Access & Localization (5 Tables)
- `roles`: Platform user roles (`pilgrim`, `campaign_representative`, `admin`).
- `users`: Authentication accounts, phone numbers, contact info.
- `personal_access_tokens`: Bearer tokens for REST API.
- `password_reset_tokens`: Secure password recovery.
- `languages`: First-class relational localization (`ar` RTL, `en` LTR) avoiding comma-separated strings.

### Group 2: Companies & Campaign Catalog (3 Tables)
- `companies`: Hajj campaign/company profiles (neutral; licensing explicitly modeled via nullable fields).
- `campaign_categories`: Category classifications (seeded only upon authoritative verification).
- `campaigns`: Master catalog entries with decoupled `visibility_status` and `verification_summary`. Nullable factual values (prices, permits) render as "غير متوفر" / "Not available" when unknown.

### Group 3: Logistics & Services (8 Tables)
- `housing_locations`: Core ritual hubs (`Makkah`, `Mina`, `Arafat`, `Muzdalifah`).
- `campaign_housing`: Accommodation options, room types, capacities, distances, AC.
- `transport_modes`: Neutral technical transit modes (`bus`, `shuttle_bus`, `train`, `coach`, `other`).
- `campaign_transportation`: City-to-Makkah and Holy Site transit corridors.
- `meal_types`: Generic timing (`breakfast`, `lunch`, `dinner`, `refreshment`).
- `campaign_meals`: Packaged meal boxes vs. fresh hot buffet, dietary options.
- `services`: Master reusable services catalog (guidance, medical, luggage, etc.).
- `campaign_services`: Campaign inclusion mapping.

### Group 4: Provenance, Data Sources & Verification (3 Tables)
- `data_sources`: Authoritative registries (`ministry`, `nusuk`, `official_campaign_website`, `admin_verified_document`).
- `source_references`: Exact URLs, document references, retrieval timestamps.
- `verification_records`: Historical, field-level verification state machine (`status`, `source_reference_id`, `verified_by`, `is_current`).

### Group 5: Representative Submissions & Admin Review (4 Tables)
- `campaign_submissions`: Representative 11-step draft submission progress.
- `campaign_submission_steps`: Step completion tracking and in-progress form JSON.
- `campaign_submission_documents`: Document upload metadata (filename, MIME, checksum; no binary blobs).
- `admin_review_actions`: Immutable audit trail of administrative oversight.

### Group 6: Engagement, Auditing & Settings (4 Tables)
- `favorites`: Pilgrim campaign bookmarks with unique constraint.
- `reviews`: Genuine feedback only; default `reviews_enabled = 0`; zero fake ratings.
- `audit_logs`: Immutable audit trail with old/new JSON values.
- `settings`: Centralized platform configuration.

---

## 2. Mermaid Entity Relationship Diagram

```mermaid
erDiagram
    ROLES ||--o{ USERS : "has"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "issues"
    USERS ||--o{ COMPANIES : "represented by"
    USERS ||--o{ CAMPAIGN_SUBMISSIONS : "submits"
    USERS ||--o{ FAVORITES : "saves"
    USERS ||--o{ REVIEWS : "writes"
    USERS ||--o{ ADMIN_REVIEW_ACTIONS : "administers"
    USERS ||--o{ VERIFICATION_RECORDS : "verifies"
    USERS ||--o{ AUDIT_LOGS : "logs"

    COMPANIES ||--o{ CAMPAIGNS : "operates"
    COMPANIES ||--o{ CAMPAIGN_SUBMISSIONS : "associated with"

    CAMPAIGN_CATEGORIES ||--o{ CAMPAIGNS : "classifies"

    CAMPAIGNS ||--o{ CAMPAIGN_HOUSING : "provides"
    HOUSING_LOCATIONS ||--o{ CAMPAIGN_HOUSING : "located at"

    CAMPAIGNS ||--o{ CAMPAIGN_TRANSPORTATION : "operates"
    TRANSPORT_MODES ||--o{ CAMPAIGN_TRANSPORTATION : "uses"

    CAMPAIGNS ||--o{ CAMPAIGN_MEALS : "serves"
    MEAL_TYPES ||--o{ CAMPAIGN_MEALS : "scheduled at"

    CAMPAIGNS ||--o{ CAMPAIGN_SERVICES : "offers"
    SERVICES ||--o{ CAMPAIGN_SERVICES : "cataloged in"

    CAMPAIGNS ||--o{ FAVORITES : "favorited in"
    CAMPAIGNS ||--o{ REVIEWS : "reviewed in"

    CAMPAIGN_SUBMISSIONS ||--o{ CAMPAIGN_SUBMISSION_STEPS : "contains"
    CAMPAIGN_SUBMISSIONS ||--o{ CAMPAIGN_SUBMISSION_DOCUMENTS : "supported by"

    DATA_SOURCES ||--o{ SOURCE_REFERENCES : "provides origin"
    SOURCE_REFERENCES ||--o{ VERIFICATION_RECORDS : "validates field"
```

---

## 3. Polymorphic Architecture Note
`source_references` and `verification_records` link to entities via `(entity_type, entity_id)`. While MySQL cannot enforce physical foreign key constraints across multiple tables from a polymorphic pair, referential integrity is strictly protected via:
1. Application-level validation against whitelisted entity types (`campaigns`, `campaign_housing`, `companies`, etc.).
2. Database compound indexing on `(entity_type, entity_id)`.
3. Automated verification queries in `verify.sql` detecting orphan/dangling links.
