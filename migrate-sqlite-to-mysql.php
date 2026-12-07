<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/db_connect.php';

try {
    if ($argc !== 2 || !is_file($argv[1]) || !is_readable($argv[1])) {
        throw new RuntimeException('Usage: php migrate-sqlite-to-mysql.php /path/to/existing/site.sqlite');
    }
    $sqlite = new PDO('sqlite:' . $argv[1], null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $sqlite->beginTransaction();
    $mysql = database(false);
    $mysql->beginTransaction();
    try {
        $mysql->query("SELECT name FROM site_meta WHERE name = 'admin-bootstrap' FOR UPDATE")->fetch();
        $initialized = $mysql->query("SELECT name FROM site_meta WHERE name = 'site-initialized' FOR UPDATE")->fetch();
        foreach (['products', 'pages', 'admins', 'admin_login_attempts'] as $table) {
            if ($initialized || (int) $mysql->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) {
                throw new RuntimeException('The MySQL database is not fresh. Migration will not overwrite existing data.');
            }
        }

        foreach ([
            'products' => ['id', 'name', 'series', 'description', 'image', 'price_cents'],
            'pages' => ['id', 'title', 'content'],
            'admins' => ['id', 'name', 'username', 'password_hash', 'created_at'],
        ] as $table => $columns) {
            $exists = $sqlite->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
            $exists->execute([$table]);
            if (!$exists->fetchColumn()) {
                if ($table === 'admins') {
                    continue;
                }
                throw new RuntimeException("SQLite source is missing the $table table.");
            }
            $fields = implode(', ', $columns);
            $rows = $sqlite->query("SELECT $fields FROM $table ORDER BY rowid");
            $insert = $mysql->prepare("INSERT INTO $table ($fields) VALUES (" . implode(', ', array_fill(0, count($columns), '?')) . ')');
            while ($row = $rows->fetch(PDO::FETCH_NUM)) {
                $insert->execute($row);
            }
        }
        $mysql->exec("INSERT INTO site_meta (name) VALUES ('site-initialized')");
        $mysql->commit();
        $sqlite->commit();
    } catch (Throwable $e) {
        if ($mysql->inTransaction()) {
            $mysql->rollBack();
        }
        throw $e;
    }
    fwrite(STDOUT, "SQLite data migrated to MySQL. The original SQLite file was not changed.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
    exit(1);
}
