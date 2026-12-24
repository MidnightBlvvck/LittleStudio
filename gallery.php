<?php
require "includes/dbcon.php";
require "includes/functions.php";

$city = $_GET['city'] ?? '';
if (!in_array($city, ['Sulaimani', 'Erbil'])) {
    $city = '';
}

$q = $dbh->prepare("SELECT photos.*, workshops.id AS workshop_id, workshops.title, workshops.season,
                           venues.name AS venue, venues.city
                    FROM photos
                    JOIN workshops ON workshops.id = photos.workshop_id
                    JOIN venues ON venues.id = workshops.venue_id
                    WHERE (:c1 = '' OR venues.city = :c2)
                    ORDER BY photos.created_at DESC");
$q->bindParam(":c1", $city);
$q->bindParam(":c2", $city);
$q->execute();
$photos = $q->fetchAll();

$pageTitle = "Gallery - Little Studio";
require "includes/header.php";
?>

<h1>From our workshops</h1>
<p>Real photos from workshops that already happened, so you can see what to expect.</p>

<p class="switch">
    <a class="<?= $city === '' ? 'active' : '' ?>" href="gallery.php">Both cities</a>
    <a class="<?= $city === 'Sulaimani' ? 'active' : '' ?>" href="gallery.php?city=Sulaimani">Sulaimani</a>
    <a class="<?= $city === 'Erbil' ? 'active' : '' ?>" href="gallery.php?city=Erbil">Erbil</a>
</p>

<?php if (empty($photos)) { ?>
    <p>No photos here yet. After each workshop, the organizer adds photos to this page.</p>
<?php } else { ?>
    <div class="gallery">
        <?php foreach ($photos as $p) { ?>
            <figure>
                <img src="<?= e(photo($p['image'], 'gallery')) ?>" alt="<?= e($p['caption'] ?: $p['title']) ?>">
                <figcaption>
                    <?php if ($p['caption']) { ?>
                        <?= e($p['caption']) ?><br>
                    <?php } ?>
                    <a href="workshop.php?id=<?= e($p['workshop_id']) ?>"><?= e($p['title']) ?></a>
                    <small>at <?= e($p['venue']) ?>, <?= e($p['city']) ?></small>
                </figcaption>
            </figure>
        <?php } ?>
    </div>
<?php } ?>

<?php require "includes/footer.php"; ?>
