<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$sale_id = $_GET['id'] ?? 0;

if ($sale_id > 0) {
    $sql = "
        SELECT s.*, m.medicine_name, m.price, c.customer_name, c.phone, c.address,
               u.full_name as cashier
        FROM sales s
        JOIN medicines m ON s.medicine_id = m.id
        JOIN customers c ON s.customer_id = c.id
        JOIN users u ON u.id = ?
        WHERE s.id = ?
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $_SESSION['user_id'], $sale_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $sale = $result->fetch_assoc();
    } else {
        die("Sale not found");
    }
    $stmt->close();
} else {
    die("Invalid sale ID");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $sale['bill_no']; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            line-height: 1.4;
        }
        
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            padding: 20px;
            background: white;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px dashed #000;
        }
        
        .header h2 {
            font-size: 24px;
            margin-bottom: 5px;
            letter-spacing: 2px;
        }
        
        .header p {
            font-size: 14px;
            color: #666;
        }
        
        .details {
            margin-bottom: 20px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .detail-row .label {
            font-weight: bold;
        }
        
        .items {
            margin-bottom: 20px;
            border-top: 2px dashed #000;
            border-bottom: 2px dashed #000;
            padding: 10px 0;
        }
        
        .item-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .total {
            text-align: right;
            margin-bottom: 20px;
            padding-top: 10px;
            border-top: 1px solid #000;
        }
        
        .total .amount {
            font-size: 18px;
            font-weight: bold;
            margin-top: 5px;
        }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px dashed #000;
            font-size: 12px;
            color: #666;
        }
        
        .thank-you {
            text-align: center;
            margin: 20px 0;
            font-style: italic;
        }
        
        .barcode {
            text-align: center;
            margin: 20px 0;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 36px;
            letter-spacing: 2px;
        }
        
        @media print {
            body {
                padding: 0;
                margin: 0;
            }
            
            .receipt {
                max-width: 100%;
                padding: 10px;
            }
            
            .no-print {
                display: none;
            }
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h2>💊 PHARMA SPHERE</h2>
            <p>Smart Pharmacy Management System</p>
            <p>Contact: +91 1234567890</p>
            <p>Email: info@pharmasphere.com</p>
        </div>
        
        <div class="details">
            <div class="detail-row">
                <span class="label">Bill No:</span>
                <span><?php echo $sale['bill_no']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Date:</span>
                <span><?php echo date('d/m/Y H:i:s', strtotime($sale['sale_date'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Customer:</span>
                <span><?php echo htmlspecialchars($sale['customer_name']); ?></span>
            </div>
            <?php if ($sale['phone']): ?>
            <div class="detail-row">
                <span class="label">Phone:</span>
                <span><?php echo $sale['phone']; ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span class="label">Cashier:</span>
                <span><?php echo htmlspecialchars($sale['cashier']); ?></span>
            </div>
        </div>
        
        <div class="items">
            <div class="item-header">
                <span>Description</span>
                <span>Amount</span>
            </div>
            <div class="item-row">
                <span><?php echo htmlspecialchars($sale['medicine_name']); ?> x <?php echo $sale['quantity']; ?></span>
                <span>₹<?php echo number_format($sale['price'], 2); ?></span>
            </div>
        </div>
        
        <div class="total">
            <div class="detail-row">
                <span class="label">Subtotal:</span>
                <span>₹<?php echo number_format($sale['total_amount'], 2); ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Tax (0%):</span>
                <span>₹0.00</span>
            </div>
            <div class="detail-row">
                <span class="label">Total:</span>
                <span class="amount">₹<?php echo number_format($sale['total_amount'], 2); ?></span>
            </div>
        </div>
        
        <div class="barcode">
            *<?php echo $sale['bill_no']; ?>*
        </div>
        
        <div class="thank-you">
            Thank you for your purchase!<br>
            Please visit again!
        </div>
        
        <div class="footer">
            <p>This is a computer generated receipt</p>
            <p>No signature required</p>
            <p>For queries, contact: support@pharmasphere.com</p>
            <p>© <?php echo date('Y'); ?> Pharma Sphere. All rights reserved.</p>
        </div>
    </div>
</body>
</html>