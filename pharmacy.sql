-- --------------------------------------------------------
-- Create Database
-- --------------------------------------------------------
CREATE DATABASE IF NOT EXISTS pharma_sphere;
USE pharma_sphere;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `customers`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `suppliers`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    supplier_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    company VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `medicines`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS medicines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    medicine_name VARCHAR(100) NOT NULL,
    generic_name VARCHAR(100),
    category VARCHAR(50),
    company VARCHAR(100),
    batch_no VARCHAR(50) UNIQUE NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    expiry_date DATE NOT NULL,
    supplier_id INT,
    added_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `sales`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bill_no VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT,
    medicine_id INT,
    quantity INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `stock_alerts`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS stock_alerts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    medicine_id INT,
    current_quantity INT,
    alert_type ENUM('low_stock', 'expired'),
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `activity_logs`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    activity VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Dumping data for table `users`
-- --------------------------------------------------------
-- Password for all users: password123
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@pharmacy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin'),
('staff1', 'staff1@pharmacy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Smith', 'staff'),
('staff2', 'staff2@pharmacy.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Johnson', 'staff');

-- --------------------------------------------------------
-- Dumping data for table `suppliers`
-- --------------------------------------------------------
INSERT INTO suppliers (supplier_name, email, phone, company, address) VALUES
('Rajesh Kumar', 'rajesh@medisupply.com', '+91 9876543210', 'Medi Supply Co', '789 Business Road, Mumbai, Maharashtra'),
('Priya Sharma', 'priya@pharmadist.com', '+91 8765432109', 'Pharma Distributors', '321 Trade Street, Delhi'),
('Amit Patel', 'amit@healthcare.com', '+91 7654321098', 'Healthcare Suppliers', '456 Medical Lane, Bangalore'),
('Sunita Verma', 'sunita@lifecare.com', '+91 6543210987', 'Life Care Pharmaceuticals', '123 Health Street, Chennai'),
('Vikram Singh', 'vikram@biocare.com', '+91 9432109876', 'BioCare Med', '789 Pharma Road, Hyderabad');

-- --------------------------------------------------------
-- Dumping data for table `customers`
-- --------------------------------------------------------
INSERT INTO customers (customer_name, email, phone, address) VALUES
('Rahul Sharma', 'rahul.sharma@email.com', '+91 9123456789', '101, Green Park Apartments, Mumbai'),
('Priya Patel', 'priya.patel@email.com', '+91 9876543210', '45, Sunshine Society, Delhi'),
('Amit Kumar', 'amit.kumar@email.com', '+91 8765432109', '78, Rose Garden, Bangalore'),
('Neha Gupta', 'neha.gupta@email.com', '+91 7654321098', '23, Lotus Apartments, Chennai'),
('Rajesh Verma', 'rajesh.verma@email.com', '+91 6543210987', '56, Silver Oak Society, Hyderabad'),
('Sneha Singh', 'sneha.singh@email.com', '+91 9432109876', '89, Golden Palms, Pune'),
('Vikram Reddy', 'vikram.reddy@email.com', '+91 8321098765', '34, Diamond Heights, Kolkata'),
('Anjali Desai', 'anjali.desai@email.com', '+91 7210987654', '67, Pearl Towers, Ahmedabad');

-- --------------------------------------------------------
-- Dumping data for table `medicines`
-- --------------------------------------------------------
INSERT INTO medicines (medicine_name, generic_name, category, company, batch_no, quantity, price, expiry_date, supplier_id) VALUES
('Paracetamol', 'Acetaminophen', 'Analgesic', 'ABC Pharma', 'BATCH001', 100, 5.50, '2025-12-31', 1),
('Amoxicillin', 'Amoxicillin', 'Antibiotic', 'XYZ Med', 'BATCH002', 50, 15.75, '2024-12-31', 2),
('Cetirizine', 'Cetirizine HCl', 'Antihistamine', 'HealthCare Inc', 'BATCH003', 200, 3.25, '2025-03-31', 1),
('Omeprazole', 'Omeprazole', 'Antacid', 'Medi Pharma', 'BATCH004', 75, 12.00, '2024-11-30', 3),
('Metformin', 'Metformin HCl', 'Diabetic', 'Diabetes Care', 'BATCH005', 150, 8.50, '2025-06-30', 2),
('Atorvastatin', 'Atorvastatin', 'Cardiac', 'Cardio Med', 'BATCH006', 80, 25.00, '2024-10-31', 1),
('Ibuprofen', 'Ibuprofen', 'Analgesic', 'Pain Relief Pharma', 'BATCH007', 120, 7.50, '2025-08-15', 4),
('Azithromycin', 'Azithromycin', 'Antibiotic', 'Bio Pharma', 'BATCH008', 60, 18.25, '2024-09-30', 5),
('Montelukast', 'Montelukast Sodium', 'Respiratory', 'Asthma Care', 'BATCH009', 90, 22.00, '2025-04-30', 3),
('Insulin', 'Insulin Glargine', 'Diabetic', 'Diabetes Solutions', 'BATCH010', 40, 45.50, '2024-07-31', 4);

