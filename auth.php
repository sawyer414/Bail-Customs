<?php
declare(strict_types=1);
require_once __DIR__ . '/storage.php';

function initializeAuth(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, username TEXT NOT NULL COLLATE NOCASE UNIQUE, password_hash TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
    $db->exec('CREATE TABLE IF NOT EXISTS admin_login_attempts (address TEXT PRIMARY KEY, attempts INTEGER NOT NULL, expires_at INTEGER NOT NULL)');
}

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
    $db->exec('BEGIN IMMEDIATE');
    try {
        $stmt = $db->prepare('DELETE FROM admin_login_attempts WHERE expires_at <= ?');
        $stmt->execute([$now]);
        $stmt = $db->prepare('SELECT attempts, expires_at FROM admin_login_attempts WHERE address = ?');
        $stmt->execute([$address]);
        $attempt = $stmt->fetch();
        if ($attempt && (int) $attempt['expires_at'] > $now && (int) $attempt['attempts'] >= 5) {
            $db->exec('COMMIT');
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
            $db->exec('COMMIT');
            return (int) $admin['id'];
        }

        if (!$attempt || (int) $attempt['expires_at'] <= $now) {
            $stmt = $db->prepare('INSERT OR REPLACE INTO admin_login_attempts (address, attempts, expires_at) VALUES (?, 1, ?)');
            $stmt->execute([$address, $now + 900]);
        } else {
            $stmt = $db->prepare('UPDATE admin_login_attempts SET attempts = attempts + 1 WHERE address = ?');
            $stmt->execute([$address]);
        }
        $db->exec('COMMIT');
        return null;
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}
