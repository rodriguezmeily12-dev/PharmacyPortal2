# CIS 344 — Pharmacy Portal 2.0 (Fall 2026)

**Completed final project: PHP, XAMPP and MySQL/MariaDB**

This is a pharmacy portal that manages patients, pharmacists, medications, prescriptions, inventory and sales. All six database TODO methods, all five controller TODO actions, all templates and all SQL objects (tables, constraints, stored procedures, views and triggers) are complete. The data is **fictional** and the project is a classroom prototype.

## 1. Environment

| Component | Version / setting |
|---|---|
| XAMPP (macOS) | 8.2.4-0 |
| Apache | 2.4.56 |
| PHP | 8.2.4 (PHP 8.0 or newer is required) |
| Database | MariaDB 10.4.28 (bundled with XAMPP) |
| phpMyAdmin | 5.2.1 |
| Apache port | 80 (default) |
| MySQL port | 3306 (default) |

The SQL scripts were also tested in MySQL Workbench against MySQL Community Server. The full report with screenshots and test results is in **PharmacyPortal2_Report.pdf**.

## 2. Install and run in XAMPP (Windows)

1. Put the project folder at `C:\xampp\htdocs\PharmacyPortal2\` (Windows) or `/Applications/XAMPP/xamppfiles/htdocs/PharmacyPortal2/` (macOS). `index.php`, `PharmacyDatabase.php`, `PharmacyServer.php`, `templates/` and `assets/` must be directly inside it.
2. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin/`, click the **SQL** tab (or use **Import**) and run these three files **in this order**:
   1. `sql/schema.sql`: creates `pharmacy_portal_db` and the five tables with their constraints
   2. `sql/procedures_views_triggers.sql`: creates the 2 views, 2 triggers and 2 stored procedures
   3. `sql/seed.sql`: loads the fictional demo data. Run it again at any time to reset the data.
4. Open `http://localhost/PharmacyPortal2/`. If Apache uses a non-default port, add it to the URL, for example `http://localhost:8080/PharmacyPortal2/`.
5. Optional: run `sql/demo_tests.sql` one block at a time to demonstrate every view, trigger and procedure. Run `seed.sql` again afterwards.

**Do not open the PHP files by double-clicking them or through `file://`.** Apache must serve them.

## 3. Database configuration

`PharmacyDatabase.php` reads these optional environment variables. If a variable isn't set, it uses the default shown.

| Variable | Default |
| --- | --- |
| `PHARMACY_DB_HOST` | `localhost` |
| `PHARMACY_DB_PORT` | `3306` |
| `PHARMACY_DB_NAME` | `pharmacy_portal_db` |
| `PHARMACY_DB_USER` | `root` |
| `PHARMACY_DB_PASSWORD` | empty string |

The defaults match a standard XAMPP install. **Never commit real credentials to GitHub.** If the connection fails, the app shows a friendly message. The details go only to the PHP error log (`C:\xampp\php\logs\php_error_log` or the Apache error log).

## 4. Project structure

```text
PharmacyPortal2/
├── index.php                     Entry point (loads PharmacyServer.php)
├── PharmacyDatabase.php          DB class: starter examples + 6 completed methods + helpers
├── PharmacyServer.php            Controller: starter examples + 5 completed actions
├── assets/style.css              Shared styling
├── templates/
│   ├── nav.php                   Shared navigation + success/error messages
│   ├── error.php                 Safe error page (no SQL or credentials)
│   ├── home.php
│   ├── addUser.php
│   ├── addPrescription.php
│   ├── viewPrescription.php
│   ├── patientHistory.php
│   ├── viewInventory.php
│   ├── lowStock.php
│   └── processSale.php
├── sql/
│   ├── schema.sql
│   ├── procedures_views_triggers.sql
│   ├── seed.sql
│   └── demo_tests.sql
└── docs/
    ├── er_diagram.png
    └── REPORT_DRAFT.md
```

## 5. Routes

| URL (`index.php?action=…`) | Method | What it does |
|---|---|---|
| *(none)* / `home` | GET | Menu |
| `addUser` | GET / POST | Form → `addUser()`. Rejects blank or duplicate usernames and invalid roles. |
| `addPrescription` | GET / POST | Form → `addPrescription()`. Rejects an unknown patient or medication and a quantity below 1. |
| `viewPrescription` | GET | All prescriptions, newest first (starter working example) |
| `patientHistory&patient_id=1` | GET | One patient's prescriptions, newest first |
| `viewInventory` | GET | Rows from `MedicationInventoryView` |
| `lowStock&threshold=10` | GET | Medications with stock **at or below** the threshold |
| `processSale` | GET / POST | Calls the `ProcessSale` procedure and shows stock and Sales row counts before and after |

## 6. Design decisions

- **Pricing:** `Medications.unitPrice` was added. `ProcessSale` calculates `saleAmount = quantitySold × unitPrice`.
- **Inventory integrity rule:** `quantityAvailable` can never be negative. This is enforced by a `CHECK` constraint and by the `BEFORE INSERT` and `BEFORE UPDATE` triggers on `Inventory`. Stock is deducted only by `ProcessSale`. Creating a prescription never changes stock.
- **Transaction:** `ProcessSale` locks the inventory row (`SELECT … FOR UPDATE`), inserts the Sales row and deducts the stock once, then commits. Any error causes a `ROLLBACK` and a `RESIGNAL` with a clear message.
- **Security:**
  - Every query that uses input is a prepared statement.
  - Every displayed value is escaped with `e()` (`htmlspecialchars`).
  - Raw database errors are logged, and the user sees a safe message. Only messages written by our own procedure or trigger (SQLSTATE 45000) are shown as they are.
  - Successful form posts redirect afterwards (Post/Redirect/Get), so refreshing the page can't sell twice.

## 7. Demo data (fictional)

| Patients | Pharmacists |
|---|---|
| 1 `jdoe_demo`, 2 `mlopez_demo`, 3 `kchen_demo` | 4 `pharm_rivera`, 5 `pharm_okafor` |

- **Successful sale:** prescription **1** (Amoxicillin, 500 in stock), quantity **10**. Expected: $4.50, stock 500 → 490, Sales rows 3 → 4.
- **Failed sale:** prescription **5** (Albuterol, 2 in stock), quantity **5**. Expected: an "insufficient stock" error, and neither the stock nor the Sales row count changes.
- **Low stock, threshold 10:** Albuterol (2) and Atorvastatin (8).

## Troubleshooting

- **404 Not Found:** confirm that the folder is directly under `htdocs` and that the URL matches the folder name.
- **Apache will not start:** another program is using port 80 or 443. Change Apache's port in the XAMPP config.
- **"Could not connect to the database":** start MySQL in XAMPP and check the database name, user, password and port.
- **"Table/view doesn't exist" or "PROCEDURE does not exist":** run the three SQL files in the order listed in section 2.
- **Blank page or HTTP 500:** check the Apache and PHP error logs.
