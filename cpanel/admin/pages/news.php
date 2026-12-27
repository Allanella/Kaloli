<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $image = save_upload($_FILES['image'] ?? [], 'news', ['jpg', 'jpeg', 'png', 'webp']);
        db()->prepare('INSERT INTO news_items (title, summary, body, image_path, published_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([
                trim($_POST['title'] ?? ''),
                trim($_POST['summary'] ?? ''),
                trim($_POST['body'] ?? ''),
                $image,
                $_POST['published_at'] ?: date('Y-m-d'),
            ]);
        flash('success', 'News item published.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('index.php?r=news');
}

$items = db()->query('SELECT * FROM news_items ORDER BY id DESC')->fetchAll();
admin_header('News');
?>
<div class="panel">
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div><label>Title</label><input name="title" required></div>
      <div><label>Publish date</label><input type="date" name="published_at" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <label>Summary</label><input name="summary">
    <label>Body</label><textarea name="body"></textarea>
    <label>Photo</label><input type="file" name="image" accept="image/*">
    <p><button type="submit">Publish</button></p>
  </form>
</div>
<div class="panel">
  <table>
    <tr><th>Title</th><th>Date</th><th>Summary</th></tr>
    <?php foreach ($items as $item): ?>
      <tr><td><?= e($item['title']) ?></td><td><?= e($item['published_at']) ?></td><td><?= e($item['summary']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
