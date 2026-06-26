<?php
// admin.php
require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/User.php';
require_once 'includes/GameManager.php';

// Admin authentication
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Check if trying to login
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        // Hardcoded admin credentials (change in production!)
        $admin_username = 'admin';
        $admin_password_hash = password_hash('Admin@123!', PASSWORD_DEFAULT);
        
        if ($username === $admin_username && password_verify($password, $admin_password_hash)) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
        } else {
            $error = "Invalid admin credentials!";
        }
    }
    
    // Show login form if not logged in
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - JudoL Simulator</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .login-container {
                background: rgba(255, 255, 255, 0.1);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.2);
                border-radius: 20px;
                padding: 40px;
                width: 100%;
                max-width: 400px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            }
            
            .login-header {
                text-align: center;
                margin-bottom: 30px;
            }
            
            .login-header h1 {
                color: #4CAF50;
                font-size: 28px;
                margin-bottom: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
            }
            
            .login-header p {
                color: rgba(255, 255, 255, 0.7);
            }
            
            .form-group {
                margin-bottom: 20px;
            }
            
            .form-control {
                width: 100%;
                padding: 15px;
                background: rgba(255, 255, 255, 0.1);
                border: 1px solid rgba(255, 255, 255, 0.3);
                border-radius: 8px;
                color: white;
                font-size: 16px;
            }
            
            .form-control::placeholder {
                color: rgba(255, 255, 255, 0.5);
            }
            
            .btn {
                width: 100%;
                padding: 15px;
                background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
                transition: all 0.3s;
            }
            
            .btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 20px rgba(76, 175, 80, 0.3);
            }
            
            .error-message {
                background: rgba(244, 67, 54, 0.2);
                border: 1px solid #f44336;
                color: #ffcccc;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
                text-align: center;
            }
            
            .warning-box {
                background: rgba(255, 152, 0, 0.1);
                border: 1px solid #ff9800;
                border-radius: 8px;
                padding: 15px;
                margin-top: 20px;
                font-size: 14px;
                color: rgba(255, 255, 255, 0.8);
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="login-header">
                <h1>🔐 Admin Panel</h1>
                <p>JudoL Simulator Management</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="text" name="username" class="form-control" 
                           placeholder="Admin Username" required>
                </div>
                
                <div class="form-group">
                    <input type="password" name="password" class="form-control" 
                           placeholder="Admin Password" required>
                </div>
                
                <button type="submit" name="admin_login" class="btn">
                    <i class="fas fa-sign-in-alt"></i> Login as Admin
                </button>
            </form>
            
            <div class="warning-box">
                <strong><i class="fas fa-exclamation-triangle"></i> PERINGATAN KEAMANAN:</strong>
                <p>Hanya untuk administrator yang berwenang. Akses tidak sah akan dilaporkan.</p>
            </div>
        </div>
        
        <script>
            // Add Font Awesome
            const fa = document.createElement('link');
            fa.rel = 'stylesheet';
            fa.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
            document.head.appendChild(fa);
        </script>
    </body>
    </html>
    <?php
    exit();
}

// User is logged in as admin
$db = new Database();
$user = new User();
$game = new GameManager();

// Get statistics
$total_users = $db->fetchOne("SELECT COUNT(*) as count FROM users")['count'];
$total_deposits = $db->fetchOne("SELECT SUM(amount) as total FROM deposit_history WHERE status = 'completed'")['total'] ?? 0;
$total_chips = $db->fetchOne("SELECT SUM(chip_balance) as total FROM users")['total'] ?? 0;
$total_games = $db->fetchOne("SELECT COUNT(*) as count FROM game_history")['count'];
$total_purchases = $db->fetchOne("SELECT COUNT(*) as count FROM purchase_history")['count'];

