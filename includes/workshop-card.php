<?php
// workshop card, needs $w
$left = workshopSeatsLeft($dbh, $w['id']);
$rating = workshopRating($dbh, $w['id']);
?>
<div class="card">
    <a href="workshop.php?id=<?= e($w['id']) ?>">
        <?php if ($w['image']) { ?>
            <img src="<?= e(photo($w['image'], 'workshops')) ?>" alt="<?= e($w['title']) ?>">
        <?php } else { ?>
            <div class="no-photo"><?= e($w['category']) ?></div>
        <?php } ?>
    </a>
    <div class="card-body">
        <span class="tag"><?= e($w['category']) ?></span>
        <?php if ($w['season']) { ?>
            <span class="tag tag-season"><?= e($w['season']) ?></span>
        <?php } ?>

        <h3><a href="workshop.php?id=<?= e($w['id']) ?>"><?= e($w['title']) ?></a></h3>
        <p class="rating">
            <?php if ($rating['total'] > 0) { ?>
                <span class="star">★</span> <?= e(number_format($rating['average'], 1)) ?>
                <small>(<?= e($rating['total']) ?> <?= $rating['total'] == 1 ? 'review' : 'reviews' ?>)</small>
            <?php } else { ?>
                <small>New, no reviews yet</small>
            <?php } ?>
        </p>
        <p class="muted"><?= e($w['venue']) ?>, <?= e($w['city']) ?></p>
        <p>Next: <?= e(date('D d M', strtotime($w['next_date']))) ?></p>

        <p>
            <span class="price"><?= e(price($w['price'])) ?></span>
            <?php if ($left <= 0) { ?>
                <span class="sold-out">Sold out</span>
            <?php } elseif ($left <= 3) { ?>
                <span class="tag badge-few">Only <?= e($left) ?> seats left</span>
            <?php } else { ?>
                <span class="seats"><?= e($left) ?> seats left</span>
            <?php } ?>
        </p>
    </div>
</div>
