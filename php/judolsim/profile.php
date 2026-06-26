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
$message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_profile') {
        $nama = trim($_POST['nama'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        
        if (empty($nama) || empty($no_hp)) {
            $message = '<div class="alert alert-danger">Nama dan No HP tidak boleh kosong!</div>';
        } else {
            if (User::updateProfile($user_id, ['nama' => $nama, 'no_hp' => $no_hp])) {
                $message = '<div class="alert alert-success">Profil berhasil diperbarui!</div>';
                $user_data = $gameManager->getUserById($user_id); // Refresh data
            } else {
                $message = '<div class="alert alert-danger">Gagal memperbarui profil.</div>';
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $message = '<div class="alert alert-danger">Semua field password harus diisi!</div>';
        } elseif ($new_password !== $confirm_password) {
            $message = '<div class="alert alert-danger">Password baru tidak cocok!</div>';
        } elseif (strlen($new_password) < 4) {
            $message = '<div class="alert alert-danger">Password minimal 4 karakter!</div>';
        } else {
            if (User::changePassword($user_id, $current_password, $new_password)) {
                $message = '<div class="alert alert-success">Password berhasil diubah!</div>';
            } else {
                $message = '<div class="alert alert-danger">Password saat ini salah!</div>';
            }
        }
    }
}

// Calculate win rate
$total_games = $stats['total_wins'] + $stats['total_losses'];
$win_rate = $total_games > 0 ? ($stats['total_wins'] / $total_games) * 100 : 0;

// Get recent activities
$recent_deposits = $gameManager->getRecentDeposits($user_id, 5);
$recent_purchases = $gameManager->getRecentPurchases($user_id, 5);
$recent_games = $gameManager->getRecentGames($user_id, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #0f3460, #1a1a2e);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #e94560, #ffd700);
        }
        .avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #e94560, #ff6b8b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            margin: 0 auto 20px;
            border: 5px solid rgba(255, 255, 255, 0.2);
        }
        .stat-badge {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 10px 15px;
            margin: 5px;
            display: inline-block;
        }
        .tab-content {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 0 0 15px 15px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-top: none;
        }
        .nav-tabs {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .nav-tabs .nav-link {
            color: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-bottom: none;
            border-radius: 10px 10px 0 0;
            margin-right: 5px;
        }
        .nav-tabs .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .activity-item {
            padding: 10px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: background 0.3s;
        }
        .activity-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
        .deposit-icon { background: rgba(40, 167, 69, 0.2); color: #28a745; }
        .purchase-icon { background: rgba(0, 123, 255, 0.2); color: #007bff; }
        .game-icon { background: rgba(255, 193, 7, 0.2); color: #ffc107; }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .strength-0 { width: 0%; background: #dc3545; }
        .strength-1 { width: 25%; background: #dc3545; }
        .strength-2 { width: 50%; background: #ffc107; }
        .strength-3 { width: 75%; background: #28a745; }
        .strength-4 { width: 100%; background: #28a745; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Profile Content -->
    <div class="container mt-4">
        <?php echo $message; ?>
        
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <div class="avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="col-md-9">
                    <h1 class="display-5 mb-2"><?php echo htmlspecialchars($user_data['nama']); ?></h1>
                    <div class="mb-3">
                        <span class="badge bg-primary me-2">
                            <i class="fas fa-id-card"></i> <?php echo $user_data['user_id']; ?>
                        </span>
                        <span class="badge bg-success me-2">
                            <i class="fas fa-phone"></i> <?php echo $user_data['no_hp']; ?>
                        </span>
                        <?php if ($user_data['is_vip']): ?>
                            <span class="badge bg-warning">
                                <i class="fas fa-crown"></i> VIP MEMBER
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="stat-badge">
                                <small class="text-muted">Member Since</small><br>
                                <strong><?php echo date('d M Y', strtotime($user_data['tanggal_daftar'])); ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-badge">
                                <small class="text-muted">Last Login</small><br>
                                <strong><?php echo date('d M Y H:i', strtotime($user_data['last_login'])); ?></strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-badge">
                                <small class="text-muted">Status</small><br>
                                <strong class="text-success">ACTIVE</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs" id="profileTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="stats-tab" data-bs-toggle="tab" data-bs-target="#stats" type="button">
                    <i class="fas fa-chart-bar"></i> Statistik
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="edit-tab" data-bs-toggle="tab" data-bs-target="#edit" type="button">
                    <i class="fas fa-edit"></i> Edit Profil
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button">
                    <i class="fas fa-lock"></i> Ganti Password
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button">
                    <i class="fas fa-history"></i> Aktivitas
                </button>
            </li>
        </ul>

        <div class="tab-content" id="profileTabContent">
            <!-- Stats Tab -->
            <div class="tab-pane fade show active" id="stats" role="tabpanel">
                <div class="row">
                    <!-- Balance Stats -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-wallet"></i> Saldo</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <h6 class="text-muted">Cash</h6>
                                        <h3 class="text-success">Rp <?php echo number_format($user_data['saldo_cash'], 0, ',', '.'); ?></h3>
                                    </div>
                                    <div class="col-6">
                                        <h6 class="text-muted">Chip</h6>
                                        <h3 class="text-warning"><?php echo number_format($user_data['saldo_chip'], 0, ',', '.'); ?></h3>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <h6 class="text-muted">Total Deposit</h6>
                                        <h5>Rp <?php echo number_format($user_data['total_deposit'], 0, ',', '.'); ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <h6 class="text-muted">Total Withdraw</h6>
                                        <h5>Rp <?php echo number_format($user_data['total_withdraw'], 0, ',', '.'); ?></h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Game Stats -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-gamepad"></i> Statistik Game</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <h6 class="text-muted">Total Spin</h6>
                                        <h3><?php echo number_format($stats['total_spins'], 0, ',', '.'); ?></h3>
                                    </div>
                                    <div class="col-4">
                                        <h6 class="text-muted">Win Rate</h6>
                                        <h3 class="<?php echo $win_rate >= 50 ? 'text-success' : 'text-warning'; ?>">
                                            <?php echo number_format($win_rate, 1); ?>%
                                        </h3>
                                    </div>
                                    <div class="col-4">
                                        <h6 class="text-muted">Rating</h6>
                                        <h3 class="text-info"><?php echo number_format($user_data['rating_kecanduan'], 1); ?>/100</h3>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-6">
                                        <h6 class="text-muted">Total Menang</h6>
                                        <h5 class="text-success"><?php echo number_format($stats['total_wins'], 0, ',', '.'); ?></h5>
                                    </div>
                                    <div class="col-6">
                                        <h6 class="text-muted">Total Kalah</h6>
                                        <h5 class="text-danger"><?php echo number_format($stats['total_losses'], 0, ',', '.'); ?></h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Addiction Rating -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="fas fa-fire"></i> Rating Kecanduan</h5>
                            </div>
                            <div class="card-body">
                                <div class="progress mb-3" style="height: 30px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" 
                                         role="progressbar" 
                                         style="width: <?php echo min($user_data['rating_kecanduan'], 100); ?>%">
                                        <?php echo number_format($user_data['rating_kecanduan'], 1); ?>%
                                    </div>
                                </div>
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <div class="<?php echo $user_data['rating_kecanduan'] < 30 ? 'text-success fw-bold' : 'text-muted'; ?>">
                                            <i class="fas fa-smile fa-2x"></i><br>
                                            <small>Santai (0-30)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="<?php echo $user_data['rating_kecanduan'] >= 30 && $user_data['rating_kecanduan'] < 60 ? 'text-warning fw-bold' : 'text-muted'; ?>">
                                            <i class="fas fa-meh fa-2x"></i><br>
                                            <small>Biasa (31-60)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="<?php echo $user_data['rating_kecanduan'] >= 60 && $user_data['rating_kecanduan'] < 90 ? 'text-warning fw-bold' : 'text-muted'; ?>">
                                            <i class="fas fa-frown fa-2x"></i><br>
                                            <small>Tinggi (61-90)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="<?php echo $user_data['rating_kecanduan'] >= 90 ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                            <i class="fas fa-exclamation-triangle fa-2x"></i><br>
                                            <small>Bahaya (91-100)</small>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($user_data['rating_kecanduan'] >= 70): ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Peringatan:</strong> Rating kecanduan Anda tinggi. Pertimbangkan untuk beristirahat sejenak.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile Tab -->
            <div class="tab-pane fade" id="edit" role="tabpanel">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="fas fa-user-edit"></i> Informasi Profil</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="profile.php">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">User ID</label>
                                        <input type="text" class="form-control" value="<?php echo $user_data['user_id']; ?>" readonly>
                                        <small class="text-muted">User ID tidak dapat diubah</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" class="form-control" name="nama" value="<?php echo htmlspecialchars($user_data['nama']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Nomor HP *</label>
                                        <input type="tel" class="form-control" name="no_hp" value="<?php echo htmlspecialchars($user_data['no_hp']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Daftar</label>
                                        <input type="text" class="form-control" value="<?php echo date('d F Y H:i', strtotime($user_data['tanggal_daftar'])); ?>" readonly>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="fas fa-shield-alt"></i> Keamanan Akun</h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    Untuk keamanan akun Anda:
                                    <ul class="mb-0 mt-2">
                                        <li>Jangan bagikan password Anda</li>
                                        <li>Gunakan password yang kuat</li>
                                        <li>Logout setelah selesai bermain</li>
                                        <li>Laporkan aktivitas mencurigakan</li>
                                    </ul>
                                </div>
                                
                                <div class="list-group">
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <span><i class="fas fa-sign-in-alt"></i> Login Terakhir</span>
                                            <span class="text-muted"><?php echo date('d/m/Y H:i', strtotime($user_data['last_login'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <span><i class="fas fa-calendar"></i> Tanggal Daftar</span>
                                            <span class="text-muted"><?php echo date('d/m/Y', strtotime($user_data['tanggal_daftar'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <span><i class="fas fa-spinner"></i> Total Spin</span>
                                            <span class="text-muted"><?php echo number_format($stats['total_spins'], 0, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Change Password Tab -->
            <div class="tab-pane fade" id="password" role="tabpanel">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-danger text-white">
                                <h5 class="mb-0"><i class="fas fa-lock"></i> Ganti Password</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="profile.php" id="passwordForm">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Password Saat Ini *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                                            <button class="btn btn-outline-secondary" type="button" id="toggleCurrentPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Password Baru *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="newPassword" name="new_password" required
                                                   oninput="checkPasswordStrength(this.value)">
                                            <button class="btn btn-outline-secondary" type="button" id="toggleNewPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div class="password-strength mt-2" id="passwordStrength"></div>
                                        <small class="text-muted">Password minimal 4 karakter</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Konfirmasi Password Baru *</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                                            <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                        <div id="passwordMatch" class="mt-2"></div>
                                    </div>
                                    
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Setelah mengganti password, Anda akan logout dari semua perangkat.
                                    </div>
                                    
                                    <button type="submit" class="btn btn-danger w-100" id="submitPasswordBtn" disabled>
                                        <i class="fas fa-key"></i> Ganti Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Tab -->
            <div class="tab-pane fade" id="activity" role="tabpanel">
                <div class="row">
                    <!-- Recent Deposits -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="fas fa-money-bill-wave"></i> Deposit Terakhir</h6>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_deposits)): ?>
                                    <div class="activity-item">
                                        <p class="text-muted mb-0 text-center">Tidak ada deposit</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($recent_deposits as $deposit): ?>
                                        <div class="activity-item d-flex">
                                            <div class="activity-icon deposit-icon">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between">
                                                    <strong>Deposit</strong>
                                                    <small class="text-muted"><?php echo date('H:i', strtotime($deposit['created_at'])); ?></small>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <span class="text-success">Rp <?php echo number_format($deposit['amount'], 0, ',', '.'); ?></span>
                                                    <small><?php echo $deposit['method']; ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Purchases -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="fas fa-shopping-cart"></i> Pembelian Terakhir</h6>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_purchases)): ?>
                                    <div class="activity-item">
                                        <p class="text-muted mb-0 text-center">Tidak ada pembelian</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($recent_purchases as $purchase): ?>
                                        <div class="activity-item d-flex">
                                            <div class="activity-icon purchase-icon">
                                                <i class="fas fa-shopping-cart"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between">
                                                    <strong><?php echo $purchase['package_name']; ?></strong>
                                                    <small class="text-muted"><?php echo date('H:i', strtotime($purchase['created_at'])); ?></small>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <span class="text-warning">+<?php echo number_format($purchase['chips'] + $purchase['bonus'], 0, ',', '.'); ?> chip</span>
                                                    <small class="text-danger">Rp <?php echo number_format($purchase['amount'], 0, ',', '.'); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Games -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0"><i class="fas fa-dice"></i> Game Terakhir</h6>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_games)): ?>
                                    <div class="activity-item">
                                        <p class="text-muted mb-0 text-center">Tidak ada game</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($recent_games as $game): ?>
                                        <div class="activity-item d-flex">
                                            <div class="activity-icon game-icon">
                                                <?php 
                                                $reels = json_decode($game['reels'], true);
                                                echo is_array($reels) ? $reels[0] : '🎰';
                                                ?>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between">
                                                    <strong>Slot Machine</strong>
                                                    <small class="text-muted"><?php echo date('H:i', strtotime($game['created_at'])); ?></small>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <span class="<?php echo $game['win_amount'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                                        <?php echo $game['win_amount'] > 0 ? '+' . number_format($game['win_amount'], 0, ',', '.') : '-' . number_format($game['bet_amount'], 0, ',', '.'); ?>
                                                    </span>
                                                    <small>Bet: <?php echo number_format($game['bet_amount'], 0, ',', '.'); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Export Data -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h6 class="mb-0"><i class="fas fa-download"></i> Export Data</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Unduh data aktivitas Anda:</p>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <a href="api.php?path=user/history&type=games&format=csv" class="btn btn-outline-info w-100">
                                    <i class="fas fa-file-csv"></i> Game History (CSV)
                                </a>
                            </div>
                            <div class="col-md-4 mb-2">
                                <a href="api.php?path=user/history&type=deposits&format=csv" class="btn btn-outline-success w-100">
                                    <i class="fas fa-file-csv"></i> Deposit History (CSV)
                                </a>
                            </div>
                            <div class="col-md-4 mb-2">
                                <a href="api.php?path=user/history&type=purchases&format=csv" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-file-csv"></i> Purchase History (CSV)
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle
        document.getElementById('toggleCurrentPassword').addEventListener('click', function() {
            const input = document.getElementById('currentPassword');
            const icon = this.querySelector('i');
            togglePasswordVisibility(input, icon);
        });
        
        document.getElementById('toggleNewPassword').addEventListener('click', function() {
            const input = document.getElementById('newPassword');
            const icon = this.querySelector('i');
            togglePasswordVisibility(input, icon);
        });
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const input = document.getElementById('confirmPassword');
            const icon = this.querySelector('i');
            togglePasswordVisibility(input, icon);
        });
        
        function togglePasswordVisibility(input, icon) {
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            const strengthBar = document.getElementById('passwordStrength');
            
            if (password.length >= 4) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'password-strength strength-' + Math.min(strength, 4);
            
            // Check password match
            checkPasswordMatch();
        }
        
        // Password match checker
        function checkPasswordMatch() {
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const matchDiv = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitPasswordBtn');
            
            if (newPassword && confirmPassword) {
                if (newPassword === confirmPassword) {
                    matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Password cocok</span>';
                    submitBtn.disabled = false;
                } else {
                    matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times"></i> Password tidak cocok</span>';
                    submitBtn.disabled = true;
                }
            } else {
                matchDiv.innerHTML = '';
                submitBtn.disabled = true;
            }
        }
        
        // Initialize
        document.getElementById('confirmPassword').addEventListener('input', checkPasswordMatch);
        
        // Form validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (!currentPassword || !newPassword || !confirmPassword) {
                e.preventDefault();
                alert('Semua field password harus diisi!');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Password baru tidak cocok!');
                return;
            }
            
            if (newPassword.length < 4) {
                e.preventDefault();
                alert('Password minimal 4 karakter!');
                return;
            }
            
            if (!confirm('Anda yakin ingin mengganti password?')) {
                e.preventDefault();
            }
        });
        
        // Tab persistence
        document.addEventListener('DOMContentLoaded', function() {
            const activeTab = localStorage.getItem('activeProfileTab');
            if (activeTab) {
                const tab = document.querySelector(`[data-bs-target="#${activeTab}"]`);
                if (tab) {
                    new bootstrap.Tab(tab).show();
                }
            }
            
            // Save active tab
            const tabEls = document.querySelectorAll('button[data-bs-toggle="tab"]');
            tabEls.forEach(tab => {
                tab.addEventListener('shown.bs.tab', function(e) {
                    localStorage.setItem('activeProfileTab', e.target.getAttribute('data-bs-target').substring(1));
                });
            });
        });
    </script>
</body>
</html>