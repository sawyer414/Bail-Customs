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
    $url = 'https://api.stripe.com/v1/' . $path;
    if ($method === 'GET' && $params) {
        $url .= '?' . http_build_query($params);
    }
    $ch = curl_init($url);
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

function stripeAnalytics(int $days = 30): array
{
    $since = time() - $days * 86400;
    $charges = [];
    $params = ['limit' => 100, 'created' => ['gte' => $since]];
    for ($page = 0; $page < 10; $page++) {
        $res = stripeRequest('GET', 'charges', $params);
        foreach ($res['data'] as $c) {
            $charges[] = $c;
        }
        if (empty($res['has_more']) || !$res['data']) {
            break;
        }
        $params['starting_after'] = end($res['data'])['id'];
    }
    $stats = ['days' => $days, 'gross' => 0, 'refunded' => 0, 'succeeded' => 0, 'failed' => 0, 'currency' => 'usd', 'recent' => array_slice($charges, 0, 10), 'daily' => [], 'truncated' => $page >= 10];
    foreach ($charges as $c) {
        if (($c['status'] ?? '') === 'succeeded') {
            $stats['gross'] += (int) $c['amount'];
            $stats['refunded'] += (int) ($c['amount_refunded'] ?? 0);
            $stats['succeeded']++;
            $stats['currency'] = $c['currency'] ?? 'usd';
            $day = gmdate('Y-m-d', (int) $c['created']);
            $stats['daily'][$day] = ($stats['daily'][$day] ?? 0) + (int) $c['amount'] - (int) ($c['amount_refunded'] ?? 0);
        } elseif (($c['status'] ?? '') === 'failed') {
            $stats['failed']++;
        }
    }
    krsort($stats['daily']);
    $stats['balance'] = stripeRequest('GET', 'balance');
    $disputes = stripeRequest('GET', 'disputes', ['limit' => 100]);
    $stats['open_disputes'] = count(array_filter($disputes['data'], static fn ($d) => in_array($d['status'] ?? '', ['needs_response', 'warning_needs_response', 'under_review'], true)));
    return $stats;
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
    sendReceiptEmail($db, $intent);
}

// Emails the customer a receipt once per order; the site_meta row is an atomic "already sent" claim.
function sendReceiptEmail(PDO $db, array $intent): void
{
    if (($intent['status'] ?? '') !== 'succeeded') {
        return;
    }
    $stmt = $db->prepare('SELECT product_name, amount_cents, email, shipping FROM orders WHERE payment_intent_id = ?');
    $stmt->execute([(string) $intent['id']]);
    $order = $stmt->fetch();
    $to = $order ? (string) $order['email'] : '';
    if ($to === '' || preg_match('/[\r\n,;<>]/', $to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $claim = $db->prepare('INSERT IGNORE INTO site_meta (name) VALUES (?)');
    $claim->execute(['receipt-' . $intent['id']]);
    if ($claim->rowCount() !== 1) {
        return;
    }
    $ship = $order['shipping'] ? json_decode((string) $order['shipping'], true) : null;
    $addr = is_array($ship) ? implode(', ', array_filter(array_merge([$ship['name'] ?? ''], array_map('strval', is_array($ship['address'] ?? null) ? $ship['address'] : [])))) : '';
    $host = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    $from = getenv('RECEIPT_FROM_EMAIL') ?: 'orders@' . $host;
    $body = "Thank you for your order!\r\n\r\nItem: " . str_replace(["\r", "\n"], ' ', (string) $order['product_name']) .
        "\r\nTotal paid (including shipping): " . priceText($order['amount_cents']) .
        "\r\nOrder reference: " . $intent['id'] .
        ($addr !== '' ? "\r\nShipping to: " . str_replace(["\r", "\n"], ' ', $addr) : '') . "\r\n";
    $sent = mail($to, 'Your Bail Customs receipt', $body, "From: $from\r\nContent-Type: text/plain; charset=UTF-8");
    if (!$sent) {
        $db->prepare('DELETE FROM site_meta WHERE name = ?')->execute(['receipt-' . $intent['id']]);
        error_log('Receipt email failed for ' . $intent['id']);
    }
}
