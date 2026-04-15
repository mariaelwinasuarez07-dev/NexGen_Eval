<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'system_admin') {
    header("Location: /NexGen_Eval/CODE/PHP/dashboard.php");
    exit();
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

$profileImage = !empty($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'uploads/default.png';
$fullName     = $_SESSION['full_name'] ?? 'System Administrator';

$status = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$allowedStatuses = ['all', 'pending', 'approved', 'rejected', 'resubmit'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$where = " WHERE 1=1 ";
$params = [];
$types = "";

if ($status !== 'all') {
    $where .= " AND rr.request_status = ? ";
    $params[] = $status;
    $types .= "s";
}

if ($search !== '') {
    $where .= " AND (
        rr.full_name LIKE ?
        OR rr.username LIKE ?
        OR rr.employee_no LIKE ?
        OR rr.email LIKE ?
        OR rr.requested_role LIKE ?
        OR rr.customer_type LIKE ?
        OR u.role LIKE ?
    ) ";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sssssss";
}

$sql = "
    SELECT
        rr.*,
        u.id AS user_id_ref,
        u.role AS user_role,
        u.account_status,
        CASE
            WHEN rr.requested_role IS NOT NULL AND TRIM(rr.requested_role) <> '' THEN rr.requested_role
            WHEN u.role IS NOT NULL AND TRIM(u.role) <> '' THEN u.role
            WHEN rr.customer_type IS NOT NULL AND TRIM(rr.customer_type) <> '' THEN 'customer'
            ELSE ''
        END AS display_role
    FROM registration_requests rr
    LEFT JOIN users u
        ON (
            (u.username = rr.username AND rr.username IS NOT NULL AND rr.username <> '')
            OR
            (u.email = rr.email AND rr.email IS NOT NULL AND rr.email <> '')
        )
    {$where}
    ORDER BY rr.created_at DESC
";

$stmt = $conn->prepare($sql);

$requests = [];
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }

    $stmt->close();
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function renderManageUsersTable(array $requests): void
{
    ?>
    <div class="table-wrap manage-users-table-wrap" id="manageUsersTableWrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Employee No</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Requested Role</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="9">No matching registration requests found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $row): ?>
                        <?php
                            $employeeNo = trim((string)($row['employee_no'] ?? ''));
                            $displayRole = trim((string)($row['display_role'] ?? ''));
                            $requestStatus = trim((string)($row['request_status'] ?? 'pending'));
                            $createdAt = !empty($row['created_at']) ? date('M d, Y h:i A', strtotime($row['created_at'])) : '-';

                            if ($displayRole === '') {
                                $displayRole = '-';
                            } else {
                                $displayRole = ucwords(str_replace('_', ' ', $displayRole));
                            }
                        ?>
                        <tr>
                            <td><?php echo (int)($row['id'] ?? 0); ?></td>
                            <td><?php echo $employeeNo !== '' ? e($employeeNo) : '-'; ?></td>
                            <td><?php echo e($row['full_name'] ?? '-'); ?></td>
                            <td><?php echo e($row['username'] ?? '-'); ?></td>
                            <td><?php echo e($row['email'] ?? '-'); ?></td>
                            <td><?php echo e($displayRole); ?></td>
                            <td>
                                <span class="badge badge-<?php echo e($requestStatus); ?>">
                                    <?php echo e(ucfirst($requestStatus)); ?>
                                </span>
                            </td>
                            <td><?php echo e($createdAt); ?></td>
                            <td>
                                <a class="btn btn-silver" href="view_request.php?id=<?php echo (int)($row['id'] ?? 0); ?>&from=manage_users">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

if (
    !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) {
    renderManageUsersTable($requests);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - NextGen</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/admin_module.css">
</head>
<body>
<div class="admin-shell">
    <?php include 'admin_sidebar.php'; ?>

    <main class="admin-content">
        <div class="topbar">
            <div class="page-title">
                <h1>Manage Users</h1>
                <p>Review approved, pending, rejected, and customer account records</p>
            </div>

            <div class="user-pill">
                <img src="/NexGen_Eval/CODE/PHP/<?php echo e($profileImage); ?>" alt="Profile">
                <span><?php echo e($fullName); ?></span>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="notice <?php echo e($flash['type']); ?>">
                <?php echo e($flash['message']); ?>
            </div>
        <?php endif; ?>

        <section class="panel">
            <div class="panel-header">
                <h2>All Requests</h2>
            </div>

            <div class="panel-body">
                <form method="GET" class="filters" id="manageUsersFilterForm" onsubmit="return false;">
                    <input
                        class="input flex-1"
                        type="text"
                        name="search"
                        id="manageUsersSearchInput"
                        placeholder="Search by name, username, employee no, email, or role..."
                        value="<?php echo e($search); ?>"
                        autocomplete="off"
                    >

                    <select class="select w-240" name="status" id="manageUsersStatusFilter">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="resubmit" <?php echo $status === 'resubmit' ? 'selected' : ''; ?>>Resubmit</option>
                    </select>

                    <a class="btn btn-silver" href="manage_users.php">Reset</a>
                </form>

                <div id="manageUsersContainer">
                    <?php renderManageUsersTable($requests); ?>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="/NexGen_Eval/CODE/JS/admin_module.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('manageUsersFilterForm');
    const searchInput = document.getElementById('manageUsersSearchInput');
    const statusFilter = document.getElementById('manageUsersStatusFilter');
    const container = document.getElementById('manageUsersContainer');

    let controller = null;

    function updateManageUsers() {
        const params = new URLSearchParams(new FormData(form));

        if (controller) {
            controller.abort();
        }

        controller = new AbortController();

        const currentWrap = document.getElementById('manageUsersTableWrap');
        if (currentWrap) currentWrap.classList.add('loading');

        fetch('manage_users.php?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: controller.signal
        })
        .then(function(response) {
            return response.text();
        })
        .then(function(html) {
            container.innerHTML = html;
            const qs = params.toString();
            window.history.replaceState({}, '', 'manage_users.php' + (qs ? '?' + qs : ''));
        })
        .catch(function(error) {
            if (error.name !== 'AbortError') {
                console.error('Manage users live filter error:', error);
            }
        })
        .finally(function() {
            const newWrap = document.getElementById('manageUsersTableWrap');
            if (newWrap) newWrap.classList.remove('loading');
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                updateManageUsers();
            }
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', updateManageUsers);
    }
});
</script>
</body>
</html>