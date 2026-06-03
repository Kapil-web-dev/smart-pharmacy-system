<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$message = '';
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_customer'])) {
    $customer_name = trim($_POST['customer_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    
    // Validation
    if (empty($customer_name)) {
        $error = "Customer name is required!";
    } else {
        // Check if customer already exists
        $check_sql = "SELECT id FROM customers WHERE phone = ? OR email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $phone, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Customer with this phone or email already exists!";
        } else {
            // Insert new customer
            $sql = "INSERT INTO customers (customer_name, phone, email, address, created_at) 
                    VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $customer_name, $phone, $email, $address);
            
            if ($stmt->execute()) {
                $customer_id = $conn->insert_id;
                
                // Log activity
                $log_sql = "INSERT INTO activity_logs (user_id, activity) VALUES (?, 'Added new customer: $customer_name')";
                $log_stmt = $conn->prepare($log_sql);
                $log_stmt->bind_param("i", $_SESSION['user_id']);
                $log_stmt->execute();
                $log_stmt->close();
                
                $success = "Customer added successfully!";
                
                // Clear form fields
                $customer_name = $phone = $email = $address = '';
                
                // Store customer ID for auto-select in billing page
                $_SESSION['new_customer_id'] = $customer_id;
            } else {
                $error = "Error adding customer: " . $conn->error;
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Customer - Pharma Sphere</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .add-customer-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .back-to-billing {
            margin-bottom: 20px;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="add-customer-container">
        <!-- Back to Billing -->
        <div class="back-to-billing">
            <a href="billing.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Billing
            </a>
        </div>

        <!-- Header -->
        <div class="dashboard-header">
            <h1><i class="fas fa-user-plus"></i> Add New Customer</h1>
            <p>Add a new customer to your database</p>
        </div>

        <!-- Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <div style="margin-top: 10px;">
                    <a href="billing.php" class="btn btn-success btn-sm" id="useInBilling">
                        <i class="fas fa-shopping-cart"></i> Use in Billing
                    </a>
                    <button onclick="window.close()" class="btn btn-secondary btn-sm">
                        <i class="fas fa-times"></i> Close Window
                    </button>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Customer Form -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-user-edit"></i> Customer Details</h2>
            </div>
            <form method="POST" action="" id="customerForm">
                <div class="form-group">
                    <label>Customer Name *</label>
                    <input type="text" name="customer_name" class="form-control" 
                           value="<?php echo isset($customer_name) ? htmlspecialchars($customer_name) : ''; ?>" 
                           required placeholder="Enter customer full name">
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" class="form-control" 
                           value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>" 
                           required placeholder="Enter 10-digit phone number">
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" 
                           value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" 
                           placeholder="Enter email address (optional)">
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="3" 
                              placeholder="Enter full address (optional)"><?php echo isset($address) ? htmlspecialchars($address) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="add_customer" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Customer
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset Form
                    </button>
                </div>
            </form>
        </div>

        <!-- Recent Customers -->
        <?php
        $recent_customers = $conn->query("SELECT * FROM customers ORDER BY id DESC LIMIT 5");
        if ($recent_customers->num_rows > 0):
        ?>
        <div class="card mt-4">
            <div class="card-header">
                <h3><i class="fas fa-users"></i> Recently Added Customers</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Added On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($customer = $recent_customers->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $customer['id']; ?></td>
                            <td><?php echo htmlspecialchars($customer['customer_name']); ?></td>
                            <td><?php echo $customer['phone']; ?></td>
                            <td><?php echo $customer['email'] ? htmlspecialchars($customer['email']) : 'N/A'; ?></td>
                            <td><?php echo date('d M Y', strtotime($customer['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Form validation
        document.getElementById('customerForm').addEventListener('submit', function(e) {
            const phone = document.querySelector('input[name="phone"]').value;
            const email = document.querySelector('input[name="email"]').value;
            
            // Phone validation (10 digits)
            const phoneRegex = /^\d{10}$/;
            if (!phoneRegex.test(phone)) {
                e.preventDefault();
                alert('Please enter a valid 10-digit phone number');
                return;
            }
            
            // Email validation (if provided)
            if (email && !isValidEmail(email)) {
                e.preventDefault();
                alert('Please enter a valid email address or leave it empty');
                return;
            }
        });
        
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
        
        // Auto-close window after adding customer and clicking "Use in Billing"
        document.getElementById('useInBilling')?.addEventListener('click', function(e) {
            if (window.opener && !window.opener.closed) {
                // Refresh the billing page
                window.opener.location.reload();
                window.close();
            }
        });
        
        // Focus on first input field
        document.querySelector('input[name="customer_name"]').focus();
    </script>
</body>
</html>