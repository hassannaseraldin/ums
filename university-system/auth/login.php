<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect_to(dashboard_path_by_role(current_user()['role_name']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = post('email');
    $password = post('password');

    $stmt = $conn->prepare('SELECT users.*, roles.name AS role_name FROM users JOIN roles ON roles.id = users.role_id WHERE email = ? AND status = "active" LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = $user;
        log_action($conn, (int)$user['id'], 'Logged in', 'auth', null);
        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect_to(dashboard_path_by_role($user['role_name']));
    }

    set_flash('error', 'Invalid email or password.');
}

$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-card">
    <?php if (!$schemaReady): ?>
        <div class="alert alert-error"><?= e($schemaMessage) ?></div>
    <?php endif; ?>
    <div class="brand" style="margin-bottom:20px;">
        <div class="brand-mark">U</div>
        <div>
            <h2>UniFlow</h2>
            <p>Smart university management</p>
        </div>
    </div>
    <h1>Sign in</h1>
    <p>Use one of the starter accounts listed below to explore the system.</p>
    <form method="post" class="grid" style="margin-top:18px;">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="admin@uniflow.test" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" value="password123" required>
        </div>
        <button class="btn btn-primary" type="submit">Login</button>
    </form>
    <div class="hero-strip small" style="margin-top:18px;">
        <strong>Starter accounts:</strong><br>
        Admin: admin@uniflow.test<br>
        Registrar: registrar@uniflow.test<br>
        Instructor: instructor@uniflow.test<br>
        Student: student@uniflow.test<br>
        Password for all: password123
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
