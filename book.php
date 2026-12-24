<?php
require "includes/dbcon.php";
require "includes/functions.php";
require "includes/auth.php";
requireLogin();

$q = $dbh->prepare("SELECT time_slots.*, workshops.title, workshops.price, workshops.venue_id,
                           venues.name AS venue, venues.city
                    FROM time_slots
                    JOIN workshops ON workshops.id = time_slots.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE time_slots.id = :id AND time_slots.slot_date >= CURDATE()");
$slotId = $_GET['slot'] ?? '';
$q->bindParam(":id", $slotId);
$q->execute();
$slot = $q->fetch();

if (!$slot) {
    die("Time slot not found.");
}

$left = seatsLeft($dbh, $slot);

$q = $dbh->prepare("SELECT * FROM drinks WHERE venue_id = :v ORDER BY name");
$q->bindParam(":v", $slot['venue_id']);
$q->execute();
$drinks = $q->fetchAll();

$errors = [];
$old = ['drink' => '', 'payment' => 'cash'];

if (isset($_POST['book'])) {
    checkCsrf();

    // check the seats again
    if ($left <= 0) {
        setFlash("Sorry, this time slot just sold out.");
        header("location: workshop.php?id=" . $slot['workshop_id']);
        exit;
    }

    $old['drink'] = $_POST['drink'] ?? '';
    $payment = ($_POST['payment'] ?? '') === 'transfer' ? 'transfer' : 'cash';
    $old['payment'] = $payment;
    $receipt = null;

    // the drink must be from this café
    $q = $dbh->prepare("SELECT id FROM drinks WHERE id = :d AND venue_id = :v");
    $q->bindParam(":d", $old['drink']);
    $q->bindParam(":v", $slot['venue_id']);
    $q->execute();
    if (!$q->fetch()) {
        $errors['drink'] = "Choose a drink from the list.";
    }

    if ($payment === 'transfer') {
        $receipt = saveImage($_FILES['receipt'] ?? null, "uploads/receipts/");
        if ($receipt === null) {
            $errors['receipt'] = "Please upload a JPG or PNG screenshot of your transfer.";
        }
    }

    if (empty($errors)) {
        $q = $dbh->prepare("INSERT INTO bookings (user_id, slot_id, drink_id, payment, receipt)
                            VALUES (:u, :s, :d, :p, :r)");
        $q->bindParam(":u", $_SESSION['user_id']);
        $q->bindParam(":s", $slot['id']);
        $q->bindParam(":d", $old['drink']);
        $q->bindParam(":p", $payment);
        $q->bindParam(":r", $receipt);
        $q->execute();

        $bookingId = $dbh->lastInsertId();
        setFlash("Booked! Here is your ticket. We'll confirm your seat soon.");
        header("location: ticket.php?id=" . $bookingId);
        exit;
    }
}

$pageTitle = "Book a seat - Little Studio";
require "includes/header.php";
?>

<h1>Book a seat</h1>
<p><a href="workshop.php?id=<?= e($slot['workshop_id']) ?>">&larr; Back to the workshop</a></p>

<div class="summary">
    <h3><?= e($slot['title']) ?></h3>
    <p>
        <?= e($slot['venue']) ?>, <?= e($slot['city']) ?><br>
        <?= e(date('l d M Y', strtotime($slot['slot_date']))) ?>,
        <?= e(date('g:i A', strtotime($slot['start_time']))) ?> – <?= e(date('g:i A', strtotime($slot['end_time']))) ?><br>
        <span class="price"><?= e(price($slot['price'])) ?></span> · <?= e($left) ?> of <?= e($slot['seats']) ?> seats left
    </p>
</div>

<?php if ($left <= 0) { ?>
    <p class="sold-out">Sold out. Please choose another time.</p>
<?php } else { ?>

<form class="form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Your drink (included in the ticket)
        <select name="drink">
            <option value="">Choose a drink</option>
            <?php foreach ($drinks as $d) { ?>
                <option value="<?= e($d['id']) ?>" <?= $old['drink'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php } ?>
        </select>
        <span class="error"><?= e($errors['drink'] ?? '') ?></span>
    </label>

    <p><strong>How will you pay?</strong></p>
    <label class="check">
        <input type="radio" name="payment" value="cash" <?= $old['payment'] === 'cash' ? 'checked' : '' ?>>
        Pay at the café on the day
    </label>
    <label class="check">
        <input type="radio" name="payment" value="transfer" <?= $old['payment'] === 'transfer' ? 'checked' : '' ?>>
        FIB / FastPay transfer to 0750 000 0000 (sample number)
    </label>

    <label>Transfer screenshot (only for FIB / FastPay, JPG or PNG)
        <input type="file" name="receipt">
        <span class="error"><?= e($errors['receipt'] ?? '') ?></span>
    </label>

    <p class="muted">One booking is one seat. To bring a friend, book a second seat.</p>

    <input class="btn" type="submit" name="book" value="Book my seat">
</form>

<?php } ?>

<?php require "includes/footer.php"; ?>
