<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['instructor']);
$uid=(int)current_user()['id'];
if (isset($_POST['save_announcement'])) {
    $title=post('title'); $message=post('message');
    $stmt=$conn->prepare('INSERT INTO announcements (title,message,audience,created_by) VALUES (?,? ,"students",?)');
    $stmt->bind_param('ssi',$title,$message,$uid); $stmt->execute(); $newId=$stmt->insert_id; $stmt->close();
    log_action($conn,$uid,'Created announcement','announcements',$newId); set_flash('success','Announcement posted.'); redirect_to('instructor/announcements.php');
}
$rows=db_all($conn,"SELECT * FROM announcements WHERE created_by={$uid} ORDER BY id DESC");
$pageTitle='My Announcements'; include __DIR__ . '/../includes/header.php'; ?>
<div class="grid grid-2"><section class="card"><h3>Create announcement</h3><form method="post" class="grid"><div class="form-group"><label>Title</label><input name="title" required></div><div class="form-group"><label>Message</label><textarea name="message" required></textarea></div><button class="btn btn-primary" name="save_announcement">Post announcement</button></form></section><section class="card"><h3>Posted announcements</h3><div class="kpi-list"><?php foreach($rows as $row): ?><div class="kpi-row"><div><strong><?= e($row['title']) ?></strong><div><?= e($row['message']) ?></div></div><div class="small muted"><?= e($row['created_at']) ?></div></div><?php endforeach; ?></div></section></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
