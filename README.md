<<<<<<< HEAD
# Rosewell Logistics Inc. — Laravel Website + Dispatch Portal

This is a **standalone, independent Laravel 12 application** for Rosewell Logistics Inc. It is designed to run beside the existing Rosewell website without replacing it. It includes its own source repository, Render Web Service, PostgreSQL database, users, quote records and dispatch loads. It keeps the red / black / silver brand style and the original public website sections.

## What's included

### Public website
- Home, Services, About, Request a Quote and Contact pages.
- FTL tri-axle, LTL and straight truck with tailgate service information.
- Responsive layout, mobile navigation, dark-mode-aware colours, a 3D warehouse/container/truck scene and animated roadway.
- Server-side quote validation and permanent storage in `quote_requests`.
- Every new quote also creates a `dispatch_loads` row with `QUOTED` status, so it is visible in the staff portal.
- Dispatch notification email is sent using the configured Laravel mail transport. Local `MAIL_MAILER=log` writes mail to the application log; it does not send external email.

### Secure dispatch portal
- Staff login only. There is no public registration route.
- Animated create/edit load dialog, copy and soft-delete actions; recently deleted loads can be restored with Undo.
- Separate **Today’s Dispatch** and **All Loads** indexes. Today’s Dispatch is scoped to the Toronto business date, sorted by SN by default, and displays a fresh daily row number that automatically re-indexes when the day’s loads change. All Loads retains the full historical dataset for admins.
- Work-day, driver and invoice-status filters, search, sortable columns, status-group cards and pagination.
- Original status grouping behaviour: Pending, At pickup, In transit, Delivered and Needs attention.
- Inline status updates, mark applied for payment, select-all and bulk status / payment / delete actions.
- Add/edit fields for sequence, driver, company, load number, invoice number, load status, invoice status, pickup, delivery, amount, notes/payment remarks and applied-for-payment flag.
- Paste tab-separated Excel rows; import XLSX, XLS, ODS or CSV. For the supplied Rosewell daily sales report, the importer selects only the `Sales` sheet and maps its date, SN, driver/trucker, company, load number, invoice number, pickup, delivery, amount, remarks and applied-for-payment columns. It skips invoice section captions and totals, handles the report’s known month-name typos, and matches existing records to avoid duplicates on re-import.
- Export the filtered results as XLSX or CSV and copy visible rows to the clipboard for Excel.
- Outlook email-chain search by load number, new email compose, desktop mailto and calendar compose links for each load; day-summary email link.
- Google Sheets link, import and export/sync endpoints (optional configuration below).

## Requirements

- PHP **8.2 or later** (Laravel 12 requirement). Your PHP 8.2.12 installation meets this requirement.
- Composer 2.
- A database: SQLite for local testing, PostgreSQL for Render deployment, MySQL 8+ or MariaDB.
- PHP extensions required by Laravel, plus `curl`, `gd`, `iconv`, `dom`, `fileinfo`, `mbstring`, `simplexml`, `xml`, `xmlreader`, `xmlwriter` and `zip` for Google API / spreadsheet support. Enable `pdo_sqlite` for local SQLite, `pdo_pgsql` for Render/PostgreSQL or `pdo_mysql` for MySQL.
- For Google Sheets sync: a Google Cloud project, enabled Google Sheets API and a service-account JSON key.

## Local setup (Windows PowerShell)

Open PowerShell in the project folder. This build is intended for your current XAMPP PHP **8.2.12** CLI. Before installing, verify that `php -v` and `composer -V` both report PHP 8.2.x (or newer):

```powershell
php -v
composer -V
where.exe php
```

Open PowerShell in the project folder:

```powershell
Copy-Item .env.example .env
New-Item -ItemType File -Force database\database.sqlite | Out-Null
composer install
php artisan key:generate
```

Edit `.env` before seeding. Replace `DISPATCH_ADMIN_EMAIL` and `DISPATCH_ADMIN_PASSWORD` with a real administrator email and a strong private password. Then run:

```powershell
php artisan migrate --seed
php artisan serve
```

For Render, set these values in the Web Service Environment (not in Git): `DISPATCH_ADMIN_NAME`, `DISPATCH_ADMIN_EMAIL`, `DISPATCH_ADMIN_PASSWORD`. The entrypoint runs `php artisan migrate --force` and `php artisan db:seed --force`; the configured admin user is ensured on startup. Set a strong password of 12+ characters. An optional starter dispatcher can be provisioned with `DISPATCHER_NAME`, `DISPATCHER_EMAIL` and `DISPATCHER_PASSWORD`, or created from the admin staff screen. Do not put real credentials in `.env.example` or commit `.env`.

