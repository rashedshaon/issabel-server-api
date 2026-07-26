# Issabel Server API

## 1. Project Overview

Issabel Server API is a Laravel 8 application providing authenticated, asynchronous click-to-call, recorded voice call (RVC), and DTMF callback/CSAT workflows. It uses a native PHP Asterisk Manager Interface (AMI) client, database queues, a separate AMI event listener, signed webhooks, and a Blade/Bootstrap administration panel.

The application never modifies Issabel database tables. It does not install or overwrite Asterisk configuration automatically. PHP 7.4 and Laravel 8 are end-of-life; isolate this service, restrict network access, monitor dependencies, and plan a separately tested upgrade.

## 2. Supported Server Environment

- PHP 7.4.33 at `/usr/bin/php`; Composer resolves against platform `7.4.33`.
- Laravel Framework `8.83.29` pinned in `composer.lock`.
- MariaDB 10.3.39 with InnoDB and `utf8mb4`.
- Apache with `mod_alias`, `mod_rewrite`, `mod_headers`/`SetEnvIf`, and authorization support.
- Issabel/Asterisk already installed; AMI is expected on `127.0.0.1:5038`.
- No Redis, Docker, ARI, PHP upgrade, or MariaDB upgrade is required.

## 3. Application Architecture

HTTP requests authenticate a hashed bearer token, validate client IP/rate limits, and create an idempotent `call_requests` row. A database queue worker prepares audio and sends a fixed AMI Originate action. The independent `asterisk:listen` process correlates AMI events using RequestUUID, ActionID, Uniqueid, and Linkedid. Final results enqueue signed webhook delivery; HTTP requests never wait for a call to finish.

Queues are `telephony`, `audio`, `webhooks`, and `default`. Audio moves through `storage/app/telephony/source`, `storage/app/telephony/converted`, then the configured Asterisk custom-sounds directory. Remote URLs are never passed to Asterisk.

## 4. API Workflows

All `/api/v1` endpoints require `Authorization: Bearer TOKEN`.

- `POST /api/v1/calls/click-to-call`: supports `extension` and legacy `extesion`; validates an active extension and caller-ID mapping, then uses the fixed `legacy_blast` AMI structure: `SIP/BLAST/ag-{extension}-{phone}` into `FOR-BLAST`, extension `bl-{caller_id}-{phone}`.
- `POST /api/v1/calls/rvc`: accepts an optional numeric `caller_id` (1-32 digits), falling back to the configured default; securely downloads/validates/converts audio, calls the destination, plays audio after answer, and finalizes by AMI UserEvent.
- `POST /api/v1/calls/dtmf-callback`: accepts an optional numeric `caller_id` (1-32 digits), falling back to the configured default; supports `callback_extension` and legacy `callback_extesion`, captures one digit, enforces the input timeout, applies `can_retry`, and optionally dials the callback extension.
- `GET /api/v1/calls/{request_uuid}` and `GET /api/v1/calls/external/{type}/{id}` return client-scoped status.
- `GET /health` exposes only basic application/database status.

The unique key `(api_client_id, external_id, type)` prevents duplicate calls. Accepted requests return 202; duplicates return the existing record with 200.

## 5. Directory Structure

```text
app/Telephony/Ami/       Native AMI socket, framing, action builder, listener
app/Services/Audio/      Download, validation, conversion, Asterisk storage
app/Services/Webhook/    Payload, signing, dispatch
app/Jobs/                Database-queued work
resources/views/admin/   Blade/Bootstrap administration panel
deployment/              Apache, Asterisk, Supervisor, cron, env, scripts
postman/                 Importable Collection v2.1 and environment
storage/app/telephony/   Non-public working audio
tests/                   Live-PBX-free automated tests and fakes
```

## 6. Local Installation

Commands marked **[Laravel only]** do not touch Issabel or Asterisk.

```bash
cd /path/to/issabel-server-api
composer install
cp .env.example .env
php artisan key:generate
```

Configure a separate development database, then run:

```bash
php artisan migrate
php artisan admin:create
php artisan serve
```

The committed dependency lock is resolved as PHP 7.4.33 even if development uses a newer CLI. Do not run an unconstrained Composer update on production.

## 7. Production Installation

First run the read-only discovery commands in sections 9–15. Then **[Laravel only]**:

