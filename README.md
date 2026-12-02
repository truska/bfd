# BFD / wITeCanvas

Application code for Belfast Flower Delivery. The repository contains `web/`
(the public document root) and reviewed `private/` application services.

Use PHP 8.4 explicitly. Read `web/AGENTS.md` before making changes. Deployment
instructions and remaining release gates are in `private/deployment/STAGING.txt`
and `private/deployment/MIGRATIONS.txt`.

## Repository boundaries

The root `.gitignore` is an explicit source allowlist. Credentials, environment
configuration, database exports, uploaded media, backups, active sessions, email
queues and retired code are excluded. `web/truskacms/` must never be committed.

After adding a reviewed application source file, update the release inventory when
needed and review regenerated rules before replacing the root `.gitignore`:

```sh
php8.4 private/deployment/git-allowlist.php > /tmp/bfd-gitignore.new
```

The token-pattern scan is a guardrail, not a complete secret audit. Review staged
contents before every commit. Never force-add private directories or uploaded data.

## Environment setup

Provision `private/database.php`, `private/site.php`, `private/commerce/config.php`,
`private/mail/config.php`, SMTP/Ideal Postcodes secrets and a receipt-link key
separately. Never reuse development credentials for staging. Preserve the email
redirect and Stripe test mode throughout staging. Transfer database contents and
uploaded media separately with appropriate access controls.

```sh
php8.4 private/deployment/preflight.php --database
php8.4 private/deployment/migrate.php --plan
```

Follow the migration runbook before applying schema changes. A checkout alone is
not a configured environment. Final live domain: https://www.belfastflowerdelivery.com/.

## Development checkout on this server

The hosting account's parent directory is immutable. The authoritative Git checkout
is under `private/source-repository/bfd/`; the running development files remain in
the hosting account's `web/` and `private/` directories. Import reviewed changes from
the running development tree using `private/deployment/sync-source.php` there.
The importer refuses a dirty destination checkout and copies only allowlisted code.
It never imports credentials, DB dumps, uploads or old CMS files. Review diffs and
commit from the source checkout. Do not treat the old empty `web/.git` as authoritative.
