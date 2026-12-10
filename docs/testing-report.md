# CareerLog — Functional, Integrity & Security Testing Report

**Student:** Bappi Mir Mominur Rahaman (M25W0516)  
**Database:** `careerlog_db` (MySQL 8.4 / InnoDB)

---

## 1. Automated Database Integrity Test Matrix (`database/queries/integrity_tests.sql`)

Execute via:
```zsh
mysql -u root -p careerlog_db < database/queries/integrity_tests.sql
```

| Test ID | Constraint / Rule Tested | Expected Behavior | Status |
|---|---|---|---|
| T01 | `UNIQUE(name, headquarters_city)` on `companies` | REJECT duplicate company | Pending local run |
| T02 | `CHECK(salary_min <= salary_max)` on `jobs` | REJECT inverted salary range | Pending local run |
| T03 | `CHECK(deadline_date >= posted_date)` on `jobs` | REJECT impossible deadline | Pending local run |
| T04 | `sp_submit_application` + `trg_applications_after_insert` | ACCEPT + 1 audit row | Pending local run |
| T05 | `trg_applications_after_update` on status change | ACCEPT + 2 audit rows | Pending local run |
| T06 | `FK ON DELETE RESTRICT` (`companies → jobs`) | REJECT parent delete | Pending local run |
| T07 | `trg_hr_details_before_insert` (EERM disjoint check) | REJECT (`SQLSTATE 45000`) | Pending local run |
| T08 | `CHECK(technical_score BETWEEN 0 AND 100)` | REJECT score = 125 | Pending local run |
| T09 | `sp_schedule_interview` (HR subtype atomic insert) | ACCEPT + subtype row | Pending local run |
| T10 | `trg_interviews_before_update` (type change guard) | REJECT (`SQLSTATE 45000`) | Pending local run |
| T11 | `ON DELETE CASCADE` (`applications → history & interviews`) | 0 orphan rows remain | Pending local run |

---

## 2. Functional & Security Test Checklist

| Area | Verification Scenario | Expected Outcome | Status |
|---|---|---|---|
| CRUD: Companies | Create, edit, filter, and attempt deleting a company with linked jobs | Friendly `ON DELETE RESTRICT` flash alert shown | Pending |
| CRUD: Jobs & Skills | Create job with multiple M:N skill checkboxes and edit tags | `job_skills` synced atomically inside PDO transaction | Pending |
| CRUD: Applications | Submit via `sp_submit_application`, transition status twice | Status timeline displays all transitions with timestamps | Pending |
| CRUD: Interviews | Schedule `TECHNICAL` and `HR` interviews | Dynamic subtype fields saved to matching subtype table | Pending |
| Security: SQLi | Enter `' OR '1'='1` in application/job search box | Treated strictly as literal string via PDO native prepare | Pending |
| Security: XSS | Enter `<script>alert(1)</script>` in company notes | Escaped harmlessly via `e()` (`htmlspecialchars`) | Pending |
| Security: CSRF | Submit POST request with modified `_csrf_token` | Rejected by Front Controller with danger flash alert | Pending |
