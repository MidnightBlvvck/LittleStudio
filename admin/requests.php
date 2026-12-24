<?php
require "../includes/dbcon.php";
require "../includes/functions.php";
require "../includes/auth.php";
requireRole('admin');

if (isset($_POST['answer'])) {
    checkCsrf();

    $status = $_POST['answer'] === 'Approve' ? 'approved' : 'rejected';

    $q = $dbh->prepare("UPDATE venue_requests SET status = :s WHERE id = :id AND status = 'pending'");
    $q->bindParam(":s", $status);
    $q->bindParam(":id", $_POST['id']);
    $q->execute();

    setFlash("Request " . $status . ".");
    header("location: requests.php");
    exit;
}

$q = $dbh->prepare("SELECT venue_requests.*, venues.name AS venue, venues.city, users.name AS organizer, users.phone
                    FROM venue_requests
                    JOIN venues ON venues.id = venue_requests.venue_id
                    JOIN users ON users.id = venue_requests.organizer_id
                    ORDER BY venue_requests.status = 'pending' DESC, venue_requests.request_date");
$q->execute();
$rows = $q->fetchAll();

$pageTitle = "Café requests - Admin";
require "../includes/header.php";
?>

<h1>Café requests</h1>
<p><a href="index.php">&larr; Admin panel</a></p>

<?php if (empty($rows)) { ?>
    <p>No requests yet.</p>
<?php } else { ?>
<table>
    <tr>
        <th>Creator</th>
        <th>Café</th>
        <th>Date and time</th>
        <th>People</th>
        <th>Note</th>
        <th>Status</th>
    </tr>
    <?php foreach ($rows as $r) { ?>
    <tr>
        <td><?= e($r['organizer']) ?><br><small><?= e($r['phone']) ?></small></td>
        <td><?= e($r['venue']) ?> (<?= e($r['city']) ?>)</td>
        <td>
            <?= e(date('D d M Y', strtotime($r['request_date']))) ?><br>
            <small><?= e(date('g:i A', strtotime($r['start_time']))) ?> – <?= e(date('g:i A', strtotime($r['end_time']))) ?></small>
        </td>
        <td><?= e($r['people']) ?></td>
        <td><?= e($r['note']) ?></td>
        <td>
            <?php if ($r['status'] === 'pending') { ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                    <input class="btn btn-small btn-second" type="submit" name="answer" value="Approve">
                    <input class="btn btn-small" type="submit" name="answer" value="Reject">
                </form>
            <?php } else { ?>
                <span class="status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
<?php } ?>

<?php require "../includes/footer.php"; ?>
