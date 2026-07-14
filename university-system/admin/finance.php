<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['system_administrator']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_course_pricing'])) {
        $courseId = (int)post('course_id', '0');
        $courseFee = (float)post('course_fee', '0');
        $instructorComp = (float)post('instructor_compensation', '0');
        $stmt = $conn->prepare('UPDATE courses SET course_fee = ?, instructor_compensation = ? WHERE id = ?');
        $stmt->bind_param('ddi', $courseFee, $instructorComp, $courseId);
        $stmt->execute();
        $stmt->close();
        log_action($conn, current_user()['id'], 'Updated course pricing', 'course', $courseId);
        set_flash('success', 'Course pricing updated successfully.');
        redirect_to('admin/finance.php');
    }

    if (isset($_POST['record_payment'])) {
        $studentId = (int)post('student_user_id', '0');
        $amount = (float)post('amount_paid', '0');
        $method = post('payment_method');
        $date = post('payment_date');
        $status = post('status', 'paid');
        $note = post('note');
        $stmt = $conn->prepare('INSERT INTO payments (student_user_id, amount_paid, payment_method, payment_date, status, note) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('idssss', $studentId, $amount, $method, $date, $status, $note);
        $stmt->execute();
        $paymentId = $stmt->insert_id;
        $stmt->close();
        log_action($conn, current_user()['id'], 'Recorded student payment', 'payment', $paymentId ?: null);
        set_flash('success', 'Payment recorded successfully.');
        redirect_to('admin/finance.php');
    }

    if (isset($_POST['assign_parking'])) {
        $instructorId = (int)post('instructor_user_id', '0');
        $zone = post('parking_zone');
        $spot = post('parking_spot');
        $note = post('parking_note');
        $stmt = $conn->prepare('INSERT INTO instructor_parking (instructor_user_id, parking_zone, parking_spot, note) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE parking_zone=VALUES(parking_zone), parking_spot=VALUES(parking_spot), note=VALUES(note)');
        $stmt->bind_param('isss', $instructorId, $zone, $spot, $note);
        $stmt->execute();
        $stmt->close();
        log_action($conn, current_user()['id'], 'Updated parking allocation', 'instructor_parking', $instructorId);
        set_flash('success', 'Parking assignment updated successfully.');
        redirect_to('admin/finance.php');
    }
}

