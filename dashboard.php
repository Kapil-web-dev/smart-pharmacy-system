<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$stats = getDashboardStats($conn);
$alerts = checkStockAlerts($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Smart Pharmacy Management Systeam</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <!-- Welcome Message -->
            <div class="dashboard-header">
                <div class="welcome-message">
                    <h1><i class="fas fa-home"></i> Welcome, Smart Pharmacy Management Systeam</h1>
                    <p>Here's what's happening with your pharmacy today.</p>
                    <p><small><i class="fas fa-calendar"></i> <?php echo date('l, F j, Y'); ?></small></p>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-capsules"></i>
                    <div class="stat-number"><?php echo $stats['total_medicines']; ?></div>
                    <div class="stat-label">Total Medicines</div>
                </div>
                
                <div class="stat-card warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="stat-number"><?php echo $stats['low_stock']; ?></div>
                    <div class="stat-label">Low Stock Items</div>
                </div>
                
                <div class="stat-card danger">
                    <i class="fas fa-calendar-times"></i>
                    <div class="stat-number"><?php echo $stats['expired']; ?></div>
                    <div class="stat-label">Expired Medicines</div>
                </div>
                
                <div class="stat-card success">
                    <i class="fas fa-rupee-sign"></i>
                    <div class="stat-number">₹<?php echo number_format($stats['today_revenue'], 2); ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>
            </div>

            <!-- Alerts Section -->
            <div class="grid grid-3">
                <!-- Low Stock Alerts -->
                <?php if ($alerts['low_stock']->num_rows > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-exclamation-triangle text-warning"></i> Low Stock Alert</h2>
                    </div>
                    <div style="max-height: 200px; overflow-y: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($item = $alerts['low_stock']->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>
                                        <span class="badge badge-warning">Critical</span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Expiring Soon Alerts -->
                <?php if ($alerts['expiring']->num_rows > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-clock text-danger"></i> Expiring Soon</h2>
                    </div>
                    <div style="max-height: 200px; overflow-y: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Medicine</th>
                                    <th>Expiry Date</th>
                                    <th>Days Left</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($item = $alerts['expiring']->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($item['expiry_date'])); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $item['days_left'] < 7 ? 'danger' : 'warning'; ?>">
                                            <?php echo $item['days_left']; ?> days
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Today's Sales -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-line text-success"></i> Today's Sales</h2>
                    </div>
                    <div class="text-center" style="padding: 40px 20px;">
                        <div style="font-size: 3rem; color: #28a745;">
                            <i class="fas fa-rupee-sign"></i> <?php echo number_format($stats['today_revenue'], 2); ?>
                        </div>
                        <p style="margin-top: 10px;"><?php echo $stats['today_sales']; ?> bills today</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                </div>
                <div class="quick-actions">
                    <a href="products.php?action=add" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <h3>Add Medicine</h3>
                        <p>Add new medicine to inventory</p>
                    </a>
                    
                    <a href="billing.php" class="action-card">
                        <i class="fas fa-cash-register"></i>
                        <h3>Create Bill</h3>
                        <p>Generate new customer bill</p>
                    </a>
                    
                    <a href="reports.php" class="action-card">
                        <i class="fas fa-chart-pie"></i>
                        <h3>View Reports</h3>
                        <p>Sales & inventory reports</p>
                    </a>
                    
                    <a href="products.php" class="action-card">
                        <i class="fas fa-search"></i>
                        <h3>View Inventory</h3>
                        <p>Check medicine stock</p>
                    </a>
                </div>
            </div>

            <!-- Recent Sales -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-history"></i> Recent Sales</h2>
                    <a href="reports.php" class="btn btn-primary">View All</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Bill No</th>
                                <th>Customer</th>
                                <th>Medicine</th>
                                <th>Qty</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sales_sql = "
                                SELECT s.*, m.medicine_name, c.customer_name 
                                FROM sales s
                                JOIN medicines m ON s.medicine_id = m.id
                                JOIN customers c ON s.customer_id = c.id
                                ORDER BY s.sale_date DESC
                                LIMIT 10
                            ";
                            $sales_result = $conn->query($sales_sql);
                            
                            if ($sales_result->num_rows > 0):
                                while($sale = $sales_result->fetch_assoc()):
                            ?>
                            <tr>
                                <td><code><?php echo $sale['bill_no']; ?></code></td>
                                <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($sale['medicine_name']); ?></td>
                                <td><?php echo $sale['quantity']; ?></td>
                                <td>₹<?php echo number_format($sale['total_amount'], 2); ?></td>
                                <td><?php echo date('d M H:i', strtotime($sale['sale_date'])); ?></td>
                            </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="6" class="text-center">No sales found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Auto-refresh dashboard every 60 seconds
        setInterval(() => {
            location.reload();
        }, 60000);
    </script>
</body>
</html>