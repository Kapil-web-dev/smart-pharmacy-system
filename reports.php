<?php
require_once 'config.php';
redirectIfNotLoggedIn();

// Get report data
$today_sales = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc()['total'];
$month_sales = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE MONTH(sale_date) = MONTH(CURDATE())")->fetch_assoc()['total'];
$year_sales = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE YEAR(sale_date) = YEAR(CURDATE())")->fetch_assoc()['total'];

// Top selling medicines
$top_medicines = $conn->query("
    SELECT m.medicine_name, SUM(s.quantity) as total_qty, SUM(s.total_amount) as total_sales
    FROM sales s
    JOIN medicines m ON s.medicine_id = m.id
    GROUP BY m.id
    ORDER BY total_qty DESC
    LIMIT 5
");

// Monthly sales data for chart
$monthly_sales = $conn->query("
    SELECT 
        DATE_FORMAT(sale_date, '%Y-%m') as month,
        SUM(total_amount) as total
    FROM sales
    WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(sale_date, '%Y-%m')
    ORDER BY month ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Pharma Sphere</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <!-- Header -->
            <div class="dashboard-header">
                <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
                <p>Analyze your pharmacy performance</p>
            </div>

            <!-- Sales Summary -->
            <div class="stats-grid">
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-rupee-sign"></i>
                    <div class="stat-number">₹<?php echo number_format($today_sales ?? 0, 2); ?></div>
                    <div class="stat-label">Today's Sales</div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-calendar-alt"></i>
                    <div class="stat-number">₹<?php echo number_format($month_sales ?? 0, 2); ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <i class="fas fa-chart-line"></i>
                    <div class="stat-number">₹<?php echo number_format($year_sales ?? 0, 2); ?></div>
                    <div class="stat-label">This Year</div>
                </div>
            </div>

            <!-- Charts -->
            <div class="grid grid-2">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-line"></i> Sales Trend (Last 6 Months)</h2>
                    </div>
                    <div style="height: 300px;">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-pie"></i> Top Selling Medicines</h2>
                    </div>
                    <div style="height: 300px;">
                        <canvas id="medicineChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Detailed Reports -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-list"></i> Top Selling Medicines</h2>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Medicine Name</th>
                                <th>Quantity Sold</th>
                                <th>Total Sales (₹)</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; while($medicine = $top_medicines->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $rank++; ?></td>
                                <td><strong><?php echo htmlspecialchars($medicine['medicine_name']); ?></strong></td>
                                <td><?php echo $medicine['total_qty']; ?></td>
                                <td>₹<?php echo number_format($medicine['total_sales'], 2); ?></td>
                                <td>
                                    <?php if($medicine['total_qty'] > 100): ?>
                                        <span class="badge badge-success">Excellent</span>
                                    <?php elseif($medicine['total_qty'] > 50): ?>
                                        <span class="badge badge-warning">Good</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Average</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Expiry Report -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-exclamation-triangle"></i> Expiry Report</h2>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Medicine</th>
                                <th>Batch No</th>
                                <th>Expiry Date</th>
                                <th>Days Left</th>
                                <th>Quantity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $expiry_report = $conn->query("
                                SELECT *, DATEDIFF(expiry_date, CURDATE()) as days_left
                                FROM medicines
                                WHERE expiry_date >= CURDATE()
                                ORDER BY expiry_date ASC
                                LIMIT 10
                            ");
                            
                            while($item = $expiry_report->fetch_assoc()):
                                $status = 'Good';
                                $status_class = 'badge-success';
                                
                                if ($item['days_left'] < 0) {
                                    $status = 'Expired';
                                    $status_class = 'badge-danger';
                                } elseif ($item['days_left'] < 30) {
                                    $status = 'Urgent';
                                    $status_class = 'badge-danger';
                                } elseif ($item['days_left'] < 60) {
                                    $status = 'Warning';
                                    $status_class = 'badge-warning';
                                }
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                                <td><code><?php echo $item['batch_no']; ?></code></td>
                                <td><?php echo $item['expiry_date']; ?></td>
                                <td><?php echo max(0, $item['days_left']); ?> days</td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><span class="badge <?php echo $status_class; ?>"><?php echo $status; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Prepare data for charts
        const monthlyData = [
            <?php while($month = $monthly_sales->fetch_assoc()): ?>
            { month: '<?php echo $month['month']; ?>', sales: <?php echo $month['total'] ?? 0; ?> },
            <?php endwhile; ?>
        ];
        
        const topMedicines = [
            <?php 
            $top_medicines->data_seek(0);
            while($medicine = $top_medicines->fetch_assoc()): ?>
            { name: '<?php echo addslashes($medicine['medicine_name']); ?>', sales: <?php echo $medicine['total_sales'] ?? 0; ?> },
            <?php endwhile; ?>
        ];
        
        // Sales Chart
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'Monthly Sales (₹)',
                    data: monthlyData.map(item => item.sales),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value;
                            }
                        }
                    }
                }
            }
        });
        
        // Medicine Chart
        const medicineCtx = document.getElementById('medicineChart').getContext('2d');
        const medicineChart = new Chart(medicineCtx, {
            type: 'doughnut',
            data: {
                labels: topMedicines.map(item => item.name),
                datasets: [{
                    data: topMedicines.map(item => item.sales),
                    backgroundColor: [
                        '#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
        
        // Auto-refresh charts every minute
        setInterval(() => {
            fetch('reports.php')
                .then(response => response.text())
                .then(html => {
                    // Parse and update charts (simplified)
                    console.log('Refreshing report data...');
                });
        }, 60000);
    </script>
</body>
</html>