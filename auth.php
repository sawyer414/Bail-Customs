<?php
declare(strict_types=1);
require_once __DIR__ . '/storage.php';

function createAdmin(PDO $db, $name, $username, $password): void
{
    if (!is_string($name) || trim($name) === '' || strlen(trim($name)) > 120 ||
        !is_string($username) || !preg_match('/^[a-zA-Z0-9._-]{3,64}$/D', $username) ||
        !is_string($password) || strlen($password) < 12 || strlen($password) > 72 ||
        strpos($password, "\0") !== false) {
        throw new InvalidArgumentException('Enter a name, a username of 3-64 letters, numbers, dots, underscores or hyphens, and a password of 12-72 bytes.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Unable to hash password.');
    }
    $stmt = $db->prepare('INSERT INTO admins (name, username, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([trim($name), $username, $hash]);
}

function loginAdmin(PDO $db, $username, $password, string $address): ?int
{
    $address = hash('sha256', $address);
    $now = time();
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO admin_login_attempts (address, attempts, expires_at) VALUES (?, 0, ?) ON DUPLICATE KEY UPDATE address = address');
        $stmt->execute([$address, $now + 900]);
        $stmt = $db->prepare('SELECT attempts, expires_at FROM admin_login_attempts WHERE address = ? FOR UPDATE');
        $stmt->execute([$address]);
        $attempt = $stmt->fetch();
        if ($attempt && (int) $attempt['expires_at'] > $now && (int) $attempt['attempts'] >= 5) {
            $db->commit();
            return null;
        }

        $admin = false;
        $validPassword = is_string($password) && strlen($password) >= 12 && strlen($password) <= 72 && strpos($password, "\0") === false;
        if (is_string($username) && strlen($username) <= 64 && $validPassword) {
            $stmt = $db->prepare('SELECT id, password_hash FROM admins WHERE username = ?');
            $stmt->execute([$username]);
            $admin = $stmt->fetch();
        }
        $hash = $admin ? $admin['password_hash'] : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = $validPassword && password_verify($password, $hash);
        if ($admin && $valid) {
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                if ($newHash === false) {
                    throw new RuntimeException('Unable to hash password.');
                }
                $stmt = $db->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                $stmt->execute([$newHash, $admin['id']]);
            }
            $stmt = $db->prepare('DELETE FROM admin_login_attempts WHERE address = ?');
            $stmt->execute([$address]);
            $db->commit();
            return (int) $admin['id'];
        }

        if (!$attempt || (int) $attempt['expires_at'] <= $now) {
            $stmt = $db->prepare('UPDATE admin_login_attempts SET attempts = 1, expires_at = ? WHERE address = ?');
            $stmt->execute([$now + 900, $address]);
        } else {
            $stmt = $db->prepare('UPDATE admin_login_attempts SET attempts = attempts + 1 WHERE address = ?');
            $stmt->execute([$address]);
        }
        $db->commit();
        return null;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
