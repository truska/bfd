# Sales references and checkout history

Each basket receives one short sales reference at first checkout, for example
CU100001. The prefix uses the first two surname letters; the numeric sequence
is global. Changes to buyer, billing or basket details retain that reference.
A new basket receives a new reference.

Original internal attempt IDs and Stripe IDs are retained. Short references
are display/search information, never receipt access tokens. New receipts,
refund emails, delivery notes and Stripe descriptions use the short reference.
Historical emails and Stripe descriptions are unchanged. Searching an old
internal ID still finds its logical order.

Orders shows one row per basket, preferring a paid attempt, otherwise the latest
attempt. Show All Checkout Attempts exposes every attempt. Order details shows
recorded reasons, successors and payment failure codes. A card failure remains
retriable on the same attempt. A browser return alone does not prove customer
cancellation. Historical reasons are never guessed. Multiple paid attempts
receive a review warning.

## Deployment

Use the existing release process and apply migration 011-checkout-history before
accepting checkouts. It creates the history/reference tables and assigns short
references to historical baskets. Repeating it preserves assigned references.
Original order/payment IDs are unchanged. Preserve private environment settings,
Stripe/mail credentials, checkout pause and admin test settings.

Add payment_intent.payment_failed to the live Stripe webhook subscriptions,
retaining existing events. Do not run development webhook setup on live.
No card details or raw Stripe error messages are stored in checkout history.

For an operator-verified historical billing replacement, preview using:

```
php8.4 private/commerce/reconcile-checkout-history.php --previous=OLD_INTERNAL_ID --successor=NEW_INTERNAL_ID --reason=billing_changed
```

Add --apply after reviewing the preview and confirming the evidence. The command
checks the basket, cancelled predecessor, later paid successor and changed
billing fields. It records history and audit without modifying the payment.

Regression tests use temporary tables and mocked Stripe; run checkout-history,
commerce, multi-delivery, elements-checkout, admin-pound-payment, refund-email,
receipt-email, receipt-resend, fulfilment, manual-delivery and deployment-migrations
from web/tests with PHP 8.4 on development.
