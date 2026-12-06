# Hajjk (حجك) — Integrated Hajj Services Informational Platform

**Hajjk (حجك — منصة خدمات الحج المتكاملة)** is a bilingual (Arabic RTL / English LTR) web and Flutter mobile informational platform built as an academic graduation project to organize, verify, compare, and present Hajj service companies, seasonal campaigns, logistics packages (accommodation, transportation, meals, and additional services), historical season participations, and educational Hajj guidance.

> **Platform Scope Notice**: Hajjk is strictly an **informational, comparison, and verification-transparency platform**. It does **not** provide direct Hajj booking, online payment processing, Hajj permit issuance, government registration, or official government identity integration, and it makes no claim of official government partnership or endorsement. External official registration links, where published, direct users to the respective provider's external channels.

---

## Live Links

- **Production Website**: https://hajjk.online
- **Production REST API**: https://hajjk.online/api/v1
- **Dedicated Android App Landing Page**: https://hajjk.online/app/

---

## Academic Objective & Project Purpose

Prospective pilgrims often face fragmented, inconsistent, or unverified seasonal campaign descriptions across scattered channels. Hajjk addresses this gap through:

1. **Structured Transparency & Verification Provenance**: Public campaign visibility is strictly gated behind administrative publication and verification workflows, backed by documented source references and verification records.
2. **Year-Round Historical Continuity**: Beyond the active operational season, Hajjk maintains company historical profiles, licensing metadata, and reviewed multi-season participation records (`company_season_participations`) so pilgrims can evaluate a provider's multi-year track record.
3. **Unified Web & Mobile Architecture**: A framework-free PHP/PDO backend serves both the responsive server-rendered website (public catalog, representative portal, and administration dashboard) and the JSON REST API consumed by the Flutter mobile application.

---

## Technology Stack

| Layer | Technologies |
|---|---|
| **Backend & REST API** | Pure PHP `8.2+`, PDO (prepared statements), Composer PSR-4 autoloading (no external web framework) |
| **Database** | MariaDB `10.4.27` (local XAMPP) / MariaDB `11.8.9` (Hostinger production), InnoDB, `utf8mb4_unicode_ci` (`37` tables, `45` foreign keys, `0` triggers) |
| **Web Frontend** | Server-rendered PHP, semantic HTML5, modular CSS3 (RTL/LTR + Light/Dark themes), vanilla JavaScript |
| **Mobile Application** | Flutter / Dart (`hajjk_mobile`, Android Application ID `com.hajjk.app.hajjk_mobile`, `minSdk 24` / Android 7.0, `targetSdk 36`) |
| **Security Controls** | Role-based access control (`admin`, `campaign_representative`, `pilgrim`), CSRF protection, hashed Bearer tokens, `password_hash()`, Apache `.htaccess` isolation for private storage and confidential uploads |

---

## System Architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                          Hajjk Platform (حجك)                           │
├──────────────────────────────┬──────────────────────────────────────────┤
│  Web Portals (`website/`)    │  Flutter Mobile App (`mobile/`)          │
│  - Public Catalog & /app/    │  - Pilgrim Browse, Compare, Guide        │
│  - Representative Dashboard  │  - Representative Management & Uploads   │
│  - General Admin Dashboard   │  - Strict HTTPS API Client               │
└──────────────┬───────────────┴────────────────────┬─────────────────────┘
               │                                    │ HTTPS / JSON
               │                                    ▼
               │                        ┌────────────────────────┐
               │                        │  REST API (`api/v1/`)  │
               │                        └───────────┬────────────┘
               ▼                                    ▼
┌─────────────────────────────────────────────────────────────────────────┐
│           Shared PHP Backend (`backend/` via Composer PSR-4)            │
│  Core (DB, Router, Session) · Controllers · Services · Repositories     │
│  Middleware (Auth, CORS, JSON) · Centralized i18n (`ar.php`, `en.php`)  │
└────────────────────────────────────┬────────────────────────────────────┘
                                     ▼
