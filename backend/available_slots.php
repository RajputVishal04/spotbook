<?php
require_once 'db_config.php';
require_once 'slot_helpers.php';
header('Content-Type: application/json');

$serviceId = $_GET['service_id'] ?? null;
$date = $_GET['date'] ?? null;
$shopId = $_GET['shop_id'] ?? null;

if (empty($serviceId) || empty($date) || empty($shopId) || !isValidDateString($date)) {
    echo json_encode(['status' => 'error', 'message' => 'Valid Service ID, Shop ID, and Date (YYYY-MM-DD) are required.']);
    exit;
}

try {
    // 1. Validate that the service belongs to this shop and fetch its duration
    $svcStmt = $pdo->prepare("SELECT duration FROM services WHERE id = ? AND shop_id = ?");
    $svcStmt->execute([$serviceId, $shopId]);
    $serviceDuration = $svcStmt->fetchColumn();

    if ($serviceDuration === false) {
        echo json_encode(['status' => 'error', 'message' => 'Service not found for this shop.']);
        exit;
    }
    $serviceDuration = max(1, (int) $serviceDuration);

    // 2. Define standard working hours and slot grid step
    $startHour = 9; // 9:00 AM
    $endHour = 17;  // 5:00 PM (last slot starts at 4:30 PM)
    $slotStep = 30; // minutes

    // 3. Get all booked [start, end) intervals for this shop on the target date
    $bookedIntervals = getShopBookedIntervals($pdo, (int) $shopId, $date);

    // 4. Generate slots and verify duration-based overlap and past-time check
    $availableSlots = [];
    $currentTime = strtotime("$date $startHour:00:00");
    $endTime = strtotime("$date $endHour:00:00");
    $now = time();

    while ($currentTime < $endTime) {
        $slotTime = date('H:i:s', $currentTime);
        $slotDisplay = date('h:i A', $currentTime);
        $slotEnd = $currentTime + ($serviceDuration * 60);

        $isPast = ($currentTime <= $now);
        $isBooked = hasSlotConflict($currentTime, $slotEnd, $bookedIntervals);

        $availableSlots[] = [
            'time_24h' => $slotTime,
            'time_display' => $slotDisplay,
            'is_available' => (!$isPast && !$isBooked)
        ];

        $currentTime = strtotime("+$slotStep minutes", $currentTime);
    }

    echo json_encode(['status' => 'success', 'date' => $date, 'slots' => $availableSlots]);

} catch (PDOException $e) {
    error_log("Availability error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred while checking availability.']);
}
?>