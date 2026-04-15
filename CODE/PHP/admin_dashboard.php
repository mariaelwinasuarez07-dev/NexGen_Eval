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

header("Location: /NexGen_Eval/CODE/PHP/pending_requests.php");
exit();
?>