<?php
declare(strict_types=1);
require_roles(['headteacher', 'dos', 'teacher', 'class_teacher']);

$classId = (int) ($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$date = $_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = db()->prepare('INSERT INTO attendance (student_id, class_id, attendance_date, status, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), class_id = VALUES(class_id), recorded_by = VALUES(recorded_by)');
    foreach ($_POST['status'] ?? [] as $studentId => $status) {
        $stmt->execute([(int) $studentId, $classId, $date, $status, trim($_POST['remarks'][$studentId] ?? ''), current_user()['id']]);
    }
    flash('success', 'Attendance saved for ' . $date . '.');
    redirect('index.php?r=attendance&class_id=' . $classId . '&date=' . urlencode($date));
}

$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$students = [];
$existing = [];
if ($classId) {
    $stmt = db()->prepare('SELECT students.* FROM enrolments JOIN students ON students.id = enrolments.student_id WHERE enrolments.class_id = ? AND enrolments.academic_year_id = ? AND enrolments.status = "enrolled" ORDER BY students.last_name');
    $stmt->execute([$classId, current_year_id()]);
    $students = $stmt->fetchAll();
    $att = db()->prepare('SELECT * FROM attendance WHERE class_id = ? AND attendance_date = ?');
    $att->execute([$classId, $date]);
    foreach ($att as $row) {
        $existing[$row['student_id']] = $row;
    }
}

admin_header('Attendance');
?>
<div class="panel">
  <form class="toolbar" method="get">
    <input type="hidden" name="r" value="attendance">
    <div><label>Class</label>
      <select name="class_id"><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div><label>Date</label><input type="date" name="date" value="<?= e($date) ?>"></div>
    <button type="submit">Load class</button>
  </form>
</div>
<?php if ($classId): ?>
<div class="panel">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="class_id" value="<?= $classId ?>">
    <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
    <table>
      <tr><th>Student</th><th>Status</th><th>Remarks</th></tr>
      <?php foreach ($students as $student): $current = $existing[$student['id']]['status'] ?? 'present'; ?>
        <tr>
          <td><?= e($student['admission_no'] . ' · ' . student_name($student)) ?></td>
          <td>
            <select name="status[<?= (int) $student['id'] ?>]">
              <?php foreach (['present','absent','late','excused'] as $status): ?>
                <option <?= $current === $status ? 'selected' : '' ?>><?= $status ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input name="remarks[<?= (int) $student['id'] ?>]" value="<?= e($existing[$student['id']]['remarks'] ?? '') ?>"></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><button type="submit">Save attendance</button></p>
  </form>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
