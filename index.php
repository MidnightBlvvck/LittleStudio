<?php
require "includes/dbcon.php";
require "includes/functions.php";

$city = $_GET['city'] ?? '';
if (!in_array($city, ['Sulaimani', 'Erbil'])) {
    $city = '';
}
$season = currentSeason();

// this season's workshops
$q = $dbh->prepare("SELECT workshops.*, venues.name AS venue, venues.city, categories.name AS category,
                           MIN(time_slots.slot_date) AS next_date
                    FROM workshops
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN categories ON categories.id = workshops.category_id
                    JOIN time_slots ON time_slots.workshop_id = workshops.id
                    WHERE time_slots.slot_date >= CURDATE() AND workshops.season = :season
                    AND (:c1 = '' OR venues.city = :c2)
                    GROUP BY workshops.id
                    ORDER BY next_date
                    LIMIT 3");
$q->bindParam(":season", $season);
$q->bindParam(":c1", $city);
$q->bindParam(":c2", $city);
$q->execute();
$seasonal = $q->fetchAll();

// the next upcoming workshops
$q = $dbh->prepare("SELECT workshops.*, venues.name AS venue, venues.city, categories.name AS category,
                           MIN(time_slots.slot_date) AS next_date
                    FROM workshops
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN categories ON categories.id = workshops.category_id
                    JOIN time_slots ON time_slots.workshop_id = workshops.id
                    WHERE time_slots.slot_date >= CURDATE()
                    AND (:c1 = '' OR venues.city = :c2)
                    GROUP BY workshops.id
                    ORDER BY next_date
                    LIMIT 9");
$q->bindParam(":c1", $city);
$q->bindParam(":c2", $city);
$q->execute();
$upcoming = $q->fetchAll();

// latest photos
$q = $dbh->prepare("SELECT photos.*, workshops.id AS workshop_id, workshops.title
                    FROM photos
                    JOIN workshops ON workshops.id = photos.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE (:c1 = '' OR venues.city = :c2)
                    ORDER BY photos.created_at DESC
                    LIMIT 6");
$q->bindParam(":c1", $city);
$q->bindParam(":c2", $city);
$q->execute();
$photos = $q->fetchAll();

$heroPhoto = "https://images.unsplash.com/photo-1764507768733-667e135d8cb9?w=900&q=80&auto=format&fit=crop";
if (file_exists("assets/img/intro.jpg")) {
    $heroPhoto = "assets/img/intro.jpg";
}

// categories for the menu
$q = $dbh->prepare("SELECT categories.id, categories.name,
                           COUNT(DISTINCT workshops.id) AS total, MIN(workshops.price) AS from_price
                    FROM categories
                    JOIN workshops ON workshops.category_id = categories.id
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN time_slots ON time_slots.workshop_id = workshops.id
                    WHERE time_slots.slot_date >= CURDATE()
                    AND (:c1 = '' OR venues.city = :c2)
                    GROUP BY categories.id
                    ORDER BY categories.name");
$q->bindParam(":c1", $city);
$q->bindParam(":c2", $city);
$q->execute();
$menu = $q->fetchAll();

$pageTitle = "Little Studio - Workshops in Sulaimani and Erbil";
require "includes/header.php";
?>

<section class="hero">
    <div>
        <h1>Make something with your hands this week.</h1>
        <p class="hero-text">Clay, painting, cookie decorating and more, in cafés around Sulaimani and Erbil. Every seat comes with a drink.</p>
        <p class="switch">
            <a class="<?= $city === '' ? 'active' : '' ?>" href="index.php">Both cities</a>
            <a class="<?= $city === 'Sulaimani' ? 'active' : '' ?>" href="index.php?city=Sulaimani">Sulaimani</a>
            <a class="<?= $city === 'Erbil' ? 'active' : '' ?>" href="index.php?city=Erbil">Erbil</a>
        </p>
        <a class="btn" href="workshops.php?city=<?= e($city) ?>">Find a workshop</a>
        <a class="btn btn-second" href="gallery.php">See past workshops</a>
    </div>

    <div class="arch">
        <img src="<?= e($heroPhoto) ?>" alt="A woman shaping clay on a pottery wheel">
    </div>
</section>

<?php if (!empty($seasonal)) { ?>
    <h2>This season: <?= e($season) ?></h2>
    <div class="grid season-grid">
        <?php foreach ($seasonal as $w) { include "includes/workshop-card.php"; } ?>
    </div>
<?php } ?>

<?php if (!empty($menu)) { ?>
    <section class="menu-board">
        <h2>The workshop menu</h2>
        <?php foreach ($menu as $m) { ?>
            <a class="menu-item" href="workshops.php?city=<?= e($city) ?>&category=<?= e($m['id']) ?>">
                <span><?= e($m['name']) ?> <small>(<?= e($m['total']) ?>)</small></span>
                <span class="dots"></span>
                <span class="from">from <?= e(price($m['from_price'])) ?></span>
            </a>
        <?php } ?>
        <p class="menu-note">Every price includes one drink from the café.</p>
    </section>
<?php } ?>

<h2>Upcoming workshops</h2>
<?php if (empty($upcoming)) { ?>
    <p>No workshops coming up here yet. Try the other city.</p>
<?php } else { ?>
    <div class="grid">
        <?php foreach ($upcoming as $w) { include "includes/workshop-card.php"; } ?>
    </div>
    <p class="more"><a class="btn" href="workshops.php?city=<?= e($city) ?>">See all workshops</a></p>
<?php } ?>

<?php if (!empty($photos)) { ?>
    <h2>From our past workshops</h2>
    <div class="gallery">
        <?php foreach ($photos as $p) { ?>
            <figure>
                <a href="workshop.php?id=<?= e($p['workshop_id']) ?>">
                    <img src="<?= e(photo($p['image'], 'gallery')) ?>" alt="<?= e($p['caption'] ?: $p['title']) ?>">
                </a>
                <figcaption><?= e($p['caption'] ?: $p['title']) ?></figcaption>
            </figure>
        <?php } ?>
    </div>
    <p class="more"><a class="btn btn-second" href="gallery.php">See all photos</a></p>
<?php } ?>

<h2>How it works</h2>
<ol class="steps">
    <li><h3>Choose a workshop</h3><p>Filter by city, category and date.</p></li>
    <li><h3>Pick a time and a drink</h3><p>Every ticket comes with a drink from the café.</p></li>
    <li><h3>Show up and make it</h3><p>Pay at the café or send an FIB / FastPay transfer.</p></li>
</ol>

<?php require "includes/footer.php"; ?>
