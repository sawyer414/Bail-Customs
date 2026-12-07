<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';

try {
    $stmt = database()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([is_string($_GET['id'] ?? null) ? $_GET['id'] : '']);
    $product = $stmt->fetch();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Product data is unavailable.');
}
if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}
pageHeader($product['name']);
if ($product['id'] === 'sankaku-pro') {
    require __DIR__ . '/customizer-view.php';
    pageFooter();
    return;
}
?>
<main class="detail-page"><div class="container detail-layout">
<div class="product-art detail-art"><?php if ($product['image'] !== ''): ?><img class="product-photo" src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" /><?php endif; ?></div>
<div class="detail-copy"><p class="eyebrow"><?= e($product['series']) ?></p><h1><?= e($product['name']) ?></h1><p><?= nl2br(e($product['description'])) ?></p><p><?= e(priceText($product['price_cents'])) ?></p><?php if ($product['price_cents'] !== null && (int) $product['price_cents'] >= 50): ?><a class="btn" href="checkout.php?id=<?= rawurlencode($product['id']) ?>">Buy now</a><?php else: ?><a class="btn" href="contact.html">Contact about this product</a><?php endif; ?><a class="back-link" href="all-products.html">← Back to all products</a></div>
</div></main>
<?php pageFooter(); ?>
