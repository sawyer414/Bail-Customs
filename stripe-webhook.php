<?php
declare(strict_types=1);
require __DIR__ . '/stripe.php';

$payload = (string) file_get_contents('php://input');
$header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
try {
    $secret = stripeSetting('STRIPE_WEBHOOK_SECRET');
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Error.');
}
if ($secret === '' || !verifyStripeSignature($payload, $header, $secret)) {
    http_response_code(400);
    exit('Invalid signature.');
}
$event = json_decode($payload, true);
try {
    if (is_array($event) && str_starts_with((string) ($event['type'] ?? ''), 'payment_intent.')) {
        updateOrderFromIntent(database(), $event['data']['object']);
    }
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    exit('Error.');
}
echo 'ok';
