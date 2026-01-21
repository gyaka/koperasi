<?php
session_start();
require_once dirname(__DIR__) . '/includes/functions.php';

// Check if user is logged in and is administrator
if (!is_logged_in() || $_SESSION['user_role'] !== 'administrator') {
    header('Location: ../index.php');
    exit();
}

$pdo = getDB();
$message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $username = sanitize_input($_POST['username']);
                $password = $_POST['password'];
                $full_name = sanitize_input($_POST['full_name']);
                $email = sanitize_input($_POST['email']);
                $role = $_POST['role'];
                
                // Check if username exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = 'Username already exists.';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO users (username, password, full_name, email, role) VALUES (?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    
                    if ($stmt->execute([$username, $hashed_password, $full_name, $email, $role])) {
                        $message = 'User added successfully!';
                        log_activity($_SESSION['user_id'], 'add_user', "Added user: $username");
                    } else {
                        $error_message = 'Failed to add user.';
                    }
                }
                break;
                
            case 'edit':
                $id = intval($_POST['id']);
                $username = sanitize_input($_POST['username']);
                $full_name = sanitize_input($_POST['full_name']);
                $email = sanitize_input($_POST['email']);
                $role = $_POST['role'];
                $status = $_POST['status'];
                
                // Check if username exists for other users
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                $stmt->execute([$username, $id]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = 'Username already exists.';
                } else {
                    $sql = "UPDATE users SET username = ?, full_name = ?, email = ?, role = ?, status = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    
                    if ($stmt->execute([$username, $full_name, $email, $role, $status, $id])) {
                        $message = 'User updated successfully!';
                        log_activity($_SESSION['user_id'], 'edit_user', "Updated user: $username");
                    } else {
                        $error_message = 'Failed to update user.';
                    }
                }
                break;
                
            case 'change_password':
                $id = intval($_POST['id']);
                $new_password = $_POST['new_password'];
                
                if (strlen($new_password) < 6) {
                    $error_message = 'Password must be at least 6 characters long.';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET password = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    
                    if ($stmt->execute([$hashed_password, $id])) {
                        $message = 'Password changed successfully!';
                        log_activity($_SESSION['user_id'], 'change_password', "Changed password for user ID: $id");
                    } else {
                        $error_message = 'Failed to change password.';
                    }
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Prevent deleting own account
                if ($id == $_SESSION['user_id']) {
                    $error_message = 'You cannot delete your own account.';
                } else {
                    $sql = "UPDATE users SET status = 'inactive' WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    
                    if ($stmt->execute([$id])) {
                        $message = 'User deactivated successfully!';
                        log_activity($_SESSION['user_id'], 'deactivate_user', "Deactivated user ID: $id");
                    } else {
                        $error_message = 'Failed to deactivate user.';
                    }
                }
                break;
        }
    }
}

// Get users
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(username LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param, $search_param];
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

$where_clause = implode(' AND ', $where_conditions);
$sql = "SELECT * FROM users WHERE $where_clause ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get user for editing
$edit_user = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([intval($_GET['id'])]);
    $edit_user = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <!-- Navigation -->
        <nav class="navbar">
            <div class="navbar-content">
                <a href="dashboard.php" class="navbar-brand">
                    <i class="fas fa-store"></i>
                    Koperasi Sekolah
                </a>
                <ul class="navbar-nav">
<?php if ($_SESSION['user_role'] === 'administrator'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="sales.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Sales</a></li>
    <li><a href="users.php" class="nav-link active"><i class="fas fa-users"></i> Users</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php elseif ($_SESSION['user_role'] === 'teacher'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="products.php" class="nav-link"><i class="fas fa-box"></i> Products</a></li>
    <li><a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reports</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php elseif ($_SESSION['user_role'] === 'student'): ?>
    <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
    <li><a href="sales.php" class="nav-link"><i class="fas fa-shopping-cart"></i> Sales</a></li>
    <li><a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
<?php endif; ?>
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">User Management</h1>
                <p class="page-subtitle">Manage system users and permissions</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Search and Filter -->
            <div class="card">
                <div class="search-filter">
                    <div class="search-box">
                        <form method="GET" style="display: flex; gap: 10px;">
                            <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                            <select name="role">
                                <option value="">All Roles</option>
                                <option value="administrator" <?php echo $role_filter === 'administrator' ? 'selected' : ''; ?>>Administrator</option>
                                <option value="teacher" <?php echo $role_filter === 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>
                    </div>
                    <a href="users.php" class="btn btn-secondary">All Users</a>
                    <a href="users.php?action=add" class="btn btn-success">Add User</a>
                </div>
            </div>

            <!-- Add/Edit User Form -->
            <?php if (isset($_GET['action']) && ($_GET['action'] === 'add' || $_GET['action'] === 'edit')): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><?php echo $_GET['action'] === 'add' ? 'Add New User' : 'Edit User'; ?></h2>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $_GET['action']; ?>">
                    <?php if ($edit_user): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" name="username" id="username" required value="<?php echo $edit_user ? htmlspecialchars($edit_user['username']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" name="full_name" id="full_name" required value="<?php echo $edit_user ? htmlspecialchars($edit_user['full_name']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select name="role" id="role" required>
                                <option value="">Select Role</option>
                                <option value="administrator" <?php echo ($edit_user && $edit_user['role'] === 'administrator') ? 'selected' : ''; ?>>Administrator</option>
                                <option value="teacher" <?php echo ($edit_user && $edit_user['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                                <option value="student" <?php echo ($edit_user && $edit_user['role'] === 'student') ? 'selected' : ''; ?>>Student</option>
                            </select>
                        </div>
                    </div>
                    
                    <?php if ($edit_user): ?>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" required>
                            <option value="active" <?php echo $edit_user['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $edit_user['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <?php else: ?>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" required>
                        <small>Minimum 6 characters</small>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <a href="users.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <?php echo $_GET['action'] === 'add' ? 'Add User' : 'Update User'; ?>
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <!-- Users Table -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Users List</h2>
                    <span>Total: <?php echo count($users); ?> users</span>
                </div>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $user['role'] === 'administrator' ? 'danger' : ($user['role'] === 'teacher' ? 'warning' : 'info'); ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 5px;">
                                        <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="changePassword(<?php echo $user['id']; ?>)" class="btn btn-info btn-sm">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to deactivate this user?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Change Password</h3>
                <button class="modal-close" onclick="closePasswordModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="id" id="password_user_id">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" id="new_password" required>
                    <small>Minimum 6 characters</small>
                </div>
                <div class="form-actions">
                    <button type="button" onclick="closePasswordModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function changePassword(userId) {
            document.getElementById('password_user_id').value = userId;
            document.getElementById('passwordModal').classList.add('show');
        }
        
        function closePasswordModal() {
            document.getElementById('passwordModal').classList.remove('show');
            document.getElementById('new_password').value = '';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('passwordModal');
            if (event.target === modal) {
                closePasswordModal();
            }
        }
    </script>
</body>
</html> 