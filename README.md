# CareerLog

**Design and Implementation of a Database-Driven Job Application Tracking and Analytics System Using PHP and MySQL**

- **Author:** Bappi Mir Mominur Rahaman (Student ID: M25W0516)
- **Major:** Web System Development
- **Course:** Advanced Topics in Database Technology (e2) — Master Project 0
- **Institution:** The Kyoto College of Graduate Studies for Informatics (KCGI)

---

## Project Overview

CareerLog is a three-tier, database-driven web application built with **Core PHP (PDO)** and **MySQL 8.4** (served locally via **Laravel Herd**). It demonstrates graduate-level relational database engineering—including an Enhanced Entity Relationship Model (EERM) with supertype/subtype specialization, M:N associative modeling, temporal status auditing via triggers, 3NF/BCNF normalization, advanced SQL analytics (CTEs, window functions, views), and controlled indexing performance benchmarks across synthetic datasets of 1,000, 10,000, and 100,000 records.

---

## Repository Structure

```text
CareerLog/
├── public/               # Laravel Herd web root (front controller & static assets)
├── config/               # Application & PDO database configuration
├── src/                  # Core PHP three-tier layers (Controllers, Repositories, Services, Helpers)
├── views/                # Presentation templates (Bootstrap 5 + Chart.js)
├── database/
│   ├── schema/           # 01_create_tables.sql, 02_triggers_procedures.sql, 03_views.sql, 04_indexes.sql
│   ├── seeds/            # Reference lookup seeds & reproducible synthetic data generator
│   └── queries/          # Advanced analytical SQL queries & integrity test suite
├── benchmarks/           # Automated EXPLAIN ANALYZE benchmark scripts & recorded results
└── docs/                 # Revised proposal, Draw.io diagrams, normalization proof, reports & AI log
```

---

## Local Setup Prerequisites

- **PHP 8.3 / 8.4** via [Laravel Herd](https://herd.laravel.com/)
- **MySQL 8.4 Community Server** & **MySQL Workbench**
- **Git**

### Quick Start

1. **Configure Environment**
   ```zsh
   cp .env.example .env
   # Edit .env with your local MySQL credentials
   ```
2. **Link Site in Laravel Herd**
   ```zsh
   herd link careerlog
   # Accessible at http://careerlog.test
   ```
3. **Initialize Database**
   ```zsh
   mysql -u root -p < database/schema/01_create_tables.sql
   mysql -u root -p careerlog_db < database/schema/02_triggers_procedures.sql
   mysql -u root -p careerlog_db < database/schema/03_views.sql
   mysql -u root -p careerlog_db < database/seeds/seed_reference_data.sql
   ```
   *(Apply `database/schema/04_indexes.sql` after recording baseline benchmark metrics, or immediately for normal application use.)*

---

## Documentation

- [Revised Project Proposal](docs/proposal/proposal_revised.md)
- [Normalization Proof (1NF → 2NF → 3NF/BCNF)](docs/normalization.md)
- [AI Usage & Academic Integrity Log](docs/ai-usage-log.md)
