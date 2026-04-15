<?php
session_start();
require_once("config.php");

/*
|--------------------------------------------------------------------------
| CUSTOMER ACCESS ONLY
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| NO CACHE
|--------------------------------------------------------------------------
*/
header("Expires: Tue, 01 Jan 2000 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

/*
|--------------------------------------------------------------------------
| REFRESH CART SESSION USING LIVE DATABASE STOCK
|--------------------------------------------------------------------------
*/
if (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $index => $item) {
        $productId = (int)($item['product_id'] ?? 0);

        if ($productId <= 0) {
            unset($_SESSION['cart'][$index]);
            continue;
        }

        $refreshStmt = $conn->prepare("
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

/*
|--------------------------------------------------------------------------
| LOAD CATEGORIES
|--------------------------------------------------------------------------
*/
$categories = [];
$catQuery = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
if ($catQuery) {
    while ($row = $catQuery->fetch_assoc()) {
        $categories[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| LOAD PRODUCTS
|--------------------------------------------------------------------------
*/
$sql = "
    SELECT
        p.id,
        p.product_code,
        p.product_name,
        p.selling_price,
        p.stock_quantity,
        p.product_image,
        p.category_id,
        p.is_active,
        c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (p.product_name LIKE ? OR p.product_code LIKE ? OR c.category_name LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($categoryId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
    $types .= "i";
}

$sql .= " ORDER BY p.product_name ASC";

$stmt = $conn->prepare($sql);
if ($stmt && !empty($params)) {
    $stmt->bind_param($types, ...$params);
}

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    die("Query error: " . $conn->error);
}

/*
|--------------------------------------------------------------------------
| CART COUNT
|--------------------------------------------------------------------------
*/
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int)($item['qty'] ?? 1);
    }
}

/*
|--------------------------------------------------------------------------
| FLASH MESSAGE
|--------------------------------------------------------------------------
*/
$flash = $_SESSION['cart_flash'] ?? '';
$flashType = $_SESSION['cart_flash_type'] ?? 'success';
unset($_SESSION['cart_flash'], $_SESSION['cart_flash_type']);

/*
|--------------------------------------------------------------------------
| CART URL WITH FILTER STATE
|--------------------------------------------------------------------------
*/
$cartQuery = [];
if ($categoryId > 0) {
    $cartQuery['category'] = $categoryId;
}
if ($search !== '') {
    $cartQuery['search'] = $search;
}
$cartUrl = 'shopping_cart.php' . (!empty($cartQuery) ? '?' . http_build_query($cartQuery) : '');

$selectedCategoryName = 'All Categories';
if ($categoryId > 0) {
    foreach ($categories as $category) {
        if ((int)$category['id'] === $categoryId) {
            $selectedCategoryName = $category['category_name'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Shop - NexGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/customer_shop.css?v=17">
    <style>
        .floating-message {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 10001;
            min-width: 260px;
            max-width: 360px;
            padding: 16px 18px;
            border-radius: 16px;
            font-weight: 700;
            color: #1f2f59;
            background: #ffffff;
            box-shadow: 0 12px 26px rgba(0, 0, 0, 0.20);
            border-left: 6px solid #e0b74f;
            opacity: 1;
            transform: translateY(0);
            transition: opacity 0.35s ease, transform 0.35s ease;
        }

        .floating-message.success {
            border-left-color: #28a745;
        }

        .floating-message.error {
            border-left-color: #d9534f;
        }

        .floating-message.warning {
            border-left-color: #e0b74f;
        }

        .floating-message.hide {
            opacity: 0;
            transform: translateY(14px);
        }

        .add-cart-btn.is-loading,
        .catalog-checkout-btn.is-loading,
        .modal-add-cart-btn.is-loading,
        .modal-checkout-btn.is-loading {
            opacity: 0.75;
            cursor: wait;
            pointer-events: none;
        }

        .shop-subtitle-note {
            margin-top: 6px;
            color: #eef5ff;
            font-size: 15px;
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="shop-shell">
    <div class="shop-header">
        <a href="customer_dashboard.php" class="back-link">← Back to Customer Dashboard</a>

        <div class="shop-title-wrap">
            <h1>Customer Shop</h1>
            <p>Browse available products and add them to your cart.</p>
            <div class="shop-subtitle-note">
                Current Category: <?php echo e($selectedCategoryName); ?>
            </div>
        </div>

        <a href="<?php echo e($cartUrl); ?>" class="cart-link icon-only" aria-label="Open cart">
            <span class="cart-icon">🛒</span>
            <span class="cart-badge" id="cartBadge"><?php echo (int)$cartCount; ?></span>
        </a>
    </div>

    <div class="shop-toolbar">
        <form method="GET" class="toolbar-form" id="shopFilterForm">
            <div class="search-box">
                <input
                    type="text"
                    name="search"
                    id="shopSearchInput"
                    placeholder="Search products, code, or category..."
                    value="<?php echo e($search); ?>"
                >
            </div>

            <div class="filter-box">
                <select name="category" id="categoryFilter">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int)$category['id']; ?>" <?php echo $categoryId === (int)$category['id'] ? 'selected' : ''; ?>>
                            <?php echo e($category['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="toolbar-btn">Apply</button>
            <a href="customer_shop.php" class="toolbar-btn secondary">Reset</a>
        </form>
    </div>

    <div class="product-grid">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($product = $result->fetch_assoc()): ?>
                <?php
                    $stock = (int)$product['stock_quantity'];
                    $maxQty = $stock > 0 ? $stock : 1;
                    $productId = (int)$product['id'];
                    $imagePath = !empty($product['product_image'])
                        ? "/NexGen_Eval/CODE/PHP/" . ltrim($product['product_image'], '/')
                        : "/NexGen_Eval/CODE/PHP/uploads/products/default.png";
                ?>
                <div
                    class="product-card"
                    id="product-<?php echo $productId; ?>"
                    data-product-id="<?php echo $productId; ?>"
                    data-product-name="<?php echo e($product['product_name']); ?>"
                    data-product-code="<?php echo e($product['product_code']); ?>"
                    data-product-category="<?php echo e($product['category_name'] ?: 'Uncategorized'); ?>"
                    data-product-price="<?php echo number_format((float)$product['selling_price'], 2, '.', ''); ?>"
                    data-product-stock="<?php echo $stock; ?>"
                    data-product-image="<?php echo e($imagePath); ?>"
                    data-product-search="<?php echo e($search); ?>"
                    data-product-categoryid="<?php echo (int)$categoryId; ?>"
                    data-product-active="<?php echo $stock > 0 ? '1' : '0'; ?>"
                >
                    <button type="button" class="catalog-image-button open-product-modal-btn" aria-label="View product details">
                        <div class="product-image-wrap">
                            <img
                                src="<?php echo e($imagePath); ?>"
                                alt="<?php echo e($product['product_name']); ?>"
                                class="product-image"
                                onerror="this.src='/NexGen_Eval/CODE/PHP/uploads/products/default.png';"
                            >
                        </div>
                    </button>

                    <div class="product-content catalog-content">
                        <div class="product-category"><?php echo e($product['category_name'] ?: 'Uncategorized'); ?></div>
                        <h3 class="catalog-product-name"><?php echo e($product['product_name']); ?></h3>

                        <div class="product-meta product-meta-centered">
                            <span class="price">₱<?php echo number_format((float)$product['selling_price'], 2); ?></span>
                        </div>

                        <?php if ($stock > 0): ?>
                            <div class="catalog-action-row">
                                <div class="catalog-qty-box">
                                    <label for="qty-<?php echo $productId; ?>">Qty</label>
                                    <input
                                        type="number"
                                        id="qty-<?php echo $productId; ?>"
                                        min="1"
                                        max="<?php echo $maxQty; ?>"
                                        value="1"
                                        class="product-qty-input"
                                        data-stock="<?php echo $maxQty; ?>"
                                    >
                                </div>

                                <button type="button" class="add-cart-btn catalog-add-btn card-add-to-cart-btn">
                                    Add to Cart
                                </button>

                                <button type="button" class="catalog-checkout-btn card-checkout-btn">
                                    Check Out
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="out-of-stock-box">Out of Stock</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-products">
                <h3>No products found.</h3>
                <p>Try changing the search or category filter.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash !== ''): ?>
    <div class="floating-message <?php echo e($flashType); ?>" id="floatingMessage">
        <?php echo e($flash); ?>
    </div>
<?php endif; ?>

<div class="product-modal-overlay" id="productModalOverlay" aria-hidden="true">
    <div class="product-modal-card" role="dialog" aria-modal="true" aria-labelledby="productModalTitle">
        <button type="button" class="product-modal-close" id="productModalClose" aria-label="Close product details">×</button>

        <div class="product-modal-layout">
            <div class="product-modal-image-side">
                <img
                    src="/NexGen_Eval/CODE/PHP/uploads/products/default.png"
                    alt="Product image"
                    class="product-modal-image"
                    id="modalProductImage"
                    onerror="this.src='/NexGen_Eval/CODE/PHP/uploads/products/default.png';"
                >
            </div>

            <div class="product-modal-info-side">
                <span class="product-category" id="modalProductCategory">Category</span>
                <h2 id="productModalTitle">Product Name</h2>
                <div class="product-modal-price" id="modalProductPrice">₱0.00</div>

                <div class="product-detail-list">
                    <div class="product-detail-item">
                        <span class="detail-label">Product Code</span>
                        <span class="detail-value" id="modalProductCode">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Stock Available</span>
                        <span class="detail-value" id="modalProductStock">0</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Category</span>
                        <span class="detail-value" id="modalProductCategoryText">-</span>
                    </div>

                    <div class="product-detail-item">
                        <span class="detail-label">Price</span>
                        <span class="detail-value" id="modalProductPriceText">₱0.00</span>
                    </div>
                </div>

                <div class="product-modal-form">
                    <div class="modal-qty-row">
                        <label for="modalQtyInput">Quantity</label>
                        <input type="number" id="modalQtyInput" min="1" value="1" required>
                    </div>

                    <div class="modal-action-row">
                        <button type="button" class="add-cart-btn modal-add-cart-btn" id="modalAddToCartBtn">
                            Add to Cart
                        </button>

                        <button type="button" class="modal-checkout-btn" id="modalCheckoutBtn">
                            Check Out
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const categoryFilter = document.getElementById('categoryFilter');
const shopFilterForm = document.getElementById('shopFilterForm');

const productModalOverlay = document.getElementById('productModalOverlay');
const productModalClose = document.getElementById('productModalClose');

const modalProductImage = document.getElementById('modalProductImage');
const modalProductCategory = document.getElementById('modalProductCategory');
const modalProductCategoryText = document.getElementById('modalProductCategoryText');
const productModalTitle = document.getElementById('productModalTitle');
const modalProductPrice = document.getElementById('modalProductPrice');
const modalProductPriceText = document.getElementById('modalProductPriceText');
const modalProductCode = document.getElementById('modalProductCode');
const modalProductStock = document.getElementById('modalProductStock');
const modalQtyInput = document.getElementById('modalQtyInput');
const modalAddToCartBtn = document.getElementById('modalAddToCartBtn');
const modalCheckoutBtn = document.getElementById('modalCheckoutBtn');

let activeProduct = null;

if (categoryFilter && shopFilterForm) {
    categoryFilter.addEventListener('change', function () {
        shopFilterForm.submit();
    });
}

function showFloatingMessage(message, type = 'success') {
    const oldMessage = document.getElementById('floatingMessage');
    if (oldMessage) {
        oldMessage.remove();
    }

    const div = document.createElement('div');
    div.id = 'floatingMessage';
    div.className = 'floating-message ' + type;
    div.textContent = message;
    document.body.appendChild(div);

    setTimeout(() => {
        div.classList.add('hide');
        setTimeout(() => div.remove(), 350);
    }, 2200);
}

function updateCartBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (badge) {
        badge.textContent = String(count);
    }
}

function setButtonLoading(button, isLoading, loadingText = 'Processing...') {
    if (!button) return;

    if (isLoading) {
        if (!button.dataset.originalText) {
            button.dataset.originalText = button.textContent;
        }
        button.textContent = loadingText;
        button.classList.add('is-loading');
        button.disabled = true;
    } else {
        button.textContent = button.dataset.originalText || 'Submit';
        button.classList.remove('is-loading');
        button.disabled = false;
    }
}

function getProductData(card) {
    return {
        id: card.dataset.productId || '',
        name: card.dataset.productName || '',
        code: card.dataset.productCode || '',
        category: card.dataset.productCategory || 'Uncategorized',
        price: parseFloat(card.dataset.productPrice || '0'),
        stock: parseInt(card.dataset.productStock || '0', 10),
        image: card.dataset.productImage || '/NexGen_Eval/CODE/PHP/uploads/products/default.png',
        search: card.dataset.productSearch || '',
        categoryId: card.dataset.productCategoryid || '0',
        active: card.dataset.productActive === '1'
    };
}

function normalizeQty(input, maxStock) {
    let qty = parseInt(input.value || '1', 10);

    if (isNaN(qty) || qty < 1) {
        qty = 1;
    }

    if (qty > maxStock) {
        qty = maxStock;
    }

    input.value = qty;
    return qty;
}

function openProductModal(card) {
    const data = getProductData(card);
    activeProduct = data;

    modalProductImage.src = data.image;
    modalProductCategory.textContent = data.category;
    modalProductCategoryText.textContent = data.category;
    productModalTitle.textContent = data.name;
    modalProductPrice.textContent = '₱' + data.price.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    modalProductPriceText.textContent = '₱' + data.price.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    modalProductCode.textContent = data.code || '-';
    modalProductStock.textContent = String(data.stock);

    modalQtyInput.value = 1;
    modalQtyInput.max = data.stock > 0 ? data.stock : 1;

    productModalOverlay.classList.add('show');
    document.body.classList.add('modal-open');
}

function closeProductModal() {
    productModalOverlay.classList.remove('show');
    document.body.classList.remove('modal-open');
}

async function addToCartAjax(productId, qty, categoryId, searchValue, triggerButton) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('qty', qty);
    formData.append('category', categoryId);
    formData.append('search', searchValue);

    try {
        setButtonLoading(triggerButton, true, 'Adding...');

        const response = await fetch('add_to_cart.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            showFloatingMessage(data.message || 'Failed to add product to cart.', 'error');
            return false;
        }

        updateCartBadge(data.cart_count || 0);
        showFloatingMessage(data.message || 'Product added to cart successfully.', 'success');
        return true;
    } catch (error) {
        showFloatingMessage('Something went wrong while adding to cart.', 'error');
        return false;
    } finally {
        setButtonLoading(triggerButton, false);
    }
}

document.querySelectorAll('.product-qty-input').forEach(function (input) {
    input.addEventListener('input', function () {
        const stock = parseInt(this.dataset.stock || '1', 10);
        normalizeQty(this, stock);
    });
});

document.querySelectorAll('.open-product-modal-btn').forEach(function (button) {
    button.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        const card = button.closest('.product-card');
        if (!card) return;

        openProductModal(card);
    });
});

document.querySelectorAll('.card-add-to-cart-btn').forEach(function (button) {
    button.addEventListener('click', async function () {
        const card = button.closest('.product-card');
        if (!card) return;

        const data = getProductData(card);
        if (!data.active || data.stock <= 0) {
            showFloatingMessage('This product is currently unavailable.', 'error');
            return;
        }

        const qtyInput = card.querySelector('.product-qty-input');
        if (!qtyInput) {
            showFloatingMessage('Quantity input not found.', 'error');
            return;
        }

        const qty = normalizeQty(qtyInput, data.stock);
        await addToCartAjax(data.id, qty, data.categoryId, data.search, button);
    });
});

document.querySelectorAll('.card-checkout-btn').forEach(function (button) {
    button.addEventListener('click', async function () {
        const card = button.closest('.product-card');
        if (!card) return;

        const data = getProductData(card);
        if (!data.active || data.stock <= 0) {
            showFloatingMessage('This product is currently unavailable.', 'error');
            return;
        }

        const qtyInput = card.querySelector('.product-qty-input');
        if (!qtyInput) {
            showFloatingMessage('Quantity input not found.', 'error');
            return;
        }

        const qty = normalizeQty(qtyInput, data.stock);
        const added = await addToCartAjax(data.id, qty, data.categoryId, data.search, button);

        if (added) {
            window.location.href = '/NexGen_Eval/CODE/PHP/customer_checkout.php';
        }
    });
});

modalQtyInput.addEventListener('input', function () {
    if (!activeProduct) return;
    normalizeQty(this, activeProduct.stock);
});

modalAddToCartBtn.addEventListener('click', async function () {
    if (!activeProduct || !activeProduct.active || activeProduct.stock <= 0) {
        showFloatingMessage('This product is currently unavailable.', 'error');
        return;
    }

    const qty = normalizeQty(modalQtyInput, activeProduct.stock);
    await addToCartAjax(
        activeProduct.id,
        qty,
        activeProduct.categoryId,
        activeProduct.search,
        modalAddToCartBtn
    );
});

modalCheckoutBtn.addEventListener('click', async function () {
    if (!activeProduct || !activeProduct.active || activeProduct.stock <= 0) {
        showFloatingMessage('This product is currently unavailable.', 'error');
        return;
    }

    const qty = normalizeQty(modalQtyInput, activeProduct.stock);
    const added = await addToCartAjax(
        activeProduct.id,
        qty,
        activeProduct.categoryId,
        activeProduct.search,
        modalCheckoutBtn
    );

    if (added) {
        window.location.href = '/NexGen_Eval/CODE/PHP/customer_checkout.php';
    }
});

productModalClose.addEventListener('click', closeProductModal);

productModalOverlay.addEventListener('click', function (e) {
    if (e.target === productModalOverlay) {
        closeProductModal();
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && productModalOverlay.classList.contains('show')) {
        closeProductModal();
    }
});

const floatingMessage = document.getElementById('floatingMessage');
if (floatingMessage) {
    setTimeout(() => {
        floatingMessage.classList.add('hide');
        setTimeout(() => {
            floatingMessage.remove();
        }, 350);
    }, 2200);
}
</script>

</body>
</html>