# Rosewell Logistics Portal — standalone setup and deployment

This guide deploys this project as a **separate application**. It does not update, replace, or share the existing Rosewell website, GitHub repository, Render Web Service, or PostgreSQL database.

## Architecture to create

- New GitHub repository, for example `rosewell-logistics-portal`.
- New Render PostgreSQL database, for example `rosewell-portal-db`.
- New Render Web Service connected only to the new GitHub repository.
- New Render URL, for example `https://rosewell-logistics-portal.onrender.com` (Render assigns the actual URL; the example name may not be available).

Keep the current production Rosewell site and database unchanged.

## A. Download and extract

1. Download `Rosewell_Logistics_Standalone_Project.zip`.
2. Extract it to a new folder, e.g. `C:\Projects\Rosewell-Logistics-Portal`.
3. Open the inner folder containing `artisan` and `composer.json` in VS Code.
4. Do not copy these files into the old Rosewell repository. Do not reuse its `.git`, `.env`, `vendor`, or database files.

## B. Run locally on Windows / XAMPP

Open a PowerShell terminal in the folder containing `artisan`:

```powershell
php -v
composer -V
where.exe php
```

Use PHP 8.2+ and Composer 2. Check that `pdo_sqlite` is enabled:

```powershell
php -m | findstr /i "pdo_sqlite sqlite3"
```

Create the local environment and database:

```powershell
Copy-Item .env.example .env
New-Item -ItemType File -Force database\database.sqlite | Out-Null
```

Open `.env` and set a unique local admin email/password. Do not use the production site's credentials. Keep the local settings on SQLite:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
DISPATCH_ADMIN_NAME="Rosewell Portal Administrator"
DISPATCH_ADMIN_EMAIL=your-local-admin@example.com
DISPATCH_ADMIN_PASSWORD=Use-A-Unique-Local-Password-Here
```

Install dependencies and initialize the **local SQLite database**:

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open:

- Public pages: `http://127.0.0.1:8000`
- Dispatch login: `http://127.0.0.1:8000/dispatch/login`
- Staff management after admin login: `http://127.0.0.1:8000/dispatch/staff`
- Health: `http://127.0.0.1:8000/up`

This database is separate and starts empty. Add test loads or import a sample spreadsheet to test it. It does not read or copy records from the live portal.

## C. Create a new GitHub repository

1. Sign in to GitHub and choose **New repository**.
2. Name it `rosewell-logistics-portal` (or another available name).
3. Choose Private or Public according to your preference. Private is recommended for a company dispatch portal's source code.
4. Create it **empty**: do not initialize it with README, `.gitignore`, or a license because this project already contains those files.
5. In VS Code, open the extracted standalone project folder and run:

```powershell
git init -b main
git add -A
git status
git commit -m "Initial standalone Rosewell Logistics portal"
git remote add origin https://github.com/YOUR-GITHUB-USERNAME/rosewell-logistics-portal.git
git push -u origin main
```

Replace `YOUR-GITHUB-USERNAME` with your GitHub username. Before committing, verify `.env` is ignored and is not staged:

```powershell
git check-ignore .env
git ls-files .env
```

The second command should print nothing. Never commit `.env`, database files, private Google service-account JSON, passwords, or database URLs.

## D. Create a new Render PostgreSQL database

