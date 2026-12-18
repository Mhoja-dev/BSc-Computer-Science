<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once '../db_connect.php';
// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
// Allow only administrators
$currentRole = strtolower(trim($_SESSION['role'] ?? ''));
if (!in_array($currentRole, ['admin', 'administrator'], true)) {
    die("Access denied. Administrator only.");
}
// Search users
$search = trim($_GET['search'] ?? '');
$query = $pdo->prepare("
    SELECT
        user_id,
        username,
        email,
        role,
        is_active,
        created_at
    FROM users
    WHERE username LIKE :search_username
       OR email LIKE :search_email
       OR role LIKE :search_role
    ORDER BY user_id DESC
");
$searchTerm = '%' . $search . '%';
$query->execute([
    ':search_username' => $searchTerm,
    ':search_email' => $searchTerm,
    ':search_role' => $searchTerm
]);
$users = $query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f5fb;
            color: #172554;
        }
        .container {
            max-width: 1200px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }
        .top-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }
        h2 {
            margin: 0;
            color: #172554;
        }
        .back-btn {
            background: #5635a5;
            color: white;
            padding: 10px 16px;
            text-decoration: none;
            border-radius: 6px;
        }
        .top-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.add-user-btn {
    background: #172554;
    color: white;
    padding: 10px 16px;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
    border: 1px solid #8b5cf6;
    transition: 0.3s;
}
.add-user-btn:hover {
    background: #5635a5;
}
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-form input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        .search-form button {
            background: #172554;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }
        th {
            background: #172554;
            color: white;
            padding: 14px;
            text-align: left;
        }
        td {
            padding: 13px;
            border-bottom: 1px solid #eee;
        }
        tr:nth-child(even) {
            background: #f7f5fc;
        }
        .active {
            color: green;
            font-weight: bold;
        }
        .inactive {
            color: red;
            font-weight: bold;
        }
        .empty {
            text-align: center;
            padding: 25px;
        }
        .edit-btn {
    display: inline-block;
    background: #5635a5;
    color: white;
    padding: 8px 14px;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
    font-weight: bold;
}
.edit-btn:hover {
    background: #392174;
}
.deactivate-btn {
    background: #dc3545;
    color: white;
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
}
.deactivate-btn:hover {
    background: #a71d2a;
}
.inactive-label {
    color: #777;
    font-size: 13px;
    font-weight: bold;
}
.activate-btn {
    background: #198754;
    color: white;
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
}
.activate-btn:hover {
    background: #146c43;
}
    </style>
</head>
<body>
<div class="container">
    <div class="top-section">
    <h2>User Management</h2>
    <div class="top-actions">
        <a href="add_user.php" class="add-user-btn">
            + Add New User
        </a>
        <a href="../dashboard.php" class="back-btn">
            Back to Dashboard
        </a>
    </div>
</div>
    <p>Manage hospital system users and their accounts.</p>
    <form method="GET" class="search-form">
        <input
            type="text"
            name="search"
            placeholder="Search by username,email or role..."
            value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
        >
        <button type="submit">Search</button>
    </form>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Email Address</th>
                    <th>Role</th>
                    <th>Account Status</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars((string)$user['user_id']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($user['username']); ?>
                            </td>
                            <td>
                            <?php echo htmlspecialchars($user['email'] ?? 'Not provided'); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($user['role']); ?>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="active">Active</span>
                                <?php else: ?>
                                    <span class="inactive">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($user['created_at']); ?>
                            </td>
                            <td>
    <a href="edit_user.php?user_id=<?php echo (int)$user['user_id']; ?>"
       class="edit-btn">
        Edit
    </a>
    <?php if ((int)$user['is_active'] === 1): ?>
        <form action="deactivate_user.php"
              method="POST"
              style="display:inline;"
              onsubmit="return confirm('Are you sure you want to deactivate this user account?');">
            <input type="hidden"
                   name="user_id"
                   value="<?php echo (int)$user['user_id']; ?>">
            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="deactivate-btn">
                Deactivate
            </button>
        </form>
        <?php else: ?>
    <form action="activate_user.php"
          method="POST"
          style="display:inline;"
          onsubmit="return confirm('Are you sure you want to activate this user account?');">
        <input type="hidden"
               name="user_id"
               value="<?php echo (int)$user['user_id']; ?>">
        <input type="hidden"
               name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="activate-btn">
            Activate
        </button>
    </form>
<?php endif; ?>
</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No users found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>