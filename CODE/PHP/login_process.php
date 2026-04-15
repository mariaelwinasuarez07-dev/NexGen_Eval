<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $_SESSION['error'] = "Invalid request.";
    $_SESSION['form_type'] = 'login';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    $_SESSION['error'] = "Please enter your username and password.";
    $_SESSION['form_type'] = 'login';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

$sql = "SELECT id, username, full_name, password, profile_image, role, account_status,
               customer_type, verification_status, discount_rate, phone, address
        FROM users
        WHERE username = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['error'] = "Database error: " . $conn->error;
    $_SESSION['form_type'] = 'login';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['error'] = "Invalid username or password.";
    $_SESSION['form_type'] = 'login';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

if (!password_verify($password, $user['password'])) {
    $_SESSION['error'] = "Invalid username or password.";
    $_SESSION['form_type'] = 'login';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

if ($user['account_status'] !== 'active') {
    $_SESSION['error'] = "Your account is still pending admin approval.";
    $_SESSION['form_type'] = 'login';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

/* IMPORTANT FIX: normalize role before checking */
$role = strtolower(trim((string)($user['role'] ?? '')));

$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['profile_image'] = !empty($user['profile_image']) ? $user['profile_image'] : 'uploads/default.png';
$_SESSION['role'] = $role;
$_SESSION['account_status'] = $user['account_status'];
$_SESSION['customer_type'] = $user['customer_type'] ?? null;
$_SESSION['verification_status'] = $user['verification_status'] ?? 'not_required';
$_SESSION['discount_rate'] = (float)($user['discount_rate'] ?? 0);
$_SESSION['phone'] = $user['phone'] ?? '';
$_SESSION['address'] = $user['address'] ?? '';

if ($role === 'system_admin') {
    header("Location: /NexGen_Eval/CODE/PHP/admin_dashboard.php");
    exit();
}

if ($role === 'owner' || $role === 'employee') {
    header("Location: /NexGen_Eval/CODE/PHP/dashboard.php");
    exit();
}

if ($role === 'customer') {
    header("Location: /NexGen_Eval/CODE/PHP/customer_dashboard.php");
    exit();
}

$_SESSION = [];
session_destroy();
session_start();

$_SESSION['error'] = "Invalid user role. Current role in database: " . ($user['role'] ?? '[empty]');
$_SESSION['form_type'] = 'login';
header("Location: /NexGen_Eval/CODE/PHP/index.php");
exit();
?>