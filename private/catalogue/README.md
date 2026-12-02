Catalogue and media deployment
==============================

This is a single-site catalogue. No site-sharing selector is used.

Before enabling traffic, use the versioned deployment runner documented in
private/deployment/MIGRATIONS.txt with separate migration credentials:

    php8.4 private/deployment/migrate.php --plan

Apply the full schema sequence on an isolated backed-up destination as described
there. Media import is a separate deliberate operation after media transfer:

    php8.4 private/catalogue/migrate-images.php

Paths above are relative to the site root, containing private/ and web/.
Back up the database and filestore first. The runner tracks schema completion;
media import fails nonzero for missing sources/errors and must have its report
reviewed before traffic is enabled.
The schema migration adds archive/version fields, media records, profiles and
products.manage permission for owner/admin/editor. It preserves existing roles
and converts legacy product/gallery text to utf8mb4 where necessary.
The image migration uses the largest available legacy copy; it cannot recover
an original resolution larger than the files that exist. It does not remove old
images or rename existing public product aliases. The migration report is written
to image-migration-report.json. The legacy sentinel gallery entry None is ignored.

Move the database and uploaded filestore separately from application code, or run
the image migration on staging against a copy of the legacy filestore. Generated
media is not recreated by a Git pull alone. Ensure PHP can write to
web/filestore/images/products/{original,xs,sm,md,lg}. The original directory denies
HTTP access; preserve its .htaccess. PHP needs GD with WebP support, EXIF for JPEG
orientation, fileinfo and DOM. The CMS .user.ini requests 20 MB uploads, a 24 MB
POST limit and 256 MB memory; the web server must permit the same request size.

Editing
-------
Products -> Manage Products / Add Product. Fields come from a checked registry in
products.php, with labels/order taken from cms_form_field for the products form.
Unknown/dead legacy fields, raw metadata SQL and afterAdd/afterEdit hooks are not
executed. Shared form rendering and server validation are centralized.
The Size/Theme/upsell algorithm is unchanged. Sale price still follows the
existing site-wide sale flag. No quantity inventory is introduced: Out of Stock
maps inversely to instock and prevents buying without hiding the product page.

Show on Web = No keeps a product editable but removes it from the storefront.
Archive sets archived_at and Show on Web = No, removing it from regular CMS
screens. There is deliberately no restore, archived list or purge in Products.
Order snapshots are independent of catalogue edits.

Image Profiles sets XS/SM/MD/LG widths and ratio/fit BEFORE upload. Product,
banner and page profiles share the processing service; only product templates
have been migrated to responsive rendering in this phase. Each media record
retains its own generated variants so profile changes affect future uploads only.
Originals are content-hash deduplicated. Uploaded names are display metadata;
served filenames are generated .webp files. Raster MIME/decode, file/pixel/memory
limits, role permission and CSRF checks apply. SVG is not accepted.

Checks
------
    php8.4 web/tests/catalogue.php
    php8.4 web/tests/multi-delivery.php
    php8.4 web/tests/commerce.php

Catalogue write tests use temporary database tables and clean up their test
images. Complete a normal authenticated CMS browser check after deployment.

Product editor tabs and rich text
---------------------------------
Main contains product details, Tab 2 is reserved, and Images contains the separate
gallery actions. Image uploads accept up to 10 files / 20 MB total per batch and
report any partial failures. Gallery/upload actions return to the Images tab.
Product description uses self-hosted TinyMCE 8.11.0 at
web/assets/vendor/tinymce/8.11.0, with its included GPL license. No Tiny Cloud API
key or external editor runtime is used. The npm distribution integrity was checked
on installation; keep the selected core/theme/model/skin/plugin files together.
Only HTML-capable description fields receive TinyMCE. Short Listing Description
is the legacy shorttext field used on listing cards and for listing-image alt
text, so it remains plain text. Purchase Option Layout is the existing model field;
renaming it does not change Size/Theme selection or upsell pricing.

Product gallery refinement
--------------------------
Run private/catalogue/migrate-gallery-details.php when deploying the gallery
caption/order changes to an existing environment. Products use a fixed portfolio
XS=150, SM=300, MD=600, LG=1200, preserving aspect ratio and never enlarging small
originals. This portfolio is independent of the general banner/page profiles.
Existing display variants can be rebuilt with regenerate-product-images.php.
The first visible product-gallery row by sort,id is the cover and products.image
is synchronized when gallery rows are saved/attached. No manual cover radio is
used. Title is hover text; caption is independently stored on the product-gallery
association and appears in Magic Zoom's expanded view. Captions are escaped for
the zoom widget. Image archiving/deletion remains deliberately unimplemented.
The upload area supports cumulative drag/drop, previews/removal before submission,
and the existing 10-file/20-MB aggregate batch limit.

Similar products from occasion navigation
-----------------------------------------
Occasion product links carry ?section=<id>. Recommendations read existing manual
product-similar entries first, then fill up to four randomly from visible
product-section membership. Entries must be published, unarchived and in stock;
the current product and duplicates are excluded. Manual choices can be outside
the occasion. Recommendation links carry the same published section context.
No referrer/session/primary-section inference is used. Without valid context,
manual-only behavior is retained. Legacy sections-product featured collections
are intentionally not inferred to be product-section occasions. No database
migration or rewriting of manual links is needed.

Check: php web/tests/recommendations.php

Product editor organization
---------------------------
Tabs are Main, Sections and Images. Primary Section and Also Show in Sections
are form-associated controls on the Sections tab; saving from either Main or
Sections saves the complete product details. Short Listing Description follows
the rich description. Reference, prices and Yes/No controls use compact widths;
Show on Web is last on Main. Purchase Option Layout is not an editable field on
this form: saves preserve the stored model and new products use the existing
standard layout default. A separate configuration UI can be added later.