┌─────────────────────────────────────────────────────────────────────────┐
│                MariaDB Relational Database (`database/`)                │
│         37 InnoDB Tables · 45 Foreign Keys · STORED Unique Keys         │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Implemented Features

### Public & Pilgrim Features
- **Campaign Catalog & Historical Season Filtering**: Browse published & verified campaigns with filtering by current season, previous seasons, all seasons, category, price, and service attributes.
- **Dedicated Service Views**: Browse accommodation (`website/accommodation/`), transportation (`website/transportation/`), meals (`website/meals/`), and additional services (`website/services/`).
- **Side-by-Side Campaign Comparison**: Compare campaign logistics, pricing, verification indicators, and company history (`website/compare/`).
- **Educational Hajj Guide CMS & FAQs**: Bilingual structured guide articles and frequently asked questions (`website/guide/`).
- **Pilgrim Account & Engagement**: Registration, login, functional token-based password recovery, saved favorites, moderated campaign reviews & ratings (`1` review per user per campaign), in-app notifications, and public contact inquiries.
- **Dedicated Mobile App Download Page**: Centralized release metadata (`backend/config/mobile_release.php`), QR code (`website/images/app/hajjk_app_qr.svg`), installation guide, and graceful unavailable-APK state when no binary is hosted locally (`website/app/`).

### Company Representative Features
- **Approval-Gated Representative Workspace** (`website/representative/` & mobile representative shell): Pending/rejected status screens and full operational portal once approved.
- **Company Profile & Historical Season Participations**: Manage company details, licensing dates, official website/app store links, and multi-season historical participation records with PDF/image supporting documents stored outside public direct HTTP access.
- **Multi-Step Campaign Submission Wizard**: Create and submit draft campaigns, accommodation, transportation, meals, additional services, media, and confidential submission documents for administrative review.

### General Administrator Features
- **Governance & Review Dashboard** (`website/admin/`): Review and approve/reject/request-changes on company registrations, representative accounts, campaign submissions, historical participation records, and pilgrim reviews.
- **Master Catalog & Reference Management**: Manage campaign categories, additional services catalog, accommodation, transportation, meals, official data sources, verification records, homepage CMS, Hajj guide CMS, and global platform settings (season year, branding assets, maintenance mode).
- **Audit & Compliance**: Structured `admin_review_actions` and immutable `audit_logs`, plus transactional detachment when deleting campaigns or categories (`ON DELETE RESTRICT` safety).

### Verification, Localization & User Experience
- **Verification & Transparency Model**: Separates draft/submitted/published states from verification provenance (`data_sources`, `source_references`, `verification_records`), displaying clear verification badges and trust context.
- **Centralized Bilingual Localization**: Complete Arabic (`RTL`) and English (`LTR`) dictionaries (`backend/lang/ar.php`, `backend/lang/en.php`) served consistently across web views and `GET /api/v1/translations?lang=ar|en`.
- **Light & Dark Modes + Responsive UI**: Consistent Light/Dark themes and responsive layouts across desktop/mobile browsers and Flutter screens.

---

## Directory Structure

