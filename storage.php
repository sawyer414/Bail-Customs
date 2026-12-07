<?php
declare(strict_types=1);

require_once __DIR__ . '/db_connect.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function productUrl(string $id): string
{
    if (in_array($id, ['sankaku-pro', 'carbon-honey'], true)) {
        return $id . '.html';
    }
    return 'product.php?id=' . rawurlencode($id);
}

function priceText($cents): string
{
    return $cents === null ? 'Contact for pricing' : '$' . number_format((int) $cents / 100, 2);
}

// Stripe settings saved in the admin page; environment variables take precedence.
function stripeSetting(string $name): string
{
    $value = getenv($name);
    if (is_string($value) && $value !== '') {
        return $value;
    }
    $stmt = database()->prepare('SELECT value FROM settings WHERE name = ?');
    $stmt->execute([$name]);
    $stored = $stmt->fetchColumn();
    return is_string($stored) ? $stored : '';
}

function stripeConfigured(): bool
{
    return stripeSetting('STRIPE_SECRET_KEY') !== '' && stripeSetting('STRIPE_PUBLISHABLE_KEY') !== '';
}
