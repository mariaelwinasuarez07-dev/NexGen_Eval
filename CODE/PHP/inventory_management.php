<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['owner', 'employee'], true)) {
    $_SESSION['error'] = 'Unauthorized access.';
    header("Location: /NexGen_Eval/CODE/PHP/dashboard.php");
    exit();
}

$displayName  = $_SESSION['username'] ?? 'Client';
$fullName     = $_SESSION['full_name'] ?? 'Client';
$profileImage = !empty($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'uploads/default.png';
$userId       = $_SESSION['user_id'];
$role         = $_SESSION['role'];
$isOwner      = $role === 'owner';
$isEmployee   = $role === 'employee';

$categories = [];
$categoryQuery = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");
if ($categoryQuery) {
    while ($row = $categoryQuery->fetch_assoc()) {
        $categories[] = $row;
    }
}

$search = trim($_GET['search'] ?? '');
$categoryFilter = intval($_GET['category'] ?? 0);
$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT p.*, c.category_name
    FROM products p
    INNER JOIN categories c ON p.category_id = c.id
    WHERE 1=1
";

$params = [];
$types = "";

if ($search !== '') {
    $sql .= " AND (p.product_name LIKE ? OR p.product_code LIKE ? OR p.brand LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "sss";
}

if ($categoryFilter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
    $types .= "i";
}

if ($statusFilter === 'active') {
    $sql .= " AND p.is_active = 1";
} elseif ($statusFilter === 'inactive') {
    $sql .= " AND p.is_active = 0";
} elseif ($statusFilter === 'low') {
    $sql .= " AND p.stock_quantity <= p.reorder_level AND p.stock_quantity > 0";
} elseif ($statusFilter === 'out') {
    $sql .= " AND p.stock_quantity <= 0";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    die("Query error: " . $conn->error);
}

$totalProducts = 0;
$totalProductsResult = $conn->query("SELECT COUNT(*) AS total FROM products");
if ($totalProductsResult && $row = $totalProductsResult->fetch_assoc()) {
    $totalProducts = (int)$row['total'];
}

$lowStockItems = [];
$lowStockQuery = $conn->query("
    SELECT product_name, product_code, stock_quantity, reorder_level, on_order_level
    FROM products
    WHERE is_active = 1
      AND stock_quantity <= reorder_level
      AND stock_quantity > 0
    ORDER BY stock_quantity ASC, product_name ASC
");
if ($lowStockQuery) {
    while ($row = $lowStockQuery->fetch_assoc()) {
        $lowStockItems[] = $row;
    }
}

$outOfStockItems = [];
$outOfStockQuery = $conn->query("
    SELECT product_name, product_code, stock_quantity, on_order_level
    FROM products
    WHERE is_active = 1
      AND stock_quantity <= 0
    ORDER BY product_name ASC
");
if ($outOfStockQuery) {
    while ($row = $outOfStockQuery->fetch_assoc()) {
        $outOfStockItems[] = $row;
    }
}
$outOfStockCount = count($outOfStockItems);

$recentMovements = [];
$movementQuery = $conn->query("
    SELECT sm.*, p.product_name, p.product_code
    FROM stock_movements sm
    INNER JOIN products p ON sm.product_id = p.id
    WHERE sm.created_at >= (NOW() - INTERVAL 1 DAY)
    ORDER BY sm.created_at DESC
");
if ($movementQuery) {
    while ($row = $movementQuery->fetch_assoc()) {
        $recentMovements[] = $row;
    }
}

$popupMessage = $_SESSION['inventory_success'] ?? $_SESSION['inventory_error'] ?? "";
$popupType = isset($_SESSION['inventory_success']) ? "success" : (isset($_SESSION['inventory_error']) ? "error" : "");
unset($_SESSION['inventory_success'], $_SESSION['inventory_error']);

function getInventoryState(array $product): array {
    $stock = (int)$product['stock_quantity'];
    $reorder = (int)$product['reorder_level'];
    $onOrder = (int)($product['on_order_level'] ?? 0);
    $isActive = (int)$product['is_active'] === 1;

    if (!$isActive) {
        return ['label' => 'Inactive', 'class' => 'inactive'];
    }

    if ($stock <= 0 && $onOrder > 0) {
        return ['label' => 'Out / Incoming', 'class' => 'warning'];
    }

    if ($stock <= 0) {
        return ['label' => 'Out of Stock', 'class' => 'danger'];
    }

    if ($stock <= $reorder && $onOrder > 0) {
        return ['label' => 'Low / Incoming', 'class' => 'warning'];
    }

    if ($stock <= $reorder) {
        return ['label' => 'Reorder Needed', 'class' => 'danger'];
    }

    return ['label' => 'Good Stock', 'class' => 'active'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - NexGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/inventory_management.css?v=3">
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/header.css?v=3">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<?php if (!empty($popupMessage)): ?>
<div class="popup-overlay" id="popupOverlay">
    <div class="popup-box <?php echo $popupType; ?>" id="popupBox">
        <div class="popup-icon"><?php echo $popupType === 'success' ? '✓' : '!'; ?></div>
        <h3><?php echo $popupType === 'success' ? 'Success' : 'Error'; ?></h3>
        <p><?php echo htmlspecialchars($popupMessage); ?></p>
    </div>
</div>
<?php endif; ?>

<div class="inventory-page">

<?php include 'header.php'; ?>

    <main class="inventory-wrapper">
        <section class="inventory-header">
            <div>
                <div class="header-top-line">
                    <a href="/NexGen_Eval/CODE/PHP/dashboard.php" class="back-dashboard-btn">← Back to Dashboard</a>
                </div>
                <h1>Inventory Management</h1>
                <p><?php echo $totalProducts; ?> registered products</p>
            </div>

            <div class="header-actions">
                <?php if ($isOwner): ?>
                    <a href="/NexGen_Eval/CODE/PHP/inventory_export.php" class="export-btn">Export Report</a>
                <?php endif; ?>

                <button class="category-btn" id="openCategoryModal" type="button">Manage Categories</button>
                <button class="open-modal-btn" id="openProductModal" type="button">+ Add Product</button>
            </div>
        </section>

        <section class="inventory-summary">
            <div class="summary-card summary-card-scroll">
                <div class="summary-card-head">
                    <h3>Low Stock Alerts</h3>
                    <span class="summary-pill"><?php echo count($lowStockItems); ?></span>
                </div>

                <?php if (!empty($lowStockItems)): ?>
                    <ul class="alert-list scroll-list">
                        <?php foreach ($lowStockItems as $item): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                <span>
                                    Code: <?php echo htmlspecialchars($item['product_code']); ?><br>
                                    <?php echo (int)$item['stock_quantity']; ?> left / reorder at <?php echo (int)$item['reorder_level']; ?><br>
                                    <?php echo (int)$item['on_order_level']; ?> incoming
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted-text">No low stock alerts right now.</p>
                <?php endif; ?>
            </div>

            <div class="summary-card summary-card-scroll">
                <div class="summary-card-head">
                    <h3>Out of Stock</h3>
                    <span class="summary-number-inline"><?php echo $outOfStockCount; ?></span>
                </div>

                <?php if (!empty($outOfStockItems)): ?>
                    <ul class="alert-list scroll-list">
                        <?php foreach ($outOfStockItems as $item): ?>
                            <li>
                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                <span>
                                    Code: <?php echo htmlspecialchars($item['product_code']); ?><br>
                                    Stock: <?php echo (int)$item['stock_quantity']; ?> • Incoming: <?php echo (int)$item['on_order_level']; ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted-text">No out of stock items right now.</p>
                <?php endif; ?>
            </div>

            <div class="summary-card summary-card-scroll">
                <div class="summary-card-head">
                    <h3>Recent Stock Movements</h3>
                    <span class="summary-pill"><?php echo count($recentMovements); ?> records</span>
                </div>

                <?php if (!empty($recentMovements)): ?>
                    <ul class="movement-list scroll-list">
                        <?php foreach ($recentMovements as $move): ?>
                            <li>
                                <span class="movement-type <?php echo $move['movement_type']; ?>">
                                    <?php echo $move['movement_type'] === 'stock_in' ? 'Stock In' : 'Stock Out'; ?>
                                </span>
                                <div>
                                    <strong><?php echo htmlspecialchars($move['product_name']); ?></strong>
                                    <small>
                                        Code: <?php echo htmlspecialchars($move['product_code']); ?> •
                                        Qty: <?php echo (int)$move['quantity']; ?> •
                                        <?php echo date("M d, Y h:i A", strtotime($move['created_at'])); ?>
                                    </small>
                                    <?php if (!empty($move['remarks'])): ?>
                                        <small><?php echo htmlspecialchars($move['remarks']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted-text">No stock movement records in the last 24 hours.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="inventory-toolbar">
            <form method="GET" class="toolbar-form">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search product, code, or brand..." value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <div class="filter-box">
                    <select name="category">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo ($categoryFilter == $category['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-box">
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo ($statusFilter === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($statusFilter === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="low" <?php echo ($statusFilter === 'low') ? 'selected' : ''; ?>>Low Stock</option>
                        <option value="out" <?php echo ($statusFilter === 'out') ? 'selected' : ''; ?>>Out of Stock</option>
                    </select>
                </div>

                <button type="submit" class="toolbar-btn">Apply</button>
                <a href="/NexGen_Eval/CODE/PHP/inventory_management.php" class="toolbar-btn secondary">Reset</a>
            </form>
        </section>

        <section class="inventory-table-card">
            <div class="table-scroll product-table-scroll">
                <table class="inventory-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Code</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Unit</th>
                            <th>Cost</th>
                            <th>Selling</th>
                            <th>Stock</th>
                            <?php if ($isOwner): ?>
                                <th>Reorder</th>
                                <th>On Order</th>
                            <?php endif; ?>
                            <th>Expiry</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($product = $result->fetch_assoc()): ?>
                            <?php
                                $stockClass = 'stock-good';
                                if ((int)$product['stock_quantity'] <= 0) {
                                    $stockClass = 'stock-out';
                                } elseif ((int)$product['stock_quantity'] <= (int)$product['reorder_level']) {
                                    $stockClass = 'stock-low';
                                }

                                $invState = getInventoryState($product);
                            ?>
                            <tr>
                                <td>
                                    <img src="/NexGen_Eval/CODE/PHP/<?php echo htmlspecialchars($product['product_image']); ?>" alt="Product" class="product-thumb">
                                </td>
                                <td><?php echo htmlspecialchars($product['product_code']); ?></td>
                                <td>
                                    <div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
                                    <div class="product-brand"><?php echo htmlspecialchars($product['brand'] ?? ''); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($product['unit']); ?></td>
                                <td>₱<?php echo number_format($product['cost_price'], 2); ?></td>
                                <td>₱<?php echo number_format($product['selling_price'], 2); ?></td>
                                <td><span class="stock-badge <?php echo $stockClass; ?>"><?php echo (int)$product['stock_quantity']; ?></span></td>

                                <?php if ($isOwner): ?>
                                    <td><?php echo (int)$product['reorder_level']; ?></td>
                                    <td><?php echo isset($product['on_order_level']) ? (int)$product['on_order_level'] : 0; ?></td>
                                <?php endif; ?>

                                <td><?php echo !empty($product['expiry_date']) ? htmlspecialchars($product['expiry_date']) : 'N/A'; ?></td>
                                <td>
                                    <span class="status-badge <?php echo $invState['class']; ?>">
                                        <?php echo htmlspecialchars($invState['label']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <button
                                            class="table-btn edit-btn"
                                            type="button"
                                            data-id="<?php echo (int)$product['id']; ?>"
                                            data-code="<?php echo htmlspecialchars($product['product_code']); ?>"
                                            data-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                            data-category="<?php echo (int)$product['category_id']; ?>"
                                            data-brand="<?php echo htmlspecialchars($product['brand']); ?>"
                                            data-unit="<?php echo htmlspecialchars($product['unit']); ?>"
                                            data-cost="<?php echo htmlspecialchars($product['cost_price']); ?>"
                                            data-selling="<?php echo htmlspecialchars($product['selling_price']); ?>"
                                            data-stock="<?php echo (int)$product['stock_quantity']; ?>"
                                            data-reorder="<?php echo (int)$product['reorder_level']; ?>"
                                            data-onorder="<?php echo isset($product['on_order_level']) ? (int)$product['on_order_level'] : 0; ?>"
                                            data-expiry="<?php echo htmlspecialchars($product['expiry_date'] ?? ''); ?>"
                                            data-description="<?php echo htmlspecialchars($product['description'] ?? ''); ?>"
                                            data-active="<?php echo (int)$product['is_active']; ?>"
                                            data-image="<?php echo htmlspecialchars($product['product_image']); ?>"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            class="table-btn stock-btn"
                                            type="button"
                                            data-stock-id="<?php echo (int)$product['id']; ?>"
                                            data-stock-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                            data-current-onorder="<?php echo isset($product['on_order_level']) ? (int)$product['on_order_level'] : 0; ?>"
                                        >
                                            Stock In/Out
                                        </button>

                                        <?php if ($isOwner): ?>
                                            <a
                                                href="/NexGen_Eval/CODE/PHP/inventory_delete.php?id=<?php echo (int)$product['id']; ?>"
                                                class="table-btn delete-btn"
                                                onclick="return confirm('Are you sure you want to delete this product?');"
                                            >
                                                Delete
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $isOwner ? 13 : 11; ?>" class="empty-state">No products found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div class="modal-overlay" id="productModal">
        <div class="product-modal">
            <div class="modal-header">
                <h2>Add New Product</h2>
                <button type="button" class="close-modal-btn" id="closeProductModal">&times;</button>
            </div>

            <form action="/NexGen_Eval/CODE/PHP/inventory_save.php" method="POST" enctype="multipart/form-data" class="product-form">
                <div class="form-image-preview">
                    <img src="/NexGen_Eval/IMAGES/default-product.png" alt="Preview" id="previewImage">
                    <label for="product_image" class="image-upload-label">Upload Product Image</label>
                    <input type="file" name="product_image" id="product_image" accept="image/*">
                </div>

                <div class="form-fields">
                    <div class="form-group">
                        <label>Product Code</label>
                        <input type="text" name="product_code" required>
                    </div>

                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="product_name" required>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand">
                    </div>

                    <div class="form-group">
                        <label>Unit</label>
                        <input type="text" name="unit" placeholder="e.g. pcs, bottle, pack, kilo" required>
                    </div>

                    <div class="form-group">
                        <label>Cost Price</label>
                        <input type="number" step="0.01" min="0" name="cost_price" required>
                    </div>

                    <div class="form-group">
                        <label>Selling Price</label>
                        <input type="number" step="0.01" min="0" name="selling_price" required>
                    </div>

                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" min="0" name="stock_quantity" required>
                    </div>

                    <?php if ($isOwner): ?>
                        <div class="form-group">
                            <label>Reorder Level</label>
                            <input type="number" min="0" name="reorder_level" value="5" required>
                        </div>

                        <div class="form-group">
                            <label>On Order Level</label>
                            <input type="number" min="0" name="on_order_level" value="0" required>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date">
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description" rows="4"></textarea>
                    </div>

                    <div class="form-group form-actions full-width">
                        <button type="submit" class="save-btn">Save Product</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="editProductModal">
        <div class="product-modal">
            <div class="modal-header">
                <h2>Edit Product</h2>
                <button type="button" class="close-modal-btn" id="closeEditProductModal">&times;</button>
            </div>

            <form action="/NexGen_Eval/CODE/PHP/inventory_update.php" method="POST" enctype="multipart/form-data" class="product-form">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="old_image" id="edit_old_image">

                <div class="form-image-preview">
                    <img src="/NexGen_Eval/IMAGES/default-product.png" alt="Preview" id="editPreviewImage">
                    <label for="edit_product_image" class="image-upload-label">Change Product Image</label>
                    <input type="file" name="product_image" id="edit_product_image" accept="image/*">
                </div>

                <div class="form-fields">
                    <div class="form-group">
                        <label>Product Code</label>
                        <input type="text" name="product_code" id="edit_product_code" required>
                    </div>

                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="product_name" id="edit_product_name" required>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" id="edit_category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand" id="edit_brand">
                    </div>

                    <div class="form-group">
                        <label>Unit</label>
                        <input type="text" name="unit" id="edit_unit" required>
                    </div>

                    <div class="form-group">
                        <label>Cost Price</label>
                        <input type="number" step="0.01" min="0" name="cost_price" id="edit_cost_price" required>
                    </div>

                    <div class="form-group">
                        <label>Selling Price</label>
                        <input type="number" step="0.01" min="0" name="selling_price" id="edit_selling_price" required>
                    </div>

                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" min="0" name="stock_quantity" id="edit_stock_quantity" required>
                    </div>

                    <?php if ($isOwner): ?>
                        <div class="form-group">
                            <label>Reorder Level</label>
                            <input type="number" min="0" name="reorder_level" id="edit_reorder_level" required>
                        </div>

                        <div class="form-group">
                            <label>On Order Level</label>
                            <input type="number" min="0" name="on_order_level" id="edit_on_order_level" required>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date" id="edit_expiry_date">
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="is_active" id="edit_is_active" required>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description" rows="4" id="edit_description"></textarea>
                    </div>

                    <div class="form-group form-actions full-width">
                        <button type="submit" class="save-btn">Update Product</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="stockModal">
        <div class="stock-modal">
            <div class="modal-header">
                <h2>Stock Movement</h2>
                <button type="button" class="close-modal-btn" id="closeStockModal">&times;</button>
            </div>

            <form action="/NexGen_Eval/CODE/PHP/inventory_stock.php" method="POST" class="stock-form">
                <input type="hidden" name="product_id" id="stock_product_id">

                <div class="form-group full-width">
                    <label>Product</label>
                    <input type="text" id="stock_product_name" readonly>
                </div>

                <div class="form-group">
                    <label>Movement Type</label>
                    <select name="movement_type" id="stock_movement_type" required>
                        <option value="stock_in">Stock In</option>
                        <option value="stock_out">Stock Out</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" name="quantity" min="1" required>
                </div>

                <?php if ($isOwner): ?>
                    <div class="form-group">
                        <label>Current On Order</label>
                        <input type="number" id="stock_current_on_order" readonly>
                    </div>

                    <div class="form-group" id="onOrderOwnerFields">
                        <label>Add to On Order</label>
                        <input type="number" name="on_order_add" id="on_order_add" min="0" value="0">
                    </div>

                    <div class="form-group full-width" id="deductOnOrderWrap">
                        <label style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" name="deduct_from_on_order" id="deduct_from_on_order" value="1">
                            Deduct this stock-in quantity from On Order
                        </label>
                    </div>
                <?php endif; ?>

                <div class="form-group full-width">
                    <label>Remarks</label>
                    <textarea name="remarks" rows="3" placeholder="Optional remarks"></textarea>
                </div>

                <div class="form-group form-actions full-width">
                    <button type="submit" class="save-btn">Save Movement</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="categoryModal">
        <div class="category-modal">
            <div class="modal-header">
                <h2>Manage Categories</h2>
                <button type="button" class="close-modal-btn" id="closeCategoryModal">&times;</button>
            </div>

            <form action="/NexGen_Eval/CODE/PHP/category_save.php" method="POST" class="category-form">
                <div class="form-group full-width">
                    <label>New Category Name</label>
                    <input type="text" name="category_name" required>
                </div>

                <div class="form-group form-actions full-width">
                    <button type="submit" class="save-btn">Add Category</button>
                </div>
            </form>

            <div class="category-list-wrap">
                <h3>Existing Categories</h3>
                <ul class="category-list">
                    <?php foreach ($categories as $category): ?>
                        <li><?php echo htmlspecialchars($category['category_name']); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <footer class="footer-section" id="footer-section">
        <div class="footer-top-line"></div>
        <p>Copyright © 2026 NexGen Micro-Enterprise</p>
    </footer>
</div>

<?php include 'chatbot.php'; ?>
<script src="/NexGen_Eval/CODE/JS/inventory_management.js?v=3"></script>
</body>
</html>