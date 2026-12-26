<?php
require_once 'db_config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'shopkeeper') {
    echo json_encode(['status' => 'error', 'message' => 'Access denied. Must be a logged-in shop keeper.']);
    exit;
}

$userId = $_SESSION['user_id'];
$shopName = trim($_POST['shop_name'] ?? '');
$address = trim($_POST['address'] ?? '');
$categoryId = (int) ($_POST['category_id'] ?? 0);

if ($shopName === '' || $address === '' || $categoryId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Shop name, address, and category are required.']);
    exit;
}

try {
    // Verify category exists
    $catCheck = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
    $catCheck->execute([$categoryId]);
    if (!$catCheck->fetchColumn()) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid shop category selected.']);
        exit;
    }

    // 1. Check if shop already exists
    $checkStmt = $pdo->prepare("SELECT id FROM shops WHERE user_id = ?");
    $checkStmt->execute([$userId]);
    if ($checkStmt->fetchColumn()) {
        echo json_encode(['status' => 'error', 'message' => 'Shop already registered.']);
        exit;
    }

    $pdo->beginTransaction();

    // 2. Insert the new shop details including category_id so it persists even if services are deleted
    $stmt = $pdo->prepare("INSERT INTO shops (user_id, shop_name, address, category_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $shopName, $address, $categoryId]);

    // 3. Insert one default service so the shop is immediately bookable
    $newShopId = $pdo->lastInsertId();
    $serviceSql = "INSERT INTO services (name, description, duration, shop_id, category_id) VALUES (?, ?, ?, ?, ?)";
    $serviceStmt = $pdo->prepare($serviceSql);
    $serviceStmt->execute([
        'Consultation Slot',
        'General booking slot for consultation.',
        30,
        $newShopId,
        $categoryId
    ]);

    $pdo->commit();

    echo json_encode(['status' => 'success', 'message' => 'Shop registered and service linked successfully!']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Shop registration error: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'An error occurred during shop registration.']);
}
?>