<?php
require_once 'config.php';

if (current_user()) {
    header("Location: dashboard.php");
    exit();
}

$errors = [];
$form = ['student_no' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form['student_no'] = trim($_POST['student_no'] ?? '');
    $form['email']      = trim($_POST['email'] ?? '');
    $form['username']   = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($form['student_no'] === '')
        $errors[] = "Enter your student number.";
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL))
        $errors[] = "Enter the email address the school has on file for you.";
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $form['username']))
        $errors[] = "Username must be 3 to 30 characters: letters, numbers and underscores only.";
    if (strlen($password) < 8)
        $errors[] = "Use a password with at least 8 characters.";
    if (strlen($password) > 72)
        $errors[] = "Use a password with 72 characters or fewer.";
    if ($password !== $confirm)
        $errors[] = "The two passwords do not match.";

    if (!$errors) {
        // Find the student record. Both the number and the email must match.
        $stmt = $conn->prepare("SELECT id, email FROM students WHERE student_no = ?");
        $stmt->bind_param("s", $form['student_no']);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();

        if (!$student || strcasecmp($student['email'], $form['email']) !== 0) {
            $errors[] = "We could not match that student number and email to a student record. Check them, or ask the school office to add you.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE student_id = ?");
            $check->bind_param("i", $student['id']);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $errors[] = "This student already has an account. Log in instead.";
            }
        }
    }

    if (!$errors) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO users (username, password, role, student_id) VALUES (?, ?, 'student', ?)"
            );
            $stmt->bind_param("ssi", $form['username'], $hash, $student['id']);
            $stmt->execute();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $conn->insert_id;
            flash("Account created. Welcome, " . $form['username'] . "!");
            header("Location: dashboard.php");
            exit();
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062 && stripos($ex->getMessage(), 'username') !== false) {
                $errors[] = "That username is already taken. Choose another one.";
            } elseif ($ex->getCode() === 1062) {
                $errors[] = "This student already has an account. Log in instead.";
            } else {
                throw $ex;
            }
        }
    }
}

$pageTitle = "Register";
include 'includes/header.php';
?>
<section class="card narrow">
    <h1>Register</h1>
    <p class="muted intro">Student accounts are linked to your student record, so use the details the school has on file.</p>
    <?php if ($errors): ?>
        <div class="error" role="alert">
            <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label for="student_no">Student number</label>
        <input id="student_no" name="student_no" maxlength="20" value="<?= e($form['student_no']) ?>" required autofocus>

        <label for="email">Email on file</label>
        <input id="email" type="email" name="email" maxlength="120" value="<?= e($form['email']) ?>" required>

        <label for="username">Choose a username</label>
        <input id="username" name="username" maxlength="30" value="<?= e($form['username']) ?>" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" minlength="8" required>

        <label for="confirm">Confirm password</label>
        <input id="confirm" type="password" name="confirm" minlength="8" required>

        <button type="submit" class="btn btn-block">Create account</button>
    </form>
    <p class="switch">Already have an account? <a href="login.php">Login</a></p>
</section>
<?php include 'includes/footer.php'; ?>
