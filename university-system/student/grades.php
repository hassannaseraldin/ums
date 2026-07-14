<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['student']);
$uid = (int)current_user()['id'];
$rows = db_all($conn, "SELECT courses.course_code, courses.title, courses.credits, sections.section_code, AVG(grades.score) AS average_score, COUNT(grades.id) AS assessments
    FROM grades
    JOIN sections ON sections.id = grades.section_id
    JOIN courses ON courses.id = sections.course_id
    WHERE grades.student_user_id = {$uid}
    GROUP BY courses.id, sections.section_code, courses.course_code, courses.title, courses.credits
    ORDER BY courses.course_code");

$totalCredits = 0;
$totalPoints = 0.0;
foreach ($rows as $row) {
    $credits = (int)$row['credits'];
    $totalCredits += $credits;
    $totalPoints += score_to_gpa((float)$row['average_score']) * $credits;
}
$currentGpa = $totalCredits ? round($totalPoints / $totalCredits, 2) : 0;
$pageTitle = 'My Grades';
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-3">
    <section class="card stat-card alt-stat"><div class="label">Current GPA</div><div class="value"><?= number_format($currentGpa, 2) ?></div><div class="muted">Weighted by course credits</div></section>
    <section class="card stat-card alt-stat"><div class="label">Graded Courses</div><div class="value"><?= e(count($rows)) ?></div><div class="muted">Courses with at least one assessment</div></section>
    <section class="card stat-card alt-stat"><div class="label">Credit Hours Counted</div><div class="value"><?= e($totalCredits) ?></div><div class="muted">Credits included in GPA</div></section>
</div>

<section class="card" style="margin-top:18px;">
    <h3>GPA graph</h3>
    <?php if ($rows): ?>
        <div class="gpa-chart">
            <?php foreach ($rows as $row): 
                $score = (float)$row['average_score'];
                $gpa = score_to_gpa($score);
                $height = max(34, (int)round(($gpa / 4) * 200));
                $class = $gpa >= 3.7 ? 'bar-high' : ($gpa >= 3.0 ? 'bar-good' : ($gpa >= 2.0 ? 'bar-mid' : 'bar-low'));
            ?>
                <div class="gpa-bar-group">
                    <div class="gpa-bar <?= e($class) ?>" style="height: <?= $height ?>px;"></div>
                    <div class="small"><strong><?= e($row['course_code']) ?></strong></div>
                    <div class="small muted"><?= number_format($score,1) ?>% · GPA <?= number_format($gpa,1) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty">No grades available.</div>
    <?php endif; ?>
</section>

<section class="card table-wrap" style="margin-top:18px;">
    <h3>Gradebook</h3>
    <table>
        <thead><tr><th>Course</th><th>Assessments</th><th>Average Score</th><th>Letter</th><th>GPA Points</th></tr></thead>
        <tbody>
            <?php foreach($rows as $row): $score = (float)$row['average_score']; ?>
                <tr>
                    <td><?= e($row['course_code']) ?> - <?= e($row['section_code']) ?><div class="small muted"><?= e($row['title']) ?></div></td>
                    <td><?= e($row['assessments']) ?></td>
                    <td><?= number_format($score, 2) ?>%</td>
                    <td><?= e(score_to_letter($score)) ?></td>
                    <td><?= number_format(score_to_gpa($score), 1) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
