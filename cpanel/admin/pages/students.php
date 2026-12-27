<?php
declare(strict_types=1);
require_roles(['headteacher', 'dos', 'class_teacher', 'bursar']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    require_roles(['headteacher', 'dos']);
    try {
        $photo = save_upload($_FILES['photo'] ?? [], 'students', ['jpg', 'jpeg', 'png', 'webp']);
        $admission = trim($_POST['admission_no'] ?? '') ?: next_number('SKL', 'students', 'admission_no');
        db()->prepare('INSERT INTO students (admission_no, first_name, last_name, other_names, gender, date_of_birth, religion, photo_path, boarding_status, house, lin, previous_school, medical_notes, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([
                $admission,
                trim($_POST['first_name'] ?? ''),
                trim($_POST['last_name'] ?? ''),
                trim($_POST['other_names'] ?? ''),
                $_POST['gender'] ?? 'Male',
                $_POST['date_of_birth'] ?: null,
                trim($_POST['religion'] ?? ''),
                $photo,
                $_POST['boarding_status'] ?? 'Day',
                trim($_POST['house'] ?? ''),
                trim($_POST['lin'] ?? ''),
                trim($_POST['previous_school'] ?? ''),
                trim($_POST['medical_notes'] ?? ''),
                trim($_POST['address'] ?? ''),
            ]);
        $studentId = (int) db()->lastInsertId();
        if (trim($_POST['guardian_name'] ?? '') !== '') {
            db()->prepare('INSERT INTO guardians (student_id, full_name, relationship, phone, whatsapp, nin, village, district) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $studentId,
                    trim($_POST['guardian_name']),
                    trim($_POST['relationship'] ?? 'Parent'),
                    trim($_POST['guardian_phone'] ?? ''),
                    trim($_POST['guardian_whatsapp'] ?? ''),
                    trim($_POST['guardian_nin'] ?? ''),
                    trim($_POST['village'] ?? ''),
                    trim($_POST['district'] ?? ''),
                ]);
        }
        audit('student_create', $admission);
        flash('success', 'Student profile saved.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('index.php?r=students');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM students';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE admission_no LIKE ? OR first_name LIKE ? OR last_name LIKE ?';
    $params = ["%$q%", "%$q%", "%$q%"];
}
$sql .= ' ORDER BY last_name, first_name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$view = null;
$guardians = [];
if (!empty($_GET['id'])) {
    $stmt = db()->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $view = $stmt->fetch();
    $g = db()->prepare('SELECT * FROM guardians WHERE student_id = ?');
    $g->execute([(int) $_GET['id']]);
    $guardians = $g->fetchAll();
}

admin_header('Student profiles');
?>
<?php if (can(['headteacher', 'dos'])): ?>
<div class="panel">
  <h2>Add student</h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid-3">
      <div><label>Admission number</label><input name="admission_no" placeholder="Auto if blank"></div>
      <div><label>First name</label><input name="first_name" required></div>
      <div><label>Last name</label><input name="last_name" required></div>
      <div><label>Other names</label><input name="other_names"></div>
      <div><label>Gender</label><select name="gender"><option>Male</option><option>Female</option></select></div>
      <div><label>Date of birth</label><input type="date" name="date_of_birth"></div>
      <div><label>Boarding / Day</label><select name="boarding_status"><option>Day</option><option>Boarding</option></select></div>
      <div><label>House</label><input name="house" placeholder="St. Matia Mulumba"></div>
      <div><label>LIN</label><input name="lin"></div>
      <div><label>Religion</label><input name="religion"></div>
      <div><label>Previous school</label><input name="previous_school"></div>
      <div><label>Photo</label><input type="file" name="photo" accept="image/*"></div>
    </div>
    <label>Address</label><input name="address">
    <label>Medical notes</label><textarea name="medical_notes"></textarea>
    <h3>Parent / guardian</h3>
    <div class="grid-3">
      <div><label>Full name</label><input name="guardian_name"></div>
      <div><label>Relationship</label><input name="relationship" value="Parent"></div>
      <div><label>Phone</label><input name="guardian_phone"></div>
      <div><label>WhatsApp</label><input name="guardian_whatsapp"></div>
      <div><label>NIN</label><input name="guardian_nin"></div>
      <div><label>Village</label><input name="village"></div>
      <div><label>District</label><input name="district"></div>
    </div>
    <p><button type="submit">Save student</button></p>
  </form>
</div>
<?php endif; ?>

<?php if ($view): ?>
<div class="panel">
  <h2><?= e(student_name($view)) ?></h2>
  <p><?= e($view['admission_no']) ?> · <?= e($view['gender']) ?> · <?= e($view['boarding_status']) ?> · <?= e($view['house']) ?></p>
  <p>DOB: <?= e($view['date_of_birth']) ?> · LIN: <?= e($view['lin']) ?></p>
  <p><?= e($view['address']) ?></p>
  <p><?= e($view['medical_notes']) ?></p>
  <h3>Guardians</h3>
  <?php foreach ($guardians as $guardian): ?>
    <p><?= e($guardian['full_name']) ?> (<?= e($guardian['relationship']) ?>) · <?= e($guardian['phone']) ?></p>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="panel">
  <form class="toolbar" method="get">
    <input type="hidden" name="r" value="students">
    <div><label>Search</label><input name="q" value="<?= e($q) ?>"></div>
    <button type="submit">Find</button>
  </form>
  <table>
    <tr><th>Photo</th><th>Admission</th><th>Name</th><th>Gender</th><th>Boarding</th><th></th></tr>
    <?php foreach ($students as $student): ?>
      <tr>
        <td><?php if ($student['photo_path']): ?><img class="thumb" src="../<?= e($student['photo_path']) ?>" alt=""><?php endif; ?></td>
        <td><?= e($student['admission_no']) ?></td>
        <td><?= e(student_name($student)) ?></td>
        <td><?= e($student['gender']) ?></td>
        <td><?= e($student['boarding_status']) ?></td>
        <td><a href="index.php?r=students&id=<?= (int) $student['id'] ?>">Open profile</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
