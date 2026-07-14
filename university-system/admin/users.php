<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['system_administrator']);

if (isset($_POST['save_user'])) {
    $id = (int)($_POST['id'] ?? 0);
    $fullName = post('full_name');
    $email = post('email');
    $roleId = (int)post('role_id');
    $status = post('status');
    $password = post('password');

    if ($id > 0) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET full_name=?, email=?, role_id=?, status=?, password=? WHERE id=?');
            $stmt->bind_param('ssissi', $fullName, $email, $roleId, $status, $hash, $id);
        } else {
            $stmt = $conn->prepare('UPDATE users SET full_name=?, email=?, role_id=?, status=? WHERE id=?');
            $stmt->bind_param('ssisi', $fullName, $email, $roleId, $status, $id);
        }
        $stmt->execute();
        $stmt->close();
        log_action($conn, current_user()['id'], 'Updated user', 'users', $id);
        set_flash('success', 'User updated successfully.');
    } else {
        $hash = password_hash($password ?: 'password123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (full_name,email,password,role_id,status) VALUES (?,?,?,?,?)');
        $stmt->bind_param('sssis', $fullName, $email, $hash, $roleId, $status);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();
        log_action($conn, current_user()['id'], 'Created user', 'users', $newId);
        set_flash('success', 'User created successfully.');
    }
    redirect_to('admin/users.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id !== (int)current_user()['id']) {
        $stmt = $conn->prepare('DELETE FROM users WHERE id=?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        log_action($conn, current_user()['id'], 'Deleted user', 'users', $id);
        set_flash('success', 'User deleted successfully.');
    } else {
        set_flash('error', 'You cannot delete your own account while logged in.');
    }
    redirect_to('admin/users.php');
}

$editing = isset($_GET['edit']) ? find_by_id($conn, 'users', (int)$_GET['edit']) : null;
$roles = db_all($conn, 'SELECT * FROM roles ORDER BY id');
$q = get('q');
$sql = 'SELECT users.*, roles.name AS role_name FROM users JOIN roles ON roles.id = users.role_id';
if ($q !== '') {
    $safe = $conn->real_escape_string($q);
    $sql .= " WHERE users.full_name LIKE '%{$safe}%' OR users.email LIKE '%{$safe}%' OR roles.name LIKE '%{$safe}%'";
}
$sql .= ' ORDER BY users.id DESC';
$users = db_all($conn, $sql);
$pageTitle = 'User Management';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2">
    <section class="card">
        <h3><?= $editing ? 'Edit User' : 'Create User' ?></h3>
        <form method="post" class="grid">
            <input type="hidden" name="id" value="<?= e($editing['id'] ?? '') ?>">
            <div class="form-grid">
                <div class="form-group"><label>Full name</label><input name="full_name" required value="<?= e($editing['full_name'] ?? '') ?>"></div>
                <div class="form-group"><label>Email</label><input name="email" type="email" required value="<?= e($editing['email'] ?? '') ?>"></div>
                <div class="form-group"><label>Role</label><select name="role_id" required><?php foreach ($roles as $role): ?><option value="<?= e($role['id']) ?>" <?= (($editing['role_id'] ?? '') == $role['id']) ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ',$role['name']))) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Status</label><select name="status"><option value="active" <?= (($editing['status'] ?? '') === 'active') ? 'selected' : '' ?>>Active</option><option value="inactive" <?= (($editing['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option></select></div>
                <div class="form-group" style="grid-column:1/-1"><label>Password <?= $editing ? '(leave blank to keep current password)' : '' ?></label><input name="password" type="password" <?= $editing ? '' : 'required' ?>></div>
            </div>
            <div class="actions"><button class="btn btn-primary" name="save_user" type="submit"><?= $editing ? 'Update user' : 'Create user' ?></button><a class="btn btn-outline" href="<?= e(base_url('admin/users.php')) ?>">Reset</a></div>
        </form>
    </section>
    <section class="card">
        <div class="flex space-between"><h3>Users</h3><form method="get"><input name="q" placeholder="Search users" value="<?= e($q) ?>"></form></div>
        <div class="table-wrap" id="usersTable"><table><thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($users as $row): ?>
                <tr>
                    <td><?= e($row['full_name']) ?><div class="small muted"><?= e($row['email']) ?></div></td>
                    <td><span class="pill <?= e(role_badge($row['role_name'])) ?>"><?= e($row['role_name']) ?></span></td>
                    <td><span class="pill <?= e(status_badge($row['status'])) ?>"><?= e($row['status']) ?></span></td>
                    <td class="actions"><a class="btn btn-outline btn-sm" href="?edit=<?= e($row['id']) ?>">Edit</a><a class="btn btn-danger btn-sm" data-confirm="Delete this user?" href="?delete=<?= e($row['id']) ?>">Delete</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
