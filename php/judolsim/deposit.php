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

// Deposit processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (int) $_POST['amount'];
    $method = $_POST['method'];
    
    // Validation
    if ($amount < MIN_DEPOSIT) {
        $message = '<div class="alert alert-danger">Minimum deposit Rp ' . number_format(MIN_DEPOSIT, 0, ',', '.') . '</div>';
    } elseif ($amount > MAX_DEPOSIT) {
        $message = '<div class="alert alert-danger">Maksimum deposit Rp ' . number_format(MAX_DEPOSIT, 0, ',', '.') . '</div>';
    } else {
        // Process deposit
        if ($gameManager->processDeposit($user_id, $amount, $method)) {
            $message = '<div class="alert alert-success">Deposit berhasil! Rp ' . number_format($amount, 0, ',', '.') . ' telah ditambahkan ke saldo Anda.</div>';
            
            // Welcome bonus for first deposit
            $deposit_count = $gameManager->getDepositCount($user_id);
            if ($deposit_count == 1) {
                $gameManager->addChips($user_id, WELCOME_BONUS);
                $message .= '<div class="alert alert-info">🎁 Bonus Selamat Datang! +' . number_format(WELCOME_BONUS, 0, ',', '.') . ' chips!</div>';
            }
            
            // Refresh user data
            $user_data = $gameManager->getUserById($user_id);
        } else {
            $message = '<div class="alert alert-danger">Deposit gagal. Silakan coba lagi.</div>';
        }
    }
}

