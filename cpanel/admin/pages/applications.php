<?php
declare(strict_types=1);
require_roles(['headteacher']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('UPDATE applications SET status = ? WHERE id = ?')->execute([$_POST['status'] ?? 'reviewed', (int) $_POST['id']]);
    redirect('index.php?r=applications');
}

$items = db()->query('SELECT * FROM applications ORDER BY id DESC')->fetchAll();
admin_header('Applications');
?>
<div class="panel">
  <table>
    <tr><th>Applicant</th><th>Type</th><th>Received</th><th>Status</th></tr>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?= e($item['student_name']) ?></td>
        <td><?= e($item['applicant_type']) ?></td>
        <td><?= e($item['created_at']) ?></td>
        <td>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <select name="status" onchange="this.form.submit()">
              <?php foreach (['new','reviewed','admitted','rejected'] as $status): ?>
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
