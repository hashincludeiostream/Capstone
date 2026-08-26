<?php
// Pinterest-style Sidebar Component for Admin Dashboard
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Mobile Menu Button -->
<div class="mobile-menu-btn" onclick="toggleSidebar()">&#9776;</div>

<!-- Pinterest-style Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-logo" onclick="window.location.href='dashboard.php'">
        <img src="logo_nail.png" alt="Nail Glam Hub">
        <h1>Nail Glam Hub</h1>
    </div>

    <div class="sidebar-nav">
        <span class="nav-section-label">Admin</span>

        <a href="profile.php" class="sidebar-nav-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
            </div>
            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
        </a>
        <a href="dashboard.php" class="sidebar-nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <span>&#127968;</span> Overview
        </a>
        <a href="manage-users.php" class="sidebar-nav-item <?php echo $current_page === 'manage-users.php' ? 'active' : ''; ?>">
            <span>&#128101;</span> Users
        </a>

        <a href="logout.php" class="sidebar-nav-item admin-logout-item">
            <span>&#8617;</span> Logout
        </a>
    </div>
</nav>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
    }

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
