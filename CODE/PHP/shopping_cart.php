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

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

$cartItems = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$message = $_SESSION['cart_flash'] ?? '';
$messageType = $_SESSION['cart_flash_type'] ?? 'success';
unset($_SESSION['cart_flash'], $_SESSION['cart_flash_type']);

function buildRedirectUrl(int $categoryId, string $search): string
{
    $redirectParams = [];

    if ($categoryId > 0) {
        $redirectParams['category'] = $categoryId;
    }

    if ($search !== '') {
        $redirectParams['search'] = $search;
    }

    $redirectUrl = 'shopping_cart.php';
    if (!empty($redirectParams)) {
        $redirectUrl .= '?' . http_build_query($redirectParams);
    }

    return $redirectUrl;
}

/*
|--------------------------------------------------------------------------
| Refresh cart stock/price from live database
|--------------------------------------------------------------------------
*/
if (!empty($cartItems)) {
    foreach ($cartItems as $index => $item) {
        $productId = (int)($item['product_id'] ?? 0);

        if ($productId <= 0) {
            unset($_SESSION['cart'][$index]);
            continue;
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
            continue;
        }

        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();

        if (!$product || (int)$product['is_active'] !== 1 || (int)$product['stock_quantity'] <= 0) {
            unset($_SESSION['cart'][$index]);
            $_SESSION['cart_flash'] = 'Some cart items were removed because they are no longer available.';
            $_SESSION['cart_flash_type'] = 'warning';
            continue;
        }

        $liveStock = (int)$product['stock_quantity'];
        $currentQty = (int)($_SESSION['cart'][$index]['qty'] ?? 1);

        $_SESSION['cart'][$index]['product_code'] = (string)$product['product_code'];
        $_SESSION['cart'][$index]['product_name'] = (string)$product['product_name'];
        $_SESSION['cart'][$index]['category'] = (string)($product['category_name'] ?? '');
        $_SESSION['cart'][$index]['price'] = (float)$product['selling_price'];
        $_SESSION['cart'][$index]['stock'] = $liveStock;
        $_SESSION['cart'][$index]['image'] = (string)($product['product_image'] ?: 'uploads/products/default.png');

        if ($currentQty > $liveStock) {
            $_SESSION['cart'][$index]['qty'] = $liveStock;
            $_SESSION['cart_flash'] = 'Some cart quantities were adjusted because stock has changed.';
            $_SESSION['cart_flash_type'] = 'warning';
        }
    }

    $_SESSION['cart'] = array_values($_SESSION['cart']);
    $cartItems = $_SESSION['cart'];
}

