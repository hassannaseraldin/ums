<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['system_administrator']);
$logs = db_all($conn, 'SELECT audit_logs.*, users.full_name FROM audit_logs JOIN users ON users.id = audit_logs.user_id ORDER BY audit_logs.id DESC');
$pageTitle = 'Audit Logs';
include __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <div class="flex space-between"><h3>System activity</h3><input placeholder="Filter logs" data-filter-target="logsTable"></div>
    <div class="table-wrap" id="logsTable"><table><thead><tr><th>User</th><th>Action</th><th>Entity</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($logs as $row): ?><tr><td><?= e($row['full_name']) ?></td><td><?= e($row['action']) ?></td><td><?= e($row['entity_type']) ?><?= $row['entity_id'] ? ' #' . e($row['entity_id']) : '' ?></td><td><?= e($row['created_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
