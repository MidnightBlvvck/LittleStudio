<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('organizer');

// owner check
$q = $dbh->prepare("SELECT workshops.*, venues.name AS venue FROM workshops
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE workshops.id = :id AND workshops.organizer_id = :o");
$workshopId = $_GET['workshop'] ?? '';
$q->bindParam(":id", $workshopId);
$q->bindParam(":o", $_SESSION['user_id']);
$q->execute();
$workshop = $q->fetch();

if (!$workshop) {
    die("Workshop not found.");
}

$errors = [];
$old = ['slot_date' => '', 'start_time' => '', 'end_time' => '', 'seats' => ''];

// add a time slot
if (isset($_POST['add'])) {
    checkCsrf();

    $old['slot_date'] = $_POST['slot_date'];
    $old['start_time'] = $_POST['start_time'];
    $old['end_time'] = $_POST['end_time'];
    $old['seats'] = $_POST['seats'];

    if ($old['slot_date'] === '' || $old['slot_date'] <= date('Y-m-d')) {
        $errors['slot_date'] = "The date must be after today.";
    }
    if ($old['start_time'] === '' || $old['end_time'] === '' || $old['end_time'] <= $old['start_time']) {
        $errors['time'] = "End time must be after start time.";
    }
    if (!ctype_digit($old['seats']) || $old['seats'] < 1 || $old['seats'] > 50) {
        $errors['seats'] = "Seats must be 1 to 50.";
    }

    // needs an approved café request for this day and time (not for admin)
    if (empty($errors) && $_SESSION['role'] !== 'admin') {
        $q = $dbh->prepare("SELECT id FROM venue_requests
                            WHERE organizer_id = :o AND venue_id = :v AND status = 'approved'
                            AND request_date = :d AND start_time <= :st AND end_time >= :et AND people >= :seats");
        $q->bindParam(":o", $_SESSION['user_id']);
        $q->bindParam(":v", $workshop['venue_id']);
        $q->bindParam(":d", $old['slot_date']);
        $q->bindParam(":st", $old['start_time']);
        $q->bindParam(":et", $old['end_time']);
        $q->bindParam(":seats", $old['seats']);
        $q->execute();

        if (!$q->fetch()) {
            $errors['slot_date'] = "You don't have an approved request at " . $workshop['venue'] . " for this day, time and number of seats.";
        }
    }

    if (empty($errors)) {
        $q = $dbh->prepare("INSERT INTO time_slots (workshop_id, slot_date, start_time, end_time, seats)
                            VALUES (:w, :d, :st, :et, :seats)");
        $q->bindParam(":w", $workshop['id']);
        $q->bindParam(":d", $old['slot_date']);
        $q->bindParam(":st", $old['start_time']);
        $q->bindParam(":et", $old['end_time']);
        $q->bindParam(":seats", $old['seats']);
        $q->execute();

        setFlash("Time slot added.");
        header("location: slots.php?workshop=" . $workshop['id']);
        exit;
    }
}

// delete a slot, only if nobody booked it
if (isset($_POST['delete'])) {
    checkCsrf();

    $q = $dbh->prepare("SELECT COUNT(*) FROM bookings WHERE slot_id = :s");
    $q->bindParam(":s", $_POST['id']);
    $q->execute();

    if ($q->fetchColumn() > 0) {
        setFlash("People booked this time slot, so it can't be deleted.");
    } else {
        $q = $dbh->prepare("DELETE FROM time_slots WHERE id = :id AND workshop_id = :w");
        $q->bindParam(":id", $_POST['id']);
        $q->bindParam(":w", $workshop['id']);
        $q->execute();
        setFlash("Time slot deleted.");
    }
    header("location: slots.php?workshop=" . $workshop['id']);
    exit;
}

$q = $dbh->prepare("SELECT * FROM time_slots WHERE workshop_id = :w ORDER BY slot_date, start_time");
$q->bindParam(":w", $workshop['id']);
$q->execute();
$slots = $q->fetchAll();

$q = $dbh->prepare("SELECT * FROM venue_requests
                    WHERE organizer_id = :o AND venue_id = :v AND status = 'approved' AND request_date > CURDATE()
                    ORDER BY request_date");
$q->bindParam(":o", $_SESSION['user_id']);
$q->bindParam(":v", $workshop['venue_id']);
$q->execute();
$approved = $q->fetchAll();

$pageTitle = "Time slots - Little Studio";
require "../includes/header.php";
?>

<h1>Time slots: <?= e($workshop['title']) ?></h1>
<p><a href="index.php">&larr; Organizer dashboard</a></p>

<?php if (empty($slots)) { ?>
    <p>No time slots yet. Add the first one below.</p>
<?php } else { ?>
<table>
    <tr>
        <th>Date</th>
        <th>Time</th>
        <th>Seats</th>
        <th>Seats left</th>
        <th></th>
    </tr>
    <?php foreach ($slots as $s) { ?>
    <tr>
        <td><?= e(date('D d M Y', strtotime($s['slot_date']))) ?></td>
        <td><?= e(date('g:i A', strtotime($s['start_time']))) ?> – <?= e(date('g:i A', strtotime($s['end_time']))) ?></td>
        <td><?= e($s['seats']) ?></td>
        <td><?= e(seatsLeft($dbh, $s)) ?></td>
        <td>
            <a class="btn btn-small btn-second" href="attendees.php?slot=<?= e($s['id']) ?>">Attendees</a>
            <form method="post" onsubmit="return confirm('Delete this time slot?')">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                <input class="btn btn-small" type="submit" name="delete" value="Delete">
            </form>
        </td>
    </tr>
    <?php } ?>
</table>
<?php } ?>

<h2>Add a time slot</h2>

<?php if ($_SESSION['role'] !== 'admin') { ?>
    <?php if (empty($approved)) { ?>
        <p>You have no approved requests at <?= e($workshop['venue']) ?> yet. <a href="requests.php">Book the café first.</a></p>
    <?php } else { ?>
        <p>Your approved days at <?= e($workshop['venue']) ?>:</p>
        <ul>
            <?php foreach ($approved as $a) { ?>
                <li>
                    <?= e(date('D d M Y', strtotime($a['request_date']))) ?>,
                    <?= e(date('g:i A', strtotime($a['start_time']))) ?> – <?= e(date('g:i A', strtotime($a['end_time']))) ?>,
                    up to <?= e($a['people']) ?> seats
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
<?php } ?>

<form class="form" method="post">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Date
        <input type="date" name="slot_date" value="<?= e($old['slot_date']) ?>" required>
        <span class="error"><?= e($errors['slot_date'] ?? '') ?></span>
    </label>

    <label>Start time
        <input type="time" name="start_time" value="<?= e($old['start_time']) ?>" required>
    </label>

    <label>End time
        <input type="time" name="end_time" value="<?= e($old['end_time']) ?>" required>
        <span class="error"><?= e($errors['time'] ?? '') ?></span>
    </label>

    <label>Seats
        <input type="number" name="seats" min="1" max="50" value="<?= e($old['seats']) ?>" required>
        <span class="error"><?= e($errors['seats'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="add" value="Add time slot">
</form>

<?php require "../includes/footer.php"; ?>
