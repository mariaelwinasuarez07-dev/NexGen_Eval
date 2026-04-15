<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

$role = $_SESSION['role'] ?? '';
$isCustomer = $role === 'customer';

$displayName  = $_SESSION['username'] ?? 'Customer';
$fullName     = $_SESSION['full_name'] ?? $displayName;
$profileImage = !empty($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'uploads/default.png';

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int)($item['qty'] ?? 1);
    }
} elseif (isset($_SESSION['cart_items']) && is_array($_SESSION['cart_items'])) {
    $cartCount = count($_SESSION['cart_items']);
} elseif (isset($_SESSION['cart_count'])) {
    $cartCount = (int) $_SESSION['cart_count'];
}

$accountStatus      = strtolower(trim((string)($_SESSION['account_status'] ?? 'active')));
$verificationStatus = strtolower(trim((string)($_SESSION['verification_status'] ?? 'pending')));
$discountRate       = (float)($_SESSION['discount_rate'] ?? 0);

$notificationCount = 0;
if ($accountStatus !== 'active') {
    $notificationCount++;
}
if ($verificationStatus === 'pending') {
    $notificationCount++;
}
if ($discountRate > 0) {
    $notificationCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - NexGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/about_us.css?v=9">
    <?php if (!$isCustomer): ?>
        <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/header.css?v=9">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        .customer-about-cart-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: 0.25s ease;
            flex-shrink: 0;
        }

        .customer-about-cart-btn-gold {
            width: 62px;
            height: 62px;
            min-height: 62px;
            padding: 0;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.34), rgba(255, 255, 255, 0.12));
            border: 1.6px solid rgba(255, 215, 0, 0.55);
            box-shadow:
                0 10px 22px rgba(10, 42, 99, 0.20),
                0 4px 14px rgba(212, 160, 23, 0.22);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .customer-about-cart-btn-gold:hover {
            transform: translateY(-2px) scale(1.05);
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.48), rgba(255, 255, 255, 0.18));
            border-color: rgba(255, 215, 0, 0.85);
            box-shadow:
                0 14px 28px rgba(10, 42, 99, 0.24),
                0 8px 20px rgba(212, 160, 23, 0.28);
        }

        .customer-about-cart-icon {
            font-size: 31px;
            line-height: 1;
            color: #b8860b;
            filter: drop-shadow(0 6px 10px rgba(255, 255, 255, 0.22));
        }

        @media (max-width: 600px) {
            .customer-about-cart-btn-gold {
                width: 56px;
                height: 56px;
                min-height: 56px;
            }

            .customer-about-cart-icon {
                font-size: 27px;
            }
        }
    </style>
</head>
<body>

