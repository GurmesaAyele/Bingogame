<?php
session_start();
require 'includes/db.php';

// Check if user is logged in and has the correct role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'system_owner') {
    header('Location: login.php');
    exit;
}

// Initialize message variables
$message = '';
$message_type = '';

// Fetch dashboard statistics - UPDATED FOR YOUR DATABASE STRUCTURE
try {
    $stats = [];
    // Changed from 'user' to 'bingo_owner' to match your database
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'bingo_owner'")->fetchColumn();
    $stats['active_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND role = 'bingo_owner'")->fetchColumn();
    $stats['total_games'] = $pdo->query("SELECT COUNT(*) FROM games")->fetchColumn();
    $stats['total_revenue'] = $pdo->query("SELECT COALESCE(SUM(system_cut), 0) FROM games WHERE status = 'completed'")->fetchColumn();
} catch (PDOException $e) {
    $message = "Error fetching statistics: " . $e->getMessage();
    $message_type = "error";
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['register_user'])) {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        
        try {
            // UPDATED: Using 'bingo_owner' instead of 'user'
            $stmt = $pdo->prepare("INSERT INTO users (username, password, phone, address, role, status, package_balance) VALUES (?, ?, ?, ?, 'bingo_owner', 'active', 0)");
            $stmt->execute([$username, $password, $phone, $address]);
            $message = "User registered successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error registering user: " . $e->getMessage();
            $message_type = "error";
        }
    }
    
    if (isset($_POST['recharge_user'])) {
        $user_id = $_POST['user_id'];
        $amount = $_POST['amount'];
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET package_balance = package_balance + ? WHERE id = ?");
            $stmt->execute([$amount, $user_id]);
            
            // Check if package_history table exists, if not create it
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS package_history (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT,
                    amount DECIMAL(10,2),
                    type ENUM('recharge', 'purchase', 'refund'),
                    description TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            $stmt = $pdo->prepare("INSERT INTO package_history (user_id, amount, type, description) VALUES (?, ?, 'recharge', 'Admin recharge')");
            $stmt->execute([$user_id, $amount]);
            
            $message = "User recharged successfully! Amount: " . number_format($amount, 2) . " Birr";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error recharging user: " . $e->getMessage();
            $message_type = "error";
        }
    }
    
    if (isset($_POST['update_user_status'])) {
        $user_id = $_POST['user_id'];
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$status, $user_id]);
            $message = "User status updated successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error updating user status: " . $e->getMessage();
            $message_type = "error";
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "User deleted successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error deleting user: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Fetch all users for registered lists - UPDATED FOR YOUR DATABASE STRUCTURE
try {
    // Changed from 'user' to 'bingo_owner' to match your database
    $users = $pdo->query("SELECT * FROM users WHERE role = 'bingo_owner' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Check what users are fetched
    error_log("Fetched " . count($users) . " users from database");
    
} catch (PDOException $e) {
    $users = [];
    $message = "Error fetching users: " . $e->getMessage();
    $message_type = "error";
}

// Fetch game history with table creation if needed
try {
    // Check if games table exists, if not create it
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS games (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255),
            ticket_price DECIMAL(10,2),
            tickets_sold INT DEFAULT 0,
            system_cut DECIMAL(10,2) DEFAULT 0,
            status ENUM('pending', 'active', 'completed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Check if game_numbers table exists, if not create it
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS game_numbers (
            id INT PRIMARY KEY AUTO_INCREMENT,
            game_id INT,
            number INT,
            called_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $games = $pdo->query("
        SELECT 
            g.id,
            g.name,
            g.ticket_price,
            g.tickets_sold,
            g.system_cut,
            g.status,
            g.created_at,
            COUNT(gn.id) as numbers_drawn,
            (g.tickets_sold * g.ticket_price) as total_revenue,
            (g.tickets_sold * g.ticket_price - g.system_cut) as winner_payout
        FROM games g 
        LEFT JOIN game_numbers gn ON g.id = gn.game_id 
        GROUP BY g.id, g.name, g.ticket_price, g.tickets_sold, g.system_cut, g.status, g.created_at
        ORDER BY g.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $games = [];
}

// Fetch package history for updated packages section
try {
    $package_history = $pdo->query("
        SELECT 
            ph.*, 
            u.username,
            u.phone
        FROM package_history ph 
        JOIN users u ON ph.user_id = u.id 
        ORDER BY ph.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $package_history = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bingo System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Bingo Admin</h2>
            <p>System Owner Panel</p>
        </div>
        <div class="sidebar-menu">
            <a href="#dashboard" class="menu-item active" data-target="dashboard">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="#register-users" class="menu-item" data-target="register-users">
                <i class="fas fa-user-plus"></i>
                <span>Register Users</span>
            </a>
            <a href="#game-history" class="menu-item" data-target="game-history">
                <i class="fas fa-history"></i>
                <span>Game History</span>
            </a>
            <a href="#registered-lists" class="menu-item" data-target="registered-lists">
                <i class="fas fa-users"></i>
                <span>Registered Lists</span>
            </a>
            <a href="#recharge-users" class="menu-item" data-target="recharge-users">
                <i class="fas fa-wallet"></i>
                <span>Recharge Users</span>
            </a>
            <a href="#updated-packages" class="menu-item" data-target="updated-packages">
                <i class="fas fa-box"></i>
                <span>Updated Packages</span>
            </a>
            <a href="logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-header">
            <h1>Admin Dashboard</h1>
            <div class="user-info">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['username'], 0, 2)) ?>
                </div>
                <span>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
            </div>
        </div>

        <div class="content-area">
            <!-- Display Messages -->
            <?php if ($message): ?>
                <div class="alert <?= $message_type === 'success' ? 'alert-success' : 'alert-error' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Dashboard Section -->
            <div id="dashboard" class="content-section active">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['total_users'] ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['active_users'] ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['total_games'] ?></div>
                        <div class="stat-label">Total Games</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= number_format($stats['total_revenue'], 2) ?></div>
                        <div class="stat-label">Total Revenue (Birr)</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Recent Activity</h3>
                    </div>
                    <div class="card-body">
                        <p>Welcome to the Bingo System Admin Dashboard. Use the sidebar to navigate through different sections.</p>
                        <p><strong>Quick Stats:</strong></p>
                        <ul>
                            <li>Total Registered Users: <?= $stats['total_users'] ?></li>
                            <li>Active Users: <?= $stats['active_users'] ?></li>
                            <li>Total Games Played: <?= $stats['total_games'] ?></li>
                            <li>System Revenue: <?= number_format($stats['total_revenue'], 2) ?> Birr</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Register Users Section -->
            <div id="register-users" class="content-section">
                <div class="card">
                    <div class="card-header">
                        <h3>Register New User</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                            </div>
                            <button type="submit" name="register_user" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i> Register User
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Game History Section -->
            <div id="game-history" class="content-section">
                <div class="card">
                    <div class="card-header">
                        <h3>Game History</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($games)): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Game ID</th>
                                            <th>Game Name</th>
                                            <th>Numbers Drawn</th>
                                            <th>Ticket Price</th>
                                            <th>Tickets Sold</th>
                                            <th>Total Revenue</th>
                                            <th>System Cut</th>
                                            <th>Winner Payout</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($games as $game): ?>
                                        <tr>
                                            <td>#<?= $game['id'] ?></td>
                                            <td><?= htmlspecialchars($game['name']) ?></td>
                                            <td><?= $game['numbers_drawn'] ?></td>
                                            <td><?= number_format($game['ticket_price'], 2) ?> Birr</td>
                                            <td><?= $game['tickets_sold'] ?></td>
                                            <td><?= number_format($game['total_revenue'], 2) ?> Birr</td>
                                            <td><?= number_format($game['system_cut'], 2) ?> Birr</td>
                                            <td><?= number_format($game['winner_payout'], 2) ?> Birr</td>
                                            <td>
                                                <span class="status-badge <?= $game['status'] === 'completed' ? 'status-completed' : ($game['status'] === 'active' ? 'status-active' : 'status-pending') ?>">
                                                    <?= ucfirst($game['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M j, Y', strtotime($game['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-error">
                                No games found in the database.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Registered Lists Section -->
            <div id="registered-lists" class="content-section">
                <div class="card">
                    <div class="card-header">
                        <h3>Registered Users</h3>
                    </div>
                    <div class="card-body">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="userSearch" placeholder="Search by username, phone, or address...">
                        </div>
                        <div class="table-responsive">
                            <table class="table" id="usersTable">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Phone</th>
                                        <th>Address</th>
                                        <th>Status</th>
                                        <th>Package Balance</th>
                                        <th>Registered Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($users as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                        <td><?= htmlspecialchars($user['phone']) ?></td>
                                        <td><?= htmlspecialchars($user['address']) ?></td>
                                        <td>
                                            <span class="status-badge <?= $user['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                                                <?= ucfirst($user['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= number_format($user['package_balance'] ?? 0, 2) ?> Birr</td>
                                        <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                        <td>
                                            <button class="action-btn action-edit" onclick="editUser(<?= $user['id'] ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="action-btn action-toggle" onclick="toggleUserStatus(<?= $user['id'] ?>, '<?= $user['status'] ?>')">
                                                <i class="fas fa-power-off"></i>
                                            </button>
                                            <button class="action-btn action-delete" onclick="deleteUser(<?= $user['id'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recharge Users Section -->
            <div id="recharge-users" class="content-section">
                <div class="card">
                    <div class="card-header">
                        <h3>Recharge User Packages</h3>
                        <p class="text-muted">Select a user from the list below to recharge their package</p>
                    </div>
                    <div class="card-body">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="rechargeSearch" placeholder="Search users to recharge...">
                        </div>
                        <div class="table-responsive">
                            <table class="table" id="rechargeTable">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Phone</th>
                                        <th>Current Balance</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($users as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['username']) ?></td>
                                        <td><?= htmlspecialchars($user['phone']) ?></td>
                                        <td><?= number_format($user['package_balance'] ?? 0, 2) ?> Birr</td>
                                        <td>
                                            <span class="status-badge <?= $user['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                                                <?= ucfirst($user['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <button class="btn btn-primary btn-sm" onclick="openRechargeModal(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>', <?= $user['package_balance'] ?? 0 ?>)">
                                                    <i class="fas fa-wallet"></i> Recharge
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-secondary btn-sm" disabled>
                                                    <i class="fas fa-ban"></i> Inactive
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Updated Packages Section -->
            <div id="updated-packages" class="content-section">
                <div class="card">
                    <div class="card-header">
                        <h3>Package Updates History</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($package_history)): ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Phone</th>
                                            <th>Amount</th>
                                            <th>Type</th>
                                            <th>Description</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($package_history as $history): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($history['username']) ?></td>
                                            <td><?= htmlspecialchars($history['phone']) ?></td>
                                            <td><?= number_format($history['amount'], 2) ?> Birr</td>
                                            <td>
                                                <span class="status-badge <?= $history['type'] === 'recharge' ? 'status-active' : 'status-warning' ?>">
                                                    <?= ucfirst($history['type']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($history['description']) ?></td>
                                            <td><?= date('M j, Y H:i', strtotime($history['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-error">
                                No package history found.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recharge Modal -->
    <div id="rechargeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Recharge User Package</h3>
                <button class="close">&times;</button>
            </div>
            <form method="POST" id="rechargeForm">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="rechargeUserId">
                    <div class="form-group">
                        <label for="usernameDisplay">Username</label>
                        <input type="text" class="form-control" id="usernameDisplay" readonly>
                    </div>
                    <div class="form-group">
                        <label for="currentBalance">Current Balance</label>
                        <input type="text" class="form-control" id="currentBalance" readonly>
                    </div>
                    <div class="form-group">
                        <label for="amount">Recharge Amount (Birr)</label>
                        <input type="number" class="form-control" id="amount" name="amount" min="1" step="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeRechargeModal()">Cancel</button>
                    <button type="submit" name="recharge_user" class="btn btn-primary">Update Balance</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Initialize page - show dashboard by default
        document.addEventListener('DOMContentLoaded', function() {
            // Hide all sections first
            document.querySelectorAll('.content-section').forEach(section => {
                section.style.display = 'none';
            });
            
            // Show dashboard by default
            const dashboardSection = document.getElementById('dashboard');
            if (dashboardSection) {
                dashboardSection.style.display = 'block';
                dashboardSection.classList.add('active');
            }
            
            // Set dashboard as active in sidebar
            document.querySelectorAll('.menu-item').forEach(item => {
                item.classList.remove('active');
                if (item.getAttribute('data-target') === 'dashboard') {
                    item.classList.add('active');
                }
            });
        });

        // Navigation
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('data-target');
                if (!targetId) {
                    // Handle logout link
                    if (this.getAttribute('href') === 'logout.php') {
                        window.location.href = 'logout.php';
                    }
                    return;
                }
                
                // Remove active class from all items and sections
                document.querySelectorAll('.menu-item').forEach(i => i.classList.remove('active'));
                document.querySelectorAll('.content-section').forEach(section => {
                    section.style.display = 'none';
                    section.classList.remove('active');
                });
                
                // Add active class to clicked item
                this.classList.add('active');
                
                // Show corresponding section
                const targetSection = document.getElementById(targetId);
                if (targetSection) {
                    targetSection.style.display = 'block';
                    setTimeout(() => {
                        targetSection.classList.add('active');
                    }, 10);
                }
            });
        });

        // Search functionality for registered lists
        const userSearch = document.getElementById('userSearch');
        if (userSearch) {
            userSearch.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const rows = document.querySelectorAll('#usersTable tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        }

        // Search functionality for recharge users
        const rechargeSearch = document.getElementById('rechargeSearch');
        if (rechargeSearch) {
            rechargeSearch.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                const rows = document.querySelectorAll('#rechargeTable tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        }

        // Recharge Modal
        function openRechargeModal(userId, username, currentBalance) {
            document.getElementById('rechargeUserId').value = userId;
            document.getElementById('usernameDisplay').value = username;
            document.getElementById('currentBalance').value = currentBalance.toFixed(2) + ' Birr';
            document.getElementById('rechargeModal').style.display = 'flex';
        }

        function closeRechargeModal() {
            document.getElementById('rechargeModal').style.display = 'none';
            document.getElementById('rechargeForm').reset();
        }

        // Close modal when clicking outside
        document.getElementById('rechargeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRechargeModal();
            }
        });

        document.querySelector('.close').addEventListener('click', closeRechargeModal);

        // User management functions
        function editUser(userId) {
            alert('Edit functionality for user ID: ' + userId + ' would be implemented here.');
            // In a real application, you would open an edit modal or redirect to an edit page
        }

        function toggleUserStatus(userId, currentStatus) {
            if (confirm('Are you sure you want to ' + (currentStatus === 'active' ? 'deactivate' : 'activate') + ' this user?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                
                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = currentStatus === 'active' ? 'inactive' : 'active';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'update_user_status';
                actionInput.value = '1';
                
                form.appendChild(userIdInput);
                form.appendChild(statusInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                
                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'delete_user';
                actionInput.value = '1';
                
                form.appendChild(userIdInput);
                form.appendChild(actionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>