# DEC/DECFP — Professional examination administration and assessment platform

A web-based examination management system designed to manage professional examinations in Senegal.

The application centralizes examination centers, examinations, sessions, candidates, competencies, assessments, scores, results, official documents, users, roles and audit operations.

## 🎯 Project Overview

DEC/DECFP provides a centralized platform for managing the different stages of a professional examination process:

* Examination center management
* Examination and session management
* Candidate registration and monitoring
* Candidate document management
* Competency and assessment management
* Score entry and validation
* Result calculation and management
* Official examination reports
* User and role management
* Audit and activity tracking
* Role-based dashboards
* PDF and Excel exports (PV in PDF via dompdf, candidates import/export via Laravel Excel)

The application is designed for organizations involved in the administration and supervision of professional examinations.

## 👥 User Roles

The system is designed around several levels of access:

| Role                       | Main responsibilities                                    |
| -------------------------- | -------------------------------------------------------- |
| **Super Administrator**    | Global system administration                             |
| **Ministry / DECFP**       | National examination management and supervision          |
| **Regional Administrator** | Regional supervision of examination centers              |
| **Center Administrator**   | Management of candidates, sessions and center activities |
| **Jury**                   | Candidate assessment and score management                |
| **Candidate**              | Access to personal examination information and results   |

Access to data and functionality is controlled according to user roles and permissions.

## 🚀 Main Features

### Examination Centers

* Create, update and manage examination centers
* Center identification and contact information
* Region and location management
* Active/inactive center status
* Examination and session association

### Examinations

* Examination creation and management
* Examination code, title and description
* Minimum score configuration
* Examination session management
* Initial and resit sessions
* Examination dates and configuration

### Competencies & Weighting

* Create and manage examination competencies
* Associate competencies with examinations
* Configure competency weighting
* Manage CCP assessment weighting

### Candidates

* Candidate registration
* Personal information management
* Examination and session assignment
* Candidate status management
* Candidate document management
* Candidate listing by examination center
* Import and export capabilities

### Scores

* Score entry by competency
* Candidate/session score management
* Score validation workflow
* Validation tracking
* Controlled access to score operations

### Results

* Candidate result management
* Total score calculation
* Decision management
* Mention management
* Competency score breakdown
* Result consultation
* Result export

### Official Documents

* Examination session documents
* Candidate documents
* Official examination reports
* PDF generation
* Document download
* PV management
* Signature management

### Dashboards & Statistics

Role-based dashboards provide access to information according to the user's responsibilities.

The system is designed to provide statistics such as:

* Number of candidates per session
* Examination session statistics
* Result distribution
* Mention distribution
* Examination center statistics

### Audit

The application includes an audit mechanism designed to track important administrative actions, including:

* Candidate creation and modification
* Examination modifications
* Session modifications
* Score operations
* User actions

Audit information can include:

* User
* Action
* Entity
* Changes
* IP address
* User agent
* Date and time

### Notifications

The architecture provides support for notification workflows such as:

* Result publication
* Score validation
* Candidate registration
* Administrative notifications

Email and external messaging integrations can be added according to deployment requirements.

## 🏗️ Architecture

The application follows a Laravel MVC architecture.

```text
┌─────────────────────────────────────┐
│             Web Browser             │
└──────────────────┬──────────────────┘
                   │
                   ▼
┌─────────────────────────────────────┐
│        Laravel Application          │
│                                     │
│  Routes                             │
│     ↓                               │
│  Controllers                        │
│     ↓                               │
│  Services / Business Logic          │
│     ↓                               │
│  Eloquent Models                    │
└──────────────────┬──────────────────┘
                   │
                   ▼
┌─────────────────────────────────────┐
│             Database                │
│                                     │
│ Centers                             │
│ Exams                               │
│ Exam Sessions                       │
│ Candidates                          │
│ Competencies                        │
│ Scores                              │
│ Results                             │
│ Documents                           │
│ Audit Logs                          │
└─────────────────────────────────────┘
```

## 🛠️ Technology Stack

### Backend

* PHP
* Laravel
* Laravel Eloquent ORM
* Laravel Authentication
* Spatie Laravel Permission

### Frontend

* Blade
* Bootstrap
* AdminLTE
* JavaScript
* DataTables
* Chart.js / ApexCharts where applicable

