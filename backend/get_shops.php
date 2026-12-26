<?php
require_once 'db_config.php';
session_start();
header('Content-Type: application/json');

$categoryId = $_GET['category_id'] ?? null;

if (empty($categoryId)) {
    echo json_encode(['status' => 'error', 'message' => 'Category ID is required.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            sh.id, 
            sh.shop_name, 
            sh.address,
            s.id AS service_id,
            s.name AS service_name,
            s.duration AS service_duration
        FROM shops sh
        INNER JOIN services s ON sh.id = s.shop_id 
        WHERE s.category_id = ?
        ORDER BY sh.shop_name ASC, s.id ASC
    ");
    $stmt->execute([$categoryId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group services by shop to prepare the final output
    $shops = [];
    foreach ($results as $row) {
        $shopId = $row['id'];
        if (!isset($shops[$shopId])) {
            $shops[$shopId] = [
                'id' => $shopId,
                'shop_name' => $row['shop_name'],
                'address' => $row['address'],
                'service_names' => [],
                'service_ids' => [],
                'services' => []
            ];
        }
        if ($row['service_name']) {
            $shops[$shopId]['service_names'][] = $row['service_name'];
            $shops[$shopId]['service_ids'][] = $row['service_id'];
            $shops[$shopId]['services'][] = [
                'id' => $row['service_id'],
                'name' => $row['service_name'],
                'duration' => (int) $row['service_duration']
            ];
        }
    }
    
    // Final filter: Ensure only shops that actually have services linked are shown.
    $shops = array_filter($shops, function($shop) {
        return !empty($shop['service_names']);
    });


    // Convert associative array to indexed array for JSON output
    echo json_encode(['status' => 'success', 'shops' => array_values($shops)]);

} catch (PDOException $e) {
    error_log("Error fetching shops: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Could not retrieve shops.']);
}
?>