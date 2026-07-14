<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['registrar']);
$enrollmentByCourse = db_all($conn, 'SELECT courses.course_code, courses.title, COUNT(enrollments.id) AS total FROM courses LEFT JOIN sections ON sections.course_id=courses.id LEFT JOIN enrollments ON enrollments.section_id=sections.id GROUP BY courses.id ORDER BY total DESC');
$attestationByType = db_all($conn, "SELECT attestation_types.label, COUNT(attestations.id) AS total, COALESCE(SUM(attestations.fee_amount),0) AS total_fees
    FROM attestation_types
    LEFT JOIN attestations ON attestations.attestation_type_id = attestation_types.id
    GROUP BY attestation_types.id
    ORDER BY total DESC, attestation_types.label");
$attestationByStatus = db_all($conn, "SELECT status, COUNT(*) AS total FROM attestations GROUP BY status ORDER BY FIELD(status, 'pending','under_review','approved','issued','rejected')");
$pageTitle='Academic Reports'; include __DIR__ . '/../includes/header.php'; ?>
<div class="grid grid-2">
    <section class="card"><h3>Enrollment by course</h3><div class="table-wrap"><table><thead><tr><th>Course</th><th>Total enrolled</th></tr></thead><tbody><?php foreach($enrollmentByCourse as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['title']) ?></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="card"><h3>Registrar notes</h3><div class="hero-strip">This report refreshes directly from enrollment, section, and attestation records. Keep the academic management pages updated so the numbers stay accurate.</div><div class="actions"><a class="btn btn-primary" href="<?= e(base_url('registrar/courses.php')) ?>">Go to courses</a><a class="btn btn-outline" href="<?= e(base_url('registrar/sections.php')) ?>">Go to sections</a><a class="btn btn-outline" href="<?= e(base_url('registrar/attestations.php')) ?>">Go to attestations</a></div></section>
</div>
<div class="grid grid-2" style="margin-top:18px;">
    <section class="card"><h3>Attestations by type</h3><div class="table-wrap"><table><thead><tr><th>Type</th><th>Total requests</th><th>Total fees</th></tr></thead><tbody><?php foreach($attestationByType as $row): ?><tr><td><?= e($row['label']) ?></td><td><?= e($row['total']) ?></td><td><?= e(money($row['total_fees'])) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="card"><h3>Attestations by status</h3><div class="table-wrap"><table><thead><tr><th>Status</th><th>Total requests</th></tr></thead><tbody><?php foreach($attestationByStatus as $row): ?><tr><td><span class="pill <?= e(attestation_status_badge($row['status'])) ?>"><?= e(attestation_status_label($row['status'])) ?></span></td><td><?= e($row['total']) ?></td></tr><?php endforeach; ?><?php if(!$attestationByStatus): ?><tr><td colspan="2" class="empty">No attestation data yet.</td></tr><?php endif; ?></tbody></table></div></section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
