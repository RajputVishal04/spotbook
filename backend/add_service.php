<?php
require_once 'db_config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'shopkeeper') {
    echo json_encode(['status' => 'error', 'message' => 'Access denied.']);
    exit;
}

$userId = $_SESSION['user_id'];
$serviceName = trim($_POST['service_name'] ?? '');
$duration = (int) ($_POST['duration'] ?? 0);
$description = trim($_POST['description'] ?? '');

if ($serviceName === '' || $duration < 5 || $duration > 480 || $description === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please provide a valid service name, description, and duration (5–480 mins).']);
    exit;
}

try {
    // 1. Get the shop ID and category ID for the current logged-in shopkeeper
    $shopStmt = $pdo->prepare("SELECT id, category_id FROM shops WHERE user_id = ?");
    $shopStmt->execute([$userId]);
    $shop = $shopStmt->fetch(PDO::FETCH_ASSOC);

    if (!$shop) {
        echo json_encode(['status' => 'error', 'message' => 'Shop details not found. Please complete shop registration.']);
        exit;
    }

    $shopId = (int) $shop['id'];
    $categoryId = $shop['category_id'] ? (int) $shop['category_id'] : null;

    // Fallback for legacy shops without shops.category_id populated
    if (!$categoryId) {
        $catStmt = $pdo->prepare("SELECT category_id FROM services WHERE shop_id = ? ORDER BY id ASC LIMIT 1");
        $catStmt->execute([$shopId]);
        $categoryId = $catStmt->fetchColumn();

        if (!$categoryId) {
            echo json_encode(['status' => 'error', 'message' => 'Shop category not found. Please contact support.']);
            exit;
        }
    }

    // 2. Insert the new service, linking it to the shop and its category.
    $stmt = $pdo->prepare("INSERT INTO services (name, description, duration, shop_id, category_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$serviceName, $description, $duration, $shopId, $categoryId]);

    echo json_encode(['status' => 'success', 'message' => 'Service added successfully!']);

} catch (PDOException $e) {
    error_log("Add service error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred while adding the service.']);
}
?>