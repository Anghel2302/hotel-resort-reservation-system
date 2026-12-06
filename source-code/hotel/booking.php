<?php
/* Guests look up their booking with the reference number and email (no login) */
require_once 'includes/functions.php';
$page_title = 'My Booking';

$ref = strtoupper(trim($_GET['ref'] ?? ''));
$email = trim($_GET['email'] ?? '');
$res = null;
if ($ref !== '') {
    $res = db_one('SELECT r.*, t.name AS type FROM reservations r JOIN room_types t ON t.id = r.room_type_id WHERE r.ref_no = ? AND r.email = ?', [$ref, $email]);
}
$just_booked = $res && ($_SESSION['my_booking'] ?? '') === $res['ref_no'];
include 'includes/public_header.php';
?>
<div class="card mb-4">
    <form class="card-body row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label">Booking Reference</label><input name="ref" class="form-control" value="<?= e($ref) ?>" placeholder="HB-XXXXXX" required></div>
        <div class="col-md-5"><label class="form-label">Email used in the booking</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
        <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Find My Booking</button></div>
    </form>
</div>
<?php if ($ref !== '' && !$res): ?>
    <div class="alert alert-warning">No booking found with that reference and email.</div>
<?php elseif ($res):
    $paid = db_value('SELECT COALESCE(SUM(amount),0) FROM payments WHERE reservation_id = ?', [$res['id']]); ?>
    <?php if ($just_booked): ?>
        <div class="alert alert-success"><b>Thank you! Your booking was received.</b> Please save your reference number <b><?= e($res['ref_no']) ?></b>.
            The front desk will contact you to confirm. A <?= (int)setting('downpayment_pct') ?>% down payment (<?= peso($res['room_total'] * setting('downpayment_pct') / 100) ?>) is required.</div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <div><div class="text-muted small">Booking Reference</div><h3><?= e($res['ref_no']) ?></h3></div>
                <span class="badge bg-<?= status_color($res['status']) ?> fs-6"><?= e($res['status']) ?></span>
            </div>
            <table class="table mt-3 mb-0">
                <tr><td>Guest</td><td class="fw-semibold"><?= e($res['guest_name']) ?></td></tr>
                <tr><td>Room</td><td><?= e($res['type']) ?></td></tr>
                <tr><td>Check-in</td><td><?= date('l, F d, Y', strtotime($res['check_in'])) ?> (from <?= e(setting('check_in_time')) ?>)</td></tr>
                <tr><td>Check-out</td><td><?= date('l, F d, Y', strtotime($res['check_out'])) ?> (until <?= e(setting('check_out_time')) ?>)</td></tr>
                <tr><td>Guests</td><td><?= $res['adults'] ?> adult(s)<?= $res['children'] ? ", {$res['children']} child(ren)" : '' ?></td></tr>
                <tr><td>Room Total</td><td><?= $res['nights'] ?> night(s) × <?= peso($res['rate']) ?> = <b><?= peso($res['room_total']) ?></b></td></tr>
                <tr><td>Amount Paid</td><td><?= peso($paid) ?></td></tr>
                <?php if ($res['special_requests']): ?><tr><td>Requests</td><td><?= e($res['special_requests']) ?></td></tr><?php endif; ?>
            </table>
            <p class="small text-muted mt-3 mb-0">To change or cancel, please call <?= e(setting('hotel_phone')) ?> and give your reference number.</p>
        </div>
    </div>
<?php endif; ?>
</div><script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script></body></html>
