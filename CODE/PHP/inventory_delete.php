<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    $_SESSION['inventory_error'] = "Only owners can delete products.";
    header("Location: /NexGen_Eval/CODE/PHP/inventory_management.php");
    exit();
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['inventory_error'] = "Invalid product.";
    header("Location: /NexGen_Eval/CODE/PHP/inventory_management.php");
    exit();
}

$stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['inventory_success'] = "Product deleted successfully.";
} else {
    $_SESSION['inventory_error'] = "Failed to delete product.";
}

header("Location: /NexGen_Eval/CODE/PHP/inventory_management.php");
exit();