<?php
/*
 * Booking page. Guests use it without logging in (source = Online).
 * Front desk staff use the same page for walk-in and phone bookings.
 */
require_once 'includes/functions.php';
$staff = !empty($_SESSION['user_id']);
$page_title = 'Book a Room';
$today = date('Y-m-d');

$in = $_REQUEST['check_in'] ?? date('Y-m-d', strtotime('+1 day'));
$out = $_REQUEST['check_out'] ?? date('Y-m-d', strtotime($in . ' +1 day'));
$adults = max(1, (int)($_REQUEST['adults'] ?? 2));
$children = max(0, (int)($_REQUEST['children'] ?? 0));
$errors = [];
if (!strtotime($in) || !strtotime($out)) $errors[] = 'Please enter valid dates.';
elseif ($in < $today) $errors[] = 'Check-in date cannot be in the past.';
elseif ($out <= $in) $errors[] = 'Check-out must be at least one day after check-in.';
elseif ((strtotime($out) - strtotime($in)) / 86400 > 30) $errors[] = 'Bookings are limited to 30 nights.';
$nights = $errors ? 0 : (int)round((strtotime($out) - strtotime($in)) / 86400);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    check_csrf();
    $type = db_one('SELECT * FROM room_types WHERE id = ?', [(int)$_POST['room_type_id']]);
    $name = trim($_POST['guest_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $source = $staff && in_array($_POST['source'] ?? '', ['Walk-in', 'Phone', 'Online']) ? $_POST['source'] : 'Online';

    if (!$type) $errors[] = 'Choose a room type.';
    elseif ($adults + $children > $type['capacity']) $errors[] = "{$type['name']} is good for up to {$type['capacity']} guests only.";
    if ($name === '' || $phone === '') $errors[] = 'Name and mobile number are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address (used to look up your booking).';
    if (!preg_match('/^(09|\+639)\d{9}$/', str_replace([' ', '-'], '', $phone))) $errors[] = 'Enter a valid mobile number (e.g. 09171234567).';

    if (!$errors) {
        global $pdo;
        $pdo->beginTransaction();
        // lock the room type row so two guests cannot book the last room at the same time
        db_value('SELECT id FROM room_types WHERE id = ? FOR UPDATE', [$type['id']]);
        if (rooms_available($type['id'], $in, $out) < 1) {
            $pdo->rollBack();
            $errors[] = "Sorry, the last {$type['name']} for those dates was just taken. Please choose another room type.";
        } else {
            do {
                $ref = 'HB-' . strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
            } while (db_value('SELECT COUNT(*) FROM reservations WHERE ref_no = ?', [$ref]));
            db_run('INSERT INTO reservations (ref_no, room_type_id, guest_name, email, phone, check_in, check_out, adults, children, nights, rate, room_total, special_requests, source, status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$ref, $type['id'], $name, $email, $phone, $in, $out, $adults, $children, $nights, $type['rate'], $nights * $type['rate'],
                 trim($_POST['special_requests'] ?? '') ?: null, $source, $staff ? 'Confirmed' : 'Pending']);
            $id = $pdo->lastInsertId();
            $pdo->commit();
            if ($staff) {
                audit("Booked $ref ($source) for $name");
                flash('success', "Booking $ref saved.");
                redirect("reservation.php?id=$id");
            }
            $_SESSION['my_booking'] = $ref;
            redirect('booking.php?ref=' . urlencode($ref) . '&email=' . urlencode($email));
        }
    }
}

$types = $errors && $_SERVER['REQUEST_METHOD'] !== 'POST' ? [] : db_all('SELECT * FROM room_types ORDER BY rate');
$chosen = (int)($_REQUEST['room_type_id'] ?? 0);

if ($staff) {
    require_once 'includes/auth.php';
    require_role('Front Desk');
    include 'includes/header.php';
} else {
    include 'includes/public_header.php';
}
?>
<div class="card mb-4">
    <form class="card-body row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">Check-in</label><input type="date" name="check_in" class="form-control" value="<?= e($in) ?>" min="<?= $today ?>" required></div>
        <div class="col-md-3"><label class="form-label">Check-out</label><input type="date" name="check_out" class="form-control" value="<?= e($out) ?>" required></div>
        <div class="col-md-2"><label class="form-label">Adults</label><input type="number" name="adults" min="1" max="10" class="form-control" value="<?= $adults ?>"></div>
        <div class="col-md-2"><label class="form-label">Children</label><input type="number" name="children" min="0" max="10" class="form-control" value="<?= $children ?>"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Check Availability</button></div>
    </form>
