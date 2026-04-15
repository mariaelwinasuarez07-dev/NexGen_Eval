<?php
session_start();
require_once("config.php");

$order_no = $_GET['order_no'] ?? '';

if (empty($order_no)) {
    header("Location: customer_shop.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM customer_orders WHERE order_no = ? LIMIT 1");
$stmt->bind_param("s", $order_no);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

$orderStatus = $order['order_status'] ?? 'Pending Approval';
$paymentMethod = trim((string)($order['payment_method'] ?? ''));
$requestedPaymentStatus = $order['requested_payment_status'] ?? 'Paid';
$amountPaid = (float)($order['amount_paid'] ?? 0);
$balanceDue = (float)($order['balance_due'] ?? 0);
$dueDate = trim((string)($order['due_date'] ?? ''));
if ($dueDate === '' || $dueDate === '0000-00-00') {
    $dueDate = 'N/A';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Status - NexGen</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #d9ebff 0%, #8ab5f0 50%, #5b8fe0 100%);
            color: #183153;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 24px;
        }
        .status-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            max-width: 760px;
            width: 100%;
        }
        .status-title {
            text-align: center;
            margin: 0 0 20px;
            font-size: 34px;
            color: #1e4fa8;
        }
        .status-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: bold;
            margin: 20px 0;
            font-size: 18px;
        }
        .pending { background: #ffeeba; color: #856404; }
        .approved { background: #d4edda; color: #155724; }
        .rejected { background: #f8d7da; color: #721c24; }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            margin-top: 18px;
        }
        .box {
            background: #f4f8ff;
            border: 1px solid #d7e5ff;
            border-radius: 14px;
            padding: 14px;
        }
        .label {
            font-size: 13px;
            font-weight: 800;
            color: #1e4fa8;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .value {
            font-size: 18px;
            font-weight: 700;
            color: #183153;
            line-height: 1.45;
            word-break: break-word;
        }
        .message {
            margin-top: 18px;
            font-size: 17px;
            line-height: 1.7;
        }
        .btn {
            display: inline-block;
            margin-top: 24px;
            padding: 12px 24px;
            background: #1e4fa8;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
        }
        .center {
            text-align: center;
        }
        @media (max-width: 700px) {
            .grid {
                grid-template-columns: 1fr;
            }
            .status-card {
                padding: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="status-card">
        <h2 class="status-title">Order Tracker</h2>

        <div class="center">
            <p>Order No: <strong><?php echo htmlspecialchars($order['order_no']); ?></strong></p>
            <p>Total Amount: <strong>₱<?php echo number_format((float)$order['total_amount'], 2); ?></strong></p>

            <div class="status-badge 
                <?php 
                    if ($orderStatus === 'Approved') echo 'approved';
                    elseif ($orderStatus === 'Rejected') echo 'rejected';
                    else echo 'pending';
                ?>">
                <?php echo htmlspecialchars($orderStatus); ?>
            </div>
        </div>

        <div class="grid">
            <div class="box">
                <div class="label">Payment Method</div>
                <div class="value"><?php echo htmlspecialchars($paymentMethod); ?></div>
            </div>

            <div class="box">
                <div class="label">Payment Option</div>
                <div class="value"><?php echo htmlspecialchars($requestedPaymentStatus); ?></div>
            </div>

            <div class="box">
                <div class="label">Amount Paid</div>
                <div class="value">₱<?php echo number_format($amountPaid, 2); ?></div>
            </div>

            <div class="box">
                <div class="label">Balance Due</div>
                <div class="value">₱<?php echo number_format($balanceDue, 2); ?></div>
            </div>

            <div class="box">
                <div class="label">Due Date</div>
                <div class="value"><?php echo htmlspecialchars($dueDate); ?></div>
            </div>

            <div class="box">
                <div class="label">Current Payment Status</div>
                <div class="value"><?php echo htmlspecialchars($order['payment_status'] ?? 'Pending'); ?></div>
            </div>
        </div>

        <div class="message">
            <?php if ($orderStatus === 'Pending Approval'): ?>
                Your GCash order has been placed successfully. Please wait while the owner reviews your payment submission and approves your order.
            <?php elseif ($orderStatus === 'Approved'): ?>
                <?php if ($paymentMethod === 'Over the Counter'): ?>
                    Your Over the Counter order was processed automatically.
                    <?php if ($requestedPaymentStatus === 'Paid'): ?>
                        The stock and sales records were updated immediately.
                    <?php elseif ($requestedPaymentStatus === 'Partially Paid'): ?>
                        The stock and sales records were updated, and your remaining balance is now tracked in accounts receivable.
                    <?php else: ?>
                        The stock and sales records were updated, and your unpaid balance is now tracked in accounts receivable.
                    <?php endif; ?>
                <?php else: ?>
                    Great news! Your GCash order has been approved.
                    <?php if ($requestedPaymentStatus === 'Paid'): ?>
                        Your payment is marked as fully paid.
                    <?php elseif ($requestedPaymentStatus === 'Partially Paid'): ?>
                        Your order was approved as partially paid. Please remember your remaining balance and due date.
                    <?php else: ?>
                        Your order was approved under unpaid setup. Please remember your due date.
                    <?php endif; ?>
                <?php endif; ?>
            <?php elseif ($orderStatus === 'Rejected'): ?>
                Sorry, your order was rejected.
                <?php if (!empty($order['rejection_reason'])): ?>
                    <br><strong>Reason:</strong> <?php echo htmlspecialchars($order['rejection_reason']); ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="center">
            <a href="customer_shop.php" class="btn">Return to Shop</a>
        </div>
    </div>
</body>
</html>
