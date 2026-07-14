<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$rows=db_all($conn,"SELECT announcements.*, users.full_name FROM announcements JOIN users ON users.id=announcements.created_by WHERE audience IN ('all','students') ORDER BY announcements.id DESC");
$pageTitle='Announcements'; include __DIR__ . '/../includes/header.php'; ?>
<section class="card"><h3>Announcements feed</h3><div class="kpi-list"><?php foreach($rows as $row): ?><div class="kpi-row"><div><strong><?= e($row['title']) ?></strong><div class="small muted">By <?= e($row['full_name']) ?></div><div><?= e($row['message']) ?></div></div><div class="small muted"><?= e($row['created_at']) ?></div></div><?php endforeach; ?></div></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
