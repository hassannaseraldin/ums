<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['registrar']);
if (isset($_POST['save_enrollment'])) {
    $studentId=(int)post('student_user_id'); $sectionId=(int)post('section_id');
    $stmt=$conn->prepare('INSERT INTO enrollments (student_user_id,section_id) VALUES (?,?)');
    $stmt->bind_param('ii',$studentId,$sectionId);
    if ($stmt->execute()) { log_action($conn,current_user()['id'],'Created enrollment','enrollments',$stmt->insert_id); set_flash('success','Student enrolled successfully.'); } else { set_flash('error','Enrollment could not be created. It may already exist.'); }
    $stmt->close(); redirect_to('registrar/enrollments.php');
}
if (isset($_GET['delete'])) { $id=(int)$_GET['delete']; $stmt=$conn->prepare('DELETE FROM enrollments WHERE id=?'); $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close(); log_action($conn,current_user()['id'],'Deleted enrollment','enrollments',$id); set_flash('success','Enrollment removed.'); redirect_to('registrar/enrollments.php'); }
$students=db_all($conn,"SELECT users.id, users.full_name FROM users JOIN roles ON roles.id=users.role_id WHERE roles.name='student' AND users.status='active' ORDER BY users.full_name");
$sections=db_all($conn,'SELECT sections.id, courses.course_code, sections.section_code, semesters.name AS semester_name FROM sections JOIN courses ON courses.id=sections.course_id JOIN semesters ON semesters.id=sections.semester_id ORDER BY sections.id DESC');
$rows=db_all($conn,'SELECT enrollments.id, users.full_name AS student_name, users.email, courses.course_code, sections.section_code, semesters.name AS semester_name FROM enrollments JOIN users ON users.id=enrollments.student_user_id JOIN sections ON sections.id=enrollments.section_id JOIN courses ON courses.id=sections.course_id JOIN semesters ON semesters.id=sections.semester_id ORDER BY enrollments.id DESC');
$pageTitle='Enrollments'; include __DIR__ . '/../includes/header.php'; ?>
<div class="grid grid-2"><section class="card"><h3>Enroll student</h3><form method="post" class="grid"><div class="form-group"><label>Student</label><select name="student_user_id"><?php foreach($students as $row): ?><option value="<?= e($row['id']) ?>"><?= e($row['full_name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Section</label><select name="section_id"><?php foreach($sections as $row): ?><option value="<?= e($row['id']) ?>"><?= e($row['course_code'].' - '.$row['section_code'].' ('.$row['semester_name'].')') ?></option><?php endforeach; ?></select></div><button class="btn btn-primary" name="save_enrollment">Enroll student</button></form></section><section class="card"><h3>Enrollment list</h3><div class="table-wrap"><table><thead><tr><th>Student</th><th>Section</th><th>Semester</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $row): ?><tr><td><?= e($row['student_name']) ?><div class="small muted"><?= e($row['email']) ?></div></td><td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?></td><td><?= e($row['semester_name']) ?></td><td><a class="btn btn-danger btn-sm" data-confirm="Remove this enrollment?" href="?delete=<?= e($row['id']) ?>">Remove</a></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
