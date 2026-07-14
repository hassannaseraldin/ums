<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['system_administrator']);

$stats = [
    'Users' => count_rows($conn, 'users'),
    'Courses' => count_rows($conn, 'courses'),
    'Sections' => count_rows($conn, 'sections'),
    'Announcements' => count_rows($conn, 'announcements'),
];
$recentUsers = db_all($conn, 'SELECT users.id, users.full_name, users.email, users.status, roles.name AS role_name FROM users JOIN roles ON roles.id = users.role_id ORDER BY users.id DESC LIMIT 6');
$logs = db_all($conn, 'SELECT audit_logs.*, users.full_name FROM audit_logs JOIN users ON users.id = audit_logs.user_id ORDER BY audit_logs.created_at DESC LIMIT 8');
$finance = db_one($conn, 'SELECT COALESCE(SUM(course_fee),0) AS fees, COALESCE(SUM(instructor_compensation),0) AS comp FROM courses');
$parkingCount = db_one($conn, 'SELECT COUNT(*) AS total FROM instructor_parking');
$pageTitle = 'Administrator Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
<?php foreach ($stats as $label => $value): ?>
    <section class="card stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e($value) ?></div><div class="muted">Live records in the system</div></section>
<?php endforeach; ?>
</div>
<div class="grid grid-3" style="margin-top:18px;">
    <section class="card stat-card alt-stat"><div class="label">Total Course Fees</div><div class="value"><?= e(money($finance['fees'] ?? 0)) ?></div><div class="muted">Fees configured by the admin</div></section>
    <section class="card stat-card alt-stat"><div class="label">Instructor Compensation Budget</div><div class="value"><?= e(money($finance['comp'] ?? 0)) ?></div><div class="muted">Sum of all section teaching compensation</div></section>
    <section class="card stat-card alt-stat"><div class="label">Parking Allocations</div><div class="value"><?= e($parkingCount['total'] ?? 0) ?></div><div class="muted">Instructor parking spots assigned</div></section>
</div>
<div class="grid grid-2" style="margin-top:18px;">
    <section class="card">
        <div class="flex space-between"><h3>Recent users</h3><a class="btn btn-primary btn-sm" href="<?= e(base_url('admin/users.php')) ?>">Manage users</a></div>
        <div class="table-wrap"><table><thead><tr><th>Name</th><th>Role</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($recentUsers as $row): ?><tr><td><?= e($row['full_name']) ?><div class="small muted"><?= e($row['email']) ?></div></td><td><span class="pill <?= e(role_badge($row['role_name'])) ?>"><?= e($row['role_name']) ?></span></td><td><span class="pill <?= e(status_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <section class="card">
        <div class="flex space-between"><h3>Audit trail</h3><a class="btn btn-outline btn-sm" href="<?= e(base_url('admin/logs.php')) ?>">View all</a></div>
        <div class="kpi-list">
            <?php foreach ($logs as $log): ?>
            <div class="kpi-row"><div><strong><?= e($log['full_name']) ?></strong><div class="small muted"><?= e($log['action']) ?> on <?= e($log['entity_type']) ?></div></div><div class="small muted"><?= e($log['created_at']) ?></div></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<section class="card" style="margin-top:18px;">
    <div class="flex space-between"><h3>New finance and parking controls</h3><a class="btn btn-primary" href="<?= e(base_url('admin/finance.php')) ?>">Open Finance & Parking</a></div>
    <p class="muted">Manage course fees, instructor compensation, student payment records, and instructor parking assignments from one place.</p>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
