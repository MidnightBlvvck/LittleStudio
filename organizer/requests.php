<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('organizer');

$errors = [];
$old = ['venue_id' => '', 'request_date' => '', 'start_time' => '', 'end_time' => '', 'people' => '', 'note' => ''];

$q = $dbh->prepare("SELECT id, name, city FROM venues ORDER BY city, name");
$q->execute();
$venues = $q->fetchAll();

// send a new request
if (isset($_POST['send'])) {
    checkCsrf();

    $old['venue_id'] = $_POST['venue_id'];
    $old['request_date'] = $_POST['request_date'];
    $old['start_time'] = $_POST['start_time'];
    $old['end_time'] = $_POST['end_time'];
    $old['people'] = $_POST['people'];
    $old['note'] = trim($_POST['note']);

    $q = $dbh->prepare("SELECT id FROM venues WHERE id = :id");
    $q->bindParam(":id", $old['venue_id']);
    $q->execute();
    if (!$q->fetch()) {
        $errors['venue_id'] = "Choose a café from the list.";
    }

    if ($old['request_date'] === '') {
        $errors['request_date'] = "Choose a date.";
    } elseif ($old['request_date'] <= date('Y-m-d')) {
        $errors['request_date'] = "The date must be after today.";
    }

    if ($old['start_time'] === '' || $old['end_time'] === '') {
        $errors['time'] = "Choose a start and end time.";
    } elseif ($old['end_time'] <= $old['start_time']) {
        $errors['time'] = "End time must be after start time.";
    }

    if (!is_numeric($old['people']) || $old['people'] < 1 || $old['people'] > 50) {
        $errors['people'] = "Number of people must be 1 to 50.";
    }

    if (strlen($old['note']) > 255) {
        $errors['note'] = "Note can be 255 characters at most.";
    }

    if (empty($errors)) {
        $q = $dbh->prepare("INSERT INTO venue_requests (organizer_id, venue_id, request_date, start_time, end_time, people, note)
                            VALUES (:o, :v, :d, :s, :e, :p, :n)");
        $q->bindParam(":o", $_SESSION['user_id']);
        $q->bindParam(":v", $old['venue_id']);
        $q->bindParam(":d", $old['request_date']);
        $q->bindParam(":s", $old['start_time']);
        $q->bindParam(":e", $old['end_time']);
        $q->bindParam(":p", $old['people']);
        $q->bindParam(":n", $old['note']);
        $q->execute();

        setFlash("Request sent. You'll see the answer here.");
        header("location: requests.php");
        exit;
    }
}

// cancel, only while pending
if (isset($_POST['cancel'])) {
    checkCsrf();

    $q = $dbh->prepare("DELETE FROM venue_requests WHERE id = :id AND organizer_id = :o AND status = 'pending'");
    $q->bindParam(":id", $_POST['id']);
    $q->bindParam(":o", $_SESSION['user_id']);
    $q->execute();

    setFlash("Request cancelled.");
    header("location: requests.php");
    exit;
}

$q = $dbh->prepare("SELECT venue_requests.*, venues.name AS venue, venues.city
                    FROM venue_requests
                    JOIN venues ON venues.id = venue_requests.venue_id
                    WHERE venue_requests.organizer_id = :o
                    ORDER BY venue_requests.request_date DESC");
$q->bindParam(":o", $_SESSION['user_id']);
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Café requests - Little Studio";
require "../includes/header.php";
?>

<h1>Book a café for your workshop</h1>
<p><a href="index.php">&larr; Organizer dashboard</a></p>

<h2>My requests</h2>

<?php if (empty($rows)) { ?>
    <p>You haven't sent any requests yet.</p>
<?php } else { ?>
<table>
    <tr>
        <th>Café</th>
        <th>Date</th>
        <th>Time</th>
        <th>People</th>
        <th>Note</th>
        <th>Status</th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td><?= e($r['venue']) ?> (<?= e($r['city']) ?>)</td>
        <td><?= e(date('D d M Y', strtotime($r['request_date']))) ?></td>
        <td><?= e(date('g:i A', strtotime($r['start_time']))) ?> – <?= e(date('g:i A', strtotime($r['end_time']))) ?></td>
        <td><?= e($r['people']) ?></td>
        <td><?= e($r['note']) ?></td>
        <td>
            <span class="status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            <?php if ($r['status'] === 'pending') { ?>
                <form method="post" onsubmit="return confirm('Cancel this request?')">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                    <input class="btn btn-small" type="submit" name="cancel" value="Cancel">
                </form>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
<?php } ?>

<h2>Send a new request</h2>

<form class="form" method="post">
    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

    <label>Café
        <select name="venue_id">
            <option value="">Choose a café</option>
            <?php foreach ($venues as $v) { ?>
                <option value="<?= e($v['id']) ?>" <?= $old['venue_id'] == $v['id'] ? 'selected' : '' ?>>
                    <?= e($v['name']) ?> (<?= e($v['city']) ?>)
                </option>
            <?php } ?>
        </select>
        <span class="error"><?= e($errors['venue_id'] ?? '') ?></span>
    </label>

    <label>Date
        <input type="date" name="request_date" value="<?= e($old['request_date']) ?>" required>
        <span class="error"><?= e($errors['request_date'] ?? '') ?></span>
    </label>

    <label>Start time
        <input type="time" name="start_time" value="<?= e($old['start_time']) ?>" required>
    </label>

    <label>End time
        <input type="time" name="end_time" value="<?= e($old['end_time']) ?>" required>
        <span class="error"><?= e($errors['time'] ?? '') ?></span>
    </label>

    <label>How many people (seats you need)
        <input type="number" name="people" min="1" max="50" value="<?= e($old['people']) ?>" required>
        <span class="error"><?= e($errors['people'] ?? '') ?></span>
    </label>

    <label>Note for the café (optional)
        <textarea name="note" rows="3" placeholder="e.g. Clay mug workshop, we need 3 big tables and a sink nearby"><?= e($old['note']) ?></textarea>
        <span class="error"><?= e($errors['note'] ?? '') ?></span>
    </label>

    <input class="btn" type="submit" name="send" value="Send request">
</form>

<?php require "../includes/footer.php"; ?>
