<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['registrar']);
if (isset($_POST['save_course'])) {
    $id = (int)($_POST['id'] ?? 0);
    $code = post('course_code'); $title = post('title'); $credits = (int)post('credits'); $department = post('department');
    if ($id > 0) {
        $stmt = $conn->prepare('UPDATE courses SET course_code=?, title=?, credits=?, department=? WHERE id=?');
        $stmt->bind_param('ssisi', $code, $title, $credits, $department, $id);
        $stmt->execute(); $stmt->close();
        log_action($conn, current_user()['id'], 'Updated course', 'courses', $id);
        set_flash('success', 'Course updated.');
    } else {
        $stmt = $conn->prepare('INSERT INTO courses (course_code,title,credits,department) VALUES (?,?,?,?)');
        $stmt->bind_param('ssis', $code, $title, $credits, $department);
        $stmt->execute(); $newId = $stmt->insert_id; $stmt->close();
        log_action($conn, current_user()['id'], 'Created course', 'courses', $newId);
        set_flash('success', 'Course created.');
    }
    redirect_to('registrar/courses.php');
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM courses WHERE id=?'); $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close();
    log_action($conn, current_user()['id'], 'Deleted course', 'courses', $id); set_flash('success','Course deleted.'); redirect_to('registrar/courses.php');
}
$editing = isset($_GET['edit']) ? find_by_id($conn, 'courses', (int)$_GET['edit']) : null;
$courses = db_all($conn, 'SELECT * FROM courses ORDER BY id DESC');
$pageTitle = 'Course Catalog';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2"><section class="card"><h3><?= $editing ? 'Edit Course' : 'Create Course' ?></h3><form method="post" class="grid"><input type="hidden" name="id" value="<?= e($editing['id'] ?? '') ?>"><div class="form-grid"><div class="form-group"><label>Course code</label><input name="course_code" required value="<?= e($editing['course_code'] ?? '') ?>"></div><div class="form-group"><label>Title</label><input name="title" required value="<?= e($editing['title'] ?? '') ?>"></div><div class="form-group"><label>Credits</label><input type="number" min="1" max="6" name="credits" required value="<?= e($editing['credits'] ?? '3') ?>"></div><div class="form-group"><label>Department</label><input name="department" required value="<?= e($editing['department'] ?? '') ?>"></div></div><div class="actions"><button class="btn btn-primary" name="save_course">Save course</button><a class="btn btn-outline" href="<?= e(base_url('registrar/courses.php')) ?>">Reset</a></div></form></section><section class="card"><h3>All courses</h3><div class="table-wrap"><table><thead><tr><th>Code</th><th>Title</th><th>Credits</th><th>Actions</th></tr></thead><tbody><?php foreach ($courses as $row): ?><tr><td><?= e($row['course_code']) ?></td><td><?= e($row['title']) ?><div class="small muted"><?= e($row['department']) ?></div></td><td><?= e($row['credits']) ?></td><td class="actions"><a class="btn btn-outline btn-sm" href="?edit=<?= e($row['id']) ?>">Edit</a><a class="btn btn-danger btn-sm" data-confirm="Delete this course?" href="?delete=<?= e($row['id']) ?>">Delete</a></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
