<?php
require_once 'config.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$student = ['student_no' => '', 'full_name' => '', 'course' => '', 'year_level' => 1, 'email' => ''];
$errors = [];

if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    if (!$found) {
        flash("That student no longer exists.");
        header("Location: students.php");
        exit();
    }
    $student = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $student['student_no'] = trim($_POST['student_no'] ?? '');
    $student['full_name']  = trim($_POST['full_name'] ?? '');
    $student['course']     = trim($_POST['course'] ?? '');
    $student['year_level'] = (int)($_POST['year_level'] ?? 0);
    $student['email']      = trim($_POST['email'] ?? '');

    if ($student['student_no'] === '' || strlen($student['student_no']) > 20)
        $errors[] = "Enter a student number (up to 20 characters).";
    if ($student['full_name'] === '' || strlen($student['full_name']) > 100)
        $errors[] = "Enter the student's full name.";
    if ($student['course'] === '' || strlen($student['course']) > 100)
        $errors[] = "Enter the course.";
    if ($student['year_level'] < 1 || $student['year_level'] > 6)
        $errors[] = "Choose a year level from 1 to 6.";
    if (!filter_var($student['email'], FILTER_VALIDATE_EMAIL))
        $errors[] = "Enter a valid email address.";

    if (!$errors) {
        try {
            if ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE students SET student_no=?, full_name=?, course=?, year_level=?, email=? WHERE id=?"
                );
                $stmt->bind_param("sssisi", $student['student_no'], $student['full_name'],
                    $student['course'], $student['year_level'], $student['email'], $id);
                $message = "Student updated.";
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO students (student_no, full_name, course, year_level, email) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("sssis", $student['student_no'], $student['full_name'],
                    $student['course'], $student['year_level'], $student['email']);
                $message = "Student added.";
            }
            $stmt->execute();
            flash($message);
            header("Location: students.php");
            exit();
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {
                $errors[] = "That student number is already used by another student.";
            } else {
                throw $ex;
            }
        }
    }
}

$pageTitle = $id > 0 ? "Edit student" : "Add student";
include 'includes/header.php';
?>
<section class="card">
    <h1><?= e($pageTitle) ?></h1>
    <?php if ($errors): ?>
        <div class="error" role="alert">
            <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <label for="student_no">Student number</label>
        <input id="student_no" name="student_no" maxlength="20" value="<?= e($student['student_no']) ?>" required>

        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" maxlength="100" value="<?= e($student['full_name']) ?>" required>

        <label for="course">Course</label>
        <input id="course" name="course" maxlength="100" value="<?= e($student['course']) ?>" required>

        <label for="year_level">Year level</label>
        <select id="year_level" name="year_level">
            <?php for ($y = 1; $y <= 6; $y++): ?>
                <option value="<?= $y ?>" <?= (int)$student['year_level'] === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>

        <label for="email">Email</label>
        <input id="email" type="email" name="email" maxlength="120" value="<?= e($student['email']) ?>" required>

        <div class="form-actions">
            <button type="submit" class="btn">Save student</button>
            <a class="btn btn-light" href="students.php">Cancel</a>
        </div>
    </form>
</section>
<?php include 'includes/footer.php'; ?>
