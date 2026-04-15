<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['owner', 'employee'], true)) {
    $_SESSION['error'] = 'Only owners and employees can access Sales.';
    header("Location: /NexGen_Eval/CODE/PHP/dashboard.php");
    exit();
}

include 'config.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$isOwner = $role === 'owner';
$isEmployee = $role === 'employee';

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = " WHERE 1=1 ";
$params = [];
$types = "";

if ($filter !== 'All') {
    if (in_array($filter, ['Paid', 'Unpaid', 'Partially Paid', 'Fulfilled', 'Pending', 'Cancelled'], true)) {
        $where .= " AND (s.payment_status = ? OR s.order_status = ?) ";
        $params[] = $filter;
        $params[] = $filter;
        $types .= "ss";
    }
}

if (!empty($search)) {
    $where .= " AND (s.sales_no LIKE ? OR u.full_name LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

$sql = "
    SELECT 
        s.id,
        s.sales_no,
        s.total_amount,
        s.payment_status,
        s.payment_method,
        s.order_status,
        s.sale_date,
        u.full_name AS salesperson,
        COALESCE(SUM(si.quantity), 0) AS total_qty,
        GROUP_CONCAT(p.product_name SEPARATOR ', ') AS items_sold
    FROM sales s
    LEFT JOIN users u ON s.salesperson_id = u.id
    LEFT JOIN sale_items si ON s.id = si.sale_id
    LEFT JOIN products p ON si.product_id = p.id
    $where
    GROUP BY s.id
    ORDER BY s.sale_date DESC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$summarySql = "
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN payment_status = 'Paid' THEN 1 ELSE 0 END) AS paid_count,
        SUM(CASE WHEN payment_status = 'Unpaid' THEN 1 ELSE 0 END) AS unpaid_count,
        SUM(CASE WHEN payment_status = 'Partially Paid' THEN 1 ELSE 0 END) AS partial_count,
        SUM(CASE WHEN order_status = 'Fulfilled' THEN 1 ELSE 0 END) AS fulfilled_count,
        SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN payment_method = 'Gcash' OR payment_method = 'GCash' THEN 1 ELSE 0 END) AS gcash_count,
        SUM(CASE WHEN payment_method = 'Over the Counter' OR payment_method = 'Hand to Hand' OR payment_method = 'Cash' THEN 1 ELSE 0 END) AS over_the_counter_count
    FROM sales
";
$summaryResult = $conn->query($summarySql);
$summary = $summaryResult ? $summaryResult->fetch_assoc() : [
    'total_orders' => 0,
    'paid_count' => 0,
    'unpaid_count' => 0,
    'partial_count' => 0,
    'fulfilled_count' => 0,
    'pending_count' => 0,
    'gcash_count' => 0,
    'over_the_counter_count' => 0
];

