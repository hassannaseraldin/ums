<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid = (int)current_user()['id'];

$stats = [
    'My Courses' => db_one($conn, "SELECT COUNT(*) total FROM enrollments WHERE student_user_id={$uid}")['total'] ?? 0,
    'Attendance Records' => db_one($conn, "SELECT COUNT(*) total FROM attendance WHERE student_user_id={$uid}")['total'] ?? 0,
    'Grade Records' => db_one($conn, "SELECT COUNT(*) total FROM grades WHERE student_user_id={$uid}")['total'] ?? 0,
    'Attestation Requests' => db_one($conn, "SELECT COUNT(*) total FROM attestations WHERE student_user_id={$uid}")['total'] ?? 0,
];

$announcements = db_all($conn, "SELECT title,message,created_at FROM announcements WHERE audience IN ('all','students') ORDER BY id DESC LIMIT 5");

$gradeRows = db_all($conn, "SELECT courses.course_code, courses.title, courses.credits, AVG(grades.score) AS average_score
    FROM grades
    JOIN sections ON sections.id = grades.section_id
    JOIN courses ON courses.id = sections.course_id
    WHERE grades.student_user_id = {$uid}
    GROUP BY courses.id, courses.course_code, courses.title, courses.credits
    ORDER BY courses.course_code");

$totalCredits = 0;
$totalPoints = 0.0;
foreach ($gradeRows as $row) {
    $credits = (int)$row['credits'];
    $totalCredits += $credits;
    $totalPoints += score_to_gpa((float)$row['average_score']) * $credits;
}
$currentGpa = $totalCredits ? round($totalPoints / $totalCredits, 2) : 0;

$finance = db_one($conn, "SELECT COALESCE(SUM(courses.course_fee),0) AS total_due,
    (SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE student_user_id={$uid}) AS total_paid
    FROM enrollments
    JOIN sections ON sections.id = enrollments.section_id
    JOIN courses ON courses.id = sections.course_id
    WHERE enrollments.student_user_id={$uid}");
$totalDue = (float)($finance['total_due'] ?? 0);
$totalPaid = (float)($finance['total_paid'] ?? 0);
$remaining = max($totalDue - $totalPaid, 0);

$latestAttestation = db_one($conn, "SELECT attestations.status, attestations.created_at, attestations.reference_code, attestation_types.label AS type_label
    FROM attestations
    JOIN attestation_types ON attestation_types.id = attestations.attestation_type_id
    WHERE attestations.student_user_id = {$uid}
    ORDER BY attestations.created_at DESC, attestations.id DESC
    LIMIT 1");

$pageTitle = 'Student Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
<?php foreach($stats as $label => $value): ?>
    <section class="card stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div><div class="muted">Your live academic snapshot</div></section>
<?php endforeach; ?>
</div>

<div class="grid grid-3" style="margin-top:18px;">
    <section class="card stat-card alt-stat">
        <div class="label">Current GPA</div>
        <div class="value"><?= number_format($currentGpa, 2) ?></div>
        <div class="muted">Calculated from your available graded courses</div>
    </section>
    <section class="card stat-card alt-stat">
        <div class="label">Total Tuition Due</div>
        <div class="value"><?= e(money($totalDue)) ?></div>
        <div class="muted">Based on your enrolled courses</div>
    </section>
    <section class="card stat-card alt-stat">
        <div class="label">Remaining Balance</div>
        <div class="value"><?= e(money($remaining)) ?></div>
        <div class="muted">Payments recorded so far: <?= e(money($totalPaid)) ?></div>
    </section>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <section class="card">
        <div class="flex space-between"><h3>Colored GPA Graph</h3><a class="btn btn-outline btn-sm" href="<?= e(base_url('student/grades.php')) ?>">Open gradebook</a></div>
        <?php if ($gradeRows): ?>
            <div class="gpa-chart">
                <?php foreach ($gradeRows as $row):
                    $score = (float)$row['average_score'];
                    $gpa = score_to_gpa($score);
                    $height = max(34, (int)round(($gpa / 4) * 200));
                    $class = $gpa >= 3.7 ? 'bar-high' : ($gpa >= 3.0 ? 'bar-good' : ($gpa >= 2.0 ? 'bar-mid' : 'bar-low'));
                ?>
                    <div class="gpa-bar-group">
                        <div class="gpa-bar <?= e($class) ?>" style="height: <?= $height ?>px;"></div>
                        <div class="small"><strong><?= e($row['course_code']) ?></strong></div>
                        <div class="small muted"><?= e(score_to_letter($score)) ?> · GPA <?= number_format($gpa,1) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="legend-row small muted">
                <span><i class="legend-box legend-high"></i>Excellent</span>
                <span><i class="legend-box legend-good"></i>Good</span>
                <span><i class="legend-box legend-mid"></i>Average</span>
                <span><i class="legend-box legend-low"></i>Needs Improvement</span>
            </div>
        <?php else: ?>
            <div class="empty">No grade data available yet for GPA display.</div>
        <?php endif; ?>
    </section>
    <section class="card">
        <h3>Latest announcements</h3>
        <div class="kpi-list">
            <?php foreach($announcements as $row): ?>
                <div class="kpi-row"><div><strong><?= e($row['title']) ?></strong><div><?= e($row['message']) ?></div></div><div class="small muted"><?= e($row['created_at']) ?></div></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <section class="card">
        <h3>Quick links</h3>
        <div class="kpi-list">
            <a class="kpi-row" href="<?= e(base_url('student/courses.php')) ?>"><span>View my courses</span><span>→</span></a>
            <a class="kpi-row" href="<?= e(base_url('student/schedule.php')) ?>"><span>Check schedule</span><span>→</span></a>
            <a class="kpi-row" href="<?= e(base_url('student/grades.php')) ?>"><span>Review grades</span><span>→</span></a>
            <a class="kpi-row" href="<?= e(base_url('student/payments.php')) ?>"><span>Review fees and payments</span><span>→</span></a>
            <a class="kpi-row" href="<?= e(base_url('student/attestations.php')) ?>"><span>Submit or track attestations</span><span>→</span></a>
        </div>
    </section>
    <section class="card table-wrap">
        <div class="flex space-between"><h3>Service snapshot</h3><a class="btn btn-primary btn-sm" href="<?= e(base_url('student/attestations.php')) ?>">Open attestations</a></div>
        <table>
            <thead><tr><th>Metric</th><th>Value</th></tr></thead>
            <tbody>
                <tr><td>Total course fees</td><td><?= e(money($totalDue)) ?></td></tr>
                <tr><td>Total paid</td><td><?= e(money($totalPaid)) ?></td></tr>
                <tr><td>Remaining balance</td><td><?= e(money($remaining)) ?></td></tr>
                <tr><td>Latest attestation</td><td><?= $latestAttestation ? e($latestAttestation['type_label'] . ' · ' . attestation_status_label($latestAttestation['status'])) : 'No requests yet' ?></td></tr>
            </tbody>
        </table>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
