<?php
declare(strict_types=1);

require_once __DIR__ . '/db_connect.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

const CUSTOM_PALETTE = ['#000000' => 'Black', '#A6A6A6' => 'Gray', '#FFFFFF' => 'White', '#77FF58' => 'Green', '#00E5F0' => 'Cyan', '#008BE0' => 'Blue', '#8000D5' => 'Purple', '#E000FF' => 'Magenta', '#EE95EE' => 'Pink', '#FF0000' => 'Red', '#FF8C00' => 'Orange'];
const CUSTOM_PARTS = ['part-blade-body' => 'Blade body', 'part-blade-edge' => 'Blade edge', 'part-safe-body' => 'Safe handle body', 'part-safe-scale' => 'Safe handle scale', 'part-safe-spacer' => 'Safe handle spacer', 'part-bite-body' => 'Bite handle body', 'part-bite-scale' => 'Bite handle scale', 'part-bite-spacer' => 'Bite handle spacer'];
const CUSTOM_HONEY = ['Thin', 'Medium', 'Thick'];

// Validates a customer's chosen build against the palette; returns a JSON string of labelled choices, or null.
function customBuildJson($build): ?string
{
    if (!is_array($build)) {
        return null;
    }
    $parts = [];
    foreach (CUSTOM_PARTS as $key => $label) {
        $hex = is_string($build[$key] ?? null) ? strtoupper($build[$key]) : '';
        if (!isset(CUSTOM_PALETTE[$hex])) {
            return null;
        }
        $parts[] = ['label' => $label, 'name' => CUSTOM_PALETTE[$hex], 'hex' => $hex];
    }
    $honey = is_string($build['carbon-honey'] ?? null) ? $build['carbon-honey'] : '';
    if (!in_array($honey, CUSTOM_HONEY, true)) {
        return null;
    }
    return json_encode(['parts' => $parts, 'carbon_honey' => $honey], JSON_THROW_ON_ERROR);
}

function productUrl(string $id): string
{
    if ($id === 'sankaku-pro') {
        return 'product.php?id=sankaku-pro';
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
