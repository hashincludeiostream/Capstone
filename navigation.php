<?php
// Navigation bar component
// Include this file in all pages to maintain uniform navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>

<header>
    <div class="header-container">
        <div class="logo-section">
            <div class="logo">
                <img src="logo_nail.png" alt="Nail Glam Hub Logo" class="logo-image">
            </div>
            <h1 class="site-title">Nail Glam Hub</h1>
        </div>
        <nav>
            <ul>
                <?php if (is_logged_in()): ?>
                    <?php if ($_SESSION['user_type'] === 'customer'): ?>
                        <li><a href="customer-dashboard.php" <?php echo $current_page === 'customer-dashboard.php' ? 'class="active"' : ''; ?>>Home</a></li>
                    <?php elseif ($_SESSION['user_type'] === 'salon_owner'): ?>
                        <li><a href="salon-dashboard.php" <?php echo $current_page === 'salon-dashboard.php' ? 'class="active"' : ''; ?>>Home</a></li>
                    <?php elseif ($_SESSION['user_type'] === 'admin'): ?>
                        <li><a href="owner-dashboard.php" <?php echo $current_page === 'owner-dashboard.php' ? 'class="active"' : ''; ?>>Home</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="index.php" <?php echo $current_page === 'index.php' ? 'class="active"' : ''; ?>>Home</a></li>
                <?php endif; ?>
                
                <li><a href="salons.php" <?php echo $current_page === 'salons.php' ? 'class="active"' : ''; ?>>Salons</a></li>
                <li><a href="services.php" <?php echo $current_page === 'services.php' ? 'class="active"' : ''; ?>>Services</a></li>
                <li><a href="reviews.php" <?php echo $current_page === 'reviews.php' ? 'class="active"' : ''; ?>>Reviews</a></li>
                <li><a href="about.php" <?php echo $current_page === 'about.php' ? 'class="active"' : ''; ?>>About</a></li>
                <li><a href="contact.php" <?php echo $current_page === 'contact.php' ? 'class="active"' : ''; ?>>Contact</a></li>
                
                <?php if (is_logged_in()): ?>
                    <li><a href="profile.php" <?php echo $current_page === 'profile.php' ? 'class="active"' : ''; ?>>Profile</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="signin.php" class="signin-link-small">Sign In</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
