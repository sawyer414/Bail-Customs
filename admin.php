<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
require_once __DIR__ . '/shipping.php';

header('Cache-Control: no-store');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

try {
    $db = database();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Cannot open site data. Check the server logs and MySQL connection settings.');
}

$error = '';
$admin = false;
if (isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id'])) {
    $stmt = $db->prepare('SELECT id, name FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        unset($_SESSION['admin_id']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Invalid form token. Reload the page and try again.');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'login' && !$admin) {
        try {
            $id = loginAdmin($db, $_POST['username'] ?? '', $_POST['password'] ?? '', $_SERVER['REMOTE_ADDR'] ?? '');
            if ($id !== null) {
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('Unable to regenerate session ID.');
                }
                $_SESSION['admin_id'] = $id;
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                header('Location: admin.php', true, 303);
                exit;
            }
            http_response_code(401);
            $error = 'Invalid credentials or too many attempts. Please wait 15 minutes after repeated failures.';
        } catch (Throwable $e) {
            error_log((string) $e);
            http_response_code(500);
            $error = 'Unable to sign in. Check the server logs.';
        }
    } elseif (!$admin) {
        http_response_code(403);
        exit('Sign in to access administration.');
    } elseif ($action === 'logout') {
        $_SESSION = [];
        if (!session_regenerate_id(true)) {
            error_log('Unable to regenerate session ID during logout.');
            http_response_code(500);
            exit('Unable to sign out. Check the server logs.');
        }
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: admin.php', true, 303);
        exit;
    }
}

