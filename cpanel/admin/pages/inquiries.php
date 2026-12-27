<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('UPDATE inquiries SET status = ? WHERE id = ?')->execute([$_POST['status'] ?? 'read', (int) $_POST['id']]);
    redirect('index.php?r=inquiries');
}

$items = db()->query('SELECT * FROM inquiries ORDER BY id DESC')->fetchAll();
admin_header('Inquiries');
?>
<div class="panel">
  <table>
    <tr><th>From</th><th>Message</th><th>Status</th></tr>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?= e($item['full_name']) ?><div class="muted"><?= e($item['contact']) ?> · <?= e($item['email']) ?></div></td>
        <td><strong><?= e($item['subject'] ?: $item['inquiry_type']) ?></strong><div><?= e($item['message']) ?></div></td>
        <td>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <select name="status" onchange="this.form.submit()">
              <?php foreach (['new','read','closed'] as $status): ?>
                <option <?= $item['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
