# Hajjk Platform (حجك) — Database Installation & Migration Guide

This directory contains the authoritative, public-safe database installation scripts for a **fresh development or staging installation** of the Hajjk platform.

---

## 1. Schema Baseline & Supported Database Engines

| Property | Verified Baseline |
|---|---|
| **Tables** | `37` InnoDB base tables |
| **Foreign Key Constraints** | `45` foreign keys |
| **Triggers** | `0` triggers (no `SUPER` or `TRIGGER` privileges required) |
| **Character Set / Collation** | `utf8mb4` / `utf8mb4_unicode_ci` |
| **Local Compatibility** | MariaDB `10.4.27` (XAMPP — directly verified) |
| **Production Compatibility** | MariaDB `11.8.9` (Hostinger — schema architecture aligned; `campaign_key`/`category_key` STORED generated keys paired with `ON DELETE RESTRICT` on `fk_csp_campaign`/`fk_csp_category`) |
| **MySQL Compatibility** | MySQL `5.7.6+` / `8.0+` (InnoDB) |

---

## 2. Files in `database/`

- [`schema.sql`](./schema.sql): Complete consolidated schema-only DDL (`37` tables, `45` foreign keys, indexes, composite unique constraints, and STORED generated keys). Contains **no** user accounts, password hashes, operational rows, or destructive `DROP DATABASE` statements.
- [`seed.sql`](./seed.sql): Minimal public-safe reference seed for `13` lookup/configuration/CMS tables (`roles`, `languages`, `campaign_categories`, `housing_locations`, `transport_modes`, `meal_types`, `services`, safe `settings`, `guide_sections`, `guide_contents`, `guide_faqs`, `site_content_sections`, `site_hero_slides`). Contains **zero** user or administrator accounts, **zero** company/campaign records, and **zero** personal contact details.
- [`verify.sql`](./verify.sql): Strictly read-only SQL verification queries confirming table counts, foreign keys, zero triggers, STORED generated columns, `ON DELETE RESTRICT` rules, reference rows, and absence of pre-seeded operational users.

---

## 3. Fresh Clean Installation Procedure (New Empty Database)

> **Important**: Import `schema.sql` and `seed.sql` **only into a brand-new empty database**. Do **not** rerun historical migration files under `backend/migrations/` after importing `database/schema.sql`, because all accepted migrations are already consolidated into `database/schema.sql`.

### Step 1: Create an Empty Database

```sql
CREATE DATABASE hajj_services_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

### Step 2: Import the Canonical Schema

```bash
mysql -u root -p hajj_services_db < database/schema.sql
```

*(On XAMPP Windows PowerShell, use `cmd /c "C:\xampp\mysql\bin\mysql.exe -u root hajj_services_db < database\schema.sql"` or import via phpMyAdmin.)*

### Step 3: Import Public Reference Data

```bash
mysql -u root -p hajj_services_db < database/seed.sql
```

### Step 4: Verify Installation (Read-Only)

```bash
mysql -u root -p hajj_services_db < database/verify.sql
```

Confirm:
- `table_count = 37` (`PASS`)
- `foreign_key_count = 45` (`PASS`)
- `trigger_count = 0` (`PASS`)
- `campaign_key` & `category_key` are `STORED GENERATED`
- `fk_csp_campaign` & `fk_csp_category` have `DELETE_RULE = 'RESTRICT'`
- `users = 0`, `companies = 0`, `campaigns = 0`

### Step 5: Configure Environment & Runtime Directories

1. Copy `.env.example` to `.env` in the project root (or outside `public_html/` on shared hosting) and configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_URL`.
2. Ensure writable runtime directories exist (`storage/logs/`, `backend/storage/private_documents/participations/`, `website/uploads/campaigns/`, `website/uploads/profiles/`, `website/uploads/campaign_documents/`).

### Step 6: Provision the First General Administrator Securely

Because `database/seed.sql` intentionally creates **no** privileged accounts or default passwords, run the interactive CLI provisioning utility:

```bash
php backend/cli/create_admin.php
```

You may also supply non-interactive flags in secure local automation (never commit passwords to shell history or version control):

```bash
php backend/cli/create_admin.php --email="admin@example.com" --phone="0500000000" --password="<STRONG_PASSWORD>" --confirm="<STRONG_PASSWORD>"
```

Password policy enforced by the CLI: minimum 8 characters containing both letters and numbers; hashed via PHP `password_hash(..., PASSWORD_DEFAULT)`.

---

## 4. Existing-Database Upgrade & Historical Migrations (`backend/migrations/`)

Historical incremental SQL migrations are preserved in `backend/migrations/` strictly for **upgrading older pre-December-2026 databases** and academic audit history:

1. `backend/migrations/20261129_000001_academic_historical_expansion.sql` *(paired with rollback script `20261129_000001_academic_historical_expansion_rollback.sql`)*
2. `backend/migrations/20261202_000001_harden_company_season_participations.sql`
3. `backend/migrations/20261205_000001_phase1_functional_closure.sql`
4. `backend/migrations/20261205_000002_mariadb_118_compatibility.sql`

### Important Compatibility & Rollback Restrictions

- **Do NOT run historical migrations on a fresh `database/schema.sql` installation**: all four migrations are already incorporated into `database/schema.sql`.
- **MariaDB 11.8.9 Replay Limitation**: Historical migration `20261202_000001_harden_company_season_participations.sql` cannot be replayed directly on MariaDB `11.8.9+` against a table whose `fk_csp_campaign`/`fk_csp_category` still use `ON DELETE SET NULL` (MariaDB `11.8.9` raises Error `#1901` unless `ON DELETE RESTRICT` is applied first). Fresh MariaDB `11.8.9` deployments **must** import `database/schema.sql` directly.
- **Rollback Limitation**: Rolling back `20261205_000002_mariadb_118_compatibility.sql` to `ON DELETE SET NULL` is only valid on legacy MariaDB `10.4.x` and will fail with Error `#1901` on MariaDB `11.8.9+` while STORED generated columns remain present.
- **Earlier Legacy Migrations**: Five early-stage migrations previously stored under `database/migrations/` (`2026_10_26_*` through `2026_11_01_*`) were fully superseded and consolidated into `database/schema.sql`.
