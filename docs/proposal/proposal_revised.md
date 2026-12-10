<!-- TITLE PAGE -->
MASTER PROJECT 0

PROJECT PROPOSAL

CareerLog: Design and Implementation of a Database-Driven Job Application Tracking and Analytics System Using PHP and MySQL

| | |
|---|---|
| Submitted by | Bappi Mir Mominur Rahaman |
| Student ID | M25W0516 |
| Major | Web System Development |
| Course | Advanced Topics in Database Technology (e2) |
| Institution | The Kyoto College of Graduate Studies for Informatics (KCGI) |
| Date | December 2026 |
<!-- BODY -->

# Abstract

Job seekers commonly track their applications in spreadsheets, e-mails and personal notes. These unstructured methods cause duplicated data, inconsistent records, lost status history and very limited analysis. This project proposes CareerLog, a three-tier web application built with Core PHP (PDO) and MySQL 8.4 that stores, audits and analyses job application data in a normalised relational database. The project focuses on advanced database technology. It includes an Enhanced Entity Relationship Model (EERM) with supertype/subtype specialisation and a many-to-many associative entity, normalisation to Third Normal Form and Boyce–Codd Normal Form (3NF/BCNF), integrity enforcement through constraints, triggers, stored procedures and transactions, and analytical SQL using common table expressions (CTEs), window functions and views. In addition, a controlled experiment will measure how composite, covering and FULLTEXT indexes affect query execution plans, read latency, storage size and write cost on synthetic datasets of 1,000, 10,000 and 100,000 application records. The expected results are a working application, a fully documented database design and experimental evidence about the benefits and costs of indexing in MySQL InnoDB.

**Keywords:** relational database design, EERM, normalisation, MySQL 8.4, indexing, query optimisation, PHP PDO, job application tracking

# Table of Contents

<!-- TOC -->

# 1. Introduction

Managing job applications is an important but data-intensive task for university students, graduates and early-career professionals. Applicants often apply to dozens of companies at the same time and keep the related information across spreadsheets, e-mail threads, calendars and notes. As the number of applications grows, it becomes difficult to know the current status of each application, to prepare for upcoming interviews and to understand which strategies actually lead to offers.

This project proposes the development of **CareerLog**, a database-driven web application that provides a single, structured place to store, organise, retrieve and analyse job application information. Although CareerLog is a practical tool, its main academic purpose is to demonstrate advanced relational database techniques in a realistic domain: conceptual and logical modelling, formal normalisation, declarative and procedural integrity, analytical SQL and empirical performance evaluation.

The application will be developed in Core PHP without a framework, so that all database interaction is written explicitly through PHP Data Objects (PDO). This makes the relationship between the web layer and the database layer transparent and easy to evaluate.

# 2. Background and Related Work

## 2.1 Relational Model and Normalisation

The relational model introduced by Codd (1970) represents data as relations and separates the logical structure of data from its physical storage. Normalisation, described in standard texts such as Elmasri and Navathe (2016) and Silberschatz et al. (2020), uses functional dependencies to decompose relations so that insertion, update and deletion anomalies are removed. The Enhanced Entity Relationship Model extends the basic ER model with specialisation/generalisation, which allows entities with shared and type-specific attributes to be modelled without sparse, NULL-heavy tables.

## 2.2 Indexing and Query Optimisation

MySQL's InnoDB storage engine stores tables as clustered B+Tree indexes on the primary key and maintains secondary indexes as separate B+Trees (Oracle, 2024). InnoDB also creates indexes automatically for PRIMARY KEY, UNIQUE and FOREIGN KEY constraints. Additional secondary indexes can reduce the number of rows examined and avoid sorting operations, but they increase storage and the cost of every INSERT and UPDATE (Botros & Tinley, 2021). Because the optimiser chooses an access path based on table statistics, an index does not always help: on small tables a full table scan may be cheaper. Measuring this behaviour requires datasets that are large enough and an experiment with controlled conditions.

## 2.3 Existing Job Tracking Approaches

Many job seekers use general-purpose spreadsheets, and several commercial web services (for example, Huntr and Teal) offer job tracking boards. Spreadsheets are flexible but do not enforce data types, relationships or history. Commercial services focus on user experience, and their internal data models are not available for study. CareerLog differs by making the database design, its integrity rules and its performance characteristics the central, documented object of the project.

# 3. Problem Statement

Informal methods of tracking job applications have three main weaknesses:

