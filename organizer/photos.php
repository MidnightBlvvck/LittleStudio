<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('organizer');

// owner check
$q = $dbh->prepare("SELECT * FROM workshops WHERE id = :id AND organizer_id = :o");
$workshopId = $_GET['workshop'] ?? '';
$q->bindParam(":id", $workshopId);
$q->bindParam(":o", $_SESSION['user_id']);
$q->execute();
$workshop = $q->fetch();

if (!$workshop) {
    die("Workshop not found.");
}

$errors = [];

// add a photo
if (isset($_POST['upload'])) {
    checkCsrf();
    $caption = trim($_POST['caption']);

    if (strlen($caption) > 150) {
        $errors['caption'] = "Caption can be 150 characters at most.";
    }

    $image = saveImage($_FILES['image'] ?? null, "../uploads/gallery/");
    if ($image === null) {
        $errors['image'] = "Choose a JPG or PNG photo under 2 MB.";
    }

    if (empty($errors)) {
        $q = $dbh->prepare("INSERT INTO photos (workshop_id, image, caption) VALUES (:w, :i, :c)");
        $q->bindParam(":w", $workshop['id']);
        $q->bindParam(":i", $image);
        $q->bindParam(":c", $caption);
        $q->execute();

        setFlash("Photo added to the gallery.");
        header("location: photos.php?workshop=" . $workshop['id']);
        exit;
    }
}

// delete a photo of this workshop
if (isset($_POST['delete'])) {
    checkCsrf();

    $q = $dbh->prepare("SELECT * FROM photos WHERE id = :id AND workshop_id = :w");
    $q->bindParam(":id", $_POST['id']);
    $q->bindParam(":w", $workshop['id']);
    $q->execute();
    $photo = $q->fetch();

    if ($photo) {
        $q = $dbh->prepare("DELETE FROM photos WHERE id = :id");
        $q->bindParam(":id", $photo['id']);
        $q->execute();
        // sample photos are links, not files
        if (!str_starts_with($photo['image'], 'http')) {
            unlink("../uploads/gallery/" . $photo['image']);
        }
        setFlash("Photo deleted.");
    }
    header("location: photos.php?workshop=" . $workshop['id']);
    exit;
}

$q = $dbh->prepare("SELECT * FROM photos WHERE workshop_id = :w ORDER BY created_at DESC");
$q->bindParam(":w", $workshop['id']);
$q->execute();
$photos = $q->fetchAll();

$pageTitle = "Photos - Little Studio";
require "../includes/header.php";
?>

<h1>Photos: <?= e($workshop['title']) ?></h1>
<p><a href="index.php">&larr; Organizer dashboard</a></p>

<p>Share photos from your workshop: the table, the finished pieces, people working.
They show in the gallery so new visitors can see what happens.</p>
<p class="muted">Ask people before you post photos where their faces can be seen.</p>

<form class="form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Photo (JPG or PNG, max 2 MB)
        <input type="file" name="image" required>
        <span class="error"><?= e($errors['image'] ?? '') ?></span>
    </label>

    <label>Caption (optional)
        <input type="text" name="caption" placeholder="Everyone's pumpkins at the end of the night">
        <span class="error"><?= e($errors['caption'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="upload" value="Add photo">
</form>

<h2>Photos of this workshop</h2>

<?php if (empty($photos)) { ?>
    <p>No photos yet.</p>
<?php } else { ?>
    <div class="gallery">
        <?php foreach ($photos as $p) { ?>
            <figure>
                <img src="<?= e(photo($p['image'], 'gallery')) ?>" alt="<?= e($p['caption']) ?>">
                <figcaption>
                    <?= e($p['caption']) ?>
                    <form method="post" onsubmit="return confirm('Delete this photo?')">
                        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                        <input class="btn btn-small" type="submit" name="delete" value="Delete">
                    </form>
                </figcaption>
            </figure>
        <?php } ?>
    </div>
<?php } ?>

<?php require "../includes/footer.php"; ?>
