<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid=(int)current_user()['id'];
$rows=db_all($conn,"SELECT attendance.attendance_date, attendance.status, courses.course_code, sections.section_code FROM attendance JOIN sections ON sections.id=attendance.section_id JOIN courses ON courses.id=sections.course_id WHERE attendance.student_user_id={$uid} ORDER BY attendance.attendance_date DESC");
$pageTitle='My Attendance'; include __DIR__ . '/../includes/header.php'; ?>
<section class="card"><h3>Attendance records</h3><div class="table-wrap"><table><thead><tr><th>Course</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?></td><td><?= e($row['attendance_date']) ?></td><td><span class="pill <?= $row['status']==='present'?'badge-success':($row['status']==='late'?'badge-warning':'badge-danger') ?>"><?= e($row['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
