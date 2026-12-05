# MINTORA — AI Projects and Services Freelancing Platform

**MINTORA** (*PUSL2019 IMR Group Project*) is a specialized web marketplace and relational database platform connecting individual and enterprise clients with vetted artificial intelligence professionals. Built with **Core PHP (PDO)**, **MySQL/MariaDB (InnoDB)**, and **Bootstrap 5**, the platform models the complete AI freelancing lifecycle—from multi-role onboarding, skill cataloging, and project posting to competitive bidding, transactional contract assignment, automated fee splitting, rating recalculation, and administrative dispute resolution.

---

## Table of Contents

- [Platform Concept & Full Idea](#platform-concept--full-idea)
  - [Six Core AI Domains](#six-core-ai-domains)
  - [User Roles & Responsibilities](#user-roles--responsibilities)
  - [End-to-End Platform Lifecycle](#end-to-end-platform-lifecycle)
- [Technology Stack & Security Architecture](#technology-stack--security-architecture)
- [Project Structure & Implementation Status](#project-structure--implementation-status)
- [Database Architecture (`mintora_db`)](#database-architecture-mintora_db)
  - [Design Principles & Constraints](#design-principles--constraints)
  - [Entity-Relationship Diagram](#entity-relationship-diagram)
  - [Complete 15-Table Reference](#complete-15-table-reference)
  - [Database Programmability (Triggers, UDFs & Stored Procedures)](#database-programmability-triggers-udfs--stored-procedures)
- [Run Instructions (Local Setup with XAMPP)](#run-instructions-local-setup-with-xampp)
- [Seeded Demo Accounts](#seeded-demo-accounts)
- [Team Workflow & Repository Governance](#team-workflow--repository-governance)

---

## Platform Concept & Full Idea

General freelancing marketplaces treat AI work as generic software gigs. **MINTORA** focuses exclusively on artificial intelligence delivery—matching **Clients** across industries (such as FinTech, Healthcare, EdTech, E-Commerce, Logistics, AgriTech, and Data Analytics) with **Freelancers** offering pre-packaged **AI Services** or bidding on custom **AI Projects** with explicit skill and proficiency requirements.

### Six Core AI Domains

Every skill (`AI_SKILL`) and service catalog entry (`AI_SERVICE`) is organized under six core AI domains featured on the platform landing page (`index.php`):

1. **Machine Learning** — Supervised/unsupervised modeling, forecasting, feature engineering, and MLOps.
2. **Deep Learning** — Neural architectures, transformers, and multimodal recommendation engines.
3. **Natural Language Processing** — Bilingual/multilingual chatbots, sentiment analysis, and document intelligence.
4. **Computer Vision** — Medical imaging triage, defect inspection, OCR, and video analytics.
5. **Generative AI** — Enterprise RAG assistants, prompt pipelines, and AI content workflows.
6. **Data Analytics** — Executive KPI dashboards, statistical modeling, and explainable clinical/business reporting.

### User Roles & Responsibilities

MINTORA implements a four-role ecosystem managed through a centralized `USER` supertype and role-specific navigation links configured in `includes/header.php`:

| Role | Primary Responsibilities | Wired Navigation Routes (`includes/header.php`) |
| :--- | :--- | :--- |
| **Freelancer** | Maintains bio, hourly rate, experience, portfolio URL, and rated AI skills (`FREELANCER_SKILL`); publishes fixed-scope `AI_SERVICE` listings; browses open projects and submits competitive `PROPOSAL` bids. | `/mintora/freelancer/dashboard.php`<br>`/mintora/freelancer/browse_projects.php`<br>`/mintora/freelancer/my_proposals.php` |
| **Client** | Registers as an `Individual` or `Organization`; posts `PROJECT` briefs with budget, deadline, and mandatory/optional `PROJECT_REQUIREMENT` skills; reviews bids and accepts a winning proposal to initiate work; pays and submits reviews or raises disputes. | `/mintora/client/dashboard.php`<br>`/mintora/client/post_project.php`<br>`/mintora/client/manage_proposals.php` |
| **Admin** | Operates platform governance under `Standard` or `SuperAdmin` access levels across departments (Platform Operations, Trust & Safety, Dispute Resolution, User Verification, Compliance); moderates accounts and resolves `DISPUTE` cases. | `/mintora/admin/dashboard.php`<br>`/mintora/admin/manage_users.php`<br>`/mintora/admin/disputes.php` |
| **Manager** | Oversees business divisions (Revenue & Finance, AI Marketplace Growth, Enterprise Accounts, Quality Assurance, Product Analytics) and monitors financial, marketplace, and KPI reports. | `/mintora/manager/dashboard.php`<br>`/mintora/manager/reports.php` |

### End-to-End Platform Lifecycle

```mermaid
flowchart LR
    U["User Registration (USER + Role Subtype)"] --> P["Client Posts Project & Required Skills"]
    P --> B["Freelancers Submit Proposals (PROPOSAL)"]
    B --> A["Client Accepts Bid (sp_accept_proposal_and_assign_project)"]
    A --> W["Active Contract (PROJECT_ASSIGNMENT)"]
    W --> PAY["Client Payment (trg_calculate_payment_fee: 10% Fee / 90% Net)"]
    W --> REV["Review Submitted (trg_update_freelancer_rating)"]
    W --> DIS["Issue Raised (DISPUTE)"]
    DIS --> RES["Admin Resolves Case (sp_resolve_dispute_case)"]
```

1. **Onboarding**: Users register in `auth/register.php`, atomically creating a `USER` row and its matching subtype row (`FREELANCER`, `CLIENT`, `ADMIN_STAFF`, or `MANAGER`).
2. **Project & Bidding**: Clients post `PROJECT` records (`Open`) paired with `PROJECT_REQUIREMENT` entries. Freelancers submit at most one `PROPOSAL` per project.
3. **Atomic Assignment**: Accepting a proposal via `sp_accept_proposal_and_assign_project` marks the winning proposal `Accepted`, rejects competing `Pending` proposals on that project, transitions the project to `In Progress`, and creates the `PROJECT_ASSIGNMENT` contract.
4. **Payment & Rating Automation**: Inserting a `PAYMENT` triggers `trg_calculate_payment_fee` to compute the 10% `Platform_Fee` and 90% `Net_Freelancer_Amount`. Inserting a `REVIEW` triggers `trg_update_freelancer_rating` to update `FREELANCER.Avg_Rating`.
5. **Dispute Resolution**: Either party can raise a `DISPUTE` linked to an assignment; an admin resolves `Open` or `Under Review` cases transactionally via `sp_resolve_dispute_case`.

---

## Technology Stack & Security Architecture

| Layer | Technology / Details |
| :--- | :--- |
| **Backend** | Core PHP 8.x (XAMPP) with PDO (`PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`) |
| **Database** | MySQL / MariaDB (`InnoDB` storage engine, `utf8mb4` / `utf8mb4_unicode_ci`) |
| **Frontend** | HTML5, Bootstrap `5.3.3` (via jsDelivr CDN), custom gradient styles, vanilla JavaScript for role-specific form toggling |
| **Authentication & Sessions** | PHP sessions with `session_regenerate_id(true)` on login, `password_hash(..., PASSWORD_DEFAULT)` / `password_verify()` (bcrypt), and full session/cookie destruction on logout |
| **Data & App Security** | Prepared PDO statements (`:named` placeholders), atomic `beginTransaction()` / `commit()` / `rollBack()` on multi-table registration, `Account_Status = 'Active'` check on login, `htmlspecialchars()` output escaping, and sanitized PDO exception handling in `config/db.php` |

---

## Project Structure & Implementation Status

```text
MINTORA-PUSL2019-IMR/
├── .github/
│   └── CODEOWNERS                 # Protects baseplate files (requires @HirunVimukthi review)
├── admin/
│   └── .gitkeep                   # Admin module UI placeholder
├── auth/
│   ├── login.php                  # Email/password login, status verification, session setup
│   ├── logout.php                 # Session & cookie cleanup + flash redirect
│   └── register.php               # Transactional USER + role subtype registration
├── client/
│   └── .gitkeep                   # Client module UI placeholder
├── config/
│   └── db.php                     # Shared PDO connection ($pdo) to mintora_db
├── freelancer/
│   └── .gitkeep                   # Freelancer module UI placeholder
├── includes/
│   ├── footer.php                 # Shared Bootstrap 5.3.3 JS bundle & footer
│   └── header.php                 # Shared navbar, dynamic role menu & flash alerts
├── manager/
│   └── .gitkeep                   # Manager module UI placeholder
├── sql/
│   ├── 01_schema.sql              # 15-table 3NF DDL (drops/recreates mintora_db)
│   ├── 02_seed_data.sql           # Complete Wave 1 dataset across all 15 tables
│   └── 03_programmability.sql     # 2 Triggers, 2 UDFs, 2 Stored Procedures
├── index.php                      # Landing page, 6 AI domains, DB connection status badge
└── README.md                      # Project documentation
```

### Current Implementation Status

| Component | Status | Notes |
| :--- | :--- | :--- |
| **Baseplate & Auth (`index.php`, `config/`, `includes/`, `auth/`)** | Implemented | Shared PDO config, Bootstrap layout, role-aware navigation, registration, login, and logout. |
| **Database Schema (`sql/01_schema.sql`)** | Implemented | All 15 normalized tables, foreign keys, `UNIQUE` rules, and `CHECK` constraints. |
| **Seed Data (`sql/02_seed_data.sql`)** | Implemented | 44 users across 4 roles plus realistic sample records across all 15 tables. |
| **Triggers, UDFs & Core SPs (`sql/03_programmability.sql`)** | Implemented | `trg_calculate_payment_fee`, `trg_update_freelancer_rating`, `fn_get_freelancer_completed_count`, `fn_calculate_net_earnings`, `sp_accept_proposal_and_assign_project`, `sp_resolve_dispute_case`. |
| **Role Module UIs (`freelancer/`, `client/`, `admin/`, `manager/`)** | Scaffolded (`.gitkeep`) | Navigation routes are pre-wired in `includes/header.php`; module pages are developed on feature branches. |
| **Analytics Views & Revenue SP (Member 5)** | Planned | Noted in `sql/03_programmability.sql` (`3` analytical views & Revenue Report stored procedure). |

---

## Database Architecture (`mintora_db`)

### Design Principles & Constraints

- **Third Normal Form (3NF)**: Eliminates transitive and partial dependencies by isolating user credentials from role-specific attributes, normalizing AI skills into a dedicated catalog, and storing many-to-many links in associative tables.
- **Supertype / Subtype Specialization**: `USER` (`User_ID`) acts as the supertype. `FREELANCER`, `CLIENT`, `ADMIN_STAFF`, and `MANAGER` each use their primary key (`Freelancer_ID`, `Client_ID`, `Admin_ID`, `Manager_ID`) as a foreign key to `USER.User_ID` with `ON DELETE CASCADE ON UPDATE CASCADE` (`1:0..1`).
- **Associative (Junction) Tables**:
  - `FREELANCER_SKILL` (`PK: Freelancer_ID, Skill_ID`) models freelancer skills with `Proficiency_Level` and `Years_Used`.
  - `PROJECT_REQUIREMENT` (`PK: Project_ID, Skill_ID`) models project skill requirements with `Required_Level` and `Is_Mandatory`.
- **Business Uniqueness Rules**:
  - `USER.Email` (`uq_user_email`) and `AI_SKILL.Skill_Name` (`uq_skill_name`) prevent duplicate accounts and skills.
  - `PROPOSAL(Project_ID, Freelancer_ID)` (`uq_project_freelancer`) restricts each freelancer to one proposal per project.
  - `PROJECT_ASSIGNMENT.Project_ID` (`uq_assignment_project`) and `PROJECT_ASSIGNMENT.Proposal_ID` (`uq_assignment_proposal`) enforce a strict 1-to-1 assignment per project and accepted proposal.
  - `REVIEW(Assignment_ID, Reviewer_ID)` (`uq_assignment_reviewer`) prevents duplicate reviews by the same user on an assignment.
- **Data Integrity & Referential Actions**:
  - `CHECK` constraints enforce non-negative monetary amounts (`Hourly_Rate`, `Base_Price`, `Budget_Amount`, `Bid_Amount`, `Agreed_Amount`, `Amount_Paid`, `Platform_Fee`, `Net_Freelancer_Amount`), `Avg_Rating BETWEEN 0.00 AND 5.00`, `REVIEW.Rating BETWEEN 1 AND 5`, and binary flags `IN (0, 1)`.
  - `ON DELETE RESTRICT` protects referenced catalog skills, accepted proposals, assigned freelancers, reviewers/reviewees, and dispute raisers from accidental deletion, while `DISPUTE.Resolved_By_Admin_ID` uses `ON DELETE SET NULL` to preserve dispute history.

### Entity-Relationship Diagram

```mermaid
erDiagram
    USER ||--o| FREELANCER : "specializes as"
    USER ||--o| CLIENT : "specializes as"
    USER ||--o| ADMIN_STAFF : "specializes as"
    USER ||--o| MANAGER : "specializes as"

    FREELANCER ||--o{ FREELANCER_SKILL : "possesses"
    AI_SKILL ||--o{ FREELANCER_SKILL : "assigned to"
    FREELANCER ||--o{ AI_SERVICE : "offers"
    AI_SKILL ||--o{ AI_SERVICE : "categorizes"

    CLIENT ||--o{ PROJECT : "posts"
    PROJECT ||--o{ PROJECT_REQUIREMENT : "requires"
    AI_SKILL ||--o{ PROJECT_REQUIREMENT : "needed by"

    PROJECT ||--o{ PROPOSAL : "receives"
    FREELANCER ||--o{ PROPOSAL : "submits"

    PROJECT ||--o| PROJECT_ASSIGNMENT : "assigned via"
    PROPOSAL ||--o| PROJECT_ASSIGNMENT : "converted to"
    FREELANCER ||--o{ PROJECT_ASSIGNMENT : "executes"

    PROJECT_ASSIGNMENT ||--o{ PAYMENT : "settled by"
    PROJECT_ASSIGNMENT ||--o{ REVIEW : "evaluated in"
    USER ||--o{ REVIEW : "writes (Reviewer)"
    USER ||--o{ REVIEW : "receives (Reviewee)"

    PROJECT_ASSIGNMENT ||--o{ DISPUTE : "subject of"
    USER ||--o{ DISPUTE : "raises"
    ADMIN_STAFF ||--o{ DISPUTE : "resolves"

    USER {
        int User_ID PK
        varchar Full_Name
        varchar Email UK
        enum User_Role
        enum Account_Status
    }
    FREELANCER {
        int Freelancer_ID PK,FK
        decimal Hourly_Rate
        int Experience_Years
        decimal Avg_Rating
    }
    CLIENT {
        int Client_ID PK,FK
        enum Client_Type
        varchar Company_Name
        varchar Industry
        varchar Country
    }
    ADMIN_STAFF {
        int Admin_ID PK,FK
        varchar Department
        enum Access_Level
    }
    MANAGER {
        int Manager_ID PK,FK
        varchar Division
        text Report_Scope
    }
    AI_SKILL {
        int Skill_ID PK
        varchar Skill_Name UK
        enum AI_Category
    }
    FREELANCER_SKILL {
        int Freelancer_ID PK,FK
        int Skill_ID PK,FK
        enum Proficiency_Level
        int Years_Used
    }
    AI_SERVICE {
        int Service_ID PK
        int Freelancer_ID FK
        int Skill_ID FK
        varchar Service_Title
        decimal Base_Price
        int Delivery_Days
        tinyint Is_Active
    }
    PROJECT {
        int Project_ID PK
        int Client_ID FK
        varchar Project_Title
        decimal Budget_Amount
        date Deadline_Date
        enum Project_Status
    }
    PROJECT_REQUIREMENT {
        int Project_ID PK,FK
        int Skill_ID PK,FK
        enum Required_Level
        tinyint Is_Mandatory
    }
    PROPOSAL {
        int Proposal_ID PK
        int Project_ID FK
        int Freelancer_ID FK
        decimal Bid_Amount
        int Estimated_Days
        enum Proposal_Status
    }
    PROJECT_ASSIGNMENT {
        int Assignment_ID PK
        int Project_ID FK,UK
        int Proposal_ID FK,UK
        int Freelancer_ID FK
        decimal Agreed_Amount
        enum Assignment_Status
    }
    PAYMENT {
        int Payment_ID PK
        int Assignment_ID FK
        decimal Amount_Paid
        decimal Platform_Fee
        decimal Net_Freelancer_Amount
        enum Payment_Method
        enum Payment_Status
    }
    REVIEW {
        int Review_ID PK
        int Assignment_ID FK
        int Reviewer_ID FK
        int Reviewee_ID FK
        tinyint Rating
    }
    DISPUTE {
        int Dispute_ID PK
        int Assignment_ID FK
        int Raised_By_User_ID FK
        int Resolved_By_Admin_ID FK
        enum Dispute_Status
    }
```

### Complete 15-Table Reference

#### 1. Identity & Role Subtypes (5 Tables)

| Table | Primary Key | Foreign Keys | Key Columns / ENUMs & Constraints | Seed Rows |
| :--- | :--- | :--- | :--- | :---: |
| `USER` | `User_ID` | — | `Full_Name`, `Email` (`UNIQUE`), `Password_Hash`, `Phone`, `User_Role` (`Freelancer`, `Client`, `Admin`, `Manager`), `Account_Status` (`Active`, `Suspended`, `Pending`), `Created_At` | 44 |
| `FREELANCER` | `Freelancer_ID` | `Freelancer_ID → USER(User_ID)` | `Bio`, `Hourly_Rate` (`>= 0`), `Experience_Years`, `Portfolio_URL`, `Avg_Rating` (`0.00–5.00`) | 12 |
| `CLIENT` | `Client_ID` | `Client_ID → USER(User_ID)` | `Client_Type` (`Individual`, `Organization`), `Company_Name`, `Industry`, `Country` | 12 |
| `ADMIN_STAFF` | `Admin_ID` | `Admin_ID → USER(User_ID)` | `Department`, `Access_Level` (`Standard`, `SuperAdmin`) | 10 |
| `MANAGER` | `Manager_ID` | `Manager_ID → USER(User_ID)` | `Division`, `Report_Scope` | 10 |

#### 2. Skills & Services Catalog (3 Tables)

| Table | Primary Key | Foreign Keys | Key Columns / ENUMs & Constraints | Seed Rows |
| :--- | :--- | :--- | :--- | :---: |
| `AI_SKILL` | `Skill_ID` | — | `Skill_Name` (`UNIQUE`), `AI_Category` (6 domains), `Description` | 12 |
| `FREELANCER_SKILL` | `(Freelancer_ID, Skill_ID)` | `Freelancer_ID → FREELANCER`, `Skill_ID → AI_SKILL` | `Proficiency_Level` (`Beginner`, `Intermediate`, `Advanced`, `Expert`), `Years_Used` | 15 |
| `AI_SERVICE` | `Service_ID` | `Freelancer_ID → FREELANCER`, `Skill_ID → AI_SKILL` | `Service_Title`, `Description`, `Base_Price` (`>= 0`), `Delivery_Days`, `Is_Active` (`0` or `1`) | 12 |

#### 3. Project Bidding & Delivery (4 Tables)

| Table | Primary Key | Foreign Keys | Key Columns / ENUMs & Constraints | Seed Rows |
| :--- | :--- | :--- | :--- | :---: |
| `PROJECT` | `Project_ID` | `Client_ID → CLIENT(Client_ID)` | `Project_Title`, `Description`, `Budget_Amount` (`>= 0`), `Deadline_Date`, `Project_Status` (`Open`, `In Progress`, `Completed`, `Cancelled`), `Posted_At` | 12 |
| `PROJECT_REQUIREMENT` | `(Project_ID, Skill_ID)` | `Project_ID → PROJECT`, `Skill_ID → AI_SKILL` | `Required_Level` (`Beginner`–`Expert`), `Is_Mandatory` (`0` or `1`) | 15 |
| `PROPOSAL` | `Proposal_ID` | `Project_ID → PROJECT`, `Freelancer_ID → FREELANCER` | `UNIQUE(Project_ID, Freelancer_ID)`, `Bid_Amount` (`>= 0`), `Estimated_Days`, `Cover_Letter`, `Proposal_Status` (`Pending`, `Accepted`, `Rejected`, `Withdrawn`), `Submitted_At` | 15 |
| `PROJECT_ASSIGNMENT` | `Assignment_ID` | `Project_ID → PROJECT` (`UNIQUE`), `Proposal_ID → PROPOSAL` (`UNIQUE`), `Freelancer_ID → FREELANCER` | `Agreed_Amount` (`>= 0`), `Start_Date`, `Completion_Date`, `Assignment_Status` (`Active`, `Completed`, `Disputed`, `Terminated`) | 10 |

#### 4. Financials, Reviews & Disputes (3 Tables)

| Table | Primary Key | Foreign Keys | Key Columns / ENUMs & Constraints | Seed Rows |
| :--- | :--- | :--- | :--- | :---: |
| `PAYMENT` | `Payment_ID` | `Assignment_ID → PROJECT_ASSIGNMENT` | `Amount_Paid` (`>= 0`), `Platform_Fee` (`>= 0`), `Net_Freelancer_Amount` (`>= 0`), `Payment_Method` (`Credit Card`, `Bank Transfer`, `PayPal`, `Online Gateway`), `Payment_Status` (`Pending`, `Completed`, `Failed`, `Refunded`), `Paid_At` | 10 |
| `REVIEW` | `Review_ID` | `Assignment_ID → PROJECT_ASSIGNMENT`, `Reviewer_ID → USER`, `Reviewee_ID → USER` | `UNIQUE(Assignment_ID, Reviewer_ID)`, `Rating` (`1–5`), `Comment`, `Reviewed_At` | 10 |
| `DISPUTE` | `Dispute_ID` | `Assignment_ID → PROJECT_ASSIGNMENT`, `Raised_By_User_ID → USER`, `Resolved_By_Admin_ID → ADMIN_STAFF` (`ON DELETE SET NULL`) | `Reason`, `Dispute_Status` (`Open`, `Under Review`, `Resolved`, `Closed`), `Resolution_Notes`, `Created_At` | 10 |

### Database Programmability (`sql/03_programmability.sql`)

#### Triggers (2)

| Trigger | Timing & Table | Behavior |
| :--- | :--- | :--- |
| `trg_calculate_payment_fee` | `BEFORE INSERT ON PAYMENT` | Automatically calculates a **10%** `Platform_Fee = ROUND(NEW.Amount_Paid * 0.10, 2)` and sets `Net_Freelancer_Amount = ROUND(NEW.Amount_Paid - NEW.Platform_Fee, 2)`. |
| `trg_update_freelancer_rating` | `AFTER INSERT ON REVIEW` | Recalculates `FREELANCER.Avg_Rating` as `COALESCE((SELECT ROUND(AVG(Rating), 2) FROM REVIEW WHERE Reviewee_ID = NEW.Reviewee_ID), 0.00)`. |

#### User-Defined Functions (2)

| Function | Signature & Return | Behavior |
| :--- | :--- | :--- |
| `fn_get_freelancer_completed_count` | `(p_freelancer_id INT) → INT` | Returns the count of `PROJECT_ASSIGNMENT` rows for the freelancer where `Assignment_Status = 'Completed'`. |
| `fn_calculate_net_earnings` | `(p_freelancer_id INT) → DECIMAL(10,2)` | Joins `PAYMENT` and `PROJECT_ASSIGNMENT` to sum `Net_Freelancer_Amount` for `Payment_Status = 'Completed'` (returns `0.00` if none). |

#### Stored Procedures (2 Implemented + 1 Planned)

| Procedure | Parameters | Transactional Behavior |
| :--- | :--- | :--- |
| `sp_accept_proposal_and_assign_project` | `IN p_proposal_id INT UNSIGNED` | Uses `START TRANSACTION` with `FOR UPDATE` row locks and `ROLLBACK` + `RESIGNAL` on SQL errors. Validates that the proposal exists and is `Pending`, and that the parent project exists and is `Open` (otherwise raises `SQLSTATE '45000'`). Updates the winning proposal to `Accepted`, marks competing `Pending` proposals on that project as `Rejected`, sets the project to `In Progress`, and inserts the new `PROJECT_ASSIGNMENT` with `Start_Date = CURRENT_DATE()`. |
| `sp_resolve_dispute_case` | `IN p_dispute_id INT UNSIGNED`, `IN p_admin_id INT UNSIGNED`, `IN p_resolution_notes TEXT` | Runs inside a transaction. Verifies `p_admin_id` exists in `ADMIN_STAFF`, then updates the target `DISPUTE` from `Open` or `Under Review` to `Resolved` with `Resolved_By_Admin_ID` and `Resolution_Notes`. Raises `SQLSTATE '45000'` if `ROW_COUNT() = 0`. |
| *Revenue Report SP & 3 Views* *(Planned — Member 5)* | — | Reserved placeholder in `sql/03_programmability.sql` for analytical views and revenue reporting. |

---

## Run Instructions (Local Setup with XAMPP)

### Prerequisites

- **XAMPP** (Apache + MySQL/MariaDB + PHP 8.x)
- **Git** (optional, for cloning)
- **Internet connection** when browsing the UI (Bootstrap `5.3.3` CSS and JS are loaded from `cdn.jsdelivr.net`)

### Step 1 — Place Project & Map the `/mintora` URL Path

> [!IMPORTANT]
> All navigation links, form actions, and redirects in `index.php`, `includes/header.php`, and `auth/*.php` point to `/mintora/...` (for example `/mintora/index.php` and `/mintora/auth/login.php`). Ensure Apache serves this repository at `http://localhost/mintora/` using **one** of the two options below:

- **Option A (Recommended — Direct Folder Name)**:
  Clone or rename the project directory inside XAMPP's `htdocs` as `mintora`:
  ```powershell
  cd C:\xampp\htdocs
  git clone https://github.com/HirunVimukthi/MINTORA-PUSL2019-IMR.git mintora
  ```
- **Option B (Keep `MINTORA-PUSL2019-IMR` Folder Name via Apache Alias)**:
  If your folder is `C:\xampp\htdocs\MINTORA-PUSL2019-IMR`, open `C:\xampp\apache\conf\httpd.conf` (via XAMPP Control Panel → Apache **Config** → `httpd.conf`) and add:
  ```apache
  Alias /mintora "C:/xampp/htdocs/MINTORA-PUSL2019-IMR"
  <Directory "C:/xampp/htdocs/MINTORA-PUSL2019-IMR">
      Options Indexes FollowSymLinks Includes ExecCGI
      AllowOverride All
      Require all granted
  </Directory>
  ```
  Restart Apache after saving `httpd.conf`.

### Step 2 — Start Apache and MySQL

Open the **XAMPP Control Panel** and click **Start** for both **Apache** and **MySQL**.

### Step 3 — Import the SQL Scripts in Strict Order

Run the three SQL scripts inside `sql/` in exact numeric order:

1. `sql/01_schema.sql` — Drops and recreates `mintora_db` and builds all 15 tables.
2. `sql/02_seed_data.sql` — Truncates tables and loads all Wave 1 seed records (including pre-seeded `FREELANCER.Avg_Rating` values).
3. `sql/03_programmability.sql` — Attaches the 2 triggers, 2 UDFs, and 2 stored procedures *after* seeding so initial seed ratings are preserved.

#### Method A: Using phpMyAdmin

1. Open `http://localhost/phpmyadmin`.
2. Go to the **Import** tab (or **SQL** tab).
3. Import `sql/01_schema.sql`, then `sql/02_seed_data.sql`, and finally `sql/03_programmability.sql`.

#### Method B: Using MySQL CLI

**Windows PowerShell (XAMPP default):**
```powershell
$mysql = "C:\xampp\mysql\bin\mysql.exe"
Get-Content .\sql\01_schema.sql -Raw | & $mysql -u root
Get-Content .\sql\02_seed_data.sql -Raw | & $mysql -u root
Get-Content .\sql\03_programmability.sql -Raw | & $mysql -u root
```

**macOS / Linux (or Git Bash):**
```bash
mysql -u root < sql/01_schema.sql
mysql -u root < sql/02_seed_data.sql
mysql -u root < sql/03_programmability.sql
```
*(Append `-p` if your local MySQL `root` account requires a password.)*

### Step 4 — Verify Database Configuration (`config/db.php`)

`config/db.php` ships with standard XAMPP defaults:

```php
$host = '127.0.0.1';
$port = '3306';
$database = 'mintora_db';
$username = 'root';
$password = '';
$charset = 'utf8mb4';
```

Update these values in `config/db.php` only if your MySQL server runs on a custom port or uses a non-empty password.

### Step 5 — Launch & Verify

1. Open **`http://localhost/mintora/index.php`** in your browser.
2. Sign in at **`http://localhost/mintora/auth/login.php`** using one of the [Seeded Demo Accounts](#seeded-demo-accounts), or create a new user at **`http://localhost/mintora/auth/register.php`**.
3. Once signed in, confirm the landing page displays **`Database Connected`** in green alongside your name and role, and verify that the navbar updates dynamically for your role.
4. *(Optional)* Verify database programmability objects in MySQL / phpMyAdmin:
   ```sql
   USE mintora_db;
   SHOW TABLES;
   SHOW TRIGGERS FROM mintora_db;
   SHOW PROCEDURE STATUS WHERE Db = 'mintora_db';
   SELECT fn_get_freelancer_completed_count(4) AS completed_projects,
          fn_calculate_net_earnings(4) AS net_earnings;
   ```

---

## Seeded Demo Accounts

All 44 seeded accounts in `sql/02_seed_data.sql` use the same bcrypt password hash corresponding to the plaintext password **`password`**:

| Role | Email | Status / Level | Purpose for Testing |
| :--- | :--- | :--- | :--- |
| **Freelancer** | `kasun.perera@example.lk` | `Active` | Standard freelancer account (ML & MLOps) |
| **Freelancer** | `maya.patel@example.com` | `Active` | Completed assignment + payment + review records (`User_ID = 4`) |
| **Freelancer** | `pramod.gunawardena@example.lk` | `Suspended` | Verifies login rejection for non-active accounts |
| **Client** | `david.chen@example.sg` | `Active` (`Organization`) | Enterprise FinTech client (`Harbour FinTech Singapore`) |
| **Client** | `anuradha.weerasinghe@example.lk` | `Active` (`Individual`) | Individual EdTech client with an `Open` project |
| **Client** | `dilini.karunaratne@example.lk` | `Pending` | Verifies login rejection for pending accounts |
| **Admin** | `ishan.madushanka@mintora.lk` | `Active` (`SuperAdmin`) | Platform Operations super-admin |
| **Admin** | `malini.jayawardena@mintora.lk` | `Active` (`Standard`) | Trust & Safety admin |
| **Manager** | `chamath.ranasinghe@mintora.lk` | `Active` | Revenue & Finance division manager |

---

## Team Workflow & Repository Governance

- **Baseplate Protection (`.github/CODEOWNERS`)**: Core shared files (`/config/`, `/includes/`, `/auth/`, `/sql/01_schema.sql`, `/index.php`) require Group Leader review (`@HirunVimukthi`) before merging.
- **Modular Feature Branches**: Role-specific features and Wave 2+ UI pages are developed in dedicated module branches (such as `feature/freelancer-module`, `feature/client-module`, `feature/admin-module`, and the manager module) against the shared `mintora_db` schema and programmability layer.
