<?php
require "includes/dbcon.php";
require "includes/functions.php";
require "includes/auth.php";
requireLogin();

// cancel (up to 24 hours before)
if (isset($_POST['cancel'])) {
    checkCsrf();

    // owner check
    $q = $dbh->prepare("SELECT bookings.*, time_slots.slot_date, time_slots.start_time
                        FROM bookings JOIN time_slots ON time_slots.id = bookings.slot_id
                        WHERE bookings.id = :id AND bookings.user_id = :u AND bookings.status != 'cancelled'");
    $q->bindParam(":id", $_POST['id']);
    $q->bindParam(":u", $_SESSION['user_id']);
    $q->execute();
    $booking = $q->fetch();

    if (!$booking) {
        setFlash("Booking not found.");
    } elseif (strtotime($booking['slot_date'] . ' ' . $booking['start_time']) - time() < 24 * 60 * 60) {
        setFlash("Sorry, you can only cancel up to 24 hours before the workshop.");
    } else {
        $q = $dbh->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = :id");
        $q->bindParam(":id", $booking['id']);
        $q->execute();
        setFlash("Booking cancelled. Your seat is free for someone else.");
    }
    header("location: my-bookings.php");
    exit;
}

// add a review
if (isset($_POST['review'])) {
    checkCsrf();

    $rating = $_POST['rating'] ?? '';
    $comment = trim($_POST['comment']);

    $q = $dbh->prepare("SELECT COUNT(*) FROM bookings
                        JOIN time_slots ON time_slots.id = bookings.slot_id
                        WHERE bookings.user_id = :u AND time_slots.workshop_id = :w
                        AND bookings.status = 'confirmed' AND time_slots.slot_date < CURDATE()");
    $q->bindParam(":u", $_SESSION['user_id']);
    $q->bindParam(":w", $_POST['workshop_id']);
    $q->execute();
    $attended = $q->fetchColumn();

    $q = $dbh->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = :u AND workshop_id = :w");
    $q->bindParam(":u", $_SESSION['user_id']);
    $q->bindParam(":w", $_POST['workshop_id']);
    $q->execute();
    $reviewed = $q->fetchColumn();

    if (!in_array($rating, ['1', '2', '3', '4', '5'])) {
        setFlash("Choose a rating from 1 to 5.");
    } elseif (strlen($comment) > 500) {
        setFlash("Your comment can be 500 characters at most.");
    } elseif ($attended == 0) {
        setFlash("You can review a workshop after you went to it.");
    } elseif ($reviewed > 0) {
        setFlash("You already reviewed this workshop.");
    } else {
        $q = $dbh->prepare("INSERT INTO reviews (user_id, workshop_id, rating, comment) VALUES (:u, :w, :r, :c)");
        $q->bindParam(":u", $_SESSION['user_id']);
        $q->bindParam(":w", $_POST['workshop_id']);
        $q->bindParam(":r", $rating);
        $q->bindParam(":c", $comment);
        $q->execute();
        setFlash("Thank you for your review!");
    }
    header("location: my-bookings.php");
    exit;
}

$q = $dbh->prepare("SELECT bookings.*, time_slots.slot_date, time_slots.start_time, time_slots.end_time,
                           workshops.id AS workshop_id, workshops.title, venues.name AS venue, drinks.name AS drink,
                           (SELECT COUNT(*) FROM reviews
                            WHERE reviews.user_id = bookings.user_id AND reviews.workshop_id = workshops.id) AS reviewed
                    FROM bookings
                    JOIN time_slots ON time_slots.id = bookings.slot_id
                    JOIN workshops ON workshops.id = time_slots.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN drinks ON drinks.id = bookings.drink_id
                    WHERE bookings.user_id = :u
                    ORDER BY time_slots.slot_date DESC");
$q->bindParam(":u", $_SESSION['user_id']);
$q->execute();
$rows = $q->fetchAll();

$today = date('Y-m-d');

$pageTitle = "My bookings - Little Studio";
require "includes/header.php";
?>

<h1>My bookings</h1>

<?php if (empty($rows)) { ?>
    <p>You haven't booked anything yet. <a href="workshops.php">Find a workshop</a></p>
<?php } else { ?>
<table>
    <tr>
        <th>Workshop</th>
        <th>Date and time</th>
        <th>Drink</th>
        <th>Payment</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <?php
        $isPast = $r['slot_date'] < $today;
        $canCancel = $r['status'] !== 'cancelled'
                     && strtotime($r['slot_date'] . ' ' . $r['start_time']) - time() >= 24 * 60 * 60;
    ?>
    <tr>
        <td><a href="workshop.php?id=<?= e($r['workshop_id']) ?>"><?= e($r['title']) ?></a><br><small><?= e($r['venue']) ?></small></td>
        <td>
            <?= e(date('D d M Y', strtotime($r['slot_date']))) ?><br>
            <small><?= e(date('g:i A', strtotime($r['start_time']))) ?> – <?= e(date('g:i A', strtotime($r['end_time']))) ?></small>
        </td>
        <td><?= e($r['drink']) ?></td>
        <td><?= $r['payment'] === 'transfer' ? 'FIB / FastPay' : 'At the café' ?></td>
        <td>
            <span class="status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            <?php if ($r['piece_ready']) { ?>
                <br><span class="tag">Your piece is ready to pick up</span>
            <?php } ?>
        </td>
        <td>
            <?php if ($r['status'] !== 'cancelled') { ?>
                <a class="btn btn-small" href="ticket.php?id=<?= e($r['id']) ?>">Ticket</a>
            <?php } ?>
            <?php if ($canCancel) { ?>
                <form method="post" onsubmit="return confirm('Cancel this booking?')">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                    <input class="btn btn-small" type="submit" name="cancel" value="Cancel">
                </form>
            <?php } elseif ($isPast && $r['status'] === 'confirmed' && !$r['reviewed']) { ?>
                <form class="review-form" method="post">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="workshop_id" value="<?= e($r['workshop_id']) ?>">
                    <select name="rating">
                        <option value="5">5 - Loved it</option>
                        <option value="4">4 - Very good</option>
                        <option value="3">3 - Good</option>
                        <option value="2">2 - Not great</option>
                        <option value="1">1 - Bad</option>
                    </select>
                    <textarea name="comment" rows="2" placeholder="How was it? (optional)"></textarea>
                    <input class="btn btn-small btn-second" type="submit" name="review" value="Send review">
                </form>            <?php } elseif ($r['reviewed'] && $isPast) { ?>
                <small>Reviewed</small>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
<p class="muted">You can cancel up to 24 hours before a workshop starts.</p>
<?php } ?>

<?php require "includes/footer.php"; ?>
