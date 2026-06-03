<?php
if (!isset($_SESSION)) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-container">
        <div class="logo">
            <i class="fas fa-pills"></i>
            <span>Smart Pharmacy Management Systeam</span>
        </div>
        
        <div class="nav-toggle" id="navToggle">
            <i class="fas fa-bars"></i>
        </div>
        
        <ul class="nav-links" id="navLinks">
            <li><a href="dashboard.php" <?php echo $current_page == 'dashboard.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-home"></i> <span class="nav-text">Dashboard</span>
            </a></li>
            
            <li><a href="products.php" <?php echo $current_page == 'products.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-medkit"></i> <span class="nav-text">Medicines</span>
            </a></li>
            
            <li><a href="billing.php" <?php echo $current_page == 'billing.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-receipt"></i> <span class="nav-text">Billing</span>
            </a></li>
            
            <li><a href="reports.php" <?php echo $current_page == 'reports.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-chart-bar"></i> <span class="nav-text">Reports</span>
            </a></li>
        </ul>
        
        <div class="user-menu">
            
            <a href="profile.php" class="btn btn-secondary">
                <i class="fas fa-user"></i> <span class="btn-text">Profile</span>
            </a>
            <a href="logout.php" class="btn btn-danger">
                <i class="fas fa-sign-out-alt"></i> <span class="btn-text">Logout</span>
            </a>
        </div>
    </div>
</nav>

<script>
    // Mobile menu toggle
    document.getElementById('navToggle').addEventListener('click', function() {
        const navLinks = document.getElementById('navLinks');
        navLinks.classList.toggle('show');
    });
    
    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        const navToggle = document.getElementById('navToggle');
        const navLinks = document.getElementById('navLinks');
        
        if (!navToggle.contains(event.target) && !navLinks.contains(event.target)) {
            navLinks.classList.remove('show');
        }
    });
</script>