```text
hajj-services-platform/
├── api/
│   └── v1/                      # REST API front controller & Apache rewrite rules
├── backend/
│   ├── cli/                     # CLI utilities (e.g. secure create_admin.php)
│   ├── config/                  # App, database, homepage, guide, and mobile release configs
│   ├── controllers/             # REST API controllers
│   ├── core/                    # Database (PDO), Router, Request, Response, Session, ExceptionHandler
│   ├── helpers/                 # Auth, i18n, JSON, security, and URL helpers
│   ├── lang/                    # Centralized Arabic (ar.php) & English (en.php) dictionaries
│   ├── middleware/              # Auth, CORS, and JSON body middleware
│   ├── migrations/              # Historical incremental SQL migrations (legacy upgrades)
│   ├── repositories/            # PDO data-access layer
│   ├── services/                # Business logic, mail, media, auth, reviews, admin services
│   ├── storage/                 # Protected private storage (participation documents scaffold)
│   └── tests/                   # Maintained backend functional & regression test scripts
├── database/
│   ├── schema.sql               # Consolidated canonical schema (37 tables, 45 FKs)
│   ├── seed.sql                 # Public-safe reference & CMS seed (0 user accounts)
│   ├── verify.sql               # Read-only installation verification queries
│   └── README.md                # Complete database installation & migration guide
├── docs/
│   ├── database/                # Data dictionary & Markdown ER documentation
│   └── erd/                     # Complete & Historical Domain ERD diagrams (SVG & PNG)
├── mobile/
│   ├── android/                 # Android platform config (signing credentials excluded)
│   ├── ios/                     # iOS platform config
│   ├── assets/                  # Mobile branding & hero assets
│   ├── env/                     # Environment templates (`dev.example.json`, `prod.json`)
│   ├── lib/                     # Flutter application source code
│   ├── scripts/                 # Local Flutter helper scripts
│   ├── test/                    # Maintained 42-test Flutter regression suite
│   ├── pubspec.yaml             # Flutter manifest (version 1.0.3+4)
│   └── pubspec.lock             # Locked Flutter dependency graph
├── storage/                     # Runtime logs scaffold (protected by .htaccess)
├── website/                     # Web document root (public, admin, representative, /app/, branding)
├── .env.example                 # Local XAMPP environment template (placeholders only)
├── .env.production.example      # Production Hostinger environment template (placeholders only)
├── .gitignore                   # Hardened public repository exclusions
├── composer.json                # Composer PSR-4 autoload & helper manifest
└── README.md                    # This document
```

---

## System Requirements