// Payment methods
$payment_methods = [
    'GOPAY' => 'GoPay',
    'OVO' => 'OVO',
    'DANA' => 'DANA',
    'BCA' => 'Bank BCA',
    'BRI' => 'Bank BRI',
    'MANDIRI' => 'Bank Mandiri',
    'PULSA' => 'Pulsa',
    'SHOPEEPAY' => 'ShopeePay'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Deposit Content -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-money-bill-wave"></i> Deposit Uang</h4>
                    </div>
                    <div class="card-body">
                        <!-- User Balance -->
                        <div class="balance-info mb-4 p-3 bg-light rounded">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5><i class="fas fa-wallet text-primary"></i> Saldo Cash</h5>
                                    <h3 class="text-success">Rp <?php echo number_format($user_data['saldo_cash'], 0, ',', '.'); ?></h3>
                                </div>
                                <div class="col-md-6">
                                    <h5><i class="fas fa-poker-chip text-success"></i> Saldo Chip</h5>
                                    <h3 class="text-primary"><?php echo number_format($user_data['saldo_chip'], 0, ',', '.'); ?></h3>
                                </div>
                            </div>
                        </div>

                        <?php echo $message; ?>

                        <form method="POST" action="deposit.php">
                            <!-- Amount Selection -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Jumlah Deposit</label>
                                <div class="row">
                                    <?php
                                    $amounts = [10000, 50000, 100000, 250000, 500000, 1000000];
                                    foreach ($amounts as $amt): ?>
                                        <div class="col-4 mb-3">
                                            <input type="radio" class="btn-check" name="amount" id="amount<?php echo $amt; ?>" value="<?php echo $amt; ?>" required>
                                            <label class="btn btn-outline-primary w-100" for="amount<?php echo $amt; ?>">
                                                Rp <?php echo number_format($amt, 0, ',', '.'); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Custom Amount -->
                                <div class="mt-3">
                                    <label for="customAmount" class="form-label">Atau masukkan jumlah lain:</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="customAmount" name="custom_amount" 
                                               min="<?php echo MIN_DEPOSIT; ?>" max="<?php echo MAX_DEPOSIT; ?>"
                                               placeholder="Masukkan jumlah...">
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Metode Pembayaran</label>
                                <div class="row">
                                    <?php $i = 0; foreach ($payment_methods as $value => $label): ?>
                                        <div class="col-md-4 mb-3">
                                            <input type="radio" class="btn-check" name="method" id="method<?php echo $value; ?>" value="<?php echo $value; ?>" required>
                                            <label class="btn btn-outline-success w-100 payment-method" for="method<?php echo $value; ?>">
                                                <i class="fas fa-<?php echo strtolower($value); ?> fa-2x mb-2"></i><br>
                                                <?php echo $label; ?>
                                            </label>
                                        </div>
                                    <?php $i++; endforeach; ?>
                                </div>
                            </div>

                            <!-- Terms -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        Saya setuju dengan <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">syarat dan ketentuan</a>
                                    </label>
                                </div>
                            </div>

                            <!-- Buttons -->
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-check-circle"></i> Konfirmasi Deposit
                                </button>
                                <a href="dashboard.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Recent Deposits -->
                <div class="card mt-4">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Riwayat Deposit</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $deposits = $gameManager->getRecentDeposits($user_id, 10);
                        if (empty($deposits)): ?>
                            <p class="text-muted">Belum ada riwayat deposit</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Metode</th>
                                            <th>Jumlah</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($deposits as $deposit): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($deposit['created_at'])); ?></td>
                                                <td><span class="badge bg-secondary"><?php echo $deposit['method']; ?></span></td>
                                                <td class="text-success fw-bold">Rp <?php echo number_format($deposit['amount'], 0, ',', '.'); ?></td>
                                                <td><span class="badge bg-success">Success</span></td>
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
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Syarat dan Ketentuan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>Ketentuan Deposit:</h6>
                    <ul>
                        <li>Minimum deposit: Rp <?php echo number_format(MIN_DEPOSIT, 0, ',', '.'); ?></li>
                        <li>Maksimum deposit: Rp <?php echo number_format(MAX_DEPOSIT, 0, ',', '.'); ?></li>
                        <li>Deposit diproses dalam 1x24 jam</li>
                        <li>Tidak ada biaya administrasi</li>
                        <li>Saldo akan masuk ke akun setelah pembayaran dikonfirmasi</li>
                    </ul>
                    <h6>Ketentuan Umum:</h6>
                    <ul>
                        <li>Game ini hanya untuk hiburan</li>
                        <li>Minimal usia 18+</li>
                        <li>Mainlah dengan bertanggung jawab</li>
                        <li>Jika mengalami masalah kecanduan, hubungi kami</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    <script>
        // Custom amount handler
        document.getElementById('customAmount').addEventListener('input', function(e) {
            const customAmountInputs = document.querySelectorAll('input[name="amount"]');
            customAmountInputs.forEach(input => {
                input.checked = false;
            });
        });

        // Radio button handler
        const amountRadios = document.querySelectorAll('input[name="amount"]');
        amountRadios.forEach(radio => {
            radio.addEventListener('change', function(e) {
                document.getElementById('customAmount').value = '';
            });
        });

        // Custom amount radio handler
        document.getElementById('customAmount').addEventListener('change', function(e) {
            if (this.value) {
                // Create a hidden radio for custom amount
                const customRadio = document.createElement('input');
                customRadio.type = 'radio';
                customRadio.name = 'amount';
                customRadio.value = this.value;
                customRadio.checked = true;
                customRadio.style.display = 'none';
                document.querySelector('form').appendChild(customRadio);
            }
        });

        // Form submission
        document.querySelector('form').addEventListener('submit', function(e) {
            const amount = document.querySelector('input[name="amount"]:checked')?.value || 
                          document.getElementById('customAmount').value;
            const method = document.querySelector('input[name="method"]:checked');
            const terms = document.getElementById('terms');
            
            if (!amount || amount < <?php echo MIN_DEPOSIT; ?> || amount > <?php echo MAX_DEPOSIT; ?>) {
                e.preventDefault();
                alert('Jumlah deposit tidak valid!');
                return;
            }
            
            if (!method) {
                e.preventDefault();
                alert('Pilih metode pembayaran!');
                return;
            }
            
            if (!terms.checked) {
                e.preventDefault();
                alert('Anda harus menyetujui syarat dan ketentuan!');
                return;
            }
            
            // Confirm deposit
            if (!confirm(`Konfirmasi deposit Rp ${parseInt(amount).toLocaleString('id-ID')} via ${method.nextElementSibling.textContent.trim()}?`)) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>