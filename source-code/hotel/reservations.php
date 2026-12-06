<?php
/* All reservations with status filter */
require_once 'includes/auth.php';
require_role('Front Desk');
$page_title = 'Reservations';

$status = $_GET['status'] ?? 'Active';
$where = match ($status) {
    'Active' => "r.status IN ('Pending','Confirmed','Checked In')",
    'Pending', 'Confirmed', 'Checked In', 'Checked Out', 'Cancelled', 'No-show' => 'r.status = ' . $pdo->quote($status),
    default => '1',
};
$rows = db_all("SELECT r.*, t.name AS type, rm.room_no,
                       r.room_total + (SELECT COALESCE(SUM(amount),0) FROM charges c WHERE c.reservation_id = r.id)
                       - (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.reservation_id = r.id) AS balance
                  FROM reservations r JOIN room_types t ON t.id = r.room_type_id LEFT JOIN rooms rm ON rm.id = r.room_id
                 WHERE $where ORDER BY r.check_in, r.id");
include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white d-flex flex-wrap gap-2 justify-content-between">
        <div class="btn-group flex-wrap">
            <?php foreach (['Active', 'Pending', 'Confirmed', 'Checked In', 'Checked Out', 'Cancelled', 'No-show', 'All'] as $s): ?>
                <a href="?status=<?= urlencode($s) ?>" class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $s ?></a>
            <?php endforeach; ?>
        </div>
        <input type="text" id="tableSearch" class="form-control form-control-sm" style="max-width:240px" placeholder="Search name or reference...">
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 searchable">
            <thead><tr><th>Reference</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th class="text-end">Balance</th><th>Source</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['ref_no']) ?></td>
                    <td class="fw-semibold"><?= e($r['guest_name']) ?><br><small class="text-muted"><?= e($r['phone']) ?></small></td>
                    <td><?= e($r['type']) ?><?= $r['room_no'] ? '<br><small>Room ' . e($r['room_no']) . '</small>' : '' ?></td>
                    <td><?= nice_date($r['check_in']) ?></td>
                    <td><?= nice_date($r['check_out']) ?></td>
                    <td class="text-end <?= $r['balance'] > 0 ? 'text-danger' : '' ?>"><?= peso($r['balance']) ?></td>
                    <td class="small"><?= e($r['source']) ?></td>
                    <td><?= badge($r['status'], status_color($r['status'])) ?></td>
                    <td><a href="reservation.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted">No reservations.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
