# MINTORA

**AI Projects and Services Freelancing Platform**<br>
**PUSL2019 – Information Management and Retrieval Group Project**<br>
**NSBM Green University | University of Plymouth**

## Project Overview

MINTORA is a PHP and MySQL marketplace that connects clients seeking AI-related project work with freelancers who offer relevant skills and services. The platform organizes opportunities across six AI domains:

- Machine Learning
- Deep Learning
- Natural Language Processing
- Computer Vision
- Generative AI
- Data Analytics

The application has four role-specific portals:

| Portal | Pages | Main capabilities |
| --- | --- | --- |
| Freelancer | `dashboard.php`, `browse_projects.php`, `my_proposals.php` | Maintain an AI skills profile, browse and filter open projects, submit proposals, and track proposal and assignment status. |
| Client | `dashboard.php`, `post_project.php`, `manage_proposals.php` | Post projects with required skills, review and accept proposals, record payments, and review freelancers. |
| Admin | `dashboard.php`, `manage_users.php`, `disputes.php` | Review platform activity, filter and activate or suspend accounts, and resolve disputes. |
| Manager | `dashboard.php`, `reports.php` | Review marketplace and revenue analytics, skill demand, freelancer performance, and printable monthly reports. |

Sign-in and registration are available through `auth/login.php` and `auth/register.php`; `auth/logout.php` ends the current session. The public homepage is `index.php`.

## Database Architecture

The schema in `sql/01_schema.sql` defines **15 tables**. User identity and role-specific profiles are stored in `USER`, `FREELANCER`, `CLIENT`, `ADMIN_STAFF`, and `MANAGER`. The remaining tables model AI skills and freelancer skill associations, services, projects and project requirements, proposals and assignments, payments, reviews, and disputes.

The exact table names are:

`USER`, `FREELANCER`, `CLIENT`, `ADMIN_STAFF`, `MANAGER`, `AI_SKILL`, `FREELANCER_SKILL`, `AI_SERVICE`, `PROJECT`, `PROJECT_REQUIREMENT`, `PROPOSAL`, `PROJECT_ASSIGNMENT`, `PAYMENT`, `REVIEW`, `DISPUTE`.

`sql/03_programmability.sql` installs the following database objects:

| Object type | Names |
| --- | --- |
| Views (3) | `vw_platform_revenue`, `vw_top_freelancers`, `vw_category_demand` |
| Stored procedures (3) | `sp_accept_proposal_and_assign_project`, `sp_resolve_dispute_case`, `sp_monthly_revenue_report` |
| Triggers (2) | `trg_calculate_payment_fee`, `trg_update_freelancer_rating` |
| Stored functions (2) | `fn_get_freelancer_completed_count`, `fn_calculate_net_earnings` |

The procedures manage proposal acceptance and project assignment, dispute resolution, and monthly revenue reporting. The triggers calculate the platform fee and freelancer net payment, and keep freelancer ratings current when a review is added.

## Requirements

- Windows with [XAMPP](https://www.apachefriends.org/) installed
- MySQL 8.0 or later and MySQL Workbench (the views use window functions)
- A web browser

## Setup: XAMPP and MySQL Workbench

1. **Place the project in XAMPP's web root.** Copy or clone this repository to `C:\xampp\htdocs\mintora`.
2. **Start local services.** Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. **Connect from MySQL Workbench.** Create or open a local connection to `127.0.0.1:3306`. The default XAMPP MySQL account is `root` with a blank password unless you have configured a password.
4. **Create the schema.** In Workbench, open `sql/01_schema.sql`, select the local connection, and execute the full script. This script drops and recreates `mintora_db`; do not run it against a database whose contents you need to keep.
5. **Load the sample records.** Open and execute `sql/02_seed_data.sql` using the same connection. It populates the schema with demonstration users and marketplace records.
6. **Install the database objects.** Open and execute `sql/03_programmability.sql`. This creates the views, stored procedures, functions, and triggers used by the application.
7. **Configure the PHP connection if needed.** The default in `config/db.php` is host `127.0.0.1`, port `3306`, database `mintora_db`, user `root`, and a blank password. For local credentials that should not be committed, create `config/db.local.php` with:

   ```php
   <?php
   $host = '127.0.0.1';
   $port = '3306';
   $database = 'mintora_db';
   $username = 'root';
   $password = 'your-local-mysql-password';
   ```

   `config/db.php` loads this file when it exists. `config/db.local.php` is gitignored and should remain local.
8. **Open MINTORA.** Visit [http://localhost/mintora/](http://localhost/mintora/) in your browser.

## Demo & Test Accounts

The following addresses are seeded in `sql/02_seed_data.sql`, one per role. For local testing, the SQL below activates these accounts and sets their password to **`Test1234!`**.

| Role | Seeded email | Local demo password |
| --- | --- | --- |
| Freelancer | `kasun.perera@example.lk` | `Test1234!` |
| Client | `anuradha.weerasinghe@example.lk` | `Test1234!` |
| Admin | `ishan.madushanka@mintora.lk` | `Test1234!` |
| Manager | `chamath.ranasinghe@mintora.lk` | `Test1234!` |

After running the seed script, execute this locally in MySQL Workbench:

```sql
USE mintora_db;

UPDATE `USER`
SET `Password_Hash` = '$2y$10$YkS3CKRpKdpTiJNs2Ahd.OKK/Y0LNYH0C6q6Ovj02K0.OXTUKDTPm',
    `Account_Status` = 'Active'
WHERE `Email` IN (
    'kasun.perera@example.lk',
    'anuradha.weerasinghe@example.lk',
    'ishan.madushanka@mintora.lk',
    'chamath.ranasinghe@mintora.lk'
);
```

This hash is for the local demo password above. Use these seeded accounts only for local project testing.

## Team & Module Ownership

| Team member | Role / module ownership |
| --- | --- |
| Hirun Vimukthi | Group Leader |
| Senesh | Freelancer |
| Ishika | Client |
| Shehan | Admin |
| Kasuni | Manager |

## Demo Walkthrough Video

**Video link:** _To be added._

## Committed Repository Files

The tree below lists the committed project files only. `config/db.local.php` is intentionally excluded because it is a gitignored local override.

```text
.
├── .github
│   └── CODEOWNERS
├── .gitignore
├── README.md
├── admin
│   ├── .gitkeep
│   ├── dashboard.php
│   ├── disputes.php
│   └── manage_users.php
├── assets
│   └── css
│       └── style.css
├── auth
│   ├── login.php
│   ├── logout.php
│   └── register.php
├── client
│   ├── .gitkeep
│   ├── dashboard.php
│   ├── manage_proposals.php
│   └── post_project.php
├── config
│   └── db.php
├── freelancer
│   ├── .gitkeep
│   ├── browse_projects.php
│   ├── dashboard.php
│   └── my_proposals.php
├── includes
│   ├── footer.php
│   └── header.php
├── index.php
├── manager
│   ├── .gitkeep
│   ├── dashboard.php
│   └── reports.php
└── sql
    ├── 01_schema.sql
    ├── 02_seed_data.sql
    └── 03_programmability.sql
```