1. **Data anomalies and weak integrity.** Company details, job information and status labels are repeated in many rows. Changing one value requires many edits, inconsistent spelling of statuses is common, and invalid values (for example, a deadline before the posting date) are not prevented.
2. **Loss of historical progression.** When a single "status" cell is overwritten, earlier recruitment stages are lost. It then becomes impossible to calculate conversion rates (Applied → Screening → Interview → Offer) or the time spent in each stage.
3. **Limited retrieval and analysis at scale.** Flat files do not support relational joins, multi-criteria filtering or indexing, so searching and reporting become slow and manual as the number of records increases.

A normalised relational database with a status audit trail, strict referential integrity and well-chosen indexes can address all three problems.

# 4. Aim and Objectives

## 4.1 Aim

To design, implement and empirically evaluate a three-tier, database-driven job application tracking and analytics system using Core PHP and MySQL 8.4, demonstrating the practical application of advanced relational database modelling, database programmability and query optimisation.

## 4.2 Objectives

1. **Conceptual and logical modelling:** Develop an EERM that includes supertype/subtype specialisation, a many-to-many associative entity and a temporal audit entity, and transform it into a Relational Database Model (RDM).
2. **Formal normalisation:** Normalise the schema from an unnormalised form through 1NF and 2NF to 3NF/BCNF, documenting functional dependencies and the anomalies removed at each step.
3. **Integrity and programmability:** Enforce consistency with primary keys, foreign keys with explicit ON DELETE rules, UNIQUE and CHECK constraints, triggers, stored procedures and ACID transactions.
4. **Secure three-tier web application:** Build a responsive Core PHP application with a Controller–Repository–View structure, PDO prepared statements, output escaping and CSRF protection.
5. **Advanced analytical SQL:** Implement reports using multi-table joins, subqueries, CTEs, window functions and views, visualised with Chart.js.
6. **Indexing evaluation:** Measure the effect of selected indexes on execution plans, median latency, storage and write cost at 1,000, 10,000 and 100,000 application records.
7. **Verification and documentation:** Validate the schema with automated positive and negative integrity tests and document the design, results, limitations and AI usage.

# 5. Research Questions

- **RQ1 (Modelling and integrity):** To what extent do EERM specialisation, 3NF/BCNF normalisation and declarative/procedural constraints prevent insertion, update and deletion anomalies in job application data, as verified by functional dependency analysis and automated constraint tests?
- **RQ2 (Analytical SQL):** How can CTEs, window functions, triggers and views support recruitment funnel tracking, trend analysis and skill-demand reporting without storing redundant, denormalised data?
- **RQ3 (Indexing performance and trade-offs):** How do composite, covering and FULLTEXT indexes change execution plans, median read latency, storage size and INSERT cost in MySQL 8.4 InnoDB as data volume grows from 1,000 to 100,000 application records?

# 6. Scope and Limitations

## 6.1 In Scope

- A local, single-user web application running in Laravel Herd with MySQL 8.4.
- Management of companies, jobs, skills, applications, status history and interviews.
- Search and filtering, a dashboard and analytical reports.
- Database integrity testing and an indexing performance experiment.

## 6.2 Out of Scope

- Multi-user accounts, authentication and role management.
- Mobile applications and public cloud deployment.
- Automated job scraping, e-mail or calendar integration.
- AI-based job recommendations.

## 6.3 Limitations

- Synthetic data will be used for testing and benchmarking to protect personal information; real-world data distributions may differ.
- Performance results will be measured on a single development machine and are not intended to represent a production server.
- The three-week timeline limits the depth of user-interface refinement and usability evaluation.

# 7. Proposed System

## 7.1 System Features

| Module | Description |
|---|---|
| Dashboard | Summary statistics, status distribution, upcoming interviews and funnel chart, powered by SQL views and Chart.js. |
| Company Management | Create, view, update and delete companies; deletion is blocked by ON DELETE RESTRICT when linked jobs exist. |
| Job and Skills Management | Job title, location, work mode, employment type, salary range (validated by CHECK), deadlines, posting links and many-to-many skill tags. |
| Application Tracking | Application date, source, priority, current status and notes; every status change is recorded automatically by a trigger and shown as a timeline. |
| Interview Management | Interview schedules, rounds and outcomes, with specialised details for technical interviews (platform, topic, score) and HR interviews (interviewer role, culture-fit rating). |
| Search and Filtering | Parameterised, paginated filtering by company, keyword, status, employment type and date range. |
| Analytics and Reporting | Conversion funnel, monthly trends with running totals, company ranking, time to first interview and in-demand skills. |

