<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('admin');

$q = $dbh->prepare("SELECT * FROM venues WHERE id = :id");
$venueId = $_GET['venue'] ?? '';
$q->bindParam(":id", $venueId);
$q->execute();
$venue = $q->fetch();

if (!$venue) {
    die("Venue not found.");
}

$errors = [];

// add a drink
if (isset($_POST['add'])) {
    checkCsrf();
    $name = trim($_POST['name']);

    if (strlen($name) < 2 || strlen($name) > 80) {
        $errors['name'] = "Drink name must be 2 to 80 characters.";
    }

    if (empty($errors)) {
        $q = $dbh->prepare("INSERT INTO drinks (venue_id, name) VALUES (:v, :n)");
        $q->bindParam(":v", $venue['id']);
        $q->bindParam(":n", $name);
        $q->execute();

        setFlash("Drink added.");
        header("location: drinks.php?venue=" . $venue['id']);
        exit;
    }
}

// delete a drink, only if nobody booked it
if (isset($_POST['delete'])) {
    checkCsrf();

    $q = $dbh->prepare("SELECT COUNT(*) FROM bookings WHERE drink_id = :id");
    $q->bindParam(":id", $_POST['id']);
    $q->execute();

    if ($q->fetchColumn() > 0) {
        setFlash("Someone booked this drink, so it can't be deleted.");
    } else {
        $q = $dbh->prepare("DELETE FROM drinks WHERE id = :id AND venue_id = :v");
        $q->bindParam(":id", $_POST['id']);
        $q->bindParam(":v", $venue['id']);
        $q->execute();
        setFlash("Drink deleted.");
    }
    header("location: drinks.php?venue=" . $venue['id']);
    exit;
}

$q = $dbh->prepare("SELECT * FROM drinks WHERE venue_id = :v ORDER BY name");
$q->bindParam(":v", $venue['id']);
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Drinks - Admin";
require "../includes/header.php";
?>

<h1>Drinks at <?= e($venue['name']) ?></h1>
<p><a href="venues.php">&larr; All venues</a></p>

<table>
    <tr>
        <th>Drink</th>
        <th>Delete</th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td><?= e($r['name']) ?></td>
        <td>
            <form method="post" onsubmit="return confirm('Delete this drink?')">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                <input class="btn btn-small" type="submit" name="delete" value="Delete">
            </form>
        </td>
    </tr>
    <?php } ?>
</table>

<h2>Add a drink</h2>

<form class="form" method="post">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Drink name
        <input type="text" name="name" required>
        <span class="error"><?= e($errors['name'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="add" value="Add drink">
</form>

<?php require "../includes/footer.php"; ?>
