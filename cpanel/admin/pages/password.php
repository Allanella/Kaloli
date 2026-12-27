<?php
declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($password) < 8) {
        flash('error', 'Use a password of at least 8 characters.');
        redirect('index.php?r=password');
    }
    db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), current_user()['id']]);
    $_SESSION['user']['must_change_password'] = 0;
    flash('success', 'Password updated.');
    redirect('index.php?r=dashboard');
}

admin_header('Change password');
?>
<div class="panel">
  <form method="post" class="grid-2">
    <?= csrf_field() ?>
    <div>
      <label>New password</label>
      <input type="password" name="password" minlength="8" required>
    </div>
    <div>
      <button type="submit">Save password</button>
    </div>
  </form>
</div>
<?php admin_footer(); ?>
