<?php
$page_title = 'My Bookings - Vehicle Rental';
$current_page = 'my-bookings';
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT b.*, v.name as vehicle_name FROM bookings b JOIN vehicles v ON b.vehicle_id = v.id WHERE b.user_id = ? ORDER BY b.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$now = new DateTime();
foreach ($bookings as &$booking) {
    if ($booking['booking_status'] !== 'confirmed') {
        continue;
    }
    $end = bookingOccupiedUntil($booking['start_date'], $booking['end_date']);
    if (!$end || $end >= $now) {
        continue;
    }

    $booking_id = (int)$booking['id'];
    $vehicle_id = (int)$booking['vehicle_id'];
    $upd = $conn->prepare("UPDATE bookings SET booking_status = 'completed', updated_at = NOW() WHERE id = ? AND user_id = ? AND booking_status = 'confirmed'");
    $upd->bind_param("ii", $booking_id, $user_id);
    $upd->execute();
    $upd->close();

    $check = $conn->prepare("SELECT COUNT(*) AS cnt FROM bookings WHERE vehicle_id = ? AND id != ? AND booking_status IN ('pending', 'confirmed')");
    $check->bind_param("ii", $vehicle_id, $booking_id);
    $check->execute();
    $stillBooked = (int)$check->get_result()->fetch_assoc()['cnt'];
    $check->close();

    if ($stillBooked === 0) {
        $updVeh = $conn->prepare("UPDATE vehicles SET status = 'available', updated_at = NOW() WHERE id = ? AND status = 'rented'");
        $updVeh->bind_param("i", $vehicle_id);
        $updVeh->execute();
        $updVeh->close();
    }

    $booking['booking_status'] = 'completed';
}
unset($booking);

require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="page-header mb-4">
        <h1>My Bookings</h1>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (count($bookings) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>S.N.</th>
                                <th>Vehicle</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Days</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Remark</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $sn = 1; foreach ($bookings as $b): ?>
                                <tr>
                                    <td><?php echo $sn++; ?></td>
                                    <td><?php echo sanitize($b['vehicle_name']); ?></td>
                                    <td><?php echo sanitize(formatBookingWhen($b['start_date'])); ?></td>
                                    <td><?php echo sanitize(formatBookingWhen($b['end_date'])); ?></td>
                                    <td><?php echo $b['rental_days']; ?></td>
                                    <td><?php echo formatCurrency($b['total_amount']); ?></td>
                                    <td><span class="badge <?php echo getStatusBadgeClass($b['booking_status']); ?>"><?php echo $b['booking_status'] === 'confirmed' ? 'Approved' : ucfirst($b['booking_status']); ?></span></td>
                                    <td><?php echo sanitize(bookingRemark($b, $now)); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <p class="text-muted">You have no bookings yet.</p>
                    <a href="index.php" class="btn btn-primary">Browse Vehicles</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
