<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string {
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $script = rtrim($script, '/');
    if (preg_match('#/(admin|auth|student|instructor|registrar|includes)$#', $script)) {
        $script = dirname($script);
    }
    $base = $script === '.' ? '' : $script;
    return $base . ($path ? '/' . ltrim($path, '/') : '');
}


function public_file_url(string $path = ''): string {
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return base_url(ltrim($path, '/'));
}

function redirect_to(string $path): void {
    header('Location: ' . base_url($path));
    exit;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash(): void {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        echo '<div class="alert alert-' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function has_role(array $roles): bool {
    $user = current_user();
    return $user && in_array($user['role_name'], $roles, true);
}

function require_login(array $roles = []): void {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect_to('auth/login.php');
    }
    if ($roles && !has_role($roles)) {
        set_flash('error', 'You do not have permission to access that page.');
        redirect_to('index.php');
    }
}

function dashboard_path_by_role(string $role): string {
    return match ($role) {
        'system_administrator' => 'admin/dashboard.php',
        'registrar' => 'registrar/dashboard.php',
        'instructor' => 'instructor/dashboard.php',
        'student' => 'student/dashboard.php',
        default => 'auth/login.php',
    };
}

function post(string $key, string $default = ''): string {
    return trim($_POST[$key] ?? $default);
}

function get(string $key, string $default = ''): string {
    return trim($_GET[$key] ?? $default);
}

function db_all(mysqli $conn, string $sql): array {
    $result = $conn->query($sql);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function db_one(mysqli $conn, string $sql): ?array {
    $result = $conn->query($sql);
    return $result ? ($result->fetch_assoc() ?: null) : null;
}

function find_by_id(mysqli $conn, string $table, int $id): ?array {
    $stmt = $conn->prepare("SELECT * FROM {$table} WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc() ?: null;
    $stmt->close();
    return $row;
}

function count_rows(mysqli $conn, string $table): int {
    $sql = "SELECT COUNT(*) AS total FROM {$table}";
    $row = db_one($conn, $sql);
    return (int)($row['total'] ?? 0);
}

function log_action(mysqli $conn, int $userId, string $action, string $entityType, ?int $entityId = null): void {
    $stmt = $conn->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('issi', $userId, $action, $entityType, $entityId);
    $stmt->execute();
    $stmt->close();
}

function role_badge(string $role): string {
    return match ($role) {
        'system_administrator' => 'badge-danger',
        'registrar' => 'badge-warning',
        'instructor' => 'badge-primary',
        'student' => 'badge-success',
        default => 'badge-secondary',
    };
}

function status_badge(string $status): string {
    return $status === 'active' ? 'badge-success' : 'badge-secondary';
}

function payment_badge(string $status): string {
    return match ($status) {
        'paid' => 'badge-success',
        'partial' => 'badge-warning',
        default => 'badge-secondary',
    };
}

function attestation_status_badge(string $status): string {
    return match ($status) {
        'issued' => 'badge-success',
        'approved' => 'badge-primary',
        'under_review' => 'badge-warning',
        'rejected' => 'badge-danger',
        default => 'badge-secondary',
    };
}

function attestation_status_label(string $status): string {
    return ucwords(str_replace('_', ' ', $status));
}

function generate_attestation_reference(): string {
    return 'ATT-' . date('Ymd') . '-' . strtoupper(substr(uniqid('', true), -6));
}

function score_to_letter(float $score): string {
    return match (true) {
        $score >= 95 => 'A+',
        $score >= 90 => 'A',
        $score >= 85 => 'A-',
        $score >= 80 => 'B+',
        $score >= 75 => 'B',
        $score >= 70 => 'C+',
        $score >= 65 => 'C',
        $score >= 60 => 'D',
        default => 'F',
    };
}

function score_to_gpa(float $score): float {
    return match (true) {
        $score >= 95 => 4.0,
        $score >= 90 => 4.0,
        $score >= 85 => 3.7,
        $score >= 80 => 3.3,
        $score >= 75 => 3.0,
        $score >= 70 => 2.7,
        $score >= 65 => 2.3,
        $score >= 60 => 2.0,
        default => 0.0,
    };
}

function money($value): string {
    return '$' . number_format((float)$value, 2);
}
?>
