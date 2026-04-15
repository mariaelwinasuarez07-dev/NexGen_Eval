<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header("Location: /NexGen_Eval/CODE/PHP/dashboard.php");
    exit();
}

function tableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function resolvePaymentOptionFromOrder(array $order): string
{
    $requested = trim((string)($order['requested_payment_status'] ?? ''));

    if (in_array($requested, ['Paid', 'Unpaid', 'Partially Paid'], true)) {
        return $requested;
    }

    $totalAmount = (float)($order['total_amount'] ?? 0);
    $amountPaid = (float)($order['amount_paid'] ?? 0);
    $balanceDue = (float)($order['balance_due'] ?? 0);

    if ($totalAmount > 0) {
        if ($amountPaid <= 0 && $balanceDue >= $totalAmount) {
            return 'Unpaid';
        }

        if ($amountPaid > 0 && $amountPaid < $totalAmount) {
            return 'Partially Paid';
        }

        if ($balanceDue <= 0 || $amountPaid >= $totalAmount) {
            return 'Paid';
        }
    }

    return 'Paid';
}

function formatDueDate(?string $dueDate): string
{
    $dueDate = trim((string)$dueDate);
    if ($dueDate === '' || $dueDate === '0000-00-00') {
        return 'N/A';
    }
    return $dueDate;
}

function normalizePaymentMethod(string $paymentMethod): string
{
    $paymentMethod = trim($paymentMethod);
    if (strcasecmp($paymentMethod, 'Gcash') === 0) {
        return 'GCash';
    }
    if ($paymentMethod === '') {
        return 'GCash';
    }
    return $paymentMethod;
}

$ownerId = (int)($_SESSION['user_id'] ?? 0);

if ($ownerId > 0 && tableExists($conn, 'notifications')) {
    $markStmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND type = 'customer_order' AND is_read = 0");
    if ($markStmt) {
        $markStmt->bind_param("i", $ownerId);
        $markStmt->execute();
        $markStmt->close();
    }
}

$popupMessage = $_SESSION['success'] ?? $_SESSION['error'] ?? '';
$popupType = isset($_SESSION['success']) ? 'success' : (isset($_SESSION['error']) ? 'error' : '');
unset($_SESSION['success'], $_SESSION['error']);

$sql = "
    SELECT
        co.*,
        (
            SELECT GROUP_CONCAT(CONCAT(p.product_name, ' × ', coi.quantity) SEPARATOR ', ')
            FROM customer_order_items coi
            INNER JOIN products p ON p.id = coi.product_id
            WHERE coi.order_id = co.id
        ) AS order_items
    FROM customer_orders co
    WHERE co.order_status = 'Pending Approval'
      AND (co.payment_method = 'GCash' OR co.payment_method = 'Gcash')
    ORDER BY co.created_at DESC
";