- **Web/Backend**: PHP `8.2+` (with `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `openssl`, `gd`), Apache `2.4+` (`mod_rewrite`), Composer `2.x`, MariaDB `10.4.27+` or `11.8.9+` (or MySQL `5.7.6+` / `8.0+`).
- **Mobile**: Flutter SDK (`Dart ^3.10.x`), Android SDK (for Android emulation/builds; normal development and `flutter test` require **no** private release keystore).

---

## Local Installation Guide (XAMPP + Composer + Database)

### 1. Clone & Place Under XAMPP
Clone the repository into `C:\xampp\htdocs\hajj-services-platform` (or your Apache document root).

### 2. Install Composer Autoloader
```bash
composer install --no-interaction
# or, since the backend has zero third-party runtime packages:
composer dump-autoload --optimize
```

### 3. Configure Environment (`.env`)
Copy the template and set your local database credentials:
```bash
copy .env.example .env
```
Edit `.env` (never commit it):
- `APP_URL=http://localhost/hajj-services-platform`
- `APP_WEB_ROOT_MODE=subdirectory`
- `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=hajj_services_db`, `DB_USER=root`, `DB_PASS=""`

### 4. Initialize Database (Fresh Empty DB)
Create an empty database `hajj_services_db` (`utf8mb4_unicode_ci`) and import in order:
```bash
mysql -u root -p hajj_services_db < database/schema.sql
mysql -u root -p hajj_services_db < database/seed.sql
mysql -u root -p hajj_services_db < database/verify.sql
```
See [`database/README.md`](./database/README.md) for detailed MariaDB `10.4.27` / `11.8.9` compatibility notes and legacy migration guidance.

### 5. Create the First General Administrator Securely
`database/seed.sql` intentionally creates **no** privileged user accounts. Provision your initial admin via CLI:
```bash
php backend/cli/create_admin.php
```
Follow the interactive prompts (email, phone, password >= 8 chars with letters and numbers).

### 6. Open Locally
- Website: `http://localhost/hajj-services-platform/website/`
- Dedicated App Page: `http://localhost/hajj-services-platform/website/app/`
- REST API Health: `http://localhost/hajj-services-platform/api/v1/health`

---

## Flutter Mobile Development & Testing

Normal Flutter development, static analysis, and automated testing do **not** require private release-signing credentials (`key.properties` / `.jks`).

```bash
cd mobile
flutter pub get
flutter analyze --no-pub
flutter test --concurrency=2 --no-pub
```

### API Environment Configuration
- Production public configuration (`mobile/env/prod.json`): points to `https://hajjk.online/api/v1`.
- Local development configuration: copy `mobile/env/dev.example.json` to `mobile/env/dev.local.json` (gitignored) and set your local LAN/emulator API URL.

### Android Release Metadata
- **Application Name**: حجك
- **Android Application ID**: `com.hajjk.app.hajjk_mobile`
- **Version**: `1.0.3+4` (`versionName = 1.0.3`, `versionCode = 4`)
- **SDK Targets**: `minSdk = 24` (Android 7.0), `targetSdk = 36`
- **Distribution Note**: Signed APK binaries (`*.apk`), signing keystores (`*.jks`), encrypted backups (`*.dpapi`), and `mobile/android/key.properties` are intentionally excluded from this public repository. Official signed releases are distributed through https://hajjk.online/app/.

---

## Maintained Automated Regression Tests

### Backend Functional & Regression Tests (`backend/tests/`)
> Run against a **disposable test database** (never against a populated production database):
- `backend/tests/historical_expansion_functional_test.php`
- `backend/tests/mariadb_118_compatibility_test.php`
- `backend/tests/phase1_functional_closure_test.php`
- `backend/tests/runtime_rendering_regression_test.php`

### Flutter Automated Test Suite (`mobile/test/` — 42 Passing Tests)
- `mobile/test/historical_expansion_test.dart`
- `mobile/test/localization_and_company_routing_test.dart`
- `mobile/test/phase1_functional_closure_test.dart`
- `mobile/test/representative_category_flow_test.dart`
- `mobile/test/representative_navigation_test.dart`

---

## Database & Technical Documentation

- **Database Installation Guide**: [`database/README.md`](./database/README.md)
- **Data Dictionary (37 Tables)**: [`docs/database/data_dictionary.md`](./docs/database/data_dictionary.md)
- **Entity-Relationship Overview & FK Matrix**: [`docs/database/er_diagram.md`](./docs/database/er_diagram.md)
- **Complete Schema ERD**: [`docs/erd/Hajjk_ERD.svg`](./docs/erd/Hajjk_ERD.svg) | [`docs/erd/Hajjk_ERD.png`](./docs/erd/Hajjk_ERD.png)
- **Historical Participation Domain ERD**: [`docs/erd/Hajjk_Historical_Domain_ERD.svg`](./docs/erd/Hajjk_Historical_Domain_ERD.svg) | [`docs/erd/Hajjk_Historical_Domain_ERD.png`](./docs/erd/Hajjk_Historical_Domain_ERD.png)

---

## Security Considerations

- **Environment & Secrets Isolation**: `.env`, `key.properties`, `*.jks`, `*.keystore`, and `*.dpapi` are excluded via `.gitignore`; only sanitized templates (`.env.example`, `.env.production.example`) are committed.
- **Filesystem Protections**: Apache `.htaccess` files deny direct HTTP access to `storage/`, `backend/storage/`, `backend/migrations/`, `website/uploads/campaign_documents/`, and dotfiles, while disabling PHP execution and directory listing in `website/uploads/`.
- **Authenticated Document Streaming**: Confidential campaign submission documents and historical participation documents are streamed exclusively via role- and ownership-checked PHP endpoints.
- **CLI-Only Provisioning & Migrations**: `backend/cli/create_admin.php` and `backend/migrations/migrate.php` reject non-CLI HTTP execution (`HTTP 403`).

---

## Known Technical Limitations

1. **In-App Mobile PDF Viewer**: The Flutter application supports authenticated PDF upload, validation, and retrieval/external viewer handoff, but does not currently include an embedded multi-page PDF reader widget.
2. **Production Binary Exclusion**: Signed production APK binaries and Hostinger deployment packages are intentionally excluded from GitHub; in a fresh source-only installation, `/app/` cleanly displays the unavailable-download state until an APK is placed in `downloads/Hajjk.apk`.
3. **Live Mail Transport**: Password recovery and contact flows depend on host SMTP/mail configuration in the target deployment environment and require live verification on the target server.
4. **Local Credentials**: Every developer or evaluator must create a local `.env` from `.env.example` and provision their own local administrator via `php backend/cli/create_admin.php`.
