# Database Normalization Proof (UNF → 1NF → 2NF → 3NF / BCNF)

**Project:** CareerLog (`careerlog_db`)  
**Course:** Advanced Topics in Database Technology (e2), KCGI  

This document formally derives the 10-table relational schema implemented in [`01_create_tables.sql`](../database/schema/01_create_tables.sql) from an unnormalized spreadsheet representation, demonstrating how insertion, update, and deletion anomalies are systematically eliminated.

---

## 1. Unnormalized Form (UNF)

A typical job-tracking spreadsheet stores all data in a single flat relation with multi-valued attributes and repeating groups:

```text
JobTracker_UNF(
    application_id,
    applied_date, application_source, priority, current_status, status_stage_order,
    status_history_list,          -- Repeating group: "Applied (12/01) -> Screening (12/04)"
    job_title, job_location, work_mode, employment_type, salary_min, salary_max, deadline_date,
    required_skills_list,         -- Multi-valued attribute: "PHP, MySQL, Docker"
    company_name, industry, headquarters_city, country, company_size, website_url,
    interview_rounds_list         -- Repeating group of mixed Technical & HR interview attributes
)
```

### Anomalies Present in UNF
- **Insertion Anomaly:** Cannot record a company or an open job position until an application is submitted.
- **Update Anomaly:** Updating a company's `headquarters_city` or `website_url` requires modifying every application row linked to that company; missing one row creates inconsistent data.
- **Deletion Anomaly:** Deleting a job application removes the only record of the company and job posting.
- **Historical Loss:** Overwriting `current_status` destroys prior pipeline stages unless packed into non-atomic text strings.

---

## 2. First Normal Form (1NF)

**Rule:** Every attribute must hold atomic (indivisible) values, and repeating groups must be removed into separate relations with well-defined keys.

1. Split multi-valued `required_skills_list` into atomic rows: `(job_id, skill_name, skill_category, requirement_level)`.
2. Split repeating `status_history_list` into atomic rows: `(history_id, application_id, old_status_id, new_status_id, changed_at, change_note)`.
3. Split repeating `interview_rounds_list` into atomic rows keyed by `interview_id`.

---

## 3. Second Normal Form (2NF)

**Rule:** Relation is in 1NF and every non-key attribute is **fully functionally dependent** on the entire primary key (no partial dependencies on a composite key).

Consider the 1NF composite-key relation:
```text
JobSkills_1NF(job_id, skill_id, job_title, skill_name, skill_category, requirement_level)
PK = (job_id, skill_id)
```
**Partial Dependencies Identified:**
- `job_id → job_title, location, work_mode, ...` (depends only on `job_id`)
- `skill_id → skill_name, category` (depends only on `skill_id`)
- `(job_id, skill_id) → requirement_level` (depends on the full composite key)

**2NF Decomposition:**
- `jobs(job_id, ...)`
- `skills(skill_id, skill_name, category)`
- `job_skills(job_id, skill_id, requirement_level)` — retains only attributes dependent on the full key `(job_id, skill_id)`.

---

## 4. Third Normal Form (3NF) & Boyce–Codd Normal Form (BCNF)

**Rule (3NF):** Relation is in 2NF and contains **no transitive dependencies** of non-key attributes on candidate keys (`X → Y → Z` where `Y` is not a candidate key).  
**Rule (BCNF):** For every non-trivial functional dependency `X → Y`, `X` is a superkey.

### Transitive Dependencies Removed

1. **Company attributes inside Jobs/Applications:**
   - `application_id → job_id → company_id → {name, industry, headquarters_city, country, company_size, website_url}`
   - **Decomposed into:** `companies`, `jobs`, and `applications`.

2. **Status metadata inside Applications:**
   - `application_id → status_id → {status_name, stage_order, is_terminal, badge_color}`
   - **Decomposed into:** `statuses` lookup entity referenced by `applications.status_id` and `application_status_history`.

3. **Subtype-Specific Conditional Dependencies inside Interviews (EERM Specialization):**
   - In a single `interviews` table, attributes such as `coding_platform` and `technical_score` apply *only* when `interview_type = 'TECHNICAL'`, while `interviewer_role` and `culture_fit_rating` apply *only* when `interview_type = 'HR'`. Keeping them in one table creates sparse `NULL` columns and type-dependent semantics.
   - **Decomposed via EERM Disjoint Specialization (Supertype + Subtype tables):**
     - `interviews(interview_id, application_id, interview_type, round_number, scheduled_at, duration_minutes, interview_mode, outcome, feedback_notes)`
     - `interview_technical_details(interview_id [PK/FK], coding_platform, primary_topic, technical_score, system_design_included)`
     - `interview_hr_details(interview_id [PK/FK], interviewer_role, culture_fit_rating, salary_discussed, relocation_discussed)`
   - Disjointness is strictly enforced at the database layer via `BEFORE INSERT` triggers (`trg_tech_details_before_insert`, `trg_hr_details_before_insert`).

---

## 5. BCNF Verification Summary (All 10 Tables)

| Table | Candidate Keys | Non-Trivial Determinants | Normal Form |
|---|---|---|---|
| `companies` | `company_id`, `(name, headquarters_city)` | Both are superkeys | **BCNF** |
| `statuses` | `status_id`, `status_name`, `stage_order` | All are superkeys | **BCNF** |
| `jobs` | `job_id` | `job_id` (superkey) | **BCNF** |
| `skills` | `skill_id`, `skill_name` | Both are superkeys | **BCNF** |
| `job_skills` | `(job_id, skill_id)` | `(job_id, skill_id)` (superkey) | **BCNF** |
| `applications` | `application_id`, `(job_id, applied_date)` | Both are superkeys | **BCNF** |
| `application_status_history` | `history_id` | `history_id` (superkey) | **BCNF** |
| `interviews` | `interview_id` | `interview_id` (superkey) | **BCNF** |
| `interview_technical_details` | `interview_id` | `interview_id` (superkey) | **BCNF** |
| `interview_hr_details` | `interview_id` | `interview_id` (superkey) | **BCNF** |

---

## 6. Logical Entity-Relationship Overview (Reference for Draw.io EERM/RDM)

```mermaid
erDiagram
    COMPANIES ||--o{ JOBS : "offers (RESTRICT)"
    JOBS ||--o{ JOB_SKILLS : "requires (CASCADE)"
    SKILLS ||--o{ JOB_SKILLS : "tagged_in (RESTRICT)"
    JOBS ||--o{ APPLICATIONS : "receives (RESTRICT)"
    STATUSES ||--o{ APPLICATIONS : "current_state (RESTRICT)"
    APPLICATIONS ||--o{ APPLICATION_STATUS_HISTORY : "audits (CASCADE)"
    STATUSES ||--o{ APPLICATION_STATUS_HISTORY : "old/new_state (RESTRICT)"
    APPLICATIONS ||--o{ INTERVIEWS : "schedules (CASCADE)"
    INTERVIEWS ||--o| INTERVIEW_TECHNICAL_DETAILS : "is_a TECHNICAL (CASCADE)"
    INTERVIEWS ||--o| INTERVIEW_HR_DETAILS : "is_a HR (CASCADE)"
```
