# Deploying on the company's local server (LAN)

The system runs on **one server inside the company network**. Employees only need a **browser** (Chrome/Edge/Firefox) on their PC or phone. Nothing is loaded from the Internet (Bootstrap, icons, calendar and charts are local files), so it keeps working if the Internet is down.

```
 Employee PCs / phones ──(company LAN or Wi-Fi)──►  Server  (web server + PHP + MySQL)
        browser: http://secretary.company.local        └─ project folder, database, uploaded files, backups
```

## 1. Decide the address

| Option | How | Notes |
|---|---|---|
| **IP address** | Give the server a **fixed IP** (static, or a DHCP reservation in the router), e.g. `192.168.1.50`. Employees open `http://192.168.1.50` | Simplest. Never use a changing DHCP address. |
| **Company DNS name** | Add an `A` record `secretary.company.local → 192.168.1.50` in your DNS server / Active Directory / router's local DNS | Best: employees remember a name. |
| **hosts file** | On every PC add the line `192.168.1.50  secretary.company.local` to `C:\Windows\System32\drivers\etc\hosts` | Only if you have no DNS. |

Put the chosen address in `.env` as `APP_URL=http://secretary.company.local`. It is used for links created by scheduled jobs (reminders), so it must be the address employees really use.

## 2. Install the software on the server

**Windows server (easiest: Laragon)** — install *Laragon Full* (Apache + PHP 8.2 + MySQL + Composer). Enable the PHP extensions `mbstring, openssl, pdo_mysql, zip, fileinfo, xml, curl, intl` (Laragon has them on by default).

**Ubuntu server** — run `deploy/linux/install-ubuntu.sh` (installs Nginx, PHP 8.2, MySQL, Composer, creates the database, configures everything). Read it first and change the database password.

Requirements: PHP **8.2+**, MySQL 8 / MariaDB 10.6+ (or SQLite for a small test), PHP extensions `mbstring xml zip curl pdo_mysql fileinfo openssl`.

## 3. Put the project on the server

1. Copy the project folder to `C:\laragon\www\secretary` (Windows) or `/var/www/secretary` (Linux).
2. In that folder run:
   ```
   composer install --no-dev --optimize-autoloader     (needs Internet once; or copy the vendor/ folder from another machine)
   copy .env.example .env                              (Linux: cp .env.example .env)
   ```
3. Edit `.env`: `APP_URL`, `DB_*` (create an empty database first, e.g. `secretary`), keep `APP_ENV=production` and `APP_DEBUG=false`.
4. ```
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Linux only: `chown -R www-data:www-data storage bootstrap/cache`.

First login: employee number **`10000`**, password **`admin`** → change the password immediately (Users → edit).

## 4. Web server

The document root **must be the `public` folder**.

- Apache: use `deploy/apache/secretary.conf` (set the paths, `AllowOverride All`, enable `mod_rewrite`), restart Apache.
- Nginx: use `deploy/nginx/secretary.conf`, then `nginx -t && systemctl reload nginx`.
- Uploads: in `php.ini` set `upload_max_filesize = 20M` and `post_max_size = 25M`.

`php artisan serve --host=0.0.0.0 --port=8080` also works for a **quick test** (`deploy/windows/quick-start-server.bat`) but is not meant for daily use.

## 5. Let the other computers reach the server

1. **Firewall on the server** — allow inbound TCP 80 **from the LAN only**.
   - Windows: run `deploy/windows/open-firewall.bat` as Administrator (Domain/Private profiles only).
   - Ubuntu: `sudo ufw allow from 192.168.1.0/24 to any port 80 proto tcp`
2. **Check from the server:** open `http://localhost/up` → page says OK.
3. **Check from another PC:** `ping 192.168.1.50`, then open `http://192.168.1.50/up`, then `http://secretary.company.local`.
4. **Phones:** they must be on the company Wi-Fi (not a guest network that isolates devices) or reach the server through your VLAN/VPN rules.
5. **Never publish the server on the Internet** (no port-forwarding in the router). If staff need access from home, use a VPN.

## 6. Scheduled jobs (reminders + daily backup)

The system needs one scheduler running **every minute**:

