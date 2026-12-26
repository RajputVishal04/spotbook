<?php
require_once 'db_config.php';
session_start();
header('Content-Type: application/json');

$shopId = $_GET['shop_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null;

if (empty($shopId)) {
    echo json_encode(['status' => 'error', 'message' => 'Shop ID is required.']);
    exit;
}

try {
    // Query only for shop_name and address
    $stmt = $pdo->prepare("SELECT shop_name, address FROM shops WHERE id = ?");
    $stmt->execute([$shopId]);
    $shop = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($shop) {
        // Fetch all services offered by this shop so customers can pick any service
        $allServicesStmt = $pdo->prepare("SELECT id, name, description, duration FROM services WHERE shop_id = ? ORDER BY id ASC");
        $allServicesStmt->execute([$shopId]);
        $services = $allServicesStmt->fetchAll(PDO::FETCH_ASSOC);

        $selectedServiceName = "General Service";
        if (!empty($serviceId)) {
            foreach ($services as $svc) {
                if ((string) $svc['id'] === (string) $serviceId) {
                    $selectedServiceName = $svc['name'];
                    break;
                }
            }
        }
        if ($selectedServiceName === "General Service" && !empty($services)) {
            $selectedServiceName = $services[0]['name'];
        }

        echo json_encode([
            'status' => 'success',
            'shop' => $shop,
            'service_name' => $selectedServiceName,
            'services' => $services
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Shop not found.']);
    }
} catch (PDOException $e) {
    error_log("Shop details error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred.']);
}
?>