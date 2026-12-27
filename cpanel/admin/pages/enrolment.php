<?php
declare(strict_types=1);
require_roles(['headteacher', 'dos']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('INSERT INTO enrolments (student_id, academic_year_id, class_id, stream_id, boarding_status, enrolled_on) VALUES (?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE class_id = VALUES(class_id), stream_id = VALUES(stream_id), boarding_status = VALUES(boarding_status), status = "enrolled"')
        ->execute([
            (int) $_POST['student_id'],
            (int) $_POST['academic_year_id'],
            (int) $_POST['class_id'],
            $_POST['stream_id'] !== '' ? (int) $_POST['stream_id'] : null,
            $_POST['boarding_status'] ?? 'Day',
            $_POST['enrolled_on'] ?: date('Y-m-d'),
        ]);
    flash('success', 'Enrolment saved.');
    redirect('index.php?r=enrolment');
}

$students = db()->query("SELECT id, admission_no, first_name, last_name, boarding_status FROM students WHERE status = 'active' ORDER BY last_name")->fetchAll();
$years = db()->query('SELECT * FROM academic_years ORDER BY name DESC')->fetchAll();
$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$streams = db()->query('SELECT streams.*, classes.name AS class_name FROM streams JOIN classes ON classes.id = streams.class_id ORDER BY classes.sort_order, streams.name')->fetchAll();
$rows = db()->query('SELECT enrolments.*, students.admission_no, students.first_name, students.last_name, classes.name AS class_name, streams.name AS stream_name, academic_years.name AS year_name
  FROM enrolments
  JOIN students ON students.id = enrolments.student_id
  JOIN classes ON classes.id = enrolments.class_id
  JOIN academic_years ON academic_years.id = enrolments.academic_year_id
  LEFT JOIN streams ON streams.id = enrolments.stream_id
  ORDER BY academic_years.name DESC, classes.sort_order, students.last_name')->fetchAll();

admin_header('Enrolment');
?>
<div class="panel">
  <form method="post" class="grid-3">
    <?= csrf_field() ?>
    <div><label>Student</label>
      <select name="student_id" required>
        <?php foreach ($students as $student): ?>
          <option value="<?= (int) $student['id'] ?>"><?= e($student['admission_no'] . ' · ' . student_name($student)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label>Academic year</label>
      <select name="academic_year_id"><?php foreach ($years as $year): ?><option value="<?= (int) $year['id'] ?>" <?= $year['is_current'] ? 'selected' : '' ?>><?= e($year['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div><label>Class</label>
      <select name="class_id"><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>"><?= e($class['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div><label>Stream</label>
      <select name="stream_id"><option value="">None</option><?php foreach ($streams as $stream): ?><option value="<?= (int) $stream['id'] ?>"><?= e($stream['class_name'] . ' ' . $stream['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div><label>Boarding / Day</label><select name="boarding_status"><option>Day</option><option>Boarding</option></select></div>
    <div><label>Enrolment date</label><input type="date" name="enrolled_on" value="<?= date('Y-m-d') ?>"></div>
    <div><button type="submit">Save enrolment</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <tr><th>Year</th><th>Student</th><th>Class</th><th>Stream</th><th>Boarding</th><th>Date</th></tr>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['year_name']) ?></td>
        <td><?= e($row['admission_no'] . ' · ' . $row['last_name'] . ' ' . $row['first_name']) ?></td>
        <td><?= e($row['class_name']) ?></td>
        <td><?= e($row['stream_name']) ?></td>
        <td><?= e($row['boarding_status']) ?></td>
        <td><?= e($row['enrolled_on']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
