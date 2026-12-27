<?php
declare(strict_types=1);
require_roles(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('INSERT INTO users (full_name, username, email, password_hash, role, must_change_password) VALUES (?, ?, ?, ?, ?, 1)')
        ->execute([
            trim($_POST['full_name'] ?? ''),
            trim($_POST['username'] ?? ''),
            trim($_POST['email'] ?? ''),
            password_hash((string) $_POST['password'], PASSWORD_DEFAULT),
            $_POST['role'] ?? 'teacher',
        ]);
    flash('success', 'Staff account created. They must change the password at first login.');
    redirect('index.php?r=users');
}

$users = db()->query('SELECT id, full_name, username, email, role, is_active, last_login_at FROM users ORDER BY full_name')->fetchAll();
admin_header('Staff accounts');
?>
<div class="panel">
  <form method="post" class="grid-3">
    <?= csrf_field() ?>
    <div><label>Full name</label><input name="full_name" required></div>
    <div><label>Username</label><input name="username" required></div>
    <div><label>Email</label><input name="email" type="email"></div>
    <div><label>Temporary password</label><input name="password" required></div>
    <div><label>Role</label>
      <select name="role">
        <option value="admin">Administrator</option>
        <option value="headteacher">Headteacher</option>
        <option value="dos">Director of Studies</option>
        <option value="teacher">Teacher</option>
        <option value="class_teacher">Class teacher</option>
        <option value="bursar">Bursar</option>
      </select>
    </div>
    <div><button type="submit">Create account</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <tr><th>Name</th><th>Username</th><th>Role</th><th>Last login</th></tr>
    <?php foreach ($users as $user): ?>
      <tr><td><?= e($user['full_name']) ?></td><td><?= e($user['username']) ?></td><td><?= e($user['role']) ?></td><td><?= e($user['last_login_at']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
