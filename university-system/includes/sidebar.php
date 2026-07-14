<?php $role = $user['role_name'] ?? ''; ?>
<aside class="sidebar">
    <div class="brand">
        <div class="brand-mark">U</div>
        <div>
            <h2>UniFlow</h2>
            <p>Management Suite</p>
        </div>
    </div>
    <nav>
        <?php if ($role === 'system_administrator'): ?>
            <a href="<?= e(base_url('admin/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(base_url('admin/users.php')) ?>">Users</a>
            <a href="<?= e(base_url('admin/finance.php')) ?>">Finance & Parking</a>
            <a href="<?= e(base_url('admin/announcements.php')) ?>">Announcements</a>
            <a href="<?= e(base_url('admin/logs.php')) ?>">Audit Logs</a>
            <a href="<?= e(base_url('admin/settings.php')) ?>">Settings</a>
        <?php elseif ($role === 'registrar'): ?>
            <a href="<?= e(base_url('registrar/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(base_url('registrar/courses.php')) ?>">Courses</a>
            <a href="<?= e(base_url('registrar/sections.php')) ?>">Sections</a>
            <a href="<?= e(base_url('registrar/enrollments.php')) ?>">Enrollments</a>
            <a href="<?= e(base_url('registrar/attestations.php')) ?>">Attestations</a>
            <a href="<?= e(base_url('registrar/reports.php')) ?>">Reports</a>
        <?php elseif ($role === 'instructor'): ?>
            <a href="<?= e(base_url('instructor/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(base_url('instructor/attendance.php')) ?>">Attendance</a>
            <a href="<?= e(base_url('instructor/grades.php')) ?>">Grades</a>
            <a href="<?= e(base_url('instructor/materials.php')) ?>">Materials</a>
            <a href="<?= e(base_url('instructor/announcements.php')) ?>">Announcements</a>
            <a href="<?= e(base_url('instructor/students.php')) ?>">Students</a>
        <?php elseif ($role === 'student'): ?>
            <a href="<?= e(base_url('student/dashboard.php')) ?>">Dashboard</a>
            <a href="<?= e(base_url('student/courses.php')) ?>">Courses</a>
            <a href="<?= e(base_url('student/schedule.php')) ?>">Schedule</a>
            <a href="<?= e(base_url('student/attendance.php')) ?>">Attendance</a>
            <a href="<?= e(base_url('student/grades.php')) ?>">Grades</a>
            <a href="<?= e(base_url('student/payments.php')) ?>">Payments</a>
            <a href="<?= e(base_url('student/attestations.php')) ?>">Attestations</a>
            <a href="<?= e(base_url('student/materials.php')) ?>">Materials</a>
            <a href="<?= e(base_url('student/announcements.php')) ?>">Announcements</a>
        <?php endif; ?>
    </nav>
</aside>
