<?php
$page_title = 'Bookings Management - Admin';
$current_page = 'bookings';
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['action'])) {
    $booking_id = (int)$_POST['booking_id'];
    $action = $_POST['action'];
    
    if (!in_array($action, ['confirm', 'complete', 'cancel'], true)) {
        setFlash('error', 'Invalid action.');
        redirect('bookings.php');
    }
    
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($booking) {
        $vehicle_id = $booking['vehicle_id'];
        
        if ($action === 'confirm') {
            $upd = $conn->prepare("UPDATE bookings SET booking_status='confirmed', updated_at=NOW() WHERE id=?");
            $upd->bind_param("i", $booking_id);
            $upd->execute();
            $upd->close();
            setFlash('success', 'Booking approved.');
        } 
        elseif ($action === 'complete') {
            $upd = $conn->prepare("UPDATE bookings SET booking_status='completed', updated_at=NOW() WHERE id=?");
            $upd->bind_param("i", $booking_id);
            $upd->execute();
            $upd->close();
            
            $updVeh = $conn->prepare("UPDATE vehicles SET status='available' WHERE id=?");
            $updVeh->bind_param("i", $vehicle_id);
            $updVeh->execute();
            $updVeh->close();
            
            setFlash('success', 'Booking marked as completed.');
        }
        elseif ($action === 'cancel') {
            $upd = $conn->prepare("UPDATE bookings SET booking_status='cancelled', updated_at=NOW() WHERE id=?");
            $upd->bind_param("i", $booking_id);
            $upd->execute();
            $upd->close();
            
            $updVeh = $conn->prepare("UPDATE vehicles SET status='available' WHERE id=?");
            $updVeh->bind_param("i", $vehicle_id);
            $updVeh->execute();
            $updVeh->close();
            
            setFlash('success', 'Booking cancelled.');
        }
    }
    redirect('bookings.php');
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$allowed_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($status_filter, $allowed_statuses, true)) {
    $status_filter = '';
}

$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';
$allowed_date_filters = ['today', 'week', 'month', 'custom'];
if (!in_array($date_filter, $allowed_date_filters, true)) {
    $date_filter = '';
}

$date_from = isset($_GET['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date_to']) ? $_GET['date_to'] : '';

$conditions = [];
$params = [];
$types = '';

if ($status_filter !== '') {
    $conditions[] = "b.booking_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($date_filter === 'today') {
    $today = date('Y-m-d');
    $conditions[] = "DATE(b.start_date) = ?";
    $params[] = $today;
    $types .= 's';
} elseif ($date_filter === 'week') {
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime('sunday this week'));
    $conditions[] = "DATE(b.start_date) BETWEEN ? AND ?";
    $params[] = $week_start;
    $params[] = $week_end;
    $types .= 'ss';
} elseif ($date_filter === 'month') {
    $month_start = date('Y-m-01');
    $month_end = date('Y-m-t');
    $conditions[] = "DATE(b.start_date) BETWEEN ? AND ?";
    $params[] = $month_start;
    $params[] = $month_end;
    $types .= 'ss';
} elseif ($date_filter === 'custom') {
    if ($date_from !== '' && $date_to !== '') {
        if ($date_from > $date_to) {
            [$date_from, $date_to] = [$date_to, $date_from];
        }
        $conditions[] = "DATE(b.start_date) BETWEEN ? AND ?";
        $params[] = $date_from;
        $params[] = $date_to;
        $types .= 'ss';
    } elseif ($date_from !== '') {
        $conditions[] = "DATE(b.start_date) >= ?";
        $params[] = $date_from;
        $types .= 's';
    } elseif ($date_to !== '') {
        $conditions[] = "DATE(b.start_date) <= ?";
        $params[] = $date_to;
        $types .= 's';
    }
}

$query = "
    SELECT b.*, u.full_name as user_name, v.name as vehicle_name 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN vehicles v ON b.vehicle_id = v.id 