## 7.2 System Architecture

CareerLog follows a three-tier architecture:

- **Presentation layer** (public/, views/): HTML5, CSS3, Bootstrap 5, JavaScript and Chart.js. Views contain no SQL.
- **Application layer** (config/, src/): A front controller (public/index.php) routes requests to Controllers. Services handle validation and multi-step transactions, and Repositories contain all SQL executed through PDO.
- **Database layer** (database/, MySQL 8.4): InnoDB tables with constraints, triggers, stored procedures, views and indexes.

## 7.3 Security Measures

Although the system is a local single-user application, standard web security practices will be applied:

- **SQL injection:** All queries use PDO prepared statements with native parameter binding (PDO::ATTR_EMULATE_PREPARES set to false).
- **Cross-site scripting:** All output is escaped with htmlspecialchars() using ENT_QUOTES and UTF-8.
- **Cross-site request forgery:** Session-based CSRF tokens are validated on every state-changing POST request.
- **Credential protection:** Database credentials are stored in an untracked .env file; only .env.example is committed to Git.

# 8. Database Design

## 8.1 Tables and EERM Roles

The database careerlog_db consists of ten tables in 3NF/BCNF.

| Table | EERM Role | Purpose and Key Integrity Rules |
|---|---|---|
| companies | Strong entity | Company details; UNIQUE (name, headquarters_city). Referenced by jobs with ON DELETE RESTRICT. |
| jobs | Strong entity | Job positions linked to companies; CHECK (salary_min ≤ salary_max) and CHECK (deadline_date ≥ posted_date). |
| skills | Strong entity | Catalogue of skills; UNIQUE (skill_name). |
| job_skills | Associative entity (M:N) | Resolves jobs ↔ skills with composite primary key (job_id, skill_id); ON DELETE CASCADE from jobs. |
| statuses | Lookup entity | Applied, Screening, Technical Interview, HR Interview, Final Interview, Offer, Rejected, Withdrawn, with stage order and terminal flag. |
| applications | Strong entity | Application records; UNIQUE (job_id, applied_date); ON DELETE RESTRICT to jobs and statuses. |
| application_status_history | Weak / temporal audit entity | Old status, new status, timestamp and note for every transition; populated by triggers; ON DELETE CASCADE. |
| interviews | Supertype | Shared interview attributes with discriminator interview_type (TECHNICAL, HR, FINAL); ON DELETE CASCADE from applications. |
| interview_technical_details | Disjoint subtype | Coding platform, topic, technical score (0–100), system design flag; shares interview_id as PK/FK. |
| interview_hr_details | Disjoint subtype | Interviewer role, culture-fit rating (1–5), salary and relocation flags; shares interview_id as PK/FK. |

## 8.2 Integrity Rules

- **Referential actions:** ON DELETE RESTRICT protects parent data (companies, jobs, statuses, skills); ON DELETE CASCADE removes dependent data (status history, interviews, interview subtypes, job skills).
- **Domain rules:** CHECK constraints validate salary ranges, date order, URL format, interview duration, technical score and culture-fit rating.
- **Disjoint specialisation:** BEFORE INSERT triggers ensure that an interview can have only the subtype that matches its interview_type.
- **Status audit trail:** AFTER INSERT and AFTER UPDATE triggers on applications write every status change to application_status_history.
- **Atomic workflows:** Stored procedures (sp_submit_application, sp_schedule_interview) wrap multi-table operations in transactions with rollback on error.

## 8.3 Normalisation

The design will be derived formally from an unnormalised spreadsheet relation. Repeating groups (skills, status history and interview rounds) are removed in 1NF; partial dependencies on composite keys (for example, skill name depending only on skill_id) are removed in 2NF; and transitive dependencies (company attributes depending on company_id, status attributes depending on status_id) are removed in 3NF. Every determinant in the final schema is a candidate key, so all tables satisfy BCNF. The full derivation will be documented as a separate deliverable.

# 9. Technologies and Development Tools

## 9.1 Programming Languages and Technologies

| Technology | Application |
|---|---|
| PHP 8.3/8.4 (Core PHP) | Back-end logic organised into Controllers, Services and Repositories |
| PHP PDO | Database access with exceptions, prepared statements and transactions |
| MySQL 8.4 (InnoDB) | Tables, constraints, triggers, stored procedures, views, indexes and EXPLAIN ANALYZE |
| SQL | Schema definition, data manipulation, analytical queries and test scripts |
| HTML5, CSS3, Bootstrap 5 | Responsive user interface |
| JavaScript, Chart.js | Client-side validation, interactive filters and charts |

