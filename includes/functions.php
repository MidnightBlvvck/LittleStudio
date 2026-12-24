<?php
session_start();

function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function setFlash($message) {
    $_SESSION['flash'] = $message;
}

function takeFlash() {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

// CSRF token
function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function checkCsrf() {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        die("Invalid request.");
    }
}

// saves an uploaded image, returns the file name or null
function saveImage($file, $folder) {
    if (!isset($file['name'])) {
        return null;
    }
    $allowed = ['jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== 0 || !in_array($ext, $allowed) || $file['size'] > 2000000) {
        return null;
    }
    if (getimagesize($file['tmp_name']) === false) {
        return null;
    }

    $name = uniqid() . "." . $ext;
    move_uploaded_file($file['tmp_name'], $folder . $name);
    return $name;
}

// sample photos are links, uploaded photos are in uploads/
function photo($image, $folder) {
    if (str_starts_with($image, 'http')) {
        return $image;
    }
    return "/littlestudio/uploads/" . $folder . "/" . $image;
}

function price($amount) {
    return number_format($amount) . " IQD";
}

const SEASONS = ['Christmas', "Valentine's", 'Newroz', 'Spring', 'Summer', 'Halloween'];

function currentSeason() {
    $month = date('n');
    if ($month == 12 || $month == 1) return 'Christmas';
    if ($month == 2) return "Valentine's";
    if ($month == 3) return 'Newroz';
    if ($month == 4 || $month == 5) return 'Spring';
    if ($month >= 6 && $month <= 9) return 'Summer';
    return 'Halloween';
}

// seats left in one slot
function seatsLeft($dbh, $slot) {
    $q = $dbh->prepare("SELECT COUNT(*) FROM bookings WHERE slot_id = :s AND status != 'cancelled'");
    $q->bindParam(":s", $slot['id']);
    $q->execute();
    $taken = $q->fetchColumn();
    return $slot['seats'] - $taken;
}

// average stars and number of reviews
function workshopRating($dbh, $workshopId) {
    $q = $dbh->prepare("SELECT AVG(rating) AS average, COUNT(*) AS total FROM reviews WHERE workshop_id = :w");
    $q->bindParam(":w", $workshopId);
    $q->execute();
    return $q->fetch();
}

function workshopSeatsLeft($dbh, $workshopId) {
    $q = $dbh->prepare("SELECT * FROM time_slots WHERE workshop_id = :w AND slot_date >= CURDATE()");
    $q->bindParam(":w", $workshopId);
    $q->execute();

    $left = 0;
    foreach ($q->fetchAll() as $slot) {
        $left = $left + seatsLeft($dbh, $slot);
    }
    return $left;
}
