<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$displayName         = $_SESSION['username'] ?? 'Customer';
$customerFullName    = $_SESSION['full_name'] ?? $displayName;
$customerType        = strtolower(trim((string)($_SESSION['customer_type'] ?? 'regular')));
$accountStatus       = trim((string)($_SESSION['account_status'] ?? 'Active'));
$verificationStatus  = trim((string)($_SESSION['verification_status'] ?? 'Pending'));
$discountRate        = (float)($_SESSION['discount_rate'] ?? 0);
$profileImage        = trim((string)($_SESSION['profile_image'] ?? ''));
$displayRoleLabel    = 'Customer';

$formattedCustomerType = 'Customer';
if ($customerType !== '') {
    if (strtolower($customerType) === 'pwd') {
        $formattedCustomerType = 'PWD';
    } else {
        $formattedCustomerType = ucwords(str_replace('_', ' ', $customerType));
    }
}

$formattedVerificationStatus = $verificationStatus !== ''
    ? ucwords(str_replace('_', ' ', strtolower($verificationStatus)))
    : 'Pending';

$profileImagePath = !empty($profileImage)
    ? "/NexGen_Eval/CODE/PHP/" . ltrim($profileImage, '/')
    : "/NexGen_Eval/IMAGES/NGlogo.png";

$discountStatus = $discountRate > 0 ? 'Active' : 'Not Available';
$discountText   = $discountRate > 0
    ? number_format($discountRate, 2) . '% Discount'
    : 'No Discount Available';

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int)($item['qty'] ?? 1);
    }
}

$notificationCount = 0;
if (strtolower($accountStatus) !== 'active') {
    $notificationCount++;
}
if (strtolower($verificationStatus) === 'pending') {
    $notificationCount++;
}
if ($discountRate > 0) {
    $notificationCount++;
}

$products = [];

$productSql = "
    SELECT
        p.id,
        p.category_id,
        p.product_name,
        p.product_image,
        c.category_name
    FROM products p
    INNER JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
      AND p.stock_quantity > 0
      AND p.id = (
            SELECT MIN(p2.id)
            FROM products p2
            WHERE p2.category_id = p.category_id
              AND p2.is_active = 1
              AND p2.stock_quantity > 0
      )
    ORDER BY c.category_name ASC
";

$productResult = $conn->query($productSql);
if ($productResult) {
    while ($row = $productResult->fetch_assoc()) {
        $products[] = $row;
    }
}
$hasProducts = !empty($products);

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - NexGen Eval</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/customer_dashboard.css?v=601">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

<!-- =========================================================
     VIDEO BACKGROUND
========================================================= -->
<video class="customer-bg-video" autoplay muted loop playsinline>
    <source src="/NexGen_Eval/VIDEOS/customer-bg.mp4" type="video/mp4">
    Your browser does not support the video tag.
</video>

<div class="customer-video-overlay"></div>

<?php if (!empty($popupMessage)): ?>
    <div class="popup-overlay" id="popupOverlay">
        <div class="popup-box <?php echo e($popupType); ?>" id="popupBox">
            <div class="popup-icon"><?php echo $popupType === 'success' ? '✓' : '!'; ?></div>
            <h3><?php echo $popupType === 'success' ? 'Success' : 'Error'; ?></h3>
            <p><?php echo e($popupMessage); ?></p>
        </div>
    </div>
<?php endif; ?>

