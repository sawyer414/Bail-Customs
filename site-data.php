<?php
declare(strict_types=1);
require __DIR__ . '/storage.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $db = database();
    $buyable = stripeConfigured();
    $products = $db->query('SELECT id, name, series, description, image, price_cents FROM products ORDER BY sort_order')->fetchAll();
    foreach ($products as &$product) {
        $product['url'] = productUrl($product['id']);
        $product['price_text'] = priceText($product['price_cents']);
        $product['checkout_url'] = $buyable && $product['price_cents'] !== null && (int) $product['price_cents'] >= 50
            ? 'checkout.php?id=' . rawurlencode($product['id']) : null;
    }
    unset($product);
    echo json_encode(['products' => $products, 'pages' => $db->query('SELECT id, title FROM pages ORDER BY sort_order')->fetchAll()], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo '{"error":"Site data is unavailable."}';
}
