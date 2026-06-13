# EMS Corp - Employee Management & Attendance System

A premium, real-time Employee Management System (EMS) designed for tracking active staff operations, daily attendance, break lifecycles, and monthly muster rolls. Engineered for production readiness with synchronized timezones, multi-user concurrency protection, transactional database safety, and granular role-based permissions.

---

## 🌟 Key Features

### 1. Role-Based Dashboards

* **Super Admin & Admin**: Centralized CRUD operations for employees/departments, audit trails, and a real-time bulk attendance simulator.
* **Manager**: Scoped view of assigned departments, force-start/end team member breaks, and team reports.
* **Employee**: Personal panel to check-in, start/end breaks, check-out, and view personal attendance history.

### 2. Live Break Lifecycle Management

* Accurately tracks active and completed break durations.
* Auto-deducts total break time from total work hours during check-out calculations.

### 3. Concurrency & Double-Submit Protection

* **Frontend Locks**: Interactive buttons (Check-In, Check-Out, Break, Save, Delete) disable instantly upon click and show loading spinners to prevent duplicate parallel submissions.
* **Backend Transactions**: Multi-user operations and bulk simulator sequences are wrapped inside database transactions (`dbBeginTransaction()` / `dbCommit()`) to guarantee atomicity.
* **Database Constraints**: Employs `UNIQUE KEY` constraints on (`employee_id`, `date`) in the database to prevent duplicate attendance logs even under race conditions.

### 4. Interactive Monthly Muster Roll

* Renders a grid matrix of monthly attendance for all employees (Admin) or department team members (Manager).
* Color-coded status badges: `P` (Present), `W` (Working), `B` (On Break), and `-` (Absent).
* Schedules shaded weekend cells (Saturdays and Sundays) for optimal readability.
* Hover tooltips reveal detailed punch-in/out timestamps and net work hours.

### 5. Scoped CSV Export

* Enables exporting the entire monthly muster roll matrix (including cumulative present days and total work hours) into a standard CSV file with one click.

---

## 🛠️ Technology Stack

* **Frontend**: HTML5, Vanilla CSS3 (custom glassmorphic elements, modern gradients), Bootstrap 5, FontAwesome, DataTables, jQuery.
* **Backend**: PHP (Session-based authorization, AJAX endpoints, clean router logic).
* **Database**: MySQL (InnoDB engine, strict constraints).
* **Timezone**: Synchronized globally to `Asia/Kolkata` (`+05:30`) across both PHP and MySQL connection sessions.

---

## 🗄️ Database Management & Schema

The database relies on an InnoDB relational schema. The tables are configured as follows:

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    EMPLOYEES ||--|| USERS : authenticates
    DEPARTMENTS ||--o{ EMPLOYEES : employs
    DEPARTMENTS ||--o{ EMPLOYEES : manages
    EMPLOYEES ||--o{ ATTENDANCE : records
    ATTENDANCE ||--o{ ATTENDANCE_BREAKS : contains
```

### Table Definitions:

1. **`roles`**: Authorization tiers (`super_admin`, `admin`, `manager`, `employee`).
2. **`departments`**: Company structures mapping head managers (`manager_id` foreign key).
3. **`employees`**: Centralized staff master records.
4. **`users`**: Login credentials and role assignments.
5. **`attendance`**: Daily check-in/out logs with a unique constraint on `(employee_id, date)` to ensure integrity.
6. **`attendance_breaks`**: Nested break logs referencing active attendance IDs.
7. **`activity_logs`**: System audit trails logging administrator activity, IP addresses, and user agents.

---

## 🚀 Setup & Installation

### Prerequisites

* Local web server environment (e.g., **XAMPP**, WampServer, or Laragon).
* PHP 8.0 or higher.
* MySQL 5.7 or higher.

### Steps

1. **Clone the Repository**:
   Move the repository files into your local web root folder (e.g., `C:/xampp/htdocs/EMS`).
2. **Import Database**:

   * Open phpMyAdmin (or any database client).
   * Create a database named `ems_db`.
   * Import the database schema using [database/schema.sql](database/schema.sql).
   * Import the seed dataset using [database/seed.sql](database/seed.sql).
3. **Configure Environment**:
   Open [config/db.php](config/db.php) and set your database connection credentials:

   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_mysql_username');
   define('DB_PASS', 'your_mysql_password');
   define('DB_NAME', 'ems_db');
   ```
4. **Launch the App**:
   Start Apache and MySQL from your Control Panel, then navigate to:
   `http://localhost/EMS/login.php`

---

## 🔑 Demo & Test Accounts

All accounts share the same password for testing purposes:

* **Test Password**: `user@123`

| Employee Code     | Full Name     | Email / Username   | System Role           | Department  |
| ----------------- | ------------- | ------------------ | --------------------- | ----------- |
| **EMS-001** | Super Admin   | `superadmin@123` | **Super Admin** | S_Admin     |
| **EMS-002** | Admin User    | `admin@123`      | **Admin**       | admin       |
| **EMS-003** | Manager User  | `manager1@123`   | **Manager**     | Management  |
| **EMS-004** | Developer One | `dev1@123`       | **Employee**    | Development |
| **EMS-005** | Designer One  | `designers1@123` | **Employee**    | Design      |

---

## 🔒 Security Engineering & Data Integrity

Designed with strict adherence to security best practices to protect sensitive HR and timekeeping data:

* **SQL Injection Prevention**: All database interactions use PHP MySQLi prepared statements with strictly typed bind parameters (`dbQuery`, `dbExecute`, `dbInsert`).
* **XSS Mitigation**: User input is sanitised upon output using HTML escaping (`htmlspecialchars()`) to prevent cross-site scripting vulnerabilities.
* **Cryptographic Password Hashing**: Passwords are securely hashed using the industry-standard `bcrypt` algorithm via PHP's native `password_hash()` and verified using `password_verify()`.
* **Role-Based Access Control (RBAC)**: Enforced via a robust middleware check (`requireRole()`), validating session tokens against authorized access matrices before routing endpoints.
* **Activity Auditing**: High-risk administrative actions (e.g. force break controls, bulk simulators, department/employee modifications) are logged inside the `activity_logs` table with user agent and IP tracing.

---

## ⚡ Architecture & Code Quality

* **Monolithic MVC Helper Design**: Logic is divided into presentation layers (`admin/`, `manager/`, `employee/`), database abstraction wrappers (`helpers/db_helper.php`), and utility functions.
* **Database Normalization**: Normalized structure up to 3NF (Third Normal Form) to maintain relational integrity, avoid data anomalies, and use indexes on search keys (`employee_id`, `date`).
* **Transactional Safety**: Critical operations (e.g. multi-user checkout and break end updates) execute inside SQL database transactions to ensure database consistency.
* **CSS Variable Tokens**: Custom styles are written in modular vanilla CSS using modern CSS variables for uniform typography, spacing, glassmorphic card stylings, and dark mode compatibility.

---

## 🛠️ Future Roadmap

Planned enhancements to scale the application:

1. **Shift-Scheduling & Rota Management**: Visual calendar planner for creating and assigning employee shifts.
2. **Leave Management System**: Scoped request and approval pipeline for annual, casual, and sick leaves.
3. **PDF Pay-slip & Report Cards**: Automated PDF generation for weekly/monthly employee attendance scorecards.
4. **RESTful API Integration**: Exposing authenticated endpoints for mobile check-in integration.
