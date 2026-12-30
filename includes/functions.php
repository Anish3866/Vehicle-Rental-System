<?php
function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function formatCurrency($amount) {
    return 'Rs. ' . number_format((float)$amount, 2);
}

function formatDate($date, $format = 'd M Y') {
    if (empty($date)) return 'N/A';
    return date($format, strtotime($date));
}

function formatDateTime($datetime) {
    if (empty($datetime)) return 'N/A';
    return date('d M Y, h:i A', strtotime($datetime));
}

function generateTransactionCode() {
    return 'TXN-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

function parseBookingDateTime($value) {
    if ($value instanceof DateTime) {
        return clone $value;
    }
    if (!is_string($value)) {
        return null;
    }

    $value = trim(str_replace('T', ' ', $value));
    if ($value === '') {
        return null;
    }

    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
        $dt = DateTime::createFromFormat('!' . $format, $value);
        if (!$dt) {
            continue;
        }
        $errors = DateTime::getLastErrors();
        if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
            continue;
        }
        return $dt;
    }

    return null;
}

function isLegacyDateOnlyBooking($start, $end) {
    $startDt = parseBookingDateTime($start);
    $endDt = parseBookingDateTime($end);
    if (!$startDt || !$endDt) {
        return false;
    }
    return $startDt->format('H:i:s') === '00:00:00' && $endDt->format('H:i:s') === '00:00:00';
}

function bookingOccupiedUntil($start, $end) {
    $endDt = parseBookingDateTime($end);
    if (!$endDt) {
        return null;
    }
    if (isLegacyDateOnlyBooking($start, $end)) {
        $endDt->setTime(23, 59, 59);
    }
    return $endDt;
}

function calculateRentalDays($startDate, $endDate) {
    $start = parseBookingDateTime($startDate);
    $end = parseBookingDateTime($endDate);
    if (!$start || !$end) {
        return 0;
    }

    $seconds = $end->getTimestamp() - $start->getTimestamp();
    if ($seconds <= 0) {
        return 0;
    }

    $secondsPerDay = 86400;
    $graceSeconds = 3600;
    $fullDays = intdiv($seconds, $secondsPerDay);
    $remainder = $seconds % $secondsPerDay;

    if ($fullDays === 0) {
        return 1;
    }
    if ($remainder === 0 || $remainder <= $graceSeconds) {
        return $fullDays;
    }
    return $fullDays + 1;
}

function calculateRentalAmount($rentalDays, $pricePerDay) {
    $days = (int)$rentalDays;
    if ($days < 1) {
        return 0.0;
    }
    return round($days * (float)$pricePerDay, 2);
}

function bookingRangesOverlap($startA, $endA, $startB, $endB) {
    $aStart = parseBookingDateTime($startA);
    $aEnd = bookingOccupiedUntil($startA, $endA);
    $bStart = parseBookingDateTime($startB);
    $bEnd = bookingOccupiedUntil($startB, $endB);
    if (!$aStart || !$aEnd || !$bStart || !$bEnd) {
        return false;
    }
    return $aStart < $bEnd && $aEnd > $bStart;
}

function formatBookingWhen($datetime) {
    $dt = parseBookingDateTime(is_string($datetime) ? $datetime : '');
    if (!$dt) {
        return 'N/A';
    }
    if ($dt->format('H:i:s') === '00:00:00' || $dt->format('H:i:s') === '23:59:59') {
        return $dt->format('d M Y');
    }
    return $dt->format('d M Y, h:i A');
}

function bookingRemark($booking, $now = null) {
    $status = strtolower($booking['booking_status'] ?? '');

    if ($status === 'pending') {
        return 'Awaiting approval';
    }
    if ($status === 'cancelled') {
        return 'Cancelled';
    }
    if ($status === 'completed') {
        return 'Completed';
    }
    if ($status !== 'confirmed') {
        return $status !== '' ? ucfirst($status) : '—';
    }

    if ($now === null) {
        $now = new DateTime();
    }
    $end = bookingOccupiedUntil($booking['start_date'] ?? '', $booking['end_date'] ?? '');
    if (!$end || $now > $end) {
        return 'Completed';
    }

    $startOfToday = clone $now;
    $startOfToday->setTime(0, 0, 0);
    $endDay = clone $end;
    $endDay->setTime(0, 0, 0);

    $days = (int)$startOfToday->diff($endDay)->days;
    if ($endDay < $startOfToday) {
        return 'Completed';
    }
    if ($days === 0) {
        return 'Ends today';
    }
    if ($days === 1) {
        return '1 day remaining';
    }
    return $days . ' days remaining';
}

function uploadImage($file, $targetDir) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return false;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'vehicle_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    $targetPath = rtrim($targetDir, '/\\') . '/' . $filename;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $filename;
    }

    return false;
}

function getStatusBadgeClass($status) {
    $map = [
        'available'   => 'badge-success',
        'rented'      => 'badge-warning',
        'maintenance' => 'badge-info',
        'unavailable' => 'badge-danger',
        'pending'     => 'badge-warning',
        'confirmed'   => 'badge-info',
        'completed'   => 'badge-success',
        'cancelled'   => 'badge-danger',
        'unpaid'      => 'badge-warning',
        'paid'        => 'badge-success',
        'failed'      => 'badge-danger',
        'refunded'    => 'badge-info',
        'success'     => 'badge-success',
        'active'      => 'badge-success',
        'disabled'    => 'badge-danger',
    ];
    return $map[strtolower($status)] ?? 'badge-secondary';
}

function getVehicleImage($image) {
    if ($image && file_exists(UPLOAD_PATH . $image)) {
        return UPLOAD_URL . $image;
    }
    return SITE_URL . '/images/no-vehicle.png';
}

function truncateText($str, $length = 100) {
    if (strlen($str) <= $length) return $str;
    return substr($str, 0, $length) . '...';
}
