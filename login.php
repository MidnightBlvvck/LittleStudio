<?php
require "includes/dbcon.php";
require "includes/functions.php";

$error = '';
$email = '';

if (isset($_POST['login'])) {
    checkCsrf();

    $email = trim($_POST['email']);

    $q = $dbh->prepare("SELECT * FROM users WHERE email = :e");
    $q->bindParam(":e", $email);
    $q->execute();
    $user = $q->fetch();

    // same message for wrong email or password
    if ($user && password_verify($_POST['password'], $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        setFlash("Welcome back, " . $user['name'] . "!");
        header("location: index.php");
        exit;
    }
    $error = "Wrong email or password.";
}

$pageTitle = "Log in - Little Studio";
require "includes/header.php";
?>

<h1>Log in</h1>

<form class="form" method="post">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <?php if ($error) { ?>
        <p class="error"><?= e($error) ?></p>
    <?php } ?>

    <label>Email
        <input type="email" name="email" value="<?= e($email) ?>" required>
    </label>

    <label>Password
        <input type="password" name="password" required>
    </label>

    <input class="btn" type="submit" name="login" value="Log in">
    <p>No account yet? <a href="register.php">Register</a></p>
</form>

<?php require "includes/footer.php"; ?>
