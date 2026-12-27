<?php
declare(strict_types=1);
require_roles(['headteacher', 'dos', 'class_teacher']);

$classId = (int) ($_GET['class_id'] ?? 0);
$studentId = (int) ($_GET['student_id'] ?? 0);
$termId = current_term_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare('INSERT INTO report_comments (student_id, term_id, class_teacher_comment, headteacher_comment, conduct) VALUES (?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE class_teacher_comment = VALUES(class_teacher_comment), headteacher_comment = VALUES(headteacher_comment), conduct = VALUES(conduct)')
        ->execute([
            (int) $_POST['student_id'],
            $termId,
            trim($_POST['class_teacher_comment'] ?? ''),
            trim($_POST['headteacher_comment'] ?? ''),
            trim($_POST['conduct'] ?? ''),
        ]);
    flash('success', 'Report comments saved.');
    redirect('index.php?r=reports&class_id=' . (int) $_POST['class_id'] . '&student_id=' . (int) $_POST['student_id']);
}

$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$students = [];
if ($classId) {
    $stmt = db()->prepare('SELECT students.* FROM enrolments JOIN students ON students.id = enrolments.student_id WHERE enrolments.class_id = ? AND enrolments.academic_year_id = ? ORDER BY students.last_name');
    $stmt->execute([$classId, current_year_id()]);
    $students = $stmt->fetchAll();
}

$report = null;
if ($studentId) {
    $studentStmt = db()->prepare('SELECT students.*, classes.name AS class_name, classes.level FROM enrolments JOIN students ON students.id = enrolments.student_id JOIN classes ON classes.id = enrolments.class_id WHERE students.id = ? AND enrolments.academic_year_id = ?');
    $studentStmt->execute([$studentId, current_year_id()]);
    $student = $studentStmt->fetch();
    $assessments = db()->prepare('SELECT * FROM assessments WHERE term_id = ?');
    $assessments->execute([$termId]);
    $assessments = $assessments->fetchAll();
    $subjects = db()->query('SELECT * FROM subjects WHERE is_active = 1 ORDER BY name')->fetchAll();
    $markStmt = db()->prepare('SELECT marks.*, assessments.weight, assessments.name AS assessment_name FROM marks JOIN assessments ON assessments.id = marks.assessment_id WHERE marks.student_id = ? AND assessments.term_id = ?');
    $markStmt->execute([$studentId, $termId]);
    $bySubject = [];
    foreach ($markStmt as $row) {
        $bySubject[$row['subject_id']][] = $row;
    }
    $commentStmt = db()->prepare('SELECT * FROM report_comments WHERE student_id = ? AND term_id = ?');
    $commentStmt->execute([$studentId, $termId]);
    $comments = $commentStmt->fetch() ?: [];
    $attStmt = db()->prepare("SELECT SUM(status = 'present') AS present_days, COUNT(*) AS total_days FROM attendance WHERE student_id = ?");
    $attStmt->execute([$studentId]);
    $attendance = $attStmt->fetch();
    $report = compact('student', 'assessments', 'subjects', 'bySubject', 'comments', 'attendance');
}

admin_header('Report cards');
?>
<div class="panel no-print">
  <form class="toolbar" method="get">
    <input type="hidden" name="r" value="reports">
    <div><label>Class</label><select name="class_id" onchange="this.form.submit()"><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>" <?= $classId === (int) $class['id'] ? 'selected' : '' ?>><?= e($class['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Student</label>
      <select name="student_id">
        <?php foreach ($students as $student): ?>
          <option value="<?= (int) $student['id'] ?>" <?= $studentId === (int) $student['id'] ? 'selected' : '' ?>><?= e(student_name($student)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit">Open report card</button>
    <button type="button" class="secondary" onclick="window.print()">Print report card</button>
  </form>
</div>

<?php if ($report && $report['student']): $student = $report['student']; ?>
<div class="panel print-sheet">
  <h2><?= e(setting('school_name')) ?></h2>
  <p><?= e(setting('motto')) ?></p>
  <p><strong><?= e(student_name($student)) ?></strong> · <?= e($student['admission_no']) ?> · <?= e($student['class_name']) ?></p>
  <p>Attendance: <?= (int) ($report['attendance']['present_days'] ?? 0) ?> present out of <?= (int) ($report['attendance']['total_days'] ?? 0) ?> recorded days</p>
  <table>
    <tr><th>Subject</th><?php foreach ($report['assessments'] as $assessment): ?><th><?= e($assessment['name']) ?></th><?php endforeach; ?><th>Average</th><th>Grade</th></tr>
    <?php foreach ($report['subjects'] as $subject):
        $rows = $report['bySubject'][$subject['id']] ?? [];
        if (!$rows) continue;
        $weighted = 0; $weight = 0;
        $lookup = [];
        foreach ($rows as $row) { $lookup[$row['assessment_id']] = $row; $weighted += ((float) $row['score']) * ((float) $row['weight']); $weight += (float) $row['weight']; }
        $avg = $weight ? $weighted / $weight : 0;
        $grade = grade_for($student['level'], $avg);
    ?>
      <tr>
        <td><?= e($subject['name']) ?></td>
        <?php foreach ($report['assessments'] as $assessment): ?>
          <td><?= e((string) ($lookup[$assessment['id']]['score'] ?? '')) ?></td>
        <?php endforeach; ?>
        <td><?= number_format($avg, 1) ?></td>
        <td><?= e($grade['grade']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <form method="post" class="no-print">
    <?= csrf_field() ?>
    <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
    <input type="hidden" name="class_id" value="<?= $classId ?>">
    <label>Conduct</label><input name="conduct" value="<?= e($report['comments']['conduct'] ?? '') ?>">
    <label>Class teacher comment</label><textarea name="class_teacher_comment"><?= e($report['comments']['class_teacher_comment'] ?? '') ?></textarea>
    <label>Headteacher comment</label><textarea name="headteacher_comment"><?= e($report['comments']['headteacher_comment'] ?? '') ?></textarea>
    <p><button type="submit">Save comments</button></p>
  </form>
  <p><strong>Conduct:</strong> <?= e($report['comments']['conduct'] ?? '') ?></p>
  <p><strong>Class teacher:</strong> <?= e($report['comments']['class_teacher_comment'] ?? '') ?></p>
  <p><strong>Headteacher:</strong> <?= e($report['comments']['headteacher_comment'] ?? '') ?></p>
</div>
<?php endif; ?>
<?php admin_footer(); ?>
