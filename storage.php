<?php
declare(strict_types=1);

function database(): PDO
{
    static $db;
    if ($db instanceof PDO) {
        return $db;
    }

    $dir = getenv('BAIL_DATA_DIR') ?: dirname(__DIR__) . '/bail-customs-data';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Cannot create the data directory.');
    }
    $db = new PDO('sqlite:' . $dir . '/site.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec('BEGIN IMMEDIATE');
    try {
        $initialized = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'products'")->fetch();
        $db->exec('CREATE TABLE IF NOT EXISTS products (id TEXT PRIMARY KEY, name TEXT NOT NULL, series TEXT NOT NULL, description TEXT NOT NULL, image TEXT NOT NULL, price_cents INTEGER)');
        $db->exec('CREATE TABLE IF NOT EXISTS pages (id TEXT PRIMARY KEY, title TEXT NOT NULL, content TEXT NOT NULL)');
        if (!$initialized) {
            $insert = $db->prepare('INSERT INTO products VALUES (?, ?, ?, ?, ?, ?)');
            $insert->execute(['sankaku-pro', 'Sankaku Pro', 'SANKAKU SERIES', 'A distinctive Bail Customs design. Contact us for current availability and details.', 'images/SankakuPro.PNG', null]);
            $insert->execute(['carbon-honey', 'Carbon Honey', 'PIVOT LUBRICANT', 'Graphene pivot lubricant for smooth balisong action. Choose the viscosity that suits your setup.', 'images/CarbonHoney_Medium.JPG', null]);
        }
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    return $db;
}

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