";

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY b.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $bookings = $stmt->get_result();
    $stmt->close();
} else {
    $bookings = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <?php require_once 'includes/admin-sidebar.php'; ?>
        <main class="admin-content">
            <?php $flash = getFlash(); if($flash): ?>
            <div class="alert alert-<?php echo sanitize($flash['type']); ?>">
                <?php echo sanitize($flash['message']); ?>
                <button class="alert-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
            <?php endif; ?>
            
            <div class="page-header">
                <h1>Manage Bookings</h1>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="bookings.php" id="bookingFilterForm" class="d-flex gap-2 align-items-center flex-wrap" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <label for="status">Filter by Status:</label>
                            <select name="status" id="status" class="form-control" style="width: auto;" onchange="this.form.submit()">
                                <option value="">All</option>
                                <option value="pending" <?php echo $status_filter=='pending'?'selected':''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $status_filter=='confirmed'?'selected':''; ?>>Approved</option>
                                <option value="completed" <?php echo $status_filter=='completed'?'selected':''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $status_filter=='cancelled'?'selected':''; ?>>Cancelled</option>
                            </select>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <label for="date_filter">Filter by Rented Date:</label>
                            <select name="date_filter" id="date_filter" class="form-control" style="width: auto;" onchange="handleDateFilterChange(this)">
                                <option value="">All Time</option>
                                <option value="today" <?php echo $date_filter=='today'?'selected':''; ?>>Today's Rentals</option>
                                <option value="week" <?php echo $date_filter=='week'?'selected':''; ?>>This Week's Rentals</option>
                                <option value="month" <?php echo $date_filter=='month'?'selected':''; ?>>This Month's Rentals</option>
                                <option value="custom" <?php echo $date_filter=='custom'?'selected':''; ?>>Custom Date Range</option>
                            </select>
                        </div>

                        <div id="customDateRange" style="display: <?php echo $date_filter==='custom' ? 'flex' : 'none'; ?>; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <label for="date_from">From:</label>
                            <input type="date" name="date_from" id="date_from" class="form-control" style="width: auto;" value="<?php echo sanitize($date_from); ?>">
                            <label for="date_to">To:</label>
                            <input type="date" name="date_to" id="date_to" class="form-control" style="width: auto;" value="<?php echo sanitize($date_to); ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                        </div>

                        <?php if ($status_filter !== '' || $date_filter !== ''): ?>
                            <a href="bookings.php" class="btn btn-secondary btn-sm">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>S.N.</th>
                                    <th>User</th>
                                    <th>Vehicle</th>
                                    <th>Dates</th>
                                    <th>Days</th>
                                    <th>Amount</th>
                                    <th>Booking Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $sn = 1; if($bookings->num_rows > 0): while($b = $bookings->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $sn++; ?></td>
                                    <td><a href="user-details.php?id=<?php echo $b['user_id']; ?>"><?php echo sanitize($b['user_name']); ?></a></td>
                                    <td><?php echo sanitize($b['vehicle_name']); ?></td>
                                    <td><?php echo sanitize(formatBookingWhen($b['start_date'])) . ' <br>to<br> ' . sanitize(formatBookingWhen($b['end_date'])); ?></td>
                                    <td><?php echo sanitize($b['rental_days']); ?></td>
                                    <td><?php echo formatCurrency($b['total_amount']); ?></td>
                                    <td><span class="badge badge-<?php echo getStatusBadgeClass($b['booking_status']); ?>"><?php echo $b['booking_status'] === 'confirmed' ? 'Approved' : ucfirst(sanitize($b['booking_status'])); ?></span></td>
                                    <td>
                                        <?php if(in_array($b['booking_status'], ['pending', 'confirmed'])): ?>
                                        <form method="POST" action="bookings.php" class="d-inline-block">
                                            <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                            <select name="action" class="form-control form-control-sm d-inline-block w-auto" onchange="if(confirm('Are you sure?')) this.form.submit(); else this.selectedIndex = 0;">
                                                <option value="">Update...</option>
                                                <?php if($b['booking_status'] == 'pending'): ?>
                                                <option value="confirm">Approve</option>
                                                <?php endif; ?>
                                                <?php if($b['booking_status'] == 'confirmed'): ?>
                                                <option value="complete">Mark Completed</option>
                                                <?php endif; ?>
                                                <option value="cancel">Cancel Booking</option>
                                            </select>
                                        </form>
                                        <?php else: ?>
                                            <span class="text-muted">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="8">No bookings found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
    <script>
    function handleDateFilterChange(select) {
        const customRange = document.getElementById('customDateRange');
        if (select.value === 'custom') {
            customRange.style.display = 'flex';
        } else {
            customRange.style.display = 'none';
            select.form.submit();
        }
    }
    </script>
    <script src="../js/script.js"></script>
</body>
</html>
