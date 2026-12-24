<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('admin');

$q = $dbh->prepare("SELECT COUNT(*) FROM users");
$q->execute();
$users = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM venues");
$q->execute();
$venues = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM categories");
$q->execute();
$categories = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM drinks");
$q->execute();
$drinks = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM users WHERE wants_host = 1");
$q->execute();
$creatorRequests = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM venue_requests WHERE status = 'pending'");
$q->execute();
$cafeRequests = $q->fetchColumn();

// bookings made in the last 7 days (cancelled ones don't count)
$q = $dbh->prepare("SELECT COUNT(*) FROM bookings
                    WHERE created_at >= NOW() - INTERVAL 7 DAY AND status != 'cancelled'");
$q->execute();
$bookingsWeek = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
$q->execute();
$pendingPayments = $q->fetchColumn();

$q = $dbh->prepare("SELECT COUNT(*) FROM workshops");
$q->execute();
$workshops = $q->fetchColumn();

// the workshop with the most bookings
$q = $dbh->prepare("SELECT workshops.id, workshops.title, venues.name AS venue, COUNT(bookings.id) AS total
                    FROM bookings
                    JOIN time_slots ON time_slots.id = bookings.slot_id
                    JOIN workshops ON workshops.id = time_slots.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE bookings.status != 'cancelled'
                    GROUP BY workshops.id
                    ORDER BY total DESC
                    LIMIT 1");
$q->execute();
$top = $q->fetch();

// bookings per city
$q = $dbh->prepare("SELECT venues.city, COUNT(bookings.id) AS total
                    FROM bookings
                    JOIN time_slots ON time_slots.id = bookings.slot_id
                    JOIN workshops ON workshops.id = time_slots.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE bookings.status != 'cancelled'
                    GROUP BY venues.city");
$q->execute();
$cities = ['Sulaimani' => 0, 'Erbil' => 0];
foreach ($q->fetchAll() as $r) {
    $cities[$r['city']] = $r['total'];
}

$pageTitle = "Admin - Little Studio";
require "../includes/header.php";
?>

<h1>Admin panel</h1>

<h2>Waiting for you</h2>
<div class="stats">
    <a class="stat stat-alert" href="users.php"><strong><?= e($creatorRequests) ?></strong> Creator requests</a>
    <a class="stat stat-alert" href="requests.php"><strong><?= e($cafeRequests) ?></strong> Café table requests</a>
</div>

<h2>Bookings</h2>
<div class="stats">
    <div class="stat"><strong><?= e($bookingsWeek) ?></strong> Bookings this week</div>
    <div class="stat"><strong><?= e($pendingPayments) ?></strong> Payments not confirmed yet</div>
    <div class="stat"><strong><?= e($cities['Sulaimani']) ?></strong> Bookings in Sulaimani</div>
    <div class="stat"><strong><?= e($cities['Erbil']) ?></strong> Bookings in Erbil</div>
</div>

<?php if ($top) { ?>
    <p class="summary">
        <strong>Top workshop:</strong>
        <a href="../workshop.php?id=<?= e($top['id']) ?>"><?= e($top['title']) ?></a>
        at <?= e($top['venue']) ?>, with <?= e($top['total']) ?> bookings
    </p>
<?php } ?>

<h2>Numbers</h2>
<div class="stats">
    <div class="stat"><strong><?= e($workshops) ?></strong> Workshops</div>
    <div class="stat"><strong><?= e($users) ?></strong> Users</div>
    <div class="stat"><strong><?= e($venues) ?></strong> Venues</div>
    <div class="stat"><strong><?= e($categories) ?></strong> Categories</div>
    <div class="stat"><strong><?= e($drinks) ?></strong> Drinks</div>
</div>

<h2>Manage</h2>
<p>
    <a class="btn" href="users.php">Users and roles</a>
    <a class="btn" href="venues.php">Venues and drinks</a>
    <a class="btn" href="categories.php">Categories</a>
    <a class="btn" href="requests.php">Café requests</a>
</p>

<?php require "../includes/footer.php"; ?>
