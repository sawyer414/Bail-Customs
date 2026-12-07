<?php
declare(strict_types=1);
require_once __DIR__ . '/storage.php';

function stripeSecret(): string
{
    $key = stripeSetting('STRIPE_SECRET_KEY');
    if ($key === '') {
        throw new RuntimeException('Configure the Stripe secret key in the admin page.');
    }
    return $key;
}

function stripeRequest(string $method, string $path, array $params = []): array
{
    $ch = curl_init('https://api.stripe.com/v1/' . $path);
    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERPWD => stripeSecret() . ':',
    ];
    if ($method === 'POST') {
        $options[CURLOPT_POSTFIELDS] = http_build_query($params);
    }
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) {
        $message = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Stripe request failed: ' . $message);
    }
    curl_close($ch);
    $data = json_decode($body, true);
    if (!is_array($data) || $status >= 400) {
        throw new RuntimeException('Stripe error (' . $status . '): ' . $body);
    }
    return $data;
}

function verifyStripeSignature(string $payload, string $header, string $secret, int $tolerance = 300): bool
{
    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $header) as $part) {
        $pair = explode('=', trim($part), 2);
        if (count($pair) !== 2) {
            continue;
        }
        if ($pair[0] === 't') {
            $timestamp = $pair[1];
        } elseif ($pair[0] === 'v1') {
            $signatures[] = $pair[1];
        }
    }
    if ($timestamp === null || !ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
        return false;
    }
    $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) {
            return true;
        }
    }
    return false;
}

function updateOrderFromIntent(PDO $db, array $intent): void
{
    $shipping = $intent['shipping'] ?? null;
    $stmt = $db->prepare('UPDATE orders SET status = ?, email = COALESCE(?, email), shipping = COALESCE(?, shipping) WHERE payment_intent_id = ?');
    $stmt->execute([
        (string) ($intent['status'] ?? 'pending'),
        $intent['receipt_email'] ?? null,
        is_array($shipping) ? json_encode($shipping, JSON_THROW_ON_ERROR) : null,
        (string) $intent['id'],
    ]);
}
