<?php
declare(strict_types=1);
require_roles(['headteacher', 'bursar']);

$termId = current_term_id();
$yearId = current_year_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'structure') {
            db()->prepare('INSERT INTO fee_structures (academic_year_id, term_id, class_id, boarding_status, item_name, amount) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$yearId, $termId, $_POST['class_id'] !== '' ? (int) $_POST['class_id'] : null, $_POST['boarding_status'] ?? 'Any', trim($_POST['item_name'] ?? ''), (float) $_POST['amount']]);
            flash('success', 'Fee item added.');
        }
        if ($action === 'invoice') {
            $studentId = (int) $_POST['student_id'];
            $student = db()->prepare('SELECT students.*, enrolments.class_id, enrolments.boarding_status FROM students JOIN enrolments ON enrolments.student_id = students.id WHERE students.id = ? AND enrolments.academic_year_id = ?');
            $student->execute([$studentId, $yearId]);
            $student = $student->fetch();
            if (!$student) {
                throw new RuntimeException('Enrol the student before generating fees.');
            }
            $items = db()->prepare('SELECT * FROM fee_structures WHERE term_id = ? AND (class_id IS NULL OR class_id = ?) AND (boarding_status = "Any" OR boarding_status = ?)');
            $items->execute([$termId, $student['class_id'], $student['boarding_status']]);
            $items = $items->fetchAll();
            $total = array_sum(array_map(fn($item) => (float) $item['amount'], $items));
            $invoiceNo = next_number('INV', 'fee_invoices', 'invoice_no');
            db()->prepare('INSERT INTO fee_invoices (student_id, term_id, invoice_no, total_amount) VALUES (?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE total_amount = VALUES(total_amount)')->execute([$studentId, $termId, $invoiceNo, $total]);
            $invoiceId = (int) db()->query('SELECT id FROM fee_invoices WHERE student_id = ' . $studentId . ' AND term_id = ' . $termId)->fetchColumn();
            db()->prepare('DELETE FROM fee_invoice_items WHERE invoice_id = ?')->execute([$invoiceId]);
            $itemStmt = db()->prepare('INSERT INTO fee_invoice_items (invoice_id, item_name, amount) VALUES (?, ?, ?)');
            foreach ($items as $item) {
                $itemStmt->execute([$invoiceId, $item['item_name'], $item['amount']]);
            }
            flash('success', 'Invoice prepared.');
        }
        if ($action === 'pay') {
            $invoiceId = (int) $_POST['invoice_id'];
            $invoice = db()->prepare('SELECT * FROM fee_invoices WHERE id = ?');
            $invoice->execute([$invoiceId]);
            $invoice = $invoice->fetch();
            $amount = (float) $_POST['amount'];
            $receipt = next_number('RCT', 'fee_payments', 'receipt_no');
            db()->prepare('INSERT INTO fee_payments (invoice_id, student_id, receipt_no, amount, payment_method, reference_no, paid_on, received_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$invoiceId, $invoice['student_id'], $receipt, $amount, $_POST['payment_method'] ?? 'Bank', trim($_POST['reference_no'] ?? ''), $_POST['paid_on'] ?: date('Y-m-d'), current_user()['id'], trim($_POST['notes'] ?? '')]);
            $paid = (float) db()->query('SELECT COALESCE(SUM(amount),0) FROM fee_payments WHERE invoice_id = ' . $invoiceId)->fetchColumn();
            $status = $paid >= (float) $invoice['total_amount'] ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            db()->prepare('UPDATE fee_invoices SET amount_paid = ?, status = ? WHERE id = ?')->execute([$paid, $status, $invoiceId]);
            flash('success', 'Payment recorded. Receipt ' . $receipt);
            redirect('index.php?r=fees&receipt=' . urlencode($receipt));
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('index.php?r=fees');
}

$classes = db()->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll();
$structures = db()->prepare('SELECT fee_structures.*, classes.name AS class_name FROM fee_structures LEFT JOIN classes ON classes.id = fee_structures.class_id WHERE term_id = ?');
$structures->execute([$termId]);
$structures = $structures->fetchAll();
$students = db()->query("SELECT students.id, students.admission_no, students.first_name, students.last_name FROM students JOIN enrolments ON enrolments.student_id = students.id WHERE enrolments.academic_year_id = {$yearId} ORDER BY students.last_name")->fetchAll();
$invoices = db()->query('SELECT fee_invoices.*, students.admission_no, students.first_name, students.last_name FROM fee_invoices JOIN students ON students.id = fee_invoices.student_id ORDER BY fee_invoices.id DESC')->fetchAll();

$receipt = null;
if (!empty($_GET['receipt'])) {
    $stmt = db()->prepare('SELECT fee_payments.*, students.first_name, students.last_name, students.admission_no, fee_invoices.invoice_no, fee_invoices.total_amount, fee_invoices.amount_paid FROM fee_payments JOIN students ON students.id = fee_payments.student_id JOIN fee_invoices ON fee_invoices.id = fee_payments.invoice_id WHERE receipt_no = ?');
    $stmt->execute([$_GET['receipt']]);
    $receipt = $stmt->fetch();
}

admin_header('Fees collection and receipts');
?>
<?php if ($receipt): ?>
<div class="panel print-sheet">
  <h2><?= e(setting('school_name')) ?></h2>
  <p>Official fee receipt</p>
  <p><strong>Receipt:</strong> <?= e($receipt['receipt_no']) ?></p>
  <p><strong>Student:</strong> <?= e($receipt['admission_no'] . ' · ' . $receipt['last_name'] . ' ' . $receipt['first_name']) ?></p>
  <p><strong>Invoice:</strong> <?= e($receipt['invoice_no']) ?></p>
  <p><strong>Amount paid:</strong> <?= money($receipt['amount']) ?></p>
  <p><strong>Method:</strong> <?= e($receipt['payment_method']) ?> <?= e($receipt['reference_no']) ?></p>
  <p><strong>Date:</strong> <?= e($receipt['paid_on']) ?></p>
  <p><strong>Balance:</strong> <?= money((float) $receipt['total_amount'] - (float) $receipt['amount_paid']) ?></p>
  <p class="no-print"><button type="button" onclick="window.print()">Print receipt</button></p>
</div>
<?php endif; ?>

<div class="panel no-print">
  <h2>Fee structure for the current term</h2>
  <form method="post" class="grid-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="structure">
    <div><label>Item</label><input name="item_name" required></div>
    <div><label>Amount</label><input type="number" step="0.01" name="amount" required></div>
    <div><label>Class</label><select name="class_id"><option value="">All classes</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>"><?= e($class['name']) ?></option><?php endforeach; ?></select></div>
    <div><label>Boarding</label><select name="boarding_status"><option>Any</option><option>Day</option><option>Boarding</option></select></div>
    <div><button type="submit">Add fee item</button></div>
  </form>
  <table>
    <tr><th>Item</th><th>Class</th><th>Boarding</th><th>Amount</th></tr>
    <?php foreach ($structures as $item): ?>
      <tr><td><?= e($item['item_name']) ?></td><td><?= e($item['class_name'] ?: 'All') ?></td><td><?= e($item['boarding_status']) ?></td><td><?= money($item['amount']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="panel no-print">
  <h2>Generate invoice</h2>
  <form method="post" class="toolbar">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="invoice">
    <div><label>Student</label>
      <select name="student_id"><?php foreach ($students as $student): ?><option value="<?= (int) $student['id'] ?>"><?= e($student['admission_no'] . ' · ' . student_name($student)) ?></option><?php endforeach; ?></select>
    </div>
    <button type="submit">Generate invoice</button>
  </form>
</div>

<div class="panel no-print">
  <h2>Collect payment</h2>
  <table>
    <tr><th>Invoice</th><th>Student</th><th>Total</th><th>Paid</th><th>Status</th><th>Record payment</th></tr>
    <?php foreach ($invoices as $invoice): ?>
      <tr>
        <td><?= e($invoice['invoice_no']) ?></td>
        <td><?= e($invoice['admission_no'] . ' · ' . $invoice['last_name'] . ' ' . $invoice['first_name']) ?></td>
        <td><?= money($invoice['total_amount']) ?></td>
        <td><?= money($invoice['amount_paid']) ?></td>
        <td><?= e($invoice['status']) ?></td>
        <td>
          <form method="post" class="grid-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="pay">
            <input type="hidden" name="invoice_id" value="<?= (int) $invoice['id'] ?>">
            <input type="number" step="0.01" name="amount" placeholder="Amount" required>
            <select name="payment_method"><option>Bank</option><option>Cash</option><option>Mobile Money</option><option>Cheque</option></select>
            <input name="reference_no" placeholder="Bank / MoMo ref">
            <input type="date" name="paid_on" value="<?= date('Y-m-d') ?>">
            <button type="submit">Save receipt</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_footer(); ?>
