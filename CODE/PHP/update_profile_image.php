<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

function redirectByRole($fallback = '/NexGen_Eval/CODE/PHP/dashboard.php') {
    $allowedRedirects = [
        '/NexGen_Eval/CODE/PHP/customer_dashboard.php',
        '/NexGen_Eval/CODE/PHP/dashboard.php',
        '/NexGen_Eval/CODE/PHP/admin_dashboard.php',
        '/NexGen_Eval/CODE/PHP/settings.php'
    ];

    $requestedRedirect = trim($_POST['redirect_to'] ?? '');

    if (in_array($requestedRedirect, $allowedRedirects, true)) {
        return $requestedRedirect;
    }

    $role = $_SESSION['role'] ?? '';

    if ($role === 'customer') {
        return '/NexGen_Eval/CODE/PHP/customer_dashboard.php';
    }

    if ($role === 'system_admin') {
        return '/NexGen_Eval/CODE/PHP/admin_dashboard.php';
    }

    return $fallback;
}

$redirectPath = redirectByRole();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $_SESSION['error'] = "Invalid request.";
    header("Location: " . $redirectPath);
    exit();
}

if (!isset($_FILES['new_profile_image']) || $_FILES['new_profile_image']['error'] !== 0) {
    $_SESSION['error'] = "Please select an image first.";
    header("Location: " . $redirectPath);
    exit();
}

$file_name = $_FILES['new_profile_image']['name'];
$file_tmp  = $_FILES['new_profile_image']['tmp_name'];
$file_size = $_FILES['new_profile_image']['size'];
$file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($file_ext, $allowed, true)) {
    $_SESSION['error'] = "Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.";
    header("Location: " . $redirectPath);
    exit();
}

$file_info = getimagesize($file_tmp);
if ($file_info === false) {
    $_SESSION['error'] = "Uploaded file is not a valid image.";
    header("Location: " . $redirectPath);
    exit();
}

if ($file_size > 5 * 1024 * 1024) {
    $_SESSION['error'] = "Profile image must not exceed 5MB.";
    header("Location: " . $redirectPath);
    exit();
}

$target_dir = __DIR__ . "/uploads/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$new_file_name = uniqid("profile_", true) . "." . $file_ext;
$target_file   = $target_dir . $new_file_name;
$db_file_path  = "uploads/" . $new_file_name;

if (!move_uploaded_file($file_tmp, $target_file)) {
    $_SESSION['error'] = "Failed to upload image.";
    header("Location: " . $redirectPath);
    exit();
}

$user_id = (int) $_SESSION['user_id'];

/* Optional: delete old custom profile image */
$oldImageStmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ? LIMIT 1");
if ($oldImageStmt) {
    $oldImageStmt->bind_param("i", $user_id);
    $oldImageStmt->execute();
    $oldResult = $oldImageStmt->get_result();
    $oldUser = $oldResult ? $oldResult->fetch_assoc() : null;
    $oldImageStmt->close();

    if ($oldUser && !empty($oldUser['profile_image']) && strpos($oldUser['profile_image'], 'uploads/') === 0) {
        $oldPath = __DIR__ . '/' . ltrim($oldUser['profile_image'], '/');
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }
}

$sql = "UPDATE users SET profile_image = ? WHERE id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    $_SESSION['error'] = "Prepare failed: " . $conn->error;
    header("Location: " . $redirectPath);
    exit();
}

$stmt->bind_param("si", $db_file_path, $user_id);

if ($stmt->execute()) {
    $_SESSION['profile_image'] = $db_file_path;
    $_SESSION['success'] = "Profile picture updated successfully.";
} else {
    $_SESSION['error'] = "Failed to update profile picture.";
}

$stmt->close();

header("Location: " . $redirectPath);
exit();
?>