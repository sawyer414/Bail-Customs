<?php
declare(strict_types=1);
require __DIR__ . '/public-layout.php';
require __DIR__ . '/stripe.php';

$clientSecret = $_GET['payment_intent_client_secret'] ?? '';
$intentId = is_string($clientSecret) && preg_match('/^(pi_[A-Za-z0-9]+)_secret_/D', $clientSecret, $m) ? $m[1] : '';
$status = 'unknown';
if ($intentId !== '') {
    try {
        $intent = stripeRequest('GET', 'payment_intents/' . $intentId);
        updateOrderFromIntent(database(), $intent);
        $status = (string) $intent['status'];
    } catch (Throwable $e) {
        error_log((string) $e);
    }
}
$messages = [
    'succeeded' => 'Thank you! Your payment was received and a receipt is on its way.',
    'processing' => 'Your payment is processing. We will confirm once it completes.',
    'requires_payment_method' => 'Your payment was not successful. Please try again.',
];
pageHeader('Order status');
?>
<main class="detail-page"><div class="container">
<h1>Order status</h1>
<p><?= e($messages[$status] ?? 'We could not confirm your payment status. Please contact us if you were charged.') ?></p>
<a class="back-link" href="all-products.html">← Back to all products</a>
</div></main>
<?php pageFooter(); ?>
