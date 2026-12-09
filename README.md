# NYBaliCustoms

The site requires PHP 8.0 or later with PDO MySQL enabled and a MySQL or
MariaDB server. Serve it through a PHP-enabled web server; opening the HTML
files directly or using GitHub Pages will not load the catalog.

Visit `/admin.php` to add, edit and remove products and simple text pages.
Products appear on the home page and product listing; pages appear in navigation.
Prices are in USD; a blank price displays "Contact for pricing". Images must
first be uploaded to the site's `images/` folder, then entered as a path such as
`images/example.jpg`. The original product pages retain their extra photos and
sections. Existing core pages are not managed by the page editor.

## Stripe payments

Products with a price of at least $0.50 show a "Buy now" button that opens
`checkout.php`, which embeds Stripe's Payment Element. Sign in at `/admin.php`
and enter your keys under **Stripe payments** (buttons appear once the secret and
publishable keys are saved). Alternatively set these environment variables for
the web server's PHP process, which take precedence over saved settings:

| Variable | Value |
| --- | --- |
| `STRIPE_SECRET_KEY` | Secret API key (`sk_...`) |
| `STRIPE_PUBLISHABLE_KEY` | Publishable key (`pk_...`) |
| `STRIPE_WEBHOOK_SECRET` | Signing secret (`whsec_...`) for the webhook |
| `RECEIPT_FROM_EMAIL` | Optional sender address for emailed receipts (defaults to `orders@<site host>`; the server must be able to send mail via PHP `mail()`) |

In the Stripe dashboard add a webhook endpoint to
`https://YOUR-SITE/stripe-webhook.php` listening for `payment_intent.succeeded`,
`payment_intent.processing` and `payment_intent.payment_failed`. PHP needs the
cURL extension. Orders appear in `/admin.php` after signing in. Orders with a shipping address
have a **Create label** link that opens the payment in the Stripe Dashboard, where
the Parcelcraft app (installed from the Stripe App Marketplace) buys and prints
the shipping label.

## Database setup

Create an empty MySQL database and a dedicated MySQL user with permission to
connect to it and create and modify tables. Configure these environment
variables for **both** the web server's PHP process and the command-line PHP
process (PHP-FPM and hosting panels may need separate configuration):

| Variable | Value |
| --- | --- |
| `BAIL_DB_HOST` | MySQL server hostname; defaults to `127.0.0.1` |
| `BAIL_DB_PORT` | MySQL port; defaults to `3306` |
| `BAIL_DB_NAME` | Database name; defaults to `Bail_Customs` |
| `BAIL_DB_USER` | MySQL username; defaults to `root` |
| `BAIL_DB_PASSWORD` | MySQL password; required |

Set the password through your hosting provider's secure configuration, not in
source code or a web-accessible file. Override `BAIL_DB_USER` with a dedicated
user instead of `root` for production. MySQL Workbench uses the same server and
database details but does not configure the website. `db_connect.php` reads
these settings and creates the required tables. The database user needs
`CREATE`, `SELECT`, `INSERT`, `UPDATE` and `DELETE` privileges.

### Migrating an existing SQLite site

Back up the existing `site.sqlite` first. Stop the website while migrating so
no writes are missed, and use a **new, empty** MySQL database. Before opening
the updated site or running the first-admin command, set the MySQL environment
variables for CLI PHP and run:

```text
php migrate-sqlite-to-mysql.php /path/to/bail-customs-data/site.sqlite
```

CLI PHP needs both PDO SQLite and PDO MySQL for migration. The old SQLite file
is unchanged. Products, pages and administrators (including their existing
password hashes) are copied; login-attempt counters are not. The migration
refuses an already initialized or non-empty target. After it succeeds, start
the updated site with the same MySQL settings and sign in with the existing
admin account. Back up the MySQL database regularly.

For a fresh site without an existing administrator, run
`php create-first-admin.php` on the server from the site directory with the
same MySQL settings as the web server. The command prompts for a name,
username, and password and works only while no administrator exists. Password
input is visible in the terminal, so use a private terminal. Once signed in,
an administrator can create additional accounts from the admin page.
Passwords must be 12-72 bytes; only hashes are stored.

To generate a compatible password hash manually, run `php hash-password.php`
from a private terminal and enter a password at the prompt. Input is visible.
The command prints the hash; it does not create or update an administrator.
To change an existing password manually, update that administrator's
`password_hash` column with the generated hash, not the plaintext password.

Use HTTPS for the admin page: passwords and session cookies must not be sent
over an unencrypted connection. Five failed login attempts block further
attempts from the same server-observed IP address for 15 minutes. A reverse
proxy may cause visitors to share an address and therefore the same limit;
configure access controls at the proxy if appropriate.

If the admin page reports "Cannot open site data", check the PHP server error
log for the underlying error. Confirm that PDO MySQL is enabled, the configured
server and database are reachable, and the MySQL user has the required access.

For local development, configure the MySQL environment variables and run
`php -S 127.0.0.1:8000`, then visit `http://127.0.0.1:8000/`. JavaScript is
required for catalog listings, the original product pages, and dynamically
managed navigation.

Run the integration checks with `python3 tests/admin_test.py` (requires PHP
with PDO MySQL and SQLite). Set the MySQL connection variables above and set
`BAIL_TEST_DB_NAME` and `BAIL_TEST_MIGRATION_DB_NAME` to two distinct,
dedicated, empty test databases. The tests populate both databases.

## Live shipping rates (EasyPost)

Shipping is quoted from the cheapest USD EasyPost rate for the customer's address. If it isn't
configured or the lookup fails, flat rates from `shipping.php` are used. Enter these values in the
"Shipping rates (EasyPost)" section of `/admin.php` (stored in the database and never displayed back),
or set them as environment variables, which take precedence:
`EASYPOST_API_KEY`, `SHIP_FROM_STREET1`, `SHIP_FROM_CITY`, `SHIP_FROM_STATE`, `SHIP_FROM_ZIP`,
`SHIP_FROM_COUNTRY` (default `US`), and optional parcel defaults `SHIP_PARCEL_LENGTH_IN`,
`SHIP_PARCEL_WIDTH_IN`, `SHIP_PARCEL_HEIGHT_IN`, `SHIP_PARCEL_WEIGHT_OZ` (default flat padded envelope, 12×9×1 in, 8 oz).

### Parcelcraft setup (labels)

Parcelcraft buys labels through your EasyPost account, so use the same EasyPost account for both:

1. Install Parcelcraft from the Stripe App Marketplace and connect your EasyPost account in its settings.
2. Set your ship-from address and default package in Parcelcraft to match the `SHIP_FROM_*` and
   `SHIP_PARCEL_*` values above so label prices match the rate charged at checkout.
3. Open an order's **Create label** link in `/admin.php` to buy and print the label.

Parcelcraft has no rate API, so checkout rates come from the EasyPost API key in `EASYPOST_API_KEY`.
