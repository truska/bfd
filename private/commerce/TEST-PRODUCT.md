# Administrator test product

Product 44 is Test Product, base price £1, in stock and Show on Web = No.
Created on development at the user's request; no gallery associations copied.
Other environments need their own hidden product 44 record before using this control.

The storefront footer fetches CMS status from /wccms/test-product-access.php.
Only an authenticated CMS account with settings.manage sees Test Product before
TVS4. A CSRF-protected POST issues a separate 15-minute grant into the storefront
session, preserving the CMS cookie's /wccms scope and rotating the storefront ID.
No grant is issued by GET and no token is carried in a product URL.

Validation checks the live CMS session data, idle/absolute/database expiry, active
account, session_version and settings.manage on each protected action. Logout and
session rotation revoke the grant. Password resets and disabled accounts revoke it.
Product controller (including inside.php routes), basket quotes/additions and
payment start require the grant. Normal stock/archive/price checks remain active.
The product remains unpublished for listings/recommendations/sitemaps; search
policy blocks indexing of its product route even on the production canonical host.
Existing checkout-pause controls remain separate.

Verification: php8.4 tests/test-product.php plus admin-auth.php,
checkout-maintenance.php, search-indexing.php, commerce.php,
elements-checkout.php and multi-delivery.php. Auth/order test mutations use
TEMPORARY tables. Guest HTTP product/direct-controller requests return 404;
GET status returns admin:false; POST without CSRF returns 403. Browser checks
cover guest visibility and mocked administrator presentation/CSRF/placement.
Authenticated owner click-through requires normal CMS login; no owner session
was forged, no Stripe payment started and no email sent during verification.
