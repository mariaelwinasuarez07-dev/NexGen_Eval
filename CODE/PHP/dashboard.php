<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role'])) {
    session_unset();
    session_destroy();
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if ($_SESSION['role'] === 'system_admin') {
    header("Location: /NexGen_Eval/CODE/PHP/admin_dashboard.php");
    exit();
}

if (!in_array($_SESSION['role'], ['owner', 'employee'], true)) {
    session_unset();
    session_destroy();
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

$role = $_SESSION['role'];
$isOwner = $role === 'owner';
$isEmployee = $role === 'employee';

$popupMessage = "";
$popupType = "";

if (isset($_SESSION['success'])) {
    $popupMessage = $_SESSION['success'];
    $popupType = "success";
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $popupMessage = $_SESSION['error'];
    $popupType = "error";
    unset($_SESSION['error']);
}

$pageTitle = $isOwner ? 'Owner Dashboard' : 'Employee Dashboard';
$pageSubtitle = $isOwner
    ? 'Manage inventory, sales, analytics, and receivable tools in one smart workspace.'
    : 'Manage inventory, sales, and accounts receivable in one clean workspace.';

$moduleGridClass = $isOwner ? 'modern-module-grid owner-grid' : 'modern-module-grid employee-grid';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - NextGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/dashboard.css?v=50">
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/header.css?v=50">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<?php if (!empty($popupMessage)): ?>
    <div class="popup-overlay" id="popupOverlay">
        <div class="popup-box <?php echo $popupType; ?>" id="popupBox">
            <div class="popup-icon">
                <?php echo $popupType === 'success' ? '✓' : '!'; ?>
            </div>
            <h3><?php echo $popupType === 'success' ? 'Success' : 'Error'; ?></h3>
            <p><?php echo htmlspecialchars($popupMessage); ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="dashboard-page">

    <?php include 'header.php'; ?>

    <section class="top-video-area" id="topVideoArea">
        <div class="video-background">
            <video class="bg-video active" autoplay muted loop playsinline>
                <source src="/NexGen_Eval/VIDEOS/storevideo1.mp4" type="video/mp4">
            </video>
            <video class="bg-video" autoplay muted loop playsinline>
                <source src="/NexGen_Eval/VIDEOS/storevideo2.mp4" type="video/mp4">
            </video>
            <video class="bg-video" autoplay muted loop playsinline>
                <source src="/NexGen_Eval/VIDEOS/storevideo3.mp4" type="video/mp4">
            </video>
            <video class="bg-video" autoplay muted loop playsinline>
                <source src="/NexGen_Eval/VIDEOS/storevideo2.mp4" type="video/mp4">
            </video>
            <div class="video-overlay"></div>
        </div>

        <div class="hero-scroll-indicator">
            <span>Scroll Down</span>
            <i class="bi bi-chevron-double-down"></i>
        </div>

        <section class="hero-section modern-hero-section" id="home-section">
            <div class="modern-hero-shell" id="heroShell">
                <div class="modern-hero-badge">
                    <i class="bi bi-stars"></i>
                    <span><?php echo $isOwner ? 'Owner Workspace' : 'Employee Workspace'; ?></span>
                </div>

                <div class="modern-hero-text">
                    <h1><?php echo $isOwner ? 'Manage Your Business Smarter' : 'Work Faster Every Day'; ?></h1>
                    <p><?php echo htmlspecialchars($pageSubtitle); ?></p>

                    <div class="modern-hero-actions">
                        <a href="#module-section" class="hero-btn modern-hero-btn">Open Modules</a>
                        <a href="/NexGen_Eval/CODE/PHP/about_us.php" class="hero-btn modern-hero-btn secondary-btn">Learn More</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="module-section modern-module-section" id="module-section">
            <div class="module-section-header module-reveal">
                <span class="module-kicker">Business Tools</span>
                <h2><?php echo $isOwner ? 'Owner Modules' : 'Employee Modules'; ?></h2>
                <p>
                    <?php echo $isOwner
                        ? 'Owner has exactly four modules in a clean window-style layout.'
                        : 'Employee has exactly three modules in a clean straight layout.'; ?>
                </p>
            </div>

            <div class="<?php echo $moduleGridClass; ?>">

                <a href="/NexGen_Eval/CODE/PHP/inventory_management.php" class="modern-module-card module-reveal">
                    <div class="module-card-glow"></div>
                    <div class="module-card-icon">
                        <i class="bi bi-box-seam-fill"></i>
                    </div>
                    <div class="module-card-content">
                        <h3>Inventory Management</h3>
                        <p>Manage products, monitor stock levels, update item details, and track inventory movement.</p>
                        <span class="module-card-link">Open Module <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/sales_recording.php" class="modern-module-card module-reveal">
                    <div class="module-card-glow"></div>
                    <div class="module-card-icon">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div class="module-card-content">
                        <h3>Sales</h3>
                        <p>Record transactions, process daily sales, and manage order and payment details quickly.</p>
                        <span class="module-card-link">Open Module <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>

                <?php if ($isOwner): ?>
                    <a href="/NexGen_Eval/CODE/PHP/sales_analytics.php" class="modern-module-card module-reveal">
                        <div class="module-card-glow"></div>
                        <div class="module-card-icon">
                            <i class="bi bi-bar-chart-line-fill"></i>
                        </div>
                        <div class="module-card-content">
                            <h3>Sales Analytics</h3>
                            <p>View trends, monitor business performance, and analyze revenue insights with visual reports.</p>
                            <span class="module-card-link">Open Module <i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                <?php endif; ?>

                <a href="/NexGen_Eval/CODE/PHP/accounts_receivable.php" class="modern-module-card module-reveal">
                    <div class="module-card-glow"></div>
                    <div class="module-card-icon">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div class="module-card-content">
                        <h3>Accounts Receivable</h3>
                        <p>Monitor unpaid balances, overdue accounts, and customer receivable follow-ups.</p>
                        <span class="module-card-link">Open Module <i class="bi bi-arrow-right"></i></span>
                    </div>
                </a>

            </div>
        </section>
    </section>

    <section class="why-section" id="why-section">
        <div class="why-top-shape"></div>
        <div class="why-inner">
            <div class="why-header-line">
                <span class="why-line"></span>
                <h2>WHY US?</h2>
            </div>

            <div class="why-outline-text">WHY US</div>
            <div class="why-highlight-box">WHY NEXTGEN MICRO-ENTERPRISE?</div>

            <div class="why-content">
                <div class="why-left">
                    <img src="/NexGen_Eval/IMAGES/whyus.jpg" alt="Why Us Image">
                </div>

                <div class="why-right">
                    <div class="why-icon-text">
                        <div class="why-description">
                            <p><strong>Next Gen</strong> is designed to provide micro-enterprises with a simple, secure, and intelligent way to manage business operations.</p>
                            <p>We focus on usability, reliability, and real-time data access.</p>
                            <p class="why-closing">Choose Next Gen — where business management meets smart technology.</p>
                        </div>
                    </div>

                    <a href="/NexGen_Eval/CODE/PHP/about_us.php" class="learn-btn">Learn More</a>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer-section" id="footer-section">
        <div class="footer-top-line"></div>

        <div class="footer-logo">
            <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Logo">
        </div>

        <div class="footer-grid">
            <div class="footer-item">
                <span class="footer-icon">✉️</span>
                <p><strong>Email:</strong> nextgenmicroenterprise@gmail.com</p>
            </div>

            <div class="footer-item">
                <span class="footer-icon">🌐</span>
                <p><strong>Website:</strong> https://nextgenmicroenterprise.com</p>
            </div>
        </div>

        <div class="footer-copy">
            Copyright © 2026 NextGen Micro-Enterprise
        </div>
    </footer>

</div>

<?php include 'chatbot.php'; ?>
<script src="/NexGen_Eval/CODE/JS/dashboard.js?v=50"></script>
</body>
</html>