<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('admin');

$cities = ['Sulaimani', 'Erbil'];
$errors = [];
$edit = null;

if (isset($_GET['edit'])) {
    $q = $dbh->prepare("SELECT * FROM venues WHERE id = :id");
    $q->bindParam(":id", $_GET['edit']);
    $q->execute();
    $edit = $q->fetch();
}

// add or update
if (isset($_POST['save'])) {
    checkCsrf();

    $name = trim($_POST['name']);
    $city = $_POST['city'];
    $area = trim($_POST['area']);
    $map = trim($_POST['map_link']);
    $photo = $_POST['old_photo'];

    if (strlen($name) < 2) {
        $errors['name'] = "Name must be at least 2 characters.";
    }
    if (!in_array($city, $cities)) {
        $errors['city'] = "Choose a city from the list.";
    }
    if ($map !== '' && !filter_var($map, FILTER_VALIDATE_URL)) {
        $errors['map_link'] = "Map link must be a full link, like https://maps.google.com/...";
    }

    // photo is optional
    if (($_FILES['photo']['error'] ?? 4) !== 4) {
        $photo = saveImage($_FILES['photo'], "../uploads/venues/");
        if ($photo === null) {
            $errors['photo'] = "Photo must be a JPG or PNG under 2 MB.";
        }
    }

    if (empty($errors)) {
        if (!empty($_POST['id'])) {
            $q = $dbh->prepare("UPDATE venues SET name = :n, city = :c, area = :a, map_link = :m, photo = :p WHERE id = :id");
            $q->bindParam(":id", $_POST['id']);
        } else {
            $q = $dbh->prepare("INSERT INTO venues (name, city, area, map_link, photo) VALUES (:n, :c, :a, :m, :p)");
        }
        $q->bindParam(":n", $name);
        $q->bindParam(":c", $city);
        $q->bindParam(":a", $area);
        $q->bindParam(":m", $map);
        $q->bindParam(":p", $photo);
        $q->execute();

        setFlash("Venue saved.");
        header("location: venues.php");
        exit;
    }

    $edit = $_POST;
    $edit['photo'] = $_POST['old_photo'];
}

// delete, only if no workshop uses it
if (isset($_POST['delete'])) {
    checkCsrf();

    $q = $dbh->prepare("SELECT COUNT(*) FROM workshops WHERE venue_id = :id");
    $q->bindParam(":id", $_POST['id']);
    $q->execute();

    if ($q->fetchColumn() > 0) {
        setFlash("This venue has workshops, so it can't be deleted.");
    } else {
        $q = $dbh->prepare("DELETE FROM venues WHERE id = :id");
        $q->bindParam(":id", $_POST['id']);
        $q->execute();
        setFlash("Venue deleted.");
    }
    header("location: venues.php");
    exit;
}

$q = $dbh->prepare("SELECT * FROM venues ORDER BY city, name");
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Venues - Admin";
require "../includes/header.php";
?>

<h1>Venues</h1>
<p><a href="index.php">&larr; Admin panel</a></p>

<table>
    <tr>
        <th>Photo</th>
        <th>Name</th>
        <th>City</th>
        <th>Area</th>
        <th>Drinks</th>
        <th>Edit</th>
        <th>Delete</th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td>
            <?php if ($r['photo']) { ?>
                <img class="thumb" src="../uploads/venues/<?= e($r['photo']) ?>" alt="">
            <?php } ?>
        </td>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['city']) ?></td>
        <td><?= e($r['area']) ?></td>
        <td><a href="drinks.php?venue=<?= e($r['id']) ?>">Drinks</a></td>
        <td><a href="venues.php?edit=<?= e($r['id']) ?>">Edit</a></td>
        <td>
            <form method="post" onsubmit="return confirm('Delete this venue and its drinks?')">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                <input class="btn btn-small" type="submit" name="delete" value="Delete">
            </form>
        </td>
    </tr>
    <?php } ?>
</table>

<h2><?= !empty($edit['id']) ? "Edit venue" : "Add a venue" ?></h2>

<form class="form" method="post" action="venues.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
    <input type="hidden" name="old_photo" value="<?= e($edit['photo'] ?? '') ?>">

    <label>Name
        <input type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required>
        <span class="error"><?= e($errors['name'] ?? '') ?></span>
    </label>

    <label>City
        <select name="city">
            <?php foreach ($cities as $c) { ?>
                <option <?= ($edit['city'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php } ?>
        </select>
        <span class="error"><?= e($errors['city'] ?? '') ?></span>
    </label>

    <label>Area
        <input type="text" name="area" value="<?= e($edit['area'] ?? '') ?>">
    </label>

    <label>Google Maps link
        <input type="text" name="map_link" value="<?= e($edit['map_link'] ?? '') ?>">
        <span class="error"><?= e($errors['map_link'] ?? '') ?></span>
    </label>

    <label>Photo (JPG or PNG, max 2 MB)
        <input type="file" name="photo">
        <span class="error"><?= e($errors['photo'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="save" value="Save">
    <?php if (!empty($edit['id'])) { ?>
        <a href="venues.php">Cancel</a>
    <?php } ?>
</form>

<?php require "../includes/footer.php"; ?>
