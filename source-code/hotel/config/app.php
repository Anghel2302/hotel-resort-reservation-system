<?php
/*
 * System configuration: name, colors, menu, roles, settings and the
 * simple record screens handled by manage.php. Also the availability rules.
 */
$APP = [
    'name'    => 'Hotel Reservation System',
    'tagline' => 'Staff Login',
    'icon'    => 'building',
    'color'   => '#1e3a5f',
    'color2'  => '#c2410c',
    'roles'   => ['Admin', 'Front Desk'],
    'public_links' => [['book.php', 'Book a Room (guests)'], ['booking.php', 'Check My Booking (guests)']],
    'menu'    => [
        ['dashboard.php', 'speedometer2', 'Dashboard'],
        ['reservations.php', 'journal-bookmark', 'Reservations', ['Front Desk']],
        ['book.php', 'plus-circle', 'New Booking', ['Front Desk']],
        ['availability.php', 'calendar-week', 'Availability', ['Front Desk']],
        ['reports.php', 'bar-chart', 'Reports', ['Front Desk']],
        'Setup',
        ['manage.php?e=rooms', 'door-closed', 'Rooms', ['Admin']],
        ['manage.php?e=room_types', 'grid', 'Room Types & Rates', ['Admin']],
    ],
    'settings' => [
        'system_name'     => ['label' => 'Hotel / Resort Name'],
        'hotel_phone'     => ['label' => 'Phone'],
        'hotel_address'   => ['label' => 'Address', 'col' => 12],
        'check_in_time'   => ['label' => 'Check-in Time', 'col' => 4],
        'check_out_time'  => ['label' => 'Check-out Time', 'col' => 4],
        'downpayment_pct' => ['label' => 'Down Payment to Confirm (%)', 'type' => 'number', 'col' => 4],
    ],
];

$ENTITIES = [
    'room_types' => [
        'table' => 'room_types', 'title' => 'Room Types & Rates', 'singular' => 'Room Type', 'roles' => ['Admin'],
        'order' => 'rate', 'delete_check' => ['rooms' => 'room_type_id', 'reservations' => 'room_type_id'],
        'fields' => [
            'name'        => ['label' => 'Name', 'required' => true, 'unique' => true, 'list' => true, 'col' => 6],
            'capacity'    => ['label' => 'Max Guests', 'type' => 'number', 'required' => true, 'min' => 1, 'list' => true, 'col' => 3],
            'rate'        => ['label' => 'Rate per Night', 'type' => 'decimal', 'required' => true, 'min' => 1, 'money' => true, 'list' => true, 'col' => 3],
            'description' => ['label' => 'Description (shown to guests)', 'type' => 'textarea', 'list' => true, 'col' => 12],
        ],
    ],
    'rooms' => [
        'table' => 'rooms', 'title' => 'Rooms', 'singular' => 'Room', 'roles' => ['Admin'],
        'order' => 'room_no', 'delete_check' => ['reservations' => 'room_id'],
        'fields' => [
            'room_no'      => ['label' => 'Room No.', 'required' => true, 'unique' => true, 'list' => true, 'col' => 4],
            'room_type_id' => ['label' => 'Room Type', 'type' => 'select', 'sql' => 'SELECT id, name AS label FROM room_types ORDER BY rate', 'required' => true, 'list' => true, 'col' => 4],
            'status'       => ['label' => 'Status', 'type' => 'select', 'options' => ['Available', 'Maintenance'], 'default' => 'Available', 'list' => true, 'col' => 4,
                               'badges' => ['Available' => 'success', 'Maintenance' => 'warning']],
        ],
    ],
];

/*
 * AVAILABILITY RULES
 * Two stays overlap when: existing.check_in < new.check_out AND existing.check_out > new.check_in
 * (a guest may check in on the same day another guest checks out).
 * Pending, Confirmed and Checked In bookings hold a room.
 */
const HOLDING = "('Pending','Confirmed','Checked In')";

/* How many rooms of a type are still free for the dates */
function rooms_available($type_id, $in, $out, $exclude_id = 0)
{
    $rooms = db_value("SELECT COUNT(*) FROM rooms WHERE room_type_id = ? AND status = 'Available'", [$type_id]);
    $booked = db_value("SELECT COUNT(*) FROM reservations WHERE room_type_id = ? AND status IN " . HOLDING . "
                         AND check_in < ? AND check_out > ? AND id <> ?", [$type_id, $out, $in, $exclude_id]);
    return max(0, $rooms - $booked);
}

/* Actual rooms that can be assigned at check-in (not occupied by another checked-in guest) */
function free_rooms($type_id, $in, $out, $exclude_id = 0)
{
    return db_all("SELECT r.* FROM rooms r WHERE r.room_type_id = ? AND r.status = 'Available'
                     AND NOT EXISTS (SELECT 1 FROM reservations x WHERE x.room_id = r.id AND x.status = 'Checked In'
                                      AND x.check_in < ? AND x.check_out > ? AND x.id <> ?)
                   ORDER BY r.room_no", [$type_id, $out, $in, $exclude_id]);
}

/* Charges, payments and balance of a reservation */
function folio_totals($res)
{
    $charges = (float)db_value('SELECT COALESCE(SUM(amount),0) FROM charges WHERE reservation_id = ?', [$res['id']]);
    $paid = (float)db_value('SELECT COALESCE(SUM(amount),0) FROM payments WHERE reservation_id = ?', [$res['id']]);
    $total = $res['room_total'] + $charges;
    return ['charges' => $charges, 'total' => $total, 'paid' => $paid, 'balance' => round($total - $paid, 2)];
}

function status_color($s)
{
    return ['Pending' => 'warning', 'Confirmed' => 'primary', 'Checked In' => 'success', 'Checked Out' => 'secondary', 'Cancelled' => 'dark', 'No-show' => 'danger'][$s] ?? 'secondary';
}
