# Delivery address lookup and manual entry

Delivery eligibility is checked against the existing approved outward postcode list
(postcode.showonweb=Yes). A complete UK-format postcode is still required; matching
BT1 does not authorize BT10. The address provider does not decide delivery eligibility.
No allowlist, lookup credentials, postcode validation or delivery fees are changed.

Once the local postcode check passes, Enter Address Manually is available immediately,
including while the address lookup is pending or when the desired property is missing
from an otherwise successful list. Empty results, provider errors and network failures
open the existing address-entry dialog automatically. The customer enters the property,
town and optional address lines/instructions, then saves and continues to the basket.
The postcode field after Town is prefilled and editable. A missing-lookup message
appears at the top of the fallback dialog. Saving checks a corrected postcode against
the approved delivery-area list (never provider recognition); incomplete, Glasgow and
unapproved NI codes cannot be saved. If the eligibility service cannot confirm it,
the dialog stays open. Server-side validation also runs when adding/updating the item.
Cancellation leaves the saved postcode/address intact.

Lookup selections and saved basket addresses can also be corrected in the same dialog.
Saving changed address fields explicitly switches to the existing manual-address path;
unchanged provider selections retain their server-issued token. The server still ignores
forged address fields accompanying a provider token. Cancelling restores the previously
saved values. Changing the postcode discards old selections, and stale lookup responses
cannot reopen a dialog or overwrite a new/manual address. Collection needs no address.

Deploy the changed address-picker template/JavaScript, postcode-check.js and both script references in
include-flower-buy-button.php and cart-deliveries.php together (address-picker cache version 10, postcode-check version 3).
No database migration or new public endpoint is required. New test files stay under
the HTTP-denied tests directory. Preserve environment-specific live configuration.

```sh
php8.4 web/tests/manual-delivery.php
NODE_PATH=/path/to/node_modules node web/tests/delivery-address.cjs
php8.4 web/tests/multi-delivery.php
php8.4 web/tests/checkout-addresses.php
```

The browser fixture renders the actual picker with synthetic data and mocks every
eligibility/provider request. The backend test uses temporary tables and mocked
provider transports. Neither spends address-lookup credits or creates real orders.