if (!$admin) {
    $token = e($_SESSION['csrf']);
    ?>
    <!DOCTYPE html><html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" /><title>Admin sign in | NYBaliCustoms</title><link rel="stylesheet" href="style.css" /></head>
    <body><main class="container admin-main">
    <h1>Administrator sign in</h1>
    <?php if ($error !== ''): ?><p class="admin-message" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="admin-form">
      <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="login" />
      <label>Username <input name="username" maxlength="64" autocomplete="username" required /></label>
      <label>Password <input type="password" name="password" maxlength="72" autocomplete="current-password" required /></label>
      <button class="btn" type="submit">Sign in</button>
    </form><p><a class="text-link" href="index.html">View site</a></p>
    </main></body></html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        $id = $_POST['id'] ?? '';
        if (!is_string($action) || !is_string($id) || ($id !== '' && !preg_match('/^[a-z0-9-]{1,64}$/D', $id))) {
            throw new InvalidArgumentException('Invalid request.');
        }
        if ($action === 'create-admin') {
            try {
                createAdmin($db, $_POST['name'] ?? '', $_POST['username'] ?? '', $_POST['password'] ?? '');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw new InvalidArgumentException('That username is already in use.');
                }
                throw $e;
            }
        } elseif ($action === 'save-stripe') {
            $rules = ['STRIPE_SECRET_KEY' => '/^sk_[A-Za-z0-9_]{10,250}$/D', 'STRIPE_PUBLISHABLE_KEY' => '/^pk_[A-Za-z0-9_]{10,250}$/D', 'STRIPE_WEBHOOK_SECRET' => '/^whsec_[A-Za-z0-9_]{10,250}$/D'];
            $save = $db->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
            foreach ($rules as $name => $pattern) {
                $value = $_POST[$name] ?? '';
                if (!is_string($value) || ($value = trim($value)) === '') {
                    continue;
                }
                if (!preg_match($pattern, $value)) {
                    throw new InvalidArgumentException("Invalid value for $name.");
                }
                $save->execute([$name, $value]);
            }
        } elseif ($action === 'save-shipping') {
            $rules = ['EASYPOST_API_KEY' => '/^[A-Za-z0-9_]{10,250}$/D', 'SHIP_FROM_STREET1' => '/^.{1,120}$/Du', 'SHIP_FROM_CITY' => '/^.{1,120}$/Du',
                'SHIP_FROM_STATE' => '/^[A-Za-z .-]{2,40}$/D', 'SHIP_FROM_ZIP' => '/^[A-Za-z0-9 -]{3,12}$/D', 'SHIP_FROM_COUNTRY' => '/^[A-Za-z]{2}$/D',
                'SHIP_PARCEL_LENGTH_IN' => '/^\d{1,3}(\.\d{1,2})?$/D', 'SHIP_PARCEL_WIDTH_IN' => '/^\d{1,3}(\.\d{1,2})?$/D',
                'SHIP_PARCEL_HEIGHT_IN' => '/^\d{1,3}(\.\d{1,2})?$/D', 'SHIP_PARCEL_WEIGHT_OZ' => '/^\d{1,4}(\.\d{1,2})?$/D'];
            $save = $db->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
            foreach ($rules as $name => $pattern) {
                $value = $_POST[$name] ?? '';
                if (!is_string($value) || ($value = trim($value)) === '') {
                    continue;
                }
                if (!preg_match($pattern, $value)) {
                    throw new InvalidArgumentException("Invalid value for $name.");
                }
                $save->execute([$name, $value]);
            }
        } elseif ($action === 'upload-image') {
            $file = $_FILES['image_file'] ?? null;
            if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                throw new InvalidArgumentException('Choose an image to upload (max ' . ini_get('upload_max_filesize') . ').');
            }
            if ($file['size'] > 8 * 1024 * 1024) {
                throw new InvalidArgumentException('Image must be 8 MB or smaller.');
            }
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($types[$mime])) {
                throw new InvalidArgumentException('Only JPG, PNG, GIF, or WebP images are allowed.');
            }
            $base = preg_replace('/[^A-Za-z0-9_-]+/', '-', pathinfo((string) $file['name'], PATHINFO_FILENAME));
            $base = trim(substr($base, 0, 80), '-') ?: 'image';
            $dir = __DIR__ . '/images';
            $name = $base . '.' . $types[$mime];
            for ($i = 2; file_exists("$dir/$name"); $i++) {
                $name = "$base-$i." . $types[$mime];
            }
            if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
                throw new RuntimeException('Could not save uploaded image.');
            }
            $_SESSION['notice'] = "Image uploaded as images/$name.";
            header('Location: admin.php', true, 303);
            exit;
        } elseif ($action === 'delete-order') {
            $orderId = $_POST['id'] ?? '';
            if (!ctype_digit($orderId)) {
                throw new InvalidArgumentException('Invalid request.');
            }
            $db->prepare('DELETE FROM orders WHERE id = ?')->execute([(int) $orderId]);
        } elseif (in_array($action, ['delete-product', 'delete-page'], true)) {
            $table = $action === 'delete-product' ? 'products' : 'pages';
            $stmt = $db->prepare("DELETE FROM $table WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) {
                throw new InvalidArgumentException('The item no longer exists.');
            }
        } elseif (in_array($action, ['save-product', 'save-page'], true)) {
            $table = $action === 'save-product' ? 'products' : 'pages';
            $values = [];
            $fields = $table === 'products'
                ? ['name' => 120, 'series' => 120, 'description' => 5000, 'image' => 2048, 'price' => 20]
                : ['title' => 120, 'content' => 20000];
            foreach ($fields as $field => $limit) {
                $value = $_POST[$field] ?? '';
                if (!is_string($value) || strlen($value) > $limit) {
                    throw new InvalidArgumentException('A field is invalid or too long.');
                }
                $values[$field] = trim($value);
            }
            if ($table === 'products') {
                if ($values['name'] === '' || $values['description'] === '') {
                    throw new InvalidArgumentException('Product name and description are required.');
                }
                $image = $values['image'];
                if ($image !== '' && (!preg_match('~^images/[A-Za-z0-9_./-]+$~D', $image) || in_array('..', explode('/', $image), true))) {
                    throw new InvalidArgumentException('Image must be a path inside images/, such as images/example.jpg.');
                }
                $price = $values['price'];
                if ($price !== '' && !preg_match('/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,2})?$/D', $price)) {
                    throw new InvalidArgumentException('Enter a non-negative price with at most two decimal places, or leave it blank.');
                }
                $cents = null;
                if ($price !== '') {
                    $parts = explode('.', $price);
                    $cents = (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
                }
                $params = [$values['name'], $values['series'], $values['description'], $image, $cents];
                $columns = 'name = ?, series = ?, description = ?, image = ?, price_cents = ?';
                $insert = 'INSERT INTO products (name, series, description, image, price_cents, id) VALUES (?, ?, ?, ?, ?, ?)';
            } else {
                if ($values['title'] === '' || $values['content'] === '') {
                    throw new InvalidArgumentException('Page title and text are required.');
                }
                $params = [$values['title'], $values['content']];
                $columns = 'title = ?, content = ?';
                $insert = 'INSERT INTO pages (title, content, id) VALUES (?, ?, ?)';
            }
            if ($id === '') {
                $params[] = bin2hex(random_bytes(12));
                $stmt = $db->prepare($insert);
            } else {
                $exists = $db->prepare("SELECT 1 FROM $table WHERE id = ?");
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    throw new InvalidArgumentException('The item no longer exists.');
                }
                $params[] = $id;
                $stmt = $db->prepare("UPDATE $table SET $columns WHERE id = ?");
            }
            $stmt->execute($params);
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
        $_SESSION['notice'] = 'Changes saved.';
        header('Location: admin.php', true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log((string) $e);
        http_response_code(500);
        $error = 'Unable to save changes. Check the server logs.';
    }
}