```bash
cd /var/www/html
git clone https://github.com/rashedshaon/issabel-server-api.git
cd issabel-server-api
composer check-platform-reqs --no-dev
composer install --no-dev --optimize-autoloader --no-interaction
cp deployment/env/.env.production.example .env
chmod 600 .env
php artisan key:generate
php artisan migrate --force
php artisan admin:create
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Do not clone over an existing Issabel directory. The required target is exactly `/var/www/html/issabel-server-api`.

## 8. MariaDB Database Creation

**[Modifies MariaDB; backup/authorize first]** Log in as a database administrator and create only the new database/account:

```sql
CREATE DATABASE issabel_server_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'issabel_server_api'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_A_LONG_RANDOM_PASSWORD';
GRANT ALL PRIVILEGES ON issabel_server_api.* TO 'issabel_server_api'@'127.0.0.1';
FLUSH PRIVILEGES;
```

No Issabel schema or table is queried or changed. Migrations avoid enums and database-specific JSON functions.

## 9. Environment Configuration

Copy `deployment/env/.env.production.example`; fill database, AMI, and webhook secrets locally. Never commit `.env`. Production requires `APP_DEBUG=false`, `QUEUE_CONNECTION=database`, and `APP_URL=https://server.automationsbd.com:2025/issabel-server-api`.

Read-only discovery:

```bash
/usr/bin/php -v
composer --version
/usr/bin/php -m
```

Environment values bootstrap configuration. Sensitive settings saved in the panel are Laravel-encrypted and masked, but deployment secrets should remain in `.env` with mode 600.

## 10. Apache Subdirectory Configuration

Option A — Apache Alias (**recommended; modifies Apache; back up first**):

```bash
apachectl -S
apachectl -M
cp /path/to/active/apache.conf /path/to/active/apache.conf.backup.$(date +%F-%H%M%S)
cp deployment/apache/issabel-server-api.conf.example /etc/httpd/conf.d/issabel-server-api.conf
apachectl configtest
```

On Debian-family systems the destination may be `/etc/apache2/conf-available/`. Inspect `apachectl -S`; do not guess. After a successful config test, **[reloads Apache configuration]**:

```bash
systemctl reload httpd
# or, only if discovery showed apache2:
systemctl reload apache2
```

The Alias exposes only `public/`, preserves Issabel’s existing root, and forwards `Authorization`. Option B is the defensive root `.htaccess` fallback when Apache configuration cannot be changed. It denies project internals and rewrites to `public/`; it is less desirable than the Alias. Never modify Issabel’s root `index.php`.

## 11. Required PHP Extensions

Read-only verification:

```bash
/usr/bin/php -m | grep -E 'ctype|curl|fileinfo|json|mbstring|openssl|PDO|pdo_mysql|tokenizer|xml'
composer check-platform-reqs --no-dev
```

Install missing PHP 7.4 extension packages from the server’s existing trusted repository only. Do not upgrade system PHP.

## 12. AMI User Configuration

Read-only discovery:

```bash
asterisk -rx "manager show settings"
ss -lntp | grep 5038
```

**[Modifies Asterisk; backup first]**:

```bash
cp -a /etc/asterisk/manager_custom.conf /etc/asterisk/manager_custom.conf.backup.$(date +%F-%H%M%S)
vi /etc/asterisk/manager_custom.conf
```

Add the reviewed contents of `deployment/asterisk/manager_custom.conf.example` with a new long random secret matching `.env`. Keep `permit` loopback-only and block 5038 at the firewall. **[Reloads AMI configuration, not Asterisk process]**:

```bash
asterisk -rx "manager reload"
asterisk -rx "manager show user issabel_server_api"
timeout 3 bash -c '</dev/tcp/127.0.0.1/5038' && echo connected
php artisan asterisk:test-connection
```

To test authentication manually without recording the secret in shell history, use `telnet 127.0.0.1 5038`, enter an AMI Login frame interactively, then Logoff.

## 13. Asterisk Dialplan Configuration

Run all read-only compatibility checks before installing:

```bash
asterisk -V
asterisk -rx "core show version"
asterisk -rx "core show applications"
asterisk -rx "core show application Read"
asterisk -rx "core show application Playback"
asterisk -rx "core show application Dial"
asterisk -rx "manager show settings"
asterisk -rx "dialplan show FOR-BLAST"
asterisk -rx "sip show peer BLAST"
asterisk -rx "pjsip show endpoints"
```

