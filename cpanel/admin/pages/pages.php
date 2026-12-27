<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('UPDATE pages SET title = ?, eyebrow = ?, intro = ?, body = ? WHERE id = ?')->execute([
        trim($_POST['title'] ?? ''),
        trim($_POST['eyebrow'] ?? ''),
        trim($_POST['intro'] ?? ''),
        trim($_POST['body'] ?? ''),
        (int) $_POST['id'],
    ]);
    flash('success', 'Page content updated.');
    redirect('index.php?r=pages');
}

$pages = db()->query('SELECT * FROM pages ORDER BY slug')->fetchAll();
$edit = null;
if (!empty($_GET['id'])) {
    $stmt = db()->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $edit = $stmt->fetch();
}

admin_header('Website pages');
?>
<?php if ($edit): ?>
  <div class="panel">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
      <div class="grid-2">
        <div><label>Title</label><input name="title" value="<?= e($edit['title']) ?>"></div>
        <div><label>Eyebrow</label><input name="eyebrow" value="<?= e($edit['eyebrow']) ?>"></div>
      </div>
      <label>Intro</label>
      <textarea name="intro"><?= e($edit['intro']) ?></textarea>
      <label>Body</label>
      <textarea name="body"><?= e($edit['body']) ?></textarea>
      <p><button type="submit">Save page</button></p>
    </form>
  </div>
<?php endif; ?>
<div class="panel">
  <table>
    <tr><th>Page</th><th>Title</th><th></th></tr>
    <?php foreach ($pages as $page): ?>
      <tr>
        <td><?= e($page['slug']) ?></td>
        <td><?= e($page['title']) ?></td>
        <td><a href="index.php?r=pages&id=<?= (int) $page['id'] ?>">Edit</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
