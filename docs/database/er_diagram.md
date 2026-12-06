# Hajjk Platform — Entity-Relationship Diagram (ERD)

This document mirrors the verified canonical database schema (`database/schema.sql`): **37 tables**, **45 foreign key constraints**, and **0 triggers**.

## Visual Diagrams

- **Complete Schema ERD (37 Tables, 45 Foreign Keys)**: `docs/erd/Hajjk_ERD.svg` | `docs/erd/Hajjk_ERD.png`
- **Historical Participation & Governance Domain ERD**: `docs/erd/Hajjk_Historical_Domain_ERD.svg` | `docs/erd/Hajjk_Historical_Domain_ERD.png`

## MariaDB 10.4.27 & 11.8.9 Compatibility Architecture

- `company_season_participations` enforces NULL-safe uniqueness across `(company_id, season_year, campaign_id, category_id)` using two **STORED generated columns**:
  - `campaign_key BIGINT(20) UNSIGNED GENERATED ALWAYS AS (IFNULL(campaign_id, 0)) STORED`
  - `category_key BIGINT(20) UNSIGNED GENERATED ALWAYS AS (IFNULL(category_id, 0)) STORED`
  - `UNIQUE KEY uq_company_season_camp_cat_norm (company_id, season_year, campaign_key, category_key)`
- To satisfy MariaDB `11.8.9` strict InnoDB enforcement (preventing Error `#1901` when a STORED generated column depends on an `ON DELETE SET NULL` foreign key), `fk_csp_campaign` and `fk_csp_category` use **`ON DELETE RESTRICT`**.
- Safe campaign/category deletion is handled atomically inside database transactions by `AdminCampaignRepository::deleteCampaignPermanently()` and `AdminCampaignCategoryRepository::deleteSafely()`, which lock and detach linked participations (`SET campaign_id = NULL` / `SET category_id = NULL`) with duplicate-conflict checks prior to deletion — requiring **zero triggers**.

## Core Domain Mermaid Diagram

```mermaid
erDiagram
    users ||--o{ admin_review_actions : "admin_user_id (RESTRICT)"
    campaign_categories ||--o{ campaigns : "category_id (SET NULL)"
    companies ||--o{ campaigns : "company_id (RESTRICT)"
    users ||--o{ companies : "representative_id (SET NULL)"
    users ||--o{ companies : "reviewed_by (SET NULL)"
    campaigns ||--o{ company_season_participations : "campaign_id (RESTRICT)"
    campaign_categories ||--o{ company_season_participations : "category_id (RESTRICT)"
    companies ||--o{ company_season_participations : "company_id (CASCADE)"
    users ||--o{ company_season_participations : "reviewed_by (SET NULL)"
    source_references ||--o{ company_season_participations : "source_reference_id (SET NULL)"
    users ||--o{ company_season_participations : "submitted_by (SET NULL)"
    campaigns ||--o{ favorites : "campaign_id (CASCADE)"
    users ||--o{ favorites : "user_id (CASCADE)"
    campaigns ||--o{ reviews : "campaign_id (CASCADE)"
    users ||--o{ reviews : "moderated_by (SET NULL)"
    users ||--o{ reviews : "user_id (CASCADE)"
    data_sources ||--o{ source_references : "data_source_id (RESTRICT)"
    users ||--o{ users : "reviewed_by (SET NULL)"
    roles ||--o{ users : "role_id (RESTRICT)"
    source_references ||--o{ verification_records : "source_reference_id (SET NULL)"
    users ||--o{ verification_records : "verified_by (SET NULL)"
```

## Complete Foreign Key Relationship Matrix (45 Constraints)

