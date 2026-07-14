<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['instructor']);
$uid=(int)current_user()['id'];
$rows = db_all($conn, "SELECT sections.id AS section_id, courses.course_code, sections.section_code, users.full_name, users.email
FROM enrollments
JOIN sections ON sections.id=enrollments.section_id
JOIN courses ON courses.id=sections.course_id
JOIN users ON users.id=enrollments.student_user_id
WHERE sections.instructor_user_id={$uid}
ORDER BY sections.id DESC, users.full_name");
$emails = array_unique(array_map(fn($r) => $r['email'], $rows));
$pageTitle='My Students'; include __DIR__ . '/../includes/header.php'; ?>
<section class="card">
    <div class="flex space-between"><h3>Students in my sections</h3><a class="btn btn-primary" href="mailto:<?= e(implode(',', $emails)) ?>?subject=Course%20Update">Email all students</a></div>
    <div class="table-wrap"><table><thead><tr><th>Course Section</th><th>Student</th><th>Email</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?></td><td><?= e($row['full_name']) ?></td><td><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
