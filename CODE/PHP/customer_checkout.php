<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error'] = 'Unauthorized access.';
    header("Location: /NexGen_Eval/CODE/PHP/customer_dashboard.php");
    exit();
}

function hasColumn(mysqli $conn, string $table, string $column): bool
{
    $table = str_replace('`', '``', $table);
    $column = str_replace('`', '``', $column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

$userId = (int)$_SESSION['user_id'];

$userFields = ['id', 'full_name', 'email'];
if (hasColumn($conn, 'users', 'customer_type')) $userFields[] = 'customer_type';
if (hasColumn($conn, 'users', 'verification_status')) $userFields[] = 'verification_status';
if (hasColumn($conn, 'users', 'discount_rate')) $userFields[] = 'discount_rate';
if (hasColumn($conn, 'users', 'phone')) $userFields[] = 'phone';
if (hasColumn($conn, 'users', 'address')) $userFields[] = 'address';

$sqlUser = "SELECT " . implode(', ', $userFields) . " FROM users WHERE id = ? LIMIT 1";
$stmtUser = $conn->prepare($sqlUser);
$stmtUser->bind_param("i", $userId);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$user) {
    $_SESSION['cart_flash'] = 'Customer account not found.';
    $_SESSION['cart_flash_type'] = 'error';
    header("Location: /NexGen_Eval/CODE/PHP/shopping_cart.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {
    $decodedCart = json_decode($_POST['cart_data'], true);

    if (is_array($decodedCart) && !empty($decodedCart)) {
        $_SESSION['checkout_cart'] = array_values($decodedCart);
    } else {
        $_SESSION['cart_flash'] = 'Invalid cart data received.';
        $_SESSION['cart_flash_type'] = 'error';
        header("Location: /NexGen_Eval/CODE/PHP/shopping_cart.php");
        exit();
    }
}

$cartItems = [];
if (isset($_SESSION['checkout_cart']) && is_array($_SESSION['checkout_cart']) && !empty($_SESSION['checkout_cart'])) {
    $cartItems = array_values($_SESSION['checkout_cart']);
} elseif (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $cartItems = array_values($_SESSION['cart']);
    $_SESSION['checkout_cart'] = $cartItems;
}

if (empty($cartItems)) {
    $_SESSION['cart_flash'] = 'Your cart is empty.';
    $_SESSION['cart_flash_type'] = 'warning';
    header("Location: /NexGen_Eval/CODE/PHP/shopping_cart.php");
    exit();
}

foreach ($cartItems as $index => $item) {
    $productId = (int)($item['product_id'] ?? 0);
    $qty = (int)($item['qty'] ?? 0);

    if ($productId <= 0 || $qty <= 0) {
        unset($cartItems[$index]);
        continue;
    }

    $checkStmt = $conn->prepare("
        SELECT id, product_name, product_code, selling_price, stock_quantity, product_image, is_active
        FROM products
        WHERE id = ?
        LIMIT 1
    ");
    $checkStmt->bind_param("i", $productId);
    $checkStmt->execute();
    $product = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if (!$product || (int)$product['is_active'] !== 1 || (int)$product['stock_quantity'] <= 0) {
        unset($cartItems[$index]);
        continue;
    }

    if ($qty > (int)$product['stock_quantity']) {
        $qty = (int)$product['stock_quantity'];
    }

    $cartItems[$index]['qty'] = $qty;
    $cartItems[$index]['price'] = (float)$product['selling_price'];
    $cartItems[$index]['stock'] = (int)$product['stock_quantity'];
    $cartItems[$index]['product_name'] = $product['product_name'];
    $cartItems[$index]['product_code'] = $product['product_code'];
    $cartItems[$index]['image'] = $product['product_image'] ?: 'uploads/products/default.png';
}

$cartItems = array_values($cartItems);
$_SESSION['checkout_cart'] = $cartItems;

if (empty($cartItems)) {
    $_SESSION['cart_flash'] = 'All selected items are no longer available.';
    $_SESSION['cart_flash_type'] = 'error';
    header("Location: /NexGen_Eval/CODE/PHP/shopping_cart.php");
    exit();
}

$discountRate = 0.00;
$customerType = strtolower((string)($user['customer_type'] ?? 'regular'));
$verificationStatus = strtolower((string)($user['verification_status'] ?? 'not_required'));

$isDiscountEligible = in_array($customerType, ['pwd', 'senior'], true) && $verificationStatus === 'approved';

if ($isDiscountEligible) {
    $discountRate = (float)($user['discount_rate'] ?? 20.00);
}

$subTotal = 0.00;
foreach ($cartItems as $item) {
    $subTotal += ((float)$item['price'] * (int)$item['qty']);
}

$discountAmount = $isDiscountEligible ? ($subTotal * ($discountRate / 100)) : 0.00;
$grandTotal = $subTotal - $discountAmount;
if ($grandTotal < 0) {
    $grandTotal = 0;
}

$message = $_SESSION['cart_flash'] ?? ($_SESSION['checkout_error'] ?? '');
$messageType = $_SESSION['cart_flash_type'] ?? 'error';
unset($_SESSION['cart_flash'], $_SESSION['cart_flash_type'], $_SESSION['checkout_error']);

$cartJson = htmlspecialchars(json_encode(array_values($cartItems)), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - NexGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/shopping_cart.css?v=19">
    <style>
        .checkout-form-box {
            display: flex;
            flex-direction: column;
            min-height: 760px;
            max-height: 760px;
        }

        .checkout-form-shell {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
        }

        .checkout-form-scroll {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding-right: 6px;
        }

        .checkout-form-scroll::-webkit-scrollbar {
            width: 8px;
        }

        .checkout-form-scroll::-webkit-scrollbar-thumb {
            background: rgba(255, 232, 166, 0.35);
            border-radius: 999px;
        }

        .checkout-form-scroll::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.08);
            border-radius: 999px;
        }

        .checkout-form-actions {
            flex-shrink: 0;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
        }

        .proof-upload-box {
            background: rgba(255, 255, 255, 0.07);
            border: 1px dashed rgba(255, 232, 166, 0.38);
            border-radius: 14px;
            padding: 14px;
        }

        .proof-upload-box input[type="file"] {
            width: 100%;
            border: none;
            border-radius: 14px;
            background: #eef3fb;
            color: #1f2f59;
            padding: 12px;
            font-size: 15px;
            outline: none;
        }

        .hidden {
            display: none !important;
        }

        @media (max-width: 1100px) {
            .checkout-form-box {
                min-height: 680px;
                max-height: 680px;
            }
        }

        @media (max-width: 700px) {
            .checkout-form-box {
                min-height: 620px;
                max-height: 620px;
            }
        }
    </style>
</head>
<body>
<div class="checkout-wrapper">
    <div class="checkout-header">
        <a href="/NexGen_Eval/CODE/PHP/shopping_cart.php" class="back-link">← Back to Shopping Cart</a>
        <h1>Checkout</h1>
        <p>Complete your details and place your order.</p>
    </div>

    <div class="checkout-layout">
        <section class="checkout-summary">
            <h2>Order Summary</h2>

            <div class="checkout-items-scroll <?php echo count($cartItems) > 5 ? 'scrollable' : ''; ?>">
                <?php foreach ($cartItems as $item): ?>
                    <?php
                        $qty = (int)$item['qty'];
                        $price = (float)$item['price'];
                        $lineTotal = $qty * $price;
                        $image = (string)($item['image'] ?? 'uploads/products/default.png');
                        $finalImage = '/NexGen_Eval/CODE/PHP/' . ltrim($image, '/');
                    ?>
                    <div class="checkout-item">
                        <img
                            src="<?php echo htmlspecialchars($finalImage); ?>"
                            alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                            class="checkout-item-image"
                            onerror="this.src='/NexGen_Eval/CODE/PHP/uploads/products/default.png';"
                        >
                        <div>
                            <div class="checkout-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                            <div class="checkout-item-meta">
                                Code: <?php echo htmlspecialchars($item['product_code'] ?? '-'); ?><br>
                                Qty: <?php echo $qty; ?> × ₱<?php echo number_format($price, 2); ?>
                            </div>
                        </div>
                        <div class="checkout-line-total">₱<?php echo number_format($lineTotal, 2); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <hr>

            <div class="summary-row">
                <span>Subtotal</span>
                <strong>₱<?php echo number_format($subTotal, 2); ?></strong>
            </div>

            <?php if ($isDiscountEligible && $discountRate > 0): ?>
                <div class="summary-row">
                    <span>Discount (<?php echo number_format($discountRate, 2); ?>%)</span>
                    <strong>- ₱<?php echo number_format($discountAmount, 2); ?></strong>
                </div>
            <?php endif; ?>

            <div class="summary-row total-row">
                <span>Grand Total</span>
                <strong>₱<?php echo number_format($grandTotal, 2); ?></strong>
            </div>
        </section>

        <section class="checkout-form-box">
            <h2>Customer Details</h2>

            <form action="/NexGen_Eval/CODE/PHP/place_customer_order.php" method="POST" enctype="multipart/form-data" class="checkout-form-shell" id="checkoutForm">
                <input type="hidden" name="cart_data" value="<?php echo $cartJson; ?>">

                <div class="checkout-form-scroll">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="customer_name" value="<?php echo htmlspecialchars($user['full_name'] ?? 'Customer'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="customer_email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="text" name="customer_phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <textarea name="customer_address" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method" id="paymentMethod" required>
                            <option value="GCash">GCash</option>
                            <option value="Over the Counter">Over the Counter</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Payment Status</label>
                        <select name="requested_payment_status" id="paymentStatus" required>
                            <option value="Paid">Paid</option>
                            <option value="Partially Paid">Partially Paid</option>
                            <option value="Unpaid" selected>Unpaid</option>
                        </select>
                    </div>

                    <div class="form-group" id="amountPaidGroup">
                        <label>Amount Paid</label>
                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            max="<?php echo htmlspecialchars(number_format($grandTotal, 2, '.', '')); ?>"
                            name="amount_paid"
                            id="amountPaidInput"
                            value="0.00"
                        >
                    </div>

                    <div class="form-group hidden" id="dueDateGroup">
                        <label>Due Date</label>
                        <input type="date" name="due_date" id="dueDateInput" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group hidden gcash-only-field" id="gcashNameGroup">
                        <label>GCash Account Name</label>
                        <input type="text" name="gcash_name" id="gcashNameInput">
                    </div>

                    <div class="form-group hidden gcash-only-field" id="gcashNumberGroup">
                        <label>GCash Number</label>
                        <input type="text" name="gcash_number" id="gcashNumberInput">
                    </div>

                    <div class="form-group hidden gcash-only-field" id="referenceNumberGroup">
                        <label>Reference Number</label>
                        <input type="text" name="reference_number" id="referenceNumberInput">
                    </div>

                    <div class="form-group proof-upload-box hidden gcash-only-field" id="gcashProofGroup">
                        <label>Proof of Payment</label>
                        <input type="file" name="proof_image" id="gcashProofInput" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-note">
                            Upload your GCash proof for Paid or Partially Paid GCash orders.
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Notes (Optional)</label>
                        <textarea name="notes" placeholder="Optional notes for your order"></textarea>
                    </div>
                </div>

                <div class="checkout-form-actions">
                    <button type="submit" class="checkout-submit-btn">Place Order</button>
                    <a href="/NexGen_Eval/CODE/PHP/shopping_cart.php" class="checkout-back-btn">Cancel</a>
                </div>
            </form>
        </section>
    </div>
</div>

<div class="toast <?php echo htmlspecialchars($messageType); ?> <?php echo $message !== '' ? 'show' : ''; ?>" id="toastBox">
    <?php echo htmlspecialchars($message); ?>
</div>

<script>
const paymentMethod = document.getElementById('paymentMethod');
const paymentStatus = document.getElementById('paymentStatus');
const gcashProofGroup = document.getElementById('gcashProofGroup');
const gcashProofInput = document.getElementById('gcashProofInput');
const amountPaidInput = document.getElementById('amountPaidInput');
const dueDateGroup = document.getElementById('dueDateGroup');
const dueDateInput = document.getElementById('dueDateInput');
const gcashNameInput = document.getElementById('gcashNameInput');
const gcashNumberInput = document.getElementById('gcashNumberInput');
const referenceNumberInput = document.getElementById('referenceNumberInput');
const gcashNameGroup = document.getElementById('gcashNameGroup');
const gcashNumberGroup = document.getElementById('gcashNumberGroup');
const referenceNumberGroup = document.getElementById('referenceNumberGroup');
const grandTotal = <?php echo json_encode((float)$grandTotal); ?>;

function toggleCheckoutFields() {
    const method = paymentMethod.value;
    const status = paymentStatus.value;
    const isGCash = method === 'GCash';

    gcashNameGroup.classList.toggle('hidden', !isGCash);
    gcashNumberGroup.classList.toggle('hidden', !isGCash);
    referenceNumberGroup.classList.toggle('hidden', !isGCash);

    const needsGCashFields = isGCash && (status === 'Paid' || status === 'Partially Paid');

    gcashProofGroup.classList.toggle('hidden', !isGCash);

    gcashNameInput.required = needsGCashFields;
    gcashNumberInput.required = needsGCashFields;
    referenceNumberInput.required = needsGCashFields;
    gcashProofInput.required = needsGCashFields;

    if (!isGCash) {
        gcashNameInput.value = '';
        gcashNumberInput.value = '';
        referenceNumberInput.value = '';
        gcashProofInput.value = '';
        gcashProofGroup.classList.add('hidden');
    } else {
        gcashProofGroup.classList.toggle('hidden', !needsGCashFields);
    }

    const showDueDate = status === 'Unpaid' || status === 'Partially Paid';
    dueDateGroup.classList.toggle('hidden', !showDueDate);
    dueDateInput.required = showDueDate;

    if (!showDueDate) {
        dueDateInput.value = '';
    }

    if (status === 'Paid') {
        amountPaidInput.value = grandTotal.toFixed(2);
        amountPaidInput.readOnly = true;
    } else if (status === 'Unpaid') {
        amountPaidInput.value = '0.00';
        amountPaidInput.readOnly = true;
    } else {
        if (parseFloat(amountPaidInput.value || '0') <= 0 || parseFloat(amountPaidInput.value || '0') >= grandTotal) {
            amountPaidInput.value = '';
        }
        amountPaidInput.readOnly = false;
    }
}

paymentMethod.addEventListener('change', toggleCheckoutFields);
paymentStatus.addEventListener('change', toggleCheckoutFields);
toggleCheckoutFields();

document.getElementById('checkoutForm').addEventListener('submit', function (e) {
    const status = paymentStatus.value;
    const method = paymentMethod.value;
    const amountPaid = parseFloat(amountPaidInput.value || '0');

    if (status === 'Partially Paid' && (isNaN(amountPaid) || amountPaid <= 0 || amountPaid >= grandTotal)) {
        e.preventDefault();
        alert('For partially paid orders, amount paid must be greater than 0 and less than the grand total.');
        return;
    }

    if ((status === 'Unpaid' || status === 'Partially Paid') && !dueDateInput.value) {
        e.preventDefault();
        alert('Please select a due date.');
        return;
    }

    if (method === 'GCash' && (status === 'Paid' || status === 'Partially Paid')) {
        if (!gcashNameInput.value.trim() || !gcashNumberInput.value.trim() || !referenceNumberInput.value.trim() || !gcashProofInput.value) {
            e.preventDefault();
            alert('Please complete all GCash details and upload the proof of payment.');
        }
    }
});

const toast = document.getElementById('toastBox');
if (toast && toast.classList.contains('show')) {
    setTimeout(() => {
        toast.classList.remove('show');
    }, 2500);
}
</script>
</body>
</html>