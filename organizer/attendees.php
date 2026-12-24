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

// confirm payment, cancel, or mark the piece as ready
if (isset($_POST['action'])) {
    checkCsrf();

    if ($_POST['action'] === 'Confirm') {
        $q = $dbh->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = :id AND slot_id = :s");
        setFlash("Payment confirmed.");
    } elseif ($_POST['action'] === 'Cancel') {
        $q = $dbh->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = :id AND slot_id = :s");
        setFlash("Booking cancelled.");
    } elseif ($_POST['action'] === 'Piece ready') {
        $q = $dbh->prepare("UPDATE bookings SET piece_ready = 1 WHERE id = :id AND slot_id = :s");
        setFlash("Marked as ready. The guest will see it in My bookings.");
    } else {
        die("Invalid request.");
    }
    $q->bindParam(":id", $_POST['id']);
    $q->bindParam(":s", $slot['id']);
    $q->execute();

    if ($q->rowCount() === 0) {
        setFlash("Booking not found.");
    }

    header("location: attendees.php?slot=" . $slot['id']);
    exit;
}

$q = $dbh->prepare("SELECT bookings.*, users.name, users.phone, drinks.name AS drink
                    FROM bookings
                    JOIN users ON users.id = bookings.user_id
                    JOIN drinks ON drinks.id = bookings.drink_id
                    WHERE bookings.slot_id = :s
                    ORDER BY bookings.status, users.name");
$q->bindParam(":s", $slot['id']);
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Attendees - Little Studio";
require "../includes/header.php";
?>

<h1>Attendees: <?= e($slot['title']) ?></h1>
<p>
    <a href="slots.php?workshop=<?= e($slot['workshop_id']) ?>">&larr; Time slots</a>
</p>
<p>
    <?= e(date('l d M Y', strtotime($slot['slot_date']))) ?>,
    <?= e(date('g:i A', strtotime($slot['start_time']))) ?> – <?= e(date('g:i A', strtotime($slot['end_time']))) ?>
    · <?= e(seatsLeft($dbh, $slot)) ?> of <?= e($slot['seats']) ?> seats left
</p>

<?php if (empty($rows)) { ?>
    <p>Nobody has booked this time slot yet.</p>
<?php } else { ?>
<p><a class="btn btn-second" href="export.php?slot=<?= e($slot['id']) ?>">Download list (CSV)</a></p>

<table>
    <tr>
        <th>Name</th>
        <th>Phone</th>
        <th>Drink</th>
        <th>Payment</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['phone']) ?></td>
        <td><?= e($r['drink']) ?></td>
        <td>
            <?php if ($r['payment'] === 'transfer') { ?>
                FIB / FastPay<br>
                <?php if ($r['receipt']) { ?>
                    <a href="../uploads/receipts/<?= e($r['receipt']) ?>" target="_blank">See receipt</a>
                <?php } ?>
            <?php } else { ?>
                At the café
            <?php } ?>
        </td>
        <td>
            <span class="status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            <?php if ($r['piece_ready']) { ?>
                <br><small>Piece ready</small>
            <?php } ?>
        </td>
        <td>
            <?php if ($r['status'] !== 'cancelled') { ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                    <?php if ($r['status'] === 'pending') { ?>
                        <input class="btn btn-small btn-second" type="submit" name="action" value="Confirm">
                    <?php } ?>
                    <?php if (!$r['piece_ready']) { ?>
                        <input class="btn btn-small" type="submit" name="action" value="Piece ready">
                    <?php } ?>
                    <input class="btn btn-small" type="submit" name="action" value="Cancel" onclick="return confirm('Cancel this booking?')">
                </form>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
<?php } ?>

<?php require "../includes/footer.php"; ?>