$result = $conn->query($sql);
$pendingOrders = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $pendingOrders[] = $row;
    }
}
$pendingCount = count($pendingOrders);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Orders - NexGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/header.css?v=50">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100%;
        }

        body {
            font-family: Arial, sans-serif;
            color: #ffffff;
            background:
                linear-gradient(135deg, rgba(1, 15, 50, 0.74), rgba(3, 27, 79, 0.84)),
                url('/NexGen_Eval/CODE/IMAGES/blue%20background.jpg') center center / cover fixed no-repeat;
            overflow-x: hidden;
        }

        .pending-page {
            width: 100%;
            max-width: 1450px;
            margin: 0 auto;
            padding: 110px 24px 42px;
        }

        .pending-top-grid {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr);
            gap: 20px;
            margin-bottom: 24px;
            align-items: stretch;
        }

        .hero-card,
        .summary-card,
        .request-board,
        .empty-state,
        .modal-card,
        .popup-box {
            border-radius: 32px;
            background: linear-gradient(180deg, rgba(8, 34, 94, 0.72), rgba(7, 27, 78, 0.82));
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 18px 44px rgba(0, 0, 0, 0.28);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            position: relative;
            overflow: hidden;
        }

        .hero-card::before,
        .summary-card::before,
        .request-board::before,
        .empty-state::before,
        .modal-card::before,
        .popup-box::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.08), rgba(255,255,255,0.02));
            pointer-events: none;
        }

        .hero-card > *,
        .summary-card > *,
        .request-board > *,
        .empty-state > *,
        .modal-card > *,
        .popup-box > * {
            position: relative;
            z-index: 2;
        }

        .hero-card {
            padding: 34px 32px 28px;
        }

        .hero-chip {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            border-radius: 999px;
            background: rgba(226, 189, 97, 0.10);
            border: 1px solid rgba(226, 189, 97, 0.24);
            color: #e6c15f;
            font-weight: 800;
            margin-bottom: 18px;
        }

        .hero-card h1 {
            margin: 0 0 14px;
            font-size: clamp(2.1rem, 5vw, 4rem);
            line-height: 1.04;
            color: #f5f7fb;
        }

        .hero-card p {
            margin: 0;
            max-width: 880px;
            font-size: 1.04rem;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.84);
        }

        .summary-card {
            padding: 28px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .summary-card .label {
            color: #e6c15f;
            font-size: 0.95rem;
            font-weight: 900;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .summary-card .count {
            font-size: clamp(3rem, 8vw, 4.3rem);
            line-height: 1;
            font-weight: 900;
            margin-bottom: 12px;
        }

        .summary-card .subtext {
            color: rgba(255, 255, 255, 0.78);
            line-height: 1.55;
            font-size: 1rem;
        }

        .request-board {
            padding: 28px;
        }

        .request-board-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px;
        }

        .request-board-title h2 {
            margin: 0 0 8px;
            color: #ffffff;
            font-size: clamp(2rem, 4vw, 2.8rem);
        }

        .request-board-title p {
            margin: 0;
            color: rgba(255,255,255,0.78);
            font-size: 1rem;
            line-height: 1.55;
        }

        .mini-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 68px;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(226, 189, 97, 0.14);
            border: 1px solid rgba(226, 189, 97, 0.26);
            color: #e6c15f;
            font-weight: 900;
        }

        .pending-chip-area {
            min-height: 280px;
            max-height: 520px;
            overflow-y: auto;
            padding: 6px 2px 4px;
        }

        .pending-chip-area::-webkit-scrollbar {
            width: 10px;
        }

        .pending-chip-area::-webkit-scrollbar-thumb {
            background: rgba(230, 193, 95, 0.35);
            border-radius: 999px;
        }

        .pending-chip-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            align-items: flex-start;
        }

        .pending-chip {
            border: none;
            cursor: pointer;
            text-align: left;
            min-width: 220px;
            max-width: 320px;
            padding: 16px 18px;
            border-radius: 22px;
            color: #ffffff;
            background: linear-gradient(135deg, rgba(255,255,255,0.12), rgba(255,255,255,0.06));
            border: 1px solid rgba(255,255,255,0.12);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.20);
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease, background 0.22s ease;
        }

        .pending-chip:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 28px rgba(0, 0, 0, 0.24);
            border-color: rgba(226, 189, 97, 0.34);
            background: linear-gradient(135deg, rgba(255,255,255,0.16), rgba(255,255,255,0.08));
        }

        .pending-chip-order {
            color: #e6c15f;
            font-size: 0.92rem;
            font-weight: 900;
            margin-bottom: 8px;
            line-height: 1.35;
        }

        .pending-chip-name {
            font-size: 1rem;
            font-weight: 900;
            margin-bottom: 8px;
            color: #f4f7fb;
        }

        .pending-chip-meta {
            color: rgba(255,255,255,0.82);
            font-size: 0.9rem;
            line-height: 1.55;
        }

        .empty-state {
            padding: 56px 24px;
            text-align: center;
        }

        .empty-state h2 {
            margin: 0 0 12px;
            color: #e6c15f;
            font-size: 2rem;
        }

        .empty-state p {
            margin: 0;
            color: rgba(255,255,255,0.82);
            line-height: 1.6;
        }

        .floating-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(4, 10, 26, 0.42);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            z-index: 99995;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .floating-modal-overlay.show {
            display: flex;
        }

        .modal-card {
            width: min(100%, 930px);
            max-height: min(90vh, 860px);
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .modal-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
        }

        .modal-order-no {
            font-size: 1.08rem;
            font-weight: 900;
            color: #e6c15f;
            line-height: 1.35;
            word-break: break-word;
        }

        .status-pill {
            flex-shrink: 0;
            padding: 12px 18px;
            border-radius: 999px;
            background: linear-gradient(180deg, #e2bd61, #c89f3b);
            color: #4f3c08;
            font-size: 0.94rem;
            font-weight: 900;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.28);
        }

        .modal-customer-name {
            font-size: 1.08rem;
            font-weight: 900;
            color: #f4f7fb;
        }

        .modal-scroll-area {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding-right: 6px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .modal-scroll-area::-webkit-scrollbar {
            width: 9px;
        }

        .modal-scroll-area::-webkit-scrollbar-thumb {
            background: rgba(226, 189, 97, 0.35);
            border-radius: 999px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .info-box,
        .items-box,
        .rejection-box {
            border-radius: 20px;
            padding: 16px;
            background: linear-gradient(180deg, rgba(255,255,255,0.07), rgba(255,255,255,0.04));
            border: 1px solid rgba(255,255,255,0.10);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.05);
        }

        .info-box {
            min-height: 92px;
        }

        .info-label {
            color: #d7b152;
            font-size: 0.84rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 8px;
        }

        .info-value,
        .items-text {
            color: #f6f8fc;
            font-size: 0.98rem;
            line-height: 1.5;
            font-weight: 700;
            word-break: break-word;
        }

        .items-text {
            white-space: pre-wrap;
            color: rgba(255,255,255,0.88);
        }

        .proof-link {
            color: #e6c15f;
            font-weight: 900;
            text-decoration: none;
        }

        .proof-link:hover {
            text-decoration: underline;
        }

        .rejection-textarea {
            width: 100%;
            min-height: 90px;
            resize: vertical;
            border: 1px solid rgba(255,255,255,0.16);
            outline: none;
            border-radius: 16px;
            padding: 14px 15px;
            background: rgba(255,255,255,0.08);
            color: #ffffff;
            font-size: 0.96rem;
        }

        .rejection-textarea::placeholder {
            color: rgba(255,255,255,0.60);
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            flex-shrink: 0;
        }

        .action-form,
        .modal-close-btn {
            flex: 1 1 0;
        }

        .action-btn,
        .modal-close-btn {
            width: 100%;
            border: none;
            border-radius: 18px;
            padding: 16px 18px;
            font-size: 1rem;
            font-weight: 900;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .action-btn:hover,
        .modal-close-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.24);
        }

        .approve-btn {
            background: linear-gradient(180deg, #2fc15f, #1f9b49);
            color: #ffffff;
        }

        .reject-btn {
            background: linear-gradient(180deg, #e35d5d, #c53939);
            color: #ffffff;
        }

        .modal-close-btn {
            background: rgba(255,255,255,0.14);
            color: #ffffff;
            border: 1px solid rgba(255,255,255,0.14);
        }

        .popup-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .popup-box {
            width: min(92%, 460px);
            padding: 28px 24px;
            text-align: center;
            background: linear-gradient(180deg, rgba(12, 43, 99, 0.92), rgba(9, 33, 78, 0.92));
            border: 1px solid rgba(226, 189, 97, 0.24);
            box-shadow: 0 20px 48px rgba(0, 0, 0, 0.30);
        }

        .popup-box.success {
            border-color: rgba(48, 181, 91, 0.38);
        }

        .popup-box.error {
            border-color: rgba(221, 86, 86, 0.38);
        }

        .popup-box h3 {
            margin: 0 0 10px;
            font-size: 2rem;
        }

        .popup-box p {
            margin: 0;
            font-size: 1.04rem;
            line-height: 1.55;
        }

        @media (max-width: 980px) {
            .pending-page {
                padding: 100px 18px 28px;
            }

            .pending-top-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 760px) {
            .request-board-header,
            .modal-top,
            .modal-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .hero-card,
            .summary-card,
            .request-board,
            .empty-state,
            .modal-card,
            .popup-box {
                border-radius: 24px;
            }

            .hero-card,
            .summary-card,
            .request-board,
            .modal-card {
                padding: 20px;
            }

            .pending-chip {
                min-width: 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<?php if (!empty($popupMessage)): ?>
    <div class="popup-overlay" id="popupOverlay">
        <div class="popup-box <?php echo htmlspecialchars($popupType); ?>" id="popupBox">
            <h3><?php echo $popupType === 'success' ? 'Success' : 'Error'; ?></h3>
            <p><?php echo htmlspecialchars($popupMessage); ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="pending-page">
    <div class="pending-top-grid">
        <section class="hero-card">
            <div class="hero-chip"><i class="bi bi-bell-fill"></i> Owner Approval Center</div>
            <h1>Pending Orders</h1>
            <p>Click any pending order below to open the order with the full details, payment option, and approve or reject actions.</p>
        </section>

        <aside class="summary-card">
            <div class="label">Pending Right Now</div>
            <div class="count"><?php echo $pendingCount; ?></div>
            <div class="subtext">Only pending GCash customer orders are counted and shown here.</div>
        </aside>
    </div>

    <?php if ($pendingCount > 0): ?>
        <section class="request-board">
            <div class="request-board-header">
                <div class="request-board-title">
                    <h2>Pending Request</h2>
                    <p>Each small card below is a pending order. Click one to review the order details.</p>
                </div>
                <div class="mini-pill"><?php echo $pendingCount; ?> Total</div>
            </div>

            <div class="pending-chip-area">
                <div class="pending-chip-grid">
                    <?php foreach ($pendingOrders as $order): ?>
                        <?php
                            $paymentOption = resolvePaymentOptionFromOrder($order);
                            $dueDateValue = formatDueDate($order['due_date'] ?? '');
                            $paymentMethodValue = normalizePaymentMethod((string)($order['payment_method'] ?? 'GCash'));
                            $proofUrl = !empty($order['proof_image'])
                                ? '/NexGen_Eval/CODE/PHP/' . ltrim((string)$order['proof_image'], '/')
                                : '';
                            $createdAtFormatted = !empty($order['created_at'])
                                ? date('M d, Y h:i A', strtotime((string)$order['created_at']))
                                : 'N/A';
                        ?>
                        <button
                            type="button"
                            class="pending-chip"
                            data-order-id="<?php echo (int)$order['id']; ?>"
                            data-order-no="<?php echo htmlspecialchars($order['order_no']); ?>"
                            data-customer-name="<?php echo htmlspecialchars($order['customer_name']); ?>"
                            data-payment-method="<?php echo htmlspecialchars($paymentMethodValue); ?>"
                            data-payment-option="<?php echo htmlspecialchars($paymentOption); ?>"
                            data-total-amount="₱<?php echo number_format((float)$order['total_amount'], 2); ?>"
                            data-amount-paid="₱<?php echo number_format((float)($order['amount_paid'] ?? 0), 2); ?>"
                            data-balance-due="₱<?php echo number_format((float)($order['balance_due'] ?? 0), 2); ?>"
                            data-due-date="<?php echo htmlspecialchars($dueDateValue); ?>"
                            data-contact-number="<?php echo htmlspecialchars($order['customer_phone']); ?>"
                            data-created-at="<?php echo htmlspecialchars($createdAtFormatted); ?>"
                            data-address="<?php echo htmlspecialchars((string)($order['customer_address'] ?? '')); ?>"
                            data-items="<?php echo htmlspecialchars((string)($order['order_items'] ?: 'No item details available.')); ?>"
                            data-notes="<?php echo htmlspecialchars((string)($order['notes'] ?? '')); ?>"
                            data-proof-url="<?php echo htmlspecialchars($proofUrl); ?>"
                        >
                            <div class="pending-chip-order"><?php echo htmlspecialchars($order['order_no']); ?></div>
                            <div class="pending-chip-name"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                            <div class="pending-chip-meta">
                                <?php echo htmlspecialchars($paymentOption); ?><br>
                                ₱<?php echo number_format((float)$order['total_amount'], 2); ?>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php else: ?>
        <div class="empty-state">
            <h2>No pending orders.</h2>
            <p>There are no GCash orders waiting for approval right now.</p>
        </div>
    <?php endif; ?>
</div>

<div class="floating-modal-overlay" id="orderModalOverlay">
    <div class="modal-card" id="orderModalCard">
        <div class="modal-top">
            <div>
                <div class="modal-order-no" id="modalOrderNo">Order Number</div>
                <div class="modal-customer-name" id="modalCustomerName">Customer Name</div>
            </div>
            <div class="status-pill">Pending Approval</div>
        </div>

        <div class="modal-scroll-area">
            <div class="info-grid">
                <div class="info-box">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value" id="modalPaymentMethod">GCash</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Payment Option</div>
                    <div class="info-value" id="modalPaymentOption">Paid</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Total Amount</div>
                    <div class="info-value" id="modalTotalAmount">₱0.00</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Amount Paid</div>
                    <div class="info-value" id="modalAmountPaid">₱0.00</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Balance Due</div>
                    <div class="info-value" id="modalBalanceDue">₱0.00</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Due Date</div>
                    <div class="info-value" id="modalDueDate">N/A</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Contact Number</div>
                    <div class="info-value" id="modalContactNumber">N/A</div>
                </div>

                <div class="info-box">
                    <div class="info-label">Created At</div>
                    <div class="info-value" id="modalCreatedAt">N/A</div>
                </div>
            </div>

            <div class="items-box">
                <div class="info-label">Address</div>
                <div class="items-text" id="modalAddress">N/A</div>
            </div>

            <div class="items-box">
                <div class="info-label">Ordered Items</div>
                <div class="items-text" id="modalItems">No item details available.</div>
            </div>

            <div class="items-box" id="modalNotesBox" style="display:none;">
                <div class="info-label">Customer Notes</div>
                <div class="items-text" id="modalNotes">N/A</div>
            </div>

            <div class="items-box" id="modalProofBox" style="display:none;">
                <div class="info-label">Proof of Payment</div>
                <div class="items-text">
                    <a href="#" class="proof-link" id="modalProofLink" target="_blank">Open Uploaded Proof</a>
                </div>
            </div>

            <div class="rejection-box">
                <div class="info-label">Rejection Reason</div>
                <textarea class="rejection-textarea" id="modalRejectionReason" placeholder="Type the reason here if you want to reject this order."></textarea>
            </div>
        </div>

        <div class="modal-actions">
            <form action="approve_customer.php" method="POST" class="action-form" onsubmit="return confirm('Approve this GCash order? Inventory, sales, and receivables will update after approval.');">
                <input type="hidden" name="order_id" id="approveOrderId" value="">
                <button type="submit" class="action-btn approve-btn">Approve Order</button>
            </form>

            <form action="reject_customer_order.php" method="POST" class="action-form" id="rejectOrderForm">
                <input type="hidden" name="order_id" id="rejectOrderId" value="">
                <input type="hidden" name="rejection_reason" id="rejectReasonInput" value="">
                <button type="submit" class="action-btn reject-btn">Reject Order</button>
            </form>

            <button type="button" class="modal-close-btn" id="closeOrderModalBtn">Close</button>
        </div>
    </div>
</div>

<script src="/NexGen_Eval/CODE/JS/header.js?v=50"></script>
<script>
(function () {
    const popupOverlay = document.getElementById('popupOverlay');
    const popupBox = document.getElementById('popupBox');
    if (popupOverlay && popupBox) {
        setTimeout(() => {
            popupBox.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
            popupOverlay.style.transition = 'opacity 0.35s ease';
            popupBox.style.opacity = '0';
            popupBox.style.transform = 'translateY(-8px)';
            popupOverlay.style.opacity = '0';
            setTimeout(() => popupOverlay.remove(), 380);
        }, 3200);

        popupOverlay.addEventListener('click', function () {
            popupOverlay.remove();
        });
    }

    const modalOverlay = document.getElementById('orderModalOverlay');
    const orderModalCard = document.getElementById('orderModalCard');
    const chipButtons = document.querySelectorAll('.pending-chip');
    const closeOrderModalBtn = document.getElementById('closeOrderModalBtn');
    const rejectOrderForm = document.getElementById('rejectOrderForm');

    const modalFields = {
        orderNo: document.getElementById('modalOrderNo'),
        customerName: document.getElementById('modalCustomerName'),
        paymentMethod: document.getElementById('modalPaymentMethod'),
        paymentOption: document.getElementById('modalPaymentOption'),
        totalAmount: document.getElementById('modalTotalAmount'),
        amountPaid: document.getElementById('modalAmountPaid'),
        balanceDue: document.getElementById('modalBalanceDue'),
        dueDate: document.getElementById('modalDueDate'),
        contactNumber: document.getElementById('modalContactNumber'),
        createdAt: document.getElementById('modalCreatedAt'),
        address: document.getElementById('modalAddress'),
        items: document.getElementById('modalItems'),
        notes: document.getElementById('modalNotes'),
        notesBox: document.getElementById('modalNotesBox'),
        proofBox: document.getElementById('modalProofBox'),
        proofLink: document.getElementById('modalProofLink'),
        rejectionReason: document.getElementById('modalRejectionReason'),
        approveOrderId: document.getElementById('approveOrderId'),
        rejectOrderId: document.getElementById('rejectOrderId'),
        rejectReasonInput: document.getElementById('rejectReasonInput')
    };

    function openOrderModal(button) {
        const data = button.dataset;

        modalFields.orderNo.textContent = data.orderNo || 'Order Number';
        modalFields.customerName.textContent = data.customerName || 'Customer Name';
        modalFields.paymentMethod.textContent = data.paymentMethod || 'GCash';
        modalFields.paymentOption.textContent = data.paymentOption || 'Paid';
        modalFields.totalAmount.textContent = data.totalAmount || '₱0.00';
        modalFields.amountPaid.textContent = data.amountPaid || '₱0.00';
        modalFields.balanceDue.textContent = data.balanceDue || '₱0.00';
        modalFields.dueDate.textContent = data.dueDate || 'N/A';
        modalFields.contactNumber.textContent = data.contactNumber || 'N/A';
        modalFields.createdAt.textContent = data.createdAt || 'N/A';
        modalFields.address.textContent = data.address || 'N/A';
        modalFields.items.textContent = data.items || 'No item details available.';
        modalFields.approveOrderId.value = data.orderId || '';
        modalFields.rejectOrderId.value = data.orderId || '';
        modalFields.rejectionReason.value = '';
        modalFields.rejectReasonInput.value = '';

        if ((data.notes || '').trim() !== '') {
            modalFields.notes.textContent = data.notes;
            modalFields.notesBox.style.display = 'block';
        } else {
            modalFields.notes.textContent = '';
            modalFields.notesBox.style.display = 'none';
        }

        if ((data.proofUrl || '').trim() !== '') {
            modalFields.proofLink.href = data.proofUrl;
            modalFields.proofBox.style.display = 'block';
        } else {
            modalFields.proofLink.href = '#';
            modalFields.proofBox.style.display = 'none';
        }

        modalOverlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeOrderModal() {
        modalOverlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    chipButtons.forEach((button) => {
        button.addEventListener('click', function () {
            openOrderModal(this);
        });
    });

    if (closeOrderModalBtn) {
        closeOrderModalBtn.addEventListener('click', closeOrderModal);
    }

    if (modalOverlay) {
        modalOverlay.addEventListener('click', function (event) {
            if (event.target === modalOverlay) {
                closeOrderModal();
            }
        });
    }

    if (orderModalCard) {
        orderModalCard.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modalOverlay.classList.contains('show')) {
            closeOrderModal();
        }
    });

    if (rejectOrderForm) {
        rejectOrderForm.addEventListener('submit', function (event) {
            const reason = (modalFields.rejectionReason.value || '').trim();

            if (reason === '') {
                event.preventDefault();
                alert('Rejection reason is required.');
                modalFields.rejectionReason.focus();
                return false;
            }

            modalFields.rejectReasonInput.value = reason;
            return true;
        });
    }
})();
</script>
</body>
</html>