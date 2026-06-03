<?php
session_start();

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pharma_sphere';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Utility functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    redirectIfNotLoggedIn();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit();
    }
}

function getDashboardStats($conn) {
    $stats = [];
    
    // Total medicines
    $result = $conn->query("SELECT COUNT(*) as total FROM medicines");
    $stats['total_medicines'] = $result->fetch_assoc()['total'];
    
    // Low stock medicines
    $result = $conn->query("SELECT COUNT(*) as total FROM medicines WHERE quantity < 20");
    $stats['low_stock'] = $result->fetch_assoc()['total'];
    
    // Expired medicines
    $result = $conn->query("SELECT COUNT(*) as total FROM medicines WHERE expiry_date < CURDATE()");
    $stats['expired'] = $result->fetch_assoc()['total'];
    
    // Expiring soon (within 30 days)
    $result = $conn->query("SELECT COUNT(*) as total FROM medicines WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    $stats['expiring_soon'] = $result->fetch_assoc()['total'];
    
    // Total customers
    $result = $conn->query("SELECT COUNT(*) as total FROM customers");
    $stats['total_customers'] = $result->fetch_assoc()['total'];
    
    // Total suppliers
    $result = $conn->query("SELECT COUNT(*) as total FROM suppliers");
    $stats['total_suppliers'] = $result->fetch_assoc()['total'];
    
    // Today's sales count
    $result = $conn->query("SELECT COUNT(*) as total FROM sales WHERE DATE(sale_date) = CURDATE()");
    $stats['today_sales'] = $result->fetch_assoc()['total'];
    
    // Today's sales amount
    $result = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = CURDATE()");
    $stats['today_revenue'] = $result->fetch_assoc()['total'] ?: 0;
    
    // Total sales amount
    $result = $conn->query("SELECT SUM(total_amount) as total FROM sales");
    $stats['total_revenue'] = $result->fetch_assoc()['total'] ?: 0;
    
    return $stats;
}

function sanitizeInput($conn, $input) {
    return $conn->real_escape_string(htmlspecialchars(trim($input)));
}

function generateBillNo($conn) {
    $year = date('Y');
    $month = date('m');
    
    $sql = "SELECT MAX(CAST(SUBSTRING(bill_no, 9) AS UNSIGNED)) as last_num 
            FROM sales 
            WHERE bill_no LIKE 'BILL{$year}{$month}%'";
    
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    
    $next_num = ($row['last_num'] ? $row['last_num'] + 1 : 1);
    
    return sprintf("BILL%s%s%04d", $year, $month, $next_num);
}

// Check for stock alerts
function checkStockAlerts($conn) {
    // Check for low stock
    $low_stock = $conn->query("
        SELECT medicine_name, quantity 
        FROM medicines 
        WHERE quantity < 20 
        ORDER BY quantity ASC 
        LIMIT 5
    ");
    
    // Check for expiring medicines
    $expiring = $conn->query("
        SELECT medicine_name, expiry_date, DATEDIFF(expiry_date, CURDATE()) as days_left
        FROM medicines 
        WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ORDER BY expiry_date ASC 
        LIMIT 5
    ");
    
    // Check for expired medicines
    $expired = $conn->query("
        SELECT medicine_name, expiry_date 
        FROM medicines 
        WHERE expiry_date < CURDATE()
        ORDER BY expiry_date ASC 
        LIMIT 5
    ");
    
    return [
        'low_stock' => $low_stock,
        'expiring' => $expiring,
        'expired' => $expired
    ];
}
?>