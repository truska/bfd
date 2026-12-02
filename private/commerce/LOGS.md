# CMS logs

**Logs → Action Log** displays existing `wc_audit_log` events. Coverage is a
foundation for further development, not a claim that every CMS or server action is
recorded. Current events include sign-ins, product/gallery changes, delivery settings,
checkout/payment/refund activity and deliberate receipt resends.

**Logs → Email Log** displays existing `wc_mail_outbox` metadata, defaulting to sent
emails. Filter by status to see pending, sending or failed entries. Sent means the
configured mail transport accepted the message; inbox delivery, opens and bounces
are not tracked. Attempts and the stored failure class are available in the log.

Both pages require the existing `settings.manage` permission. They are read-only:
no new permissions/schema migration, resend control, delete or retention change is
introduced. Existing mail delivery/retry behavior and the development recipient
lock remain unchanged. Original requested To/CC/BCC/Reply-To addresses are labelled
as requested; historical actual transport recipients were not stored separately.

Each table has column filters/sorting, 20-row pagination, selection controls above
and below, and an accessible icon-only detail action. Dates display in Europe/London
using the shared UTC conversion/day-boundary helpers, including DST transitions.

Email list/detail queries select only subject and address metadata from stored JSON.
They never return/render email bodies, attachments, bearer links or queue dedupe keys.
Audit details are limited to known event metadata fields; unknown keys are withheld.
All displayed text is escaped. Invalid date/number/status filters return no matches
with a validation message rather than broadening the result set.

Verification:

```sh
php8.4 web/tests/cms-logs.php
php8.4 web/tests/admin-auth.php
php8.4 web/tests/mail.php
php8.4 web/tests/receipt-resend.php
php8.4 web/tests/date-time.php
NODE_PATH=/path/to/node_modules node web/tests/security-boundaries.cjs https://staging-host
```

The logs test uses only temporary tables and synthetic messages; it sends no emails.
A browser preview also checks selection, escaping and mobile horizontal scrolling
without creating an authenticated CMS session. Complete a normal CMS login on staging
to inspect real records and account-specific navigation.
