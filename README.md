# Bail Customs

The site requires PHP 8.0 or later with PDO SQLite enabled. Serve it through a
PHP-enabled web server; opening the HTML files directly or using GitHub Pages
will not load the catalog.

Visit `/admin.php` to add, edit and remove products and simple text pages.
Products appear on the home page and product listing; pages appear in navigation.
Prices are in USD; a blank price displays "Contact for pricing". Images must
first be uploaded to the site's `images/` folder, then entered as a path such as
`images/example.jpg`. The original product pages retain their extra photos and
sections. Existing core pages are not managed by the page editor.

**The admin page has no authentication. Anyone who can reach it can change or
delete content.** Add authentication or server/network access controls before
exposing it to untrusted visitors. The form token only helps prevent
cross-site requests; it does not restrict access.

On first use the app creates a SQLite database containing the two original
products. By default it is stored in `bail-customs-data` in the parent directory
of the site. Alternatively set the `BAIL_DATA_DIR` environment variable in the
PHP process to an absolute path **outside the web root**. The PHP process must
be able to create and write to the directory and its SQLite files. Do not put
the database inside the deployed site. Back up the entire database directory
and preserve it across deployments; deploying code does not transfer or
overwrite changes made through the admin. For multiple servers, use a single
host with persistent storage or a database designed for shared access.

For local development, create a writable data directory outside the web root
and run `BAIL_DATA_DIR=/absolute/path/to/data php -S 127.0.0.1:8000`, then
visit `http://127.0.0.1:8000/`. JavaScript is required for catalog listings,
the original product pages, and dynamically managed navigation.

Run the integration checks with `python3 tests/admin_test.py` (requires PHP).
