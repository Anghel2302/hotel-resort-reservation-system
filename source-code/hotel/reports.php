<?php
/* Revenue, collections and occupancy for a date range */
require_once 'includes/auth.php';
require_role('Front Desk');
$page_title = 'Reports';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-t');
$days = max(1, (int)round((strtotime($to) - strtotime($from)) / 86400) + 1);
$rooms = db_value("SELECT COUNT(*) FROM rooms WHERE status = 'Available'");

// room-nights sold inside the range (stays that are not cancelled / no-show)
$stays = db_all("SELECT check_in, check_out, rate, room_type_id, source FROM reservations
                  WHERE status IN ('Confirmed','Checked In','Checked Out') AND check_in <= ? AND check_out > ?", [$to, $from]);
$nights_sold = 0; $room_revenue = 0;
foreach ($stays as $s) {
    $a = max(strtotime($s['check_in']), strtotime($from));
    $b = min(strtotime($s['check_out']), strtotime($to . ' +1 day'));
    $n = max(0, (int)round(($b - $a) / 86400));
    $nights_sold += $n;
    $room_revenue += $n * $s['rate'];
}
$occupancy = $rooms ? round($nights_sold / ($rooms * $days) * 100, 1) : 0;
$other = db_value('SELECT COALESCE(SUM(amount),0) FROM charges WHERE DATE(created_at) BETWEEN ? AND ?', [$from, $to]);
$collected = db_all('SELECT method, SUM(amount) AS total, COUNT(*) AS n FROM payments WHERE DATE(paid_at) BETWEEN ? AND ? GROUP BY method', [$from, $to]);
$by_type = db_all("SELECT t.name, COUNT(r.id) AS n, COALESCE(SUM(r.room_total),0) AS total FROM room_types t
                    LEFT JOIN reservations r ON r.room_type_id = t.id AND r.status IN ('Confirmed','Checked In','Checked Out') AND r.check_in BETWEEN ? AND ?
                   GROUP BY t.id, t.name ORDER BY t.rate", [$from, $to]);
$by_status = db_all('SELECT status, COUNT(*) AS n FROM reservations WHERE check_in BETWEEN ? AND ? GROUP BY status', [$from, $to]);
$by_source = db_all("SELECT source, COUNT(*) AS n FROM reservations WHERE check_in BETWEEN ? AND ? AND status NOT IN ('Cancelled') GROUP BY source", [$from, $to]);

include 'includes/header.php';
?>
<form class="row g-2 align-items-end mb-3 d-print-none">
    <div class="col-auto"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-auto"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-arrow-repeat"></i> Generate</button></div>
    <div class="col-auto"><button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print</button></div>
</form>
<div class="text-center mb-3">
    <h4 class="mb-0"><?= e(setting('system_name')) ?></h4>
    <div>Revenue & Occupancy Report · <?= nice_date($from) ?> to <?= nice_date($to) ?></div>
</div>
<div class="row g-3 mb-3">
    <?php foreach ([['Occupancy Rate', "$occupancy%"], ['Room-Nights Sold', "$nights_sold / " . ($rooms * $days)], ['Room Revenue', peso($room_revenue)], ['Other Charges', peso($other)]] as $c): ?>
        <div class="col-md-3"><div class="card p-3"><div class="small text-muted"><?= $c[0] ?></div><h4 class="m-0"><?= $c[1] ?></h4></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Bookings per Room Type (arrivals in range)</div>
            <table class="table mb-0">
                <thead><tr><th>Room Type</th><th class="text-center">Bookings</th><th class="text-end">Room Total</th></tr></thead>
                <tbody><?php foreach ($by_type as $t): ?><tr><td><?= e($t['name']) ?></td><td class="text-center"><?= $t['n'] ?></td><td class="text-end"><?= peso($t['total']) ?></td></tr><?php endforeach; ?></tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Booking Source</div>
            <ul class="list-group list-group-flush"><?php foreach ($by_source as $s): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($s['source']) ?></span><b><?= $s['n'] ?></b></li><?php endforeach; ?></ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Collections by Payment Method</div>
            <table class="table mb-0">
                <tbody>
                <?php $t = 0; foreach ($collected as $c): $t += $c['total']; ?><tr><td><?= e($c['method']) ?> (<?= $c['n'] ?>)</td><td class="text-end"><?= peso($c['total']) ?></td></tr><?php endforeach; ?>
                <tr class="fw-bold"><td>Total Collected</td><td class="text-end"><?= peso($t) ?></td></tr>
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Bookings by Status</div>
            <ul class="list-group list-group-flush"><?php foreach ($by_status as $s): ?><li class="list-group-item d-flex justify-content-between"><span><?= e($s['status']) ?></span><b><?= $s['n'] ?></b></li><?php endforeach; ?></ul>
        </div>
    </div>
</div>
<p class="text-muted small mt-3">Occupancy = room-nights sold ÷ (available rooms × days). Generated by <?= e($_SESSION['fullname']) ?> on <?= date('M d, Y h:i A') ?></p>
<?php include 'includes/footer.php'; ?>
