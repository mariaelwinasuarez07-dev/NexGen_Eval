<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

include 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid sale ID.");
}

$sale_id = (int) $_GET['id'];

$saleStmt = $conn->prepare("
    SELECT 
        s.*,
        u.full_name AS salesperson
    FROM sales s
    LEFT JOIN users u ON s.salesperson_id = u.id
    WHERE s.id = ?
");
$saleStmt->bind_param("i", $sale_id);
$saleStmt->execute();
$saleResult = $saleStmt->get_result();

if ($saleResult->num_rows === 0) {
    die("Sale not found.");
}

$sale = $saleResult->fetch_assoc();

$itemStmt = $conn->prepare("
    SELECT 
        si.quantity,
        si.unit_price,
        si.subtotal,
        p.product_name
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
    ORDER BY si.id ASC
");
$itemStmt->bind_param("i", $sale_id);
$itemStmt->execute();
$itemResult = $itemStmt->get_result();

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Sale</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #f3f6ff;
            background:
                radial-gradient(circle at top left, rgba(80,120,255,0.14), transparent 25%),
                radial-gradient(circle at top right, rgba(255,255,255,0.05), transparent 18%),
                linear-gradient(180deg, #071533 0%, #0b1f4d 45%, #102554 100%);
            min-height: 100vh;
            padding: 34px;
        }

        .page-shell {
            max-width: 1100px;
            margin: 0 auto;
            background: rgba(22, 36, 76, 0.58);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 26px;
            overflow: hidden;
            box-shadow: 0 18px 55px rgba(0,0,0,0.35);
        }

        .header {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .menu-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: linear-gradient(180deg, #5890ff, #386cd8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .header-title {
            font-size: 24px;
            font-weight: 700;
        }

        .content {
            padding: 24px;
        }

        .card {
            background: rgba(255,255,255,0.035);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 18px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
        }

        .info-box {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 14px;
            padding: 16px;
        }

        .info-box small {
            display: block;
            color: #c8d5ff;
            margin-bottom: 6px;
        }

        .info-box strong {
            font-size: 18px;
            color: #fff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        th {
            background: rgba(255,255,255,0.04);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            min-width: 100px;
        }

        .paid {
            background: rgba(107, 190, 145, 0.27);
            color: #b9f0cb;
        }

        .unpaid {
            background: rgba(220, 97, 97, 0.25);
            color: #ffb3b3;
        }

        .partial {
            background: rgba(229, 165, 83, 0.25);
            color: #ffd290;
        }

        .fulfilled {
            background: rgba(107, 190, 145, 0.27);
            color: #b9f0cb;
        }

        .pending {
            background: rgba(229, 165, 83, 0.25);
            color: #ffd290;
        }

        .cancelled {
            background: rgba(220, 97, 97, 0.18);
            color: #ff8f8f;
        }

        .btn {
            border: none;
            border-radius: 12px;
            padding: 12px 18px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.05);
            color: white;
            border: 1px solid rgba(255,255,255,0.08);
        }

        .total-panel {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
        }

        .total-card {
            min-width: 260px;
            background: rgba(95,149,255,0.10);
            border: 1px solid rgba(95,149,255,0.25);
            border-radius: 16px;
            padding: 18px 20px;
            text-align: right;
        }

        .total-card small {
            color: #cad8ff;
            display: block;
            margin-bottom: 6px;
        }

        .total-card strong {
            font-size: 30px;
            color: #fff;
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }

            .content {
                padding: 16px;
            }

            table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <div class="header">
            <div class="header-left">
                <div class="menu-icon">👁</div>
                <div class="header-title">Sale Details</div>
            </div>
            <a href="sales_recording.php" class="btn btn-secondary">Back to Sales Recording</a>
        </div>

        <div class="content">
            <div class="card">
                <div class="section-title">Sale Information</div>

                <div class="info-grid">
                    <div class="info-box">
                        <small>Sales No.</small>
                        <strong><?php echo htmlspecialchars($sale['sales_no']); ?></strong>
                    </div>

                    <div class="info-box">
                        <small>Salesperson</small>
                        <strong><?php echo htmlspecialchars($sale['salesperson'] ?: 'N/A'); ?></strong>
                    </div>

                    <div class="info-box">
                        <small>Sale Date</small>
                        <strong><?php echo date("M d, Y h:i A", strtotime($sale['sale_date'])); ?></strong>
                    </div>

                    <div class="info-box">
                        <small>Payment Method</small>
                        <strong><?php echo htmlspecialchars($sale['payment_method']); ?></strong>
                    </div>

                    <div class="info-box">
                        <small>Payment Status</small>
                        <strong>
                            <span class="<?php echo badgeClassPayment($sale['payment_status']); ?>">
                                <?php echo htmlspecialchars($sale['payment_status']); ?>
                            </span>
                        </strong>
                    </div>

                    <div class="info-box">
                        <small>Order Status</small>
                        <strong>
                            <span class="<?php echo badgeClassOrder($sale['order_status']); ?>">
                                <?php echo htmlspecialchars($sale['order_status']); ?>
                            </span>
                        </strong>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="section-title">Items Sold</div>

                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($itemResult->num_rows > 0): ?>
                            <?php while ($item = $itemResult->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo (int)$item['quantity']; ?></td>
                                    <td>₱<?php echo number_format($item['unit_price'], 2); ?></td>
                                    <td>₱<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No items found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="total-panel">
                    <div class="total-card">
                        <small>Total Amount</small>
                        <strong>₱<?php echo number_format($sale['total_amount'], 2); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>