**Important:** the dispatcher seven-day boundary is enforced in server-side queries and every load mutation/export route; it is not just a UI filter.

Open `http://127.0.0.1:8000`. The staff portal is `/dispatch`.

The example `.env` uses SQLite, file sessions, file cache and the synchronous queue for local development. For a **separate Render deployment**, create a new PostgreSQL database and configure `DB_CONNECTION=pgsql` plus `DATABASE_URL` using that new database Internal Database URL. Do not connect this standalone project to the existing production database unless you intentionally want to share records.

## Standalone hosting / deployment

See [`STANDALONE_DEPLOYMENT.md`](STANDALONE_DEPLOYMENT.md) for the full Windows, GitHub and Render instructions. The intended independent deployment uses a **new GitHub repository**, a **new Render Web Service**, and a **new Render PostgreSQL database**. It must not be copied over the existing repository or connected to the existing production database by default.

## Role-based access control

There is no public sign-up. The project uses three roles:

- **Admin**: full access to every active load regardless of date; load CRUD; imports/exports; Google Sheets synchronization; bulk deletion and board clearing; undo; and staff account management.
- **Dispatcher**: can view, create, edit, update status/payment and export only loads dated today or within the six preceding calendar days (a rolling seven-day window including today). Direct requests for older load IDs return 404. Dispatchers cannot run imports, Google Sheets sync, bulk-delete, clear the board, or manage staff.
- **User / public visitor**: can browse public website pages and submit quote/contact requests. A public-only user role does not grant access to the dispatch portal.

The role column is added by a forward-only migration; existing load, quote and user records are not deleted. Existing users become dispatchers by default. The configured `DISPATCH_ADMIN_EMAIL` is promoted to admin by the migration/seeder. Admins can create and manage staff roles under **Dispatch → Manage staff**.

## Dispatch administrator

There is deliberately no public sign-up. The admin account is created or updated by the seeder using:

```dotenv
DISPATCH_ADMIN_NAME="Rosewell Administrator"
DISPATCH_ADMIN_EMAIL=your-admin-email@example.com
DISPATCH_ADMIN_PASSWORD=a-long-unique-password
```

The seeder refuses the sample placeholder password. Change these values before running the seed command. An administrator can create dispatchers/admins, change their roles and reset their passwords from the Staff access page.

## Google Sheets connection (optional)

The portal can both open the Sheet in a new tab and import/export its data through the Google Sheets API. Use a **dedicated tab** in the spreadsheet, named `Dispatch` by default.

1. In Google Cloud Console, create/select a project and enable the Google Sheets API.
2. Create a service account and download its JSON key. Store it privately on the Laravel server at `storage/app/google/service-account.json` (or another private path). Never place the JSON key in `public/`, commit it to Git, or paste its private-key contents into the website.
3. Open the JSON key and copy the `client_email` value. Share your dispatch Google Sheet with that service-account email and give it Editor access.
4. Configure `.env` on the server:

```dotenv
GOOGLE_SHEETS_SPREADSHEET_ID=your_spreadsheet_id
GOOGLE_SHEETS_RANGE=Dispatch!A1:O
GOOGLE_SHEETS_CREDENTIALS=storage/app/google/service-account.json
GOOGLE_SHEETS_URL=https://docs.google.com/spreadsheets/d/your_spreadsheet_id/edit
```

5. Run `php artisan config:clear`, sign in to `/dispatch` as an administrator, then use **Import from Google Sheet** or **Sync portal to Sheet**. These integration controls are admin-only.

The integration uses a service account (server-to-server access). The spreadsheet must be shared with the service account. The sheet headers managed by the portal are:

`app_id, work_day, sequence, driver, company, load_number, invoice_number, status, pickup, delivery, amount, remarks_amount, notes, applied_for_payment, invoice_status`

**Important sync behaviour:** importing reads the configured range and updates matching portal rows. Export/sync clears and rewrites the configured range with the active portal loads. It does not merge or preserve formulas/extra columns inside that configured range. Use a dedicated Dispatch tab/range and keep a backup before the first export. The local Laravel database remains the master record; editing the Google Sheet does not instantly change the portal until you import it.

If you only want the portal's **Dispatch portal** navigation item to open an existing Google Sheet, configure `GOOGLE_SHEETS_URL`. The service-account credentials and spreadsheet ID are only required for API import/export.