$products = $conn->query("
    SELECT id, product_name, selling_price, stock_quantity
    FROM products
    WHERE is_active = 1
    ORDER BY product_name ASC
");

$productList = [];
while ($row = $products->fetch_assoc()) {
    $productList[] = $row;
}

$customers = $conn->query("
    SELECT id, customer_name, customer_code
    FROM customers
    WHERE status = 1
    ORDER BY customer_name ASC
");

$customerList = [];
if ($customers) {
    while ($row = $customers->fetch_assoc()) {
        $customerList[] = $row;
    }
}

function generateSalesNo() {
    return 'SAL-' . date('Ymd-His');
}

function badgeClassPayment($status) {
    return match($status) {
        'Paid' => 'badge paid',
        'Unpaid' => 'badge unpaid',
        'Partially Paid' => 'badge partial',
        default => 'badge'
    };
}

function badgeClassOrder($status) {
    return match($status) {
        'Fulfilled' => 'badge fulfilled',
        'Pending' => 'badge pending',
        'Cancelled' => 'badge cancelled',
        default => 'badge'
    };
}

$popupMessage = $_SESSION['success'] ?? $_SESSION['error'] ?? '';
$popupType = isset($_SESSION['success']) ? 'success' : (isset($_SESSION['error']) ? 'error' : '');
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Recording</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/sales_recording.css?v=6">
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/header.css?v=6">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<?php include 'header.php'; ?>

<?php if (!empty($popupMessage)): ?>
<div class="popup-overlay" id="popupOverlay">
    <div class="popup-box <?php echo $popupType; ?>">
        <h3><?php echo $popupType === 'success' ? 'Success' : 'Error'; ?></h3>
        <p><?php echo htmlspecialchars($popupMessage); ?></p>
    </div>
</div>
<?php endif; ?>

<div class="page-shell">
    <div class="header">
        <div class="header-left">
            <div class="header-title"><?php echo $isOwner ? 'Owner Sales' : 'Sales Recording'; ?></div>
        </div>
    </div>

    <div class="content">
        <div class="toolbar">
            <div class="filter-group">
                <?php
                $filters = ['All', 'Paid', 'Unpaid', 'Partially Paid', 'Fulfilled', 'Pending', 'Cancelled'];
                foreach ($filters as $f):
                    $query = http_build_query([
                        'filter' => $f,
                        'search' => $search
                    ]);
                ?>
                    <a href="?<?php echo $query; ?>" class="filter-pill <?php echo ($filter === $f) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($f); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="button" class="btn-primary" onclick="openSaleModal()">＋ New Sale</button>
                <a href="/NexGen_Eval/CODE/PHP/dashboard.php" class="btn-secondary">Back</a>
            </div>
        </div>

        <div class="card sales-table-card">
            <div class="table-wrap scrollable-sales-table">
                <table>
                    <thead>
                        <tr>
                            <th>Sales No.</th>
                            <th>Items Sold</th>
                            <th>Qty</th>
                            <th><?php echo $isOwner ? 'Recorded By' : 'Cashier'; ?></th>
                            <th>Total Amount</th>
                            <th>Payment Status</th>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Order Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['sales_no']); ?></strong></td>
                                    <td class="items-cell">
                                        <?php
                                        $items = $row['items_sold'] ?: 'No item details';
                                        echo htmlspecialchars(strlen($items) > 35 ? substr($items, 0, 35) . '...' : $items);
                                        ?>
                                    </td>
                                    <td><?php echo (int)$row['total_qty']; ?></td>
                                    <td><?php echo htmlspecialchars($row['salesperson'] ?: 'N/A'); ?></td>
                                    <td class="amount">₱<?php echo number_format($row['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="<?php echo badgeClassPayment($row['payment_status']); ?>">
                                            <?php echo htmlspecialchars($row['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td class="muted"><?php echo date("m/d/Y", strtotime($row['sale_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                                    <td>
                                        <span class="<?php echo badgeClassOrder($row['order_status']); ?>">
                                            <?php echo htmlspecialchars($row['order_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="sale_view.php?id=<?php echo $row['id']; ?>" class="btn-view">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="empty">No sales records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card flow-card">
            <div class="flow-title">Sales Flow</div>

            <div class="flow-grid">
                <div class="flow-total">
                    <small>Total Orders</small>
                    <strong><?php echo (int)($summary['total_orders'] ?? 0); ?></strong>
                </div>

                <div class="flow-columns">
                    <div class="flow-block">
                        <h3>Payment Status</h3>
                        <div class="flow-row flow-green">
                            <span>Paid</span>
                            <span><?php echo (int)($summary['paid_count'] ?? 0); ?></span>
                        </div>
                        <div class="flow-row flow-red">
                            <span>Unpaid</span>
                            <span><?php echo (int)($summary['unpaid_count'] ?? 0); ?></span>
                        </div>
                        <div class="flow-row flow-orange">
                            <span>Partially Paid</span>
                            <span><?php echo (int)($summary['partial_count'] ?? 0); ?></span>
                        </div>
                    </div>

                    <div class="flow-block">
                        <h3>Order Status</h3>
                        <div class="flow-row flow-green">
                            <span>Fulfilled</span>
                            <span><?php echo (int)($summary['fulfilled_count'] ?? 0); ?></span>
                        </div>
                        <div class="flow-row flow-orange">
                            <span>Pending</span>
                            <span><?php echo (int)($summary['pending_count'] ?? 0); ?></span>
                        </div>
                    </div>

                    <div class="flow-block">
                        <h3>Payment Method</h3>
                        <div class="flow-row flow-orange">
                            <span>GCash</span>
                            <span><?php echo (int)($summary['gcash_count'] ?? 0); ?></span>
                        </div>
                        <div class="flow-row flow-orange">
                            <span>Over the Counter</span>
                            <span><?php echo (int)($summary['over_the_counter_count'] ?? 0); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="legend">
                <div class="legend-item">
                    <span class="legend-dot" style="background: rgba(107, 190, 145, 0.65);"></span>
                    Paid / Fulfilled
                </div>
                <div class="legend-item">
                    <span class="legend-dot" style="background: rgba(220, 97, 97, 0.65);"></span>
                    Unpaid / Pending
                </div>
                <div class="legend-item">
                    <span class="legend-dot" style="background: rgba(229, 165, 83, 0.65);"></span>
                    GCash and Over the Counter are both tracked here
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="saleModal">
    <div class="sale-modal">
        <button type="button" class="modal-close" onclick="closeSaleModal()">&times;</button>
        <div class="modal-title">Add New Sale</div>

        <form id="saleForm" method="POST" action="/NexGen_Eval/CODE/PHP/process_sale_ajax.php">
            <div class="modal-grid">
                <div class="preview-panel">
                    <div class="preview-box">Preview</div>
                    <button type="button" class="upload-btn">Upload Receipt Image</button>
                </div>

                <div class="fields-panel">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Sales No.</label>
                            <input type="text" name="sales_no" value="<?php echo generateSalesNo(); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label><?php echo $isOwner ? 'Recorded By' : 'Cashier'; ?></label>
                            <input type="text" value="<?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Current User'; ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Payment Status</label>
                            <select name="payment_status" id="paymentStatus" required>
                                <option value="Paid">Paid</option>
                                <option value="Unpaid">Unpaid</option>
                                <option value="Partially Paid">Partially Paid</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="payment_method" required>
                                <option value="GCash">GCash</option>
                                <option value="Over the Counter">Over the Counter</option>
                            </select>
                        </div>

                        <div class="form-group full-span">
                            <label>Order Status</label>
                            <select name="order_status" required>
                                <option value="Fulfilled">Fulfilled</option>
                                <option value="Pending">Pending</option>
                            </select>
                        </div>

                        <div class="form-group full-span">
                            <button type="button" class="btn-primary" id="openCustomerBtn">＋ New Customer</button>
                            <label>Customer</label>
                            <select name="customer_id" id="customerSelect">
                                <option value="">Walk-in / Optional for Paid</option>
                                <?php foreach ($customerList as $customer): ?>
                                    <option value="<?php echo (int)$customer['id']; ?>">
                                        <?php echo htmlspecialchars($customer['customer_name'] . ' (' . $customer['customer_code'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" id="amountPaidGroup">
                            <label>Amount Paid</label>
                            <input type="number" step="0.01" min="0" name="amount_paid" id="amountPaidInput" value="0">
                        </div>

                        <div class="form-group" id="dueDateGroup">
                            <label>Due Date</label>
                            <input type="date" name="due_date" id="dueDateInput">
                        </div>
                    </div>

                    <div class="items-section">
                        <div class="items-title">Product Items</div>
                        <div class="items-header">
                            <div>Product</div>
                            <div>Qty</div>
                            <div>Unit Price</div>
                            <div>Subtotal</div>
                            <div>Remove</div>
                        </div>

                        <div id="itemsContainer"></div>

                        <button type="button" class="item-add-btn" onclick="addItemRow()">＋ Add Item</button>

                        <div class="sale-footer">
                            <div class="sale-total-card">
                                <small>Grand Total</small>
                                <strong>₱<span id="grandTotal">0.00</span></strong>
                            </div>

                            <div class="sale-actions">
                                <button type="button" class="cancel-btn" onclick="closeSaleModal()">Cancel</button>
                                <button type="submit" class="save-btn" id="saveSaleBtn">Save Sale</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="customerModal">
    <div class="sale-modal">
        <button type="button" class="modal-close" id="closeCustomerBtn">&times;</button>
        <div class="modal-title">Add Customer</div>

        <form id="customerForm" method="POST" action="/NexGen_Eval/CODE/PHP/customer_save.php">
            <input type="hidden" name="payment_status_context" id="paymentStatusContext" value="Paid">

            <div class="form-grid">
                <div class="form-group full-span">
                    <label>Customer Name</label>
                    <input type="text" name="customer_name" id="customerNameField" required>
                </div>

                <div class="form-group" id="phoneGroup">
                    <label>Phone</label>
                    <input type="text" name="phone" id="phoneField">
                </div>

                <div class="form-group" id="emailGroup">
                    <label>Email</label>
                    <input type="email" name="email" id="emailField">
                </div>

                <div class="form-group full-span" id="addressGroup">
                    <label>Address</label>
                    <textarea name="address" id="addressField" rows="3"></textarea>
                </div>

                <div class="form-group full-span">
                    <button type="submit" class="save-btn" id="saveCustomerBtn">Save Customer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<footer class="footer-section" id="footer-section">
    <div class="footer-top-line"></div>
    <p>Copyright © 2026 NexGen Micro-Enterprise</p>
</footer>

<?php include 'chatbot.php'; ?>

<script>
window.products = <?php echo json_encode($productList); ?>;
</script>
<script src="/NexGen_Eval/CODE/JS/header.js?v=6"></script>
<script src="/NexGen_Eval/CODE/JS/sales_recording.js?v=6"></script>
<script>
const popupOverlay = document.getElementById("popupOverlay");
if (popupOverlay) {
    setTimeout(() => {
        popupOverlay.remove();
    }, 3000);
}
</script>
</body>
</html>