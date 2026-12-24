<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('admin');

$roles = ['user', 'organizer', 'admin'];

// change a user's role
if (isset($_POST['change'])) {
    checkCsrf();

    if (!in_array($_POST['role'], $roles)) {
        setFlash("Choose a role from the list.");
    } elseif ($_POST['id'] == $_SESSION['user_id']) {
        setFlash("You can't change your own role.");
    } else {
        $q = $dbh->prepare("UPDATE users SET role = :r, wants_host = 0 WHERE id = :id");
        $q->bindParam(":r", $_POST['role']);
        $q->bindParam(":id", $_POST['id']);
        $q->execute();
        setFlash("Role changed.");
    }
    header("location: users.php");
    exit;
}

// approve or reject a creator
if (isset($_POST['approve']) || isset($_POST['reject'])) {
    checkCsrf();

    if (isset($_POST['approve'])) {
        $q = $dbh->prepare("UPDATE users SET role = 'organizer', wants_host = 0 WHERE id = :id");
        setFlash("Creator approved. They can now make workshops.");
    } else {
        $q = $dbh->prepare("UPDATE users SET wants_host = 0 WHERE id = :id");
        setFlash("Creator request rejected.");
    }
    $q->bindParam(":id", $_POST['id']);
    $q->execute();

    header("location: users.php");
    exit;
}

$q = $dbh->prepare("SELECT id, name, email, phone, role, wants_host, created_at FROM users ORDER BY wants_host DESC, created_at DESC");
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Users - Admin";
require "../includes/header.php";
?>

<h1>Users and roles</h1>
<p><a href="index.php">&larr; Admin panel</a></p>

<table>
    <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Joined</th>
        <th>Role</th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['email']) ?></td>
        <td><?= e($r['phone']) ?></td>
        <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
        <td>
            <?php if ($r['id'] == $_SESSION['user_id']) { ?>
                <?= e($r['role']) ?> (you)
            <?php } else { ?>
                <form class="inline-form" method="post">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                    <select name="role">
                        <?php foreach ($roles as $role) { ?>
                            <option <?= $r['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                        <?php } ?>
                    </select>
                    <input class="btn btn-small" type="submit" name="change" value="Save">
                </form>
            <?php } ?>

            <?php if ($r['wants_host']) { ?>
                <div>
                    <span class="tag">Wants to be a creator</span>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                        <input class="btn btn-small btn-second" type="submit" name="approve" value="Approve">
                        <input class="btn btn-small" type="submit" name="reject" value="Reject">
                    </form>
                </div>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>

<?php require "../includes/footer.php"; ?>