</div>
<?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

<?php if ($nights): ?>
<h5 class="mb-3"><?= $nights ?> night(s): <?= date('D, M d', strtotime($in)) ?> → <?= date('D, M d, Y', strtotime($out)) ?> · <?= $adults ?> adult(s)<?= $children ? ", $children child(ren)" : '' ?></h5>
<div class="row g-3">
    <?php foreach ($types as $t):
        $left = rooms_available($t['id'], $in, $out);
        $fits = $adults + $children <= $t['capacity']; ?>
        <div class="col-lg-4">
            <div class="card h-100 <?= $chosen == $t['id'] ? 'border border-primary border-2' : '' ?>">
                <div class="card-body d-flex flex-column">
                    <h5><?= e($t['name']) ?></h5>
                    <p class="small text-muted flex-grow-1"><?= e($t['description']) ?></p>
                    <div class="small mb-2"><i class="bi bi-people"></i> Up to <?= $t['capacity'] ?> guests</div>
                    <div class="fs-5 fw-bold"><?= peso($t['rate']) ?> <small class="fw-normal text-muted">/ night</small></div>
                    <div class="mb-2">Total for <?= $nights ?> night(s): <b><?= peso($t['rate'] * $nights) ?></b></div>
                    <?php if ($left < 1): ?>
                        <span class="badge bg-secondary p-2">Fully booked for these dates</span>
                    <?php elseif (!$fits): ?>
                        <span class="badge bg-warning text-dark p-2">Too many guests for this room</span>
                    <?php else: ?>
                        <div class="small text-success mb-2"><?= $left ?> room(s) left</div>
                        <a href="?<?= http_build_query(['check_in' => $in, 'check_out' => $out, 'adults' => $adults, 'children' => $children, 'room_type_id' => $t['id']]) ?>#guest" class="btn btn-outline-primary">Select</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php $sel = $chosen ? db_one('SELECT * FROM room_types WHERE id = ?', [$chosen]) : null;
if ($sel && rooms_available($sel['id'], $in, $out) > 0 && $adults + $children <= $sel['capacity']): ?>
<div class="card mt-4" id="guest">
    <div class="card-header bg-white fw-semibold">Guest Details – <?= e($sel['name']) ?>, <?= peso($sel['rate'] * $nights) ?></div>
    <form method="post" class="card-body row g-3">
        <?= csrf_field() ?>
        <?php foreach (['check_in' => $in, 'check_out' => $out, 'adults' => $adults, 'children' => $children, 'room_type_id' => $sel['id']] as $k => $v): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>">
        <?php endforeach; ?>
        <div class="col-md-6"><label class="form-label">Full Name</label><input name="guest_name" class="form-control" value="<?= e($_POST['guest_name'] ?? '') ?>" required></div>
        <div class="col-md-3"><label class="form-label">Mobile No.</label><input name="phone" class="form-control" placeholder="09171234567" value="<?= e($_POST['phone'] ?? '') ?>" required></div>
        <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required></div>
        <div class="col-md-<?= $staff ? 9 : 12 ?>"><label class="form-label">Special Requests</label><input name="special_requests" class="form-control" value="<?= e($_POST['special_requests'] ?? '') ?>"></div>
        <?php if ($staff): ?>
            <div class="col-md-3"><label class="form-label">Source</label><select name="source" class="form-select"><option>Walk-in</option><option>Phone</option><option>Online</option></select></div>
        <?php endif; ?>
        <div class="col-12">
            <button class="btn btn-primary btn-lg"><i class="bi bi-check2-circle"></i> Book Now</button>
            <?php if (!$staff): ?><span class="small text-muted ms-2">Your booking is <b>Pending</b> until the front desk confirms it. A <?= (int)setting('downpayment_pct') ?>% down payment is required to confirm.</span><?php endif; ?>
        </div>
    </form>
</div>
<?php endif; ?>
<?php endif; ?>
<?php
if ($staff) include 'includes/footer.php';
else echo '</div><script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script></body></html>';
