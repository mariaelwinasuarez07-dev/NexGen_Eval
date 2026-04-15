<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

header("Expires: Tue, 01 Jan 2000 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$categoryId = (int)($_GET['category'] ?? 0);

if ($categoryId <= 0) {
    header("Location: customer_dashboard.php");
    exit();
}

if (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $index => $item) {
        $productId = (int)($item['product_id'] ?? 0);

        if ($productId <= 0) {
            unset($_SESSION['cart'][$index]);
            continue;
        }

        $refreshStmt = $conn->prepare("
            SELECT p.id, p.product_code, p.product_name, p.selling_price, p.stock_quantity,
                   p.product_image, p.is_active, c.category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?
            LIMIT 1
        ");

        if (!$refreshStmt) {
            continue;
        }

        $refreshStmt->bind_param("i", $productId);
        $refreshStmt->execute();
        $refreshResult = $refreshStmt->get_result();
        $product = $refreshResult->fetch_assoc();
        $refreshStmt->close();

        if (!$product || (int)$product['is_active'] !== 1) {
            unset($_SESSION['cart'][$index]);
            continue;
        }

        $liveStock = (int)$product['stock_quantity'];

        if ($liveStock <= 0) {
            unset($_SESSION['cart'][$index]);
            continue;
        }

        $_SESSION['cart'][$index]['product_code'] = (string)$product['product_code'];
        $_SESSION['cart'][$index]['product_name'] = (string)$product['product_name'];
        $_SESSION['cart'][$index]['category'] = (string)($product['category_name'] ?? '');
        $_SESSION['cart'][$index]['price'] = (float)$product['selling_price'];
        $_SESSION['cart'][$index]['stock'] = $liveStock;
        $_SESSION['cart'][$index]['image'] = (string)($product['product_image'] ?: 'uploads/products/default.png');

        $currentQty = (int)($_SESSION['cart'][$index]['qty'] ?? 1);
        if ($currentQty > $liveStock) {
            $_SESSION['cart'][$index]['qty'] = $liveStock;
        }
    }

    $_SESSION['cart'] = array_values($_SESSION['cart']);
}

$categoryStmt = $conn->prepare("
    SELECT id, category_name
    FROM categories
    WHERE id = ?
    LIMIT 1
");
$categoryStmt->bind_param("i", $categoryId);
$categoryStmt->execute();
$categoryResult = $categoryStmt->get_result();
$selectedCategory = $categoryResult->fetch_assoc();
$categoryStmt->close();

if (!$selectedCategory) {
    header("Location: customer_dashboard.php");
    exit();
}

$productStmt = $conn->prepare("
    SELECT
        p.id,
        p.product_code,
        p.product_name,
        p.brand,
        p.unit,
        p.selling_price,
        p.stock_quantity,
        p.product_image,
        p.expiry_date,
        c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
      AND p.category_id = ?
    ORDER BY p.product_name ASC
");

if (!$productStmt) {
    die("Query error: " . $conn->error);
}

$productStmt->bind_param("i", $categoryId);
$productStmt->execute();
$productResult = $productStmt->get_result();

$products = [];
while ($row = $productResult->fetch_assoc()) {
    $products[] = $row;
}
$productStmt->close();

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int)($item['qty'] ?? 1);
    }
}

$flash = $_SESSION['cart_flash'] ?? '';
$flashType = $_SESSION['cart_flash_type'] ?? 'success';
unset($_SESSION['cart_flash'], $_SESSION['cart_flash_type']);

$checkoutUrl = 'shopping_cart.php?category=' . (int)$categoryId;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($selectedCategory['category_name']); ?> - NexGen Eval</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/customer_shop.css?v=23">
</head>
<body>

