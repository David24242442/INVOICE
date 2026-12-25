# InvCentral — Central Invoice Scanning Audit Dashboard

> A PHP-based centralized dashboard for auditing retail invoice scans across multiple store branches. Built for **Melcom** retail chain operations to compare ERP sales data against QR-code scanned invoices, track test bill compliance, monitor serial number verification, and generate detailed Excel reports.

---

## Table of Contents

- [Overview](#overview)
- [Architecture](#architecture)
- [Tech Stack](#tech-stack)
- [Directory Structure](#directory-structure)
- [Database Schema](#database-schema)
- [Features](#features)
  - [Authentication & User Management](#1-authentication--user-management)
  - [ERP vs Scan Comparison](#2-erp-vs-scan-comparison)
  - [Serial Number Matching](#3-serial-number-matching)
  - [Invoice Entries Browser](#4-invoice-entries-browser)
  - [Excel Report Export](#5-excel-report-export)
  - [Admin Configuration](#6-admin-configuration-panel)
  - [Data Synchronization Pipeline](#7-data-synchronization-pipeline)
- [Data Flow](#data-flow)
- [Store Configuration](#store-configuration)
- [Setup & Installation](#setup--installation)
- [API Endpoints](#api-endpoints)
- [Security Considerations](#security-considerations)
- [Known Issues & Technical Debt](#known-issues--technical-debt)
- [Improvement Roadmap](#improvement-roadmap)

---

## Overview

**InvCentral** is an internal operations tool designed to reconcile and audit invoice data across a retail chain's stores. Every day, each store's POS system generates invoices which cashiers scan via QR codes on mobile devices. InvCentral pulls both the ERP (enterprise) invoice data and the scanned invoice data into a central MySQL database, then provides dashboards and reports showing:

- **Which invoices were scanned vs. missed** (bills not scanned)
- **Value discrepancies** between ERP totals and scanned totals (in GHS — Ghanaian Cedis)
- **Test bill compliance** — whether cashiers generated and handed over test bills to managers
- **Scan alerts** — duplicate scans, date mismatches, wrong-shop scans, high-value bill alerts
- **Serial number verification** — cross-checking serialized items against their expected serial numbers
- **Customer walk-in analysis** placeholders for future footfall tracking

---

## Architecture

```
┌──────────────────────────────────────────────────────────────────┐
│                        CENTRAL SERVER                           │
│                     (XAMPP / Apache + PHP)                       │
│                                                                  │
│  ┌─────────────┐    ┌─────────────────┐    ┌─────────────────┐  │
│  │  Frontend    │    │  Backend (PHP)   │    │  MySQL DB       │  │
│  │  Bootstrap   │◄──►│  PDO Queries     │◄──►│  invcentral     │  │
│  │  jQuery      │    │  Session Auth    │    │                 │  │
│  │  DataTables  │    │  AJAX Handlers   │    │  Tables:        │  │
│  └─────────────┘    └─────────────────┘    │  - users         │  │
│                                             │  - roles         │  │
│                                             │  - invoices      │  │
│                                             │  - invoices_mgr  │  │
│                                             │  - erpdata       │  │
│                                             │  - alerts        │  │
│                                             │  - serial_scans  │  │
│                                             └─────────────────┘  │
│                                                                  │
│  ┌─────────────────────────────────────┐                         │
│  │  Sync Pipeline (CLI / Cron)         │                         │
│  │  pullingsync.php ─── Remote MySQL ──────► Remote Store DBs   │
│  │  loadingshopsales.php ── CSV Import │                         │
│  │  serialscanloading.php ─ CSV Import │                         │
│  └─────────────────────────────────────┘                         │
│                                                                  │
│  ┌──────────────────────────────┐                                │
│  │  Report Engine               │                                │
│  │  PhpSpreadsheet (XLSX export)│                                │
│  │  Box\Spout (CSV parsing)     │                                │
│  └──────────────────────────────┘                                │
└──────────────────────────────────────────────────────────────────┘
        │                                 │
        │ MySQL (PDO over LAN)            │ CSV files from ERP
        ▼                                 ▼
┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│  Store SPN   │  │  Store LFS   │  │  Store MSS   │  ...
│  192.168.82.6│  │  192.168.12.6│  │  192.168.72.6│
│  MySQL: inv  │  │  MySQL: inv  │  │  MySQL: inv  │
└──────────────┘  └──────────────┘  └──────────────┘
```

---

## Tech Stack

| Layer        | Technology                                                             |
|--------------|------------------------------------------------------------------------|
| **Backend**  | PHP 7+ (procedural), PDO (MySQL), Sessions, Cookies                    |
| **Frontend** | HTML5, CSS3, jQuery (jq.js), Bootstrap 5, Bootstrap Icons, DataTables  |
| **Database** | MySQL (central `invcentral` DB + remote `inv` DBs per store)           |
| **Reports**  | PhpOffice/PhpSpreadsheet (XLSX generation), Box/Spout (CSV parsing)    |
| **Server**   | XAMPP (Apache + MySQL), designed for Windows deployment                |
| **Auth**     | PHP Sessions + Cookie-based brute-force lockout, MD5 password hashing  |

---

## Directory Structure

```
invcentral/
├── index.php                    # Login page (entry point)
├── dashboard.php                # Welcome/home page after login
├── erpvsscan.php                # ERP vs Scan comparison dashboard (core feature)
├── serialscans.php              # Serial number matching report page
├── entries.php                  # Raw invoice entries browser
├── report.php                   # Excel report generator (ERP vs Scan export)
├── profile.php                  # User password change page
├── configuration-staffs.php     # Admin: user management (list/add users)
├── configuration-roles.php      # Admin: role group management
├── staff-editing.php            # Admin: edit user info, password, role assignment
├── header.php                   # Shared navigation bar (role-based menu)
├── head_includes.php            # Shared <head> CSS/meta includes
├── footer.php                   # Shared footer (notification panel, JS includes)
├── data.php                     # External data configuration (referenced by erpvsscan)
│
├── postfolder/                  # Backend PHP handlers
│   ├── connection.php           # PDO MySQL connection + helper functions + shop mapping
│   ├── loginpost.php            # Login authentication with brute-force protection
│   ├── ajaxpost.php             # AJAX handler (CRUD: users, roles, staff editing)
│   ├── logout.php               # Session destroy and redirect
│   ├── topimport.php            # Autoloader for PhpSpreadsheet + Spout + includes
│   └── serialscanreport.php     # Serial scan Excel export generator
│
├── sync/                        # Data synchronization scripts (CLI/Cron)
│   ├── links.php                # Store IP mapping + consumable till configuration
│   ├── pullingsync.php          # Pulls invoices, alerts, manager scans from remote stores
│   ├── loadingshopsales.php     # Imports ERP sales data from CSV into erpdata table
│   ├── serialscanloading.php    # Imports serial number scan data from CSV
│   └── storepullingapi.php      # JSON API: returns ERP data for a store/date
│
├── js/                          # JavaScript libraries and utilities
│   ├── jq.js                    # jQuery library
│   ├── jqD.js                   # jQuery DataTables plugin
│   ├── ess.js                   # Custom utility library (notifications, nav, selects)
│   ├── cookie.js                # Cookie CRUD helper functions
│   ├── bootstrap.bundle.min.js  # Bootstrap 5 JS bundle
│   ├── moment.min.js            # Moment.js date library
│   └── onscan.js                # Barcode/QR scan handler library
│
├── css/                         # Stylesheets
│   ├── itmanStyle.css           # Primary application stylesheet (nav, layout, components)
│   ├── bootstrap.min.css        # Bootstrap 5 CSS
│   ├── bootstrap-icons.css      # Bootstrap Icons
│   ├── jqD.css                  # DataTables CSS
│   ├── adminstyle.css           # Additional admin styling
│   ├── style.css                # Extra styles
│   ├── font/                    # Custom fonts
│   ├── font-awesome/            # Font Awesome icons
│   └── fonts/                   # Bootstrap Icons font files
│
├── icons/                       # Application icons
├── images/                      # Application images (settings.png, etc.)
│
└── vendor/                      # PHP dependencies (Composer)
    ├── autoload.php             # Composer autoloader
    ├── phpoffice/phpspreadsheet # Excel generation library
    └── Spout/                   # CSV/spreadsheet reader library
```

---

## Database Schema

The application uses a central MySQL database named `invcentral` with the following tables:

### Core Tables

| Table               | Purpose                                                      | Key Columns                                                                               |
|---------------------|--------------------------------------------------------------|-------------------------------------------------------------------------------------------|
| `users`             | System users                                                 | `u_username`, `u_name`, `u_password` (MD5), `u_roles`, `u_status`, `admin`, `u_datecreated` |
| `roles`             | Role definitions (hierarchical groups)                       | `role_id`, `role_name`, `role_parent` (0 = group, otherwise parent role_id)                |
| `invoices`          | Scanned invoices (synced from stores)                        | `id`, `invno`, `store_code`, `amt`, `invdate`, `entry_time`, `tillno`, `cashier`, `fullqrcode`, `device_info`, `original_id`, `sync_time` |
| `invoices_manager`  | Manager-confirmed test bill scans                            | Same schema as `invoices` — separate table for manager handover tracking                  |
| `erpdata`           | ERP sales data imported from CSV                             | `invno`, `store_code`, `amt`, `invdate`, `invtime`, `tillno`, `cashier`, `entry_time`     |
| `alerts`            | Scan anomaly alerts (synced from stores)                     | `a_id`, `a_store_code`, `a_invoice`, `a_entrytime`, `tillno`, `cashier`, `a_type`, `a_details`, `scanned_date`, `a_device_info`, `a_original_id`, `a_sync_time` |
| `serial_scans`      | Serial number verification records                           | `item_code`, `item_name`, `serial_number`, `shop_code`, `bill_no`, `bill_date`, `till_number`, `cashier_name`, `serial_check` (Y/N) |

### Alert Types

The `a_type` field in `alerts` categorizes scan anomalies:
- **`Bill Date Mismatch`** — Scanned invoice date doesn't match expected date
- **`Duplicate bill`** — Same invoice scanned more than once
- **`Invalid store code`** — Invoice scanned at wrong store ("Wrong Shop")
- **`High Bill Amount`** — Invoice amount exceeds threshold

---

## Features

### 1. Authentication & User Management

**Login Page** (`index.php`)
- Session-based authentication with PHP sessions
- **Brute-force protection**: Cookie-based attempt counter (3 attempts max)
- After 3 failed attempts: 3-minute lockout with live countdown timer
- Inactive account detection — redirects with message to contact admin
- Show/hide password toggle

**User CRUD** (`configuration-staffs.php`, `staff-editing.php`, `ajaxpost.php`)
- Add new users (username, full name, password)
- Edit user info: name, admin flag (`0`/`1`), status (`Active`/`Inactive`)
- Admin-only password reset
- Duplicate username prevention

### 2. ERP vs Scan Comparison

**Core Dashboard** (`erpvsscan.php`) — The primary feature of the application.

This page compares ERP (point-of-sale) invoice data against QR-scanned invoice data for each store on a given date. It produces:

**Dashboard Summary Grid** (per store):
| Metric | Description |
|---|---|
| ERP NOB | Total number of bills from ERP |
| Scan NOB | Number of bills successfully scanned |
| Consumable Till NOB | Bills from consumable tills (bakery, ice cream, juice, etc.) |
| Test Bills | Number of test bills (amount = 0.01 GHS) |
| Total Accounted Bills | Scanned + Consumable + Test |
| Bills Not Scanned | ERP NOB - Total Accounted |
| Bill % | Percentage of bills accounted for |
| ERP NOB (GHS) | Total ERP value |
| Scanned NOB (GHS) | Total scanned value |
| Consumable NOB (GHS) | Total consumable till value |
| Diff (GHS) | Value difference |
| Diff % | Percentage value difference |
| Test Bill Scanned | Test bills that were scanned |
| Bill Date Mismatched | Alert count |
| Duplicate | Alert count |
| Wrong Shop | Alert count |
| High Value Bill | Alert count |

**Test Bill Analysis Section**:
- Cashier login count vs. test bill generation
- Manager handover tracking (test bills confirmed by managers)
- Missing test bills per store
- Customer walk-in analysis placeholders

**Detail Tables**:
- **Not Scanned Invoices** — Bills present in ERP but not scanned
- **Alert List** — All scan anomalies with details
- **Test Bill Handover** — Manager-confirmed test bills
- **Invoice List** — All scanned invoices for the day
- **Cashiers/Tills Without Test Bills** — Compliance tracking

### 3. Serial Number Matching

**Report Page** (`serialscans.php`)
- Compares serial numbers of sold items against expected serial numbers
- Groups by shop code and bill date
- Shows: Total Qty, Matched Qty, Not Matched Qty, Difference, Diff %
- Highlights rows with ≥50% mismatch in red
- Supports single-date and date-range filtering
- **Export to Excel** via `serialscanreport.php`

### 4. Invoice Entries Browser

**Entries Page** (`entries.php`)
- Raw view of all scanned invoices
- Filter by invoice number and date range
- DataTables-powered with sorting and search
- Shows: Invoice No, Store Code, Amount, Scanned QR Code, Invoice Date, Till No, Cashier, Device Info, Creation Time

### 5. Excel Report Export

**ERP vs Scan Report** (`report.php` — 1,459 lines)
- Multi-sheet XLSX export using PhpSpreadsheet
- **Summary Sheet**: Aggregate comparison across all stores + test bill analysis + customer walk-in placeholders
- **Per-Store Sheets**: Detailed breakdown with:
  - Store header (name, date)
  - ERP vs Scan comparison grid
  - Not-scanned invoices table
  - Alert list
  - Test bill details (per cashier/till)
  - Consumable till details
- **All Test Bills Sheet**: Complete test bill listing
- **Test Bill Handover Sheet**: Manager-confirmed test bills
- Color-coded cells matching the web dashboard styling

**Serial Scan Report** (`serialscanreport.php`)
- Separate XLSX export for serial number matching data
- Professional styling with conditional formatting for high-diff rows

### 6. Admin Configuration Panel

**Role Management** (`configuration-roles.php`)
- Hierarchical role system: Role Groups → Roles
- Accordion UI for browsing role groups and their child roles
- AJAX-based role creation (group or individual role)
- Open All/Close All toggle

**Role Assignment** (`staff-editing.php`)
- Checkbox-based role assignment per user
- Roles stored as `#`-delimited string in `users.u_roles` column
- Dynamic tray open/close UI

**Navigation Access Control** (`header.php`)
- Menu items conditionally displayed based on `$_SESSION['u_role']` array
- Role ID `2` → ERP Vs Scan page access
- Role ID `3` → Serial Scans page access
- `admin` flag → Settings menu (Users + Roles)

### 7. Data Synchronization Pipeline

**Remote Store Sync** (`sync/pullingsync.php`)
- Connects to each store's MySQL server via PDO over LAN (configured IPs in `links.php`)
- Syncs previous day's data from remote `inv` database tables:
  - `alerts` → central `alerts`
  - `invoices` → central `invoices`
  - `invoices_manager` → central `invoices_manager`
- Idempotent: Compares row counts, deletes and re-inserts if mismatch
- Designed to run as a daily cron job

**ERP Data Import** (`sync/loadingshopsales.php`)
- Reads daily ERP CSV file (`shopSales_YYYYMMDD.csv`) from a network drive (`F:\Leafio\RAW\`)
- Parses using Box\Spout CSV reader
- Clears and reloads the `erpdata` table for the date
- Columns: InvoiceNo, StoreCode, Amount, InvoiceDate, InvoiceTime, TillNo, CashierName

**Serial Scan Import** (`sync/serialscanloading.php`)
- Reads serial scan CSV file from network drive
- Converts date formats (DD-MON-YY → YYYY-MM-DD)
- Uses database transactions for batch insert
- Reports success/error counts

**Store Data API** (`sync/storepullingapi.php`)
- Simple REST endpoint: `GET /sync/storepullingapi.php?store_code=SPN&days=1`
- Returns ERP data as JSON for a given store and date offset

---

## Data Flow

```
Daily Pipeline (Cron/Scheduled):

1. ERP System → CSV file (shopSales_YYYYMMDD.csv) → loadingshopsales.php → erpdata table
2. Serial Scan System → CSV file → serialscanloading.php → serial_scans table
3. Store POS Scanners → Store MySQL DBs → pullingsync.php → invoices / alerts / invoices_manager tables

Web Dashboard:

4. User → Login → Dashboard
5. User → ERP vs Scan page → PHP queries erpdata + invoices + alerts → Comparison rendered
6. User → Export → report.php → XLSX generated and downloaded
```

---

## Store Configuration

### Store Links (`sync/links.php`)

Stores are mapped by their 3-letter code to their LAN IP and display name:

```php
$links = [
    'SPN' => ['192.168.82.6', 'Spintex Mall'],
    'LFS' => ['192.168.12.6', 'Melcom Plus NIA'],
    'MSS' => ['192.168.72.6', 'East Legon Boundary Road'],
    'MM1' => ['192.168.100.6', 'Accra Mall'],
    'MM2' => ['192.168.101.6', 'Achimota Mall'],
];
```

### Consumable Tills (`sync/links.php`)

Tills designated for consumable items (bakery, ice cream, juice) are excluded from the scan audit:

```php
$consumableTill = [
    '34SPN' => ['SPN', 34, 'Kids Play'],
    '32SPN' => ['SPN', 32, 'Ice-Cream'],
    '33SPN' => ['SPN', 33, 'Backery'],
    // ... more entries
];
```

### Shop Name Mapping (`postfolder/connection.php`)

A comprehensive mapping of 60+ store codes to full store names (used by serial scan reports):

```php
$shops = [
    'ACH' => 'ACHIMOTA',
    'SPN' => 'SpiNTEX NEW Mall',
    'MM1' => 'Accra Mall',
    // ... 60+ entries
];
```

---

## Setup & Installation

### Prerequisites
- **XAMPP** (Apache + MySQL + PHP 7.2+)
- Network access to store MySQL servers (for sync pipeline)
- Network drive access (`F:\Leafio\RAW\`) for ERP CSV files

### Steps

1. **Clone/copy** the project to your XAMPP htdocs:
   ```
   C:\xampp\htdocs\invcentral\
   ```

2. **Create the MySQL database** `invcentral` and import the schema (tables listed in [Database Schema](#database-schema)).

3. **Configure database credentials** in `postfolder/connection.php`:
   ```php
   $bdd = new PDO('mysql:host=localhost;dbname=invcentral;charset=utf8', 'root', 'YOUR_PASSWORD');
   ```

4. **Configure store IPs** in `sync/links.php` to match your network.

5. **Install PHP dependencies** (if vendor folder is missing):
   ```bash
   composer install
   ```

6. **Set up scheduled tasks** (Windows Task Scheduler or cron):
   ```bash
   # Daily ERP import (after ERP generates CSV)
   php C:\xampp\htdocs\invcentral\sync\loadingshopsales.php

   # Daily store sync
   php C:\xampp\htdocs\invcentral\sync\pullingsync.php

   # Serial scan import (as needed)
   php C:\xampp\htdocs\invcentral\sync\serialscanloading.php
   ```

7. **Access the application**: `http://localhost/invcentral/`

---

## API Endpoints

| Endpoint | Method | Purpose | Parameters |
|---|---|---|---|
| `postfolder/loginpost.php` | POST | User authentication | `username`, `password` |
| `postfolder/ajaxpost.php` | POST | User CRUD, Role CRUD | Various (`addStaff`, `editStaffInfos`, `editStaffPassword`, `addrole`, `roleAssignmentInput`) |
| `postfolder/logout.php` | GET | Destroy session | — |
| `sync/storepullingapi.php` | GET | Fetch ERP data as JSON | `store_code`, `days` |
| `report.php` | GET | Download ERP vs Scan Excel report | `export`, `store`, `startDate` |
| `postfolder/serialscanreport.php` | GET | Download Serial Scan Excel report | `export`, `startDate`, `endDate` |

---

## Security Considerations

> [!CAUTION]
> The following are **critical security issues** that should be addressed before any production deployment:

| Issue | Severity | Details |
|---|---|---|
| **MD5 Password Hashing** | 🔴 Critical | MD5 is cryptographically broken. Passwords are hashed with `md5()` — must migrate to `password_hash()` with `PASSWORD_BCRYPT` |
| **SQL Injection Vectors** | 🔴 Critical | Store code filters use string concatenation in SQL (`"AND store_code = '".$store."'"`) instead of parameterized queries |
| **XSS via GET Parameters** | 🟡 Medium | Error messages from `$_GET['error']` are echoed directly in `profile.php` without output encoding |
| **No CSRF Protection** | 🟡 Medium | Forms lack CSRF tokens — vulnerable to cross-site request forgery |
| **Hardcoded DB Credentials** | 🟡 Medium | Database password is in plain text in `connection.php` |
| **Missing `exit` After Redirects** | 🟡 Medium | Some session-check redirects don't call `exit;` after `header('location:...')` |
| **Session Fixation** | 🟠 Low | No `session_regenerate_id()` after login — session ID persists |
| **Cookie-based Rate Limiting** | 🟠 Low | Brute-force protection relies on client-side cookies, which can be cleared by attacker |

---

## Known Issues & Technical Debt

| Issue | Location | Description |
|---|---|---|
| Hardcoded absolute paths | `pullingsync.php`, `loadingshopsales.php`, `serialscanloading.php` | Use `C:\xampp\htdocs\invcentral\...` — breaks on different environments |
| Hardcoded CSV paths | `loadingshopsales.php`, `serialscanloading.php` | File path `F:\Leafio\RAW\...` is environment-specific |
| Duplicate ID attributes | `footer.php` | Two `#notifPanel`, two `#notifMes` elements |
| Commented-out code | Multiple files | Large blocks of dead code throughout `entries.php`, `erpvsscan.php`, `report.php` |
| Missing `<body>` tag | `index.php` | Has `<section>` but no `<body>` opening tag |
| Inconsistent session check | `entries.php` | Doesn't validate session (no auth guard) |
| `data.php` missing | Root directory | Referenced by `erpvsscan.php` via `include('data.php')` but not present in the repo |
| Dynamic variable names | `erpvsscan.php`, `report.php` | Heavy use of `${'variable' . $store}` pattern — hard to maintain/debug |
| No error handling on AJAX | All pages | AJAX `error` callbacks are empty |
| Inconsistent nav shrink logic | All pages | Shrink toggle CSS is copy-pasted in every page instead of being centralized |

---

## Improvement Roadmap

### 🔴 Priority 1 — Security Hardening
- [ ] Replace MD5 with `password_hash()` / `password_verify()`
- [ ] Parameterize ALL SQL queries (eliminate string concatenation)
- [ ] Add CSRF tokens to all forms
- [ ] Implement proper output escaping (`htmlspecialchars()`) on all rendered data
- [ ] Move database credentials to environment variables or `.env` file
- [ ] Add `exit;` after all `header('location:...')` calls
- [ ] Implement server-side rate limiting (replace cookie-based approach)

### 🟡 Priority 2 — Architecture & Code Quality
- [ ] Create a proper MVC or at minimum a router + controller structure
- [ ] Extract database queries into a data-access layer / model classes
- [ ] Centralize the nav-shrink CSS into `itmanStyle.css` (remove duplication from every page)
- [ ] Replace dynamic variable names (`${'var'.$store}`) with associative arrays
- [ ] Remove all dead/commented-out code
- [ ] Add the missing `data.php` to the repository (or document its contents)
- [ ] Fix duplicate HTML element IDs in `footer.php`
- [ ] Add session validation to `entries.php`
- [ ] Make file paths configurable (use config file or environment variables)
- [ ] Add Composer autoloading (`composer.json`) if not present

### 🟢 Priority 3 — Feature Enhancements
- [ ] **Real-time Dashboard**: Add auto-refresh with AJAX polling or WebSockets
- [ ] **Date Range Comparison**: Allow multi-day comparisons on ERP vs Scan page
- [ ] **Charts & Visualization**: Add Chart.js/ApexCharts for scan compliance trends
- [ ] **Email Alerts**: Auto-send daily compliance reports to managers
- [ ] **Audit Log**: Track who viewed/exported reports and when
- [ ] **Customer Walk-in Module**: Implement the placeholder customer analytics
- [ ] **Mobile-Responsive Dashboard**: Optimize the main comparison grid for mobile
- [ ] **Pagination on Entries**: Implement server-side pagination for large datasets
- [ ] **User Activity Tracking**: Log login times, pages visited
- [ ] **Backup & Recovery**: Add database backup scripts to the sync pipeline
- [ ] **API Authentication**: Add API key or token auth to `storepullingapi.php`
- [ ] **Bulk Store Import**: Allow adding new stores via CSV upload instead of code changes

### 🔵 Priority 4 — DevOps & Deployment
- [ ] Add `composer.json` with all PHP dependencies
- [ ] Create database migration scripts (SQL schema files)
- [ ] Docker containerization for consistent deployment
- [ ] Add `.env` file support for environment-specific configuration
- [ ] CI/CD pipeline for automated testing and deployment
- [ ] Add PHP linting and code formatting standards (PSR-12)

---

## License

Internal use only — Melcom Group proprietary software.