**[Modifies Asterisk; backup first]**:

```bash
cp -a /etc/asterisk/extensions_custom.conf /etc/asterisk/extensions_custom.conf.backup.$(date +%F-%H%M%S)
cp deployment/asterisk/extensions_issabel_server_api.conf.example /etc/asterisk/extensions_issabel_server_api.conf
printf '\n#include extensions_issabel_server_api.conf\n' >> /etc/asterisk/extensions_custom.conf
asterisk -rx "dialplan reload"
```

**[Reloads dialplan only]**. Verify:

```bash
asterisk -rx "dialplan show issabel-api-outbound"
asterisk -rx "dialplan show issabel-api-rvc"
asterisk -rx "dialplan show issabel-api-dtmf"
asterisk -rx "dialplan show issabel-api-callback"
```

If the trunk uses PJSIP or a custom Issabel outbound context, review and adapt only the example’s fixed outbound Dial lines after discovery. Never accept a context/channel/application from API input.

## 14. Existing FOR-BLAST Verification

The fully implemented click strategy depends on the existing `BLAST` peer and `FOR-BLAST` context. These commands are **read-only**:

```bash
asterisk -rx "dialplan show FOR-BLAST"
asterisk -rx "sip show peer BLAST"
asterisk -rx "core show channels"
```

Confirm that `SIP/BLAST/ag-{extension}-{phone}` and `bl-{caller_id}-{phone}` still implement extension-first behavior and bridging. This project does not create or overwrite `FOR-BLAST`. If verification fails, keep AMI disabled until the PBX administrator repairs the legacy dependency.

## 15. Audio Tool Installation and Verification

Read-only:

```bash
ffmpeg -version
sox --version
php artisan audio:test
```

At least one configured binary must exist. If neither exists, install a PHP-7.4-independent ffmpeg or sox package from the operating system’s existing trusted repositories after change approval; do not upgrade PHP, MariaDB, Issabel, or Asterisk. Set the exact binary path in `.env`. Conversion uses argument arrays without shell interpolation and produces mono 8 kHz 16-bit WAV.

## 16. Asterisk Audio Directory Permissions

Discover accounts first (**read-only**):

```bash
ps aux | grep -E 'httpd|apache2'
stat -c '%U:%G' /var/www/html
getent passwd apache
getent passwd www-data
getent passwd asterisk
```

**[Modifies filesystem permissions]** Create a dedicated directory and grant the selected Laravel worker account write access via a shared group or ACL. Example only, after replacing discovered names:

```bash
install -d -o asterisk -g asterisk -m 0770 /var/lib/asterisk/sounds/custom/issabel-server-api
setfacl -m u:DISCOVERED_LARAVEL_WORKER:rwx /var/lib/asterisk/sounds/custom/issabel-server-api
setfacl -d -m u:DISCOVERED_LARAVEL_WORKER:rwx /var/lib/asterisk/sounds/custom/issabel-server-api
```

Do not make `/var/lib/asterisk/sounds` world-writable.

## 17. Laravel Database Queue Setup

`QUEUE_CONNECTION=database` is mandatory. **[Laravel database only]**:

```bash
php artisan migrate --force
php artisan queue:failed
```

The migration includes `jobs` and Laravel’s `failed_jobs`. Monitor queue depth with `php artisan app:health`.

## 18. Queue Worker Setup

Review `deployment/supervisor/issabel-server-api-worker.conf.example`, replace `DISCOVER_WEB_USER`, and **[modifies Supervisor configuration]**:

```bash
cp deployment/supervisor/issabel-server-api-worker.conf.example /etc/supervisord.d/issabel-server-api-worker.ini
supervisorctl reread
supervisorctl update
supervisorctl status
```

For systemd, create a service with `User=DISCOVERED_USER`, `WorkingDirectory=/var/www/html/issabel-server-api`, and `ExecStart=/usr/bin/php artisan queue:work database --queue=telephony,audio,webhooks,default --sleep=2 --tries=3 --timeout=300`; enable and start it only after review.

Code deploy বা configuration change-এর পরে worker restart করতে হবে:
php artisan queue:restart
or
systemctl restart issabel-server-api-worker

## 19. AMI Listener Setup

The listener must be separate from queue workers. Review `deployment/supervisor/issabel-server-api-ami.conf.example`, replace the user, then:

