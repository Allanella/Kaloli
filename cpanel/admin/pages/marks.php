<?php
declare(strict_types=1);
require_roles(['headteacher', 'dos', 'teacher']);

$classId = (int) ($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$subjectId = (int) ($_GET['subject_id'] ?? $_POST['subject_id'] ?? 0);
$assessmentId = (int) ($_GET['assessment_id'] ?? $_POST['assessment_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $class = db()->prepare('SELECT * FROM classes WHERE id = ?');
    $class->execute([$classId]);
    $classRow = $class->fetch();
    $stmt = db()->prepare('INSERT INTO marks (student_id, subject_id, assessment_id, class_id, score, grade, remarks, entered_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE score = VALUES(score), grade = VALUES(grade), remarks = VALUES(remarks), entered_by = VALUES(entered_by)');
    foreach ($_POST['score'] ?? [] as $studentId => $score) {
        $value = $score === '' ? null : (float) $score;
        $grade = $value === null ? null : grade_for($classRow['level'], $value)['grade'];
        $stmt->execute([(int) $studentId, $subjectId, $assessmentId, $classId, $value, $grade, trim($_POST['remarks'][$studentId] ?? ''), current_user()['id']]);
    }
    flash('success', 'Marks saved and graded.');
    redirect('index.php?r=marks&class_id=' . $classId . '&subject_id=' . $subjectId . '&assessment_id=' . $assessmentId);
}

$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$subjects = db()->query('SELECT * FROM subjects WHERE is_active = 1 ORDER BY name')->fetchAll();
$assessments = db()->prepare('SELECT assessments.*, terms.name AS term_name FROM assessments JOIN terms ON terms.id = assessments.term_id WHERE terms.is_current = 1');
$assessments->execute();
$assessments = $assessments->fetchAll();
$students = [];
$existing = [];
if ($classId && $subjectId && $assessmentId) {
    $stmt = db()->prepare('SELECT students.* FROM enrolments JOIN students ON students.id = enrolments.student_id WHERE enrolments.class_id = ? AND enrolments.academic_year_id = ? ORDER BY students.last_name');
    $stmt->execute([$classId, current_year_id()]);
    $students = $stmt->fetchAll();
    $markStmt = db()->prepare('SELECT * FROM marks WHERE class_id = ? AND subject_id = ? AND assessment_id = ?');
    $markStmt->execute([$classId, $subjectId, $assessmentId]);
    foreach ($markStmt as $row) {
        $existing[$row['student_id']] = $row;
    }
}

admin_header('Marks entry and grading');
?>
<div class="panel">
  <form class="toolbar" method="get">
    <input type="hidden" name="r" value="marks">
    <div><label>Class</label><select name="class_id"><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Subject</label><select name="subject_id"><?php foreach ($subjects as $subject): ?><option value="<?= (int) $subject['id'] ?>" <?= $subjectId === (int) $subject['id'] ? 'selected' : '' ?>><?= e($subject['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Assessment</label><select name="assessment_id"><?php foreach ($assessments as $assessment): ?><option value="<?= (int) $assessment['id'] ?>" <?= $assessmentId === (int) $assessment['id'] ? 'selected' : '' ?>><?= e($assessment['term_name'] . ' · ' . $assessment['name']) ?></option><?php endforeach; ?></select></div>
    <button type="submit">Load sheet</button>
  </form>
</div>
<?php if ($students): ?>
<div class="panel">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="class_id" value="<?= $classId ?>">
    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
    <input type="hidden" name="assessment_id" value="<?= $assessmentId ?>">
    <table>
      <tr><th>Student</th><th>Score</th><th>Grade</th><th>Remarks</th></tr>
      <?php foreach ($students as $student): ?>
        <tr>
          <td><?= e(student_name($student)) ?></td>
          <td><input type="number" step="0.01" min="0" max="100" name="score[<?= (int) $student['id'] ?>]" value="<?= e((string) ($existing[$student['id']]['score'] ?? '')) ?>"></td>
          <td><?= e($existing[$student['id']]['grade'] ?? '-') ?></td>
          <td><input name="remarks[<?= (int) $student['id'] ?>]" value="<?= e($existing[$student['id']]['remarks'] ?? '') ?>"></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><button type="submit">Save marks</button></p>
  </form>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
