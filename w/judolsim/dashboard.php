<?php
session_start();
require_once 'config.php';
require_once 'includes/Session.php';
require_once 'includes/Auth.php';
require_once 'includes/User.php';
require_once 'includes/GameManager.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$session = new Session();
$user_id = $session->get('user_id');
$gameManager = new GameManager();

$user_data = $gameManager->getUserById($user_id);
$stats = $gameManager->getUserStats($user_id);

// Calculate win rate
$total_games = $stats['total_wins'] + $stats['total_losses'];
$win_rate = $total_games > 0 ? ($stats['total_wins'] / $total_games) * 100 : 0;

// Recent activity
$recent_deposits = $gameManager->getRecentDeposits($user_id, 5);
$recent_purchases = $gameManager->getRecentPurchases($user_id, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-dice"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="deposit.php">
                            <i class="fas fa-money-bill-wave"></i> Deposit
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="shop.php">
                            <i class="fas fa-shopping-cart"></i> Shop
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="slot.php">
                            <i class="fas fa-dice"></i> Slot
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user_data['nama']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card"></i> Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="container mt-4">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="row">
                <div class="col-md-8">
                    <h1 class="display-5">Selamat Datang, <?php echo htmlspecialchars($user_data['nama']); ?>!</h1>
                    <p class="lead">Mainkan slot, beli chip, dan raih kemenangan besar!</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="user-id-badge">
                        <span class="badge bg-primary">ID: <?php echo $user_data['user_id']; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="stat-card bg-primary text-white">
                    <div class="stat-icon">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($user_data['saldo_cash'], 0, ',', '.'); ?></h3>
                        <p>Saldo Cash</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-success text-white">
                    <div class="stat-icon">
                        <i class="fas fa-poker-chip"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($user_data['saldo_chip'], 0, ',', '.'); ?></h3>
                        <p>Chip</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-warning text-dark">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($win_rate, 1); ?>%</h3>
                        <p>Win Rate</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-info text-white">
                    <div class="stat-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($user_data['rating_kecanduan'], 1); ?>/100</h3>
                        <p>Rating Kecanduan</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <a href="deposit.php" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-money-bill-wave fa-2x mb-2"></i><br>
                                    Deposit
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="shop.php" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-shopping-cart fa-2x mb-2"></i><br>
                                    Beli Chip
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="slot.php" class="btn btn-warning btn-lg w-100">
                                    <i class="fas fa-dice fa-2x mb-2"></i><br>
                                    Main Slot
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="profile.php" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-user fa-2x mb-2"></i><br>
                                    Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row mt-4">
            <!-- Recent Deposits -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Deposit Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_deposits)): ?>
                            <p class="text-muted">Belum ada deposit</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jumlah</th>
                                            <th>Metode</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_deposits as $deposit): ?>
                                            <tr>
                                                <td><?php echo date('d/m H:i', strtotime($deposit['created_at'])); ?></td>
                                                <td class="text-success">Rp <?php echo number_format($deposit['amount'], 0, ',', '.'); ?></td>
                                                <td><span class="badge bg-secondary"><?php echo $deposit['method']; ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Purchases -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Pembelian Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_purchases)): ?>
                            <p class="text-muted">Belum ada pembelian</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Paket</th>
                                            <th>Chip</th>
                                            <th>Harga</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_purchases as $purchase): ?>
                                            <tr>
                                                <td><?php echo $purchase['package_name']; ?></td>
                                                <td class="text-success">+<?php echo number_format($purchase['chips'], 0, ',', '.'); ?></td>
                                                <td class="text-danger">Rp <?php echo number_format($purchase['amount'], 0, ',', '.'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Game Stats -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Statistik Game</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center">
                                <div class="stat-item">
                                    <h2 class="text-primary"><?php echo $stats['total_spins']; ?></h2>
                                    <p class="text-muted">Total Spin</p>
                                </div>
                            </div>
                            <div class="col-md-3 text-center">
                                <div class="stat-item">
                                    <h2 class="text-success"><?php echo number_format($stats['total_wins'], 0, ',', '.'); ?></h2>
                                    <p class="text-muted">Total Menang</p>
                                </div>
                            </div>
                            <div class="col-md-3 text-center">
                                <div class="stat-item">
                                    <h2 class="text-danger"><?php echo number_format($stats['total_losses'], 0, ',', '.'); ?></h2>
                                    <p class="text-muted">Total Kalah</p>
                                </div>
                            </div>
                            <div class="col-md-3 text-center">
                                <div class="stat-item">
                                    <h2 class="text-warning"><?php echo number_format($stats['total_deposit'], 0, ',', '.'); ?></h2>
                                    <p class="text-muted">Total Deposit</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-3">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2024 <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0">
                        <i class="fas fa-envelope"></i> <?php echo ADMIN_EMAIL; ?>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>