```bash
cp deployment/supervisor/issabel-server-api-ami.conf.example /etc/supervisord.d/issabel-server-api-ami.ini
supervisorctl reread
supervisorctl update
supervisorctl status issabel-server-api-ami
```

Systemd alternative: use the same working directory/user and `ExecStart=/usr/bin/php artisan asterisk:listen`, `Restart=always`, and `RestartSec=5`.

Useful commands:

```bash
systemctl restart issabel-server-api-ami
systemctl stop issabel-server-api-ami
systemctl start issabel-server-api-ami
systemctl status issabel-server-api-ami --no-pager -l
journalctl -u issabel-server-api-ami -f

Code বা .env change করলে:

systemctl restart issabel-server-api-ami
```

## 20. Laravel Scheduler Setup

Review `deployment/cron/laravel-scheduler.example`, replace the user, and add it using the server’s normal cron configuration. **[Modifies cron]**:

```bash
php artisan schedule:list
cp deployment/cron/laravel-scheduler.example /etc/cron.d/issabel-server-api
```

The scheduled cleanup removes expired Laravel working audio; it does not alter Issabel data.

## 21. Admin User Creation

**[Laravel database only]**:

```bash
cd /var/www/html/issabel-server-api
php artisan admin:create
```

The command prompts for name, email, and a 12+ character password. No production password is seeded.

## 22. Backend Access

Open `https://server.automationsbd.com:2025/issabel-server-api/admin`. Authentication is session-based with CSRF, password hashing, login throttling, active status, audit logging, and password-reset support when mail is configured. Roles are Super Administrator, Administrator, and read-only Report Viewer.

## 23. API Token Creation

In **API clients & tokens**, create a client, set its IP/CIDR allow-list and per-minute limit, then generate a token. The raw `isa_...` token is displayed once. Only its SHA-256 hash and prefix are stored. Tokens can expire, be revoked, or replaced; last-used IP/time is recorded.

`isa_9d5553f413876ec818cf0f12563e1c82e84651fce66d3d2b6ee344f8b3eff905`

## 24. Webhook Configuration

Configure a default endpoint or client-specific endpoint in **Webhook settings**. Client-specific configuration has priority. Use HTTPS and a long secret. Delivery headers are `X-Issabel-Event`, `X-Issabel-Event-ID`, `X-Issabel-Timestamp`, and `X-Issabel-Signature`; the signature is HMAC-SHA256 over `timestamp + "." + raw_json_body`. Delivery is queued, deduplicated per finalization, truncated in logs, and retried exponentially. Private destinations are blocked unless the explicit security override is enabled.

## 25. Postman Testing

Import both files from `postman/`, select the environment, and set `access_token`. The collection saves `request_uuid`, checks status/JSON/success, and includes invalid, unauthorized, and idempotency examples.

## 26. Click-to-Call Testing

First configure extension `101` and an active caller ID. Use a test destination authorized by the PBX owner. Observe read-only logs/channels:

```bash
php artisan queue:work database --queue=telephony --once
asterisk -rx "core show channels"
tail -f storage/logs/laravel-$(date +%F).log
```

POST the Postman click request. Expect 202, then verify extension rings first, the destination is not called before extension answer, AMI events update status, and one final webhook is recorded.

## 27. RVC Testing

Use a small public HTTPS audio file from an allowed domain. Verify `audio:test`, sounds-directory permissions, and worker status, then send the RVC request. Confirm a hashed reusable asset, 8 kHz mono WAV, answer-before-playback behavior, final duration, and webhook.

## 28. DTMF Callback Testing

Send the full DTMF request with `can_retry=2`. Test no input, matching input, and invalid digits. Confirm no input ends immediately; invalid input has one initial attempt plus two retries; matching input optionally plays success audio and calls only a configured callback extension.

## 29. Production Health Check

Read-only/application diagnostics:

```bash
php artisan app:health
php artisan asterisk:test-connection
php artisan asterisk:diagnose
php artisan audio:test
curl --fail --silent https://server.automationsbd.com:2025/issabel-server-api/health
```

`deployment/scripts/health-check.sh` combines these. Public health output intentionally excludes versions, paths, credentials, and PBX details.

## 30. Logs and Troubleshooting

