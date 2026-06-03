<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;
$message = '';
$error = '';

// Handle Add Medicine
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medicine'])) {
    $medicine_name = sanitizeInput($conn, $_POST['medicine_name']);
    $generic_name = sanitizeInput($conn, $_POST['generic_name']);
    $category = sanitizeInput($conn, $_POST['category']);
    $company = sanitizeInput($conn, $_POST['company']);
    $batch_no = sanitizeInput($conn, $_POST['batch_no']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    $expiry_date = $_POST['expiry_date'];
    $supplier_id = (int)$_POST['supplier_id'];
    
    // Check if batch number exists
    $check_sql = "SELECT id FROM medicines WHERE batch_no = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $batch_no);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $error = "Batch number already exists!";
    } else {
        $sql = "INSERT INTO medicines (medicine_name, generic_name, category, company, batch_no, quantity, price, expiry_date, supplier_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssidss", $medicine_name, $generic_name, $category, $company, $batch_no, $quantity, $price, $expiry_date, $supplier_id);
        
        if ($stmt->execute()) {
            $message = "Medicine added successfully!";
        } else {
            $error = "Error adding medicine: " . $conn->error;
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Handle Update Medicine
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_medicine'])) {
    $id = (int)$_POST['id'];
    $medicine_name = sanitizeInput($conn, $_POST['medicine_name']);
    $generic_name = sanitizeInput($conn, $_POST['generic_name']);
    $category = sanitizeInput($conn, $_POST['category']);
    $company = sanitizeInput($conn, $_POST['company']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    $expiry_date = $_POST['expiry_date'];
    $supplier_id = (int)$_POST['supplier_id'];
    
    $sql = "UPDATE medicines SET medicine_name = ?, generic_name = ?, category = ?, company = ?, quantity = ?, price = ?, expiry_date = ?, supplier_id = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssidssi", $medicine_name, $generic_name, $category, $company, $quantity, $price, $expiry_date, $supplier_id, $id);
    
    if ($stmt->execute()) {
        $message = "Medicine updated successfully!";
    } else {
        $error = "Error updating medicine: " . $conn->error;
    }
    $stmt->close();
}

// Handle Delete Medicine
if ($action == 'delete' && $id > 0) {
    // Check if medicine has sales
    $check_sql = "SELECT id FROM sales WHERE medicine_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $error = "Cannot delete medicine with sales records!";
    } else {
        $sql = "DELETE FROM medicines WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = "Medicine deleted successfully!";
        } else {
            $error = "Error deleting medicine: " . $conn->error;
        }
        $stmt->close();
    }
    $check_stmt->close();
}

// Get medicine for editing
$medicine = null;
if ($action == 'edit' && $id > 0) {
    $sql = "SELECT * FROM medicines WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $medicine = $result->fetch_assoc();
    $stmt->close();
}

// Search and filter
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$supplier_filter = $_GET['supplier'] ?? '';

$sql = "SELECT m.*, s.supplier_name 
        FROM medicines m 
        LEFT JOIN suppliers s ON m.supplier_id = s.id 
        WHERE 1=1";
$params = [];
$types = '';

if ($search) {
    $sql .= " AND (m.medicine_name LIKE ? OR m.generic_name LIKE ? OR m.batch_no LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= 'sss';
}

if ($category_filter) {
    $sql .= " AND m.category = ?";
    $params[] = $category_filter;
    $types .= 's';
}

if ($supplier_filter) {
    $sql .= " AND m.supplier_id = ?";
    $params[] = $supplier_filter;
    $types .= 'i';
}

$sql .= " ORDER BY m.medicine_name ASC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get suppliers for dropdown
$suppliers_result = $conn->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name");

