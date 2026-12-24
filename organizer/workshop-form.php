<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('organizer');

$errors = [];
$old = ['id' => '', 'title' => '', 'category_id' => '', 'venue_id' => '', 'description' => '',
        'included' => '', 'price' => '', 'season' => '', 'image' => ''];

// edit mode (owner check)
if (isset($_GET['id'])) {
    $q = $dbh->prepare("SELECT * FROM workshops WHERE id = :id AND organizer_id = :o");
    $q->bindParam(":id", $_GET['id']);
    $q->bindParam(":o", $_SESSION['user_id']);
    $q->execute();
    $old = $q->fetch();

    if (!$old) {
        die("Workshop not found.");
    }
}

$q = $dbh->prepare("SELECT * FROM categories ORDER BY name");
$q->execute();
$categories = $q->fetchAll();

$q = $dbh->prepare("SELECT * FROM venues ORDER BY city, name");
$q->execute();
$venues = $q->fetchAll();

if (isset($_POST['save'])) {
    checkCsrf();

    $old['title'] = trim($_POST['title']);
    $old['category_id'] = $_POST['category_id'];
    $old['venue_id'] = $_POST['venue_id'];
    $old['description'] = trim($_POST['description']);
    $old['included'] = trim($_POST['included']);
    $old['price'] = trim($_POST['price']);
    $old['season'] = $_POST['season'];

    if (strlen($old['title']) < 3 || strlen($old['title']) > 150) {
        $errors['title'] = "Title must be 3 to 150 characters.";
    }

    $q = $dbh->prepare("SELECT id FROM categories WHERE id = :id");
    $q->bindParam(":id", $old['category_id']);
    $q->execute();
    if (!$q->fetch()) {
        $errors['category_id'] = "Choose a category from the list.";
    }

    $q = $dbh->prepare("SELECT id FROM venues WHERE id = :id");
    $q->bindParam(":id", $old['venue_id']);
    $q->execute();
    if (!$q->fetch()) {
        $errors['venue_id'] = "Choose a café from the list.";
    }

    if (strlen($old['description']) < 20) {
        $errors['description'] = "Description must be at least 20 characters.";
    }
    if (strlen($old['included']) < 3 || strlen($old['included']) > 255) {
        $errors['included'] = "Write what is included, e.g. Clay, tools, one drink.";
    }
    if (!ctype_digit($old['price']) || $old['price'] < 1000) {
        $errors['price'] = "Price must be a whole number in IQD, at least 1000.";
    }
    if ($old['season'] !== '' && !in_array($old['season'], SEASONS)) {
        $errors['season'] = "Choose a season from the list.";
    }

    // photo is optional
    if (($_FILES['image']['error'] ?? 4) !== 4) {
        $image = saveImage($_FILES['image'], "../uploads/workshops/");
        if ($image === null) {
            $errors['image'] = "Photo must be a JPG or PNG under 2 MB.";
        } else {
            $old['image'] = $image;
        }
    }

    if (empty($errors)) {
        $season = $old['season'] === '' ? null : $old['season'];

        if (isset($_GET['id'])) {
            $q = $dbh->prepare("UPDATE workshops SET title = :t, category_id = :c, venue_id = :v, description = :d,
                                included = :i, price = :p, season = :s, image = :img
                                WHERE id = :id AND organizer_id = :o");
            $q->bindParam(":id", $_GET['id']);
        } else {
            $q = $dbh->prepare("INSERT INTO workshops (organizer_id, title, category_id, venue_id, description, included, price, season, image)
                                VALUES (:o, :t, :c, :v, :d, :i, :p, :s, :img)");
        }
        $q->bindParam(":o", $_SESSION['user_id']);
        $q->bindParam(":t", $old['title']);
        $q->bindParam(":c", $old['category_id']);
        $q->bindParam(":v", $old['venue_id']);
        $q->bindParam(":d", $old['description']);
        $q->bindParam(":i", $old['included']);
        $q->bindParam(":p", $old['price']);
        $q->bindParam(":s", $season);
        $q->bindParam(":img", $old['image']);
        $q->execute();

        if (isset($_GET['id'])) {
            setFlash("Workshop saved.");
            header("location: index.php");
        } else {
            setFlash("Workshop added. Now add its time slots.");
            header("location: slots.php?workshop=" . $dbh->lastInsertId());
        }
        exit;
    }
}

$pageTitle = "Workshop - Little Studio";
require "../includes/header.php";
?>

<h1><?= isset($_GET['id']) ? "Edit workshop" : "Add a workshop" ?></h1>
<p><a href="index.php">&larr; Organizer dashboard</a></p>

<form class="form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Title
        <input type="text" name="title" value="<?= e($old['title']) ?>" placeholder="Clay Mug Making" required>
        <span class="error"><?= e($errors['title'] ?? '') ?></span>
    </label>

    <label>Category
        <select name="category_id">
            <option value="">Choose a category</option>
            <?php foreach ($categories as $c) { ?>
                <option value="<?= e($c['id']) ?>" <?= $old['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php } ?>
        </select>
        <span class="error"><?= e($errors['category_id'] ?? '') ?></span>
    </label>

    <label>Café
        <select name="venue_id">
            <option value="">Choose a café</option>
            <?php foreach ($venues as $v) { ?>
                <option value="<?= e($v['id']) ?>" <?= $old['venue_id'] == $v['id'] ? 'selected' : '' ?>>
                    <?= e($v['name']) ?> (<?= e($v['city']) ?>)
                </option>
            <?php } ?>
        </select>
        <small>Each time slot needs an approved café request for that day.</small>
        <span class="error"><?= e($errors['venue_id'] ?? '') ?></span>
    </label>

    <label>Description
        <textarea name="description" rows="5"><?= e($old['description']) ?></textarea>
        <span class="error"><?= e($errors['description'] ?? '') ?></span>
    </label>

    <label>What's included
        <input type="text" name="included" value="<?= e($old['included']) ?>" placeholder="Clay, tools, apron, one drink" required>
        <span class="error"><?= e($errors['included'] ?? '') ?></span>
    </label>

    <label>Price (IQD)
        <input type="number" name="price" min="1000" step="500" value="<?= e($old['price']) ?>" placeholder="15000" required>
        <span class="error"><?= e($errors['price'] ?? '') ?></span>
    </label>

    <label>Season (optional)
        <select name="season">
            <option value="">No season</option>
            <?php foreach (SEASONS as $s) { ?>
                <option <?= $old['season'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php } ?>
        </select>
        <span class="error"><?= e($errors['season'] ?? '') ?></span>
    </label>

    <label>Photo (JPG or PNG, max 2 MB)
        <?php if ($old['image']) { ?>
            <img class="thumb" src="<?= e(photo($old['image'], 'workshops')) ?>" alt="">
        <?php } ?>
        <input type="file" name="image">
        <span class="error"><?= e($errors['image'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="save" value="Save workshop">
</form>

<?php require "../includes/footer.php"; ?>