$products = $db->query('SELECT * FROM products ORDER BY sort_order')->fetchAll();
$pages = $db->query('SELECT * FROM pages ORDER BY sort_order')->fetchAll();
$orders = $db->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$token = e($_SESSION['csrf']);
function imageChoices(): array
{
    $files = glob(__DIR__ . '/images/*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}', GLOB_BRACE) ?: [];
    $files = array_map(fn($f) => 'images/' . basename($f), $files);
    sort($files);
    return $files;
}
function productForm(array $p, string $token): void
{
    $price = $p['price_cents'] === null ? '' : number_format((int) $p['price_cents'] / 100, 2, '.', '');
    ?>
    <form method="post" class="admin-form">
      <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="save-product" /><input type="hidden" name="id" value="<?= e($p['id']) ?>" />
      <label>Name <input name="name" maxlength="120" required value="<?= e($p['name']) ?>" /></label>
      <label>Series or category <input name="series" maxlength="120" value="<?= e($p['series']) ?>" /></label>
      <label>Description <textarea name="description" maxlength="5000" required><?= e($p['description']) ?></textarea></label>
      <label>Image <select name="image"><option value="">No image</option>
        <?php $choices = imageChoices(); if ($p['image'] !== '' && !in_array($p['image'], $choices, true)) { $choices[] = $p['image']; }
        foreach ($choices as $c): ?><option value="<?= e($c) ?>"<?= $c === $p['image'] ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
      <label>Price in USD (leave blank for contact pricing) <input name="price" inputmode="decimal" placeholder="0.00" value="<?= e($price) ?>" /></label>
      <button class="btn" type="submit">Save product</button>
    </form>
    <?php
}
function pageForm(array $p, string $token): void
{
    ?>
    <form method="post" class="admin-form">
      <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="save-page" /><input type="hidden" name="id" value="<?= e($p['id']) ?>" />
      <label>Title <input name="title" maxlength="120" required value="<?= e($p['title']) ?>" /></label>
      <label>Page text <textarea name="content" maxlength="20000" required><?= e($p['content']) ?></textarea></label>
      <button class="btn" type="submit">Save page</button>
    </form>
    <?php
}
function deleteForm(string $action, string $id, string $token): void
{
    ?><form method="post" onsubmit="return confirm('Remove this item? This cannot be undone.');"><input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="<?= e($action) ?>" /><input type="hidden" name="id" value="<?= e($id) ?>" /><button class="admin-delete" type="submit">Remove</button></form><?php
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" /><title>Admin | NYBaliCustoms</title><link rel="stylesheet" href="style.css" /></head>
<body><main class="container admin-main">
<h1>Site administration</h1><p>Signed in as <?= e($admin['name']) ?>. <a class="text-link" href="index.html">View site</a></p>
<form method="post"><input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="logout" /><button class="admin-delete" type="submit">Sign out</button></form>
<?php if ($error !== ''): ?><p class="admin-message" role="alert"><?= e($error) ?> Your changes were not saved; use your browser's back button to recover your input.</p><?php endif; ?>
<?php if ($notice !== ''): ?><p class="admin-message" role="status"><?= e($notice) ?></p><?php endif; ?>
<section><h2>Products</h2><p>Pick an image from the site's images folder, or upload a new one below.</p>
<details><summary>Upload image</summary><form method="post" class="admin-form" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="upload-image" />
  <label>Image file (JPG, PNG, GIF, WebP) <input type="file" name="image_file" accept="image/jpeg,image/png,image/gif,image/webp" required /></label>
  <button class="btn" type="submit">Upload to images folder</button>
</form></details>
<details><summary>Add product</summary><?php productForm(['id' => '', 'name' => '', 'series' => '', 'description' => '', 'image' => '', 'price_cents' => null], $token); ?></details>
<?php foreach ($products as $p): ?><details><summary><?= e($p['name']) ?> — <?= e(priceText($p['price_cents'])) ?></summary><?php productForm($p, $token); deleteForm('delete-product', $p['id'], $token); ?></details><?php endforeach; ?>
</section><section><h2>Content pages</h2><p>These pages appear in the site navigation.</p>
<details><summary>Add page</summary><?php pageForm(['id' => '', 'title' => '', 'content' => ''], $token); ?></details>
<?php foreach ($pages as $p): ?><details><summary><?= e($p['title']) ?></summary><?php pageForm($p, $token); deleteForm('delete-page', $p['id'], $token); ?></details><?php endforeach; ?>
</section><section><h2>Stripe payments</h2>
<?php $stripeEnv = ['STRIPE_SECRET_KEY' => 'Secret key (sk_...)', 'STRIPE_PUBLISHABLE_KEY' => 'Publishable key (pk_...)', 'STRIPE_WEBHOOK_SECRET' => 'Webhook signing secret (whsec_...)']; ?>
<p>Status: <?= stripeConfigured() ? 'configured. "Buy now" buttons show on products priced at $0.50 or more.' : 'not configured. Enter the secret and publishable keys to enable "Buy now" buttons.' ?></p>
<p>Webhook endpoint to add in Stripe (events payment_intent.succeeded, payment_intent.processing, payment_intent.payment_failed): <code><?= e(((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'YOUR-SITE') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\') . '/stripe-webhook.php') ?></code></p>
<form method="post" class="admin-form" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="save-stripe" />
  <?php foreach ($stripeEnv as $name => $label): ?><label><?= e($label) ?> <input type="password" name="<?= e($name) ?>" maxlength="260" autocomplete="off" placeholder="<?= stripeSetting($name) !== '' ? 'Saved — leave blank to keep' : '' ?>" /></label><?php endforeach; ?>
  <button class="btn" type="submit">Save Stripe settings</button>
</form>
</section><section><h2>Shipping rates (EasyPost)</h2>
<?php $shipEnv = ['EASYPOST_API_KEY' => ['EasyPost API key', true], 'SHIP_FROM_STREET1' => ['Ship-from street', false], 'SHIP_FROM_CITY' => ['Ship-from city', false], 'SHIP_FROM_STATE' => ['Ship-from state', false], 'SHIP_FROM_ZIP' => ['Ship-from ZIP', false], 'SHIP_FROM_COUNTRY' => ['Ship-from country (default US)', false], 'SHIP_PARCEL_LENGTH_IN' => ['Parcel length, in (default 10)', false], 'SHIP_PARCEL_WIDTH_IN' => ['Parcel width, in (default 8)', false], 'SHIP_PARCEL_HEIGHT_IN' => ['Parcel height, in (default 4)', false], 'SHIP_PARCEL_WEIGHT_OZ' => ['Parcel weight, oz (default 16)', false]]; ?>
<p>Status: <?= easypostConfigured() ? 'live rates enabled.' : 'not configured. Checkout uses flat shipping rates until the API key and ship-from ZIP are saved.' ?> Saved values are never shown; leave a field blank to keep it.</p>
<form method="post" class="admin-form" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="save-shipping" />
  <?php foreach ($shipEnv as $name => [$label, $secret]): ?><label><?= e($label) ?> <input type="<?= $secret ? 'password' : 'text' ?>" name="<?= e($name) ?>" maxlength="260" autocomplete="off" placeholder="<?= stripeSetting($name) !== '' ? 'Saved — leave blank to keep' : '' ?>" /></label><?php endforeach; ?>
  <button class="btn" type="submit">Save shipping settings</button>
</form>
</section><section><h2>Stripe analytics</h2>
<?php
$analytics = null; $analyticsError = '';
if (stripeConfigured()) {
    $cached = $_SESSION['stripe_analytics'] ?? null;
    if (is_array($cached) && $cached['at'] > time() - 300 && !isset($_GET['refresh'])) {
        $analytics = $cached['data'];
    } else {
        try {
            $analytics = stripeAnalytics(30);
            $_SESSION['stripe_analytics'] = ['at' => time(), 'data' => $analytics];
        } catch (Throwable $ex) {
            error_log((string) $ex);
            $analyticsError = 'Could not load Stripe data. Check the secret key (a restricted key needs read access to Charges, Balance and Disputes).';
        }
    }
}
$money = static fn ($cents) => '$' . number_format(((int) $cents) / 100, 2);
$sum = static fn (array $rows) => array_sum(array_map(static fn ($r) => (int) $r['amount'], $rows));
?>
<?php if (!stripeConfigured()): ?><p>Configure Stripe above to see analytics.</p>
<?php elseif ($analyticsError !== ''): ?><p class="admin-message" role="alert"><?= e($analyticsError) ?></p>
<?php elseif ($analytics): ?>
<p>Last <?= (int) $analytics['days'] ?> days (cached 5 minutes). <a class="text-link" href="admin.php?refresh=1">Refresh</a></p>
<?php if ($analytics['truncated']): ?><p>Showing the most recent 1,000 charges only.</p><?php endif; ?>
<table><tbody>
<tr><th>Gross sales</th><td><?= e($money($analytics['gross'])) ?></td></tr>
<tr><th>Refunded</th><td><?= e($money($analytics['refunded'])) ?></td></tr>
<tr><th>Net sales</th><td><?= e($money($analytics['gross'] - $analytics['refunded'])) ?></td></tr>
<tr><th>Successful / failed payments</th><td><?= (int) $analytics['succeeded'] ?> / <?= (int) $analytics['failed'] ?></td></tr>
<tr><th>Average order</th><td><?= e($money($analytics['succeeded'] ? intdiv($analytics['gross'], $analytics['succeeded']) : 0)) ?></td></tr>
<tr><th>Available balance</th><td><?= e($money($sum($analytics['balance']['available'] ?? []))) ?></td></tr>
<tr><th>Pending balance</th><td><?= e($money($sum($analytics['balance']['pending'] ?? []))) ?></td></tr>
<tr><th>Open disputes</th><td><?= (int) $analytics['open_disputes'] ?></td></tr>
</tbody></table>
<h3>Net sales by day</h3>
<?php if (!$analytics['daily']): ?><p>No sales in this period.</p><?php else: ?><table><thead><tr><th>Day (UTC)</th><th>Net</th></tr></thead><tbody>
<?php foreach ($analytics['daily'] as $day => $net): ?><tr><td><?= e($day) ?></td><td><?= e($money($net)) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<h3>Recent payments</h3>
<?php if (!$analytics['recent']): ?><p>No payments yet.</p><?php else: ?><table><thead><tr><th>Date</th><th>Amount</th><th>Status</th><th>Email</th></tr></thead><tbody>
<?php foreach ($analytics['recent'] as $c): ?><tr><td><?= e(gmdate('Y-m-d H:i', (int) $c['created'])) ?></td><td><?= e($money($c['amount'])) ?></td><td><?= e((string) $c['status']) ?><?= !empty($c['refunded']) ? ' (refunded)' : '' ?></td><td><?= e((string) ($c['billing_details']['email'] ?? $c['receipt_email'] ?? '')) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php endif; ?>
</section><section><h2>Orders</h2>
<?php if (!$orders): ?><p>No orders yet.</p><?php else: ?><table><thead><tr><th>Date</th><th>Product</th><th>Colors</th><th>Amount</th><th>Status</th><th>Email</th><th>Ship to</th><th>Label</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $i => $o): $ship = $o['shipping'] ? json_decode($o['shipping'], true) : null; $addr = is_array($ship) ? implode(', ', array_filter(array_merge([$ship['name'] ?? ''], array_map('strval', is_array($ship['address'] ?? null) ? $ship['address'] : [])))) : ''; ?>
<tr<?= $i >= 10 ? ' class="order-extra" hidden' : '' ?>><td><?= e($o['created_at']) ?></td><td><?= e($o['product_name']) ?></td><td><?php $opts = $o['options'] ? json_decode($o['options'], true) : null; if (is_array($opts) && is_array($opts['parts'] ?? null)): ?><div class="order-colors"><?php $bits = []; foreach ($opts['parts'] as $part) { $bits[] = e((string) ($part['label'] ?? '')) . ': ' . e((string) ($part['name'] ?? '')); } $bits[] = 'Carbon Honey: ' . e((string) ($opts['carbon_honey'] ?? '')); echo implode(' · ', $bits); ?></div><?php else: ?>—<?php endif; ?></td><td><?= e(priceText($o['amount_cents'])) ?></td><td><?= e($o['status']) ?></td><td><?= e($o['email']) ?></td><td><?= e($addr) ?></td><td><?php if ($addr !== ''): ?><a href="https://dashboard.stripe.com/<?= strncmp(stripeSecret(), 'sk_test_', 8) === 0 ? 'test/' : '' ?>payments/<?= e(rawurlencode($o['payment_intent_id'])) ?>" target="parcelcraft" onclick="window.open(this.href,'parcelcraft','popup,width=1200,height=850');return false;" rel="noopener noreferrer">Create label</a><?php endif; ?></td><td><?php deleteForm('delete-order', (string) $o['id'], $token); ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php if (count($orders) > 10): ?><button class="btn" type="button" id="toggle-orders" data-total="<?= count($orders) ?>">Show all <?= count($orders) ?> orders</button>
<script>document.getElementById('toggle-orders').onclick=function(){var r=document.querySelectorAll('.order-extra'),h=r[0].hidden;r.forEach(function(x){x.hidden=!h});this.textContent=h?'Show recent 10 only':'Show all '+this.dataset.total+' orders'}</script><?php endif; ?><?php endif; ?>
</section><section><h2>Administrators</h2>
<details><summary>Add administrator</summary>
<form method="post" class="admin-form">
  <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="create-admin" />
  <label>Name <input name="name" maxlength="120" required /></label>
  <label>Username <input name="username" minlength="3" maxlength="64" pattern="[A-Za-z0-9._-]{3,64}" autocomplete="off" required /></label>
  <label>Password (12-72 bytes) <input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required /></label>
  <button class="btn" type="submit">Create administrator</button>
</form></details>
</section></main></body></html>
