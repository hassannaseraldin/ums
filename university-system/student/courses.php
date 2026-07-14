<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid = (int)current_user()['id'];
$rows = db_all($conn, "SELECT courses.course_code, courses.title, courses.credits, courses.course_fee, sections.section_code, semesters.name AS semester_name
    FROM enrollments
    JOIN sections ON sections.id = enrollments.section_id
    JOIN courses ON courses.id = sections.course_id
    JOIN semesters ON semesters.id = sections.semester_id
    WHERE enrollments.student_user_id={$uid}
    ORDER BY courses.course_code");
$pageTitle = 'My Courses';
include __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h3>Registered courses</h3>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Section</th><th>Semester</th><th>Credits</th><th>Course Fee</th></tr></thead>
            <tbody>
                <?php foreach($rows as $row): ?>
                    <tr>
                        <td><?= e($row['course_code']) ?> - <?= e($row['title']) ?></td>
                        <td><?= e($row['section_code']) ?></td>
                        <td><?= e($row['semester_name']) ?></td>
                        <td><?= e($row['credits']) ?></td>
                        <td><?= e(money($row['course_fee'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