/*
|--------------------------------------------------------------------------
| Handle cart actions
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $index = isset($_POST['index']) && $_POST['index'] !== '' ? (int)$_POST['index'] : -1;

    if ($action === 'update_qty' && isset($cartItems[$index])) {
        $requestedQty = (int)($_POST['qty'] ?? 0);

        if ($requestedQty <= 0) {
            $_SESSION['cart_flash'] = 'Please enter a valid quantity.';
            $_SESSION['cart_flash_type'] = 'error';
        } else {
            $productId = (int)($cartItems[$index]['product_id'] ?? 0);

            $stmt = $conn->prepare("
                SELECT stock_quantity, is_active
                FROM products
                WHERE id = ?
                LIMIT 1
            ");

            if ($stmt) {
                $stmt->bind_param("i", $productId);
                $stmt->execute();
                $result = $stmt->get_result();
                $product = $result->fetch_assoc();
                $stmt->close();

                if (!$product || (int)$product['is_active'] !== 1) {
                    $_SESSION['cart_flash'] = 'This product is no longer available.';
                    $_SESSION['cart_flash_type'] = 'error';
                } else {
                    $liveStock = (int)$product['stock_quantity'];

                    if ($liveStock <= 0) {
                        $_SESSION['cart_flash'] = 'This product is out of stock.';
                        $_SESSION['cart_flash_type'] = 'error';
                    } elseif ($requestedQty > $liveStock) {
                        $_SESSION['cart_flash'] = 'You cannot set a quantity higher than the available stock. Available stock: ' . $liveStock . '.';
                        $_SESSION['cart_flash_type'] = 'error';
                    } else {
                        $_SESSION['cart'][$index]['qty'] = $requestedQty;
                        $_SESSION['cart'][$index]['stock'] = $liveStock;
                        $_SESSION['cart_flash'] = 'Cart updated successfully.';
                        $_SESSION['cart_flash_type'] = 'success';
                    }
                }
            }
        }
    }

    if ($action === 'remove' && isset($cartItems[$index])) {
        array_splice($_SESSION['cart'], $index, 1);
        $_SESSION['cart_flash'] = 'Item removed from cart.';
        $_SESSION['cart_flash_type'] = 'warning';
    }

    if ($action === 'clear_cart') {
        $_SESSION['cart'] = [];
        $_SESSION['cart_flash'] = 'Cart cleared successfully.';
        $_SESSION['cart_flash_type'] = 'warning';
    }

    header("Location: " . buildRedirectUrl($categoryId, $search));
    exit();
}

$cartItems = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];

$totalItems = 0;
$grandTotal = 0;

foreach ($cartItems as $item) {
    $qty = (int)($item['qty'] ?? 1);
    $price = (float)($item['price'] ?? 0);
    $totalItems += $qty;
    $grandTotal += ($qty * $price);
}

$cartQuery = [];
if ($categoryId > 0) {
    $cartQuery['category'] = $categoryId;
}
if ($search !== '') {
    $cartQuery['search'] = $search;
}

$backToShopUrl = 'customer_shop.php' . (!empty($cartQuery) ? '?' . http_build_query($cartQuery) : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - NexGen Eval</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/shopping_cart.css?v=10">
</head>
<body>

<div class="page-shell">
    <div class="cart-page-header">
        <a href="<?php echo e($backToShopUrl); ?>" class="back-link">← Back to Products</a>
        <h1>Shopping Cart</h1>
        <p>Review your selected products before checkout.</p>
    </div>

    <div class="cart-grid">
        <section class="cart-panel">
            <div class="panel-head">
                <h2>Cart Items</h2>
            </div>

            <?php if (!empty($cartItems)): ?>
                <div class="table-wrap <?php echo count($cartItems) > 5 ? 'scrollable-cart' : ''; ?>">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Details</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $index => $item): ?>
                                <?php
                                    $qty = (int)($item['qty'] ?? 1);
                                    $price = (float)($item['price'] ?? 0);
                                    $lineTotal = $qty * $price;
                                    $image = (string)($item['image'] ?? 'uploads/products/default.png');
                                    $finalImage = '/NexGen_Eval/CODE/PHP/' . ltrim($image, '/');
                                ?>
                                <tr>
                                    <td>
                                        <img
                                            src="<?php echo e($finalImage); ?>"
                                            alt="<?php echo e($item['product_name'] ?? 'Product'); ?>"
                                            class="product-image"
                                            onerror="this.src='/NexGen_Eval/CODE/PHP/uploads/products/default.png';"
                                        >
                                    </td>

                                    <td>
                                        <div class="product-name"><?php echo e($item['product_name'] ?? 'Product'); ?></div>
                                        <div>Code: <?php echo e($item['product_code'] ?? '-'); ?></div>
                                        <div>Category: <?php echo e($item['category'] ?? '-'); ?></div>
                                        <div>Stock: <?php echo (int)($item['stock'] ?? 0); ?></div>
                                    </td>

                                    <td>₱<?php echo number_format($price, 2); ?></td>

                                    <td>
                                        <form method="POST" class="qty-box">
                                            <input type="hidden" name="action" value="update_qty">
                                            <input type="hidden" name="index" value="<?php echo $index; ?>">
                                            <input
                                                type="number"
                                                name="qty"
                                                class="qty-input"
                                                min="1"
                                                max="<?php echo (int)($item['stock'] ?? 1); ?>"
                                                value="<?php echo $qty; ?>"
                                            >
                                            <button type="submit" class="qty-btn">✓</button>
                                        </form>
                                    </td>

                                    <td>₱<?php echo number_format($lineTotal, 2); ?></td>

                                    <td>
                                        <button
                                            type="button"
                                            class="remove-btn open-confirm-modal"
                                            data-action="remove"
                                            data-index="<?php echo $index; ?>"
                                            data-message="Remove this item from cart?"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-message">Your cart is empty.</div>
            <?php endif; ?>
        </section>

        <aside class="summary-panel">
            <h2>Summary</h2>

            <div class="summary-row">
                <span>Total Items</span>
                <strong><?php echo (int)$totalItems; ?></strong>
            </div>

            <div class="summary-row total-row">
                <span>Grand Total</span>
                <strong>₱<?php echo number_format($grandTotal, 2); ?></strong>
            </div>

            <?php if (!empty($cartItems)): ?>
                <form action="customer_checkout.php" method="POST">
                    <input type="hidden" name="cart_data" value="<?php echo htmlspecialchars(json_encode(array_values($cartItems)), ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" class="primary-btn">Proceed to Checkout</button>
                </form>

                <button
                    type="button"
                    class="secondary-btn open-confirm-modal"
                    data-action="clear_cart"
                    data-index=""
                    data-message="Clear all items in cart?"
                >
                    Clear Cart
                </button>
            <?php else: ?>
                <a href="<?php echo e($backToShopUrl); ?>" class="secondary-btn">Back to Products</a>
            <?php endif; ?>
        </aside>
    </div>
</div>

<form method="POST" id="confirmActionForm" class="hidden-action-form">
    <input type="hidden" name="action" id="confirmActionInput" value="">
    <input type="hidden" name="index" id="confirmIndexInput" value="">
</form>

<div class="confirm-modal-overlay" id="confirmModalOverlay">
    <div class="confirm-modal-card">
        <div class="confirm-modal-icon">!</div>
        <h3>Confirmation</h3>
        <p id="confirmModalMessage">Are you sure?</p>

        <div class="confirm-modal-actions">
            <button type="button" class="confirm-cancel-btn" id="confirmCancelBtn">Cancel</button>
            <button type="button" class="confirm-ok-btn" id="confirmOkBtn">Yes</button>
        </div>
    </div>
</div>

<div class="toast <?php echo e($messageType); ?> <?php echo $message !== '' ? 'show' : ''; ?>" id="toastBox">
    <?php echo e($message); ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toast = document.getElementById('toastBox');
    if (toast.classList.contains('show')) {
        setTimeout(() => {
            toast.classList.remove('show');
        }, 2500);
    }

    const confirmModalOverlay = document.getElementById('confirmModalOverlay');
    const confirmModalMessage = document.getElementById('confirmModalMessage');
    const confirmCancelBtn = document.getElementById('confirmCancelBtn');
    const confirmOkBtn = document.getElementById('confirmOkBtn');
    const confirmActionForm = document.getElementById('confirmActionForm');
    const confirmActionInput = document.getElementById('confirmActionInput');
    const confirmIndexInput = document.getElementById('confirmIndexInput');

    let pendingAction = '';
    let pendingIndex = '';

    function openConfirmModal(message, action, indexValue) {
        pendingAction = action || '';
        pendingIndex = indexValue !== undefined ? indexValue : '';

        confirmModalMessage.textContent = message || 'Are you sure?';
        confirmModalOverlay.classList.add('show');
        document.body.classList.add('modal-open');
    }

    function closeConfirmModal() {
        confirmModalOverlay.classList.remove('show');
        document.body.classList.remove('modal-open');
        pendingAction = '';
        pendingIndex = '';
    }

    document.querySelectorAll('.open-confirm-modal').forEach(button => {
        button.addEventListener('click', function () {
            const message = this.getAttribute('data-message') || 'Are you sure?';
            const action = this.getAttribute('data-action') || '';
            const indexValue = this.getAttribute('data-index') || '';

            openConfirmModal(message, action, indexValue);
        });
    });

    confirmCancelBtn.addEventListener('click', closeConfirmModal);

    confirmOkBtn.addEventListener('click', function () {
        confirmActionInput.value = pendingAction;
        confirmIndexInput.value = pendingIndex;
        confirmActionForm.submit();
    });

    confirmModalOverlay.addEventListener('click', function (e) {
        if (e.target === confirmModalOverlay) {
            closeConfirmModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeConfirmModal();
        }
    });
});
</script>

</body>
</html>