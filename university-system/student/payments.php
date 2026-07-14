<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid = (int)current_user()['id'];

$courseRows = db_all($conn, "SELECT sections.id AS section_id, courses.course_code, courses.title, sections.section_code, courses.course_fee
    FROM enrollments
    JOIN sections ON sections.id = enrollments.section_id
    JOIN courses ON courses.id = sections.course_id
    WHERE enrollments.student_user_id = {$uid}
    ORDER BY courses.course_code");

$paymentRows = db_all($conn, "SELECT * FROM payments WHERE student_user_id = {$uid} ORDER BY payment_date DESC, id DESC");
$totalDue = 0.0;
foreach ($courseRows as $row) { $totalDue += (float)$row['course_fee']; }
$totalPaid = 0.0;
foreach ($paymentRows as $row) { $totalPaid += (float)$row['amount_paid']; }
$remaining = max($totalDue - $totalPaid, 0);
$allocated = $totalPaid;

$pageTitle = 'My Payments';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-3">
    <section class="card stat-card alt-stat"><div class="label">Total Course Fees</div><div class="value"><?= e(money($totalDue)) ?></div><div class="muted">Based on current enrollments</div></section>
    <section class="card stat-card alt-stat"><div class="label">Total Paid</div><div class="value"><?= e(money($totalPaid)) ?></div><div class="muted">Recorded payments in the system</div></section>
    <section class="card stat-card alt-stat"><div class="label">Remaining Balance</div><div class="value"><?= e(money($remaining)) ?></div><div class="muted">Still due for your registered courses</div></section>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <section class="card table-wrap">
        <h3>What you need to pay for your courses</h3>
        <table>
            <thead><tr><th>Course</th><th>Section</th><th>Fee</th><th>Payment Status</th></tr></thead>
            <tbody>
            <?php foreach ($courseRows as $row): 
                $fee = (float)$row['course_fee'];
                $status = $allocated >= $fee ? 'paid' : ($allocated > 0 ? 'partial' : 'pending');
                $allocated -= min($allocated, $fee);
            ?>
                <tr>
                    <td><?= e($row['course_code']) ?><div class="small muted"><?= e($row['title']) ?></div></td>
                    <td><?= e($row['section_code']) ?></td>
                    <td><?= e(money($fee)) ?></td>
                    <td><span class="pill <?= e(payment_badge($status)) ?>"><?= e(ucfirst($status)) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="card table-wrap">
        <h3>Payment history</h3>
        <table>
            <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Status</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($paymentRows as $row): ?>
                <tr>
                    <td><?= e($row['payment_date']) ?></td>
                    <td><?= e(money($row['amount_paid'])) ?></td>
                    <td><?= e($row['payment_method']) ?></td>
                    <td><span class="pill <?= e(payment_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                    <td><?= e($row['note']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