$courses = db_all($conn, 'SELECT * FROM courses ORDER BY course_code');
$students = db_all($conn, "SELECT users.id, users.full_name, users.email,
    COALESCE(fin.total_due,0) AS total_due,
    COALESCE(pay.total_paid,0) AS total_paid
    FROM users
    LEFT JOIN (
        SELECT enrollments.student_user_id, SUM(courses.course_fee) AS total_due
        FROM enrollments
        JOIN sections ON sections.id = enrollments.section_id
        JOIN courses ON courses.id = sections.course_id
        GROUP BY enrollments.student_user_id
    ) fin ON fin.student_user_id = users.id
    LEFT JOIN (
        SELECT student_user_id, SUM(amount_paid) AS total_paid
        FROM payments GROUP BY student_user_id
    ) pay ON pay.student_user_id = users.id
    JOIN roles ON roles.id = users.role_id
    WHERE roles.name = 'student'
    ORDER BY users.full_name");
$payments = db_all($conn, "SELECT payments.*, users.full_name FROM payments JOIN users ON users.id = payments.student_user_id ORDER BY payments.payment_date DESC, payments.id DESC LIMIT 12");
$instructors = db_all($conn, "SELECT users.id, users.full_name, users.email, instructor_parking.parking_zone, instructor_parking.parking_spot, instructor_parking.note
    FROM users
    JOIN roles ON roles.id = users.role_id
    LEFT JOIN instructor_parking ON instructor_parking.instructor_user_id = users.id
    WHERE roles.name = 'instructor'
    ORDER BY users.full_name");
$pageTitle = 'Finance & Parking';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2">
    <section class="card table-wrap">
        <div class="flex space-between"><h3>Course pricing</h3><span class="small muted">Admin sets student fees and instructor pay</span></div>
        <table>
            <thead><tr><th>Course</th><th>Credits</th><th>Student Fee</th><th>Instructor Compensation</th><th>Save</th></tr></thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                    <tr>
                        <form method="post">
                            <td><?= e($course['course_code']) ?><div class="small muted"><?= e($course['title']) ?></div><input type="hidden" name="course_id" value="<?= e($course['id']) ?>"></td>
                            <td><?= e($course['credits']) ?></td>
                            <td><input type="number" step="0.01" name="course_fee" value="<?= e($course['course_fee']) ?>"></td>
                            <td><input type="number" step="0.01" name="instructor_compensation" value="<?= e($course['instructor_compensation']) ?>"></td>
                            <td><button class="btn btn-primary btn-sm" name="save_course_pricing" type="submit">Save</button></td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card">
        <h3>Record student payment</h3>
        <form method="post" class="grid">
            <div class="form-grid">
                <div class="form-group"><label>Student</label><select name="student_user_id"><?php foreach($students as $student): ?><option value="<?= e($student['id']) ?>"><?= e($student['full_name']) ?> — Due <?= e(money(max((float)$student['total_due'] - (float)$student['total_paid'], 0))) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Amount paid</label><input type="number" step="0.01" name="amount_paid" required></div>
                <div class="form-group"><label>Payment method</label><input name="payment_method" placeholder="Cash / Card / Transfer" required></div>
                <div class="form-group"><label>Payment date</label><input type="date" name="payment_date" value="<?= e(date('Y-m-d')) ?>" required></div>
                <div class="form-group"><label>Status</label><select name="status"><option value="paid">Paid</option><option value="partial">Partial</option><option value="pending">Pending</option></select></div>
                <div class="form-group"><label>Note</label><input name="note" placeholder="Optional note"></div>
            </div>
            <button class="btn btn-success" name="record_payment" type="submit">Record payment</button>
        </form>
    </section>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <section class="card table-wrap">
        <div class="flex space-between"><h3>Student balances</h3><span class="small muted">Calculated from course fees and payments</span></div>
        <table>
            <thead><tr><th>Student</th><th>Total Due</th><th>Total Paid</th><th>Remaining</th></tr></thead>
            <tbody>
                <?php foreach ($students as $student): $remaining = max((float)$student['total_due'] - (float)$student['total_paid'], 0); ?>
                    <tr>
                        <td><?= e($student['full_name']) ?><div class="small muted"><?= e($student['email']) ?></div></td>
                        <td><?= e(money($student['total_due'])) ?></td>
                        <td><?= e(money($student['total_paid'])) ?></td>
                        <td><?= e(money($remaining)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card table-wrap">
        <div class="flex space-between"><h3>Recent payment records</h3><span class="small muted">Latest 12 entries</span></div>
        <table>
            <thead><tr><th>Student</th><th>Date</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= e($payment['full_name']) ?></td>
                        <td><?= e($payment['payment_date']) ?></td>
                        <td><?= e(money($payment['amount_paid'])) ?></td>
                        <td><?= e($payment['payment_method']) ?></td>
                        <td><span class="pill <?= e(payment_badge($payment['status'])) ?>"><?= e($payment['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<section class="card table-wrap" style="margin-top:18px;">
    <div class="flex space-between"><h3>Instructor parking allocation</h3><span class="small muted">Example: Zone A, Spot A1</span></div>
    <table>
        <thead><tr><th>Instructor</th><th>Current Spot</th><th>Assign / Update</th></tr></thead>
        <tbody>
            <?php foreach ($instructors as $instructor): ?>
                <tr>
                    <td><?= e($instructor['full_name']) ?><div class="small muted"><?= e($instructor['email']) ?></div></td>
                    <td><?= e(($instructor['parking_zone'] ?: 'A') . '-' . ($instructor['parking_spot'] ?: 'A1')) ?><div class="small muted"><?= e($instructor['note'] ?: 'No note') ?></div></td>
                    <td>
                        <form method="post" class="inline-grid compact-grid">
                            <input type="hidden" name="instructor_user_id" value="<?= e($instructor['id']) ?>">
                            <input name="parking_zone" value="<?= e($instructor['parking_zone'] ?: 'A') ?>" placeholder="Zone">
                            <input name="parking_spot" value="<?= e($instructor['parking_spot'] ?: 'A1') ?>" placeholder="Spot">
                            <input name="parking_note" value="<?= e($instructor['note'] ?: 'Faculty parking') ?>" placeholder="Note">
                            <button class="btn btn-primary btn-sm" name="assign_parking" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
