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

Before signing in for the first time, run `php create-first-admin.php` on the
server, from the site directory, with the same `BAIL_DATA_DIR` setting used by
the web server. The command prompts for a name, username, and password and
works only while no administrator exists. Password input is visible in the
terminal, so use a private terminal. Once signed in, an administrator can
create additional accounts from the admin page. Passwords must be 12-72 bytes;
only password hashes are stored in the database, never plaintext passwords.

Use HTTPS for the admin page: passwords and session cookies must not be sent
over an unencrypted connection. Five failed login attempts block further
attempts from the same server-observed IP address for 15 minutes. A reverse
proxy may cause visitors to share an address and therefore the same limit;
configure access controls at the proxy if appropriate.

On first use the app creates a SQLite database containing the two original
products. The connection and database initialization are in `db_connect.php`.
By default the database is stored in `bail-customs-data` in the parent directory
of the site. Alternatively set the `BAIL_DATA_DIR` environment variable in the
PHP process to an absolute path **outside the web root**. The PHP process must
be able to create and write to the directory and its SQLite files. Do not put
the database inside the deployed site. Back up the entire database directory
and preserve it across deployments; deploying code does not transfer or
overwrite changes made through the admin. For multiple servers, use a single
host with persistent storage or a database designed for shared access.

If the admin page reports "Cannot open site data", check the PHP server error
log for the underlying error. Confirm that PDO SQLite is enabled and that the
web server user can create and write the configured data directory and SQLite
files. Creating a login does not fix a database or directory permissions error.

For local development, create a writable data directory outside the web root
and run `BAIL_DATA_DIR=/absolute/path/to/data php -S 127.0.0.1:8000`, then
visit `http://127.0.0.1:8000/`. JavaScript is required for catalog listings,
the original product pages, and dynamically managed navigation.

Run the integration checks with `python3 tests/admin_test.py` (requires PHP).
