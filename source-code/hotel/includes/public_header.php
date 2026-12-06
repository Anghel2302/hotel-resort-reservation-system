<?php /* Layout for the guest pages (no login, no sidebar). Set $page_title first. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? '') ?> | <?= e(setting('system_name')) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <style>
        body { background: #f6f3ee; }
        .hero { background: linear-gradient(135deg, <?= $APP['color'] ?>, <?= $APP['color2'] ?>); color: #fff; padding: 2.2rem 0 4rem; }
        .card { border: 0; border-radius: .9rem; box-shadow: 0 2px 10px rgba(0,0,0,.07); }
        .lift { margin-top: -3rem; }
    </style>
</head>
<body>
<div class="hero">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-0"><i class="bi bi-<?= $APP['icon'] ?>"></i> <?= e(setting('system_name')) ?></h2>
            <div class="opacity-75"><?= e(setting('hotel_address')) ?> · <?= e(setting('hotel_phone')) ?></div>
        </div>
        <div class="d-flex gap-2">
            <a href="book.php" class="btn btn-light btn-sm">Book a Room</a>
            <a href="booking.php" class="btn btn-outline-light btn-sm">My Booking</a>
        </div>
    </div>
</div>
<div class="container lift pb-5">
    <?php show_flash(); ?>
