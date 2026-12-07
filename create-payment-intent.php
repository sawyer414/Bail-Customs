<?php
declare(strict_types=1);
require __DIR__ . '/stripe.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('{"error":"POST required."}');
}
$input = json_decode((string) file_get_contents('php://input'), true);
$productId = is_array($input) && is_string($input['product_id'] ?? null) ? $input['product_id'] : '';

try {
    $db = database();
    $stmt = $db->prepare('SELECT id, name, price_cents FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product || $product['price_cents'] === null || (int) $product['price_cents'] < 50) {
        http_response_code(400);
        exit('{"error":"This product is not available for online purchase."}');
    }
    // The amount always comes from the database, never from the client.
    $intent = stripeRequest('POST', 'payment_intents', [
        'amount' => (int) $product['price_cents'],
        'currency' => 'usd',
        'automatic_payment_methods' => ['enabled' => 'true'],
        'description' => $product['name'],
        'metadata' => ['product_id' => $product['id']],
    ]);
    $stmt = $db->prepare('INSERT INTO orders (payment_intent_id, product_id, product_name, amount_cents) VALUES (?, ?, ?, ?)');
    $stmt->execute([$intent['id'], $product['id'], $product['name'], (int) $product['price_cents']]);
    echo json_encode(['clientSecret' => $intent['client_secret']], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo '{"error":"Unable to start checkout."}';
}
