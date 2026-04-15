<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/config.php';
}

function headerTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

$displayName  = $_SESSION['username'] ?? 'Client';
$fullName     = $_SESSION['full_name'] ?? 'Client';
$profileImage = !empty($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'uploads/default.png';
$currentPage  = basename($_SERVER['PHP_SELF']);
$role         = $_SESSION['role'] ?? 'employee';
$isOwner      = $role === 'owner';
$isEmployee   = $role === 'employee';
$userId       = (int)($_SESSION['user_id'] ?? 0);

$showCategoryOpen = in_array(
    $currentPage,
    ['inventory_management.php', 'sales_recording.php', 'sales_analytics.php', 'accounts_receivable.php'],
    true
);

$ownerNotificationCount = 0;
if ($isOwner && $userId > 0 && isset($conn) && $conn instanceof mysqli) {
    if (headerTableExists($conn, 'notifications')) {
        $notifStmt = $conn->prepare("SELECT COUNT(*) AS unread_total FROM notifications WHERE user_id = ? AND type = 'customer_order' AND is_read = 0");
        if ($notifStmt) {
            $notifStmt->bind_param('i', $userId);
            $notifStmt->execute();
            $notifRow = $notifStmt->get_result()->fetch_assoc();
            $ownerNotificationCount = (int)($notifRow['unread_total'] ?? 0);
            $notifStmt->close();
        }
    }

    if ($ownerNotificationCount <= 0 && headerTableExists($conn, 'customer_orders')) {
        $fallbackStmt = $conn->prepare("SELECT COUNT(*) AS pending_total FROM customer_orders WHERE order_status = 'Pending Approval' AND (payment_method = 'GCash' OR payment_method = 'Gcash')");
        if ($fallbackStmt) {
            $fallbackStmt->execute();
            $fallbackRow = $fallbackStmt->get_result()->fetch_assoc();
            $ownerNotificationCount = (int)($fallbackRow['pending_total'] ?? 0);
            $fallbackStmt->close();
        }
    }
}
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-top">
        <button class="close-sidebar" id="closeSidebar" type="button" onclick="closeSidebarMenu()">&times;</button>
    </div>

    <div class="profile-section">
        <form action="/NexGen_Eval/CODE/PHP/update_profile_image.php" method="POST" enctype="multipart/form-data" class="profile-edit-form">
            <div class="profile-image-wrapper">
                <img src="/NexGen_Eval/CODE/PHP/<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="profile-img">
                <label for="new_profile_image" class="edit-profile-btn">✎</label>
                <input type="file" name="new_profile_image" id="new_profile_image" accept="image/*" hidden>
            </div>
            <button type="submit" class="hidden-upload-btn" id="submitProfileBtn">Upload</button>
        </form>

        <h2><?php echo htmlspecialchars($displayName); ?></h2>
        <p class="profile-fullname"><?php echo htmlspecialchars($fullName); ?></p>
        <p class="profile-fullname"><?php echo $isOwner ? 'Owner' : 'Employee'; ?></p>
    </div>

    <nav class="sidebar-menu">
        <a href="/NexGen_Eval/CODE/PHP/dashboard.php" class="menu-item <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
            <i class="bi bi-house-door-fill"></i>
            <span><?php echo $isOwner ? 'Owner Dashboard' : 'Employee Dashboard'; ?></span>
        </a>

        <a href="/NexGen_Eval/CODE/PHP/about_us.php" class="menu-item <?php echo $currentPage === 'about_us.php' ? 'active' : ''; ?>">
            <i class="bi bi-info-circle-fill"></i>
            <span>About Us</span>
        </a>

        <div class="dropdown-section">
            <button class="dropdown-btn <?php echo $showCategoryOpen ? 'active-btn' : ''; ?>" id="categoryToggle" type="button">
                <span class="dropdown-btn-left">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Categories</span>
                </span>
                <span id="dropdownArrow">▼</span>
            </button>

            <div class="dropdown-content <?php echo $showCategoryOpen ? 'show' : ''; ?>" id="categoryMenu">
                <a href="/NexGen_Eval/CODE/PHP/inventory_management.php" class="<?php echo $currentPage === 'inventory_management.php' ? 'active-sub active-submenu' : ''; ?>">
                    <i class="bi bi-box-seam-fill"></i>
                    <span>Inventory Management</span>
                </a>

                <a href="/NexGen_Eval/CODE/PHP/sales_recording.php" class="<?php echo $currentPage === 'sales_recording.php' ? 'active-sub active-submenu' : ''; ?>">
                    <i class="bi bi-receipt-cutoff"></i>
                    <span>Sales</span>
                </a>

                <?php if ($isOwner): ?>
                    <a href="/NexGen_Eval/CODE/PHP/sales_analytics.php" class="<?php echo $currentPage === 'sales_analytics.php' ? 'active-sub active-submenu' : ''; ?>">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span>Sales Analytics</span>
                    </a>
                <?php endif; ?>

                <a href="/NexGen_Eval/CODE/PHP/accounts_receivable.php" class="<?php echo $currentPage === 'accounts_receivable.php' ? 'active-sub active-submenu' : ''; ?>">
                    <i class="bi bi-wallet2"></i>
                    <span>Accounts Receivable</span>
                </a>
            </div>
        </div>

        <?php if ($isOwner): ?>
            <a href="/NexGen_Eval/CODE/PHP/owner_pending_orders.php" class="menu-item <?php echo $currentPage === 'owner_pending_orders.php' ? 'active' : ''; ?>">
                <i class="bi bi-bell-fill"></i>
                <span>Pending Orders</span>
            </a>
        <?php endif; ?>

        <a href="#footer-section" class="menu-item">
            <i class="bi bi-telephone-fill"></i>
            <span>Contact Us</span>
        </a>

        <a href="/NexGen_Eval/CODE/PHP/settings.php" class="menu-item <?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">
            <i class="bi bi-gear-wide-connected"></i>
            <span>Settings</span>
        </a>

        <a href="#" class="menu-item" onclick="openLogoutModal(event)">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log Out</span>
        </a>
    </nav>
</aside>

<div class="overlay" id="overlay"></div>

<header class="topbar">
    <div class="menu-btn" id="openSidebar" role="button" tabindex="0" aria-label="Open sidebar" onclick="openSidebarMenu()">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <div class="topbar-right">
        <?php if ($isOwner): ?>
            <a
                href="/NexGen_Eval/CODE/PHP/owner_pending_orders.php"
                class="owner-notif-link <?php echo $ownerNotificationCount > 0 ? 'has-unread' : ''; ?>"
                aria-label="Pending Orders"
                title="Pending Orders"
            >
                <span class="owner-notif-icon-wrap">
                    <i class="bi bi-bell-fill"></i>
                    <span class="owner-notif-badge <?php echo $ownerNotificationCount > 0 ? 'show' : ''; ?>">
                        <?php echo $ownerNotificationCount > 99 ? '99+' : (int)$ownerNotificationCount; ?>
                    </span>
                </span>
                <span class="owner-notif-hover-label">Pending Orders</span>
            </a>
        <?php endif; ?>

        <a href="/NexGen_Eval/CODE/PHP/settings.php" class="top-user-info">
            <img src="/NexGen_Eval/CODE/PHP/<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="top-user-img">
            <span class="top-user-name"><?php echo htmlspecialchars($displayName); ?></span>
        </a>

        <div class="top-logo">
            <img src="/NexGen_Eval/IMAGES/NGlogo.png" alt="Logo">
        </div>
    </div>
</header>

<div class="logout-modal-overlay" id="logoutModal">
    <div class="logout-modal-card">
        <div class="logout-modal-icon">
            <i class="bi bi-box-arrow-right"></i>
        </div>

        <h3>Log out?</h3>
        <p>You’re about to end your current session.</p>

        <form action="/NexGen_Eval/CODE/PHP/logout.php" method="POST" class="logout-form">
            <button type="button" class="logout-cancel-btn" onclick="closeLogoutModal()">Cancel</button>
            <button type="submit" class="logout-confirm-btn">Log Out</button>
        </form>
    </div>
</div>

<style>
    .dropdown-btn-left {
        display: inline-flex;
        align-items: center;
        gap: 12px;
    }

    .owner-notif-link {
        position: relative;
        width: 56px;
        height: 56px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 18px;
        text-decoration: none;
        color: #1b2b45;
        background: linear-gradient(135deg, #ffe6a3, #f1c85b 55%, #d8a91e);
        border: 1px solid rgba(130, 92, 0, 0.18);
        box-shadow: 0 10px 20px rgba(184, 137, 16, 0.28);
        transition: transform 0.22s ease, box-shadow 0.22s ease, filter 0.22s ease;
        overflow: visible;
    }

    .owner-notif-link:hover {
        transform: translateY(-2px);
        box-shadow: 0 14px 24px rgba(184, 137, 16, 0.34);
        filter: brightness(1.03);
    }

    .owner-notif-icon-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }

    .owner-notif-badge {
        position: absolute;
        top: -10px;
        right: -12px;
        min-width: 22px;
        height: 22px;
        padding: 0 6px;
        display: none;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        background: #e53935;
        color: #fff;
        font-size: 11px;
        font-weight: 800;
        box-shadow: 0 6px 14px rgba(229, 57, 53, 0.34);
        line-height: 1;
    }

    .owner-notif-badge.show {
        display: inline-flex;
    }

    .owner-notif-hover-label {
        position: absolute;
        top: calc(100% + 10px);
        left: 50%;
        transform: translateX(-50%) translateY(8px);
        white-space: nowrap;
        padding: 8px 12px;
        border-radius: 12px;
        background: rgba(6, 18, 37, 0.92);
        color: #fff3c6;
        font-size: 13px;
        font-weight: 700;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.22s ease, transform 0.22s ease;
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.22);
    }

    .owner-notif-link:hover .owner-notif-hover-label {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }

    .logout-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: all 0.25s ease;
        z-index: 99999;
    }

    .logout-modal-overlay.show {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .logout-modal-card {
        width: 100%;
        max-width: 380px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.18);
        border-radius: 24px;
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.28);
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        padding: 28px 24px 22px;
        text-align: center;
        transform: translateY(20px) scale(0.96);
        transition: all 0.25s ease;
    }

    .logout-modal-overlay.show .logout-modal-card {
        transform: translateY(0) scale(1);
    }

    .logout-modal-icon {
        width: 68px;
        height: 68px;
        margin: 0 auto 14px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(59, 130, 246, 0.95), rgba(37, 99, 235, 0.95));
        color: #fff;
        font-size: 28px;
        box-shadow: 0 10px 25px rgba(37, 99, 235, 0.35);
    }

    .logout-modal-card h3 {
        margin: 0 0 8px;
        color: #ffffff;
        font-size: 1.45rem;
        font-weight: 700;
    }

    .logout-modal-card p {
        margin: 0 0 22px;
        color: rgba(255, 255, 255, 0.82);
        font-size: 0.98rem;
        line-height: 1.5;
    }

    .logout-form {
        display: flex;
        gap: 12px;
        justify-content: center;
    }

    .logout-cancel-btn,
    .logout-confirm-btn {
        border: none;
        border-radius: 14px;
        padding: 12px 18px;
        font-size: 0.95rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        min-width: 120px;
    }

    .logout-cancel-btn {
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.16);
    }

    .logout-cancel-btn:hover {
        background: rgba(255, 255, 255, 0.22);
        transform: translateY(-1px);
    }

    .logout-confirm-btn {
        background: linear-gradient(135deg, #1877f2, #0f5fd6);
        color: #ffffff;
        box-shadow: 0 8px 18px rgba(24, 119, 242, 0.32);
    }

    .logout-confirm-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 12px 22px rgba(24, 119, 242, 0.4);
    }

    @media (max-width: 680px) {
        .owner-notif-link {
            width: 50px;
            height: 50px;
            border-radius: 16px;
        }

        .owner-notif-icon-wrap {
            font-size: 19px;
        }
    }

    @media (max-width: 480px) {
        .logout-form {
            flex-direction: column;
        }

        .logout-cancel-btn,
        .logout-confirm-btn {
            width: 100%;
        }

        .owner-notif-hover-label {
            display: none;
        }
    }
</style>

<script>
    function openLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    }

    document.addEventListener('click', function (e) {
        const modal = document.getElementById('logoutModal');
        if (e.target === modal) {
            closeLogoutModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeLogoutModal();
        }
    });
</script>