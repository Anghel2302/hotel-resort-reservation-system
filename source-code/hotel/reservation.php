<?php
/*
 * One reservation from booking to check-out:
 * Pending -> Confirmed -> Checked In (room assigned) -> Checked Out
 * (or Cancelled / No-show). Charges and payments are added here.
 */
require_once 'includes/auth.php';
require_role('Front Desk');

$res = db_one('SELECT r.*, t.name AS type, t.capacity, rm.room_no FROM reservations r JOIN room_types t ON t.id = r.room_type_id
                 LEFT JOIN rooms rm ON rm.id = r.room_id WHERE r.id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$res) { flash('danger', 'Reservation not found.'); redirect('reservations.php'); }
$id = $res['id'];
$back = "reservation.php?id=$id";
$f = folio_totals($res);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $s = $res['status'];

    if ($action === 'confirm' && $s === 'Pending') {
        if (rooms_available($res['room_type_id'], $res['check_in'], $res['check_out'], $id) < 1) {
            flash('danger', 'No more rooms of this type are free for these dates.');
        } else {
            db_run("UPDATE reservations SET status = 'Confirmed' WHERE id = ?", [$id]);
            flash('success', 'Booking confirmed.');
        }
    } elseif (in_array($action, ['cancel', 'noshow']) && in_array($s, ['Pending', 'Confirmed'])) {
        $new = $action === 'cancel' ? 'Cancelled' : 'No-show';
        db_run('UPDATE reservations SET status = ? WHERE id = ?', [$new, $id]);
        flash('success', "Booking marked $new. The room is free again.");
    } elseif ($action === 'checkin' && in_array($s, ['Pending', 'Confirmed'])) {
        $room = (int)$_POST['room_id'];
        $free = array_column(free_rooms($res['room_type_id'], $res['check_in'], $res['check_out'], $id), 'id');
        if ($res['check_in'] > date('Y-m-d')) {
            flash('danger', 'Check-in is only allowed on or after the arrival date (' . nice_date($res['check_in']) . ').');
        } elseif (!in_array($room, $free)) {
            flash('danger', 'That room is not free for these dates. Choose another room.');
        } else {
            db_run("UPDATE reservations SET status = 'Checked In', room_id = ? WHERE id = ?", [$room, $id]);
            flash('success', 'Guest checked in.');
        }
    } elseif ($action === 'charge' && in_array($s, ['Confirmed', 'Checked In'])) {
        $desc = trim($_POST['description']);
        $amt = round((float)$_POST['amount'], 2);
        if ($desc === '' || $amt <= 0) flash('danger', 'Enter a description and an amount greater than zero.');
        else {
            db_run('INSERT INTO charges (reservation_id, description, amount, user_id) VALUES (?,?,?,?)', [$id, $desc, $amt, $_SESSION['user_id']]);
            flash('success', 'Charge added.');
        }
    } elseif ($action === 'pay' && in_array($s, ['Pending', 'Confirmed', 'Checked In'])) {
        $amt = round((float)$_POST['amount'], 2);
        $method = in_array($_POST['method'], ['Cash', 'GCash', 'Card', 'Bank Transfer']) ? $_POST['method'] : 'Cash';
        $ref = trim($_POST['reference']);
        if ($amt <= 0 || $amt > $f['balance']) flash('danger', 'Amount must be more than zero and not more than the balance of ' . peso($f['balance']) . '.');
        elseif ($method !== 'Cash' && $ref === '') flash('danger', 'Enter the reference number for ' . $method . ' payments.');
        else {
            db_run('INSERT INTO payments (reservation_id, amount, method, reference, user_id) VALUES (?,?,?,?,?)', [$id, $amt, $method, $ref ?: null, $_SESSION['user_id']]);
            flash('success', 'Payment of ' . peso($amt) . ' recorded.');
        }
    } elseif ($action === 'checkout' && $s === 'Checked In') {
        if ($f['balance'] > 0) flash('danger', 'The guest still has a balance of ' . peso($f['balance']) . '. Receive payment before check-out.');
        else {
            db_run("UPDATE reservations SET status = 'Checked Out' WHERE id = ?", [$id]);
            flash('success', 'Guest checked out. Thank you!');
        }
    } else {
        flash('danger', 'That action is not allowed for a ' . $s . ' booking.');
    }
    audit("Reservation {$res['ref_no']}: $action");
    redirect($back);
}

$charges = db_all('SELECT c.*, u.fullname FROM charges c LEFT JOIN users u ON u.id = c.user_id WHERE c.reservation_id = ? ORDER BY c.id', [$id]);
$payments = db_all('SELECT p.*, u.fullname FROM payments p LEFT JOIN users u ON u.id = p.user_id WHERE p.reservation_id = ? ORDER BY p.id', [$id]);
$rooms = in_array($res['status'], ['Pending', 'Confirmed']) ? free_rooms($res['room_type_id'], $res['check_in'], $res['check_out'], $id) : [];
$down = round($res['room_total'] * setting('downpayment_pct') / 100, 2);
$s = $res['status'];

