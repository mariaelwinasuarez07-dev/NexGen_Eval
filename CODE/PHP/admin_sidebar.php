<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    function e($str) {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

$profileImage = !empty($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'uploads/default.png';
$adminFullName = $_SESSION['full_name'] ?? 'System Administrator';
$currentPage = basename($_SERVER['PHP_SELF']);
$fromPage = $_GET['from'] ?? '';

$activeKey = $currentPage;

if ($currentPage === 'view_request.php') {
    if ($fromPage === 'manage_users') {
        $activeKey = 'manage_users.php';
    } else {
        $activeKey = 'pending_requests.php';
    }
}
?>

<aside class="admin-sidebar admin-sidebar-custom">
    <div class="brand-box">
        <img src="/NexGen_Eval/CODE/PHP/<?php echo e($profileImage); ?>" alt="Profile">
        <div class="brand-meta">
            <h2><?php echo e($adminFullName); ?></h2>
            <p>System Administrator</p>
        </div>
    </div>

    <nav class="admin-menu admin-menu-custom">
        <div class="admin-menu-main">
            <a href="admin_dashboard.php" class="<?php echo $activeKey === 'admin_dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
            <a href="pending_requests.php" class="<?php echo $activeKey === 'pending_requests.php' ? 'active' : ''; ?>">Pending Requests</a>
            <a href="manage_users.php" class="<?php echo $activeKey === 'manage_users.php' ? 'active' : ''; ?>">Manage Users</a>
            <a href="accounts_masterlist.php" class="<?php echo $activeKey === 'accounts_masterlist.php' ? 'active' : ''; ?>">Accounts Masterlist</a>
            <a href="admin_logs.php" class="<?php echo $activeKey === 'admin_logs.php' ? 'active' : ''; ?>">Admin Logs</a>
            <a href="/NexGen_Eval/CODE/PHP/settings.php" class="<?php echo $currentPage === 'settings.php' ? 'active' : ''; ?>">Settings</a>
        </div>

        <div class="admin-menu-bottom">
            <a href="/NexGen_Eval/CODE/PHP/dashboard.php">Back to Main Dashboard</a>
            <a href="#" class="logout-link" onclick="openLogoutModal(event)">Log Out</a>
        </div>
    </nav>
</aside>

<div class="logout-confirm-overlay" id="logoutConfirmOverlay">
    <div class="logout-confirm-box">
        <div class="logout-confirm-icon">⇦</div>
        <h3>Log out?</h3>
        <p>Are you sure you want to log out of your account?</p>

        <div class="logout-confirm-actions">
            <button type="button" class="logout-btn-cancel" onclick="closeLogoutModal()">Cancel</button>
            <form action="/NexGen_Eval/CODE/PHP/logout.php" method="POST" style="margin:0;">
                <button type="submit" class="logout-btn-confirm">Log Out</button>
            </form>
        </div>
    </div>
</div>

<style>
.admin-sidebar-custom {
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    height: 100vh;
    box-sizing: border-box;
    padding-bottom: 22px;
}

.admin-menu-custom {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
    margin-top: 18px;
}

.admin-menu-main {
    display: flex;
    flex-direction: column;
    justify-content: space-evenly;
    flex: 1;
    min-height: 0;
    gap: 14px;
}

.admin-menu-main a,
.admin-menu-bottom a {
    display: flex;
    align-items: center;
    min-height: 62px;
    box-sizing: border-box;
}

.admin-menu-bottom {
    margin-top: 18px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
</style>

<script>
function openLogoutModal(event) {
    if (event) event.preventDefault();
    const modal = document.getElementById('logoutConfirmOverlay');
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeLogoutModal() {
    const modal = document.getElementById('logoutConfirmOverlay');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

document.addEventListener('click', function(e) {
    const modal = document.getElementById('logoutConfirmOverlay');
    if (e.target === modal) {
        closeLogoutModal();
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLogoutModal();
    }
});
</script>