- Linux: copy `deploy/linux/secretary-cron` to `/etc/cron.d/secretary`.
- Windows: edit the paths in `deploy/windows/run-scheduler.bat`, then run `deploy/windows/create-scheduler-task.bat` as Administrator.

Without it there are **no appointment/task reminders and no automatic backup**. Check `storage/logs/scheduler.log` (Windows) after a few minutes.

## 7. Backups (important)

- The daily backup runs twice a day at the times in `SECRETARY_BACKUP_TIMES` (default `08:00,16:00`). It contains the database **and** the uploaded files. To change the times, edit `SECRETARY_BACKUP_TIMES` in `.env` (comma-separated 24h times) — the schedule is in `routes/console.php`, the key in `config/secretary.php` (`backup_times`).
- Set `SECRETARY_BACKUP_PATH` to **another disk or a network share** (e.g. `D:\Backups\secretary` or `/mnt/nas/secretary`), not the same disk as the server.
- Manual backup / download / delete: menu **Backups** (admin) or `php artisan secretary:backup`.
- Restore (replaces ALL current data): `php artisan secretary:restore backup-YYYYMMDD-HHMMSS.zip`
- **Test a restore** on another machine at least once. Copy backups off the server regularly (USB/NAS/cloud) — a backup on the same disk does not protect against disk failure.

## 8. HTTPS on the LAN (optional)

Plain HTTP is acceptable inside a closed office network. If you want HTTPS: create a certificate for `secretary.company.local` with your internal CA (or `mkcert`), configure it in Apache/Nginx, set `APP_URL=https://secretary.company.local` and `SESSION_SECURE_COOKIE=true`, and install the CA certificate on the PCs.

## 9. Security checklist

- [ ] Admin password changed; one real admin account per administrator.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] Database user is **not** `root`; strong password.
- [ ] Firewall limited to the LAN; no router port-forwarding.
- [ ] Backups stored on a different disk + copied off the server; restore tested.
- [ ] Windows/Linux, PHP and MySQL updated regularly.
- [ ] Only a few people have **Backups**, **Roles**, **Departments** and **Users → grant permissions**.

## 10. Updating to a new version

1. Take a backup (Backups page).
2. Replace the project files with the new version. **Keep** `.env`, `storage/` and `vendor/` (delete files that no longer exist in the new version — do not just copy over).
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan migrate --force` then `php artisan db:seed --force`
5. `php artisan optimize:clear` then `php artisan config:cache && php artisan route:cache && php artisan view:cache`

## 11. Troubleshooting

| Problem | Check |
|---|---|
| Works on the server, not from other PCs | Firewall rule; server bound to the LAN address (not only 127.0.0.1); correct IP/DNS name; PC and server on the same network/VLAN; `ping` works. |
| Page opens but no styling/icons | `APP_URL` wrong or document root is not `public`; clear browser cache; run `php artisan view:clear`. |
| `View path not found` / `Please provide a valid cache path` | The folders `storage/framework/{views,cache/data,sessions}`, `storage/logs`, `storage/app/private`, `bootstrap/cache` are missing (empty folders are lost when copying/zipping). Create them (Windows: `mkdir storage\framework\views storage\framework\cache\data storage\framework\sessions storage\logs storage\app\private bootstrap\cache`; Linux: `mkdir -p storage/framework/{views,cache/data,sessions} storage/logs storage/app/private bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache`). |
| 500 error | Missing `.env` / `APP_KEY`; `storage` and `bootstrap/cache` not writable; see `storage/logs`. |
| 403/404 on every page except `/` | `mod_rewrite` disabled / `AllowOverride All` missing (Apache); `try_files` line missing (Nginx). |
| Times are 2-3 hours off | `APP_TIMEZONE=Africa/Cairo`, then `php artisan config:cache`; check the server clock. |
| No reminders / no backups | The scheduler (section 6) is not running. |
| Upload fails | `upload_max_filesize`, `post_max_size`, Nginx `client_max_body_size`. |
| WhatsApp buttons do nothing | They open WhatsApp on the **user's** device — it needs the Internet there (not on the server). |
| Cannot log in after a restore | Restore replaces the users table with the backup's users. |
