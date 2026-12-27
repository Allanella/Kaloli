<?php
declare(strict_types=1);

session_start();
$lockFile = __DIR__ . '/install.lock';
if (is_file($lockFile) && is_file(__DIR__ . '/config.php')) {
    exit('The installer is locked. Delete install.lock only if you must reinstall.');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? 'localhost');
    $name = trim($_POST['db_name'] ?? '');
    $user = trim($_POST['db_user'] ?? '');
    $pass = (string) ($_POST['db_pass'] ?? '');
    $adminPass = (string) ($_POST['admin_pass'] ?? '');

    try {
        if ($name === '' || $user === '' || strlen($adminPass) < 8) {
            throw new RuntimeException('Enter the cPanel database details and an admin password of at least 8 characters.');
        }
        $safeName = str_replace('`', '', $name);
        $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        try {
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $safeName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        } catch (Throwable $ignored) {
            // Shared cPanel accounts usually create the database in the control panel first.
        }
        $pdo->exec('USE `' . $safeName . '`');
        $sql = file_get_contents(__DIR__ . '/schema.sql');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement === '' || str_starts_with($statement, '--')) {
                continue;
            }
            $pdo->exec($statement);
        }
        require __DIR__ . '/includes/seed.php';
        seed_database($pdo, $adminPass);

        $config = "<?php\nreturn [\n    'db_host' => " . var_export($host, true) . ",\n    'db_name' => " . var_export($name, true) . ",\n    'db_user' => " . var_export($user, true) . ",\n    'db_pass' => " . var_export($pass, true) . ",\n];\n";
        if (file_put_contents(__DIR__ . '/config.php', $config) === false) {
            throw new RuntimeException('Could not write config.php. Make the site folder writable, then try again.');
        }
        foreach (['uploads', 'uploads/gallery', 'uploads/students', 'uploads/news', 'uploads/leadership'] as $dir) {
            if (!is_dir(__DIR__ . '/' . $dir)) {
                mkdir(__DIR__ . '/' . $dir, 0755, true);
            }
        }
        file_put_contents($lockFile, date('c'));
        $success = 'Installation completed. Sign in at /admin/ with username admin and the password you just set. Change that password immediately.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install school system</title>
  <style>
    body { font-family: Segoe UI, sans-serif; background: #0d2338; color: #142f4a; display: grid; place-items: center; min-height: 100vh; margin: 0; }
    form, .box { background: #fff; width: min(520px, 92vw); padding: 24px; border-radius: 16px; }
    label { display: block; font-weight: 700; margin-top: 10px; }
    input { width: 100%; padding: 10px; margin-top: 4px; }
    button { margin-top: 16px; background: #bd703f; color: #fff; border: 0; padding: 12px 16px; border-radius: 999px; font-weight: 700; }
    .error { color: #991b1b; }
    .ok { color: #166534; }
  </style>
</head>
<body>
  <form method="post">
    <h1>Install on cPanel</h1>
    <p>Create a MySQL database in cPanel first, then enter those details here. All school records will stay in that database.</p>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="ok"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <label>Database host</label>
    <input name="db_host" value="localhost">
    <label>Database name</label>
    <input name="db_name" required placeholder="cpaneluser_school">
    <label>Database user</label>
    <input name="db_user" required>
    <label>Database password</label>
    <input name="db_pass" type="password">
    <label>First admin password</label>
    <input name="admin_pass" type="password" required minlength="8">
    <button type="submit">Install system</button>
  </form>
</body>
</html>
