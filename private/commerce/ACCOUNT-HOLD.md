Account feature held from release — 3rd Dec 2026
===============================================
User explicitly requested that the WHOLE account package, including admin /
developer roles and storefront admin shortcuts, stay out of tomorrow's release.

Release checkout: private/source-repository/bfd, branch main.
Account checkout: private/source-repository/bfd-accounts,
branch feature/customer-accounts. Do not merge that branch for this release.
The footer Quick Links/font changes and billing-address selection fix are separate
release changes on main. No account commit is an ancestor of release main.

Development runtime was restored to release code. Prior administrator permission
metadata was restored from private/backups/accounts-20261203/roles-before.json.
The newly provisioned developer account was disabled and its session version
incremented; auth links and storefront shortcut hints were revoked. Its setup
file and hold metadata are under private/backups/accounts-held-20261203, outside
Git/public access. Existing CMS users and historical order records are retained.
Additive customer/shortcut tables remain unused; no tables or order data dropped.
Do not copy development sessions, auth tokens, pending email jobs or account state
to staging/live. Main has no 010-accounts migration or account frontend routes.

Keep further customer development in the account checkout and isolated test tree.
Do not copy it into this runtime or use the runtime importer to move feature work
onto main. Account activation/migration rollout requires a deliberate later step.

Billing compatibility change
-----------------------------
Known billing lookup addresses apply directly to the existing fields and summary,
with Edit available. Selection no longer opens a second modal while the phone's
native picker is dismissing. Manual entry remains available; the manual dropdown
option defers opening its dialog until after the select change handler completes.
The original report involved iPhone Safari. Desktop/mobile Chromium and WebKit
checks use the real billing template and mocked provider results (no paid lookups
or orders). They do not simulate the actual iOS native picker: client iPhone
confirmation is still required after staging receives this release fix.