$page_title = 'Reservation ' . $res['ref_no'];
include 'includes/header.php';
function action_btn($action, $label, $class, $confirm = '')
{
    echo '<form method="post" class="d-inline' . ($confirm ? ' confirm-delete" data-confirm="' . e($confirm) : '') . '">' . csrf_field()
       . '<input type="hidden" name="action" value="' . $action . '"><button class="btn ' . $class . '">' . $label . '</button></form> ';
}
?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <h4 class="mb-0"><?= e($res['guest_name']) ?></h4>
                    <span class="badge bg-<?= status_color($s) ?> fs-6 align-self-start"><?= e($s) ?></span>
                </div>
                <div class="text-muted mb-3"><?= e($res['ref_no']) ?> · <?= e($res['source']) ?> · booked <?= nice_date($res['created_at']) ?></div>
                <table class="table table-sm mb-3">
                    <tr><td>Room Type</td><td><?= e($res['type']) ?><?= $res['room_no'] ? ' · <b>Room ' . e($res['room_no']) . '</b>' : '' ?></td></tr>
                    <tr><td>Stay</td><td><?= nice_date($res['check_in']) ?> → <?= nice_date($res['check_out']) ?> (<?= $res['nights'] ?> night/s)</td></tr>
                    <tr><td>Guests</td><td><?= $res['adults'] ?> adult(s), <?= $res['children'] ?> child(ren)</td></tr>
                    <tr><td>Contact</td><td><?= e($res['phone']) ?><br><?= e($res['email']) ?></td></tr>
                    <?php if ($res['special_requests']): ?><tr><td>Requests</td><td><?= e($res['special_requests']) ?></td></tr><?php endif; ?>
                </table>
                <?php if ($s === 'Pending'): ?>
                    <div class="small text-muted mb-2">Down payment to confirm: <?= peso($down) ?> (<?= (int)setting('downpayment_pct') ?>%)</div>
                    <?php action_btn('confirm', '<i class="bi bi-check2"></i> Confirm', 'btn-primary'); ?>
                <?php endif; ?>
                <?php if (in_array($s, ['Pending', 'Confirmed'])): ?>
                    <?php action_btn('cancel', 'Cancel Booking', 'btn-outline-danger', 'Cancel this booking?'); ?>
                    <?php if ($res['check_in'] <= date('Y-m-d')) action_btn('noshow', 'No-show', 'btn-outline-secondary', 'Mark as no-show?'); ?>
                <?php endif; ?>
                <a href="folio.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Folio</a>
            </div>
        </div>
        <?php if (in_array($s, ['Pending', 'Confirmed'])): ?>
            <div class="card">
                <div class="card-header bg-white fw-semibold">Check-in</div>
                <form method="post" class="card-body d-flex gap-2">
                    <?= csrf_field() ?><input type="hidden" name="action" value="checkin">
                    <select name="room_id" class="form-select" required>
                        <option value="">— Assign room —</option>
                        <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>">Room <?= e($r['room_no']) ?></option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-success text-nowrap" <?= $res['check_in'] > date('Y-m-d') ? 'disabled title="Arrival date not yet"' : '' ?>><i class="bi bi-door-open"></i> Check In</button>
                </form>
                <?php if (!$rooms): ?><div class="card-footer bg-white small text-danger">No free <?= e($res['type']) ?> rooms right now.</div><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($s === 'Checked In'): ?>
            <div class="card"><div class="card-body">
                <?php action_btn('checkout', '<i class="bi bi-door-closed"></i> Check Out', 'btn-dark btn-lg w-100', 'Check out this guest?'); ?>
                <?php if ($f['balance'] > 0): ?><div class="small text-danger mt-2">Balance must be paid before check-out.</div><?php endif; ?>
            </div></div>
        <?php endif; ?>
    </div>
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Folio</div>
            <table class="table mb-0">
                <tr><td>Room: <?= $res['nights'] ?> night(s) × <?= peso($res['rate']) ?></td><td class="text-end"><?= peso($res['room_total']) ?></td></tr>
                <?php foreach ($charges as $c): ?><tr><td><?= e($c['description']) ?> <small class="text-muted"><?= nice_date($c['created_at']) ?></small></td><td class="text-end"><?= peso($c['amount']) ?></td></tr><?php endforeach; ?>
                <tr class="fw-bold"><td>Total</td><td class="text-end"><?= peso($f['total']) ?></td></tr>
                <?php foreach ($payments as $p): ?><tr class="text-success"><td>Payment – <?= e($p['method']) ?><?= $p['reference'] ? ' #' . e($p['reference']) : '' ?> <small class="text-muted"><?= nice_date($p['paid_at']) ?></small></td><td class="text-end">-<?= peso($p['amount']) ?></td></tr><?php endforeach; ?>
                <tr class="fw-bold fs-5 <?= $f['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><td>Balance</td><td class="text-end"><?= peso($f['balance']) ?></td></tr>
            </table>
        </div>
        <div class="row g-3">
            <?php if (in_array($s, ['Confirmed', 'Checked In'])): ?>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white fw-semibold">Add Charge</div>
                    <form method="post" class="card-body">
                        <?= csrf_field() ?><input type="hidden" name="action" value="charge">
                        <input name="description" class="form-control mb-2" placeholder="Extra bed, meals, tour..." required>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control mb-2" placeholder="Amount" required>
                        <button class="btn btn-outline-primary w-100">Add Charge</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            <?php if (in_array($s, ['Pending', 'Confirmed', 'Checked In']) && $f['balance'] > 0): ?>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white fw-semibold">Receive Payment</div>
                    <form method="post" class="card-body">
                        <?= csrf_field() ?><input type="hidden" name="action" value="pay">
                        <div class="d-flex gap-2 mb-2">
                            <select name="method" class="form-select"><option>Cash</option><option>GCash</option><option>Card</option><option>Bank Transfer</option></select>
                            <input type="number" step="0.01" min="1" max="<?= $f['balance'] ?>" name="amount" class="form-control" placeholder="Amount" required>
                        </div>
                        <input name="reference" class="form-control mb-2" placeholder="Reference no. (GCash/card/bank)">
                        <button class="btn btn-success w-100">Save Payment</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