-- --------------------------------------------------------
-- Dumping data for table `sales`
-- --------------------------------------------------------
INSERT INTO sales (bill_no, customer_id, medicine_id, quantity, total_amount, sale_date) VALUES
('BILL20240001', 1, 1, 2, 11.00, '2024-01-15 10:30:00'),
('BILL20240002', 2, 3, 5, 16.25, '2024-01-16 14:45:00'),
('BILL20240003', 3, 2, 1, 15.75, '2024-01-17 11:20:00'),
('BILL20240004', 4, 5, 3, 25.50, '2024-01-18 16:10:00'),
('BILL20240005', 1, 4, 2, 24.00, '2024-01-19 09:15:00'),
('BILL20240006', 5, 6, 1, 25.00, '2024-01-20 12:30:00'),
('BILL20240007', 6, 7, 3, 22.50, '2024-01-21 15:45:00'),
('BILL20240008', 7, 8, 2, 36.50, '2024-01-22 11:00:00'),
('BILL20240009', 8, 9, 1, 22.00, '2024-01-23 16:20:00'),
('BILL20240010', 2, 10, 1, 45.50, '2024-01-24 10:15:00');

-- --------------------------------------------------------
-- Dumping data for table `activity_logs`
-- --------------------------------------------------------
INSERT INTO activity_logs (user_id, activity) VALUES
(1, 'User logged in'),
(1, 'Added new medicine: Paracetamol'),
(1, 'Created bill: BILL20240001'),
(1, 'Added new customer: Rahul Sharma'),
(1, 'Added new supplier: Rajesh Kumar'),
(2, 'User logged in'),
(2, 'Updated medicine stock'),
(2, 'Created bill: BILL20240002'),
(3, 'User logged in'),
(3, 'Added new customer: Priya Patel');

-- --------------------------------------------------------
-- Create Indexes for better performance
-- --------------------------------------------------------
CREATE INDEX idx_medicines_expiry ON medicines(expiry_date);
CREATE INDEX idx_medicines_category ON medicines(category);
CREATE INDEX idx_sales_date ON sales(sale_date);
CREATE INDEX idx_customers_name ON customers(customer_name);
CREATE INDEX idx_customers_phone ON customers(phone);
CREATE INDEX idx_suppliers_name ON suppliers(supplier_name);
CREATE INDEX idx_suppliers_company ON suppliers(company);
CREATE INDEX idx_activity_logs_user ON activity_logs(user_id);
CREATE INDEX idx_activity_logs_date ON activity_logs(created_at);

-- --------------------------------------------------------
-- Create Triggers
-- --------------------------------------------------------
DELIMITER $$

-- Trigger for low stock alerts
CREATE TRIGGER after_medicine_update
AFTER UPDATE ON medicines
FOR EACH ROW
BEGIN
    IF NEW.quantity < 20 AND NEW.quantity != OLD.quantity THEN
        INSERT INTO stock_alerts (medicine_id, current_quantity, alert_type, message)
        VALUES (NEW.id, NEW.quantity, 'low_stock', 
                CONCAT('Low stock alert for ', NEW.medicine_name, '. Current quantity: ', NEW.quantity));
    END IF;
END$$

-- Trigger for expiry alerts
CREATE TRIGGER after_medicine_insert
AFTER INSERT ON medicines
FOR EACH ROW
BEGIN
    IF NEW.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN
        INSERT INTO stock_alerts (medicine_id, current_quantity, alert_type, message)
        VALUES (NEW.id, NEW.quantity, 'expired', 
                CONCAT('Expiry alert for ', NEW.medicine_name, '. Expires on: ', NEW.expiry_date));
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------
-- Create Views for reporting
-- --------------------------------------------------------
CREATE VIEW customer_sales_summary AS
SELECT 
    c.id,
    c.customer_name,
    c.email,
    c.phone,
    COUNT(s.id) as total_purchases,
    SUM(s.total_amount) as total_spent,
    MAX(s.sale_date) as last_purchase_date
FROM customers c
LEFT JOIN sales s ON c.id = s.customer_id
GROUP BY c.id, c.customer_name, c.email, c.phone;

CREATE VIEW supplier_medicine_summary AS
SELECT 
    s.id,
    s.supplier_name,
    s.company,
    s.email,
    s.phone,
    COUNT(m.id) as total_medicines,
    SUM(m.quantity) as total_stock,
    SUM(m.quantity * m.price) as total_inventory_value
FROM suppliers s
LEFT JOIN medicines m ON s.id = m.supplier_id
GROUP BY s.id, s.supplier_name, s.company, s.email, s.phone;

CREATE VIEW daily_sales_report AS
SELECT 
    DATE(sale_date) as sale_date,
    COUNT(*) as total_bills,
    SUM(quantity) as total_items_sold,
    SUM(total_amount) as total_revenue,
    AVG(total_amount) as average_bill_value
FROM sales
GROUP BY DATE(sale_date)
ORDER BY sale_date DESC;

-- --------------------------------------------------------
-- Stored Procedure for generating monthly report
-- --------------------------------------------------------
DELIMITER $$

CREATE PROCEDURE GenerateMonthlyReport(IN month INT, IN year INT)
BEGIN
    SELECT 
        m.medicine_name,
        m.category,
        SUM(s.quantity) as total_sold,
        SUM(s.total_amount) as total_revenue,
        m.company
    FROM sales s
    JOIN medicines m ON s.medicine_id = m.id
    WHERE MONTH(s.sale_date) = month AND YEAR(s.sale_date) = year
    GROUP BY m.id, m.medicine_name, m.category, m.company
    ORDER BY total_revenue DESC;
END$$

DELIMITER ;