## 9.2 Software and Development Tools

| Software | Purpose |
|---|---|
| Visual Studio Code | Writing PHP, SQL, HTML, CSS, JavaScript and documentation |
| Laravel Herd | Local PHP and Nginx environment (the Laravel framework itself is not used) |
| MySQL Community Server 8.4 | Local relational database server |
| MySQL Workbench | Administration, SQL execution and visual execution plans |
| Draw.io | EERM, RDM and architecture diagrams |
| Git and GitHub | Version control with feature branches, conventional commit messages and milestone tags |

# 10. Methodology

1. **Phase 1 – Requirements and setup:** Confirm functional and database requirements, set up Git/GitHub, Laravel Herd and MySQL, and start the AI usage log.
2. **Phase 2 – Modelling and normalisation:** Create the EERM and RDM in Draw.io and document the normalisation from UNF to 3NF/BCNF.
3. **Phase 3 – Database implementation and integrity testing:** Run modular SQL scripts for tables, triggers, procedures and views; load reference data; execute positive and negative integrity tests.
4. **Phase 4 – Web application development:** Implement the PDO connection, router, security helpers and CRUD modules for companies, jobs, skills, applications and interviews, plus search and filtering.
5. **Phase 5 – Analytics:** Implement CTEs, window functions and views for the dashboard and analytics pages and visualise the results with Chart.js.
6. **Phase 6 – Performance evaluation:** Generate reproducible synthetic datasets and run the indexing experiment described in Section 11.
7. **Phase 7 – Evaluation and reporting:** Analyse results, complete the testing and performance reports, the final report and the presentation.

# 11. Database Performance Evaluation Plan

## 11.1 Datasets

Synthetic data will be generated by a PHP script with a fixed random seed, so that every dataset can be reproduced exactly.

| Dataset | Application Records | Purpose |
|---|---:|---|
| Small | 1,000 | Observe cases where the optimiser may prefer a full table scan because the table is small. |
| Medium | 10,000 | Observe the point at which selective indexes begin to outperform full scans. |
| Large | 100,000 | Measure clear differences in rows examined, sorting and latency, together with index storage and write cost. |

## 11.2 Experimental Conditions

Because InnoDB automatically indexes primary key, unique and foreign key columns, the experiment targets filter, sort, range and text-search columns that are not covered by those indexes.

- **Condition A – Baseline:** Only the indexes created by primary key, unique and foreign key constraints.
- **Condition B – Tuned:** Baseline plus selected indexes: an index on applications(applied_date), a composite index on applications(status_id, applied_date, job_id), a composite index on interviews(outcome, scheduled_at), composite indexes on application_status_history, and a FULLTEXT index on jobs(title, description).

## 11.3 Benchmark Queries

| ID | Workload | What is Measured |
|---|---|---|
| Q1 | Applications in a 90-day range ordered by date | Range scan versus full scan and filesort |
| Q2 | Filter by status and date range, ordered by date, LIMIT 50 | Effect of a composite index on filtering and sorting |
| Q3 | Monthly applications and offer rate by industry | Multi-table join and aggregation cost |
| Q4 | Conversion funnel and running totals from status history | CTE and window function performance |
| Q5 | Job keyword search: LIKE '%keyword%' versus MATCH … AGAINST | FULLTEXT index versus pattern matching |
| Q6 | Batch INSERT of 1,000 applications | Write overhead and index storage size |

## 11.4 Measurement Procedure

- Record hardware specification, exact MySQL version and innodb_buffer_pool_size.
- Run ANALYZE TABLE before each test block so that optimiser statistics are current.
- Execute each query 3 times as a warm-up and then 15 measured times.
- Report median execution time, minimum and maximum, and the EXPLAIN ANALYZE output (access type, rows examined, use of temporary tables and filesort).
- Measure data and index size from information_schema.TABLES for both conditions.

# 12. Testing Strategy

| Test Type | Method | Success Criterion |
|---|---|---|
| Database integrity tests | SQL test procedure with positive and negative cases (duplicates, invalid ranges, restricted deletes, subtype violations, cascades, trigger auditing) | All test cases pass |
| Functional tests | Test case matrix for every CRUD, search and report function | All test cases pass |
| Security tests | Manual checks with SQL injection strings, script injection and missing CSRF tokens | No injection or forged request succeeds |
| Analytical accuracy | Compare report results with manual calculations on a small known dataset | Results match exactly |
| Performance tests | Procedure in Section 11 | Results are reproducible and fully documented |