<div class="about-page <?php echo $isCustomer ? 'customer-about-page' : ''; ?>">

    <?php if ($isCustomer): ?>
        <aside class="customer-about-sidebar" id="customerAboutSidebar">
            <div class="customer-about-sidebar-top">
                <button class="customer-about-close-btn" id="customerAboutCloseBtn" type="button" aria-label="Close sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="customer-about-profile-card">
                <form action="/NexGen_Eval/CODE/PHP/update_profile_image.php" method="POST" enctype="multipart/form-data" class="customer-about-profile-form">
                    <input type="hidden" name="redirect_to" value="/NexGen_Eval/CODE/PHP/about_us.php">

                    <div class="customer-about-avatar-wrap">
                        <div class="customer-about-avatar">
                            <img src="/NexGen_Eval/CODE/PHP/<?php echo htmlspecialchars($profileImage); ?>" alt="Profile">
                            <label for="customer_about_profile_image" class="customer-about-edit-label" title="Upload profile picture">
                                <i class="bi bi-pencil-fill"></i>
                            </label>
                            <input type="file" name="new_profile_image" id="customer_about_profile_image" accept="image/*" hidden>
                        </div>
                    </div>

                    <button type="submit" id="customerAboutSubmitProfileBtn" class="customer-about-hidden-submit">Upload</button>
                </form>

                <h2><?php echo htmlspecialchars($displayName); ?></h2>
                <p><?php echo htmlspecialchars($fullName); ?></p>
                <span>Customer</span>
            </div>

            <nav class="customer-about-menu">
                <a href="/NexGen_Eval/CODE/PHP/customer_dashboard.php" class="customer-about-menu-item">
                    <span class="customer-about-menu-icon"><i class="bi bi-house-door-fill"></i></span>
                    <span>Customer Dashboard</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/customer_dashboard.php#available-products" class="customer-about-menu-item">
                    <span class="customer-about-menu-icon"><i class="bi bi-bag-fill"></i></span>
                    <span>Products</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/customer_dashboard.php#why-section" class="customer-about-menu-item">
                    <span class="customer-about-menu-icon"><i class="bi bi-patch-question-fill"></i></span>
                    <span>Why Us</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/about_us.php" class="customer-about-menu-item active-link">
                    <span class="customer-about-menu-icon"><i class="bi bi-info-circle-fill"></i></span>
                    <span>About Us</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/settings.php" class="customer-about-menu-item">
                    <span class="customer-about-menu-icon"><i class="bi bi-gear-fill"></i></span>
                    <span>Settings</span>
                </a>

                <button type="button" class="customer-about-menu-item customer-about-logout-btn" id="customerAboutOpenLogoutBtn">
                    <span class="customer-about-menu-icon"><i class="bi bi-box-arrow-right"></i></span>
                    <span>Log Out</span>
                </button>
            </nav>
        </aside>

        <div class="customer-about-overlay" id="customerAboutOverlay"></div>

        <header class="customer-about-topbar">
            <button class="customer-about-menu-btn" id="customerAboutMenuBtn" type="button" aria-label="Open menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="customer-about-topbar-right">
                <a class="customer-about-cart-btn customer-about-cart-btn-gold" href="/NexGen_Eval/CODE/PHP/shopping_cart.php" aria-label="Open shopping cart">
                    <span class="customer-about-cart-icon">🛒</span>
                    <?php if ($cartCount > 0): ?>
                        <span class="customer-about-cart-badge"><?php echo (int)$cartCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/settings.php" class="customer-about-profile-pill" aria-label="Open settings">
                    <span class="customer-about-profile-avatar">
                        <img src="/NexGen_Eval/CODE/PHP/<?php echo htmlspecialchars($profileImage); ?>" alt="Profile">
                    </span>
                    <span class="customer-about-profile-name"><?php echo htmlspecialchars($displayName); ?></span>
                </a>

                <div class="customer-about-logo">
                    <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Logo">
                </div>
            </div>
        </header>
    <?php else: ?>
        <?php include 'header.php'; ?>
    <?php endif; ?>

    <section class="about-sections" id="about-us-page">
        <div class="about-card animate-card animate-up">
            <div class="about-card-image">
                <img src="/NexGen_Eval/IMAGES/boutusupper.png" alt="About NexGen">
            </div>

            <div class="about-card-text">
                <span class="section-label">WHO WE ARE</span>
                <h2>About NexGen</h2>
                <p>
                    NexGen is a web-based management system designed to help micro-enterprises manage
                    inventory, sales transactions, and analytic reporting in a more efficient and intelligent way.
                </p>
                <p>
                    Our platform centralizes business data into one secure system, reducing manual work
                    and improving data accuracy. It simplifies daily operations by integrating inventory monitoring,
                    sales analytics, and a chatbot assistant that allows users to access information quickly
                    through conversational commands.
                </p>
                <p>
                    NexGen supports small businesses in transitioning from traditional methods to a smarter,
                    faster, and more reliable digital management system.
                </p>
            </div>
        </div>

        <div class="about-card reverse animate-card animate-left hover-fade-card">
            <div class="about-card-image">
                <img src="/NexGen_Eval/IMAGES/vission.jpg" alt="NexGen Vision">
            </div>

            <div class="about-card-text">
                <span class="section-label">OUR FUTURE</span>
                <h2>Vision</h2>
                <p>
                    Our vision is to empower small businesses to grow and succeed by transforming traditional
                    management methods into smart, reliable, and technology-driven solutions.
                </p>
            </div>
        </div>

        <div class="about-card animate-card animate-right hover-fade-card">
            <div class="about-card-image">
                <img src="/NexGen_Eval/IMAGES/mission.jpg" alt="NexGen Mission">
            </div>

            <div class="about-card-text">
                <span class="section-label">OUR GOAL</span>
                <h2>Mission</h2>
                <p>
                    NexGen aims to provide micro-enterprise owners with an efficient web-based management
                    system that simplifies inventory tracking, sales monitoring, and business analytics.
                </p>
                <p>
                    Through intelligent tools and a chatbot assistant, the system helps businesses make faster
                    decisions, improve operational efficiency, and enhance overall productivity.
                </p>
            </div>
        </div>
    </section>

    <footer class="footer-section" id="footer-section">
        <div class="footer-top-line"></div>
        <p>Copyright © 2026 NexGen Micro-Enterprise</p>
    </footer>

    <?php if (!$isCustomer): ?>
        <?php include 'chatbot.php'; ?>
    <?php endif; ?>
</div>

<?php if ($isCustomer): ?>
<div class="customer-about-logout-overlay" id="customerAboutLogoutModal">
    <div class="customer-about-logout-card">
        <div class="customer-about-logout-icon">
            <i class="bi bi-box-arrow-right"></i>
        </div>

        <h3>Log out?</h3>
        <p>You’re about to end your current session.</p>

        <form action="/NexGen_Eval/CODE/PHP/logout.php" method="POST" class="customer-about-logout-form">
            <button type="button" class="customer-about-cancel-btn" id="customerAboutCloseLogoutBtn">Cancel</button>
            <button type="submit" class="customer-about-confirm-btn">Log Out</button>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="/NexGen_Eval/CODE/JS/about_us.js"></script>

<?php if ($isCustomer): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('customerAboutSidebar');
    const overlay = document.getElementById('customerAboutOverlay');
    const openBtn = document.getElementById('customerAboutMenuBtn');
    const closeBtn = document.getElementById('customerAboutCloseBtn');

    const profileInput = document.getElementById('customer_about_profile_image');
    const profileSubmit = document.getElementById('customerAboutSubmitProfileBtn');

    const logoutModal = document.getElementById('customerAboutLogoutModal');
    const openLogoutBtn = document.getElementById('customerAboutOpenLogoutBtn');
    const closeLogoutBtn = document.getElementById('customerAboutCloseLogoutBtn');

    function openSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('open');
        overlay.classList.add('show');
        document.body.classList.add('sidebar-open');
    }

    function closeSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        document.body.classList.remove('sidebar-open');
    }

    function openLogoutModal() {
        if (!logoutModal) return;
        logoutModal.classList.add('show');
    }

    function closeLogoutModal() {
        if (!logoutModal) return;
        logoutModal.classList.remove('show');
    }

    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    if (profileInput && profileSubmit) {
        profileInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                profileSubmit.click();
            }
        });
    }

    if (openLogoutBtn) openLogoutBtn.addEventListener('click', openLogoutModal);
    if (closeLogoutBtn) closeLogoutBtn.addEventListener('click', closeLogoutModal);

    if (logoutModal) {
        logoutModal.addEventListener('click', function (e) {
            if (e.target === logoutModal) {
                closeLogoutModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeSidebar();
            closeLogoutModal();
        }
    });
});
</script>
<?php endif; ?>

</body>
</html>