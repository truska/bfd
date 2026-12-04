# Refund confirmation emails

A refund email says: “A refund of £X has been issued against your order [public_id].”
It includes the buyer's name, the existing shared email layout and company footer.
It deliberately omits internal refund reasons and delivery/product details. Partial
and full refunds use the same concise wording, with the amount of that individual
refund, not the cumulative refunded total. The subject is Refund Issued — [public_id].

A notification is queued only when a refund first transitions to succeeded. This
covers both CMS-created Stripe refunds and refunds confirmed through the existing
webhook handlers, including pending refunds that later succeed and dashboard refunds.
Pending, requires_action, failed and canceled refunds send nothing. Replays of old
successful refunds do not backfill historical email. Duplicate webhook events and
refund/charge notifications share one stable business-event key per Stripe refund.
Separate successful partial refunds each get their own email.

Refund state and outbox insertion commit together. Queue failures roll back the local
refund update so the same idempotent Stripe notification/request can retry safely.
Email delivery runs only after commit, using the existing shared mail transport and
worker retry mechanism. Mail failure does not undo a confirmed refund. No direct
PHP mail() calls, new SMTP credentials or per-message routing overrides are added.

Routing matches payment receipts: customer To, configured owner CC, bfd@truska.com
BCC before the environment's existing final transport policy is applied. Development
continues to redirect all recipients and Reply-To to bfd@truska.com. Production uses
its existing local mail policy/configuration; deployment must preserve those files.
Refund emails appear in the existing Email Log under category refund.

## Deployment and testing

Deploy the changes in private/mail/receipts.php and private/commerce/payments.php
through the normal source-to-runtime process. Compare any runtime-only payment
changes first and merge these refund/email changes deliberately. Do not overwrite
live Stripe/mail configuration, credentials or environment policy with development
files. There is no database migration, new endpoint or new webhook event requirement.
The existing refund event subscriptions and mail retry worker remain in use.

```sh
php8.4 web/tests/refund-email.php --preview
php8.4 web/tests/commerce.php
php8.4 web/tests/admin-pound-payment.php
php8.4 web/tests/mail.php
php8.4 web/tests/receipt-email.php
php8.4 web/tests/receipt-resend.php
```

The refund test uses temporary tables, mocked Stripe and synthetic mail transports.
It creates no real refund and sends no email. The optional preview is written to
/tmp/bfd-refund-email-preview.html, outside the document root. After deployment,
a new successful test refund exercises the real environment's existing mail routing.
