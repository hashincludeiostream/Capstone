<?php
// Pinterest-style Sidebar Component
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Mobile Menu Button -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">☰</div>

<!-- Pinterest-style Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-logo" onclick="window.location.href='customer-dashboard.php'">
        <img src="logo_nail.png" alt="Nail Glam Hub">
        <h1>Nail Glam Hub</h1>
    </div>

    <div class="sidebar-nav">
        <a href="customer-dashboard.php" class="sidebar-nav-item <?php echo $current_page === 'customer-dashboard.php' ? 'active' : ''; ?>">
            <span>🏠</span> Home
        </a>
        <a href="salons.php" class="sidebar-nav-item <?php echo $current_page === 'salons.php' ? 'active' : ''; ?>">
            <span>💅</span> Salons
        </a>
        <a href="services.php" class="sidebar-nav-item <?php echo $current_page === 'services.php' ? 'active' : ''; ?>">
            <span>💇</span> Services
        </a>
        <a href="reviews.php" class="sidebar-nav-item <?php echo $current_page === 'reviews.php' ? 'active' : ''; ?>">
            <span>⭐</span> Reviews
        </a>
        <a href="reels.php" class="sidebar-nav-item <?php echo $current_page === 'reels.php' ? 'active' : ''; ?>">
            <span>🎬</span> Reels
        </a>
        <?php if (is_logged_in() && $_SESSION['user_type'] === 'customer'): ?>
            <a href="book-appointment.php" class="sidebar-nav-item <?php echo $current_page === 'book-appointment.php' ? 'active' : ''; ?>">
                <span>📅</span> Book Appointment
            </a>
        <?php endif; ?>
    </div>

    <?php if (is_logged_in()): ?>
        <div class="sidebar-user">
            <a href="profile.php" class="sidebar-user-item">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                </div>
                <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
            </a>
            <a href="logout.php" class="sidebar-user-item">
                <span>🚪</span> Logout
            </a>
        </div>
    <?php else: ?>
        <div class="sidebar-user">
            <a href="signin.php" class="sidebar-user-item">
                <span>🔐</span> Sign In
            </a>
            <a href="register.php" class="sidebar-user-item">
                <span>📝</span> Register
            </a>
        </div>
    <?php endif; ?>
</nav>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        const sidebar = document.getElementById('sidebar');
        const menuBtn = document.querySelector('.mobile-menu-btn');
        
        if (window.innerWidth <= 768 && 
            !sidebar.contains(e.target) && 
            !menuBtn.contains(e.target) &&
            sidebar.classList.contains('open')) {
            sidebar.classList.remove('open');
        }
    });
</script>