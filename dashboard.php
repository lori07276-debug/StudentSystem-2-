<?php
require_once 'config.php';
require_login();
$me = current_user();

if ($me['role'] === 'admin') {
    $total = (int)$conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
    $accounts = (int)$conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'student'")->fetch_assoc()['c'];

    $perYear = array_fill(1, 6, 0);
    $result = $conn->query("SELECT year_level, COUNT(*) AS c FROM students GROUP BY year_level");
    while ($row = $result->fetch_assoc()) {
        $perYear[(int)$row['year_level']] = (int)$row['c'];
    }
    $maxYear = max(1, max($perYear));

    $recent = $conn->query("SELECT full_name, course, student_no FROM students ORDER BY id DESC LIMIT 5")
                   ->fetch_all(MYSQLI_ASSOC);
} else {
    $record = null;
    if ($me['student_id']) {
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->bind_param("i", $me['student_id']);
        $stmt->execute();
        $record = $stmt->get_result()->fetch_assoc();
    }
}

$pageTitle = "Dashboard";
include 'includes/header.php';
?>

<?php if ($me['role'] === 'admin'): ?>
<div class="toolbar">
    <h1>Welcome, <?= e($me['username']) ?></h1>
    <a class="btn" href="student_form.php">Add student</a>
</div>

<div class="grid">
    <section class="card wide stat">
        <p class="stat-number"><?= $total ?></p>
        <p class="stat-label"><?= $total === 1 ? "student on record" : "students on record" ?></p>
        <p class="muted"><?= $accounts ?> of them can log in.</p>
        <a href="students.php">View all students</a>
    </section>

    <section class="card wide">
        <h2>Students per year level</h2>
        <?php if ($total === 0): ?>
            <p class="muted">No students yet.</p>
        <?php else: ?>
            <ul class="bars">
            <?php foreach ($perYear as $year => $count): if ($count === 0) continue; ?>
                <li>
                    <span class="bar-label">Year <?= $year ?></span>
                    <span class="bar-track"><span class="bar-fill" style="width: <?= (int)round($count / $maxYear * 100) ?>%"></span></span>
                    <span class="bar-count"><?= $count ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card wide full">
        <h2>Recently added</h2>
        <?php if (!$recent): ?>
            <p class="muted">Nothing here yet. <a href="student_form.php">Add the first student.</a></p>
        <?php else: ?>
            <ul class="recent">
            <?php foreach ($recent as $s): ?>
                <li>
                    <strong><?= e($s['full_name']) ?></strong>
                    <span><?= e($s['course']) ?></span>
                    <span class="muted"><?= e($s['student_no']) ?></span>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php else: ?>
<div class="toolbar">
    <h1>Welcome, <?= e($record['full_name'] ?? $me['username']) ?></h1>
</div>
<?php if ($record): ?>
<section class="card">
    <h2>Your student record</h2>
    <dl class="details">
        <dt>Student number</dt><dd><?= e($record['student_no']) ?></dd>
        <dt>Name</dt><dd><?= e($record['full_name']) ?></dd>
        <dt>Course</dt><dd><?= e($record['course']) ?></dd>
        <dt>Year level</dt><dd><?= e($record['year_level']) ?></dd>
        <dt>Email</dt><dd><?= e($record['email']) ?></dd>
    </dl>
    <p class="muted note">To change any of these details, ask the school office.</p>
</section>
<?php else: ?>
<p class="empty">Your account is not linked to a student record yet. Ask the school office for help.</p>
<?php endif; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
