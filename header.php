<?php
// Needs $pageTitle set before it is included.
$flashMessage = flash();
$me = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Student Records</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="dashboard.php">Student Records</a>
    <?php if ($me): ?>
        <nav class="nav" aria-label="Main">
            <a href="dashboard.php">Dashboard</a>
            <?php if ($me['role'] === 'admin'): ?><a href="students.php">Students</a><?php endif; ?>
        </nav>
        <form method="post" action="logout.php" class="logout-form">
            <?= csrf_field() ?>
            <span><strong><?= e($me['username']) ?></strong> <span class="role-tag"><?= e($me['role']) ?></span></span>
            <button type="submit" class="btn btn-light">Logout</button>
        </form>
    <?php endif; ?>
</header>
<main class="page">
<?php if ($flashMessage): ?>
    <p class="notice" role="status"><?= e($flashMessage) ?></p>
<?php endif; ?>