// Get unique categories for filter
$categories_result = $conn->query("SELECT DISTINCT category FROM medicines WHERE category IS NOT NULL ORDER BY category");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines Management - Pharma Sphere</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="main-content">
        <div class="container">
            <!-- Header -->
            <div class="dashboard-header">
                <h1><i class="fas fa-medkit"></i> Medicines Management</h1>
                <p>Manage your pharmacy inventory efficiently</p>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card">
                <form method="GET" action="">
                    <div class="search-container">
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search medicines by name, generic name or batch no..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        
                        <select name="category" class="form-control" style="min-width: 150px;">
                            <option value="">All Categories</option>
                            <?php while($cat = $categories_result->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                                <?php echo $category_filter == $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <select name="supplier" class="form-control" style="min-width: 150px;">
                            <option value="">All Suppliers</option>
                            <?php while($sup = $suppliers_result->fetch_assoc()): ?>
                            <option value="<?php echo $sup['id']; ?>"
                                <?php echo $supplier_filter == $sup['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($sup['supplier_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                        
                        <a href="products.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Add/Edit Medicine Form -->
            <?php if ($action == 'add' || $action == 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>
                        <i class="fas <?php echo $action == 'add' ? 'fa-plus-circle' : 'fa-edit'; ?>"></i>
                        <?php echo $action == 'add' ? 'Add New Medicine' : 'Edit Medicine'; ?>
                    </h2>
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="id" value="<?php echo $medicine['id'] ?? ''; ?>">
                    
                    <div class="grid grid-3">
                        <div class="form-group">
                            <label>Medicine Name *</label>
                            <input type="text" name="medicine_name" class="form-control" required
                                   value="<?php echo htmlspecialchars($medicine['medicine_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Generic Name</label>
                            <input type="text" name="generic_name" class="form-control"
                                   value="<?php echo htmlspecialchars($medicine['generic_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="Analgesic" <?php echo ($medicine['category'] ?? '') == 'Analgesic' ? 'selected' : ''; ?>>Analgesic</option>
                                <option value="Antibiotic" <?php echo ($medicine['category'] ?? '') == 'Antibiotic' ? 'selected' : ''; ?>>Antibiotic</option>
                                <option value="Antihistamine" <?php echo ($medicine['category'] ?? '') == 'Antihistamine' ? 'selected' : ''; ?>>Antihistamine</option>
                                <option value="Antiviral" <?php echo ($medicine['category'] ?? '') == 'Antiviral' ? 'selected' : ''; ?>>Antiviral</option>
                                <option value="Cardiac" <?php echo ($medicine['category'] ?? '') == 'Cardiac' ? 'selected' : ''; ?>>Cardiac</option>
                                <option value="Diabetic" <?php echo ($medicine['category'] ?? '') == 'Diabetic' ? 'selected' : ''; ?>>Diabetic</option>
                                <option value="Antacid" <?php echo ($medicine['category'] ?? '') == 'Antacid' ? 'selected' : ''; ?>>Antacid</option>
                                <option value="Other" <?php echo ($medicine['category'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Company</label>
                            <input type="text" name="company" class="form-control"
                                   value="<?php echo htmlspecialchars($medicine['company'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Batch No *</label>
                            <input type="text" name="batch_no" class="form-control" required
                                   value="<?php echo htmlspecialchars($medicine['batch_no'] ?? ''); ?>"
                                   <?php echo $action == 'edit' ? 'readonly' : ''; ?>>
                            <?php if ($action == 'edit'): ?>
                            <small class="text-muted">Batch number cannot be changed</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label>Supplier</label>
                            <select name="supplier_id" class="form-control">
                                <option value="">Select Supplier</option>
                                <?php 
                                $suppliers = $conn->query("SELECT id, supplier_name FROM suppliers ORDER BY supplier_name");
                                while($sup = $suppliers->fetch_assoc()):
                                ?>
                                <option value="<?php echo $sup['id']; ?>"
                                    <?php echo ($medicine['supplier_id'] ?? '') == $sup['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($sup['supplier_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Quantity *</label>
                            <input type="number" name="quantity" class="form-control" min="0" required
                                   value="<?php echo $medicine['quantity'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Price (₹) *</label>
                            <input type="number" step="0.01" name="price" class="form-control" min="0" required
                                   value="<?php echo $medicine['price'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Expiry Date *</label>
                            <input type="date" name="expiry_date" class="form-control" required
                                   value="<?php echo $medicine['expiry_date'] ?? ''; ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="text-center mt-3">
                        <button type="submit" name="<?php echo $action == 'add' ? 'add_medicine' : 'update_medicine'; ?>" 
                                class="btn btn-primary">
                            <i class="fas fa-save"></i> 
                            <?php echo $action == 'add' ? 'Save Medicine' : 'Update Medicine'; ?>
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Medicines List -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-list"></i> Medicines Inventory</h2>
                    <div>
                        <span class="badge badge-info"><?php echo $result->num_rows; ?> medicines</span>
                        <a href="products.php?action=add" class="btn btn-primary ml-auto">
                            <i class="fas fa-plus"></i> Add Medicine
                        </a>
                    </div>
                </div>
                
                <?php if ($result->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Medicine Name</th>
                                <th>Generic Name</th>
                                <th>Category</th>
                                <th>Batch No</th>
                                <th>Supplier</th>
                                <th>Quantity</th>
                                <th>Price (₹)</th>
                                <th>Expiry Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            while($row = $result->fetch_assoc()): 
                                $expiry_date = new DateTime($row['expiry_date']);
                                $today = new DateTime();
                                $days_left = $today->diff($expiry_date)->days;
                                
                                if ($expiry_date < $today) {
                                    $status_class = 'badge-danger';
                                    $status_text = 'Expired';
                                } elseif ($days_left < 30) {
                                    $status_class = 'badge-warning';
                                    $status_text = 'Expiring Soon';
                                } elseif ($row['quantity'] < 20) {
                                    $status_class = 'badge-warning';
                                    $status_text = 'Low Stock';
                                } else {
                                    $status_class = 'badge-success';
                                    $status_text = 'Good';
                                }
                            ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['medicine_name']); ?></strong>
                                    <?php if($row['company']): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($row['company']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['generic_name'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($row['category']); ?></td>
                                <td><code><?php echo $row['batch_no']; ?></code></td>
                                <td><?php echo htmlspecialchars($row['supplier_name'] ?: '-'); ?></td>
                                <td>
                                    <?php if($row['quantity'] < 20): ?>
                                        <span class="badge badge-warning"><?php echo $row['quantity']; ?></span>
                                    <?php else: ?>
                                        <?php echo $row['quantity']; ?>
                                    <?php endif; ?>
                                </td>
                                <td>₹<?php echo number_format($row['price'], 2); ?></td>
                                <td>
                                    <?php 
                                    $expiry_class = '';
                                    if ($expiry_date < $today) {
                                        $expiry_class = 'badge-danger';
                                    } elseif ($days_left < 30) {
                                        $expiry_class = 'badge-warning';
                                    }
                                    
                                    if ($expiry_class):
                                    ?>
                                        <span class="badge <?php echo $expiry_class; ?>">
                                            <?php echo date('d M Y', strtotime($row['expiry_date'])); ?>
                                        </span>
                                    <?php else: ?>
                                        <?php echo date('d M Y', strtotime($row['expiry_date'])); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex" style="gap: 5px;">
                                        <a href="products.php?action=edit&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-secondary btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="products.php?action=delete&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to delete this medicine?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center" style="padding: 40px 20px;">
                    <i class="fas fa-box-open" style="font-size: 4rem; color: #ddd; margin-bottom: 20px;"></i>
                    <h3 style="color: #666;">No medicines found</h3>
                    <p>Add your first medicine to get started</p>
                    <a href="products.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Medicine
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>