<div class="customer-dashboard-page">
    <div class="customer-dashboard-shell">

        <aside class="customer-sidebar" id="customerSidebar">
            <div class="sidebar-topbar">
                <button class="sidebar-close-btn" id="sidebarCloseBtn" type="button" aria-label="Close sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="sidebar-profile-card">
                <form action="/NexGen_Eval/CODE/PHP/update_profile_image.php" method="POST" enctype="multipart/form-data" class="sidebar-profile-form">
                    <input type="hidden" name="redirect_to" value="/NexGen_Eval/CODE/PHP/customer_dashboard.php">

                    <div class="sidebar-profile-avatar-wrap">
                        <div class="sidebar-profile-avatar">
                            <img src="<?php echo e($profileImagePath); ?>" alt="Profile">
                            <label for="new_profile_image" class="sidebar-profile-edit-label" title="Upload profile picture">
                                <i class="bi bi-pencil-fill"></i>
                            </label>
                            <input type="file" name="new_profile_image" id="new_profile_image" accept="image/*" hidden>
                        </div>
                    </div>

                    <button type="submit" id="submitProfileBtn" class="hidden-submit-btn">Upload</button>
                </form>

                <h2><?php echo e($displayName); ?></h2>
                <p><?php echo e($customerFullName); ?></p>
                <span><?php echo e($displayRoleLabel); ?></span>
            </div>

            <nav class="sidebar-menu">
                <a href="#hero-section" class="sidebar-menu-item" data-section-link="hero-section">
                    <span class="sidebar-menu-icon"><i class="bi bi-house-door-fill"></i></span>
                    <span>Customer Dashboard</span>
                </a>

                <a href="#available-products" class="sidebar-menu-item" data-section-link="available-products">
                    <span class="sidebar-menu-icon"><i class="bi bi-bag-fill"></i></span>
                    <span>Products</span>
                </a>

                <a href="#why-section" class="sidebar-menu-item" data-section-link="why-section">
                    <span class="sidebar-menu-icon"><i class="bi bi-patch-question-fill"></i></span>
                    <span>Why Us</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/about_us.php" class="sidebar-menu-item">
                    <span class="sidebar-menu-icon"><i class="bi bi-info-circle-fill"></i></span>
                    <span>About Us</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/settings.php" class="sidebar-menu-item">
                    <span class="sidebar-menu-icon"><i class="bi bi-gear-fill"></i></span>
                    <span>Settings</span>
                </a>

                <button type="button" class="sidebar-menu-item logout-item" id="openLogoutModalBtn">
                    <span class="sidebar-menu-icon"><i class="bi bi-box-arrow-right"></i></span>
                    <span>Log Out</span>
                </button>
            </nav>
        </aside>

        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <header class="customer-topbar">
            <button class="menu-btn" id="menuToggleBtn" type="button" aria-label="Open menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="topbar-right">
                <a class="cart-mini-btn cart-mini-btn-gold" href="/NexGen_Eval/CODE/PHP/shopping_cart.php" aria-label="Open shopping cart">
                    <span class="cart-mini-icon">🛒</span>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge"><?php echo (int)$cartCount; ?></span>
                    <?php endif; ?>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/settings.php" class="topbar-profile-pill" aria-label="Open settings">
                    <span class="topbar-profile-avatar-image">
                        <img src="<?php echo e($profileImagePath); ?>" alt="Profile">
                    </span>
                    <span class="topbar-profile-name"><?php echo e($displayName); ?></span>
                </a>

                <div class="top-logo">
                    <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Next Gen Logo">
                </div>
            </div>
        </header>

        <section class="customer-hero" id="hero-section">
            <div class="hero-content">
                <h1>
                    WELCOME,<br>
                    <?php echo e(strtoupper($displayName)); ?>!
                </h1>

                <p class="hero-title">Shop smarter with NextGen</p>

                <p class="hero-subtitle">
                    Discover products and enjoy a faster, easier, and better Next Gen way.
                </p>

                <div class="hero-actions">
                    <a class="hero-btn" href="#available-products">Shop the next gen way</a>
                </div>
            </div>

            <div class="hero-visual">
                <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Next Gen Logo" class="hero-logo-main">
            </div>

            <a href="#available-products" class="scroll-down-indicator" aria-label="Scroll to categories">
                <span></span>
                <span></span>
            </a>
        </section>

        <section class="products-section" id="available-products">
            <div class="products-box">
                <h2>PRODUCT CATEGORIES</h2>

                <?php if ($hasProducts): ?>
                    <div class="product-showcase-shell">
                        <button class="slider-arrow left" type="button" id="productPrevBtn" aria-label="Previous category">&#10094;</button>

                        <div class="product-slider-window">
                            <div class="product-slider-track" id="productSliderTrack">
                                <?php foreach ($products as $product): ?>
                                    <?php
                                        $imagePath = !empty($product['product_image'])
                                            ? "/NexGen_Eval/CODE/PHP/" . ltrim($product['product_image'], '/')
                                            : "/NexGen_Eval/IMAGES/NGlogo.png";
                                    ?>
                                    <a
                                        href="/NexGen_Eval/CODE/PHP/customer_shop.php?category=<?php echo (int)$product['category_id']; ?>"
                                        class="product-slide-card category-link-card"
                                    >
                                        <div class="product-image-wrap">
                                            <img
                                                src="<?php echo e($imagePath); ?>"
                                                alt="<?php echo e($product['category_name']); ?>"
                                                class="product-image"
                                            >
                                        </div>
                                        <h3 class="product-name"><?php echo e($product['category_name']); ?></h3>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <div class="product-carousel-indicators" id="productCarouselIndicators"></div>
                        </div>

                        <button class="slider-arrow right" type="button" id="productNextBtn" aria-label="Next category">&#10095;</button>
                    </div>
                <?php else: ?>
                    <div class="empty-products-box">
                        No available categories found right now.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="why-section" id="why-section">
            <div class="why-top-shape"></div>

            <div class="why-inner">
                <div class="why-header-line">
                    <div class="why-line"></div>
                    <h2>WHY US?</h2>
                </div>

                <div class="why-outline-text">WHY US</div>

                <div class="why-highlight-box">WHY NEXTGEN MICRO-ENTERPRISE?</div>

                <div class="why-content">
                    <div class="why-left">
                        <img src="/NexGen_Eval/IMAGES/whyus.jpg" alt="Why NexGen">
                    </div>

                    <div class="why-right">
                        <div class="why-description">
                            <p><strong>Next Gen</strong> is designed to give customers a smoother and smarter shopping experience.</p>
                            <p>We focus on convenience, organized product viewing, quick access to account information, and a cleaner digital shopping flow.</p>
                            <p class="why-closing">Choose Next Gen — where shopping becomes easier, faster, and more reliable.</p>
                        </div>

                        <a href="/NexGen_Eval/CODE/PHP/about_us.php" class="learn-btn">Learn More</a>
                    </div>
                </div>
            </div>
        </section>

        <footer class="footer-section" id="footer-section">
            <div class="footer-top-line"></div>

            <div class="footer-logo">
                <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Next Gen Logo">
            </div>

            <div class="footer-grid">
                <div class="footer-item">
                    <span class="footer-icon"><i class="bi bi-envelope-fill"></i></span>
                    <p>Email: nextgenmicroenterprise@gmail.com</p>
                </div>

                <div class="footer-item">
                    <span class="footer-icon"><i class="bi bi-globe2"></i></span>
                    <p>Website: nextgenmicroenterprise.com</p>
                </div>
            </div>

            <div class="footer-copy">
                Copyright © 2026 NextGen Micro-Enterprise
            </div>
        </footer>

        <div class="logout-modal-overlay" id="logoutModal">
            <div class="logout-modal-card">
                <div class="logout-modal-icon">
                    <i class="bi bi-box-arrow-right"></i>
                </div>
                <h3>Log out?</h3>
                <p>You’re about to end your current session.</p>

                <form action="/NexGen_Eval/CODE/PHP/logout.php" method="POST" class="logout-form">
                    <button type="button" class="logout-cancel-btn" id="closeLogoutModalBtn">Cancel</button>
                    <button type="submit" class="logout-confirm-btn">Log Out</button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('customerSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const menuToggleBtn = document.getElementById('menuToggleBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    const logoutModal = document.getElementById('logoutModal');
    const openLogoutModalBtn = document.getElementById('openLogoutModalBtn');
    const closeLogoutModalBtn = document.getElementById('closeLogoutModalBtn');

    const profileInput = document.getElementById('new_profile_image');
    const submitProfileBtn = document.getElementById('submitProfileBtn');

    const popupOverlay = document.getElementById('popupOverlay');
    const popupBox = document.getElementById('popupBox');

    const productSliderTrack = document.getElementById('productSliderTrack');
    const productPrevBtn = document.getElementById('productPrevBtn');
    const productNextBtn = document.getElementById('productNextBtn');
    const productCarouselIndicators = document.getElementById('productCarouselIndicators');

    const sectionLinks = document.querySelectorAll('[data-section-link]');

    function openSidebar() {
        if (!sidebar || !sidebarOverlay) return;
        sidebar.classList.add('open');
        sidebarOverlay.classList.add('show');
        document.body.classList.add('sidebar-open');
    }

    function closeSidebar() {
        if (!sidebar || !sidebarOverlay) return;
        sidebar.classList.remove('open');
        sidebarOverlay.classList.remove('show');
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

    if (menuToggleBtn) menuToggleBtn.addEventListener('click', openSidebar);
    if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);
    if (openLogoutModalBtn) openLogoutModalBtn.addEventListener('click', openLogoutModal);
    if (closeLogoutModalBtn) closeLogoutModalBtn.addEventListener('click', closeLogoutModal);

    if (logoutModal) {
        logoutModal.addEventListener('click', function (e) {
            if (e.target === logoutModal) closeLogoutModal();
        });
    }

    if (profileInput && submitProfileBtn) {
        profileInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                submitProfileBtn.click();
            }
        });
    }

    if (popupOverlay && popupBox) {
        setTimeout(function () {
            popupBox.classList.add('popup-hide');
            popupOverlay.classList.add('popup-overlay-hide');
        }, 1800);
    }

    let sliderIndex = 0;

    function getCardsPerView() {
        if (window.innerWidth <= 700) return 1;
        if (window.innerWidth <= 1320) return 3;
        return 5;
    }

    function getMaxSliderIndex(totalCards, perView) {
        return Math.max(0, totalCards - perView);
    }

    function renderIndicators(totalCards, perView) {
        if (!productCarouselIndicators) return;

        const indicatorCount = getMaxSliderIndex(totalCards, perView) + 1;
        productCarouselIndicators.innerHTML = '';

        if (indicatorCount <= 1) {
            const singleBtn = document.createElement('button');
            singleBtn.type = 'button';
            singleBtn.className = 'carousel-indicator-btn active';
            singleBtn.setAttribute('aria-label', 'Current category position');
            productCarouselIndicators.appendChild(singleBtn);
            return;
        }

        for (let i = 0; i < indicatorCount; i++) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'carousel-indicator-btn' + (i === sliderIndex ? ' active' : '');
            btn.setAttribute('aria-label', 'Go to category position ' + (i + 1));
            btn.addEventListener('click', function () {
                sliderIndex = i;
                updateSlider();
            });
            productCarouselIndicators.appendChild(btn);
        }
    }

    function updateSlider() {
        if (!productSliderTrack) return;

        const cards = productSliderTrack.querySelectorAll('.product-slide-card');
        const totalCards = cards.length;
        const perView = getCardsPerView();
        const maxIndex = getMaxSliderIndex(totalCards, perView);

        if (totalCards <= perView) {
            sliderIndex = 0;
        } else {
            if (sliderIndex < 0) sliderIndex = 0;
            if (sliderIndex > maxIndex) sliderIndex = maxIndex;
        }

        let cardWidth = 0;
        if (cards[0]) {
            const styles = window.getComputedStyle(productSliderTrack);
            const gap = parseFloat(styles.columnGap || styles.gap || 0);
            cardWidth = cards[0].getBoundingClientRect().width + gap;
        }

        productSliderTrack.style.transform = 'translateX(-' + (sliderIndex * cardWidth) + 'px)';

        cards.forEach(card => {
            card.classList.remove('is-center', 'is-side');
        });

        if (window.innerWidth > 700) {
            const centerIndex = sliderIndex + Math.floor(perView / 2);
            cards.forEach((card, index) => {
                if (index === centerIndex) {
                    card.classList.add('is-center');
                } else if (index >= sliderIndex && index < sliderIndex + perView) {
                    card.classList.add('is-side');
                }
            });
        }

        if (productPrevBtn) productPrevBtn.disabled = sliderIndex === 0;
        if (productNextBtn) productNextBtn.disabled = sliderIndex >= maxIndex;

        renderIndicators(totalCards, perView);
    }

    if (productPrevBtn) {
        productPrevBtn.addEventListener('click', function () {
            sliderIndex--;
            updateSlider();
        });
    }

    if (productNextBtn) {
        productNextBtn.addEventListener('click', function () {
            sliderIndex++;
            updateSlider();
        });
    }

    window.addEventListener('resize', updateSlider);
    updateSlider();

    function setActiveSectionLink() {
        let currentSection = 'hero-section';
        const sections = document.querySelectorAll('section[id], footer[id]');

        sections.forEach(section => {
            const rect = section.getBoundingClientRect();
            if (rect.top <= 140 && rect.bottom >= 140) {
                currentSection = section.id;
            }
        });

        sectionLinks.forEach(link => {
            link.classList.remove('active-link');
            if (link.getAttribute('data-section-link') === currentSection) {
                link.classList.add('active-link');
            }
        });
    }

    window.addEventListener('scroll', setActiveSectionLink);
    window.addEventListener('load', setActiveSectionLink);
    setActiveSectionLink();

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeSidebar();
            closeLogoutModal();
        }
    });
});
</script>

</body>
</html>