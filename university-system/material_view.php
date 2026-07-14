<?php
require_once __DIR__ . '/includes/auth.php';
require_login(['student','instructor','registrar','system_administrator']);

function starts_with_compat(string $haystack, string $needle): bool {
    if (function_exists('str_starts_with')) {
        return str_starts_with($haystack, $needle);
    }
    return substr($haystack, 0, strlen($needle)) === $needle;
}

function render_material_preview(array $material): void {
    $title = $material['title'] ?? 'Course Material';
    $description = $material['description'] ?? '';
    $course = trim(($material['course_code'] ?? '') . ' - ' . ($material['section_code'] ?? ''), ' -');
    $content = [
        'Week 1 Slides' => [
            'Course introduction and expectations.',
            'Overview of variables, data types, and control structures.',
            'Development environment setup and first program walkthrough.',
            'Weekly learning outcomes and suggested practice exercises.'
        ],
        'Logic Notes' => [
            'Foundations of propositional logic and truth tables.',
            'Logical equivalence, implication, and quantifiers.',
            'Basic proof techniques used in discrete mathematics.',
            'Practice problems for reasoning and formal expression writing.'
        ],
    ];
    $items = $content[$title] ?? [
        'This material record is available in the system.',
        'No direct file has been attached to this material yet.',
        'You can upload a real local file or paste a direct public URL from the instructor panel.',
        'Once a valid file or link is saved, this page will open that resource automatically.'
    ];

    $pageTitle = $title;
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="card">
        <div style="display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap;">
            <div>
                <h3><?= e($title) ?></h3>
                <?php if ($course !== ''): ?><div class="small muted"><?= e($course) ?></div><?php endif; ?>
            </div>
            <a class="btn btn-outline" href="javascript:history.back()">Back</a>
        </div>
        <?php if ($description !== ''): ?>
            <p style="margin-top:12px;"><?= e($description) ?></p>
        <?php endif; ?>
        <div class="card" style="margin-top:16px;background:rgba(255,255,255,0.03);">
            <h3>Preview</h3>
            <ul>
                <?php foreach ($items as $item): ?>
                    <li style="margin:10px 0;"><?= e($item) ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="small muted">Preview shown because this material does not currently point to an accessible file.</p>
        </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$user = current_user();
$materialId = (int)($_GET['id'] ?? 0);
if ($materialId <= 0) {
    set_flash('error', 'Invalid material request.');
    redirect_to(dashboard_path_by_role($user['role_name']));
}

$sql = "SELECT course_materials.*, courses.course_code, sections.section_code, sections.instructor_user_id
        FROM course_materials
        JOIN sections ON sections.id = course_materials.section_id
        JOIN courses ON courses.id = sections.course_id
        WHERE course_materials.id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $materialId);
$stmt->execute();
$material = $stmt->get_result()->fetch_assoc() ?: null;
$stmt->close();

if (!$material) {
    set_flash('error', 'Material not found.');
    redirect_to(dashboard_path_by_role($user['role_name']));
}

$allowed = false;
if ($user['role_name'] === 'student') {
    $stmt = $conn->prepare('SELECT 1 FROM enrollments WHERE student_user_id = ? AND section_id = ? LIMIT 1');
    $stmt->bind_param('ii', $user['id'], $material['section_id']);
    $stmt->execute();
    $allowed = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
} elseif ($user['role_name'] === 'instructor') {
    $allowed = ((int)$material['instructor_user_id'] === (int)$user['id']);
} else {
    $allowed = true;
}

if (!$allowed) {
    set_flash('error', 'You do not have permission to access this material.');
    redirect_to(dashboard_path_by_role($user['role_name']));
}

$filePath = trim((string)($material['file_path'] ?? ''));
if ($filePath !== '' && preg_match('#^https?://#i', $filePath)) {
    $host = strtolower((string)(parse_url($filePath, PHP_URL_HOST) ?: ''));
    if ($host !== '' && !in_array($host, ['example.com', 'www.example.com'], true)) {
        header('Location: ' . $filePath);
        exit;
    }
    render_material_preview($material);
}

if ($filePath !== '') {
    $normalized = ltrim(str_replace(['..\\', '../', '\\'], ['', '', '/'], $filePath), '/');
    $absolute = realpath(__DIR__ . '/' . $normalized);
    $uploadsRoot = realpath(__DIR__ . '/uploads');
    if ($absolute && $uploadsRoot && starts_with_compat($absolute, $uploadsRoot) && is_file($absolute)) {
        header('Location: ' . base_url($normalized));
        exit;
    }
}

render_material_preview($material);
