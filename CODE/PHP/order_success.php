<?php
session_start();
require_once("config.php");

$orderNo = trim($_GET['order_no'] ?? '');

if ($orderNo === '') {
    header("Location: customer_shop.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM customer_orders WHERE order_no = ? LIMIT 1");
$stmt->bind_param("s", $orderNo);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

$paymentMethod = trim((string)($order['payment_method'] ?? ''));
if (strcasecmp($paymentMethod, 'Gcash') === 0) {
    $paymentMethod = 'GCash';
}
if ($paymentMethod === 'Cash' || $paymentMethod === 'Hand to Hand' || $paymentMethod === '') {
    $paymentMethod = 'Over the Counter';
}

$paymentOption = trim((string)($order['requested_payment_status'] ?? 'Paid'));
if (!in_array($paymentOption, ['Paid', 'Unpaid', 'Partially Paid'], true)) {
    $paymentOption = 'Paid';
}

$totalAmount = (float)($order['total_amount'] ?? 0);

$primaryMessage = 'Thank you for shopping with NextGen.';
$secondaryMessage = 'Your order has been submitted successfully.';
$thirdMessage = '';

if ($paymentMethod === 'GCash') {
    $secondaryMessage = 'Your GCash order is now waiting for owner confirmation.';
    $thirdMessage = 'Please wait for approval before claiming your items.';
} else {
    $secondaryMessage = 'Your order has been recorded successfully.';
    $thirdMessage = 'You may now wait for the next store update regarding your purchase.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success - NextGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/shopping_cart.css?v=12">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #d9ebff 0%, #8ab5f0 50%, #5b8fe0 100%);
        }

        .success-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 18px;
            background:
                linear-gradient(135deg, rgba(8, 33, 92, 0.20), rgba(20, 66, 143, 0.08)),
                linear-gradient(135deg, #d9ebff 0%, #8ab5f0 50%, #5b8fe0 100%);
        }

        .success-shell {
            width: 100%;
            max-width: 670px;
            background: linear-gradient(180deg, #2e5bb3 0%, #244f9f 100%);
            border: 1px solid rgba(224, 183, 79, 0.36);
            border-radius: 34px;
            box-shadow: 0 18px 40px rgba(10, 42, 99, 0.22);
            text-align: center;
            padding: 42px 38px 34px;
            position: relative;
            overflow: hidden;
        }

        .success-shell::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(255,255,255,0.03), rgba(255,255,255,0.01));
            pointer-events: none;
        }

        .success-shell > * {
            position: relative;
            z-index: 2;
        }

        .success-icon {
            width: 92px;
            height: 92px;
            margin: 0 auto 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top, #fff1bf, #e0b74f);
            color: #1f4fa8;
            font-size: 48px;
            font-weight: 900;
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.18);
        }

        .success-shell h1 {
            margin: 0 0 22px;
            font-size: 32px;
            font-weight: 900;
            color: #ffe8a6;
            line-height: 1.2;
        }

        .order-no-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            padding: 14px 22px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            font-size: 18px;
            font-weight: 900;
            border: 1px solid rgba(255,255,255,0.14);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.06);
        }

        .success-meta {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
        }

        .success-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 82px;
            padding: 12px 18px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffe8a6;
            font-size: 15px;
            font-weight: 800;
            border: 1px solid rgba(255,255,255,0.12);
        }

        .success-shell p {
            margin: 0 0 10px;
            color: #eef4ff;
            font-size: 17px;
            line-height: 1.7;
        }

        .success-actions {
            margin-top: 28px;
        }

        .success-btn,
        .checkout-back-btn {
            width: 100%;
            display: inline-block;
            text-decoration: none;
            text-align: center;
            border-radius: 18px;
            padding: 18px 20px;
            font-size: 18px;
            font-weight: 800;
            transition: 0.25s ease;
        }

        .success-btn {
            background: #e0b74f;
            color: #1b2753;
            margin-bottom: 14px;
        }

        .success-btn:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
        }

        .checkout-back-btn {
            background: #eef3fb;
            color: #1f2f59;
        }

        .checkout-back-btn:hover {
            transform: translateY(-1px);
            background: #ffffff;
        }

        @media (max-width: 640px) {
            .success-wrapper {
                padding: 18px 14px;
            }

            .success-shell {
                padding: 34px 20px 24px;
                border-radius: 26px;
            }

            .success-icon {
                width: 78px;
                height: 78px;
                font-size: 40px;
                margin-bottom: 18px;
            }

            .success-shell h1 {
                font-size: 26px;
            }

            .order-no-badge {
                font-size: 16px;
                padding: 12px 16px;
                word-break: break-word;
            }

            .success-pill {
                min-width: 76px;
                padding: 10px 14px;
                font-size: 14px;
            }

            .success-shell p {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>

<div class="success-wrapper">
    <div class="success-shell">
        <div class="success-icon">✓</div>

        <h1>Order Placed Successfully</h1>

        <div class="order-no-badge">
            <?php echo htmlspecialchars($orderNo); ?>
        </div>

        <div class="success-meta">
            <div class="success-pill"><?php echo htmlspecialchars($paymentMethod); ?></div>
            <div class="success-pill"><?php echo htmlspecialchars($paymentOption); ?></div>
            <div class="success-pill">₱<?php echo number_format($totalAmount, 2); ?></div>
        </div>

        <p><?php echo htmlspecialchars($primaryMessage); ?></p>
        <p><?php echo htmlspecialchars($secondaryMessage); ?></p>
        <?php if ($thirdMessage !== ''): ?>
            <p><?php echo htmlspecialchars($thirdMessage); ?></p>
        <?php endif; ?>

        <div class="success-actions">
            <a href="customer_shop.php" class="success-btn">Back to Shop</a>
            <a href="customer_order_status.php?order_no=<?php echo urlencode($orderNo); ?>" class="checkout-back-btn">View Order Tracker</a>
        </div>
    </div>
</div>

</body>
</html>