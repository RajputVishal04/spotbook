<?php
require_once 'db_config.php';
require_once 'slot_helpers.php';
session_start();

header('Content-Type: application/json');

// Check if a customer is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please log in to book a service.']);
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'customer') {
    echo json_encode(['status' => 'error', 'message' => 'Access denied. Only customers can book slots.']);
    exit;
}

// Get POST data
$serviceId = $_POST['service'] ?? null;
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$userId = $_SESSION['user_id'];

// Basic server-side validation
if (empty($serviceId) || $date === '' || $time === '' || $name === '' || $email === '') {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
    exit;
}

if (!isValidDateString($date)) {
    echo json_encode(['status' => 'error', 'message' => 'Please select a valid date.']);
    exit;
}

$timeObj = DateTime::createFromFormat('H:i:s', $time) ?: DateTime::createFromFormat('H:i', $time);
if (!$timeObj) {
    echo json_encode(['status' => 'error', 'message' => 'Please select a valid time slot.']);
    exit;
}
$normalizedTime = $timeObj->format('H:i:s');
$slotStart = strtotime("$date $normalizedTime");
if ($slotStart === false || $slotStart <= time()) {
    echo json_encode(['status' => 'error', 'message' => 'Cannot book a slot in the past.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Check if the service exists and retrieve its shop_id and duration
    $stmt = $pdo->prepare("SELECT id, shop_id, duration FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$service) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Invalid service selected.']);
        exit;
    }

    $shopId = (int) $service['shop_id'];
    $duration = max(1, (int) $service['duration']);

    // Serialize concurrent booking writes per shop
    $lockStmt = $pdo->prepare("SELECT id FROM shops WHERE id = ? FOR UPDATE");
    $lockStmt->execute([$shopId]);

    // Prevent overlapping bookings for the same shop on that date
    $bookedIntervals = getShopBookedIntervals($pdo, $shopId, $date);
    $slotEnd = $slotStart + ($duration * 60);
    if (hasSlotConflict($slotStart, $slotEnd, $bookedIntervals)) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'This time slot is already booked or overlaps another appointment.']);
        exit;
    }

    // Insert the new booking into the database
    $stmt = $pdo->prepare("INSERT INTO bookings (service_id, client_name, client_email, booking_date, booking_time, user_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$serviceId, $name, $email, $date, $normalizedTime, $userId]);

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Booking successful! Your slot has been reserved.']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Booking error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred. Please try again later.']);
}
?>