<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'system_admin') {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: pending_requests.php");
    exit();
}

$requestId = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
$remarks = trim($_POST['remarks'] ?? '');
$adminId = (int)$_SESSION['user_id'];
$from    = $_POST['from'] ?? 'pending_requests';

if (!in_array($from, ['pending_requests', 'manage_users'], true)) {
    $from = 'pending_requests';
}

$redirectPage = $from === 'manage_users' ? 'manage_users.php' : 'pending_requests.php';

if ($requestId <= 0 || $remarks === '') {
    $_SESSION['flash'] = ['type' => 'notice-error', 'message' => 'Request ID and correction instructions are required.'];
    header("Location: " . $redirectPage);
    exit();
}

$reviewedAt = date('Y-m-d H:i:s');

$stmt = $conn->prepare("
    UPDATE registration_requests
    SET request_status = 'resubmit',
        verification_status = 'pending',
        admin_remarks = ?,
        reviewed_by = ?,
        reviewed_at = ?
    WHERE id = ?
");
$stmt->bind_param("sisi", $remarks, $adminId, $reviewedAt, $requestId);

if ($stmt->execute()) {
    $stmt->close();

    $action = 'resubmit_request';
    $targetType = 'registration_request';
    $description = "Marked request #{$requestId} for resubmission";
    $log = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_type, target_id, description) VALUES (?, ?, ?, ?, ?)");
    $log->bind_param("issis", $adminId, $action, $targetType, $requestId, $description);
    $log->execute();
    $log->close();

    $_SESSION['flash'] = ['type' => 'notice-success', 'message' => 'Request marked for resubmission successfully.'];
} else {
    $_SESSION['flash'] = ['type' => 'notice-error', 'message' => 'Failed to update the request.'];
    $stmt->close();
}

header("Location: " . $redirectPage);
exit();
?>