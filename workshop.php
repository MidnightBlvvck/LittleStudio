<?php
require "includes/dbcon.php";
require "includes/functions.php";

$q = $dbh->prepare("SELECT workshops.*, venues.name AS venue, venues.city, venues.area, venues.map_link,
                           categories.name AS category, users.name AS organizer
                    FROM workshops
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN categories ON categories.id = workshops.category_id
                    JOIN users ON users.id = workshops.organizer_id
                    WHERE workshops.id = :id");
$workshopId = $_GET['id'] ?? '';
$q->bindParam(":id", $workshopId);
$q->execute();
$w = $q->fetch();

if (!$w) {
    die("Workshop not found.");
}

// upcoming slots
$q = $dbh->prepare("SELECT * FROM time_slots
                    WHERE workshop_id = :w AND slot_date >= CURDATE()
                    ORDER BY slot_date, start_time");
$q->bindParam(":w", $w['id']);
$q->execute();
$slots = $q->fetchAll();

$q = $dbh->prepare("SELECT * FROM photos WHERE workshop_id = :w ORDER BY created_at DESC");
$q->bindParam(":w", $w['id']);
$q->execute();
$photos = $q->fetchAll();

// reviews
$q = $dbh->prepare("SELECT reviews.*, users.name FROM reviews
                    JOIN users ON users.id = reviews.user_id
                    WHERE reviews.workshop_id = :w
                    ORDER BY reviews.created_at DESC");
$q->bindParam(":w", $w['id']);
$q->execute();
$reviews = $q->fetchAll();

$average = 0;
if (count($reviews) > 0) {
    $total = 0;
    foreach ($reviews as $r) {
        $total = $total + $r['rating'];
    }
    $average = round($total / count($reviews), 1);
}

$pageTitle = $w['title'] . " - Little Studio";
require "includes/header.php";
?>

<div class="workshop">
    <div>
        <?php if ($w['image']) { ?>
            <img class="workshop-photo" src="<?= e(photo($w['image'], 'workshops')) ?>" alt="<?= e($w['title']) ?>">
        <?php } else { ?>
            <div class="no-photo workshop-photo"><?= e($w['category']) ?></div>
        <?php } ?>
    </div>

    <div>
        <p>
            <span class="tag"><?= e($w['category']) ?></span>
            <?php if ($w['season']) { ?>
                <span class="tag tag-season"><?= e($w['season']) ?></span>
            <?php } ?>
        </p>
        <h1><?= e($w['title']) ?></h1>
        <p class="price big-price"><?= e(price($w['price'])) ?> per seat</p>

        <p><?= nl2br(e($w['description'])) ?></p>

        <h3>What's included</h3>
        <p><?= e($w['included']) ?></p>

        <h3>Where</h3>
        <p>
            <?= e($w['venue']) ?>, <?= e($w['area'] ? $w['area'] . ', ' : '') ?><?= e($w['city']) ?>
            <?php if ($w['map_link']) { ?>
                <br><a href="<?= e($w['map_link']) ?>" target="_blank">Open in Google Maps</a>
            <?php } ?>
        </p>
        <p class="muted">Hosted by <?= e($w['organizer']) ?></p>
    </div>
</div>

<h2>Choose a time</h2>

<?php if (empty($slots)) { ?>
    <p>There are no dates coming up for this workshop. Check again soon.</p>
<?php } else { ?>
    <div class="slots">
        <?php foreach ($slots as $slot) { ?>
            <?php $left = seatsLeft($dbh, $slot); ?>
            <div class="slot">
                <div>
                    <strong><?= e(date('l d M Y', strtotime($slot['slot_date']))) ?></strong><br>
                    <?= e(date('g:i A', strtotime($slot['start_time']))) ?> – <?= e(date('g:i A', strtotime($slot['end_time']))) ?>
                </div>
                <div>
                    <?php if ($left > 0) { ?>
                        <span class="seats <?= $left <= 3 ? 'tag badge-few' : '' ?>"><?= e($left) ?> of <?= e($slot['seats']) ?> seats left</span>
                        <a class="btn" href="book.php?slot=<?= e($slot['id']) ?>">Book a seat</a>
                    <?php } else { ?>
                        <span class="sold-out">Sold out</span>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </div>
<?php } ?>

<?php if (!empty($photos)) { ?>
    <h2>Photos from past sessions</h2>
    <div class="gallery">
        <?php foreach ($photos as $p) { ?>
            <figure>
                <img src="<?= e(photo($p['image'], 'gallery')) ?>" alt="<?= e($p['caption'] ?: $w['title']) ?>">
                <?php if ($p['caption']) { ?>
                    <figcaption><?= e($p['caption']) ?></figcaption>
                <?php } ?>
            </figure>
        <?php } ?>
    </div>
<?php } ?>

<h2>Reviews</h2>

<?php if (empty($reviews)) { ?>
    <p>No reviews yet. People who went to this workshop can review it from My bookings.</p>
<?php } else { ?>
    <p class="big-price"><?= e($average) ?> out of 5 <span class="muted">(<?= count($reviews) ?> reviews)</span></p>
    <?php foreach ($reviews as $r) { ?>
        <div class="review">
            <p>
                <span class="stars"><?= e(str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating'])) ?></span>
                <strong><?= e($r['name']) ?></strong>
                <small><?= e(date('d M Y', strtotime($r['created_at']))) ?></small>
            </p>
            <?php if ($r['comment']) { ?>
                <p><?= nl2br(e($r['comment'])) ?></p>
            <?php } ?>
        </div>
    <?php } ?>
<?php } ?>

<?php require "includes/footer.php"; ?>
