<?php
require_once 'config.php';

// The home address sends people to the right page.
header("Location: " . (empty($_SESSION['user_id']) ? "login.php" : "dashboard.php"));
exit();