- Laravel: `storage/logs/laravel-YYYY-MM-DD.log`.
- Supervisor worker/listener logs: configured under `storage/logs/`.
- Queue: `php artisan queue:failed`, `php artisan queue:retry ID`.
- Routes/config: `php artisan route:list`, `php artisan config:show telephony` (never copy secret output).
- AMI: `php artisan asterisk:diagnose`; verify loopback, user permissions, and manager reload.
- Audio: verify MIME, size/domain policies, fixed binary paths, and target ACL.
- Webhooks: inspect the delivery panel and use the manual resend button.

Never log bearer tokens, AMI passwords, webhook secrets, full request payloads containing secrets, or raw AMI Login responses.

## 31. Security Checklist

`composer audit` currently reports Laravel 8 as affected by signed-URL path confusion, CRLF email validation, and file-validation advisories. This application does not define signed routes or accept Laravel-managed file uploads; audio uses independent MIME/content validation, and email input rejects CR/LF/NUL before framework validation. SwiftMailer remains an abandoned transitive dependency of Laravel 8. These are compensating controls, not framework security support; upgrading requires a separately tested server/runtime change.

- [ ] `APP_DEBUG=false`; `.env` mode 600 and untracked.
- [ ] Apache Alias exposes only `public/`; root/internal paths return 403/404.
- [ ] HTTPS is valid and bearer `Authorization` reaches PHP.
- [ ] AMI is loopback-only with a dedicated least-privilege account; 5038 is not public.
- [ ] API clients use IP allow-lists, expiry, least rate limit, and revocable tokens.
- [ ] Only configured extensions/caller IDs and validated phone patterns are used.
- [ ] Audio/webhook SSRF controls remain enabled; allowed domains are narrow.
- [ ] Asterisk sound permissions are scoped to the custom directory.
- [ ] Database account accesses only `issabel_server_api`.
- [ ] Backups, logs, dumps, audio, tokens, and customer numbers are not committed.
- [ ] EOL PHP/Laravel compensating controls and an upgrade plan are documented.

## 32. Deployment Procedure

1. **[Read-only]** discover PHP, Composer, MariaDB, Apache user/modules, Asterisk version/apps, AMI, `FOR-BLAST`, BLAST peer, audio tools, and filesystem ownership.
2. Back up any Apache/Asterisk file before changes.
3. Create the separate MariaDB database/user.
4. Clone/install Laravel; configure `.env`; migrate; create admin.
5. Create scoped storage/sounds permissions.
6. Install/test the Apache Alias; reload Apache only after `configtest` and approval.
7. Install the AMI user; `manager reload`; test authentication.
8. Review/install the dialplan include; `dialplan reload`; verify contexts.
9. Install workers, listener, and scheduler.
10. Run health checks, tests, then controlled click/RVC/DTMF calls.

The provided `deployment/scripts/deploy.sh` supports `DRY_RUN=1` and never modifies/restarts Apache or Asterisk.

## 33. Git Pull Update Procedure

Back up first, inspect changes, and require a clean worktree:

```bash
cd /var/www/html/issabel-server-api
git status --short
deployment/scripts/backup.sh
git fetch origin
git log --oneline HEAD..origin/main
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Use `DRY_RUN=1 deployment/scripts/update.sh` for a preview. No PHP/MariaDB upgrade or Asterisk/Apache restart is performed.

## 34. Rollback Procedure

Application code rollback should normally revert the bad commit, not erase the worktree:

```bash
cd /var/www/html/issabel-server-api
deployment/scripts/backup.sh
deployment/scripts/rollback.sh BAD_COMMIT_HASH
```

Database down-migrations are not automatic; restore the separate application database from a verified backup when required. To roll back Asterisk/Apache, restore the timestamped file backups, run `apachectl configtest`, then reload only the affected configuration. Never restore over Issabel application files.

## 35. Full Removal Procedure

1. Back up the application database/configuration and any needed logs.
2. Stop/remove only `issabel-server-api-worker` and `issabel-server-api-ami` Supervisor/systemd entries.
3. Remove only the app’s cron file.
4. Restore/remove only the reviewed Apache Alias snippet; config-test and reload Apache.
5. Remove the `#include extensions_issabel_server_api.conf` line and example file; reload dialplan.
6. Remove the dedicated AMI stanza; reload manager configuration.
7. Run `deployment/scripts/full-removal.sh`; it moves the exact app directory to a dated recoverable quarantine path.
8. After retention approval, separately remove the application database/user and custom audio directory.

The removal script never removes Issabel, Asterisk, PHP, MariaDB, Issabel databases, or existing Issabel files.
