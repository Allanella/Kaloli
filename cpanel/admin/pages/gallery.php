<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            db()->prepare('DELETE FROM gallery_items WHERE id = ?')->execute([(int) $_POST['id']]);
            flash('success', 'Gallery item removed.');
        } else {
            $path = save_upload($_FILES['file'] ?? [], 'gallery');
            if (!$path) {
                throw new RuntimeException('Choose a photo or video to upload.');
            }
            $thumb = str_contains($path, '/gallery/') ? preg_replace('#uploads/gallery/#', 'uploads/gallery/thumbs/', preg_replace('/\.[^.]+$/', '.jpg', $path)) : null;
            db()->prepare('INSERT INTO gallery_items (title, description, category, file_path, thumb_path, media_type, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    trim($_POST['title'] ?? 'School photo'),
                    trim($_POST['description'] ?? ''),
                    $_POST['category'] ?? 'campus',
                    $path,
                    $thumb,
                    str_ends_with(strtolower($path), '.mp4') ? 'video' : 'image',
                    (int) ($_POST['sort_order'] ?? 0),
                ]);
            flash('success', 'Photo saved on this cPanel account.');
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('index.php?r=gallery');
}

$items = db()->query('SELECT * FROM gallery_items ORDER BY sort_order, id DESC')->fetchAll();
admin_header('Gallery');
?>
<div class="panel">
  <h2>Upload photo or video</h2>
  <form method="post" enctype="multipart/form-data" class="grid-3">
    <?= csrf_field() ?>
    <div><label>Title</label><input name="title" required></div>
    <div><label>Category</label>
      <select name="category">
        <option value="campus">Campus</option>
        <option value="academics">Academics</option>
        <option value="mdd">MDD</option>
        <option value="events">Events</option>
      </select>
    </div>
    <div><label>File</label><input type="file" name="file" accept="image/*,video/mp4" required></div>
    <div class="grid-3" style="grid-column:1/-1">
      <div><label>Description</label><input name="description"></div>
      <div><label>Sort order</label><input type="number" name="sort_order" value="0"></div>
      <div><button type="submit">Upload</button></div>
    </div>
  </form>
</div>
<div class="panel">
  <table>
    <tr><th>Preview</th><th>Title</th><th>Category</th><th></th></tr>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?php if ($item['media_type'] === 'image'): ?><img class="thumb" src="../<?= e($item['thumb_path'] ?: $item['file_path']) ?>" alt=""><?php endif; ?></td>
        <td><?= e($item['title']) ?><div class="muted"><?= e($item['file_path']) ?></div></td>
        <td><?= e($item['category']) ?></td>
        <td>
          <form method="post" onsubmit="return confirm('Remove this item?')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button class="ghost" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
