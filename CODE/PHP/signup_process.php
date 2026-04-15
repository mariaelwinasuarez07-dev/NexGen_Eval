<?php
session_start();
include 'config.php';

function redirectSignupError($message) {
    $_SESSION['error'] = $message;
    $_SESSION['form_type'] = 'signup';
    header("Location: /NexGen_Eval/CODE/PHP/index.php");
    exit();
}

function generateRequestCode(mysqli $conn): string {
    $prefix = "REQ-" . date("Ymd") . "-";

    $sql = "SELECT request_code
            FROM registration_requests
            WHERE request_code LIKE ?
            ORDER BY id DESC
            LIMIT 1";

    $like = $prefix . "%";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $result = $stmt->get_result();

    $nextNumber = 1;

    if ($row = $result->fetch_assoc()) {
        $lastCode = $row['request_code'];
        $lastSeq = (int) substr($lastCode, -4);
        $nextNumber = $lastSeq + 1;
    }

    $stmt->close();

    return $prefix . str_pad((string)$nextNumber, 4, "0", STR_PAD_LEFT);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirectSignupError("Invalid request.");
}

$employee_no      = trim($_POST['employee_no'] ?? '');
$signup_username  = trim($_POST['signup_username'] ?? '');
$full_name        = trim($_POST['fullname'] ?? '');
$email            = trim($_POST['email'] ?? '');
$phone            = trim($_POST['phone'] ?? '');
$address          = trim($_POST['address'] ?? '');
$requested_role   = trim($_POST['requested_role'] ?? '');
$customer_type    = trim($_POST['customer_type'] ?? '');
$signup_password  = trim($_POST['signup_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');
$request_code     = generateRequestCode($conn);

if (
    $signup_username === '' || $full_name === '' ||
    $email === '' || $phone === '' || $address === '' ||
    $requested_role === '' || $signup_password === '' || $confirm_password === ''
) {
    redirectSignupError("Please fill in all required fields.");
}

if (!in_array($requested_role, ['owner', 'employee', 'customer'], true)) {
    redirectSignupError("Invalid requested role.");
}

if (($requested_role === 'owner' || $requested_role === 'employee') && $employee_no === '') {
    redirectSignupError("Employee number is required for owner and employee.");
}

if ($requested_role === 'customer') {
    if (!in_array($customer_type, ['regular', 'senior', 'pwd'], true)) {
        redirectSignupError("Please select a valid customer type.");
    }
} else {
    $customer_type = null;
}

if ($signup_password !== $confirm_password) {
    redirectSignupError("Passwords do not match.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectSignupError("Invalid email address.");
}

/* CHECK USERS TABLE */
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $signup_username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    redirectSignupError("This username is already used in the users table.");
}
$stmt->close();

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    redirectSignupError("This email is already used in the users table.");
}
$stmt->close();

if ($requested_role !== 'customer') {
    $stmt = $conn->prepare("SELECT id FROM users WHERE employee_no = ? LIMIT 1");
    $stmt->bind_param("s", $employee_no);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        redirectSignupError("This employee number is already used in the users table.");
    }
    $stmt->close();
}

/* CHECK REGISTRATION REQUESTS TABLE */
$stmt = $conn->prepare("SELECT id FROM registration_requests WHERE username = ? AND request_status IN ('pending','resubmit','approved') LIMIT 1");
$stmt->bind_param("s", $signup_username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    redirectSignupError("This username already has an existing registration request.");
}
$stmt->close();

$stmt = $conn->prepare("SELECT id FROM registration_requests WHERE email = ? AND request_status IN ('pending','resubmit','approved') LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close();
    redirectSignupError("This email already has an existing registration request.");
}
$stmt->close();

if ($requested_role !== 'customer') {
    $stmt = $conn->prepare("SELECT id FROM registration_requests WHERE employee_no = ? AND request_status IN ('pending','resubmit','approved') LIMIT 1");
    $stmt->bind_param("s", $employee_no);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        redirectSignupError("This employee number already has an existing registration request.");
    }
    $stmt->close();
}

$valid_id_path = '';

$needsValidId = (
    in_array($requested_role, ['owner', 'employee'], true) ||
    ($requested_role === 'customer' && in_array($customer_type, ['senior', 'pwd'], true))
);

if ($needsValidId) {
    if (!isset($_FILES['valid_id']) || $_FILES['valid_id']['error'] !== 0) {
        redirectSignupError("Please upload your valid ID.");
    }

    $target_dir = __DIR__ . "/uploads/valid_ids/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = $_FILES['valid_id']['name'];
    $file_tmp  = $_FILES['valid_id']['tmp_name'];
    $file_size = $_FILES['valid_id']['size'];
    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

    if (!in_array($file_ext, $allowed, true)) {
        redirectSignupError("Only JPG, JPEG, PNG, GIF, WEBP, and PDF files are allowed.");
    }

    if ($file_size > 5 * 1024 * 1024) {
        redirectSignupError("Valid ID must not exceed 5MB.");
    }

    if ($file_ext !== 'pdf') {
        $file_info = getimagesize($file_tmp);
        if ($file_info === false) {
            redirectSignupError("Uploaded file is not a valid image.");
        }
    }

    $new_file_name = uniqid("valid_id_", true) . "." . $file_ext;
    $target_file = $target_dir . $new_file_name;
    $valid_id_path = "uploads/valid_ids/" . $new_file_name;

    if (!move_uploaded_file($file_tmp, $target_file)) {
        redirectSignupError("Failed to upload valid ID.");
    }
}

$hashed_password = password_hash($signup_password, PASSWORD_DEFAULT);

$verification_status = 'pending';
if ($requested_role === 'customer' && $customer_type === 'regular') {
    $verification_status = 'not_required';
}

$insertSql = "INSERT INTO registration_requests (
                request_code,
                employee_no,
                full_name,
                email,
                phone,
                address,
                username,
                password_hash,
                valid_id_path,
                requested_role,
                customer_type,
                verification_status,
                request_status
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

$insertStmt = $conn->prepare($insertSql);

if (!$insertStmt) {
    redirectSignupError("Database error while preparing signup request.");
}

$insertStmt->bind_param(
    "ssssssssssss",
    $request_code,
    $employee_no,
    $full_name,
    $email,
    $phone,
    $address,
    $signup_username,
    $hashed_password,
    $valid_id_path,
    $requested_role,
    $customer_type,
    $verification_status
);

if ($insertStmt->execute()) {
    if ($requested_role === 'customer' && $customer_type === 'regular') {
        $_SESSION['success'] = "Your customer account request was submitted successfully. Please wait for admin approval.";
    } elseif ($requested_role === 'customer') {
        $_SESSION['success'] = "Your {$customer_type} customer request was submitted successfully. Your ID will be reviewed by admin before discount activation.";
    } else {
        $_SESSION['success'] = "Your account request has been submitted successfully. Request code: {$request_code}. Please wait for admin approval before logging in.";
    }
} else {
    redirectSignupError("Failed to submit registration request: " . $insertStmt->error);
}

$insertStmt->close();
header("Location: /NexGen_Eval/CODE/PHP/index.php");
exit();
?>