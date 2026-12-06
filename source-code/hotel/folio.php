<?php
/* Printable guest folio (statement of account) */
require_once 'includes/auth.php';
require_role('Front Desk');

$res = db_one('SELECT r.*, t.name AS type, rm.room_no FROM reservations r JOIN room_types t ON t.id = r.room_type_id
                 LEFT JOIN rooms rm ON rm.id = r.room_id WHERE r.id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$res) { flash('danger', 'Reservation not found.'); redirect('reservations.php'); }
$charges = db_all('SELECT * FROM charges WHERE reservation_id = ? ORDER BY id', [$res['id']]);
$payments = db_all('SELECT * FROM payments WHERE reservation_id = ? ORDER BY id', [$res['id']]);
$f = folio_totals($res);

$page_title = 'Guest Folio';
include 'includes/header.php';
?>
<div class="d-print-none mb-3 d-flex gap-2">
    <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print</button>
    <a href="reservation.php?id=<?= $res['id'] ?>" class="btn btn-light">Back</a>
</div>
<div class="card printable mx-auto" style="max-width:750px">
    <div class="card-body p-4">
        <div class="text-center mb-3">
            <h4 class="mb-0"><?= e(setting('system_name')) ?></h4>
            <div class="small"><?= e(setting('hotel_address')) ?> · <?= e(setting('hotel_phone')) ?></div>
            <h5 class="mt-3">GUEST FOLIO</h5>
        </div>
        <table class="table table-sm table-borderless">
            <tr><td>Guest</td><td class="fw-semibold"><?= e($res['guest_name']) ?></td><td>Reference</td><td><?= e($res['ref_no']) ?></td></tr>
            <tr><td>Room</td><td><?= e($res['type']) ?> <?= $res['room_no'] ? '#' . e($res['room_no']) : '' ?></td><td>Status</td><td><?= e($res['status']) ?></td></tr>
            <tr><td>Arrival</td><td><?= nice_date($res['check_in']) ?></td><td>Departure</td><td><?= nice_date($res['check_out']) ?></td></tr>
        </table>
        <table class="table table-sm table-bordered">
            <thead><tr><th>Description</th><th class="text-end">Charges</th><th class="text-end">Payments</th></tr></thead>
            <tbody>
                <tr><td>Room – <?= $res['nights'] ?> night(s) × <?= number_format($res['rate'], 2) ?></td><td class="text-end"><?= number_format($res['room_total'], 2) ?></td><td></td></tr>
                <?php foreach ($charges as $c): ?><tr><td><?= e($c['description']) ?></td><td class="text-end"><?= number_format($c['amount'], 2) ?></td><td></td></tr><?php endforeach; ?>
                <?php foreach ($payments as $p): ?><tr><td><?= nice_date($p['paid_at']) ?> – <?= e($p['method']) ?> <?= e($p['reference']) ?></td><td></td><td class="text-end"><?= number_format($p['amount'], 2) ?></td></tr><?php endforeach; ?>
                <tr class="fw-bold"><td>Totals</td><td class="text-end"><?= number_format($f['total'], 2) ?></td><td class="text-end"><?= number_format($f['paid'], 2) ?></td></tr>
                <tr class="fw-bold fs-5"><td>Balance Due</td><td colspan="2" class="text-end"><?= peso($f['balance']) ?></td></tr>
            </tbody>
        </table>
        <div class="row mt-5 small text-center">
            <div class="col-6"><div class="border-top mx-4">Front Desk</div></div>
            <div class="col-6"><div class="border-top mx-4">Guest Signature</div></div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
