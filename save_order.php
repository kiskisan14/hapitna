<?php
session_start();
header('Content-Type: application/json');

include "../db.php"; // path to your DB connection

// Get JSON payload
$data = json_decode(file_get_contents('php://input'), true);

$customer_name = trim($data['customer_name'] ?? 'Walk-in');
$table_num = trim($data['table_num'] ?? '1');
$items = $data['items'] ?? [];

if (empty($items)) {
    echo json_encode(['success' => false, 'error' => 'No items in order']);
    exit;
}

// Calculate total
$total = 0;
foreach ($items as $item) {
    $total += ($item['price'] * $item['qty']);
}

$conn->begin_transaction();
try {
    // Insert into orders
    $stmt = $conn->prepare("INSERT INTO orders (customer_name, table_num, total, status) VALUES (?, ?, ?, 'pending')");
    $stmt->bind_param("ssd", $customer_name, $table_num, $total);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();

    // Insert into order_items
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_name, price, quantity) VALUES (?, ?, ?, ?)");
    foreach ($items as $item) {
        $stmt->bind_param("isdi", $order_id, $item['name'], $item['price'], $item['qty']);
        $stmt->execute();
    }
    $stmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'order_id' => $order_id]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}