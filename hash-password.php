<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

fwrite(STDERR, "Password (input is visible): ");
$input = fgets(STDIN);
if ($input === false) {
    fwrite(STDERR, "Unable to read password.\n");
    exit(1);
}
$password = rtrim($input, "\r\n");
if (strlen($password) < 12 || strlen($password) > 72 || strpos($password, "\0") !== false) {
    fwrite(STDERR, "Password must be 12-72 bytes and must not contain a null byte.\n");
    exit(1);
}

try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Unable to hash password.');
    }
    fwrite(STDOUT, $hash . "\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Unable to hash password: " . $e->getMessage() . "\n");
    exit(1);
}
