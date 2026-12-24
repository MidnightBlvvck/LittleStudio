<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('organizer');

// delete, only if nobody booked it
if (isset($_POST['delete'])) {
    checkCsrf();

    $q = $dbh->prepare("SELECT COUNT(*) FROM bookings
                        JOIN time_slots ON time_slots.id = bookings.slot_id
                        WHERE time_slots.workshop_id = :w");
    $q->bindParam(":w", $_POST['id']);
    $q->execute();

    if ($q->fetchColumn() > 0) {
        setFlash("People booked this workshop, so it can't be deleted.");
    } else {
        $q = $dbh->prepare("DELETE FROM workshops WHERE id = :id AND organizer_id = :o");
        $q->bindParam(":id", $_POST['id']);
        $q->bindParam(":o", $_SESSION['user_id']);
        $q->execute();
        setFlash("Workshop deleted.");
    }
    header("location: index.php");
    exit;
}

$q = $dbh->prepare("SELECT workshops.*, venues.name AS venue, venues.city,
                           (SELECT COUNT(*) FROM time_slots
                            WHERE time_slots.workshop_id = workshops.id AND slot_date >= CURDATE()) AS upcoming
                    FROM workshops
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE workshops.organizer_id = :o
                    ORDER BY workshops.created_at DESC");
$q->bindParam(":o", $_SESSION['user_id']);
$q->execute();
$workshops = $q->fetchAll();

$q = $dbh->prepare("SELECT status, COUNT(*) AS total FROM venue_requests WHERE organizer_id = :o GROUP BY status");
$q->bindParam(":o", $_SESSION['user_id']);
$q->execute();
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($q->fetchAll() as $r) {
    $counts[$r['status']] = $r['total'];
}

$pageTitle = "Organizer - Little Studio";
require "../includes/header.php";
?>

<h1>Organizer dashboard</h1>

<h2>My workshops</h2>
<p><a class="btn" href="workshop-form.php">Add a workshop</a></p>

<?php if (empty($workshops)) { ?>
    <p>You don't have any workshops yet. Book a café first, then add your workshop.</p>
<?php } else { ?>
<table>
    <tr>
        <th>Workshop</th>
        <th>Café</th>
        <th>Price</th>
        <th>Upcoming slots</th>
        <th></th>
    </tr>
    <?php foreach ($workshops as $w) { ?>
    <tr>
        <td><a href="../workshop.php?id=<?= e($w['id']) ?>"><?= e($w['title']) ?></a></td>
        <td><?= e($w['venue']) ?> (<?= e($w['city']) ?>)</td>
        <td><?= e(price($w['price'])) ?></td>
        <td><?= e($w['upcoming']) ?></td>
        <td>
            <a class="btn btn-small btn-second" href="slots.php?workshop=<?= e($w['id']) ?>">Time slots</a>
            <a class="btn btn-small btn-second" href="photos.php?workshop=<?= e($w['id']) ?>">Photos</a>
            <a class="btn btn-small" href="workshop-form.php?id=<?= e($w['id']) ?>">Edit</a>
            <form method="post" onsubmit="return confirm('Delete this workshop and its time slots?')">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= e($w['id']) ?>">
                <input class="btn btn-small" type="submit" name="delete" value="Delete">
            </form>
        </td>
    </tr>
    <?php } ?>
</table>
<?php } ?>

<h2>Café requests</h2>
<div class="stats">
    <div class="stat"><strong><?= e($counts['pending']) ?></strong> Waiting</div>
    <div class="stat"><strong><?= e($counts['approved']) ?></strong> Approved</div>
    <div class="stat"><strong><?= e($counts['rejected']) ?></strong> Rejected</div>
</div>
<p><a class="btn" href="requests.php">Book a café</a></p>

<?php require "../includes/footer.php"; ?>
