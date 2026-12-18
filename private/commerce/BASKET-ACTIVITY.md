# Basket Activity

Orders → Basket Activity is the second Orders menu entry. Access requires
orders.view. The overview and timelines are read-only, with London dates/times,
column filters/sorting, page selection and 20-row pagination. Admin tests are
excluded unless Include Admin Tests is selected. Daily counters use London
midnight boundaries converted to UTC. The Items Value excludes delivery.

Buyer name, email and telephone are saved on blur/change of each completed field,
including browser autofill and prefills, before form submission. Valid completed
values are retained independently of checkout/session persistence. Corrections
replace the current draft; blanking a field clears its draft. Timeline contact
events identify which field changed without duplicating previous contact values.
Requests are serialized per field, deduplicated and retried twice on failure.
A notice beside the fields explains this collection and retention.

The client only selects name/email/phone within data-checkout-details forms.
No generic field serialization, input keystroke logging, card inputs, Stripe
objects, client secrets, access tokens, URLs, error messages/stacks or free-text
card messages are stored. Extra request fields are ignored. The capture endpoint
requires POST, storefront CSRF and an existing owned active basket cookie; it
never accepts a caller-supplied basket ID. Payload size and per-basket browser
request limits apply. Browser events use a fixed event/code allowlist and cannot
claim payment confirmation. Browser source is clearly marked in the timeline.

Server instrumentation records buy attempts, item additions/edits/removals,
shared-note changes (not note contents), checkout stages, paused ordering,
validation categories, address-provider failures, payment start, signed/validated
payment success, payment declines and closed/superseded checkout attempts.
Browser diagnostics cover product Buy clicks, form validation, postcode failures,
payment-element readiness/load failures, Pay clicks, confirmation failures and
fixed script-error categories. Product snapshots retain name, quantity, price,
fulfilment, postcode, date and numeric catalogue option IDs. A removal retains
its pre-deletion item snapshot. No historical backfill guesses are made.

Events and latest buyer drafts live in wc_basket_events/wc_basket_activity,
independent of basket-item deletion. Cart/summary locks prevent stale snapshots;
logging uses savepoints inside commerce transactions. Logging failures are caught
and reported by class only, preserving successful shopping actions. Other CLI
tests do not write diagnostics unless WC_ACTIVITY_TEST_MODE is explicitly true.

Retention is 90 days: events expire by event timestamp, summaries/contact drafts
by last recorded activity. All views exclude expired data. Development has a
daily cron calling PHP 8.4 private/commerce/basket-activity-worker.php; bounded
batches remove expired records without deleting baskets, orders or receipts.
Deploy migration 012-basket-activity and install the cleanup cron on each host:

17 3 * * * /usr/bin/php8.4 /path/to/private/commerce/basket-activity-worker.php >> /path/to/log/basket-activity-worker.log 2>&1

Migrate development directly: php8.4 private/commerce/migrate-basket-activity.php.
The additive schema was applied on development; registry and release inventory
include the new sources. No Git commit/push or staging deployment performed.

Verification: php8.4 web/tests/basket-activity.php uses temporary commerce/activity
tables and mocked Stripe, covering immediate drafts/dedupe, forbidden payloads,
cookie ownership, mutations/removals, payment confirmation idempotency,
transaction/diagnostic failure isolation, filters, sorting, pagination, test
exclusion, DST, 90-day purge and escaped timeline rendering. Existing commerce,
multi-delivery, Elements, checkout-history and Test Product suites also pass.
Live guest browser checks confirmed fields persisted before submitting any form;
synthetic card/address fields were excluded; missing CSRF and forged paid events
were rejected; the CMS redirected guests. Synthetic browser data was verified and
removed. Synthetic CMS preview covered selection controls and mobile rendering;
normal authenticated operator click-through remains to be checked via CMS login.

Limits: recording begins with this change. Inactive means no activity for 30
minutes, not a known reason for departure. Browser reports may be blocked or lost,
and total server/network outages cannot reliably report themselves. Latest drafts
are unverified customer input; they are not paid orders or marketing permission.
Independent Stripe-to-order reconciliation/automatic alerts are a separate next
step; this first version links activity to existing orders and verified webhooks.

## IP cross-reference

Migration 013-basket-activity-ip adds first_ip/last_ip to the summary and
ip_address to each event, plus lookup indexes. Migration 012 stays unchanged.
Apply migration 013 after 012 on other environments. It is idempotent and does
not guess or backfill historical addresses.

New owned customer requests record validated, normalized IPv4/IPv6 REMOTE_ADDR.
The request must carry a basket cookie matching that basket's stored token hash.
Webhook/worker peers and another basket's cookie cannot supply the visitor IP.
Request-body IP values and forwarded headers are ignored; trusted proxy handling,
if required, belongs in the web-server configuration. The captured value is the
server-observed peer address, which may be a proxy if the server isn't configured
to restore client addresses from a trusted upstream.

The overview shows the latest address. Exact IP filtering searches all retained
events, including earlier addresses. Timeline addresses and the magnifier action
open matching baskets, including admin tests. Related orders remain linked via
their basket; no orders or customers are merged automatically. Shared networks,
VPNs, mobile networks and address reassignment make IP matching a clue rather
than proof of identity. Email/telephone and timestamps provide further context.

IP metadata uses the existing orders.view permission and 90-day activity cleanup.
The customer field notice now explicitly mentions IP addresses. Earlier activity
has blank IPs until a new owned request is recorded. Tests cover IPv4/IPv6,
invalid addresses, spoofed headers, cookie ownership, changed/historic addresses,
matching separate baskets, webhook exclusion and migration repeatability.
