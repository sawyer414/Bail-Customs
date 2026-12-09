<?php
declare(strict_types=1);

function carbonHoneyVariants(): array
{
    $variants = [];
    foreach (['Thin', 'Medium', 'Thick'] as $name) {
        $variants[] = ['carbon-honey-' . strtolower($name), "Carbon Honey $name", 'PIVOT LUBRICANT', "$name-viscosity graphene pivot lubricant for smooth balisong action.", "images/CarbonHoney_$name.JPG", null];
    }
    return $variants;
}

function database(bool $seed = true): PDO
{
    static $db;
    if ($db instanceof PDO) {
        return $db;
    }

    $host = getenv('BAIL_DB_HOST') === false ? '127.0.0.1' : getenv('BAIL_DB_HOST');
    $name = getenv('BAIL_DB_NAME') === false ? 'Bail_Customs' : getenv('BAIL_DB_NAME');
    $user = getenv('BAIL_DB_USER') === false ? 'root' : getenv('BAIL_DB_USER');
    $password = getenv('BAIL_DB_PASSWORD') === false ? 'Pa$$word_1' : getenv('BAIL_DB_PASSWORD');
    $port = getenv('BAIL_DB_PORT') ?: '3306';
    if (!$host || !$name || !$user || $password === false || !preg_match('/^[0-9]{1,5}$/D', $port) ||
        preg_match('/[;\x00-\x1f]/', $host . $name)) {
        throw new RuntimeException('Configure BAIL_DB_PASSWORD and valid MySQL connection settings.');
    }
    $connection = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $connection->exec("CREATE TABLE IF NOT EXISTS site_meta (name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY) ENGINE=InnoDB");
    $connection->exec("CREATE TABLE IF NOT EXISTS products (id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, sort_order BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE, name VARCHAR(120) NOT NULL, series VARCHAR(120) NOT NULL, description TEXT NOT NULL, image TEXT NOT NULL, price_cents INT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $connection->exec("CREATE TABLE IF NOT EXISTS pages (id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, sort_order BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE, title VARCHAR(120) NOT NULL, content MEDIUMTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $connection->exec("CREATE TABLE IF NOT EXISTS admins (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, username VARCHAR(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $connection->exec("CREATE TABLE IF NOT EXISTS admin_login_attempts (address CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, attempts INT NOT NULL, expires_at BIGINT NOT NULL) ENGINE=InnoDB");
    $connection->exec("CREATE TABLE IF NOT EXISTS orders (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, payment_intent_id VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE, product_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, product_name VARCHAR(120) NOT NULL, amount_cents INT NOT NULL, status VARCHAR(32) CHARACTER SET ascii NOT NULL DEFAULT 'pending', email VARCHAR(255) NULL, shipping TEXT NULL, options TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if (!$connection->query("SHOW COLUMNS FROM orders LIKE 'options'")->fetch()) {
        $connection->exec('ALTER TABLE orders ADD COLUMN options TEXT NULL AFTER shipping');
    }
    $connection->exec("CREATE TABLE IF NOT EXISTS settings (name VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $connection->exec("INSERT IGNORE INTO site_meta (name) VALUES ('admin-bootstrap')");
    if ($seed) {
        $connection->beginTransaction();
        try {
            $inserted = $connection->exec("INSERT IGNORE INTO site_meta (name) VALUES ('site-initialized')");
            if ($inserted === 1) {
                $insert = $connection->prepare('INSERT INTO products (id, name, series, description, image, price_cents) VALUES (?, ?, ?, ?, ?, ?)');
                $insert->execute(['sankaku-pro', 'Sankaku Pro', 'SANKAKU SERIES', 'Drawing on extensive feedback from the original Sankaku, the Sankaku Pro represents a refined evolution with both thoughtful refinements and substantial improvements. Maintaining the familiar 2.4oz weight, we\'ve strategically redistributed mass lower in the design for better balance. More refined handle geometry and optimized handle gaps create a more responsive, comfortable experience, all while preserving the full customization capabilities that define NYBaliCustoms.

We\'re very confident in the durability of our trainer, but in case one does break we offer a free one time replacement. Cover shipping to send it back to us and back to you and we\'ll disassemble, fix, clean, and retune your trainer. This does not apply to any warped knives as we state not to let the knife be in temperatures above 120F. If any knives arrive damaged or warped send us a picture and we\'ll send you a new one free of charge, no questions asked.', 'images/SankakuPro.PNG', null]);
                foreach (carbonHoneyVariants() as $variant) {
                    $insert->execute($variant);
                }
            }
            // Split the former single Carbon Honey product into one product per viscosity.
            if ($connection->exec("INSERT IGNORE INTO site_meta (name) VALUES ('carbon-honey-split')") === 1) {
                $connection->exec("UPDATE products SET id = 'carbon-honey-medium', name = 'Carbon Honey Medium', description = 'Medium-viscosity graphene pivot lubricant for smooth balisong action.', image = 'images/CarbonHoney_Medium.JPG' WHERE id = 'carbon-honey'");
                $has = $connection->prepare('SELECT COUNT(*) FROM products WHERE id = ?');
                $has->execute(['carbon-honey-medium']);
                if ((int) $has->fetchColumn() === 1) {
                    $insert = $connection->prepare('INSERT IGNORE INTO products (id, name, series, description, image, price_cents) VALUES (?, ?, ?, ?, ?, ?)');
                    foreach (carbonHoneyVariants() as $variant) {
                        $insert->execute($variant);
                    }
                }
            }
            if ($connection->exec("INSERT IGNORE INTO site_meta (name) VALUES ('sankaku-pro-description-v2')") === 1) {
                $update = $connection->prepare('UPDATE products SET description = ? WHERE id = ?');
                $update->execute(['Drawing on extensive feedback from the original Sankaku, the Sankaku Pro represents a refined evolution with both thoughtful refinements and substantial improvements. Maintaining the familiar 2.4oz weight, we\'ve strategically redistributed mass lower in the design for better balance. More refined handle geometry and optimized handle gaps create a more responsive, comfortable experience, all while preserving the full customization capabilities that define NYBaliCustoms.

We\'re very confident in the durability of our trainer, but in case one does break we offer a free one time replacement. Cover shipping to send it back to us and back to you and we\'ll disassemble, fix, clean, and retune your trainer. This does not apply to any warped knives as we state not to let the knife be in temperatures above 120F. If any knives arrive damaged or warped send us a picture and we\'ll send you a new one free of charge, no questions asked.', 'sankaku-pro']);
            }
            $connection->commit();
        } catch (Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }
    $db = $connection;
    return $db;
}
