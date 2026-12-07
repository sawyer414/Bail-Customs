<?php
declare(strict_types=1);
require __DIR__ . '/stripe.php';
require __DIR__ . '/shipping.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('{"error":"POST required."}');
}
$input = json_decode((string) file_get_contents('php://input'), true);
$intentId = is_array($input) && is_string($input['payment_intent_id'] ?? null) ? $input['payment_intent_id'] : '';
$address = [];
foreach (['line1', 'line2', 'city', 'state', 'postal_code', 'country'] as $field) {
    $value = is_array($input) && is_array($input['address'] ?? null) ? ($input['address'][$field] ?? '') : '';
    $address[$field] = is_string($value) ? substr(trim($value), 0, 120) : '';
}
if (!preg_match('/^pi_[A-Za-z0-9]+$/D', $intentId) || !preg_match('/^[A-Za-z]{2}$/D', $address['country'])) {
    http_response_code(400);
    exit('{"error":"Invalid request."}');
}

try {
    $db = database();
    $stmt = $db->prepare('SELECT o.status, p.price_cents FROM orders o JOIN products p ON p.id = o.product_id WHERE o.payment_intent_id = ?');
    $stmt->execute([$intentId]);
    $order = $stmt->fetch();
    if (!$order || $order['price_cents'] === null || $order['status'] !== 'pending') {
        http_response_code(400);
        exit('{"error":"This order can no longer be changed."}');
    }
    $shipping = shippingQuoteCents($address);
    $total = (int) $order['price_cents'] + $shipping;
    stripeRequest('POST', 'payment_intents/' . $intentId, ['amount' => $total]);
    $db->prepare('UPDATE orders SET amount_cents = ? WHERE payment_intent_id = ?')->execute([$total, $intentId]);
    echo json_encode(['shipping_cents' => $shipping, 'total_cents' => $total], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo '{"error":"Unable to calculate shipping."}';
}
