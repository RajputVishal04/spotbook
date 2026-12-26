<?php
/**
 * Shared helpers for SpotBook appointment slot calculation and conflict checks.
 */

/**
 * Fetch all booked [start, end) Unix timestamp intervals for a shop on a date.
 */
function getShopBookedIntervals(PDO $pdo, int $shopId, string $date): array
{
    $stmt = $pdo->prepare("
        SELECT b.booking_time, s.duration
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE s.shop_id = ? AND b.booking_date = ?
    ");
    $stmt->execute([$shopId, $date]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $intervals = [];
    foreach ($rows as $row) {
        $start = strtotime("$date " . $row['booking_time']);
        $durationMins = max(1, (int) $row['duration']);
        if ($start !== false) {
            $intervals[] = [
                'start' => $start,
                'end' => $start + ($durationMins * 60),
            ];
        }
    }
    return $intervals;
}

/**
 * Check whether [slotStart, slotEnd) overlaps any existing [start, end) interval.
 */
function hasSlotConflict(int $slotStart, int $slotEnd, array $bookedIntervals): bool
{
    foreach ($bookedIntervals as $interval) {
        if ($slotStart < $interval['end'] && $slotEnd > $interval['start']) {
            return true;
        }
    }
    return false;
}

/**
 * Validate a YYYY-MM-DD date string strictly.
 */
function isValidDateString(?string $date): bool
{
    if (empty($date)) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}
?>
