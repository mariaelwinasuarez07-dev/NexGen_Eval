<?php
session_start();
require_once("config.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: shopping_cart.php");
    exit();
}

function redirectBack(string $message): void
{
    $_SESSION['checkout_error'] = $message;
    $_SESSION['cart_flash'] = $message;
    $_SESSION['cart_flash_type'] = 'error';
    header("Location: customer_checkout.php");
    exit();
}

function hasColumn(mysqli $conn, string $table, string $column): bool
{
    $table = str_replace('`', '``', $table);
    $column = str_replace('`', '``', $column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function tableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function normalizePaymentMethod(string $paymentMethod): string
{
    $paymentMethod = trim($paymentMethod);

    if (strcasecmp($paymentMethod, 'Gcash') === 0) {
        return 'GCash';
    }

    if (
        $paymentMethod === 'Hand to Hand' ||
        $paymentMethod === 'Cash' ||
        $paymentMethod === 'Over the Counter' ||
        $paymentMethod === ''
    ) {
        return 'Over the Counter';
    }

    return $paymentMethod;
}

function normalizePaymentStatus(string $paymentStatus): string
{
    $paymentStatus = trim($paymentStatus);

    if ($paymentStatus === '') {
        return 'Unpaid';
    }

    if (strcasecmp($paymentStatus, 'partially paid') === 0) {
        return 'Partially Paid';
    }

    if (strcasecmp($paymentStatus, 'paid') === 0) {
        return 'Paid';
    }

    if (strcasecmp($paymentStatus, 'unpaid') === 0) {
        return 'Unpaid';
    }

    return $paymentStatus;
}

function createCustomerNotification(mysqli $conn, ?int $userId, string $title, string $message, string $type, ?int $referenceId = null): void
{
    if (!$userId || $userId <= 0 || !tableExists($conn, 'notifications')) {
        return;
    }

    $hasReferenceId = hasColumn($conn, 'notifications', 'reference_id');
    $hasIsRead = hasColumn($conn, 'notifications', 'is_read');

    if ($hasReferenceId && $hasIsRead) {
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, reference_id, is_read) VALUES (?, ?, ?, ?, ?, 0)");
        if ($stmt) {
            $stmt->bind_param("isssi", $userId, $title, $message, $type, $referenceId);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }

    if ($hasReferenceId) {
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, reference_id) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isssi", $userId, $title, $message, $type, $referenceId);
            $stmt->execute();
            $stmt->close();
        }
        return;
    }

    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("isss", $userId, $title, $message, $type);
        $stmt->execute();
        $stmt->close();
    }
}

