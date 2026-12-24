<?php
require "includes/dbcon.php";
require "includes/functions.php";
require "includes/auth.php";
requireLogin();

// owner check
$bookingId = $_GET['id'] ?? '';
$q = $dbh->prepare("SELECT bookings.*, time_slots.slot_date, time_slots.start_time, time_slots.end_time,
                           workshops.title, workshops.price, workshops.included,
                           venues.name AS venue, venues.city, venues.area,
                           drinks.name AS drink, users.name AS guest
                    FROM bookings
                    JOIN time_slots ON time_slots.id = bookings.slot_id
                    JOIN workshops ON workshops.id = time_slots.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN drinks ON drinks.id = bookings.drink_id
                    JOIN users ON users.id = bookings.user_id
                    WHERE bookings.id = :id AND bookings.user_id = :u");
$q->bindParam(":id", $bookingId);
$q->bindParam(":u", $_SESSION['user_id']);
$q->execute();
$t = $q->fetch();

if (!$t) {
    die("Ticket not found.");
}

// e.g. LS-00009
$code = "LS-" . str_pad($t['id'], 5, "0", STR_PAD_LEFT);

$pageTitle = "Ticket " . $code . " - Little Studio";
require "includes/header.php";
?>

<p class="no-print"><a href="my-bookings.php">&larr; My bookings</a></p>

<h1 class="no-print">Your ticket</h1>

<?php if ($t['status'] === 'cancelled') { ?>
    <p class="error no-print">This booking was cancelled, so this ticket can't be used.</p>
<?php } ?>

<div class="ticket">
    <div class="ticket-main">
        <p class="ticket-brand">Little Studio</p>
        <h2><?= e($t['title']) ?></h2>

        <dl class="ticket-info">
            <div>
                <dt>Date</dt>
                <dd><?= e(date('l d M Y', strtotime($t['slot_date']))) ?></dd>
            </div>
            <div>
                <dt>Time</dt>
                <dd><?= e(date('g:i A', strtotime($t['start_time']))) ?> – <?= e(date('g:i A', strtotime($t['end_time']))) ?></dd>
            </div>
            <div>
                <dt>Café</dt>
                <dd><?= e($t['venue']) ?>, <?= e($t['area'] ? $t['area'] . ', ' : '') ?><?= e($t['city']) ?></dd>
            </div>
            <div>
                <dt>Your drink</dt>
                <dd><?= e($t['drink']) ?></dd>
            </div>
            <div>
                <dt>Included</dt>
                <dd><?= e($t['included']) ?></dd>
            </div>
            <div>
                <dt>Payment</dt>
                <dd><?= e(price($t['price'])) ?>, <?= $t['payment'] === 'transfer' ? 'paid by FIB / FastPay' : 'pay at the café' ?></dd>
            </div>
        </dl>
    </div>

    <div class="ticket-stub">
        <p>Guest</p>
        <strong><?= e($t['guest']) ?></strong>

        <p>Booking code</p>
        <strong class="ticket-code"><?= e($code) ?></strong>

        <p>Status</p>
        <span class="status-<?= e($t['status']) ?>"><?= e($t['status']) ?></span>
    </div>
</div>

<p class="muted">Show this ticket, or just the booking code, at the café.</p>

<button class="btn no-print" onclick="window.print()">Print ticket</button>

<?php require "includes/footer.php"; ?>
