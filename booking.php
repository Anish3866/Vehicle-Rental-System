<?php
$page_title = 'Book Vehicle - Vehicle Rental';
$current_page = 'booking';
require_once 'includes/auth.php';
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$vehicle_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$vehicle_id) {
    setFlash('error', 'Invalid vehicle selected.');
    redirect('index.php');
}

$stmt = $conn->prepare("SELECT v.*, c.name as category_name FROM vehicles v LEFT JOIN categories c ON v.category_id = c.id WHERE v.id = ? AND v.status = 'available'");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$vehicle) {
    setFlash('error', 'Vehicle not found or currently unavailable.');
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_status = $stmt->get_result()->fetch_assoc()['status'] ?? '';
$stmt->close();

if ($user_status !== 'active') {
    setFlash('error', 'Your account is not active. You cannot make a booking.');
    redirect('index.php');
}

$extended_rental_error = false;
$start_input = $_POST['start_date'] ?? '';
$end_input = $_POST['end_date'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup = parseBookingDateTime($start_input);
    $return = parseBookingDateTime($end_input);
    $now = new DateTime();
    $now->setTime((int)$now->format('H'), (int)$now->format('i'), 0);

    if (!$pickup || !$return) {
        setFlash('error', 'Please select a valid pickup and return date and time.');
    } elseif ($pickup < $now) {
        setFlash('error', 'Pickup time cannot be in the past.');
    } elseif ($return <= $pickup) {
        setFlash('error', 'Return time must be later than the pickup time.');
    } elseif (calculateRentalDays($pickup->format('Y-m-d H:i:s'), $return->format('Y-m-d H:i:s')) > 7) {
        $extended_rental_error = true;
    } else {
        $start_date = $pickup->format('Y-m-d H:i:s');
        $end_date = $return->format('Y-m-d H:i:s');

        $stmt = $conn->prepare("SELECT start_date, end_date FROM bookings WHERE vehicle_id = ? AND booking_status != 'cancelled'");
        $stmt->bind_param("i", $vehicle_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $overlap = false;
        foreach ($existing as $booked) {
            if (bookingRangesOverlap($start_date, $end_date, $booked['start_date'], $booked['end_date'])) {
                $overlap = true;
                break;
            }
        }

        if ($overlap) {
            setFlash('error', 'The vehicle is already booked for the selected period.');
        } else {
            $rental_days = calculateRentalDays($start_date, $end_date);
            $price_per_day = (float)$vehicle['price_per_day'];
            $total_amount = calculateRentalAmount($rental_days, $price_per_day);

            if ($rental_days < 1 || $total_amount <= 0) {
                setFlash('error', 'Unable to calculate a valid rental charge for the selected times.');
            } else {
                $stmt = $conn->prepare("INSERT INTO bookings (user_id, vehicle_id, start_date, end_date, rental_days, price_per_day, total_amount, booking_status, payment_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid', NOW())");
                $stmt->bind_param("iissidd", $user_id, $vehicle_id, $start_date, $end_date, $rental_days, $price_per_day, $total_amount);

                if ($stmt->execute()) {
                    setFlash('success', 'Booking submitted successfully! Please wait for admin approval.');
                    redirect("my-bookings.php");
                } else {
                    setFlash('error', 'Failed to create booking. Please try again.');
                }
                $stmt->close();
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container my-5">
    <div class="page-header">
        <h1>Book Vehicle: <?php echo sanitize($vehicle['name']); ?></h1>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h4>Vehicle Details</h4>
                </div>
                <div class="card-body">
                    <?php if ($vehicle['image']): ?>
                        <img src="<?php echo getVehicleImage($vehicle['image']); ?>" alt="<?php echo sanitize($vehicle['name']); ?>" class="img-fluid rounded mb-3" style="max-height:300px; width:100%; object-fit:cover;">
                    <?php endif; ?>
                    <p><strong>Brand:</strong> <?php echo sanitize($vehicle['brand']); ?></p>
                    <p><strong>Category:</strong> <?php echo sanitize($vehicle['category_name']); ?></p>
                    <p><strong>Model Year:</strong> <?php echo sanitize($vehicle['model_year']); ?></p>
                    <p><strong>Vehicle Number:</strong> <?php echo sanitize($vehicle['vehicle_number']); ?></p>
                    <p><strong>Price Per Day:</strong> <?php echo formatCurrency($vehicle['price_per_day']); ?></p>
                    <p><strong>Description:</strong> <?php echo nl2br(sanitize($vehicle['description'])); ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4>Booking Form</h4>
                </div>
                <div class="card-body">
                    <form action="booking.php?id=<?php echo $vehicle['id']; ?>" method="POST" id="bookingForm" onsubmit="return validateBookingForm(this);">
                        <input type="hidden" id="price_per_day" value="<?php echo (float)$vehicle['price_per_day']; ?>">

                        <div class="form-group mb-3">
                            <label for="start_date" class="form-label">Pickup date and time</label>
                            <input type="datetime-local" name="start_date" id="start_date" class="form-control" required min="<?php echo date('Y-m-d\TH:i'); ?>" step="60" value="<?php echo sanitize($start_input); ?>">
                        </div>

                        <div class="form-group mb-3">
                            <label for="end_date" class="form-label">Return date and time</label>
                            <input type="datetime-local" name="end_date" id="end_date" class="form-control" required step="60" value="<?php echo sanitize($end_input); ?>">
                        </div>

                        <p class="text-muted mb-3">Each 24 hours is one rental day (maximum 7 days for online bookings). A return up to 1 hour past a full day is not charged as an extra day.</p>

                        <div class="alert alert-info" id="priceSummary" style="display:none;">
                            <p class="mb-1">Rental Days: <strong id="display_days">0</strong></p>
                            <p class="mb-0">Total Amount: <strong id="display_total">Rs. 0.00</strong></p>
                        </div>

                        <div class="alert alert-warning" id="extendedRentalNotice" style="display: <?php echo $extended_rental_error ? 'block' : 'none'; ?>;">
                            <h5 style="color: #856404; margin-bottom: 0.5rem;">Extended Rental Request</h5>
                            <p style="margin-bottom: 0.5rem;">Online bookings are limited to a maximum of 7 days.</p>
                            <p style="margin-bottom: 0;">If you wish to rent a vehicle for more than 7 days, please visit our rental store directly to discuss the available options and arrangements.</p>
                        </div>

                        <button type="submit" id="bookingSubmitBtn" class="btn btn-primary w-100">Confirm Booking</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const pricePerDay = parseFloat(document.getElementById('price_per_day').value);
    const priceSummary = document.getElementById('priceSummary');
    const extendedRentalNotice = document.getElementById('extendedRentalNotice');
    const bookingSubmitBtn = document.getElementById('bookingSubmitBtn');
    const displayDays = document.getElementById('display_days');
    const displayTotal = document.getElementById('display_total');

    function refreshPrice() {
        const start = new Date(startDateInput.value);
        const end = new Date(endDateInput.value);
        const diffDays = billableRentalDays(start, end);

        if (diffDays > 7) {
            priceSummary.style.display = 'none';
            extendedRentalNotice.style.display = 'block';
            bookingSubmitBtn.disabled = true;
        } else if (diffDays > 0) {
            const total = Math.round(diffDays * pricePerDay * 100) / 100;
            displayDays.textContent = diffDays;
            displayTotal.textContent = 'Rs. ' + total.toFixed(2);
            priceSummary.style.display = 'block';
            extendedRentalNotice.style.display = 'none';
            bookingSubmitBtn.disabled = false;
        } else {
            priceSummary.style.display = 'none';
            extendedRentalNotice.style.display = 'none';
            bookingSubmitBtn.disabled = false;
        }
    }

    startDateInput.addEventListener('change', function() {
        if (startDateInput.value) {
            endDateInput.min = startDateInput.value;
            if (endDateInput.value && endDateInput.value <= startDateInput.value) {
                endDateInput.value = '';
            }
        }
        refreshPrice();
    });

    endDateInput.addEventListener('change', refreshPrice);
    refreshPrice();
});
</script>

<?php require_once 'includes/footer.php'; ?>
