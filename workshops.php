<?php
require "includes/dbcon.php";
require "includes/functions.php";

// filters, '' means any
$city = $_GET['city'] ?? '';
if (!in_array($city, ['Sulaimani', 'Erbil'])) {
    $city = '';
}
$category = $_GET['category'] ?? '';
if (!ctype_digit($category)) {
    $category = '';
}
$date = $_GET['date'] ?? '';
if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date)) {
    $date = '';
}

// search
$search = $_GET['search'] ?? '';
if (!is_string($search)) {
    $search = '';
}
$search = substr(trim($search), 0, 50);
$like = "%" . $search . "%";

$q = $dbh->prepare("SELECT * FROM categories ORDER BY name");
$q->execute();
$categories = $q->fetchAll();

$q = $dbh->prepare("SELECT workshops.*, venues.name AS venue, venues.city, categories.name AS category,
                           MIN(time_slots.slot_date) AS next_date
                    FROM workshops
                    JOIN venues ON venues.id = workshops.venue_id
                    JOIN categories ON categories.id = workshops.category_id
                    JOIN time_slots ON time_slots.workshop_id = workshops.id
                    WHERE time_slots.slot_date >= CURDATE()
                    AND (:c1 = '' OR venues.city = :c2)
                    AND (:cat1 = '' OR workshops.category_id = :cat2)
                    AND (:d1 = '' OR time_slots.slot_date = :d2)
                    AND (:s1 = '' OR workshops.title LIKE :s2 OR workshops.description LIKE :s3
                         OR categories.name LIKE :s4 OR venues.name LIKE :s5 OR venues.city LIKE :s6)
                    GROUP BY workshops.id
                    ORDER BY next_date");
$q->bindParam(":c1", $city);
$q->bindParam(":c2", $city);
$q->bindParam(":cat1", $category);
$q->bindParam(":cat2", $category);
$q->bindParam(":d1", $date);
$q->bindParam(":d2", $date);
$q->bindParam(":s1", $search);
$q->bindParam(":s2", $like);
$q->bindParam(":s3", $like);
$q->bindParam(":s4", $like);
$q->bindParam(":s5", $like);
$q->bindParam(":s6", $like);
$q->execute();
$workshops = $q->fetchAll();

$pageTitle = "Workshops - Little Studio";
require "includes/header.php";
?>

<h1>Workshops</h1>

<form class="filters" method="get">
    <label>Search
        <input type="search" name="search" value="<?= e($search) ?>" placeholder="clay, latte, Erbil...">
    </label>

    <label>City
        <select name="city">
            <option value="">Both cities</option>
            <option <?= $city === 'Sulaimani' ? 'selected' : '' ?>>Sulaimani</option>
            <option <?= $city === 'Erbil' ? 'selected' : '' ?>>Erbil</option>
        </select>
    </label>

    <label>Category
        <select name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c) { ?>
                <option value="<?= e($c['id']) ?>" <?= $category == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php } ?>
        </select>
    </label>

    <label>Date
        <input type="date" name="date" value="<?= e($date) ?>">
    </label>

    <input class="btn" type="submit" value="Show workshops">
    <a href="workshops.php">Clear</a>
</form>

<p class="muted">
    <?= e(count($workshops)) ?> <?= count($workshops) == 1 ? 'workshop' : 'workshops' ?> found
    <?php if ($search !== '') { ?>for "<?= e($search) ?>"<?php } ?>
</p>

<?php if (empty($workshops)) { ?>
    <p>Nothing matches. Try another word, date or category, or <a href="workshops.php">see all workshops</a>.</p>
<?php } else { ?>
    <div class="grid">
        <?php foreach ($workshops as $w) { include "includes/workshop-card.php"; } ?>
    </div>
<?php } ?>

<?php require "includes/footer.php"; ?>