// Get recent activities
$recent_users = $db->fetchAll("SELECT * FROM users ORDER BY registration_date DESC LIMIT 10");
$recent_deposits = $db->fetchAll("SELECT dh.*, u.username, u.full_name FROM deposit_history dh JOIN users u ON dh.user_id = u.id ORDER BY deposit_time DESC LIMIT 10");
$recent_purchases = $db->fetchAll("SELECT ph.*, u.username, u.full_name FROM purchase_history ph JOIN users u ON ph.user_id = u.id ORDER BY purchase_time DESC LIMIT 10");
$recent_games = $db->fetchAll("SELECT gh.*, u.username FROM game_history gh JOIN users u ON gh.user_id = u.id ORDER BY game_time DESC LIMIT 10");

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_chips'])) {
        $user_id = $_POST['user_id'] ?? '';
        $chips = intval($_POST['chips'] ?? 0);
        
        if ($user_id && $chips > 0) {
            $sql = "UPDATE users SET chip_balance = chip_balance + ? WHERE id = ?";
            $db->query($sql, [$chips, $user_id]);
            $success = "Added $chips chips to user $user_id";
        }
    }
    
    if (isset($_POST['reset_user'])) {
        $user_id = $_POST['reset_user_id'] ?? '';
        
        if ($user_id) {
            $sql = "UPDATE users SET 
                    chip_balance = 0,
                    cash_balance = 0,
                    total_deposit = 0,
                    total_withdraw = 0,
                    total_win = 0,
                    total_loss = 0,
                    total_spins = 0,
                    addiction_rating = 0
                    WHERE id = ?";
            $db->query($sql, [$user_id]);
            $success = "User $user_id data has been reset";
        }
    }
    
    if (isset($_POST['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit();
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - JudoL Simulator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.css">
    <style>
        :root {
            --primary: #4CAF50;
            --secondary: #2196F3;
            --danger: #f44336;
            --warning: #ff9800;
            --dark: #1a1a2e;
            --light: #f8f9fa;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        .admin-header {
            background: var(--dark);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }
        
        .admin-header h1 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
        }
        
        .admin-nav {
            display: flex;
            gap: 15px;
        }
        
        .nav-btn {
            padding: 8px 16px;
            background: rgba(255,255,255,0.1);
            border: none;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
            cursor: pointer;
        }
        
        .nav-btn:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .main-container {
            margin-top: 70px;
            padding: 20px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            text-align: center;
            border-top: 4px solid var(--primary);
        }
        
        .stat-card.users { border-top-color: var(--primary); }
        .stat-card.deposits { border-top-color: var(--secondary); }
        .stat-card.chips { border-top-color: var(--warning); }
        .stat-card.games { border-top-color: var(--danger); }
        .stat-card.purchases { border-top-color: #9C27B0; }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
            color: var(--dark);
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 2px solid #eee;
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .data-table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary { background: var(--primary); color: white; }
        .btn-secondary { background: var(--secondary); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 10px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .chart-container {
            height: 300px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .admin-nav {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header">
        <h1><i class="fas fa-shield-alt"></i> Admin Dashboard</h1>
        <div class="admin-nav">
            <span>Welcome, <?php echo $_SESSION['admin_username']; ?></span>
            <form method="POST" style="display: inline;">
                <button type="submit" name="logout" class="nav-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </form>
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-container">
        <?php if (isset($success)): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card users">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-number"><?php echo number_format($total_users); ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card deposits">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-number">Rp <?php echo number_format($total_deposits, 0, ',', '.'); ?></div>
                <div class="stat-label">Total Deposits</div>
            </div>
            
            <div class="stat-card chips">
                <div class="stat-icon"><i class="fas fa-coins"></i></div>
                <div class="stat-number"><?php echo number_format($total_chips, 0, ',', '.'); ?></div>
                <div class="stat-label">Total Chips</div>
            </div>
            
            <div class="stat-card games">
                <div class="stat-icon"><i class="fas fa-dice"></i></div>
                <div class="stat-number"><?php echo number_format($total_games); ?></div>
                <div class="stat-label">Games Played</div>
            </div>
            
            <div class="stat-card purchases">
                <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                <div class="stat-number"><?php echo number_format($total_purchases); ?></div>
                <div class="stat-label">Chip Purchases</div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn btn-primary" onclick="openAddChipsModal()">
                <i class="fas fa-plus-circle"></i> Add Chips to User
            </button>
            <button class="btn btn-secondary" onclick="openResetModal()">
                <i class="fas fa-redo"></i> Reset User Data
            </button>
            <button class="btn btn-danger" onclick="openClearDataModal()">
                <i class="fas fa-trash"></i> Clear All Data
            </button>
        </div>

        <!-- Recent Users -->
        <div class="section">
            <h2 class="section-title"><i class="fas fa-users"></i> Recent Users</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Cash Balance</th>
                            <th>Chip Balance</th>
                            <th>Rating</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>Rp <?php echo number_format($user['cash_balance'], 0, ',', '.'); ?></td>
                            <td><?php echo number_format($user['chip_balance'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge <?php echo $user['addiction_rating'] > 70 ? 'badge-danger' : ($user['addiction_rating'] > 40 ? 'badge-warning' : 'badge-success'); ?>">
                                    <?php echo number_format($user['addiction_rating'], 1); ?>%
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($user['registration_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Deposits -->
        <div class="section">
            <h2 class="section-title"><i class="fas fa-money-bill-wave"></i> Recent Deposits</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_deposits as $deposit): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($deposit['username']); ?></strong><br>
                                <small><?php echo htmlspecialchars($deposit['full_name']); ?></small>
                            </td>
                            <td><strong>Rp <?php echo number_format($deposit['amount'], 0, ',', '.'); ?></strong></td>
                            <td><?php echo htmlspecialchars($deposit['payment_method']); ?></td>
                            <td>
                                <span class="badge badge-success">COMPLETED</span>
                            </td>
                            <td><?php echo date('H:i d/m/Y', strtotime($deposit['deposit_time'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Purchases -->
        <div class="section">
            <h2 class="section-title"><i class="fas fa-shopping-cart"></i> Recent Chip Purchases</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Chips</th>
                            <th>Bonus</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_purchases as $purchase): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($purchase['username']); ?></strong><br>
                                <small><?php echo htmlspecialchars($purchase['full_name']); ?></small>
                            </td>
                            <td><strong><?php echo htmlspecialchars($purchase['package_name']); ?></strong></td>
                            <td>Rp <?php echo number_format($purchase['amount'], 0, ',', '.'); ?></td>
                            <td><?php echo number_format($purchase['chips_received'], 0, ',', '.'); ?></td>
                            <td><?php echo number_format($purchase['bonus_chips'], 0, ',', '.'); ?></td>
                            <td><?php echo date('H:i d/m/Y', strtotime($purchase['purchase_time'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Games -->
        <div class="section">
            <h2 class="section-title"><i class="fas fa-dice"></i> Recent Games</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Game</th>
                            <th>Bet</th>
                            <th>Win</th>
                            <th>Result</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_games as $game): ?>
                        <?php 
                            $result = json_decode($game['result_data'], true);
                            $win_amount = $game['win_amount'];
                            $bet_amount = $game['bet_amount'];
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($game['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($game['game_type']); ?></td>
                            <td><?php echo number_format($bet_amount, 0, ',', '.'); ?></td>
                            <td>
                                <?php if ($win_amount > 0): ?>
                                    <span class="badge badge-success">+<?php echo number_format($win_amount, 0, ',', '.'); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-danger">-<?php echo number_format($bet_amount, 0, ',', '.'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (isset($result['result'])): ?>
                                    <?php echo implode(' ', $result['result']); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('H:i d/m/Y', strtotime($game['game_time'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <div id="addChipsModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 20px;"><i class="fas fa-plus-circle"></i> Add Chips to User</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>User ID:</label>
                    <input type="text" name="user_id" class="form-control" required 
                           placeholder="Enter User ID (e.g., USER12345)">
                </div>
                <div class="form-group">
                    <label>Chips Amount:</label>
                    <input type="number" name="chips" class="form-control" required 
                           min="1" max="10000000" placeholder="Enter chip amount">
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="add_chips" class="btn btn-primary">
                        <i class="fas fa-check"></i> Add Chips
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addChipsModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="resetModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 20px;"><i class="fas fa-redo"></i> Reset User Data</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>User ID:</label>
                    <input type="text" name="reset_user_id" class="form-control" required 
                           placeholder="Enter User ID to reset">
                </div>
                <div class="warning-box" style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <strong><i class="fas fa-exclamation-triangle"></i> WARNING:</strong>
                    <p>This will reset all user data including balances, history, and statistics. This action cannot be undone!</p>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-exclamation-triangle"></i> Confirm Reset
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('resetModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="clearDataModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-bottom: 20px;"><i class="fas fa-trash"></i> Clear All Data</h2>
            <div class="warning-box" style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 20px; border-radius: 5px; margin-bottom: 20px;">
                <strong><i class="fas fa-skull-crossbones"></i> DANGER ZONE:</strong>
                <p style="margin-top: 10px;">This will delete ALL data from the database including:</p>
                <ul style="margin: 10px 0 10px 20px;">
                    <li>All user accounts</li>
                    <li>All transaction history</li>
                    <li>All game history</li>
                    <li>All chip purchases</li>
                </ul>
                <p><strong>This action is irreversible! Make sure you have backups.</strong></p>
            </div>
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn btn-danger" onclick="confirmClearData()">
                    <i class="fas fa-bomb"></i> NUKLEAR OPTION - CLEAR ALL
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('clearDataModal')">
                    <i class="fas fa-times"></i> CANCEL - I CHANGED MY MIND
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script>
        // Modal functions
        function openAddChipsModal() {
            document.getElementById('addChipsModal').style.display = 'flex';
        }
        
        function openResetModal() {
            document.getElementById('resetModal').style.display = 'flex';
        }
        
        function openClearDataModal() {
            document.getElementById('clearDataModal').style.display = 'flex';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        function confirmClearData() {
            if (confirm('🚨 ARE YOU ABSOLUTELY SURE?\n\nThis will DELETE EVERYTHING!\n\nType "DELETE ALL" to confirm:')) {
                const confirmation = prompt('Type "DELETE ALL" to confirm:');
                if (confirmation === 'DELETE ALL') {
                    // AJAX call to clear data
                    fetch('api.php?action=clear_all_data&admin_key=<?php echo md5("admin123"); ?>')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('All data cleared successfully!');
                                location.reload();
                            } else {
                                alert('Error: ' + data.message);
                            }
                        })
                        .catch(error => {
                            alert('Error: ' + error);
                        });
                }
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
        
        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            // Example chart - you can add more charts here
            const ctx = document.createElement('canvas');
            ctx.id = 'usersChart';
            document.querySelector('.stats-grid').after(ctx);
            
            // Fetch data for chart (you can implement this)
            // const chart = new Chart(ctx, {...});
        });
    </script>
</body>
</html>