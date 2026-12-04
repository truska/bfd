# Environment-specific search indexing

Settings → General → Allow Search Engine Indexing controls public pages/products.
It requires settings.manage, an active CMS session and admin CSRF validation.
Writes are audited as settings.search_indexing with actor and before/after booleans.
The only setting written is site-scoped wc_settings search.allow_indexing. Only a
JSON boolean true enables it. Missing, malformed and all other values disable it.
There is no migration, seed, backfill or automatically enabled production default.

The private/search-indexing.php policy coordinates HTTP X-Robots-Tag and HTML
robots/googlebot tags. A validated public controller template, successful GET/HEAD,
production environment, canonical hostname and enabled setting are all required for
index, follow. All other PHP responses default to noindex, nofollow, noarchive,
nosnippet, including database/bootstrap failure, private routes, errors and redirects.
Development/staging are forced off, even if a production setting was copied there.
Only the production canonical host can enable the checkbox in General Settings.

CMS/auth/basket/checkout/receipt/transaction/API routes always remain noindex.
Apache's conditional header guard covers those routes before PHP, including errors,
retired route responses and canonical redirects. It also blocks the known dev/staging
hostnames. There is no global production noindex header. robots.txt permits fetching
pages so crawlers can see the indexing directives; Disallow is not an indexing control.
This does not replace authentication or Apache's access restrictions.

## Reviewed emergency live changes

The owner supplied the live .htaccess with its private-route SetEnvIf/header block
and three temporary redirects to https://belfastflowerdelivery.com. The renderer
recognizes exactly that reviewed legacy format, or the new managed INDEXING and
CANONICAL sections. It replaces only those two sections, leaving every other rule
unchanged. Unrecognized legacy blocks, extra unmanaged robots headers or leftover
dev/staging redirect URLs in a live render cause refusal, not a guessed rewrite.
Temporary 302 redirects remain the default. --permanent is an explicit optional
change, not required for this deployment. HTTPS/non-www and paths/queries are retained.

Public metadata now uses the shared policy instead of restoring hardcoded noindex.
Live private/site.php must stay environment=production with the existing base_url
https://belfastflowerdelivery.com. It is excluded from Git, as are Stripe/mail keys.
No payment/mail configuration, checkout-pause or admin-pound-test value is changed.

## Deploy to the separate live runtime deliberately

The Git checkout and running website are separate trees. Do not copy the tracked
web/.htaccess directly into the live document root, and do not import private
configuration into Git. Save backups and inspect any dirty source/runtime differences
before pulling. Do not reset or discard emergency edits to make a pull succeed.

On the live server, after confirming the source checkout can be updated safely:

```bash
site_root=/var/www/clients/client12/web45
source_root="$site_root/private/source-repository/bfd"
git -C "$source_root" status --short
git -C "$source_root" pull --ff-only

php8.4 "$source_root/private/deployment/render-htaccess.php" \
  --site-config="$site_root/private/site.php" \
  --existing="$site_root/web/.htaccess" \
  > "$site_root/private/indexing-merged.htaccess"
diff -u "$site_root/web/.htaccess" "$site_root/private/indexing-merged.htaccess"
```

The renderer only writes stdout to the candidate; it does not modify live rules or
configuration. Review the diff: only the two indexing/canonical sections should
change; all security/retirement/routing rules remain. Keep the reviewed live HTTPS
non-www destinations. If it refuses, reconcile the actual extra changes manually.
Install the reviewed merged candidate using the normal deployment process, retaining
ownership/mode/ACLs and a rollback copy of live .htaccess. Do not install the tracked
development .htaccess. Deploy changed PHP application files, the new General page,
robots.txt and deployment helpers; compare any runtime-only PHP edits first.

New PHP files need the site's normal owner and access ACLs. For example, match
web/wccms/settings-general.php to web/wccms/login.php, and private/search-indexing.php
to private/dbcon.php. Git does not preserve ACLs. Preserve all private environment
configuration, credentials and existing wc_settings rows. No database migration runs.

Before enabling, verify on the live host (TLS verification stays enabled):

```bash
php8.4 "$source_root/private/deployment/verify-indexing.php" \
  https://belfastflowerdelivery.com --expected=disabled
```

The verifier finds a product link from the public page, or accepts an explicit
--product-path=/product/item/ID. It checks public header and both HTML tags,
private responses without following redirects, robots.txt, and HTTP/www canonical
redirects. A product check must not be skipped. It prints no session cookies or HTML.

Then sign in normally on https://belfastflowerdelivery.com/wccms/, open
Settings → General, tick Allow Search Engine Indexing and save. Enable it only there.
Repeat the actual HTTP verification:

```bash
php8.4 "$source_root/private/deployment/verify-indexing.php" \
  https://belfastflowerdelivery.com --expected=enabled
```

Public pages/products must return index, follow in the header and both tags. Private
routes must still return noindex, nofollow on redirects/errors. Dev/staging must stay
disabled. If any check fails, leave/revert the live setting off and inspect runtime
files, upstream Apache headers and environment configuration. Do not weaken access
rules or TLS checks to make verification pass. Indexing changes take effect when
crawlers revisit; they do not rewrite historical indexed results immediately.

## Validation

```bash
php8.4 web/tests/search-indexing.php
node web/tests/search-indexing-http.cjs
node web/tests/search-indexing-apache.cjs
php8.4 web/tests/storefront-escaping.php
```

The PHP test shadows real data with temporary tables. The HTTP fixture uses a
loopback PHP server, synthetic production settings and the actual metadata/CSRF
helpers. The Apache fixture uses disposable files/certificates on loopback and tests
the actual rendered rules, including error-document handling and access restrictions.
No test enables indexing on development, staging or production. No real admin
session is manufactured. No email, payment, migration or live write is performed.
