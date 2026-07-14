<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['instructor']);
$uid = (int)current_user()['id'];
$stats = [
    'My Sections' => db_one($conn, "SELECT COUNT(*) total FROM sections WHERE instructor_user_id={$uid}")['total'] ?? 0,
    'Enrolled Students' => db_one($conn, "SELECT COUNT(*) total FROM enrollments JOIN sections ON sections.id=enrollments.section_id WHERE sections.instructor_user_id={$uid}")['total'] ?? 0,
    'Attendance Records' => db_one($conn, "SELECT COUNT(*) total FROM attendance JOIN sections ON sections.id=attendance.section_id WHERE sections.instructor_user_id={$uid}")['total'] ?? 0,
    'Grade Records' => db_one($conn, "SELECT COUNT(*) total FROM grades JOIN sections ON sections.id=grades.section_id WHERE sections.instructor_user_id={$uid}")['total'] ?? 0,
];
$sections = db_all($conn, "SELECT sections.id, sections.section_code, sections.meeting_days, sections.meeting_time, sections.room, courses.course_code, courses.title, courses.course_fee, courses.instructor_compensation FROM sections JOIN courses ON courses.id=sections.course_id WHERE sections.instructor_user_id={$uid} ORDER BY sections.id DESC");
$parking = db_one($conn, "SELECT parking_zone, parking_spot, note FROM instructor_parking WHERE instructor_user_id={$uid} LIMIT 1");
$totalComp = 0.0; foreach ($sections as $section) { $totalComp += (float)$section['instructor_compensation']; }
$pageTitle='Instructor Dashboard'; include __DIR__ . '/../includes/header.php'; ?>
<div class="grid grid-4"><?php foreach($stats as $label=>$value): ?><section class="card stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div><div class="muted">Live teaching workload</div></section><?php endforeach; ?></div>
<div class="grid grid-3" style="margin-top:18px;">
    <section class="card stat-card alt-stat"><div class="label">Teaching Compensation</div><div class="value"><?= e(money($totalComp)) ?></div><div class="muted">Based on all your assigned sections</div></section>
    <section class="card stat-card alt-stat"><div class="label">Parking Assignment</div><div class="value"><?= e(($parking['parking_zone'] ?? 'A') . '-' . ($parking['parking_spot'] ?? 'A1')) ?></div><div class="muted"><?= e($parking['note'] ?? 'Faculty parking allocation') ?></div></section>
    <section class="card stat-card alt-stat"><div class="label">Average Pay per Section</div><div class="value"><?= e(money(count($sections) ? $totalComp / count($sections) : 0)) ?></div><div class="muted">Automatically set by the admin</div></section>
</div>
<div class="grid grid-2" style="margin-top:18px;"><section class="card"><div class="flex space-between"><h3>My sections</h3><a class="btn btn-primary btn-sm" href="<?= e(base_url('instructor/students.php')) ?>">View students</a></div><div class="table-wrap"><table><thead><tr><th>Course</th><th>Schedule</th><th>Compensation</th></tr></thead><tbody><?php foreach($sections as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?><div class="small muted"><?= e($row['title']) ?></div></td><td><?= e($row['meeting_days']) ?> · <?= e($row['meeting_time']) ?><div class="small muted"><?= e($row['room']) ?></div></td><td><?= e(money($row['instructor_compensation'])) ?><div class="small muted">Course fee: <?= e(money($row['course_fee'])) ?></div></td></tr><?php endforeach; ?></tbody></table></div></section><section class="card"><h3>Quick actions</h3><div class="kpi-list"><a class="kpi-row" href="<?= e(base_url('instructor/attendance.php')) ?>"><span>Take attendance</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('instructor/grades.php')) ?>"><span>Upload grades</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('instructor/materials.php')) ?>"><span>Manage materials</span><span>→</span></a><a class="kpi-row" href="<?= e(base_url('instructor/announcements.php')) ?>"><span>Post announcements</span><span>→</span></a></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
