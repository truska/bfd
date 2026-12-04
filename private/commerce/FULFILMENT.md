# Delivery notes and sales-order processing

Orders → Print Delivery Notes lists paid orders and provides the same filterable,
sortable Orders table. Payment Status and Job Progress are separate. An order is
Completed only once every delivery/collection job is completed; completing some
jobs leaves the order In Progress. No saved job row means Not Started.

Open an order to see its individual jobs. Each note uses frozen order and item
snapshots and contains buyer/contact/billing details, delivery recipient/address/date,
quantities, products/options, card messages and item/shared instructions. Prices are
excluded. Flats and dates stay separate. Collections have their own note. Legacy
single-address orders split by delivery date. Notes never regroup using current fees,
postcodes or catalogue data.

Print all starts every job on a new A4 sheet; large notes continue naturally. Open
one delivery to print it alone or use the browser's Save as PDF for one PDF per job.
No PDF-generation service or paid API is involved. Disable browser print headers and
footers if unwanted. The print toolbar, CMS navigation and job controls do not print.

Browsers cannot report physical print success. Preview and opening/cancelling the
print dialog do not write anything. Confirm Printed explicitly records who/when,
updates the print count and moves a Not Started job to In Progress. Mark In Progress
also permits starting without printing. Mark Completed is available once started.
Reprint confirmations preserve In Progress/Completed and original completion times.
Stale forms are rejected rather than overwriting another staff member's changes.

Reading/printing requires orders.view. Recording print confirmation or changing job
progress requires orders.process, granted to owner/admin roles by the migration.
Viewers/finance do not gain write permission. Pending/cancelled orders cannot print;
fully refunded orders can be viewed/printed with a warning but cannot be progressed.
£1 admin tests retain a prominent test warning. All mutations are CSRF-protected,
transactional, validate delivery membership and record an audit event. Fulfilment
never changes payment/refund status and sends no automatic messages.

## Deployment

Deploy the complete release, including private/commerce/fulfilment*.php,
delivery-note-view.php, migrate-fulfilment.php, web/wccms/delivery-notes.php and the
new CSS/JS. New files must inherit the working site's owner and ACL rules; Git does
not carry ACLs. This matters for the new public CMS endpoint.

Migration 010-fulfilment adds wc_order_jobs and the orders.process permission.
Applied historical migrations and their dependencies are unchanged. Follow
private/deployment/MIGRATIONS.txt for the tracked runner, backups and credentials.
On an existing installation applying only this additive update deliberately:

```sh
php8.4 private/commerce/migrate-fulfilment.php
```

Run from the deployment root that contains web/ and private/ (on the live host,
/var/www/clients/client12/web45), using migration credentials/environment appropriate
to that server. The script is idempotent; it does not backfill job rows, alter order
snapshots or change existing job states. CMS order pages remain readable if the
migration has not run, with a message that delivery jobs require the database update.

Tests use temporary tables/synthetic previews only:

```sh
php8.4 web/tests/fulfilment.php --preview
php8.4 web/tests/deployment-migrations.php
NODE_PATH=/path/to/node_modules WC_CHROMIUM_PATH=/path/to/chromium node web/tests/delivery-notes.cjs
```