1. Open the [Render Dashboard](https://dashboard.render.com/).
2. Choose **New + → PostgreSQL**.
3. Give it a separate name such as `rosewell-portal-db`.
4. Choose a region. Use the same region for the new Web Service.
5. Create the database and wait until it is available.
6. Copy its **Internal Database URL** from the database's Connect page. Keep it private. Do not use the existing production database URL.

## E. Create a new Render Web Service

1. In Render choose **New + → Web Service**.
2. Connect GitHub and select the new `rosewell-logistics-portal` repository.
3. Name the service, e.g. `rosewell-logistics-portal`.
4. Select the same region as the new PostgreSQL database.
5. Select **Docker** as the runtime/environment.
6. Set Dockerfile path to `./Dockerfile` and leave Root Directory blank when the Dockerfile is at the repository root.
7. Create the service. Do not select the existing `rosewell-logistics` Web Service.

## F. Configure Environment Variables on the NEW Web Service

Open the new service → **Environment** and add:

```dotenv
APP_NAME="Rosewell Logistics Portal"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GENERATE_A_NEW_UNIQUE_KEY
APP_URL=https://YOUR-NEW-RENDER-SERVICE.onrender.com
APP_TIMEZONE=America/Toronto

DB_CONNECTION=pgsql
DATABASE_URL=PASTE_THE_NEW_DATABASE_INTERNAL_URL

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_LIFETIME=120
CACHE_STORE=file
QUEUE_CONNECTION=sync

LOG_CHANNEL=stderr
LOG_LEVEL=info

DISPATCH_ADMIN_NAME="Rosewell Portal Administrator"
DISPATCH_ADMIN_EMAIL=your-new-admin@example.com
DISPATCH_ADMIN_PASSWORD=Use-A-New-Strong-Password-Here
DISPATCH_EMAIL=dispatch@rosewelllogistics.com
MAIL_MAILER=log

GOOGLE_SHEETS_SPREADSHEET_ID=
GOOGLE_SHEETS_RANGE=Dispatch!A1:O
GOOGLE_SHEETS_CREDENTIALS=storage/app/google/service-account.json
GOOGLE_SHEETS_URL=
```

Generate a fresh production key in the local project terminal with:

```powershell
php artisan key:generate --show
```

Copy the displayed key into the NEW Render service's `APP_KEY` variable. Never reuse the old website's `APP_KEY`. Replace `APP_URL` with the actual new Render URL after Render assigns it. Use a strong unique admin password (12+ characters). Do not paste secrets into GitHub or share screenshots that show their values.

`MAIL_MAILER=log` means quote notification emails are written to the application log, not delivered. To send real email, configure `MAIL_MAILER=smtp`, host, port, username, password, scheme, and `MAIL_FROM_ADDRESS` with your approved mail provider credentials in the **new service's** environment.

Google Sheets is optional. To enable it, use a dedicated spreadsheet/tab for this new portal and configure its spreadsheet ID and private service-account JSON. Do not point it at an operational sheet until you are ready to use this new portal as its owner.

## G. Deploy and initialize the new database

1. Save the Environment changes.
2. Open the new Web Service's **Deploys** page.
3. Deploy the latest commit (Render may deploy automatically after the first push).
4. Watch the logs. The Docker startup script runs:

```bash
php artisan config:clear
php artisan route:clear
php artisan migrate --force
php artisan db:seed --force
php artisan view:cache
```

Because this is a newly created empty database, these migrations create the `users`, `quote_requests`, `dispatch_loads`, and `sessions` tables and add role support. The seeder creates the administrator using the new service's `DISPATCH_ADMIN_*` values.

Do not run `migrate:fresh` or `db:wipe` on any database. They are not needed for first deployment.

## H. Verify the separate deployment

Use the new service URL, not the old production URL:

- `/` — public homepage
- `/dispatch/login` — staff login
- `/dispatch/staff` — staff management (admin only)
- `/up` — Laravel health response

Test the new admin, create a dispatcher account, test the seven-calendar-day dispatcher restriction, and test load create/edit/copy/delete, import/export, quote submissions and Outlook load-number search. The Outlook link opens Outlook Web search in a new tab and requires the browser to be signed into the correct Microsoft 365 mailbox.

## Role rules

- **Admin:** all dates and all dispatch administration features.
- **Dispatcher:** only today and the preceding six calendar days; older records are blocked server-side. Admin-only imports, Google Sheets sync, staff management, bulk delete and clear-board are blocked.
- **Public visitor / user role:** public website only; no dispatch portal access.

## Important separation checklist

- [ ] New GitHub repository (not `krishna-023/Rosewell-logistics`).
- [ ] New Render Web Service (not the existing `rosewell-logistics` service).
- [ ] New Render PostgreSQL database (not the existing production database).
- [ ] New APP_KEY and new administrator credentials.
- [ ] New service URL in APP_URL.
- [ ] `.env` and credentials are not committed to GitHub.
- [ ] Existing Rosewell production website and database have not been modified.


## Invoice status column (added)

The dispatch board now has a separate Invoice status field with these values: Not invoiced, Draft, Sent, Paid, Overdue, Disputed, and Void. It can be set in the Add/Edit Load form and modal, filtered and searched on the board, sorted, and included in TSV/CSV/XLSX exports and Google Sheets imports/exports. Invoice number and Notes are also stored separately. Invoice status is independent of the existing Applied for payment checkbox.

The portal has separate `/dispatch/today` and `/dispatch` views. Today’s Dispatch uses the America/Toronto business date, sorts by SN/sequence ascending by default, and calculates a fresh daily index while retaining the original SN. All Loads is the full historical admin view. Dispatcher access remains limited to the last seven calendar days.

To import the supplied `ROSEWELL DAILY SALES REPORT 2024-2026.xlsx`, sign in as an administrator, open **All Loads** at `/dispatch`, choose the workbook in **Upload spreadsheet**, and click **Upload and import**. Only the `Sales` tab is processed; other tabs are ignored. The source workbook has no Invoice Status column, so new records start as Paid when the remarks explicitly indicate payment received, Sent when an invoice number is present, or Not invoiced otherwise. Review inferred statuses after import. Re-importing matches existing loads and preserves portal invoice statuses.

For an existing local database, run `php artisan migrate` after updating the code. The additive migration adds the invoice_status column with a default of `Not invoiced`; it does not delete existing loads. If Google Sheets is connected and `GOOGLE_SHEETS_RANGE` is explicitly set in `.env`, set it to `Dispatch!A1:O` to cover all 15 portal columns.
