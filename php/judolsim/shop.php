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
$message = '';

// Purchase processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['package'])) {
    $package = $_POST['package'];
    
    // Package definitions
    $packages = [
        'BRONZE' => ['name' => 'Paket Bronze', 'price' => 10000, 'chips' => 10000, 'bonus' => 0],
        'SILVER' => ['name' => 'Paket Silver', 'price' => 50000, 'chips' => 55000, 'bonus' => 5000],
        'GOLD' => ['name' => 'Paket Gold', 'price' => 100000, 'chips' => 120000, 'bonus' => 20000],
        'PLATINUM' => ['name' => 'Paket Platinum', 'price' => 500000, 'chips' => 650000, 'bonus' => 150000],
        'DIAMOND' => ['name' => 'Paket Diamond', 'price' => 1000000, 'chips' => 1500000, 'bonus' => 500000]
    ];
    
    if (isset($packages[$package])) {
        $pkg = $packages[$package];
        
        // Check balance
        if ($user_data['saldo_cash'] >= $pkg['price']) {
            // Process purchase
            if ($gameManager->purchaseChips($user_id, $pkg['price'], $pkg['chips'], $pkg['bonus'], $pkg['name'])) {
                $total_chips = $pkg['chips'] + $pkg['bonus'];
                
                // Random bonus for large purchases
                $extra_bonus = 0;
                if ($pkg['price'] >= 500000) {
                    $extra_bonus = rand(10000, 50000);
                    $gameManager->addChips($user_id, $extra_bonus);
                    $total_chips += $extra_bonus;
                }
                
                $message = '<div class="alert alert-success">
                    <h4><i class="fas fa-check-circle"></i> Pembelian Berhasil!</h4>
                    <p><strong>Paket:</strong> ' . $pkg['name'] . '</p>
                    <p><strong>Chip:</strong> +' . number_format($total_chips, 0, ',', '.') . '</p>';
                
                if ($pkg['bonus'] > 0) {
                    $message .= '<p><strong>Bonus:</strong> +' . number_format($pkg['bonus'], 0, ',', '.') . '</p>';
                }
                
                if ($extra_bonus > 0) {
                    $message .= '<p><strong>Bonus Kejutan:</strong> +' . number_format($extra_bonus, 0, ',', '.') . '</p>';
                }
                
                $message .= '<p><strong>Harga per chip:</strong> Rp ' . number_format($pkg['price'] / $total_chips, 2, ',', '.') . '</p>
                </div>';
                
                // Refresh user data
                $user_data = $gameManager->getUserById($user_id);
            } else {
                $message = '<div class="alert alert-danger">Pembelian gagal. Silakan coba lagi.</div>';
            }
        } else {
            $needed = $pkg['price'] - $user_data['saldo_cash'];
            $message = '<div class="alert alert-danger">
                <h4><i class="fas fa-exclamation-circle"></i> Saldo Tidak Cukup!</h4>
                <p>Butuh: Rp ' . number_format($pkg['price'], 0, ',', '.') . '</p>
                <p>Saldo Anda: Rp ' . number_format($user_data['saldo_cash'], 0, ',', '.') . '</p>
                <p>Kurang: Rp ' . number_format($needed, 0, ',', '.') . '</p>
                <a href="deposit.php" class="btn btn-warning btn-sm">Deposit Sekarang</a>
            </div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Chip - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/shop.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .package-card {
            transition: transform 0.3s, box-shadow 0.3s;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .package-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .package-header {
            padding: 20px;
            color: white;
            text-align: center;
        }
        .bronze { background: linear-gradient(135deg, #CD7F32, #A0522D); }
        .silver { background: linear-gradient(135deg, #C0C0C0, #808080); }
        .gold { background: linear-gradient(135deg, #FFD700, #DAA520); }
        .platinum { background: linear-gradient(135deg, #E5E4E2, #B9B9B9); }
        .diamond { background: linear-gradient(135deg, #B9F2FF, #3299CC); }
        .price-tag {
            font-size: 1.8rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .chip-count {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .best-value {
            position: absolute;
            top: 10px;
            right: -30px;
            background: #ff4444;
            color: white;
            padding: 5px 30px;
            transform: rotate(45deg);
            font-weight: bold;
            font-size: 0.8rem;
        }
        .package-features {
            list-style: none;
            padding: 0;
        }
        .package-features li {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .package-features li:last-child {
            border-bottom: none;
        }
        .package-features i {
            color: #28a745;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Shop Content -->
    <div class="container mt-4">
        <!-- Balance Info -->
        <div class="balance-card mb-4">
            <div class="row">
                <div class="col-md-8">
                    <h2><i class="fas fa-store"></i> Toko Chip</h2>
                    <p class="lead">Beli chip dengan harga terbaik dan dapatkan bonus!</p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="balance-info p-3 bg-dark text-white rounded">
                        <h5><i class="fas fa-wallet"></i> Saldo Cash</h5>
                        <h3 class="text-success">Rp <?php echo number_format($user_data['saldo_cash'], 0, ',', '.'); ?></h3>
                        <h5><i class="fas fa-poker-chip"></i> Saldo Chip</h5>
                        <h3 class="text-warning"><?php echo number_format($user_data['saldo_chip'], 0, ',', '.'); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <?php echo $message; ?>

        <!-- Packages -->
        <div class="row">
            <!-- Bronze Package -->
            <div class="col-lg-4 col-md-6">
                <div class="package-card">
                    <div class="best-value d-none">TERMURAH</div>
                    <div class="package-header bronze">
                        <h3><i class="fas fa-crown"></i> BRONZE</h3>
                        <div class="price-tag">Rp 10.000</div>
                    </div>
                    <div class="package-body p-4">
                        <div class="text-center mb-4">
                            <div class="chip-count text-success">10.000</div>
                            <small>Chip</small>
                        </div>
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Chip Dasar: 10.000</li>
                            <li><i class="fas fa-gift"></i> Bonus: 0</li>
                            <li><i class="fas fa-tag"></i> Per Chip: Rp 1,00</li>
                            <li><i class="fas fa-bolt"></i> Instant Delivery</li>
                        </ul>
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="package" value="BRONZE">
                            <button type="submit" class="btn btn-bronze w-100 btn-lg" 
                                    <?php echo ($user_data['saldo_cash'] < 10000) ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> 
                                <?php echo ($user_data['saldo_cash'] >= 10000) ? 'BELI SEKARANG' : 'SALDO TIDAK CUKUP'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Silver Package -->
            <div class="col-lg-4 col-md-6">
                <div class="package-card">
                    <div class="package-header silver">
                        <h3><i class="fas fa-crown"></i> SILVER</h3>
                        <div class="price-tag">Rp 50.000</div>
                    </div>
                    <div class="package-body p-4">
                        <div class="text-center mb-4">
                            <div class="chip-count text-success">60.000</div>
                            <small>Chip (55.000 + 5.000 bonus)</small>
                        </div>
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Chip Dasar: 55.000</li>
                            <li><i class="fas fa-gift"></i> Bonus: 5.000</li>
                            <li><i class="fas fa-tag"></i> Per Chip: Rp 0,83</li>
                            <li><i class="fas fa-bolt"></i> Instant Delivery</li>
                            <li><i class="fas fa-star"></i> Nilai 16% lebih baik</li>
                        </ul>
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="package" value="SILVER">
                            <button type="submit" class="btn btn-silver w-100 btn-lg"
                                    <?php echo ($user_data['saldo_cash'] < 50000) ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> 
                                <?php echo ($user_data['saldo_cash'] >= 50000) ? 'BELI SEKARANG' : 'SALDO TIDAK CUKUP'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Gold Package -->
            <div class="col-lg-4 col-md-6">
                <div class="package-card">
                    <div class="package-header gold">
                        <h3><i class="fas fa-crown"></i> GOLD</h3>
                        <div class="price-tag">Rp 100.000</div>
                    </div>
                    <div class="package-body p-4">
                        <div class="text-center mb-4">
                            <div class="chip-count text-success">140.000</div>
                            <small>Chip (120.000 + 20.000 bonus)</small>
                        </div>
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Chip Dasar: 120.000</li>
                            <li><i class="fas fa-gift"></i> Bonus: 20.000</li>
                            <li><i class="fas fa-tag"></i> Per Chip: Rp 0,71</li>
                            <li><i class="fas fa-bolt"></i> Instant Delivery</li>
                            <li><i class="fas fa-star"></i> Nilai 29% lebih baik</li>
                        </ul>
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="package" value="GOLD">
                            <button type="submit" class="btn btn-gold w-100 btn-lg"
                                    <?php echo ($user_data['saldo_cash'] < 100000) ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> 
                                <?php echo ($user_data['saldo_cash'] >= 100000) ? 'BELI SEKARANG' : 'SALDO TIDAK CUKUP'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Platinum Package -->
            <div class="col-lg-4 col-md-6">
                <div class="package-card">
                    <div class="best-value">POPULER</div>
                    <div class="package-header platinum">
                        <h3><i class="fas fa-crown"></i> PLATINUM</h3>
                        <div class="price-tag">Rp 500.000</div>
                    </div>
                    <div class="package-body p-4">
                        <div class="text-center mb-4">
                            <div class="chip-count text-success">800.000</div>
                            <small>Chip (650.000 + 150.000 bonus)</small>
                        </div>
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Chip Dasar: 650.000</li>
                            <li><i class="fas fa-gift"></i> Bonus: 150.000</li>
                            <li><i class="fas fa-tag"></i> Per Chip: Rp 0,62</li>
                            <li><i class="fas fa-bolt"></i> Instant Delivery</li>
                            <li><i class="fas fa-star"></i> Nilai 38% lebih baik</li>
                            <li><i class="fas fa-gem"></i> Bonus Kejutan!</li>
                        </ul>
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="package" value="PLATINUM">
                            <button type="submit" class="btn btn-platinum w-100 btn-lg"
                                    <?php echo ($user_data['saldo_cash'] < 500000) ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> 
                                <?php echo ($user_data['saldo_cash'] >= 500000) ? 'BELI SEKARANG' : 'SALDO TIDAK CUKUP'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Diamond Package -->
            <div class="col-lg-4 col-md-6">
                <div class="package-card">
                    <div class="best-value">TERBAIK</div>
                    <div class="package-header diamond">
                        <h3><i class="fas fa-crown"></i> DIAMOND</h3>
                        <div class="price-tag">Rp 1.000.000</div>
                    </div>
                    <div class="package-body p-4">
                        <div class="text-center mb-4">
                            <div class="chip-count text-success">2.000.000</div>
                            <small>Chip (1.500.000 + 500.000 bonus)</small>
                        </div>
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Chip Dasar: 1.500.000</li>
                            <li><i class="fas fa-gift"></i> Bonus: 500.000</li>
                            <li><i class="fas fa-tag"></i> Per Chip: Rp 0,50</li>
                            <li><i class="fas fa-bolt"></i> Instant Delivery</li>
                            <li><i class="fas fa-star"></i> Nilai 50% lebih baik</li>
                            <li><i class="fas fa-gem"></i> Bonus Kejutan Besar!</li>
                            <li><i class="fas fa-trophy"></i> VIP Priority</li>
                        </ul>
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="package" value="DIAMOND">
                            <button type="submit" class="btn btn-diamond w-100 btn-lg"
                                    <?php echo ($user_data['saldo_cash'] < 1000000) ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-cart"></i> 
                                <?php echo ($user_data['saldo_cash'] >= 1000000) ? 'BELI SEKARANG' : 'SALDO TIDAK CUKUP'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Custom Package -->
            <div class="col-lg-4 col-md-6">
                <div class="package-card border">
                    <div class="package-header bg-secondary">
                        <h3><i class="fas fa-sliders-h"></i> CUSTOM</h3>
                    </div>
                    <div class="package-body p-4">
                        <div class="text-center mb-4">
                            <i class="fas fa-cogs fa-3x text-primary"></i>
                        </div>
                        <p>Ingin jumlah khusus? Hubungi kami untuk paket custom dengan harga spesial!</p>
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Jumlah sesuai kebutuhan</li>
                            <li><i class="fas fa-percentage"></i> Bonus lebih besar</li>
                            <li><i class="fas fa-headset"></i> 24/7 Support</li>
                            <li><i class="fas fa-user-tie"></i> Personal Service</li>
                        </ul>
                        <a href="contact.php" class="btn btn-outline-primary w-100 btn-lg mt-3">
                            <i class="fas fa-envelope"></i> HUBUNGI KAMI
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchase History -->
        <div class="card mt-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-history"></i> Riwayat Pembelian</h5>
            </div>
            <div class="card-body">
                <?php
                $purchases = $gameManager->getRecentPurchases($user_id, 10);
                if (empty($purchases)): ?>
                    <p class="text-muted">Belum ada riwayat pembelian</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Paket</th>
                                    <th>Chip</th>
                                    <th>Bonus</th>
                                    <th>Total</th>
                                    <th>Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($purchases as $purchase): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($purchase['created_at'])); ?></td>
                                        <td><span class="badge bg-primary"><?php echo $purchase['package_name']; ?></span></td>
                                        <td class="text-success">+<?php echo number_format($purchase['chips'], 0, ',', '.'); ?></td>
                                        <td class="text-warning">+<?php echo number_format($purchase['bonus'], 0, ',', '.'); ?></td>
                                        <td><strong><?php echo number_format($purchase['chips'] + $purchase['bonus'], 0, ',', '.'); ?></strong></td>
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

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <script>
        // Add animation to purchase buttons
        document.querySelectorAll('form[method="POST"] button[type="submit"]').forEach(button => {
            button.addEventListener('click', function(e) {
                if (this.disabled) {
                    e.preventDefault();
                    alert('Saldo tidak cukup! Silakan deposit terlebih dahulu.');
                    return;
                }
                
                const packageName = this.closest('form').querySelector('input[name="package"]').value;
                const packageMap = {
                    'BRONZE': 'Paket Bronze (Rp 10.000)',
                    'SILVER': 'Paket Silver (Rp 50.000)',
                    'GOLD': 'Paket Gold (Rp 100.000)',
                    'PLATINUM': 'Paket Platinum (Rp 500.000)',
                    'DIAMOND': 'Paket Diamond (Rp 1.000.000)'
                };
                
                if (!confirm(`Konfirmasi pembelian ${packageMap[packageName]}?`)) {
                    e.preventDefault();
                } else {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                    this.disabled = true;
                }
            });
        });
    </script>
</body>
</html>