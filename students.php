<?php
require_once 'config.php';
require_admin();

$search = trim($_GET['q'] ?? '');

if ($search !== '') {
    $like = "%" . $search . "%";
    $stmt = $conn->prepare(
        "SELECT s.*, u.username FROM students s
         LEFT JOIN users u ON u.student_id = s.id
         WHERE s.student_no LIKE ? OR s.full_name LIKE ? OR s.course LIKE ?
         ORDER BY s.full_name"
    );
    $stmt->bind_param("sss", $like, $like, $like);
} else {
    $stmt = $conn->prepare(
        "SELECT s.*, u.username FROM students s
         LEFT JOIN users u ON u.student_id = s.id
         ORDER BY s.full_name"
    );
}
$stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Students";
include 'includes/header.php';
?>
<div class="toolbar">
    <h1>Students <span class="count"><?= count($students) ?></span></h1>
    <a class="btn" href="student_form.php">Add student</a>
</div>

<form method="get" class="search">
    <label for="q" class="sr-only">Search students</label>
    <input id="q" name="q" value="<?= e($search) ?>" placeholder="Search by student no., name or course">
    <button type="submit" class="btn">Search</button>
    <?php if ($search !== ''): ?><a class="btn btn-light" href="students.php">Clear</a><?php endif; ?>
</form>

<?php if (!$students): ?>
    <p class="empty">
        <?= $search !== '' ? "No students match your search." : "No students yet. Click Add student to create the first record." ?>
    </p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th scope="col">Student no.</th>
                <th scope="col">Name</th>
                <th scope="col">Course</th>
                <th scope="col">Year</th>
                <th scope="col">Email</th>
                <th scope="col">Login account</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($students as $s): ?>
            <tr>
                <td><?= e($s['student_no']) ?></td>
                <td><?= e($s['full_name']) ?></td>
                <td><?= e($s['course']) ?></td>
                <td><?= e($s['year_level']) ?></td>
                <td><?= e($s['email']) ?></td>
                <td><?= $s['username'] !== null ? e($s['username']) : '<span class="muted">None yet</span>' ?></td>
                <td class="actions">
                    <a class="btn btn-small btn-light" href="student_form.php?id=<?= (int)$s['id'] ?>">Edit</a>
                    <form method="post" action="delete.php"
                          onsubmit="return confirm('Delete <?= e(addslashes($s['full_name'])) ?> and their login account? This cannot be undone.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