<div class="shop-shell">
    <div class="shop-header">
        <a href="customer_dashboard.php#available-products" class="back-link">← Back to Categories</a>

        <div class="shop-title-wrap">
            <h1><?php echo htmlspecialchars($selectedCategory['category_name']); ?></h1>
            <p>Browse products in this category and click the product image to view details.</p>
        </div>

        <a href="shopping_cart.php?category=<?php echo (int)$categoryId; ?>" class="cart-link icon-only" aria-label="Open cart">
            <span class="cart-icon">🛒</span>
            <?php if ($cartCount > 0): ?>
                <span class="cart-badge"><?php echo (int)$cartCount; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <div class="product-grid compact-product-grid">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): ?>
                <?php
                    $stock = (int)$product['stock_quantity'];
                    $imagePath = !empty($product['product_image'])
                        ? '/NexGen_Eval/CODE/PHP/' . ltrim($product['product_image'], '/')
                        : '/NexGen_Eval/CODE/PHP/uploads/products/default.png';

                    $expiryText = 'N/A';
                    if (!empty($product['expiry_date']) && $product['expiry_date'] !== '0000-00-00') {
                        $expiryText = $product['expiry_date'];
                    }
                ?>
                <div class="product-card catalog-card compact-catalog-card">
                    <button
                        type="button"
                        class="catalog-image-button open-product-modal"
                        data-id="<?php echo (int)$product['id']; ?>"
                        data-name="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES); ?>"
                        data-code="<?php echo htmlspecialchars($product['product_code'], ENT_QUOTES); ?>"
                        data-brand="<?php echo htmlspecialchars($product['brand'], ENT_QUOTES); ?>"
                        data-unit="<?php echo htmlspecialchars($product['unit'], ENT_QUOTES); ?>"
                        data-category="<?php echo htmlspecialchars($product['category_name'], ENT_QUOTES); ?>"
                        data-price="<?php echo number_format((float)$product['selling_price'], 2, '.', ''); ?>"
                        data-stock="<?php echo $stock; ?>"
                        data-image="<?php echo htmlspecialchars($imagePath, ENT_QUOTES); ?>"
                        data-expiry="<?php echo htmlspecialchars($expiryText, ENT_QUOTES); ?>"
                    >
                        <img
                            src="<?php echo htmlspecialchars($imagePath); ?>"
                            alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                            class="product-image"
                            onerror="this.src='/NexGen_Eval/CODE/PHP/uploads/products/default.png';"
                        >
                    </button>

                    <div class="product-content catalog-content compact-catalog-content">
                        <h3 class="catalog-product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                        <div class="price compact-price">₱<?php echo number_format((float)$product['selling_price'], 2); ?></div>

                        <div class="catalog-stock-row">
                            <?php if ($stock > 0): ?>
                                <span class="stock in-stock">In Stock: <?php echo $stock; ?></span>
                            <?php else: ?>
                                <span class="stock out-stock">Out of Stock</span>
                            <?php endif; ?>
                        </div>

                        <div class="catalog-action-row">
                            <form action="add_to_cart.php" method="POST" class="catalog-add-cart-form confirm-action-form">
                                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                <input type="hidden" name="category" value="<?php echo (int)$categoryId; ?>">
                                <input type="hidden" name="redirect_page" value="customer_products.php">
                                <input type="hidden" name="qty" value="1">

                                <?php if ($stock > 0): ?>
                                    <button
                                        type="submit"
                                        class="add-cart-btn catalog-add-btn"
                                        data-action-type="add"
                                        data-product-name="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES); ?>"
                                    >
                                        Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="soldout-btn catalog-add-btn" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </form>

                            <?php if ($stock > 0): ?>
                                <a
                                    href="<?php echo htmlspecialchars($checkoutUrl); ?>"
                                    class="catalog-checkout-btn confirm-checkout-link"
                                    data-action-type="checkout"
                                    data-product-name="<?php echo htmlspecialchars($product['product_name'], ENT_QUOTES); ?>"
                                >
                                    Check Out
                                </a>
                            <?php else: ?>
                                <button type="button" class="catalog-checkout-btn disabled-checkout-btn" disabled>Check Out</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-products">
                <h3>No products found.</h3>
                <p>No active products are available in this category right now.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="product-modal-overlay" id="productModalOverlay">
    <div class="product-modal-card">
        <button type="button" class="product-modal-close" id="productModalCloseBtn" aria-label="Close modal">&times;</button>

        <div class="product-modal-layout">
            <div class="product-modal-image-side">
                <img src="" alt="Product" id="modalProductImage" class="product-modal-image">
            </div>

            <div class="product-modal-info-side">
                <h2 id="modalProductName">Product Name</h2>
                <div class="product-modal-price" id="modalProductPrice">₱0.00</div>

                <div class="product-detail-list">
                    <div class="product-detail-item">
                        <span class="detail-label">Category</span>
                        <span class="detail-value" id="modalProductCategory">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Product Code</span>
                        <span class="detail-value" id="modalProductCode">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Brand</span>
                        <span class="detail-value" id="modalProductBrand">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Unit</span>
                        <span class="detail-value" id="modalProductUnit">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Stock</span>
                        <span class="detail-value" id="modalProductStock">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Expiry Date</span>
                        <span class="detail-value" id="modalProductExpiry">-</span>
                    </div>
                </div>

                <form action="add_to_cart.php" method="POST" class="product-modal-form confirm-action-form" id="modalAddToCartForm">
                    <input type="hidden" name="product_id" id="modalProductId" value="">
                    <input type="hidden" name="category" value="<?php echo (int)$categoryId; ?>">
                    <input type="hidden" name="redirect_page" value="customer_products.php">

                    <div class="modal-qty-row">
                        <label for="modalQty">Quantity</label>
                        <input type="number" name="qty" id="modalQty" min="1" value="1" required>
                    </div>

                    <div class="modal-action-row">
                        <button
                            type="submit"
                            class="add-cart-btn modal-add-cart-btn"
                            id="modalAddToCartBtn"
                            data-action-type="add"
                            data-product-name=""
                        >
                            Add to Cart
                        </button>

                        <a
                            href="<?php echo htmlspecialchars($checkoutUrl); ?>"
                            class="modal-checkout-btn confirm-checkout-link"
                            id="modalCheckoutBtn"
                            data-action-type="checkout"
                            data-product-name=""
                        >
                            Check Out
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="confirm-modal-overlay" id="confirmActionModal">
    <div class="confirm-modal-card">
        <div class="confirm-modal-icon">?</div>
        <h3 id="confirmActionTitle">Confirm Action</h3>
        <p id="confirmActionText">Are you sure you want to continue?</p>
        <div class="confirm-modal-actions">
            <button type="button" class="confirm-ok-btn" id="confirmActionOkBtn">Yes, add it</button>
            <button type="button" class="confirm-cancel-btn" id="confirmActionCancelBtn">Cancel</button>
        </div>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="floating-message <?php echo htmlspecialchars($flashType); ?>" id="floatingMessage">
        <?php echo htmlspecialchars($flash); ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalOverlay = document.getElementById('productModalOverlay');
    const closeBtn = document.getElementById('productModalCloseBtn');

    const modalProductId = document.getElementById('modalProductId');
    const modalProductImage = document.getElementById('modalProductImage');
    const modalProductName = document.getElementById('modalProductName');
    const modalProductPrice = document.getElementById('modalProductPrice');
    const modalProductCategory = document.getElementById('modalProductCategory');
    const modalProductCode = document.getElementById('modalProductCode');
    const modalProductBrand = document.getElementById('modalProductBrand');
    const modalProductUnit = document.getElementById('modalProductUnit');
    const modalProductStock = document.getElementById('modalProductStock');
    const modalProductExpiry = document.getElementById('modalProductExpiry');
    const modalQty = document.getElementById('modalQty');
    const modalAddToCartBtn = document.getElementById('modalAddToCartBtn');
    const modalCheckoutBtn = document.getElementById('modalCheckoutBtn');

    const confirmModal = document.getElementById('confirmActionModal');
    const confirmTitle = document.getElementById('confirmActionTitle');
    const confirmText = document.getElementById('confirmActionText');
    const confirmCancelBtn = document.getElementById('confirmActionCancelBtn');
    const confirmOkBtn = document.getElementById('confirmActionOkBtn');

    let pendingForm = null;
    let pendingCheckoutUrl = '';
    let pendingActionType = '';

    function openModal() {
        modalOverlay.classList.add('show');
        document.body.classList.add('modal-open');
    }

    function closeModal() {
        modalOverlay.classList.remove('show');
        document.body.classList.remove('modal-open');
    }

    function openConfirmModal(actionType, productName) {
        pendingActionType = actionType;

        if (actionType === 'checkout') {
            confirmTitle.textContent = 'Proceed to checkout?';
            if (productName) {
                confirmText.textContent = 'Do you want to check out "' + productName + '" now?';
            } else {
                confirmText.textContent = 'Do you want to proceed to checkout now?';
            }
            confirmOkBtn.textContent = 'Yes, check out';
        } else {
            confirmTitle.textContent = 'Add to cart?';
            if (productName) {
                confirmText.textContent = 'Do you want to add "' + productName + '" to your cart?';
            } else {
                confirmText.textContent = 'Do you want to add this product to your cart?';
            }
            confirmOkBtn.textContent = 'Yes, add it';
        }

        confirmModal.classList.add('show');
    }

    function closeConfirmModal() {
        confirmModal.classList.remove('show');
        pendingForm = null;
        pendingCheckoutUrl = '';
        pendingActionType = '';
    }

    document.querySelectorAll('.open-product-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            const stock = parseInt(this.dataset.stock || '0', 10);
            const productName = this.dataset.name || 'Product';

            modalProductId.value = this.dataset.id || '';
            modalProductImage.src = this.dataset.image || '/NexGen_Eval/CODE/PHP/uploads/products/default.png';
            modalProductName.textContent = productName;
            modalProductPrice.textContent = '₱' + (this.dataset.price || '0.00');
            modalProductCategory.textContent = this.dataset.category || '-';
            modalProductCode.textContent = this.dataset.code || '-';
            modalProductBrand.textContent = this.dataset.brand || '-';
            modalProductUnit.textContent = this.dataset.unit || '-';
            modalProductStock.textContent = stock;
            modalProductExpiry.textContent = this.dataset.expiry || 'N/A';

            modalQty.value = 1;
            modalQty.max = stock > 0 ? stock : 1;
            modalAddToCartBtn.setAttribute('data-product-name', productName);
            modalCheckoutBtn.setAttribute('data-product-name', productName);

            if (stock <= 0) {
                modalAddToCartBtn.textContent = 'Out of Stock';
                modalAddToCartBtn.disabled = true;
                modalQty.disabled = true;
                modalCheckoutBtn.classList.add('disabled-link');
                modalCheckoutBtn.setAttribute('aria-disabled', 'true');
            } else {
                modalAddToCartBtn.textContent = 'Add to Cart';
                modalAddToCartBtn.disabled = false;
                modalQty.disabled = false;
                modalCheckoutBtn.classList.remove('disabled-link');
                modalCheckoutBtn.removeAttribute('aria-disabled');
            }

            openModal();
        });
    });

    if (modalQty) {
        modalQty.addEventListener('input', function () {
            const max = parseInt(this.max || '1', 10);
            let value = parseInt(this.value || '1', 10);

            if (isNaN(value) || value < 1) {
                this.value = 1;
                return;
            }

            if (value > max) {
                this.value = max;
            }
        });
    }

    document.querySelectorAll('.confirm-action-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const submitButton = e.submitter || form.querySelector('[type="submit"]');
            if (!submitButton || submitButton.disabled) {
                return;
            }

            e.preventDefault();

            const productName = submitButton.getAttribute('data-product-name') || '';
            pendingForm = form;
            pendingCheckoutUrl = '';
            openConfirmModal('add', productName);
        });
    });

    document.querySelectorAll('.confirm-checkout-link').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (this.classList.contains('disabled-link') || this.hasAttribute('disabled')) {
                e.preventDefault();
                return;
            }

            e.preventDefault();
            pendingForm = null;
            pendingCheckoutUrl = this.getAttribute('href') || '';
            const productName = this.getAttribute('data-product-name') || '';
            openConfirmModal('checkout', productName);
        });
    });

    if (confirmCancelBtn) {
        confirmCancelBtn.addEventListener('click', closeConfirmModal);
    }

    if (confirmOkBtn) {
        confirmOkBtn.addEventListener('click', function () {
            if (pendingActionType === 'add' && pendingForm) {
                pendingForm.submit();
                return;
            }

            if (pendingActionType === 'checkout' && pendingCheckoutUrl) {
                window.location.href = pendingCheckoutUrl;
                return;
            }

            closeConfirmModal();
        });
    }

    if (confirmModal) {
        confirmModal.addEventListener('click', function (e) {
            if (e.target === confirmModal) {
                closeConfirmModal();
            }
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeModal);
    }

    if (modalOverlay) {
        modalOverlay.addEventListener('click', function (e) {
            if (e.target === modalOverlay) {
                closeModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModal();
            closeConfirmModal();
        }
    });

    const floatingMessage = document.getElementById('floatingMessage');
    if (floatingMessage) {
        setTimeout(() => {
            floatingMessage.classList.add('hide');
            setTimeout(() => {
                floatingMessage.remove();
            }, 400);
        }, 2200);
    }
});
</script>

</body>
</html>