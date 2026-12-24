<?php
$flash = takeFlash();

$searchText = $_GET['search'] ?? '';
if (!is_string($searchText)) {
    $searchText = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Little Studio') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght,SOFT@0,9..144,300..600,0..100;1,9..144,300..600,0..100&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/littlestudio/assets/css/style.css">
</head>
<body>

<header>
    <div class="container nav">
        <a class="logo" href="/littlestudio/index.php">
            Little Studio
            <small>café workshops</small>
        </a>

        <form class="search" action="/littlestudio/workshops.php" method="get">
            <input type="search" name="search" value="<?= e($searchText) ?>" placeholder="Search workshops" aria-label="Search workshops">
        </form>

        <nav>
            <a href="/littlestudio/workshops.php">Workshops</a>
            <a href="/littlestudio/gallery.php">Gallery</a>
            <?php if (isset($_SESSION['user_id'])) { ?>
                <a href="/littlestudio/my-bookings.php">My bookings</a>
                <?php if ($_SESSION['role'] === 'organizer' || $_SESSION['role'] === 'admin') { ?>
                    <a href="/littlestudio/organizer/index.php">Organizer</a>
                <?php } ?>
                <?php if ($_SESSION['role'] === 'admin') { ?>
                    <a href="/littlestudio/admin/index.php">Admin</a>
                <?php } ?>
                <a href="/littlestudio/logout.php">Log out (<?= e($_SESSION['name']) ?>)</a>
            <?php } else { ?>
                <a href="/littlestudio/login.php">Log in</a>
                <a class="nav-button" href="/littlestudio/register.php">Register</a>
            <?php } ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php if ($flash) { ?>
        <p class="flash"><?= e($flash) ?></p>
    <?php } ?>
