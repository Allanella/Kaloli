<?php
declare(strict_types=1);
require_roles(['headteacher', 'dos', 'teacher']);

$classId = (int) ($_GET['class_id'] ?? 0);
$assessmentId = (int) ($_GET['assessment_id'] ?? 0);
$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$assessments = db()->query('SELECT assessments.*, terms.name AS term_name FROM assessments JOIN terms ON terms.id = assessments.term_id WHERE terms.is_current = 1')->fetchAll();
$subjects = db()->query('SELECT * FROM subjects WHERE is_active = 1 ORDER BY name')->fetchAll();
$students = [];
$marks = [];
if ($classId && $assessmentId) {
    $stmt = db()->prepare('SELECT students.* FROM enrolments JOIN students ON students.id = enrolments.student_id WHERE enrolments.class_id = ? AND enrolments.academic_year_id = ? ORDER BY students.last_name');
    $stmt->execute([$classId, current_year_id()]);
    $students = $stmt->fetchAll();
    $markStmt = db()->prepare('SELECT * FROM marks WHERE class_id = ? AND assessment_id = ?');
    $markStmt->execute([$classId, $assessmentId]);
    foreach ($markStmt as $row) {
        $marks[$row['student_id']][$row['subject_id']] = $row;
    }
}

admin_header('Mark sheets');
?>
<div class="panel no-print">
  <form class="toolbar" method="get">
    <input type="hidden" name="r" value="marksheets">
    <div><label>Class</label><select name="class_id"><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Assessment</label><select name="assessment_id"><?php foreach ($assessments as $assessment): ?><option value="<?= (int) $assessment['id'] ?>" <?= $assessmentId === (int) $assessment['id'] ? 'selected' : '' ?>><?= e($assessment['term_name'] . ' · ' . $assessment['name']) ?></option><?php endforeach; ?></select></div>
    <button type="submit">Open mark sheet</button>
    <button type="button" class="secondary" onclick="window.print()">Print</button>
  </form>
</div>
<?php if ($students): ?>
<div class="panel print-sheet">
  <h2><?= e(setting('school_name')) ?> · Mark sheet</h2>
  <table>
    <tr>
      <th>Student</th>
      <?php foreach ($subjects as $subject): ?><th><?= e($subject['code'] ?: $subject['name']) ?></th><?php endforeach; ?>
    </tr>
    <?php foreach ($students as $student): ?>
      <tr>
        <td><?= e(student_name($student)) ?></td>
        <?php foreach ($subjects as $subject): $mark = $marks[$student['id']][$subject['id']] ?? null; ?>
          <td><?= $mark ? e((string) $mark['score'] . ' ' . $mark['grade']) : '' ?></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
