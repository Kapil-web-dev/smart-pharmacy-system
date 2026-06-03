<?php
require_once 'config.php';

// Log activity
if (isset($_SESSION['user_id'])) {
    $log_sql = "INSERT INTO activity_logs (user_id, activity) VALUES (?, 'User logged out')";
    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("i", $_SESSION['user_id']);
    $log_stmt->execute();
    $log_stmt->close();
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php');
exit();
?>