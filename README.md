# Integrated College Management & Student Services Portal
HTML · CSS · JavaScript · jQuery (AJAX) · PHP (PDO) · MySQL

## Technologies
- PHP — backend API and database access (PDO)
- JavaScript and jQuery — frontend interactions and AJAX
- HTML — page structure
- CSS — responsive styling
- SQLite (local default) or MySQL — database

## Files
| File | Purpose |
|---|---|
| index.html | Responsive UI: Dashboard, Admission, Fee Payment, Leave, Profile, Status tabs |
| assets/style.css, assets/app.js | Styling; jQuery validation, tabs, AJAX, dynamic fee calculation |
| api.php | All server logic: server-side validation, prepared statements, INSERT/SELECT/UPDATE/DELETE |
| config.php | Database credentials (edit for your host) |
| schema.sql | Tables, foreign keys, seed courses + demo student `JIT2026001` |

## Run locally (PHP 8)
1. Start the PHP built-in server from this folder: `php -S 127.0.0.1:8080`.
2. Open http://127.0.0.1:8080/index.html and log in with `JIT2026001`.
3. By default, the app uses PDO SQLite and creates `college_portal.sqlite` locally.

To use MySQL instead, set `DB_DRIVER=mysql` and configure `DB_HOST`, `DB_NAME`,
`DB_USER`, and `DB_PASS` in the environment. Import `schema.sql` into that database.

## Deploy (free PHP hosting, e.g. InfinityFree / 000webhost-style hosts)
1. Create a hosting account and a MySQL database in its control panel; note host, DB name, user, password.
2. In phpMyAdmin, select your database and import `schema.sql` (delete the first two lines `CREATE DATABASE` / `USE` — hosts pre-create the DB).
3. Set `DB_DRIVER=mysql` and configure the `DB_*` environment variables with the host's DB details.
4. Upload all files into `htdocs/` via File Manager or FTP.
5. Visit your URL and re-test: admission, payment + receipt, leave, profile update, status views.

## Test checklist
Login · empty/invalid forms · admission -> reference no. · overpayment blocked · receipt · leave end<start blocked · leave cancel (DELETE) · approve/reject demo buttons · profile update · status tables · mobile width.
