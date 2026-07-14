<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['system_administrator']);

if (isset($_POST['save_announcement'])) {
    $id = (int)($_POST['id'] ?? 0);
    $title = post('title');
    $message = post('message');
    $audience = post('audience');
    if ($id > 0) {
        $stmt = $conn->prepare('UPDATE announcements SET title=?, message=?, audience=? WHERE id=?');
        $stmt->bind_param('sssi', $title, $message, $audience, $id);
        $stmt->execute();
        $stmt->close();
        log_action($conn, current_user()['id'], 'Updated announcement', 'announcements', $id);
        set_flash('success', 'Announcement updated.');
    } else {
        $uid = current_user()['id'];
        $stmt = $conn->prepare('INSERT INTO announcements (title, message, audience, created_by) VALUES (?,?,?,?)');
        $stmt->bind_param('sssi', $title, $message, $audience, $uid);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();
        log_action($conn, current_user()['id'], 'Created announcement', 'announcements', $newId);
        set_flash('success', 'Announcement created.');
    }
    redirect_to('admin/announcements.php');
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM announcements WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    log_action($conn, current_user()['id'], 'Deleted announcement', 'announcements', $id);
    set_flash('success', 'Announcement deleted.');
    redirect_to('admin/announcements.php');
}
$editing = isset($_GET['edit']) ? find_by_id($conn, 'announcements', (int)$_GET['edit']) : null;
$rows = db_all($conn, 'SELECT announcements.*, users.full_name FROM announcements JOIN users ON users.id = announcements.created_by ORDER BY announcements.id DESC');
$pageTitle = 'Announcements';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2">
<section class="card">
<h3><?= $editing ? 'Edit announcement' : 'Create announcement' ?></h3>
<form method="post" class="grid">
<input type="hidden" name="id" value="<?= e($editing['id'] ?? '') ?>">
<div class="form-group"><label>Title</label><input name="title" required value="<?= e($editing['title'] ?? '') ?>"></div>
<div class="form-group"><label>Audience</label><select name="audience"><option value="all">All users</option><option value="students" <?= (($editing['audience'] ?? '')==='students')?'selected':'' ?>>Students</option><option value="instructors" <?= (($editing['audience'] ?? '')==='instructors')?'selected':'' ?>>Instructors</option><option value="registrars" <?= (($editing['audience'] ?? '')==='registrars')?'selected':'' ?>>Registrars</option></select></div>
<div class="form-group"><label>Message</label><textarea name="message" required><?= e($editing['message'] ?? '') ?></textarea></div>
<div class="actions"><button class="btn btn-primary" name="save_announcement" type="submit"><?= $editing ? 'Update' : 'Publish' ?></button><a class="btn btn-outline" href="<?= e(base_url('admin/announcements.php')) ?>">Reset</a></div>
</form>
</section>
<section class="card"><h3>Published announcements</h3><div class="kpi-list"><?php foreach ($rows as $row): ?><div class="kpi-row"><div><strong><?= e($row['title']) ?></strong><div class="small muted">By <?= e($row['full_name']) ?> · Audience: <?= e($row['audience']) ?></div><div><?= e($row['message']) ?></div></div><div class="actions"><a class="btn btn-outline btn-sm" href="?edit=<?= e($row['id']) ?>">Edit</a><a class="btn btn-danger btn-sm" data-confirm="Delete this announcement?" href="?delete=<?= e($row['id']) ?>">Delete</a></div></div><?php endforeach; ?></div></section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