### Database

* MySQL
* PostgreSQL compatible architecture

### Document & Export

* PDF generation
* Excel export
* Laravel notifications

## 📁 Main Application Modules

```text
app/
├── Http/
│   ├── Controllers/
│   │   └── Admin/
│   └── Requests/
│
├── Models/
│
└── Services/

resources/
└── views/
    └── admin/
        ├── dashboard/
        ├── centers/
        ├── exams/
        ├── exam_sessions/
        ├── competencies/
        ├── ccp_weights/
        ├── candidates/
        ├── candidate_documents/
        ├── scores/
        ├── results/
        ├── pv/
        ├── audit/
        ├── notifications/
        ├── users/
        └── roles/
```

## 🔐 Security

* Every `/admin` route group is protected server-side by role (Spatie `role:` middleware, declared in `bootstrap/app.php`).
* Data is partitioned by centre: a centre administrator, secretary or jury only reaches its own centre; a regional administrator reaches the centres of its region; `super-admin` and `ministere` see everything (Gate `access-centre`, `User::accessibleCentreIds()`).
* Only `super-admin` manages users; only `ministere` (and `super-admin`) can unlock a validated score.
* Uploaded documents are type-checked (PDF, images, Word, Excel, 5 MB max.), stored on the private `local` disk and served through an authorised download route.
* Passwords: 12 characters minimum with upper/lower case and digits; no public self-registration; inactive accounts cannot log in; login is rate limited.
* Audit log: creations, updates and deletions of centres, exams, sessions, candidates, scores, results and users are recorded automatically (user, IP, user agent, old/new values) and visible in *Journal d'audit*.
* Examination data uses soft deletes; sessions, exams, centres and candidates with scores cannot be deleted.

## 🧮 Result calculation rules

Defined in `app/Services/ResultService.php` and configurable in `config/decfp.php` (to be validated by the DECFP):

* scores and averages are out of 20; the pass mark is the exam's `min_score` (default 10/20);
* a competency's weight is its CCP weighting when one is set for the exam, otherwise its coefficient;
* when a competency is scored in two sessions (normal + resit / 2nd round), the best score is kept (`DECFP_SECOND_SESSION_RULE=replace` keeps the second session's score instead);
* an absent candidate gets 0 for that test; a missing score makes the result `INCOMPLET`;
* `ADMIS` when the general average reaches the pass mark, otherwise `AJOURNÉ`; `ADMISSIBLE` when the 1st-round average reaches it; a mention is given to successful candidates only;
* results can only be saved once every score of the session(s) has been validated by the jury.

## 💻 Installation

```bash
git clone https://github.com/malado04/decfp.git
cd decfp
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed   # roles, sample centres and demo accounts (not in production)
php artisan serve
```

`db:seed` prints the demo accounts' password (or uses `SEED_DEFAULT_PASSWORD` from `.env`). In production it only creates roles and permissions: create the first super-admin with `php artisan tinker`.

## 🧪 Testing

```bash
php artisan test
```

The suite (SQLite in memory) covers authentication, role-based access and centre partitioning, score entry and validation, result calculation rules, PV/PDF/Excel generation, document uploads and code generation. It runs on every pull request through GitHub Actions (`.github/workflows/tests.yml`).

## 📊 Project Status

The project is under active development.

Core modules include:

* Examination centers
* Users and roles
* Examinations
* Examination sessions
* Candidates
* Competencies
* Scores
* Results
* Documents
* Audit

Additional workflows such as advanced statistics, PDF generation, Excel exports, notifications and complete automated testing are being progressively integrated and validated.

## 🎓 Business Domain

**DEC/DECFP — Professional Examination Management**

The project focuses on digitizing examination administration workflows and providing a centralized platform for managing examination operations, candidates, assessments and results.

## 👨‍💻 Author

**Amadou Malado Ndiaye**
WhatApp +221 77 560 42 72 / +221 76 618 15 75

Software Engineer | Full Stack Developer | Software Architecture

**Technologies:** Java • Spring Boot • Laravel • PHP • Angular • TypeScript • PostgreSQL • MySQL • Docker • Linux

GitHub: https://github.com/malado04

---

⭐ If you find this project useful, feel free to explore the repository and its implementation.
