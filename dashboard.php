<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'];
$page = $_GET['page'] ?? 'overview';

// 1. DYNAMIC STATS
try {
    $total_items = $pdo->query("SELECT count(*) FROM items WHERE status = 'Active'")->fetchColumn();
    $pending_items = $pdo->query("SELECT count(*) FROM items WHERE is_approved = 0 AND status = 'Active'")->fetchColumn();
    $total_users = $pdo->query("SELECT count(*) FROM users WHERE status = 'Active'")->fetchColumn();
} catch (Exception $e) {
    $total_items = 0; $pending_items = 0; $total_users = 0;
}

// 2. SECURITY HASHING
function secure_hash($id) {
    return hash('sha256', $id . "MY_SECRET_SALT_2026");
}

function is_active($current_page, $link_page) {
    return $current_page === $link_page ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>IMS PRO | <?php echo $role; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <aside class="sidebar">
        <div class="logo">
            <i class="fas fa-warehouse"></i> <span>IMS PRO</span>
        </div>
        <nav class="nav-menu">
            <p class="menu-label">Main Menu</p>
            <a href="dashboard.php?page=overview" class="nav-link <?php echo is_active($page, 'overview'); ?>">
                <i class="fas fa-chart-line"></i> Overview
            </a>
            
            <a href="dashboard.php?page=inventory" class="nav-link <?php echo is_active($page, 'inventory'); ?>">
                <i class="fas fa-boxes-stacked"></i> Inventory List
            </a>

            <?php if ($role == 'Admin' || $role == 'Regular'): ?>
                <a href="dashboard.php?page=add_item" class="nav-link <?php echo is_active($page, 'add_item'); ?>">
                    <i class="fas fa-plus-circle"></i> Add New Item
                </a>
            <?php endif; ?>

            <?php if ($role == 'Admin'): ?>
                <p class="menu-label">Administration</p>
                <a href="dashboard.php?page=approvals" class="nav-link <?php echo is_active($page, 'approvals'); ?>">
                    <i class="fas fa-check-double"></i> Approve Items
                    <?php if($pending_items > 0): ?><span class="notif-pill"><?php echo $pending_items; ?></span><?php endif; ?>
                </a>
                <a href="dashboard.php?page=manage_users" class="nav-link <?php echo is_active($page, 'manage_users'); ?>">
                    <i class="fas fa-users-gear"></i> Manage Users
                </a>
                <a href="dashboard.php?page=restore_vault" class="nav-link <?php echo is_active($page, 'restore_vault'); ?>">
                    <i class="fas fa-trash-arrow-up"></i> Restore Items
                </a>
            <?php endif; ?>

            <?php if ($role == 'Super Admin'): ?>
                <p class="menu-label">System Control</p>
                <a href="dashboard.php?page=manage_admins" class="nav-link <?php echo is_active($page, 'manage_admins'); ?>">
                    <i class="fas fa-user-shield"></i> Admin Control
                </a>
            <?php endif; ?>

            <a href="logout.php" class="nav-link logout-btn" onclick="return confirm('Sigurado ka bang gusto mong mag-logout?')">
                <i class="fas fa-right-from-bracket"></i> Logout
            </a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="top-nav">
            <div class="search-box">
                <form action="dashboard.php" method="GET" style="display: flex; align-items: center; width: 100%;">
                    <input type="hidden" name="page" value="inventory">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search item or user...">
                </form>
            </div>
            <div class="profile-section">
                <div class="profile-info">
                    <p class="u-name"><?php echo $username; ?></p>
                    <p class="u-role"><?php echo $role; ?></p>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?php echo $username; ?>&background=6366f1&color=fff" alt="Avatar">
            </div>
        </header>

        <div class="wrapper">
            <?php if ($page == 'overview') : ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon purple-bg"><i class="fas fa-box"></i></div>
                        <div class="stat-text"><h3><?php echo $total_items; ?></h3><p>Total Items</p></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange-bg"><i class="fas fa-clock-rotate-left"></i></div>
                        <div class="stat-text"><h3><?php echo $pending_items; ?></h3><p>Pending Approval</p></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green-bg"><i class="fas fa-user-check"></i></div>
                        <div class="stat-text"><h3><?php echo $total_users; ?></h3><p>Active Users</p></div>
                    </div>
                </div>

                <div class="table-section">
                    <div class="table-header">
                        <h2>Recent Activity</h2>
                        <a href="dashboard.php?page=inventory" class="text-link" style="font-weight: 700;">View Full List <i class="fas fa-arrow-right" style="font-size: 0.7rem;"></i></a>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Quantity</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM items WHERE status = 'Active' ORDER BY id DESC LIMIT 5");
                            while ($row = $stmt->fetch()) {
                                $badgeClass = ($row['is_approved'] == 1) ? 'badge-success' : 'badge-warning';
                                $statusText = ($row['is_approved'] == 1) ? 'Approved' : 'Pending';
                                echo "<tr>
                                        <td style='font-weight: 600;'>{$row['item_name']}</td>
                                        <td>{$row['quantity']}</td>
                                        <td><span class='badge {$badgeClass}'>{$statusText}</span></td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'inventory'): ?>
                <div class="table-section">
                    <div class="table-header">
                        <h2>Inventory Management</h2>
                        <?php if($role == 'Admin' || $role == 'Regular'): ?>
                            <a href="dashboard.php?page=add_item" class="btn-primary"><i class="fas fa-plus"></i> Add New Item</a>
                        <?php endif; ?>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Quantity</th>
                                <th>Status</th>
                                <?php if($role == 'Admin'): ?><th>Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM items WHERE status = 'Active'");
                            while ($row = $stmt->fetch()) {
                                $badgeClass = ($row['is_approved'] == 1) ? 'badge-success' : 'badge-warning';
                                $statusText = ($row['is_approved'] == 1) ? 'Approved' : 'Pending';
                                echo "<tr>
                                        <td style='font-weight: 600;'>{$row['item_name']}</td>
                                        <td>{$row['quantity']}</td>
                                        <td><span class='badge {$badgeClass}'>{$statusText}</span></td>";
                                if($role == 'Admin') {
                                    echo "<td>
                                            <a href='edit_item.php?id={$row['id']}' class='action-btn edit' title='Update Item Information'><i class='fas fa-pen-to-square'></i></a>
                                            <a href='process_action.php?action=archive&id={$row['id']}' class='action-btn delete' title='Move to Archive' onclick=\"return confirm('Sigurado ka bang i-archive ang item na ito?')\"><i class='fas fa-box-archive'></i></a>
                                          </td>";
                                }
                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'add_item' && ($role == 'Admin' || $role == 'Regular')): ?>
                <div class="table-section" style="max-width: 600px; margin: 0 auto;">
                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 1.5rem;">
                         <a href="dashboard.php?page=inventory" style="color: var(--text-main); font-size: 1.2rem;"><i class="fas fa-arrow-left"></i></a>
                         <h2 style="margin: 0;">Add New Inventory Item</h2>
                    </div>
                    <p style="color: var(--text-gray); margin-bottom: 2rem; background: #fef9c3; padding: 10px; border-radius: 8px; font-size: 0.85rem; border-left: 4px solid #f59e0b;">
                        <i class="fas fa-circle-info"></i> Note: Ang mga item na idadagdag ay kailangan munang i-approve ng Admin bago lumabas sa public list.
                    </p>
                    <form action="process_item.php" method="POST">
                        <div class="input-group" style="margin-bottom: 1.5rem;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Item Name</label>
                            <input type="text" name="item_name" required placeholder="Halimbawa: Neon Underglow Kit" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px;">
                        </div>
                        <div class="input-group" style="margin-bottom: 2rem;">
                            <label style="display: block; font-weight: 600; margin-bottom: 8px;">Quantity</label>
                            <input type="number" name="quantity" required placeholder="0" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 10px;">
                        </div>
                        <button type="submit" class="btn-primary" style="width: 100%; padding: 15px; font-size: 1rem; display: flex; justify-content: center; gap: 10px; align-items: center;">
                            <i class="fas fa-paper-plane"></i> Submit for Approval
                        </button>
                    </form>
                </div>

            <?php elseif ($page == 'manage_users' && $role == 'Admin'): ?>
                <div class="table-section">
                    <div class="table-header">
                        <h2>User Management</h2>
                        <a href="dashboard.php?page=add_user" class="btn-primary"><i class="fas fa-user-plus"></i> Add Regular User</a>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM users WHERE status = 'Active' AND role != 'Super Admin'");
                            while ($row = $stmt->fetch()) {
                                echo "<tr>
                                        <td style='font-weight: 600;'>{$row['username']}</td>
                                        <td><span style='background: #f3f4f6; padding: 4px 8px; border-radius: 6px; font-size: 0.8rem;'>{$row['role']}</span></td>
                                        <td>
                                            <a href='process_action.php?action=reset_user&id={$row['id']}' class='action-btn password' title='Reset Password'><i class='fas fa-lock-open'></i></a>
                                            <a href='process_action.php?action=archive_user&id={$row['id']}' class='action-btn delete' title='Archive User' onclick=\"return confirm('Archive this user?')\"><i class='fas fa-user-slash'></i></a>
                                        </td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'manage_admins' && $role == 'Super Admin'): ?>
                <div class="table-section">
                    <div class="table-header">
                        <h2>Admin Account Control</h2>
                        <a href="dashboard.php?page=add_admin" class="btn-primary"><i class="fas fa-shield-plus"></i> Create New Admin</a>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Admin User</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM users WHERE role = 'Admin'");
                            while ($row = $stmt->fetch()) {
                                $statusBadge = ($row['status'] == 'Active') ? 'badge-success' : 'badge-warning';
                                echo "<tr>
                                        <td style='font-weight: 600;'>{$row['username']}</td>
                                        <td><span class='badge {$statusBadge}'>{$row['status']}</span></td>
                                        <td>
                                            <a href='process_action.php?action=reset_admin&id={$row['id']}' class='action-btn password' title='Reset Admin Password'><i class='fas fa-key-skeleton'></i></a>
                                            <a href='process_action.php?action=archive_admin&id={$row['id']}' class='action-btn delete' title='Remove Admin Permissions' onclick=\"return confirm('Sigurado ka bang tatanggalin ang Admin account na ito?')\"><i class='fas fa-user-xmark'></i></a>
                                        </td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'approvals' && $role == 'Admin'): ?>
                <div class="table-section">
                    <div class="table-header"><h2><i class="fas fa-clipboard-check" style="color: var(--accent);"></i> Pending Item Approvals</h2></div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Qty</th>
                                <th>Added By</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM items WHERE is_approved = 0 AND status = 'Active'");
                            while ($row = $stmt->fetch()) {
                                echo "<tr>
                                        <td style='font-weight: 600;'>{$row['item_name']}</td>
                                        <td>{$row['quantity']}</td>
                                        <td>{$row['added_by']}</td>
                                        <td style='text-align: right;'>
                                            <a href='process_approve.php?id={$row['id']}' class='btn-primary' style='padding: 8px 20px; font-size: 0.8rem; background: #10b981; border: none; display: inline-flex; align-items: center; gap: 8px;'>
                                                <i class='fas fa-check'></i> Approve
                                            </a>
                                        </td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($page == 'restore_vault' && $role == 'Admin'): ?>
                <div class="table-section">
                    <div class="table-header"><h2><i class="fas fa-box-open" style="color: #f59e0b;"></i> Restore Archived Items</h2></div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>Archive Date</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM items WHERE status = 'Archived'");
                            while ($row = $stmt->fetch()) {
                                echo "<tr>
                                        <td style='font-weight: 600;'>{$row['item_name']}</td>
                                        <td>Archived</td>
                                        <td style='text-align: right;'>
                                            <a href='process_action.php?action=restore&id={$row['id']}' class='btn-primary' style='padding: 8px 20px; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 8px;'>
                                                <i class='fas fa-rotate-left'></i> Restore Item
                                            </a>
                                        </td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>