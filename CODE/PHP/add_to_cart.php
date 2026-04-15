<?php
session_start();
require_once("config.php");

function isAjaxRequest(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function getCartCount(): int
{
    $count = 0;

    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $count += (int)($item['qty'] ?? 1);
        }
    }

    return $count;
}

function sendJson(bool $success, string $message, string $type = 'success', int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'type' => $type,
        'cart_count' => getCartCount()
    ]);
    exit();
}

function redirectBack(string $message, string $type = 'success'): void
{
    $_SESSION['cart_flash'] = $message;
    $_SESSION['cart_flash_type'] = $type;

    $redirectPage = trim($_POST['redirect_page'] ?? 'customer_shop.php');
    $allowedPages = ['customer_products.php', 'customer_shop.php'];

    if (!in_array($redirectPage, $allowedPages, true)) {
        $redirectPage = 'customer_shop.php';
    }

    $query = [];
    $categoryId = (int)($_POST['category'] ?? 0);
    $search = trim($_POST['search'] ?? '');

    if ($categoryId > 0) {
        $query['category'] = $categoryId;
    }

    if ($search !== '') {
        $query['search'] = $search;
    }

    $url = $redirectPage;
    if (!empty($query)) {
        $url .= '?' . http_build_query($query);
    }

    header("Location: " . $url);
    exit();
}

function respond(bool $success, string $message, string $type = 'success', int $statusCode = 200): void
{
    if (isAjaxRequest()) {
        sendJson($success, $message, $type, $statusCode);
    }

    redirectBack($message, $type);
}

if (!isset($_SESSION['user_id'])) {
    if (isAjaxRequest()) {
        sendJson(false, 'Session expired. Please log in again.', 'error', 401);
    }

    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    if (isAjaxRequest()) {
        sendJson(false, 'Unauthorized access.', 'error', 403);
    }

    $_SESSION['error'] = 'Unauthorized access.';
    header("Location: /NexGen_Eval/CODE/PHP/customer_dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.', 'error', 405);
}

$productId = (int)($_POST['product_id'] ?? 0);
$qty = (int)($_POST['qty'] ?? 1);

if ($productId <= 0) {
    respond(false, 'Invalid product selected.', 'error', 400);
}

if ($qty <= 0) {
    respond(false, 'Please enter a valid quantity.', 'error', 400);
}

$stmt = $conn->prepare("
    SELECT
        p.id,
        p.product_code,
        p.product_name,
        p.selling_price,
        p.stock_quantity,
        p.product_image,
        p.is_active,
        c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = ?
    LIMIT 1
");

if (!$stmt) {
    respond(false, 'Failed to prepare product lookup.', 'error', 500);
}

$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product || (int)$product['is_active'] !== 1) {
    respond(false, 'This product is no longer available.', 'error', 404);
}

$stock = (int)$product['stock_quantity'];

if ($stock <= 0) {
    respond(false, 'This product is out of stock.', 'error', 400);
}

if ($qty > $stock) {
    respond(false, 'You cannot add more than the available stock. Available stock: ' . $stock . '.', 'error', 400);
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$existingIndex = null;
foreach ($_SESSION['cart'] as $index => $item) {
    if ((int)($item['product_id'] ?? 0) === $productId) {
        $existingIndex = $index;
        break;
    }
}

$imagePath = !empty($product['product_image']) ? $product['product_image'] : 'uploads/products/default.png';

if ($existingIndex !== null) {
    $currentQty = (int)($_SESSION['cart'][$existingIndex]['qty'] ?? 1);
    $newQty = $currentQty + $qty;

    if ($newQty > $stock) {
        $_SESSION['cart'][$existingIndex]['qty'] = $stock;
        $_SESSION['cart'][$existingIndex]['stock'] = $stock;
        $_SESSION['cart'][$existingIndex]['price'] = (float)$product['selling_price'];
        $_SESSION['cart'][$existingIndex]['image'] = $imagePath;
        $_SESSION['cart'][$existingIndex]['product_code'] = (string)$product['product_code'];
        $_SESSION['cart'][$existingIndex]['product_name'] = (string)$product['product_name'];
        $_SESSION['cart'][$existingIndex]['category'] = (string)($product['category_name'] ?? '');

        respond(true, 'Quantity adjusted to available stock only.', 'warning', 200);
    }

    $_SESSION['cart'][$existingIndex]['qty'] = $newQty;
    $_SESSION['cart'][$existingIndex]['stock'] = $stock;
    $_SESSION['cart'][$existingIndex]['price'] = (float)$product['selling_price'];
    $_SESSION['cart'][$existingIndex]['image'] = $imagePath;
    $_SESSION['cart'][$existingIndex]['product_code'] = (string)$product['product_code'];
    $_SESSION['cart'][$existingIndex]['product_name'] = (string)$product['product_name'];
    $_SESSION['cart'][$existingIndex]['category'] = (string)($product['category_name'] ?? '');

    respond(true, 'Cart updated successfully.', 'success', 200);
}

$_SESSION['cart'][] = [
    'product_id'   => (int)$product['id'],
    'product_code' => (string)$product['product_code'],
    'product_name' => (string)$product['product_name'],
    'category'     => (string)($product['category_name'] ?? ''),
    'price'        => (float)$product['selling_price'],
    'stock'        => $stock,
    'qty'          => $qty,
    'image'        => (string)$imagePath
];

respond(true, 'Item added to cart successfully.', 'success', 200);
?>