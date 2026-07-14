<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['registrar']);
$stats = [
    'Courses' => count_rows($conn, 'courses'),
    'Sections' => count_rows($conn, 'sections'),
    'Enrollments' => count_rows($conn, 'enrollments'),
    'Students' => db_one($conn, "SELECT COUNT(*) total FROM users JOIN roles ON roles.id = users.role_id WHERE roles.name='student'")['total'] ?? 0,
];
$sections = db_all($conn, 'SELECT sections.*, courses.course_code, courses.title, users.full_name AS instructor_name FROM sections JOIN courses ON courses.id = sections.course_id LEFT JOIN users ON users.id = sections.instructor_user_id ORDER BY sections.id DESC LIMIT 6');
$pendingAttestations = db_one($conn, "SELECT COUNT(*) AS total FROM attestations WHERE status IN ('pending','under_review')")['total'] ?? 0;
$recentAttestations = db_all($conn, "SELECT attestations.status, attestations.created_at, users.full_name AS student_name, attestation_types.label AS type_label
    FROM attestations
    JOIN users ON users.id = attestations.student_user_id
    JOIN attestation_types ON attestation_types.id = attestations.attestation_type_id
    ORDER BY attestations.created_at DESC, attestations.id DESC
    LIMIT 5");
$pageTitle = 'Registrar Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4"><?php foreach ($stats as $label=>$value): ?><section class="card stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div><div class="muted">Academic data snapshot</div></section><?php endforeach; ?></div>
<div class="grid grid-2" style="margin-top:18px;">
<section class="card"><div class="flex space-between"><h3>Latest sections</h3><div class="actions"><a class="btn btn-primary btn-sm" href="<?= e(base_url('registrar/sections.php')) ?>">Manage sections</a><a class="btn btn-outline btn-sm" href="<?= e(base_url('registrar/enrollments.php')) ?>">Manage enrollments</a></div></div><div class="table-wrap"><table><thead><tr><th>Section</th><th>Instructor</th><th>Schedule</th></tr></thead><tbody><?php foreach ($sections as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?><div class="small muted"><?= e($row['title']) ?></div></td><td><?= e($row['instructor_name'] ?: 'Unassigned') ?></td><td><?= e($row['meeting_days']) ?> · <?= e($row['meeting_time']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="card"><h3>Registrar quick actions</h3><div class="kpi-list"><a class="kpi-row" href="<?= e(base_url('registrar/courses.php')) ?>"><span>Create or edit courses</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('registrar/sections.php')) ?>"><span>Assign instructors</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('registrar/enrollments.php')) ?>"><span>Enroll students into sections</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('registrar/attestations.php')) ?>"><span>Process attestation requests</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('registrar/reports.php')) ?>"><span>Review reports</span><span>→</span></a></div></section>
</div>
<div class="grid grid-2" style="margin-top:18px;">
<section class="card"><div class="flex space-between"><h3>Pending attestation requests</h3><a class="btn btn-primary btn-sm" href="<?= e(base_url('registrar/attestations.php')) ?>">Open queue</a></div><div class="value" style="font-size:40px; font-weight:800; margin:8px 0 6px;"><?= e($pendingAttestations) ?></div><div class="muted">Requests currently waiting for review or issuance</div></section>
<section class="card"><h3>Recent attestation activity</h3><div class="kpi-list"><?php foreach ($recentAttestations as $row): ?><div class="kpi-row"><div><strong><?= e($row['student_name']) ?></strong><div class="small muted"><?= e($row['type_label']) ?></div></div><div class="small muted"><?= e(attestation_status_label($row['status'])) ?><br><?= e($row['created_at']) ?></div></div><?php endforeach; ?><?php if (!$recentAttestations): ?><div class="empty">No attestation requests yet.</div><?php endif; ?></div></section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
