<?php
declare(strict_types=1);
require_roles(['dos']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'year') {
        db()->exec('UPDATE academic_years SET is_current = 0');
        db()->prepare('INSERT INTO academic_years (name, is_current) VALUES (?, 1) ON DUPLICATE KEY UPDATE is_current = 1')->execute([trim($_POST['name'] ?? '')]);
        $yearId = (int) db()->query('SELECT id FROM academic_years WHERE is_current = 1')->fetchColumn();
        if (!(int) db()->query('SELECT COUNT(*) FROM terms WHERE academic_year_id = ' . $yearId)->fetchColumn()) {
            $stmt = db()->prepare('INSERT INTO terms (academic_year_id, name, term_number, is_current) VALUES (?, ?, ?, ?)');
            $stmt->execute([$yearId, 'Term 1', 1, 1]);
            $stmt->execute([$yearId, 'Term 2', 2, 0]);
            $stmt->execute([$yearId, 'Term 3', 3, 0]);
        }
    }
    if (($_POST['action'] ?? '') === 'term') {
        db()->exec('UPDATE terms SET is_current = 0');
        db()->prepare('UPDATE terms SET is_current = 1 WHERE id = ?')->execute([(int) $_POST['term_id']]);
        $termId = (int) $_POST['term_id'];
        if (!(int) db()->query('SELECT COUNT(*) FROM assessments WHERE term_id = ' . $termId)->fetchColumn()) {
            $stmt = db()->prepare('INSERT INTO assessments (term_id, name, weight, max_score) VALUES (?, ?, ?, 100)');
            $stmt->execute([$termId, 'Beginning of Term', 20]);
            $stmt->execute([$termId, 'Mid Term', 20]);
            $stmt->execute([$termId, 'End of Term', 60]);
        }
    }
    if (($_POST['action'] ?? '') === 'subject') {
        db()->prepare('INSERT INTO subjects (name, code, level) VALUES (?, ?, ?)')->execute([trim($_POST['name'] ?? ''), trim($_POST['code'] ?? ''), $_POST['level'] ?? 'both']);
    }
    flash('success', 'Academic setup updated.');
    redirect('index.php?r=academics');
}

$years = db()->query('SELECT * FROM academic_years ORDER BY name DESC')->fetchAll();
$terms = db()->query('SELECT terms.*, academic_years.name AS year_name FROM terms JOIN academic_years ON academic_years.id = terms.academic_year_id ORDER BY academic_years.name DESC, term_number')->fetchAll();
$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$subjects = db()->query('SELECT * FROM subjects ORDER BY name')->fetchAll();

admin_header('Classes, subjects and terms');
?>
<div class="panel">
  <form method="post" class="toolbar">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="year">
    <div><label>New academic year</label><input name="name" placeholder="2027" required></div>
    <button type="submit">Set current year</button>
  </form>
  <form method="post" class="toolbar">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="term">
    <div><label>Current term</label>
      <select name="term_id"><?php foreach ($terms as $term): ?><option value="<?= (int) $term['id'] ?>" <?= $term['is_current'] ? 'selected' : '' ?>><?= e($term['year_name'] . ' · ' . $term['name']) ?></option><?php endforeach; ?></select>
    </div>
    <button type="submit">Use this term</button>
  </form>
</div>
<div class="panel">
  <h2>Classes</h2>
  <p><?= e(implode(', ', array_column($classes, 'name'))) ?></p>
  <h2>Subjects</h2>
  <form method="post" class="toolbar">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="subject">
    <div><label>Name</label><input name="name" required></div>
    <div><label>Code</label><input name="code"></div>
    <div><label>Level</label><select name="level"><option value="both">Both</option><option value="olevel">O-Level</option><option value="alevel">A-Level</option></select></div>
    <button type="submit">Add subject</button>
  </form>
  <table>
    <tr><th>Subject</th><th>Code</th><th>Level</th></tr>
    <?php foreach ($subjects as $subject): ?>
      <tr><td><?= e($subject['name']) ?></td><td><?= e($subject['code']) ?></td><td><?= e($subject['level']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
