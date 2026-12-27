<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $photo = save_upload($_FILES['photo'] ?? [], 'leadership', ['jpg', 'jpeg', 'png', 'webp']);
        db()->prepare('INSERT INTO leadership (full_name, role_title, bio, photo_path, group_name, sort_order) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([
                trim($_POST['full_name'] ?? ''),
                trim($_POST['role_title'] ?? ''),
                trim($_POST['bio'] ?? ''),
                $photo,
                $_POST['group_name'] ?? 'current',
                (int) ($_POST['sort_order'] ?? 0),
            ]);
        flash('success', 'Leadership record saved.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('index.php?r=leadership');
}

$people = db()->query('SELECT * FROM leadership ORDER BY sort_order, id')->fetchAll();
admin_header('Leadership');
?>
<div class="panel">
  <form method="post" enctype="multipart/form-data" class="grid-2">
    <?= csrf_field() ?>
    <div><label>Full name</label><input name="full_name" required></div>
    <div><label>Role</label><input name="role_title" required></div>
    <div><label>Group</label>
      <select name="group_name"><option value="current">Current</option><option value="former">Former</option><option value="staff">Staff</option></select>
    </div>
    <div><label>Photo</label><input type="file" name="photo" accept="image/*"></div>
    <div style="grid-column:1/-1"><label>Bio</label><textarea name="bio"></textarea></div>
    <div><button type="submit">Add person</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <tr><th>Name</th><th>Role</th><th>Group</th></tr>
    <?php foreach ($people as $person): ?>
      <tr><td><?= e($person['full_name']) ?></td><td><?= e($person['role_title']) ?></td><td><?= e($person['group_name']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