# 13. Risk Management

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Three-week schedule is too tight | Medium | High | Database and core CRUD are prioritised; UI polish is reduced if needed. |
| Index effects too small to measure | Medium | Medium | Use the 100,000-record dataset and report rows examined and execution plans, not only time. |
| Timing noise on a laptop | Medium | Medium | Warm-up runs, 15 repetitions, median values and a fixed environment. |
| Local environment problems (Herd or MySQL) | Low | Medium | Setup steps documented in README; SQL scripts can be re-run from scratch. |
| Loss of work | Low | High | Frequent commits pushed to GitHub with milestone tags. |

# 14. Project Schedule

| Week | Activities | Milestone |
|---|---|---|
| Week 1 (Days 1–7) | Proposal revision, environment and Git setup, EERM and RDM, normalisation document, schema, triggers, procedures, views and integrity tests | v0.1-proposal, v0.2-database |
| Week 2 (Days 8–14) | PDO connection, routing and security helpers, CRUD modules, search and filtering, dashboard and analytics with Chart.js | v0.3-webapp |
| Week 3 (Days 15–21) | Synthetic data generator, benchmark runs and analysis, testing and performance reports, final report, presentation and demonstration | v0.4-benchmarks, v1.0-final |

# 15. Expected Outcomes and Deliverables

## 15.1 Expected Outcomes

- A working web application that allows users to manage and analyse their job applications efficiently.
- A documented demonstration of EERM modelling, normalisation, integrity enforcement and analytical SQL.
- Experimental evidence on the benefits and costs of indexing strategies in MySQL InnoDB at different data volumes.

## 15.2 Deliverables

- Functional CareerLog web application (source code on GitHub)
- EERM, RDM and system architecture diagrams
- Normalisation documentation
- MySQL schema scripts (tables, triggers, procedures, views, indexes) and reference data
- Synthetic data generator and benchmark scripts
- Advanced SQL query collection
- Functional, security and database integrity test results
- Database performance evaluation report
- Final project report, presentation and demonstration
- AI usage log

# 16. Academic Integrity and AI Usage

The project will follow the academic integrity requirements of KCGI and the supervision guidelines of the course instructor. External documentation and publications will be referenced appropriately, and the final implementation, analysis and documentation will reflect the student's own understanding and contribution.

Generative AI was used during topic selection, naming and preliminary proposal preparation (ChatGPT), and for proposal review, project structuring and development assistance (Antigravity AI assistant). All AI assistance is recorded in an AI usage log in the project repository, reviewed and tested by the student, and disclosed during supervision meetings. Documents and materials belonging to other students will not be modified or removed without authorisation.

# 17. Conclusion

CareerLog offers a practical and manageable way to apply advanced database technologies to a real problem. By combining EERM modelling, formal normalisation, database programmability, analytical SQL and a controlled indexing experiment within a secure Core PHP application, the project aims to demonstrate both theoretical understanding and practical implementation skills. The scope has been designed for completion within three weeks, subject to supervisor approval.

# References

Botros, S., & Tinley, J. (2021). *High performance MySQL: Proven strategies for operating at scale* (4th ed.). O'Reilly Media.

Codd, E. F. (1970). A relational model of data for large shared data banks. *Communications of the ACM, 13*(6), 377–387. https://doi.org/10.1145/362384.362685

Elmasri, R., & Navathe, S. B. (2016). *Fundamentals of database systems* (7th ed.). Pearson.

Laravel. (n.d.). *Laravel Herd documentation*. https://herd.laravel.com/docs

Oracle. (2024). *MySQL 8.4 reference manual*. https://dev.mysql.com/doc/refman/8.4/en/

Oracle. (n.d.). *MySQL Workbench manual*. https://dev.mysql.com/doc/workbench/en/

Silberschatz, A., Korth, H. F., & Sudarshan, S. (2020). *Database system concepts* (7th ed.). McGraw-Hill Education.

The PHP Documentation Group. (n.d.). *PHP Data Objects*. https://www.php.net/manual/en/book.pdo.php

The PHP Documentation Group. (n.d.). *Prepared statements and stored procedures*. https://www.php.net/manual/en/pdo.prepared-statements.php
