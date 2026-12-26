<?php
require_once 'db_config.php';
require_once 'slot_helpers.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'shopkeeper') {
    echo json_encode(['status' => 'error', 'message' => 'Access denied.']);
    exit;
}

$date = trim($_GET['date'] ?? '');
if ($date === '') {
    $date = date('Y-m-d');
} elseif (!isValidDateString($date)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid date format.']);
    exit;
}
$userId = $_SESSION['user_id'];

try {
    // 1. Get the shop ID for the current logged-in shop keeper
    $shopStmt = $pdo->prepare("SELECT id FROM shops WHERE user_id = ?");
    $shopStmt->execute([$userId]);
    $shopId = $shopStmt->fetchColumn();

    if (!$shopId) {
        echo json_encode(['status' => 'success', 'queue' => [], 'message' => 'Shop details not found for this account.']);
        exit;
    }

    // 2. Fetch bookings for that shop ID and date, ordered by time
    // We fetch client details directly from the bookings table and calculate end time dynamically based on service duration.
    $stmt = $pdo->prepare("
        SELECT 
            b.booking_time, 
            s.name AS service_name, 
            b.client_name,
            b.client_email,
            ADDTIME(b.booking_time, SEC_TO_TIME(s.duration * 60)) AS end_time  
        FROM bookings b
        INNER JOIN services s ON b.service_id = s.id
        WHERE s.shop_id = ? AND b.booking_date = ?
        ORDER BY b.booking_time
    ");
    $stmt->execute([$shopId, $date]);
    $queue = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($queue)) {
         echo json_encode(['status' => 'success', 'queue' => [], 'message' => 'No bookings found for this date.']);
    } else {
        echo json_encode(['status' => 'success', 'queue' => $queue]);
    }

} catch (PDOException $e) {
    // CRITICAL: Log the detailed SQL error to the terminal
    error_log("Shop Queue fetch error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred while fetching the queue.']);
}
?>