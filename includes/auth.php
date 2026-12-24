<?php
function requireLogin() {
    global $dbh;

    if (!isset($_SESSION['user_id'])) {
        setFlash("Please log in first.");
        header("location: /littlestudio/login.php");
        exit;
    }

    // get the role from the database every time
    $q = $dbh->prepare("SELECT role FROM users WHERE id = :id");
    $q->bindParam(":id", $_SESSION['user_id']);
    $q->execute();
    $role = $q->fetchColumn();

    if ($role === false) {
        $_SESSION = [];
        header("location: /littlestudio/login.php");
        exit;
    }
    $_SESSION['role'] = $role;
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
        die("You are not allowed to open this page.");
    }
}
