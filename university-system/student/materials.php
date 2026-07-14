<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid=(int)current_user()['id'];
$rows=db_all($conn,"SELECT course_materials.id, course_materials.title, course_materials.description, course_materials.file_path, courses.course_code, sections.section_code FROM course_materials JOIN sections ON sections.id=course_materials.section_id JOIN courses ON courses.id=sections.course_id JOIN enrollments ON enrollments.section_id=sections.id WHERE enrollments.student_user_id={$uid} ORDER BY course_materials.id DESC");
$pageTitle='Course Materials'; include __DIR__ . '/../includes/header.php'; ?>
<section class="card"><h3>Available materials</h3><div class="table-wrap"><table><thead><tr><th>Course</th><th>Material</th><th>Open</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?></td><td><?= e($row['title']) ?><div class="small muted"><?= e($row['description']) ?></div></td><td><?php if($row['file_path']): ?><a class="btn btn-outline btn-sm" target="_blank" href="<?= e(base_url('material_view.php?id=' . $row['id'])) ?>">Open</a><?php else: ?>-<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