## Email and Outlook

Each load row includes **Email chain**. It opens Outlook Web in a separate tab with the load number prefilled in Outlook search; the person using the link must already be signed into the Rosewell Microsoft 365 mailbox in that browser. The existing **New email**, **Calendar** and **Desktop** links are retained. Prefilled compose links are drafts; a dispatcher reviews and sends the email in Outlook. Null pickup/delivery fields are treated as blank, so missing optional data will not crash dashboard rendering.

The public quote form also sends a notification to `DISPATCH_EMAIL`. Configure your host's SMTP details in `.env` for actual delivery, for example:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_SCHEME=smtp
MAIL_FROM_ADDRESS=dispatch@rosewelllogistics.com
MAIL_FROM_NAME="Rosewell Logistics Inc."
DISPATCH_EMAIL=dispatch@rosewelllogistics.com
```

Outlook search links rely on Outlook Web being signed into the Rosewell mailbox; Microsoft documents keyword search inside Outlook Web, but the exact browser search URL is a Microsoft web-app route rather than a stable public API. If Microsoft changes that route, the link may need updating. The compose links are drafts, not automatic sending. A dispatcher reviews and sends the email in Outlook.

## Data tables

- `users`: staff login credentials.
- `quote_requests`: public quote submissions and customer contact details.
- `dispatch_loads`: active dispatch board data, including soft deletes and quote links.

## Validation / checks

Feature tests are included under `tests/Feature`. Run them on a configured PHP environment with the SQLite PDO extension:

```bash
php artisan test
```

This delivery contains the complete Laravel application source and setup files. The project dependency constraints target Laravel 12 and PHP 8.2+. The update includes an existing-project migration and does not intentionally remove existing data. Validate it on a staging database before production deployment. Run Composer install, migrations, seeding, and browser acceptance checks in your hosting/local PHP environment before going live.


### Invoice status column

Dispatch loads now include a separate Invoice status field: Not invoiced, Draft, Sent, Paid, Overdue, Disputed, or Void. It is independent of the existing Applied for payment checkbox. Spreadsheet imports/exports and Google Sheets sync include this field. If you set GOOGLE_SHEETS_RANGE explicitly, set it through column O (for example `Dispatch!A1:O`).

### Supplied sales workbook and dispatch indexes

Sign in as an administrator and open `/dispatch` (**All Loads**). Under **Upload spreadsheet**, choose `ROSEWELL DAILY SALES REPORT 2024-2026.xlsx` and select **Upload and import**. The import intentionally reads the `Sales` worksheet only; the payment, balance and staff worksheets are not dispatch-load sheets and are ignored. Blank or summary rows are skipped. The importer uses the report's date/section headings to assign work days, and a second import matches existing loads instead of intentionally adding duplicates.

The source workbook does not have an Invoice Status column. For new imported rows, the importer starts with `Paid` when the remarks explicitly say payment received / paid in full / invoice paid, `Sent` when an invoice number is present, and otherwise `Not invoiced`. This is only an initial estimate from the source data; review and correct individual statuses in the portal. Re-imports preserve invoice statuses already managed in the portal. The workbook's `Applied for Payment` flag remains a separate field and is not the same as customer invoice payment.

Use **Today’s Dispatch** at `/dispatch/today` for the current Toronto business date. It opens sorted by the original SN/sequence ascending and shows an additional `Today's #` column (1, 2, 3, …) that is recalculated for the visible day's list. The original SN column is retained. **All Loads** at `/dispatch` is the historical index. Admins can see all active historical records; the existing dispatcher access rule remains limited to today and the six preceding calendar days.

### Duplicate load-number protection and unassigned return loads

- Load numbers are normalized by trimming surrounding whitespace, removing internal whitespace, and comparing case-insensitively. A load number is unique across all dates and drivers. Repeated rows for a load number inside a single uploaded file are skipped after the first occurrence and their parsed row is saved to the duplicate archive.
- The database enforces this uniqueness, while the add/edit form reports a helpful validation error before save. Re-imports match by load number globally rather than by date + driver.
- When the uniqueness migration encounters older duplicate records, it consolidates them and saves each removed row's original data in `dispatch_load_duplicate_archives` for audit/recovery reference.
- Today's Dispatch keeps loads with an empty driver in the daily index. They are highlighted as **UNASSIGNED / RETURN**, with a dedicated driver filter and an unassigned-load count.
=======
# rosewell-logistics-portal
>>>>>>> 6acc9e036bc42ac54fc8375305b59bf32f28af67
