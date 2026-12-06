<?php
/* 14-day availability calendar: free rooms per room type per night */
require_once 'includes/auth.php';
require_role('Front Desk');
$page_title = 'Availability';

$start = $_GET['start'] ?? date('Y-m-d');
if (!strtotime($start)) $start = date('Y-m-d');
$days = [];
for ($i = 0; $i < 14; $i++) $days[] = date('Y-m-d', strtotime("$start +$i days"));
$types = db_all('SELECT * FROM room_types ORDER BY rate');
$rooms = db_all("SELECT r.*, t.name AS type FROM rooms r JOIN room_types t ON t.id = r.room_type_id ORDER BY t.rate, r.room_no");
$occupied = db_all("SELECT room_id, guest_name, check_in, check_out FROM reservations WHERE status = 'Checked In' AND room_id IS NOT NULL");

include 'includes/header.php';
?>
<form class="d-flex gap-2 mb-3">
    <a href="?start=<?= date('Y-m-d', strtotime("$start -14 days")) ?>" class="btn btn-outline-secondary">&laquo;</a>
    <input type="date" name="start" class="form-control" style="max-width:180px" value="<?= e($start) ?>" onchange="this.form.submit()">
    <a href="?start=<?= date('Y-m-d', strtotime("$start +14 days")) ?>" class="btn btn-outline-secondary">&raquo;</a>
</form>
<div class="card mb-3">
    <div class="card-header bg-white fw-semibold">Free rooms per night (bookings + in-house guests counted)</div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered text-center mb-0">
            <thead><tr><th class="text-start">Room Type</th><?php foreach ($days as $d): ?><th class="small"><?= date('D', strtotime($d)) ?><br><?= date('M j', strtotime($d)) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($types as $t): ?>
                <tr><td class="text-start fw-semibold"><?= e($t['name']) ?></td>
                    <?php foreach ($days as $d):
                        $free = rooms_available($t['id'], $d, date('Y-m-d', strtotime("$d +1 day"))); ?>
                        <td class="<?= $free ? 'table-success' : 'table-danger' ?>"><?= $free ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-header bg-white fw-semibold">Rooms with guests checked in</div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered text-center mb-0">
            <thead><tr><th class="text-start">Room</th><?php foreach ($days as $d): ?><th class="small"><?= date('M j', strtotime($d)) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($rooms as $r): ?>
                <tr><td class="text-start"><?= e($r['room_no']) ?> <small class="text-muted"><?= e($r['type']) ?></small></td>
                    <?php foreach ($days as $d):
                        $guest = '';
                        foreach ($occupied as $o) if ($o['room_id'] == $r['id'] && $o['check_in'] <= $d && $o['check_out'] > $d) $guest = $o['guest_name'];
                        if ($r['status'] === 'Maintenance') echo '<td class="table-warning small">Maint.</td>';
                        elseif ($guest) echo '<td class="table-primary small" title="' . e($guest) . '">' . e(strtok($guest, ' ')) . '</td>';
                        else echo '<td></td>';
                    endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