| # | Constraint Name | Child Table.Column | Parent Table.Column | On Delete | On Update |
|---:|---|---|---|---|---|
| 1 | `fk_rev_act_user` | `admin_review_actions.admin_user_id` | `users.id` | `RESTRICT` | `RESTRICT` |
| 2 | `fk_audit_user` | `audit_logs.actor_user_id` | `users.id` | `SET NULL` | `RESTRICT` |
| 3 | `fk_campaigns_category` | `campaigns.category_id` | `campaign_categories.id` | `SET NULL` | `RESTRICT` |
| 4 | `fk_campaigns_company` | `campaigns.company_id` | `companies.id` | `RESTRICT` | `RESTRICT` |
| 5 | `fk_housing_camp` | `campaign_housing.campaign_id` | `campaigns.id` | `CASCADE` | `RESTRICT` |
| 6 | `fk_housing_loc` | `campaign_housing.housing_location_id` | `housing_locations.id` | `RESTRICT` | `RESTRICT` |
| 7 | `fk_meals_camp` | `campaign_meals.campaign_id` | `campaigns.id` | `CASCADE` | `RESTRICT` |
| 8 | `fk_meals_type` | `campaign_meals.meal_type_id` | `meal_types.id` | `RESTRICT` | `RESTRICT` |
| 9 | `fk_camp_serv_camp` | `campaign_services.campaign_id` | `campaigns.id` | `CASCADE` | `RESTRICT` |
| 10 | `fk_camp_serv_serv` | `campaign_services.service_id` | `services.id` | `RESTRICT` | `RESTRICT` |
| 11 | `fk_sub_camp` | `campaign_submissions.campaign_id` | `campaigns.id` | `SET NULL` | `RESTRICT` |
| 12 | `fk_sub_comp` | `campaign_submissions.company_id` | `companies.id` | `SET NULL` | `RESTRICT` |
| 13 | `fk_sub_rep` | `campaign_submissions.representative_id` | `users.id` | `RESTRICT` | `RESTRICT` |
| 14 | `fk_sub_docs_sub` | `campaign_submission_documents.submission_id` | `campaign_submissions.id` | `CASCADE` | `RESTRICT` |
| 15 | `fk_sub_steps_sub` | `campaign_submission_steps.submission_id` | `campaign_submissions.id` | `CASCADE` | `RESTRICT` |
| 16 | `fk_trans_camp` | `campaign_transportation.campaign_id` | `campaigns.id` | `CASCADE` | `RESTRICT` |
| 17 | `fk_trans_mode` | `campaign_transportation.transport_mode_id` | `transport_modes.id` | `RESTRICT` | `RESTRICT` |
| 18 | `fk_companies_rep` | `companies.representative_id` | `users.id` | `SET NULL` | `RESTRICT` |
| 19 | `fk_companies_reviewed_by` | `companies.reviewed_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 20 | `fk_csp_campaign` | `company_season_participations.campaign_id` | `campaigns.id` | `RESTRICT` | `RESTRICT` |
| 21 | `fk_csp_category` | `company_season_participations.category_id` | `campaign_categories.id` | `RESTRICT` | `RESTRICT` |
| 22 | `fk_csp_company` | `company_season_participations.company_id` | `companies.id` | `CASCADE` | `RESTRICT` |
| 23 | `fk_csp_reviewed_by` | `company_season_participations.reviewed_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 24 | `fk_csp_source_ref` | `company_season_participations.source_reference_id` | `source_references.id` | `SET NULL` | `RESTRICT` |
| 25 | `fk_csp_submitted_by` | `company_season_participations.submitted_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 26 | `fk_contact_user` | `contact_messages.user_id` | `users.id` | `SET NULL` | `RESTRICT` |
| 27 | `fk_entity_media_media_id` | `entity_media.media_id` | `media_assets.id` | `CASCADE` | `RESTRICT` |
| 28 | `fk_fav_camp` | `favorites.campaign_id` | `campaigns.id` | `CASCADE` | `RESTRICT` |
| 29 | `fk_fav_user` | `favorites.user_id` | `users.id` | `CASCADE` | `RESTRICT` |
| 30 | `fk_guide_content_created_by` | `guide_contents.created_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 31 | `fk_guide_content_section` | `guide_contents.guide_section_id` | `guide_sections.id` | `RESTRICT` | `RESTRICT` |
| 32 | `fk_guide_content_updated_by` | `guide_contents.updated_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 33 | `fk_guide_faq_created_by` | `guide_faqs.created_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 34 | `fk_guide_faq_section` | `guide_faqs.guide_section_id` | `guide_sections.id` | `SET NULL` | `RESTRICT` |
| 35 | `fk_guide_faq_updated_by` | `guide_faqs.updated_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 36 | `fk_media_assets_uploaded_by` | `media_assets.uploaded_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 37 | `fk_notif_recipient` | `notifications.recipient_user_id` | `users.id` | `CASCADE` | `RESTRICT` |
| 38 | `fk_rev_camp` | `reviews.campaign_id` | `campaigns.id` | `CASCADE` | `RESTRICT` |
| 39 | `fk_rev_mod` | `reviews.moderated_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 40 | `fk_rev_user` | `reviews.user_id` | `users.id` | `CASCADE` | `RESTRICT` |
| 41 | `fk_src_ref_ds` | `source_references.data_source_id` | `data_sources.id` | `RESTRICT` | `RESTRICT` |
| 42 | `fk_users_reviewed_by` | `users.reviewed_by` | `users.id` | `SET NULL` | `RESTRICT` |
| 43 | `fk_users_role` | `users.role_id` | `roles.id` | `RESTRICT` | `RESTRICT` |
| 44 | `fk_verif_src_ref` | `verification_records.source_reference_id` | `source_references.id` | `SET NULL` | `RESTRICT` |
| 45 | `fk_verif_user` | `verification_records.verified_by` | `users.id` | `SET NULL` | `RESTRICT` |
