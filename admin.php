<?php
declare(strict_types=1);
require __DIR__ . '/storage.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

try {
    $db = database();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Cannot open site data. Check the server logs and data directory permissions.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Invalid form token. Reload the page and try again.');
    }
    try {
        $action = $_POST['action'] ?? '';
        $id = $_POST['id'] ?? '';
        if (!is_string($action) || !is_string($id) || ($id !== '' && !preg_match('/^[a-z0-9-]{1,64}$/D', $id))) {
            throw new InvalidArgumentException('Invalid request.');
        }
        if (in_array($action, ['delete-product', 'delete-page'], true)) {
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

$products = $db->query('SELECT * FROM products ORDER BY rowid')->fetchAll();
$pages = $db->query('SELECT * FROM pages ORDER BY rowid')->fetchAll();
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$token = e($_SESSION['csrf']);
function productForm(array $p, string $token): void
{
    $price = $p['price_cents'] === null ? '' : number_format((int) $p['price_cents'] / 100, 2, '.', '');
    ?>
    <form method="post" class="admin-form">
      <input type="hidden" name="csrf" value="<?= $token ?>" /><input type="hidden" name="action" value="save-product" /><input type="hidden" name="id" value="<?= e($p['id']) ?>" />
      <label>Name <input name="name" maxlength="120" required value="<?= e($p['name']) ?>" /></label>
      <label>Series or category <input name="series" maxlength="120" value="<?= e($p['series']) ?>" /></label>
      <label>Description <textarea name="description" maxlength="5000" required><?= e($p['description']) ?></textarea></label>
      <label>Image path <input name="image" maxlength="2048" placeholder="images/example.jpg" value="<?= e($p['image']) ?>" /></label>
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
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8" /><meta name="viewport" content="width=device-width, initial-scale=1" /><title>Admin | Bail Customs</title><link rel="stylesheet" href="style.css" /></head>
<body><main class="container admin-main">
<h1>Site administration</h1><p><strong>Warning: this page has no access control. Anyone who can reach it can change or delete your content.</strong></p><p><a class="text-link" href="index.html">View site</a></p>
<?php if ($error !== ''): ?><p class="admin-message" role="alert"><?= e($error) ?> Your changes were not saved; use your browser's back button to recover your input.</p><?php endif; ?>
<?php if ($notice !== ''): ?><p class="admin-message" role="status"><?= e($notice) ?></p><?php endif; ?>
<section><h2>Products</h2><p>Images must already exist in the site's images folder.</p>
<details><summary>Add product</summary><?php productForm(['id' => '', 'name' => '', 'series' => '', 'description' => '', 'image' => '', 'price_cents' => null], $token); ?></details>
<?php foreach ($products as $p): ?><details><summary><?= e($p['name']) ?> — <?= e(priceText($p['price_cents'])) ?></summary><?php productForm($p, $token); deleteForm('delete-product', $p['id'], $token); ?></details><?php endforeach; ?>
</section><section><h2>Content pages</h2><p>These pages appear in the site navigation.</p>
<details><summary>Add page</summary><?php pageForm(['id' => '', 'title' => '', 'content' => ''], $token); ?></details>
<?php foreach ($pages as $p): ?><details><summary><?= e($p['title']) ?></summary><?php pageForm($p, $token); deleteForm('delete-page', $p['id'], $token); ?></details><?php endforeach; ?>
</section></main></body></html>
