<?php
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php?r=login');
    }
    if (!empty($user['must_change_password']) && ($_GET['r'] ?? '') !== 'password') {
        redirect('index.php?r=password');
    }
    return $user;
}

function require_roles(array $roles): array
{
    $user = require_login();
    if ($user['role'] !== 'admin' && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
    return $user;
}

function can(array $roles): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    return $user['role'] === 'admin' || in_array($user['role'], $roles, true);
}

function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }
    session_regenerate_id(true);
    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    audit('login', $user['username']);
    return true;
}
