# Deploy to Hostinger

> Since 18 Nov 2026 the live site runs on the KVM VPS. **Automatic posting** (the daily news bot, task B25) is set up there once with `docs/AUTOPOST.md`; after that, deploying new code also updates its importer (`backend/app/cli/import-articles.php`).

`live/` (built by `npm run build:live`, checked by `npm run verify:live`) has two folders. Nothing is shared between them: every picture, stylesheet, script and font is in `frontend/`; all code and the server's own data are in `backend/`.

```
live/
├─ frontend/   → upload INTO public_html
│   ├─ index.php, .htaccess
│   ├─ assets/     CSS, JS, fonts, logo, the admin's CSS + JS
│   ├─ uploads/    pictures (the admin adds them here)
│   └─ favicon.ico, apple-touch-icon.png, site.webmanifest
└─ backend/    → upload NEXT TO public_html, as a folder called "backend"
    ├─ app/        all PHP code, views, migrations; config.php (you make it, step 3)
    └─ storage/    page cache, sign-in sessions, backups (the site writes here)
```

On Hostinger the two sit side by side, for example:

```
/home/u123456789/domains/globalarmspost.com/
├─ public_html/   ← the contents of live/frontend/
└─ backend/       ← the contents of live/backend/
```

`public_html/index.php` finds the code in `../backend/`, so the folder must be called `backend` and sit next to `public_html`. Visitors can only reach `public_html`: the code, `config.php` (database password), backups and sessions can never be downloaded.

## The ZIPs (the easy way)

`npm run zips` (in `git/`, after `npm run build:live`) writes two files to `Claude outputs/Upload to server/` (the one upload folder, owner 2026-12-04: its older ZIPs are removed first, so it only holds the newest pair; the live site is on the VPS now, see `HOW TO UPLOAD.txt` there):

- `globalarmspost-frontend-<commit>.zip`: unzip it **inside** `public_html` (code files, assets and `uploads/` with every picture).
- `globalarmspost-backend-<commit>.zip`: unzip it **next to** `public_html` (it holds the folder `backend/`: the code and `storage/site.sqlite`, the database with every story, category, tag, author and the admin account made on the local site).

They are the content of `live/`, so they always carry the latest stories (owner's hard rule, 2026-11-14). With the ZIPs the site runs on **SQLite**: in step 4 keep the SQLite part of `config.sample.php` (the database is already in `backend/storage/site.sqlite`), and skip step 2 and step 7 (the admin you made with `npm run admin` is already in the database). Moving the stories into MySQL instead is not built yet.

## Steps

1. **PHP**: hPanel → Advanced → PHP Configuration: PHP 8.1 or newer, with the extensions `pdo_mysql`, `gd`, `zip`, `mbstring`, `dom`, `fileinfo` (Hostinger has them on by default).
2. **Database**: hPanel → Databases → MySQL Databases: make a database and a user (write down the database name, user and password).
3. **Upload** (File Manager or FTP):
   - everything inside `live/frontend/` into `public_html/` (the hidden `.htaccess` too);
   - make a folder `backend` next to `public_html`, and upload everything inside `live/backend/` into it.
4. **Config**: in `backend/app/`, copy `config.sample.php` to `config.php` and fill in the MySQL part (`'driver' => 'mysql'`, `host` = `localhost`, `name`, `user`, `pass`). Keep `'debug' => false`.
5. **Tables**: run the migrations once:
   - with SSH: `php ~/domains/globalarmspost.com/backend/app/cli/migrate.php` (it says which migrations ran);
   - without SSH: hPanel → Advanced → Cron Jobs → a "PHP" job with the same path, set to run once in the next minute; remove the cron job after it ran.
6. **HTTPS**: hPanel → Security → SSL: turn on the free certificate. `.htaccess` already sends every visitor to https.
7. **First admin**: there is no setup page on the web (nobody on the internet can make an admin). With the ZIPs the admin you made on the local site (`npm run admin`) is already in the database. Otherwise make it on the server: with SSH `php ~/domains/globalarmspost.com/backend/app/cli/create-admin.php you@example.com "Your Name"` (type a password of 10+ characters, or press Enter for a strong one shown once); `--reset` gives an account a new password. Then sign in at `https://globalarmspost.com/admin`.
8. **Settings** (`/admin/settings`): set the **Site address** to exactly the form you want people and Google to see (`https://www.globalarmspost.com` or `https://globalarmspost.com`; point the other one at it in hPanel → Domains → Redirects), the site name, tagline and time zone.
9. **Check**: the admin dashboard's server check must show every line green (PHP, Database (MySQL), Uploads folder, Storage folder, GD, HTTPS).
10. **Backup**: after the stories are in, `/admin/backup` → "Make a backup now" → Download, and keep the file somewhere private (it holds the user accounts).

## Updating later

Build and check `live/` from the new commit, then upload `live/frontend/` over `public_html/` and `live/backend/` over `backend/`. Never overwrite the server's own data: `backend/app/config.php`, `backend/storage/` and `public_html/uploads/`. After launch, stories are added in the real admin on the server; a later backend ZIP is uploaded **without** `storage/site.sqlite` (that would replace the server's database with the local one, and its admin sign-in): `npm run zips:no-db` makes `globalarmspost-backend-<commit>-no-database.zip`. Hostinger's File Manager refuses (**403 Forbidden**) every extract in the folder that holds `public_html` and `backend`, so the no-database backend ZIP holds `app/` and `storage/` with no outer folder: upload it **into `backend/`** and extract it there (folder name empty or `.`, destination `/files/backend/`, **Overwrite existing files** ticked). The frontend ZIP: into `public_html/`, extracted the same way (destination `/files/public_html/`). Then `php ~/domains/globalarmspost.com/backend/app/cli/migrate.php` over SSH (`ssh -p 65002 <user>@<server>` from hPanel → SSH Access). The ZIPs are written as on Linux (files 644, folders 755): Hostinger's File Manager refused the old Windows-style ZIPs (files 666) with "403 Forbidden". Run step 5 (migrations) again when a commit adds a migration; the PROJECT_LOG entry says so.

**Stories from the local site to the server** (the server keeps its own database and sign-in): on the PC `php -d extension=pdo_sqlite scripts/export-stories.php --featured` (or story numbers) writes `Claude outputs/stories-<date>.json`; upload the frontend ZIP first if the stories have new pictures, upload the JSON into `backend/`, then over SSH `php ~/domains/globalarmspost.com/backend/app/cli/import-stories.php ~/domains/globalarmspost.com/backend/stories-<date>.json` (add `--dry-run` to see first). It only adds stories (a story already there is only ticked Featured when the file says so) and reports a missing picture file; accounts and settings are never touched.
