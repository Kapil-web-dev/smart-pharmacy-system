<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$message = '';
$error = '';

// Handle billing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_bill'])) {
    $customer_id = (int)$_POST['customer_id'];
    $medicine_id = (int)$_POST['medicine_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Get medicine details
    $medicine_sql = "SELECT * FROM medicines WHERE id = ?";
    $medicine_stmt = $conn->prepare($medicine_sql);
    $medicine_stmt->bind_param("i", $medicine_id);
    $medicine_stmt->execute();
    $medicine_result = $medicine_stmt->get_result();
    
    if ($medicine_result->num_rows > 0) {
        $medicine = $medicine_result->fetch_assoc();
        
        // Check stock availability
        if ($medicine['quantity'] >= $quantity) {
            $total_amount = $medicine['price'] * $quantity;
            $bill_no = generateBillNo($conn);
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Create sale record
                $sale_sql = "INSERT INTO sales (bill_no, customer_id, medicine_id, quantity, total_amount) VALUES (?, ?, ?, ?, ?)";
                $sale_stmt = $conn->prepare($sale_sql);
                $sale_stmt->bind_param("siiid", $bill_no, $customer_id, $medicine_id, $quantity, $total_amount);
                $sale_stmt->execute();
                $sale_id = $conn->insert_id;
                
                // Update medicine stock
                $update_sql = "UPDATE medicines SET quantity = quantity - ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $quantity, $medicine_id);
                $update_stmt->execute();
                
                // Log activity
                $log_sql = "INSERT INTO activity_logs (user_id, activity) VALUES (?, 'Created bill: $bill_no')";
                $log_stmt = $conn->prepare($log_sql);
                $log_stmt->bind_param("i", $_SESSION['user_id']);
                $log_stmt->execute();
                
                // Commit transaction
                $conn->commit();
                
                $message = "Bill created successfully! Bill No: <strong>$bill_no</strong>";
                
                // Store bill data for receipt
                $_SESSION['last_bill'] = [
                    'bill_no' => $bill_no,
                    'customer_id' => $customer_id,
                    'medicine_id' => $medicine_id,
                    'quantity' => $quantity,
                    'total_amount' => $total_amount,
                    'sale_id' => $sale_id
                ];
                
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $error = "Error creating bill: " . $e->getMessage();
            }
            
            $sale_stmt->close();
            $update_stmt->close();
            $log_stmt->close();
        } else {
            $error = "Insufficient stock! Available: " . $medicine['quantity'];
        }
    } else {
        $error = "Medicine not found!";
    }
    $medicine_stmt->close();
}

// Get customers and medicines for dropdowns
$customers = $conn->query("SELECT id, customer_name, phone FROM customers ORDER BY customer_name");
$medicines = $conn->query("SELECT id, medicine_name, price, quantity FROM medicines WHERE quantity > 0 ORDER BY medicine_name");

// Get recent bills
$recent_bills_sql = "
    SELECT s.*, m.medicine_name, c.customer_name 
    FROM sales s
    JOIN medicines m ON s.medicine_id = m.id
    JOIN customers c ON s.customer_id = c.id
    ORDER BY s.sale_date DESC
    LIMIT 10
