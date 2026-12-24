<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('organizer');

// owner check
$q = $dbh->prepare("SELECT time_slots.*, workshops.title FROM time_slots
                    JOIN workshops ON workshops.id = time_slots.workshop_id
                    WHERE time_slots.id = :s AND workshops.organizer_id = :o");
$slotId = $_GET['slot'] ?? '';
$q->bindParam(":s", $slotId);
$q->bindParam(":o", $_SESSION['user_id']);
$q->execute();
$slot = $q->fetch();

if (!$slot) {
    die("Time slot not found.");
}

$q = $dbh->prepare("SELECT users.name, users.phone, drinks.name AS drink, bookings.payment, bookings.status
                    FROM bookings
                    JOIN users ON users.id = bookings.user_id
                    JOIN drinks ON drinks.id = bookings.drink_id
                    WHERE bookings.slot_id = :s AND bookings.status != 'cancelled'
                    ORDER BY users.name");
$q->bindParam(":s", $slot['id']);
$q->execute();
$rows = $q->fetchAll();

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=attendees-" . $slot['slot_date'] . ".csv");

$out = fopen("php://output", "w");
fwrite($out, "\xEF\xBB\xBF");   // BOM so Excel reads UTF-8
fputcsv($out, ["Name", "Phone", "Drink", "Payment", "Status"]);
foreach ($rows as $r) {
    fputcsv($out, [$r['name'], $r['phone'], $r['drink'], $r['payment'], $r['status']]);
}
fclose($out);
