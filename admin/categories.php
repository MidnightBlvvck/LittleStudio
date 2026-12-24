<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('admin');

$errors = [];
$edit = null;

if (isset($_GET['edit'])) {
    $q = $dbh->prepare("SELECT * FROM categories WHERE id = :id");
    $q->bindParam(":id", $_GET['edit']);
    $q->execute();
    $edit = $q->fetch();
}

// add or update
if (isset($_POST['save'])) {
    checkCsrf();
    $name = trim($_POST['name']);

    if (strlen($name) < 2 || strlen($name) > 50) {
        $errors['name'] = "Name must be 2 to 50 characters.";
    }

    if (empty($errors)) {
        if (!empty($_POST['id'])) {
            $q = $dbh->prepare("UPDATE categories SET name = :n WHERE id = :id");
            $q->bindParam(":id", $_POST['id']);
        } else {
            $q = $dbh->prepare("INSERT INTO categories (name) VALUES (:n)");
        }
        $q->bindParam(":n", $name);
        $q->execute();

        setFlash("Category saved.");
        header("location: categories.php");
        exit;
    }

    $edit = $_POST;
}

// delete, only if no workshop uses it
if (isset($_POST['delete'])) {
    checkCsrf();

    $q = $dbh->prepare("SELECT COUNT(*) FROM workshops WHERE category_id = :id");
    $q->bindParam(":id", $_POST['id']);
    $q->execute();

    if ($q->fetchColumn() > 0) {
        setFlash("This category has workshops, so it can't be deleted.");
    } else {
        $q = $dbh->prepare("DELETE FROM categories WHERE id = :id");
        $q->bindParam(":id", $_POST['id']);
        $q->execute();
        setFlash("Category deleted.");
    }
    header("location: categories.php");
    exit;
}

$q = $dbh->prepare("SELECT * FROM categories ORDER BY name");
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Categories - Admin";
require "../includes/header.php";
?>

<h1>Categories</h1>
<p><a href="index.php">&larr; Admin panel</a></p>

<table>
    <tr>
        <th>Name</th>
        <th>Edit</th>
        <th>Delete</th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td><?= e($r['name']) ?></td>
        <td><a href="categories.php?edit=<?= e($r['id']) ?>">Edit</a></td>
        <td>
            <form method="post" onsubmit="return confirm('Delete this category?')">
                <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                <input class="btn btn-small" type="submit" name="delete" value="Delete">
            </form>
        </td>
    </tr>
    <?php } ?>
</table>

<h2><?= !empty($edit['id']) ? "Edit category" : "Add a category" ?></h2>

<form class="form" method="post" action="categories.php">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
    <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">

    <label>Name
        <input type="text" name="name" value="<?= e($edit['name'] ?? '') ?>" required>
        <span class="error"><?= e($errors['name'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="save" value="Save">
    <?php if (!empty($edit['id'])) { ?>
        <a href="categories.php">Cancel</a>
    <?php } ?>
</form>

<?php require "../includes/footer.php"; ?>