";
$recent_bills = $conn->query($recent_bills_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing System - Pharma Sphere</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <!-- Header -->
            <div class="dashboard-header">
                <h1><i class="fas fa-receipt"></i> Billing System</h1>
                <p>Generate bills for your customers quickly</p>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    <?php if (isset($_SESSION['last_bill'])): ?>
                    <a href="javascript:void(0)" onclick="printReceipt(<?php echo $_SESSION['last_bill']['sale_id']; ?>)" 
                       class="btn btn-sm btn-success" style="margin-left: 10px;">
                        <i class="fas fa-print"></i> Print Receipt
                    </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Billing Form -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-cash-register"></i> Create New Bill</h2>
                </div>
                <form method="POST" action="" id="billingForm">
                    <div class="grid grid-3">
                        <div class="form-group">
                            <label>Select Customer *</label>
                            <select name="customer_id" id="customer_id" class="form-control" required>
                                <option value="">-- Select Customer --</option>
                                <?php while($customer = $customers->fetch_assoc()): ?>
                                <option value="<?php echo $customer['id']; ?>">
                                    <?php echo htmlspecialchars($customer['customer_name']); ?>
                                    <?php if($customer['phone']): ?> - <?php echo $customer['phone']; ?><?php endif; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                            <small>
                                <a href="customer_add.php" target="_blank">
                                    <i class="fas fa-plus"></i> Add New Customer
                                </a>
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label>Select Medicine *</label>
                            <select name="medicine_id" id="medicine_id" class="form-control" required 
                                    onchange="updateMedicineDetails()">
                                <option value="">-- Select Medicine --</option>
                                <?php while($medicine = $medicines->fetch_assoc()): ?>
                                <option value="<?php echo $medicine['id']; ?>" 
                                        data-price="<?php echo $medicine['price']; ?>"
                                        data-stock="<?php echo $medicine['quantity']; ?>"
                                        data-medicine="<?php echo htmlspecialchars($medicine['medicine_name']); ?>">
                                    <?php echo htmlspecialchars($medicine['medicine_name']); ?> 
                                    (₹<?php echo $medicine['price']; ?>) 
                                    (Stock: <?php echo $medicine['quantity']; ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                            <small>
                                <a href="products.php?action=add" target="_blank">
                                    <i class="fas fa-plus"></i> Add New Medicine
                                </a>
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label>Quantity *</label>
                            <input type="number" name="quantity" id="quantity" 
                                   class="form-control" min="1" value="1" required 
                                   oninput="calculateTotal()">
                        </div>
                        
                        <div class="form-group">
                            <label>Unit Price (₹)</label>
                            <input type="number" id="unit_price" class="form-control" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label>Available Stock</label>
                            <input type="number" id="available_stock" class="form-control" readonly>
                        </div>
                        
                        <div class="form-group">
                            <label>Total Amount (₹)</label>
                            <input type="number" id="total_amount" class="form-control" readonly>
                        </div>
                    </div>
                    
                    <div class="text-center mt-3">
                        <button type="submit" name="create_bill" class="btn btn-primary btn-block">
                            <i class="fas fa-check-circle"></i> Generate Bill
                        </button>
                    </div>
                </form>
            </div>

            <!-- Recent Bills -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-history"></i> Recent Bills</h2>
                    <a href="reports.php" class="btn btn-primary">View All Reports</a>
                </div>
                
                <?php if ($recent_bills->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Bill No</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Medicine</th>
                                <th>Qty</th>
                                <th>Total (₹)</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($bill = $recent_bills->fetch_assoc()): ?>
                            <tr>
                                <td><code><?php echo $bill['bill_no']; ?></code></td>
                                <td><?php echo date('d M H:i', strtotime($bill['sale_date'])); ?></td>
                                <td><?php echo htmlspecialchars($bill['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($bill['medicine_name']); ?></td>
                                <td><?php echo $bill['quantity']; ?></td>
                                <td>₹<?php echo number_format($bill['total_amount'], 2); ?></td>
                                <td>
                                    <button class="btn btn-secondary btn-sm" 
                                            onclick="printReceipt(<?php echo $bill['id']; ?>)">
                                        <i class="fas fa-print"></i> Print
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center" style="padding: 40px 20px;">
                    <i class="fas fa-receipt" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                    <h3 style="color: #666;">No bills generated yet</h3>
                    <p>Create your first bill using the form above</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <!-- Print Modal -->
    <div id="printModal" class="modal">
        <div class="modal-content">
            <div id="receiptContent"></div>
            <div class="text-center mt-3">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <button onclick="closePrintModal()" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>

    <script>
        function updateMedicineDetails() {
            const select = document.getElementById('medicine_id');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value) {
                document.getElementById('unit_price').value = selectedOption.dataset.price;
                document.getElementById('available_stock').value = selectedOption.dataset.stock;
                document.getElementById('quantity').max = selectedOption.dataset.stock;
                calculateTotal();
            }
        }
        
        function calculateTotal() {
            const unitPrice = parseFloat(document.getElementById('unit_price').value) || 0;
            const quantity = parseInt(document.getElementById('quantity').value) || 0;
            const total = unitPrice * quantity;
            document.getElementById('total_amount').value = total.toFixed(2);
        }
        
        function printReceipt(saleId) {
            fetch('print_receipt.php?id=' + saleId)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('receiptContent').innerHTML = html;
                    document.getElementById('printModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading receipt');
                });
        }
        
        function closePrintModal() {
            document.getElementById('printModal').style.display = 'none';
        }
        
        // Initialize medicine details
        updateMedicineDetails();
        
        // Form validation
        document.getElementById('billingForm').addEventListener('submit', function(e) {
            const quantity = parseInt(document.getElementById('quantity').value);
            const availableStock = parseInt(document.getElementById('available_stock').value);
            const customer = document.getElementById('customer_id').value;
            const medicine = document.getElementById('medicine_id').value;
            
            if (!customer) {
                e.preventDefault();
                alert('Please select a customer');
                return;
            }
            
            if (!medicine) {
                e.preventDefault();
                alert('Please select a medicine');
                return;
            }
            
            if (quantity > availableStock) {
                e.preventDefault();
                alert('Quantity exceeds available stock! Available: ' + availableStock);
            }
        });
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('printModal');
            if (event.target == modal) {
                closePrintModal();
            }
        };
        
        // Refresh customer dropdown after new customer is added
        if (window.opener && window.opener !== window) {
            window.onload = function() {
                window.opener.location.reload();
                window.close();
            };
        }
    </script>
</body>
</html>