<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    display_message('error', 'Access denied. Admin privileges required.');
    redirect('signin.php');
}

$errors = [];
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = sanitize_input($_POST['action'] ?? '');
        $user_id = sanitize_input($_POST['user_id'] ?? '');
        
        if ($action === 'toggle_user') {
            if (empty($user_id) || !is_numeric($user_id)) {
                $errors[] = 'Invalid user ID.';
            } elseif ((int) $user_id === (int) ($_SESSION['user_id'] ?? 0)) {
                $errors[] = 'You cannot deactivate your own admin account while signed in.';
            } else {
                $toggle_query = "UPDATE users SET is_active = NOT is_active WHERE id = ?";
                $stmt = $conn->prepare($toggle_query);
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    $success = 'User status updated successfully!';
                } else {
                    $errors[] = 'Failed to update user status.';
                }
                $stmt->close();
            }
        }
    }
}

// Get users with pagination
$page = sanitize_input($_GET['page'] ?? '1');
$limit = 10;
$offset = ($page - 1) * $limit;

$search = sanitize_input($_GET['search'] ?? '');
$where_clause = "WHERE 1=1";
$where_params = [];
$where_types = "";

if (!empty($search)) {
    $where_clause .= " AND (fullname LIKE ? OR email LIKE ? OR user_type LIKE ?)";
    $search_param = "%$search%";
    $where_params[] = $search_param;
    $where_params[] = $search_param;
    $where_params[] = $search_param;
    $where_types .= "sss";
}

$query = "SELECT id, fullname, email, user_type, created_at, is_active 
          FROM users $where_clause 
          ORDER BY created_at DESC 
          LIMIT ? OFFSET ?";

$params = $where_params;
$types = $where_types;
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM users $where_clause";
$stmt = $conn->prepare($count_query);
if (!empty($where_params)) {
    $stmt->bind_param($where_types, ...$where_params);
}
$stmt->execute();
$total_users = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);

$message = get_message();
$csrf_token = generate_csrf_token();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Nail Glam Hub</title>
    <link rel="stylesheet" href="css/base.css">
    <link rel="stylesheet" href="css/pinterest.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Dancing+Script:wght@400;700&display=swap" rel="stylesheet">
    <style>
        .manage-users-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            color: #8B008B;
            font-size: 42px;
        }
        
        .search-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .search-input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .btn-search {
            background-color: #FF69B4;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .users-table {
            width: 100%;
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .users-table th {
            background-color: #FFE4E1;
            color: #8B008B;
            padding: 15px;
            text-align: left;
            font-weight: bold;
        }
        
        .users-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .users-table tr:last-child td {
            border-bottom: none;
        }
        
        .user-type {
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .type-customer {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .type-salon_owner {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .type-admin {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .btn-toggle {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }
        
        .btn-activate {
            background-color: #28a745;
            color: white;
        }
        
        .btn-deactivate {
            background-color: #dc3545;
            color: white;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }
        
        .pagination a {
            padding: 10px 15px;
            background-color: #f8f9fa;
            color: #8B008B;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background-color: #8B008B;
            color: white;
        }
        
        .pagination .current {
            background-color: #FF69B4;
            color: white;
        }
        
        .no-users {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <?php require_once 'admin-pinterest-sidebar.php'; ?>

    <main class="main-content">
        <div class="manage-users-container">
        <?php if ($message): ?>
            <div class="message <?php echo $message['type']; ?>" style="background-color: <?php echo $message['type'] === 'error' ? '#f8d7da' : ($message['type'] === 'success' ? '#d4edda' : '#d1ecf1'); ?>; color: <?php echo $message['type'] === 'error' ? '#721c24' : ($message['type'] === 'success' ? '#155724' : '#0c5460'); ?>; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h1>Manage Users</h1>
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn-search">Search</button>
            </form>
        </div>

        <?php if (!empty($users)): ?>
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="user-type type-<?php echo $user['user_type']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $user['user_type'])); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <span class="status-badge <?php echo $user['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) $user['id'] === (int) ($_SESSION['user_id'] ?? 0)): ?>
                                    <span class="status-badge status-active">Current Admin</span>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="action" value="toggle_user">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn-toggle <?php echo $user['is_active'] ? 'btn-deactivate' : 'btn-activate'; ?>">
                                            <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                           class="<?php echo $page == $i ? 'current' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-users">
                <h3>No Users Found</h3>
                <p>No users match your search criteria.</p>
            </div>
        <?php endif; ?>
        </div>
    </main>

    <script>
        // Auto-hide messages
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>
