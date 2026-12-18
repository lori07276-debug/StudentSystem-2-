<?php
// Database settings. These are the XAMPP defaults.
$host = "localhost";
$user = "root";
$pass = "";
$db   = "student_system";

session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Cannot connect to the database. Start MySQL in XAMPP and import setup.sql first.");
}

// Escape text before printing it on a page.
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// The logged-in user, read fresh from the database (so role changes apply at once).
function current_user() {
    global $conn;
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT id, username, role, student_id FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc() ?: null;
    }
    return $user;
}

// Send people who are not logged in to the login page.
function require_login() {
    if (!current_user()) {
        $_SESSION = [];
        header("Location: login.php");
        exit();
    }
}

// Only admins may open the page. Students are sent back to their dashboard.
function require_admin() {
    require_login();
    if (current_user()['role'] !== 'admin') {
        flash("Only admins can open that page.");
        header("Location: dashboard.php");
        exit();
    }
}

// CSRF token: stops other websites from submitting forms for you.
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check() {
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        die("Invalid request. Go back, refresh the page and try again.");
    }
}

// One-time message shown after an action (for example "Student added").
function flash($message = null) {
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $text = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $text;
}
