CMS authentication deployment
=============================
Before enabling the new CMS code on an existing environment, run from the site root:

    php private/commerce/migrate-admin-auth.php

The script adds session_version, wc_admin_sessions and wc_admin_auth_tokens without
changing passwords or account roles. Fresh installations include the same schema.

CMS sessions now use a separate secure, HttpOnly, SameSite=Lax cookie named
wc_cms_session, scoped to /wccms. They use database session storage and per-session
locks, avoiding storefront session changes and PHP's short file-session cleanup.
An admin is signed out after eight hours idle or twelve hours since sign-in.
Existing users need one new sign-in after this deployment.

The sign-in page has password reveal/hide, Reset Password and Email Sign-in Link.
Access emails use the shared outbox and retry worker; development routing still
sends every email only to bfd@truska.com. Ensure the existing mail worker is active.

Tokens are random 32-byte secrets with SHA-256 hashes in the token table, valid for
15 minutes and single-use. Only active accounts with a password already set can
request them. Responses do not disclose account existence. New requests supersede
older links for the same purpose. GET visits do not consume links; a token is stored
as a hash in the pending CMS session and removed from the URL before rendering.
A CSRF-protected confirmation or password-reset submission consumes it atomically.
Resetting the password invalidates all earlier sessions and outstanding access
links. Current role permissions are rechecked on every protected request.

Tests:
    php8.4 web/tests/admin-auth.php
    php8.4 web/tests/commerce.php
    php8.4 web/tests/multi-delivery.php

The authentication test creates synthetic accounts in temporary database tables;
it does not send emails or bypass authentication on any real account.
