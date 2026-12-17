# Upgrading the existing Rosewell Render service

This package is an upgrade to the existing Laravel 12 project. It is intended to keep the existing Render PostgreSQL database and all current loads, quotes and user rows.

## Before replacing source files

1. Create a backup/snapshot of the existing Render PostgreSQL database.
2. Keep the current Render Web Service and PostgreSQL database. Do **not** create a fresh database for this update.
3. Extract the ZIP and copy its project files over your existing repository folder. The archive deliberately omits `.env`, `.git`, `vendor/` and `database/database.sqlite`; these are intentionally not supplied because your local secrets, Git history, dependencies and local database must not be overwritten.
4. Keep your current local `.env` and `.git` folder. Commit the updated source files to the existing GitHub repository.

## Render environment variables

Keep the existing production database variables unchanged:

- `DB_CONNECTION=pgsql`
- `DATABASE_URL` = the existing Render PostgreSQL **Internal Database URL**

Keep the current production `APP_KEY` unchanged. Do not generate a new key during this upgrade; changing it invalidates encrypted cookies and sessions.

Verify these application settings in the Render Web Service environment:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://rosewell-logistics.onrender.com
APP_TIMEZONE=America/Toronto
DISPATCH_ADMIN_NAME="Rosewell Administrator"
DISPATCH_ADMIN_EMAIL=the-existing-admin-email
DISPATCH_ADMIN_PASSWORD=a-new-unique-password-of-at-least-12-characters
DISPATCH_EMAIL=dispatch@rosewelllogistics.com
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

Use the real administrator email that matches the existing administrator row in the database. Set a new strong administrator password in Render; the deployment seeder ensures the configured administrator account and password. Never put real passwords, database URLs, APP_KEY values or Google service-account credentials in this ZIP or GitHub.

## Deploy

From your existing project folder:

```powershell
git add .
git commit -m "Add role-based dispatch access and Rosewell 3D redesign"
git push origin main
```

Render will build and deploy from GitHub. The existing `docker/render-entrypoint.sh` runs `php artisan migrate --force` and `php artisan db:seed --force` on startup. The new migration only adds a `role` column to `users`; it does not drop or recreate the loads, quotes, users or sessions tables. Existing users default to `dispatcher`, and the email configured in `DISPATCH_ADMIN_EMAIL` is promoted to `admin`.

**Never run `php artisan migrate:fresh`, `db:wipe`, or delete the Render PostgreSQL database for this upgrade.** Those commands are destructive and are not needed.

## Roles

- **Admin**: all active loads across all dates; create/edit/copy/delete; bulk deletion and clear-board; import/export; Google Sheets controls; staff management.
- **Dispatcher**: only loads dated today and the preceding six calendar days in the Toronto application timezone. The same limit applies to search results, status/payment changes, create/edit dates, single-record access, bulk status/payment and exports. Historical load IDs outside the window return 404. Imports, Google Sheets synchronization, bulk delete, clear-board and staff management are admin-only.
- **User**: public pages only. The public website remains open to visitors without a login; a `user` role cannot enter `/dispatch`.

An admin can add or update accounts at `/dispatch/staff`. New dispatcher passwords require at least 12 characters. The configured `DISPATCH_ADMIN_EMAIL` account remains the deployment-managed administrator.

## Outlook email-chain search

Each load with a load number shows **Email chain ↗**. It opens Outlook Web in a new tab with that load number in the search query. The browser must already be signed into the Rosewell Microsoft 365 mailbox. Outlook supports keyword searching in its web interface, but Microsoft does not expose a stable public API contract for browser search deep links; if Microsoft changes the web-app route, this link may need an update. Existing new-email, calendar and desktop email links remain available.

## Post-deploy checks

1. Confirm the Render deploy is live and `/up` returns OK.
2. Sign into `/dispatch` with the configured administrator. Verify older existing loads remain visible.
3. Open **Manage staff** and create a dispatcher account.
4. Sign in with that dispatcher account and confirm only the last seven calendar days are visible. Try a historical load URL directly; it should return 404.
5. Confirm a dispatcher cannot open `/dispatch/staff`, import spreadsheets, sync Google Sheets or clear the board.
6. Open **Email chain** from a load row and verify Outlook opens in a new tab with the load number searched.
7. Test create, edit, copy, status, payment, delete/undo, filtered exports and the existing quote form.
