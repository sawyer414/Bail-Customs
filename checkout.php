<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';

try {
    $publishableKey = stripeSetting('STRIPE_PUBLISHABLE_KEY');
    $stmt = database()->prepare('SELECT id, name, price_cents FROM products WHERE id = ?');
    $stmt->execute([is_string($_GET['id'] ?? null) ? $_GET['id'] : '']);
    $product = $stmt->fetch();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Product data is unavailable.');
}
if (!$product || $product['price_cents'] === null || (int) $product['price_cents'] < 50) {
    http_response_code(404);
    exit('This product is not available for online purchase.');
}
if ($publishableKey === '') {
    http_response_code(500);
    exit('Online checkout is not configured.');
}
$buildKeys = array_merge(array_keys(CUSTOM_PARTS), ['carbon-honey']);
$build = [];
foreach ($buildKeys as $key) {
    if (is_string($_GET[$key] ?? null)) {
        $build[$key] = $_GET[$key];
    }
}
$buildJson = customBuildJson($build) === null ? '' : json_encode($build, JSON_THROW_ON_ERROR);
// The customizable knife must be bought through its customizer so the chosen colors are recorded with the order.
if ($buildJson === '' && $product['id'] === 'sankaku-pro') {
    header('Location: ' . productUrl($product['id']), true, 303);
    exit;
}
pageHeader('Checkout');
?>
<main class="detail-page"><div class="container">
<h1>Checkout</h1>
<p><?= e($product['name']) ?> — <?= e(priceText($product['price_cents'])) ?></p>
<p id="order-summary">Shipping and total are calculated from your address.</p>
<form id="payment-form" class="admin-form" data-product="<?= e($product['id']) ?>" data-key="<?= e($publishableKey) ?>" data-build="<?= e($buildJson) ?>">
  <label>Email for receipt <input type="email" id="email" autocomplete="email" required /></label>
  <div id="address-element"></div>
  <div id="payment-element"></div>
  <button class="btn" id="submit" type="submit">Pay</button>
  <p id="payment-message" role="alert"></p>
</form>
<a class="back-link" href="<?= e(productUrl($product['id'])) ?>">← Back to product</a>
</div></main>
<script src="https://js.stripe.com/v3/"></script>
<script src="checkout.js"></script>
<?php pageFooter(); ?>