function getOrCreateCustomer(mysqli $conn, string $customerName, string $customerPhone, string $customerEmail, string $customerAddress): int
{
    $findCustomer = $conn->prepare("
        SELECT id
        FROM customers
        WHERE customer_name = ? AND phone = ?
        LIMIT 1
    ");

    if ($findCustomer) {
        $findCustomer->bind_param("ss", $customerName, $customerPhone);
        $findCustomer->execute();
        $existingCustomer = $findCustomer->get_result()->fetch_assoc();
        $findCustomer->close();

        if ($existingCustomer) {
            return (int)$existingCustomer['id'];
        }
    }

    $prefix = 'CUS-' . date('Ymd');
    $countStmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM customers
        WHERE customer_code LIKE CONCAT(?, '%')
    ");

    if (!$countStmt) {
        throw new Exception('Failed to prepare customer counter query.');
    }

    $countStmt->bind_param("s", $prefix);
    $countStmt->execute();
    $countRow = $countStmt->get_result()->fetch_assoc();
    $countStmt->close();

    $next = ((int)($countRow['total'] ?? 0)) + 1;
    $customerCode = $prefix . '-' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);

    $insertCustomer = $conn->prepare("
        INSERT INTO customers (
            customer_code,
            customer_name,
            phone,
            email,
            address,
            status
        ) VALUES (?, ?, ?, ?, ?, 1)
    ");

    if (!$insertCustomer) {
        throw new Exception('Failed to prepare customer insert.');
    }

    $insertCustomer->bind_param(
        "sssss",
        $customerCode,
        $customerName,
        $customerPhone,
        $customerEmail,
        $customerAddress
    );

    if (!$insertCustomer->execute()) {
        throw new Exception('Failed to create customer record.');
    }

    $customerId = (int)$conn->insert_id;
    $insertCustomer->close();

    return $customerId;
}

function createSaleFromOrder(
    mysqli $conn,
    int $salespersonId,
    int $customerId,
    string $orderNo,
    string $paymentMethod,
    string $paymentStatus,
    float $totalAmount,
    float $amountPaid,
    float $balanceDue,
    string $dueDate,
    array $normalizedItems
): int {
    $salesNo = 'SAL-' . date('Ymd-His') . '-' . mt_rand(100, 999);
    $salesOrderStatus = $paymentStatus === 'Paid' ? 'Fulfilled' : 'Pending';

    $saleColumns = ['sales_no', 'salesperson_id', 'customer_id', 'total_amount', 'payment_status', 'payment_method', 'order_status'];
    $saleTypes = 'siidsss';
    $saleValues = [$salesNo, $salespersonId, $customerId, $totalAmount, $paymentStatus, $paymentMethod, $salesOrderStatus];

    if (hasColumn($conn, 'sales', 'amount_paid')) {
        $saleColumns[] = 'amount_paid';
        $saleValues[] = $amountPaid;
        $saleTypes .= 'd';
    }

    if (hasColumn($conn, 'sales', 'balance_due')) {
        $saleColumns[] = 'balance_due';
        $saleValues[] = $balanceDue;
        $saleTypes .= 'd';
    }

    if (hasColumn($conn, 'sales', 'due_date')) {
        $saleColumns[] = 'due_date';
        $saleValues[] = ($dueDate !== '' ? $dueDate : null);
        $saleTypes .= 's';
    }

    $saleSql = "INSERT INTO sales (" . implode(', ', $saleColumns) . ") VALUES (" . implode(', ', array_fill(0, count($saleColumns), '?')) . ")";
    $saleStmt = $conn->prepare($saleSql);

    if (!$saleStmt) {
        throw new Exception('Failed to prepare sale insert.');
    }

    $saleStmt->bind_param($saleTypes, ...$saleValues);

    if (!$saleStmt->execute()) {
        throw new Exception('Failed to create sales record.');
    }

    $saleId = (int)$conn->insert_id;
    $saleStmt->close();

    $itemStmt = $conn->prepare("
        INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stockStmt = $conn->prepare("
        UPDATE products
        SET stock_quantity = stock_quantity - ?
        WHERE id = ? AND stock_quantity >= ?
    ");

    $movementStmt = null;
    if (tableExists($conn, 'stock_movements')) {
        $movementStmt = $conn->prepare("
            INSERT INTO stock_movements (product_id, movement_type, quantity, remarks, created_by)
            VALUES (?, 'stock_out', ?, ?, ?)
        ");
    }

    if (!$itemStmt || !$stockStmt) {
        throw new Exception('Failed to prepare sale item or stock queries.');
    }

    foreach ($normalizedItems as $item) {
        $productId = (int)$item['product_id'];
        $qty = (int)$item['quantity'];
        $unitPrice = (float)$item['unit_price'];
        $subtotal = (float)$item['subtotal'];

        $itemStmt->bind_param("iiidd", $saleId, $productId, $qty, $unitPrice, $subtotal);
        if (!$itemStmt->execute()) {
            throw new Exception('Failed to insert sale item.');
        }

        $stockStmt->bind_param("iii", $qty, $productId, $qty);
        $stockStmt->execute();

        if ($stockStmt->affected_rows <= 0) {
            throw new Exception('Stock deduction failed for product ID ' . $productId);
        }

        if ($movementStmt) {
            $remarks = 'Customer order processed: ' . $orderNo;
            $movementStmt->bind_param("iisi", $productId, $qty, $remarks, $salespersonId);
            $movementStmt->execute();
        }
    }

    $itemStmt->close();
    $stockStmt->close();
    if ($movementStmt) {
        $movementStmt->close();
    }

    if (in_array($paymentStatus, ['Unpaid', 'Partially Paid'], true) && tableExists($conn, 'accounts_receivable')) {
        $receivableStatus = 'Unpaid';

        if ($amountPaid > 0 && $balanceDue > 0) {
            $receivableStatus = 'Partially Paid';
        } elseif ($balanceDue <= 0) {
            $receivableStatus = 'Paid';
        }

        if (hasColumn($conn, 'accounts_receivable', 'notes')) {
            $arStmt = $conn->prepare("
                INSERT INTO accounts_receivable (
                    sale_id, customer_id, total_amount, amount_paid, balance_due, due_date, status, created_by, notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $notes = 'Created automatically from Over the Counter order ' . $orderNo;
            $arStmt->bind_param(
                "iidddssis",
                $saleId,
                $customerId,
                $totalAmount,
                $amountPaid,
                $balanceDue,
                $dueDate,
                $receivableStatus,
                $salespersonId,
                $notes
            );
        } else {
            $arStmt = $conn->prepare("
                INSERT INTO accounts_receivable (
                    sale_id, customer_id, total_amount, amount_paid, balance_due, due_date, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $arStmt->bind_param(
                "iidddssi",
                $saleId,
                $customerId,
                $totalAmount,
                $amountPaid,
                $balanceDue,
                $dueDate,
                $receivableStatus,
                $salespersonId
            );
        }

        if (!$arStmt || !$arStmt->execute()) {
            throw new Exception('Failed to create accounts receivable record.');
        }
        $arStmt->close();
    }

    return $saleId;
}

$customerName = trim($_POST['customer_name'] ?? ($_POST['full_name'] ?? ''));
$customerEmail = trim($_POST['customer_email'] ?? ($_POST['email'] ?? ''));
$customerPhone = trim($_POST['customer_phone'] ?? ($_POST['contact_number'] ?? ($_POST['phone'] ?? '')));
$customerAddress = trim($_POST['customer_address'] ?? ($_POST['address'] ?? ''));
$paymentMethod = normalizePaymentMethod($_POST['payment_method'] ?? '');
$requestedPaymentStatus = normalizePaymentStatus($_POST['requested_payment_status'] ?? ($_POST['payment_status'] ?? 'Unpaid'));
$amountPaidInput = (float)($_POST['amount_paid'] ?? 0);
$dueDate = trim($_POST['due_date'] ?? '');
$gcashName = trim($_POST['gcash_name'] ?? '');
$gcashNumber = trim($_POST['gcash_number'] ?? '');
$referenceNumber = trim($_POST['reference_number'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$cartDataRaw = $_POST['cart_data'] ?? '';
$customerUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

$proofFile = null;
if (isset($_FILES['proof_image']) && !empty($_FILES['proof_image']['name'])) {
    $proofFile = $_FILES['proof_image'];
} elseif (isset($_FILES['gcash_proof']) && !empty($_FILES['gcash_proof']['name'])) {
    $proofFile = $_FILES['gcash_proof'];
}

if ($customerName === '' || $customerPhone === '' || $customerAddress === '' || $cartDataRaw === '') {
    redirectBack('Missing required checkout fields.');
}

if (!in_array($paymentMethod, ['GCash', 'Over the Counter'], true)) {
    redirectBack('Invalid payment method.');
}

if (!in_array($requestedPaymentStatus, ['Paid', 'Unpaid', 'Partially Paid'], true)) {
    redirectBack('Invalid payment option.');
}

$cartItems = json_decode($cartDataRaw, true);
if (!is_array($cartItems) || empty($cartItems)) {
    redirectBack('Cart data is invalid or empty.');
}

$proofImagePath = null;
$normalizedItems = [];
$grandTotal = 0.00;

foreach ($cartItems as $item) {
    $productId = (int)($item['product_id'] ?? 0);
    $qty = max(1, (int)($item['qty'] ?? 1));

    if ($productId <= 0) {
        continue;
    }

    $stmt = $conn->prepare("
        SELECT id, product_name, product_code, selling_price, stock_quantity, is_active
        FROM products
        WHERE id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        redirectBack('Failed to prepare product validation query.');
    }

    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        redirectBack('A product in the cart was not found.');
    }

    if ((int)$product['is_active'] !== 1) {
        redirectBack('One of the selected products is inactive.');
    }

    if ((int)$product['stock_quantity'] < $qty) {
        redirectBack('Not enough stock for ' . $product['product_name'] . '.');
    }

    $price = (float)$product['selling_price'];
    $subtotal = $price * $qty;
    $grandTotal += $subtotal;

    $normalizedItems[] = [
        'product_id'   => (int)$product['id'],
        'product_name' => (string)$product['product_name'],
        'product_code' => (string)$product['product_code'],
        'quantity'     => $qty,
        'unit_price'   => $price,
        'subtotal'     => $subtotal
    ];
}

if (empty($normalizedItems)) {
    redirectBack('No valid items found in the cart.');
}

$amountPaid = 0.00;
$balanceDue = 0.00;

if ($requestedPaymentStatus === 'Paid') {
    $amountPaid = $grandTotal;
    $balanceDue = 0.00;
}

if ($requestedPaymentStatus === 'Unpaid') {
    $amountPaid = 0.00;
    $balanceDue = $grandTotal;

    if ($dueDate === '') {
        redirectBack('Due date is required for unpaid orders.');
    }
}

if ($requestedPaymentStatus === 'Partially Paid') {
    if ($amountPaidInput <= 0) {
        redirectBack('Amount paid is required for partially paid orders.');
    }

    if ($amountPaidInput >= $grandTotal) {
        redirectBack('Partially paid amount must be less than the grand total.');
    }

    if ($dueDate === '') {
        redirectBack('Due date is required for partially paid orders.');
    }

    $amountPaid = round($amountPaidInput, 2);
    $balanceDue = round($grandTotal - $amountPaid, 2);
}

if ($dueDate !== '') {
    $dueDateTs = strtotime($dueDate);
    if ($dueDateTs === false) {
        redirectBack('Invalid due date.');
    }

    $todayTs = strtotime(date('Y-m-d'));
    if ($dueDateTs < $todayTs) {
        redirectBack('Due date cannot be earlier than today.');
    }
}

$needsGCashProof = ($paymentMethod === 'GCash' && in_array($requestedPaymentStatus, ['Paid', 'Partially Paid'], true));
if ($needsGCashProof) {
    if ($gcashName === '' || $gcashNumber === '' || $referenceNumber === '') {
        redirectBack('Please complete all GCash fields.');
    }

    if (!$proofFile || empty($proofFile['name'])) {
        redirectBack('Proof of payment is required for paid or partially paid GCash orders.');
    }
}

if ($paymentMethod === 'GCash' && $proofFile && !empty($proofFile['name'])) {
    $uploadDir = __DIR__ . '/uploads/payment_proofs/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $tmpName = $proofFile['tmp_name'];
    $originalName = $proofFile['name'];
    $fileSize = (int)($proofFile['size'] ?? 0);
    $fileError = (int)($proofFile['error'] ?? 1);

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if ($fileError !== 0) {
        redirectBack('Failed to upload proof of payment.');
    }

    if (!in_array($extension, $allowed, true)) {
        redirectBack('Invalid proof image format.');
    }

    if ($fileSize > 5 * 1024 * 1024) {
        redirectBack('Proof image must not exceed 5MB.');
    }

    $newFileName = 'proof_' . time() . '_' . mt_rand(1000, 9999) . '.' . $extension;
    $destination = $uploadDir . $newFileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        redirectBack('Failed to upload proof of payment.');
    }

    $proofImagePath = 'uploads/payment_proofs/' . $newFileName;
}

if (!tableExists($conn, 'customer_orders')) {
    redirectBack('The customer_orders table is missing from your database.');
}

if (!tableExists($conn, 'customer_order_items')) {
    redirectBack('The customer_order_items table is missing from your database.');
}

$orderNo = 'ORD-' . date('Ymd-His') . '-' . mt_rand(100, 999);
$isGCashApprovalFlow = ($paymentMethod === 'GCash');

$orderStatus = $isGCashApprovalFlow ? 'Pending Approval' : 'Approved';
$displayPaymentStatus = $isGCashApprovalFlow
    ? match ($requestedPaymentStatus) {
        'Paid' => 'Submitted',
        'Unpaid' => 'Pending',
        'Partially Paid' => 'Submitted',
        default => 'Pending'
    }
    : ($requestedPaymentStatus === 'Paid' ? 'Paid' : 'Pending');

$conn->begin_transaction();

try {
    $orderColumns = [
        'order_no',
        'customer_user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'total_amount',
        'payment_method',
        'requested_payment_status',
        'amount_paid',
        'balance_due',
        'due_date',
        'payment_status',
        'order_status',
        'gcash_name',
        'gcash_number',
        'reference_number',
        'proof_image',
        'notes'
    ];

    $orderValues = [
        $orderNo,
        $customerUserId,
        $customerName,
        $customerEmail,
        $customerPhone,
        $customerAddress,
        $grandTotal,
        $paymentMethod,
        $requestedPaymentStatus,
        $amountPaid,
        $balanceDue,
        ($dueDate !== '' ? $dueDate : null),
        $displayPaymentStatus,
        $orderStatus,
        ($paymentMethod === 'GCash' ? $gcashName : ''),
        ($paymentMethod === 'GCash' ? $gcashNumber : ''),
        ($paymentMethod === 'GCash' ? $referenceNumber : ''),
        ($paymentMethod === 'GCash' ? $proofImagePath : null),
        $notes
    ];

    $orderTypes = "sissssdsddsssssssss";

    $orderSql = "INSERT INTO customer_orders (" . implode(', ', $orderColumns) . ") VALUES (" . implode(', ', array_fill(0, count($orderColumns), '?')) . ")";
    $stmt = $conn->prepare($orderSql);

    if (!$stmt) {
        throw new Exception('Failed to prepare customer order query: ' . $conn->error);
    }

    $stmt->bind_param($orderTypes, ...$orderValues);

    if (!$stmt->execute()) {
        throw new Exception('Failed to save customer order: ' . $stmt->error);
    }

    $orderId = (int)$conn->insert_id;
    $stmt->close();

    $itemStmt = $conn->prepare("
        INSERT INTO customer_order_items (
            order_id,
            product_id,
            quantity,
            unit_price,
            subtotal
        ) VALUES (?, ?, ?, ?, ?)
    ");

    if (!$itemStmt) {
        throw new Exception('Failed to prepare customer order item query.');
    }

    foreach ($normalizedItems as $item) {
        $itemStmt->bind_param(
            "iiidd",
            $orderId,
            $item['product_id'],
            $item['quantity'],
            $item['unit_price'],
            $item['subtotal']
        );

        if (!$itemStmt->execute()) {
            throw new Exception('Failed to save order item for ' . $item['product_name'] . '.');
        }
    }
    $itemStmt->close();

    if ($isGCashApprovalFlow) {
        $ownerIds = [];
        $ownerQuery = $conn->query("SELECT id FROM users WHERE role = 'owner' AND account_status = 'active'");
        if ($ownerQuery) {
            while ($owner = $ownerQuery->fetch_assoc()) {
                $ownerIds[] = (int)$owner['id'];
            }
        }

        foreach ($ownerIds as $ownerId) {
            createCustomerNotification(
                $conn,
                $ownerId,
                'New GCash Order',
                'Customer order ' . $orderNo . ' is waiting for approval.',
                'customer_order',
                $orderId
            );
        }

        if ($customerUserId) {
            createCustomerNotification(
                $conn,
                $customerUserId,
                'Order Submitted',
                'Your GCash order ' . $orderNo . ' has been submitted and is waiting for owner approval.',
                'customer_order_result',
                $orderId
            );
        }

        $conn->commit();

        $_SESSION['cart'] = [];
        unset($_SESSION['checkout_cart']);

        header("Location: order_success.php?order_no=" . urlencode($orderNo));
        exit();
    }

    $customerId = getOrCreateCustomer($conn, $customerName, $customerPhone, $customerEmail, $customerAddress);

    if (!tableExists($conn, 'sales') || !tableExists($conn, 'sale_items')) {
        throw new Exception('Required sales tables are missing from your database.');
    }

    $saleId = createSaleFromOrder(
        $conn,
        $customerUserId ?: 0,
        $customerId,
        $orderNo,
        $paymentMethod,
        $requestedPaymentStatus,
        $grandTotal,
        $amountPaid,
        $balanceDue,
        $dueDate,
        $normalizedItems
    );

    $setParts = [
        "order_status = 'Approved'",
        "payment_status = ?"
    ];
    $paramTypes = 'si';
    $paramValues = [$displayPaymentStatus, $orderId];

    if (hasColumn($conn, 'customer_orders', 'sale_id')) {
        array_splice($setParts, 1, 0, ["sale_id = ?"]);
        $paramTypes = 'isi';
        $paramValues = [$saleId, $displayPaymentStatus, $orderId];
    }

    if (hasColumn($conn, 'customer_orders', 'approved_at')) {
        $setParts[] = "approved_at = NOW()";
    }

    $updateSql = "UPDATE customer_orders SET " . implode(', ', $setParts) . " WHERE id = ?";
    $updateStmt = $conn->prepare($updateSql);

    if (!$updateStmt) {
        throw new Exception('Failed to prepare customer order update.');
    }

    $updateStmt->bind_param($paramTypes, ...$paramValues);

    if (!$updateStmt->execute()) {
        throw new Exception('Failed to finalize Over the Counter order.');
    }
    $updateStmt->close();

    if ($customerUserId) {
        createCustomerNotification(
            $conn,
            $customerUserId,
            'Order Processed',
            'Your order ' . $orderNo . ' has been processed successfully.',
            'customer_order_result',
            $orderId
        );
    }

    $conn->commit();

    $_SESSION['cart'] = [];
    unset($_SESSION['checkout_cart']);

    header("Location: order_success.php?order_no=" . urlencode($orderNo));
    exit();

} catch (Throwable $e) {
    $conn->rollback();
    redirectBack('Failed to place order. ' . $e->getMessage());
}
?>