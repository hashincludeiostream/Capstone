<?php
// Pinterest-style Sidebar Component for Owner Dashboard
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Mobile Menu Button -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">☰</div>

<!-- Pinterest-style Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-logo" onclick="window.location.href='owner-dashboard.php'">
        <img src="logo_nail.png" alt="Nail Glam Hub">
        <h1>Nail Glam Hub</h1>
    </div>

    <div class="sidebar-nav">
        <a href="owner-dashboard.php" class="sidebar-nav-item <?php echo $current_page === 'owner-dashboard.php' ? 'active' : ''; ?>">
            <span>🏠</span> Overview
        </a>
        <a href="manage-appointments.php" class="sidebar-nav-item <?php echo $current_page === 'manage-appointments.php' ? 'active' : ''; ?>">
            <span>📅</span> Appointments
            <?php if (isset($pending_count) && $pending_count > 0): ?>
                <span class="nav-badge"><?php echo $pending_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="manage-services.php" class="sidebar-nav-item <?php echo $current_page === 'manage-services.php' ? 'active' : ''; ?>">
            <span>✂️</span> Services
        </a>
        <a href="manage-technicians.php" class="sidebar-nav-item <?php echo $current_page === 'manage-technicians.php' ? 'active' : ''; ?>">
            <span>👥</span> Technicians
        </a>

        <a href="salon-dashboard.php" class="sidebar-nav-item <?php echo $current_page === 'salon-dashboard.php' ? 'active' : ''; ?>">
            <span>🏪</span> Salon Profile
        </a>

        <a href="logout.php" class="sidebar-nav-item">
            <span>↩️</span> Logout
        </a>
    </div>

    <div class="sidebar-user">
        <a href="profile.php" class="sidebar-user-item">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'O', 0, 1)); ?>
            </div>
            <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Owner'); ?></span>
        </a>
    </div>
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
