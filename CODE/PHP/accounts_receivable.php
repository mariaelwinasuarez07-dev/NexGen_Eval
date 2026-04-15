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

function tableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

if (!tableExists($conn, 'accounts_receivable')) {
    $_SESSION['error'] = 'Accounts receivable table does not exist yet.';
    header("Location: /NexGen_Eval/CODE/PHP/dashboard.php");
    exit();
}

$displayName = $_SESSION['username'] ?? 'Client';
$fullName = $_SESSION['full_name'] ?? 'Client';
$profileImage = !empty($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'uploads/default.png';
$role = $_SESSION['role'];

$today = date('Y-m-d');

$overdueUpdateStmt = $conn->prepare("
    UPDATE accounts_receivable
    SET status = 'Overdue'
    WHERE balance_due > 0
      AND due_date IS NOT NULL
      AND due_date <> '0000-00-00'
      AND due_date < ?
      AND status IN ('Unpaid', 'Partially Paid')
");
if ($overdueUpdateStmt) {
    $overdueUpdateStmt->bind_param("s", $today);
    $overdueUpdateStmt->execute();
    $overdueUpdateStmt->close();
}

$conn->query("
    UPDATE accounts_receivable
    SET status = 'Paid'
    WHERE balance_due <= 0
");

$conn->query("
    UPDATE accounts_receivable
    SET status = 'Partially Paid'
    WHERE balance_due > 0
      AND amount_paid > 0
      AND (due_date >= CURDATE() OR due_date IS NULL OR due_date = '0000-00-00')
");

$conn->query("
    UPDATE accounts_receivable
    SET status = 'Unpaid'
    WHERE balance_due > 0
      AND amount_paid <= 0
      AND (due_date >= CURDATE() OR due_date IS NULL OR due_date = '0000-00-00')
");

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = " WHERE 1=1 ";
$params = [];
$types = "";

if ($search !== '') {
    $where .= " AND (c.customer_name LIKE ? OR s.sales_no LIKE ? OR c.customer_code LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($statusFilter !== '' && in_array($statusFilter, ['Unpaid', 'Partially Paid', 'Paid', 'Overdue'], true)) {
    $where .= " AND ar.status = ? ";
    $params[] = $statusFilter;
    $types .= "s";
}

$sql = "
    SELECT
        ar.*,
        c.customer_name,
        c.customer_code,
        s.sales_no,
        s.payment_method
    FROM accounts_receivable ar
    INNER JOIN customers c ON ar.customer_id = c.id
    INNER JOIN sales s ON ar.sale_id = s.id
    $where
    ORDER BY
        CASE
            WHEN ar.status = 'Overdue' THEN 1
            WHEN ar.status = 'Unpaid' THEN 2
            WHEN ar.status = 'Partially Paid' THEN 3
            ELSE 4
        END,
        ar.due_date ASC,
        ar.created_at DESC
";

$stmt = $conn->prepare($sql);
if ($stmt && !empty($params)) {
    $stmt->bind_param($types, ...$params);
}
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = false;
}

$summary = [
    'total_receivables' => 0,
    'total_balance_due' => 0,
    'overdue_count' => 0,
    'unpaid_count' => 0,
    'partial_count' => 0
];

$summaryQuery = $conn->query("
    SELECT
        COUNT(*) AS total_receivables,
        COALESCE(SUM(balance_due), 0) AS total_balance_due,
        SUM(CASE WHEN status = 'Overdue' THEN 1 ELSE 0 END) AS overdue_count,
        SUM(CASE WHEN status = 'Unpaid' THEN 1 ELSE 0 END) AS unpaid_count,
        SUM(CASE WHEN status = 'Partially Paid' THEN 1 ELSE 0 END) AS partial_count
    FROM accounts_receivable
");
if ($summaryQuery) {
    $summary = $summaryQuery->fetch_assoc();
}

$popupMessage = $_SESSION['success'] ?? $_SESSION['error'] ?? "";
$popupType = isset($_SESSION['success']) ? "success" : (isset($_SESSION['error']) ? "error" : "");
unset($_SESSION['success'], $_SESSION['error']);

function arBadge($status) {
    return match ($status) {
        'Paid' => 'badge paid',
        'Unpaid' => 'badge unpaid',
        'Partially Paid' => 'badge partial',
        'Overdue' => 'badge overdue',
        default => 'badge'
    };
}

function safeDateDisplay($dateValue): string
{
    $dateValue = trim((string)$dateValue);
    if ($dateValue === '' || $dateValue === '0000-00-00') {
        return 'N/A';
    }
    return htmlspecialchars($dateValue);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounts Receivable - NexGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/header.css?v=20">
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/accounts_receivable.css?v=20">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<?php include 'header.php'; ?>

<?php if (!empty($popupMessage)): ?>
<div class="popup-overlay" id="popupOverlay">
    <div class="popup-box <?php echo $popupType; ?>" id="popupBox">
        <h3><?php echo $popupType === 'success' ? 'Success' : 'Error'; ?></h3>
        <p><?php echo htmlspecialchars($popupMessage); ?></p>
    </div>
</div>
<?php endif; ?>

<div class="receivable-page">
    <div class="receivable-shell">

        <section class="receivable-hero">
            <div class="receivable-hero-text">
                <h1>Accounts Receivable</h1>
                <p>Monitor unpaid, partial, and overdue customer balances.</p>
            </div>
        </section>

        <section class="receivable-summary">
            <div class="summary-card">
                <span class="summary-label">Total Receivables</span>
                <strong class="summary-value"><?php echo (int)$summary['total_receivables']; ?></strong>
            </div>

            <div class="summary-card">
                <span class="summary-label">Total Balance Due</span>
                <strong class="summary-value">₱<?php echo number_format((float)$summary['total_balance_due'], 2); ?></strong>
            </div>

            <div class="summary-card">
                <span class="summary-label">Overdue</span>
                <strong class="summary-value"><?php echo (int)$summary['overdue_count']; ?></strong>
            </div>

            <div class="summary-card">
                <span class="summary-label">Unpaid</span>
                <strong class="summary-value"><?php echo (int)$summary['unpaid_count']; ?></strong>
            </div>

            <div class="summary-card">
                <span class="summary-label">Partially Paid</span>
                <strong class="summary-value"><?php echo (int)$summary['partial_count']; ?></strong>
            </div>
        </section>

        <section class="receivable-toolbar-card">
            <form method="GET" class="receivable-toolbar">
                <input
                    type="text"
                    name="search"
                    class="toolbar-input"
                    placeholder="Search customer, code, or sales no..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <select name="status" class="toolbar-select">
                    <option value="">All Status</option>
                    <option value="Unpaid" <?php echo $statusFilter === 'Unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                    <option value="Partially Paid" <?php echo $statusFilter === 'Partially Paid' ? 'selected' : ''; ?>>Partially Paid</option>
                    <option value="Paid" <?php echo $statusFilter === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="Overdue" <?php echo $statusFilter === 'Overdue' ? 'selected' : ''; ?>>Overdue</option>
                </select>

                <button type="submit" class="toolbar-btn primary-btn">Apply</button>
                <a href="/NexGen_Eval/CODE/PHP/accounts_receivable.php" class="toolbar-btn secondary-btn">Reset</a>
            </form>
        </section>

        <section class="receivable-table-card">
            <div class="table-scroll">
                <table class="receivable-table">
                    <thead>
                        <tr>
                            <th>Sales No.</th>
                            <th>Customer</th>
                            <th>Customer Code</th>
                            <th>Payment Method</th>
                            <th>Total Amount</th>
                            <th>Amount Paid</th>
                            <th>Balance Due</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['sales_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['customer_code']); ?></td>
                                <td><?php echo htmlspecialchars($row['payment_method'] ?? 'N/A'); ?></td>
                                <td>₱<?php echo number_format((float)$row['total_amount'], 2); ?></td>
                                <td>₱<?php echo number_format((float)$row['amount_paid'], 2); ?></td>
                                <td>₱<?php echo number_format((float)$row['balance_due'], 2); ?></td>
                                <td><?php echo safeDateDisplay($row['due_date'] ?? ''); ?></td>
                                <td>
                                    <span class="<?php echo arBadge($row['status']); ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="/NexGen_Eval/CODE/PHP/receivable_payment.php?id=<?php echo (int)$row['id']; ?>" class="action-btn">
                                        Update Payment
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty-state">No receivable records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>

<script src="/NexGen_Eval/CODE/JS/header.js?v=20"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const popupOverlay = document.getElementById('popupOverlay');
    const popupBox = document.getElementById('popupBox');

    if (popupOverlay) {
        setTimeout(() => {
            if (popupBox) {
                popupBox.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                popupBox.style.opacity = '0';
                popupBox.style.transform = 'translateY(-10px)';
            }

            popupOverlay.style.transition = 'opacity 0.4s ease';
            popupOverlay.style.opacity = '0';

            setTimeout(() => {
                popupOverlay.remove();
            }, 450);
        }, 2500);

        popupOverlay.addEventListener('click', function () {
            popupOverlay.remove();
        });
    }
});
</script>
</body>
</html>