<?php
require "includes/dbcon.php";
require "includes/functions.php";

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if (isset($_POST['register'])) {
    checkCsrf();

    $old['name'] = trim($_POST['name']);
    $old['email'] = trim($_POST['email']);
    $old['phone'] = trim($_POST['phone']);
    $password = $_POST['password'];

    if (strlen($old['name']) < 3) {
        $errors['name'] = "Name must be at least 3 characters.";
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Please write a valid email.";
    }
    // 07xxxxxxxxx
    if (!preg_match('/^07[0-9]{9}$/', $old['phone'])) {
        $errors['phone'] = "Phone number must look like 07701234567.";
    }
    if (strlen($password) < 6) {
        $errors['password'] = "Password must be at least 6 characters.";
    }
    if ($password !== $_POST['password2']) {
        $errors['password2'] = "The two passwords are not the same.";
    }

    if (!isset($errors['email'])) {
        $q = $dbh->prepare("SELECT id FROM users WHERE email = :e");
        $q->bindParam(":e", $old['email']);
        $q->execute();
        if ($q->fetch()) {
            $errors['email'] = "This email already has an account.";
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $wantsHost = isset($_POST['wants_host']) ? 1 : 0;

        $q = $dbh->prepare("INSERT INTO users (name, email, phone, password, wants_host) VALUES (:n, :e, :p, :pw, :w)");
        $q->bindParam(":n", $old['name']);
        $q->bindParam(":e", $old['email']);
        $q->bindParam(":p", $old['phone']);
        $q->bindParam(":pw", $hash);
        $q->bindParam(":w", $wantsHost);
        $q->execute();

        if ($wantsHost) {
            setFlash("Account created. An admin will check your creator request soon. You can log in now.");
        } else {
            setFlash("Account created. You can log in now.");
        }
        header("location: login.php");
        exit;
    }
}

$pageTitle = "Register - Little Studio";
require "includes/header.php";
?>

<h1>Create an account</h1>

<form class="form" method="post">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Name
        <input type="text" name="name" value="<?= e($old['name']) ?>" required>
        <span class="error"><?= e($errors['name'] ?? '') ?></span>
    </label>

    <label>Email
        <input type="email" name="email" value="<?= e($old['email']) ?>" required>
        <span class="error"><?= e($errors['email'] ?? '') ?></span>
    </label>

    <label>Phone
        <input type="text" name="phone" value="<?= e($old['phone']) ?>" placeholder="07701234567" required>
        <span class="error"><?= e($errors['phone'] ?? '') ?></span>
    </label>

    <label>Password
        <input type="password" name="password" required>
        <span class="error"><?= e($errors['password'] ?? '') ?></span>
    </label>

    <label>Password again
        <input type="password" name="password2" required>
        <span class="error"><?= e($errors['password2'] ?? '') ?></span>
    </label>

    <label class="check">
        <input type="checkbox" name="wants_host" value="1">
        I am a creator and I want to host workshops in cafés
    </label>

    <input class="btn" type="submit" name="register" value="Register">
    <p>Already have an account? <a href="login.php">Log in</a></p>
</form>

<?php require "includes/footer.php"; ?>
