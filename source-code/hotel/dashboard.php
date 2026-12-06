<?php
require_once 'includes/auth.php';
$page_title = 'Dashboard';
$today = date('Y-m-d');

$arrivals = db_all("SELECT r.*, t.name AS type FROM reservations r JOIN room_types t ON t.id = r.room_type_id
                     WHERE r.check_in = ? AND r.status IN ('Pending','Confirmed') ORDER BY r.guest_name", [$today]);
$departures = db_all("SELECT r.*, rm.room_no FROM reservations r LEFT JOIN rooms rm ON rm.id = r.room_id
                       WHERE r.check_out <= ? AND r.status = 'Checked In' ORDER BY r.check_out", [$today]);
$inhouse = db_value("SELECT COUNT(*) FROM reservations WHERE status = 'Checked In'");
$pending = db_all("SELECT r.*, t.name AS type FROM reservations r JOIN room_types t ON t.id = r.room_type_id WHERE r.status = 'Pending' ORDER BY r.created_at");
$rooms = db_value("SELECT COUNT(*) FROM rooms WHERE status = 'Available'");
$tonight = db_value("SELECT COUNT(*) FROM reservations WHERE status IN ('Pending','Confirmed','Checked In') AND check_in <= ? AND check_out > ?", [$today, $today]);
$occ = $rooms ? round(min($tonight, $rooms) / $rooms * 100) : 0;
$month = db_value("SELECT COALESCE(SUM(amount),0) FROM payments WHERE YEAR(paid_at) = YEAR(CURDATE()) AND MONTH(paid_at) = MONTH(CURDATE())");

include 'includes/header.php';
$cards = [
    ['Occupancy Tonight', "$occ%", 'pie-chart', 'primary'],
    ['Guests In-House', $inhouse, 'people', 'success'],
    ['Pending Bookings', count($pending), 'hourglass-split', 'warning'],
    ['Collections This Month', peso($month), 'cash-coin', 'info'],
];
function res_list($rows, $empty, $extra)
{
    echo '<ul class="list-group list-group-flush">';
    foreach ($rows as $r) {
        echo '<li class="list-group-item d-flex justify-content-between align-items-center"><span><b>' . e($r['guest_name']) . '</b><br><small class="text-muted">'
           . e($r['ref_no']) . ' · ' . $extra($r) . '</small></span><a href="reservation.php?id=' . $r['id'] . '" class="btn btn-sm btn-outline-primary">Open</a></li>';
    }
    if (!$rows) echo '<li class="list-group-item text-muted">' . $empty . '</li>';
    echo '</ul>';
}
?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as $c): ?>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card bg-<?= $c[3] ?> p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="small text-uppercase"><?= $c[0] ?></div><h3><?= $c[1] ?></h3></div>
                <i class="bi bi-<?= $c[2] ?> icon"></i>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white fw-semibold"><i class="bi bi-box-arrow-in-right"></i> Arrivals Today</div>
        <?php res_list($arrivals, 'No arrivals today.', fn($r) => e($r['type']) . ' · ' . e($r['status'])); ?></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white fw-semibold"><i class="bi bi-box-arrow-right"></i> Departures Due</div>
        <?php res_list($departures, 'No departures due.', fn($r) => 'Room ' . e($r['room_no']) . ' · out ' . nice_date($r['check_out'])); ?></div></div>
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white fw-semibold"><i class="bi bi-hourglass-split"></i> Pending Online Bookings</div>
        <?php res_list($pending, 'No pending bookings.', fn($r) => e($r['type']) . ' · ' . nice_date($r['check_in'])); ?></div></div>
</div>
<?php include 'includes/footer.php'; ?>
