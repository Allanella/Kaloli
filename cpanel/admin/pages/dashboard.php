<?php
declare(strict_types=1);

$counts = [
    'Students' => (int) db()->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn(),
    'Enrolled this year' => (int) db()->query('SELECT COUNT(*) FROM enrolments WHERE academic_year_id = ' . current_year_id())->fetchColumn(),
    'Open inquiries' => (int) db()->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn(),
    'Unpaid invoices' => (int) db()->query("SELECT COUNT(*) FROM fee_invoices WHERE status <> 'paid'")->fetchColumn(),
];
$recent = db()->query('SELECT admission_no, first_name, last_name, boarding_status, created_at FROM students ORDER BY id DESC LIMIT 8')->fetchAll();

admin_header('Dashboard');
?>
<div class="cards">
  <?php foreach ($counts as $label => $value): ?>
    <div class="card"><strong><?= $value ?></strong><span><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>
<div class="panel">
  <h2>Recently added students</h2>
  <table>
    <tr><th>Admission No.</th><th>Name</th><th>Status</th><th>Added</th></tr>
    <?php foreach ($recent as $row): ?>
      <tr>
        <td><?= e($row['admission_no']) ?></td>
        <td><?= e($row['last_name'] . ' ' . $row['first_name']) ?></td>
        <td><?= e($row['boarding_status']) ?></td>
        <td><?= e($row['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
