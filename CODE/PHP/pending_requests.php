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

if (!function_exists('e')) {
    function e($str) {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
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
        OR rr.verification_status LIKE ?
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
    $params[] = $like;
    $types .= "ssssssss";
}

$sql = "
    SELECT
        rr.*,
        u.role AS user_role,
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

function renderPendingRequestsTable(array $requests): void
{
    ?>
    <div class="table-wrap pending-requests-table-wrap" id="pendingRequestsTableWrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Employee No</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Requested Role</th>
                    <th>Customer Type</th>
                    <th>Verification</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($requests)): ?>
                <tr>
                    <td colspan="11">No matching registration requests found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($requests as $row): ?>
                    <?php
                        $employeeNo = trim((string)($row['employee_no'] ?? ''));
                        $displayRole = trim((string)($row['display_role'] ?? ''));
                        $customerType = trim((string)($row['customer_type'] ?? ''));
                        $requestStatus = trim((string)($row['request_status'] ?? 'pending'));
                        $verification = trim((string)($row['verification_status'] ?? ''));
                        $createdAt = !empty($row['created_at']) ? date('M d, Y h:i A', strtotime($row['created_at'])) : '-';

                        if ($displayRole === '') {
                            $displayRole = '-';
                        } else {
                            $displayRole = ucwords(str_replace('_', ' ', $displayRole));
                        }

                        if ($customerType === '') {
                            $customerTypeDisplay = '-';
                            $customerBadgeClass = '';
                        } else {
                            $customerTypeLower = strtolower($customerType);
                            $customerTypeDisplay = ucwords(str_replace('_', ' ', $customerTypeLower));
                            $customerBadgeClass = $customerTypeLower;
                        }

                        if ($verification === '') {
                            $verification = 'not_required';
                        }

                        $verificationKey = strtolower(str_replace(' ', '_', $verification));
                        $verificationLabel = ucwords(str_replace('_', ' ', $verificationKey));

                        if (!in_array($verificationKey, ['not_required', 'pending', 'approved', 'rejected'], true)) {
                            $verificationKey = 'not_required';
                            $verificationLabel = 'Not Required';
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
                            <?php if ($customerTypeDisplay === '-'): ?>
                                -
                            <?php else: ?>
                                <span class="customer-badge <?php echo e($customerBadgeClass); ?>">
                                    <?php echo e($customerTypeDisplay); ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="verify-badge <?php echo e($verificationKey); ?>">
                                <?php echo e($verificationLabel); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo e($requestStatus); ?>">
                                <?php echo e(ucfirst($requestStatus)); ?>
                            </span>
                        </td>
                        <td><?php echo e($createdAt); ?></td>
                        <td>
                            <a class="btn btn-silver" href="view_request.php?id=<?php echo (int)($row['id'] ?? 0); ?>&from=pending_requests">View</a>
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
    renderPendingRequestsTable($requests);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Requests - NexGen Eval</title>
    <link rel="stylesheet" href="/NexGen_Eval/CODE/STYLE/admin_module.css">
</head>
<body>
<div class="admin-shell">
    <?php include 'admin_sidebar.php'; ?>

    <main class="admin-content">
        <div class="topbar">
            <div class="page-title">
                <h1>Registration Requests</h1>
                <p>Review employee, owner, and customer account requests</p>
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
                <form method="GET" class="filters" id="requestFilterForm" onsubmit="return false;">
                    <input
                        class="input flex-1"
                        type="text"
                        name="search"
                        id="requestSearchInput"
                        placeholder="Search by name, username, employee no, email, role, or customer type..."
                        value="<?php echo e($search); ?>"
                        autocomplete="off"
                    >

                    <select class="select w-240" name="status" id="requestStatusFilter">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="resubmit" <?php echo $status === 'resubmit' ? 'selected' : ''; ?>>Resubmit</option>
                    </select>

                    <a class="btn btn-silver" href="pending_requests.php">Reset</a>
                </form>

                <div id="pendingRequestsContainer">
                    <?php renderPendingRequestsTable($requests); ?>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="/NexGen_Eval/CODE/JS/admin_module.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('requestFilterForm');
    const searchInput = document.getElementById('requestSearchInput');
    const statusFilter = document.getElementById('requestStatusFilter');
    const container = document.getElementById('pendingRequestsContainer');

    let controller = null;

    function updatePendingRequests() {
        const params = new URLSearchParams(new FormData(form));

        if (controller) {
            controller.abort();
        }

        controller = new AbortController();

        const currentWrap = document.getElementById('pendingRequestsTableWrap');
        if (currentWrap) currentWrap.classList.add('loading');

        fetch('pending_requests.php?' + params.toString(), {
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
            window.history.replaceState({}, '', 'pending_requests.php' + (qs ? '?' + qs : ''));
        })
        .catch(function(error) {
            if (error.name !== 'AbortError') {
                console.error('Pending requests live filter error:', error);
            }
        })
        .finally(function() {
            const newWrap = document.getElementById('pendingRequestsTableWrap');
            if (newWrap) newWrap.classList.remove('loading');
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                updatePendingRequests();
            }
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', updatePendingRequests);
    }
});
</script>
</body>
</html>