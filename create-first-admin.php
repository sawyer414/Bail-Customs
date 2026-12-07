<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/auth.php';

try {
    $db = database();
    initializeAuth($db);
    fwrite(STDOUT, "Name: ");
    $name = rtrim((string) fgets(STDIN), "\r\n");
    fwrite(STDOUT, "Username: ");
    $username = rtrim((string) fgets(STDIN), "\r\n");
    fwrite(STDOUT, "Password (input is visible): ");
    $password = rtrim((string) fgets(STDIN), "\r\n");

    $db->exec('BEGIN IMMEDIATE');
    try {
        if ((int) $db->query('SELECT COUNT(*) FROM admins')->fetchColumn() !== 0) {
            throw new RuntimeException('An administrator already exists. Sign in to create additional accounts.');
        }
        createAdmin($db, $name, $username, $password);
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
    fwrite(STDOUT, "Administrator created.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Unable to create administrator: " . $e->getMessage() . "\n");
    exit(1);
}
