<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid=(int)current_user()['id'];
$rows=db_all($conn,"SELECT courses.course_code, courses.title, sections.section_code, sections.meeting_days, sections.meeting_time, sections.room FROM enrollments JOIN sections ON sections.id=enrollments.section_id JOIN courses ON courses.id=sections.course_id WHERE enrollments.student_user_id={$uid} ORDER BY sections.meeting_days");
$pageTitle='My Schedule'; include __DIR__ . '/../includes/header.php'; ?>
<section class="card"><h3>Weekly schedule</h3><div class="table-wrap"><table><thead><tr><th>Course</th><th>Days</th><th>Time</th><th>Room</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?><div class="small muted"><?= e($row['title']) ?></div></td><td><?= e($row['meeting_days']) ?></td><td><?= e($row['meeting_time']) ?></td><td><?= e($row['room']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
