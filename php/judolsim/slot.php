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
$result = null;
$win_amount = 0;

// Spin processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bet'])) {
    $bet = (int) $_POST['bet'];
    
    // Validation
    if ($bet < MIN_BET || $bet > MAX_BET) {
        $message = '<div class="alert alert-danger">Taruhan harus antara ' . number_format(MIN_BET, 0, ',', '.') . ' dan ' . number_format(MAX_BET, 0, ',', '.') . '</div>';
    } elseif ($bet > $user_data['saldo_chip']) {
        $message = '<div class="alert alert-danger">Chip tidak cukup! Anda memiliki ' . number_format($user_data['saldo_chip'], 0, ',', '.') . ' chips.</div>';
    } else {
        // Symbols for slot machine
        $symbols = ['🍒', '⭐', '🔔', '7️⃣', '💎'];
        
        // Generate random result
        $result = [
            'reels' => [
                $symbols[array_rand($symbols)],
                $symbols[array_rand($symbols)],
                $symbols[array_rand($symbols)]
            ],
            'bet' => $bet,
            'timestamp' => time()
        ];
        
        // Determine win
        $win_multiplier = 0;
        
        if ($result['reels'][0] == $result['reels'][1] && $result['reels'][1] == $result['reels'][2]) {
            // Jackpot - all three match
            $win_multiplier = 10;
            $result['type'] = 'jackpot';
            $result['message'] = '🎉 JACKPOT! 🎉';
        } elseif ($result['reels'][0] == $result['reels'][1] || $result['reels'][1] == $result['reels'][2]) {
            // Win - two adjacent match
            $win_multiplier = 3;
            $result['type'] = 'win';
            $result['message'] = '🎉 MENANG! 🎉';
        } else {
            // Loss
            $win_multiplier = 0;
            $result['type'] = 'loss';
            $result['message'] = '❌ KALAH ❌';
        }
        
        // Calculate win amount
        $win_amount = $bet * $win_multiplier;
        
        // Update user balance and stats
        if ($win_multiplier > 0) {
            $gameManager->addChips($user_id, $win_amount);
            $gameManager->recordWin($user_id, $win_amount, $bet);
            $result['balance_change'] = "+$win_amount";
        } else {
            $gameManager->deductChips($user_id, $bet);
            $gameManager->recordLoss($user_id, $bet);
            $result['balance_change'] = "-$bet";
        }
        
        // Update addiction rating
        $gameManager->updateAddictionRating($user_id);
        
        // Record spin
        $gameManager->recordSpin($user_id, $bet, $win_amount, json_encode($result['reels']));
        
        // Refresh user data
        $user_data = $gameManager->getUserById($user_id);
        
        // Build result message
        if ($win_multiplier > 0) {
            $message = '<div class="alert alert-success alert-dismissible fade show">
                <h4>' . $result['message'] . '</h4>
                <p>Anda memenangkan <strong>' . number_format($win_amount, 0, ',', '.') . ' chips</strong>!</p>
                <p>Multiplier: <strong>' . $win_multiplier . 'x</strong></p>
                <p>Taruhan: ' . number_format($bet, 0, ',', '.') . ' chips</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
        } else {
            $message = '<div class="alert alert-danger alert-dismissible fade show">
                <h4>' . $result['message'] . '</h4>
                <p>Anda kehilangan <strong>' . number_format($bet, 0, ',', '.') . ' chips</strong></p>
                <p>Coba lagi untuk kesempatan menang!</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
        }
    }
}

// Get user stats
$stats = $gameManager->getUserStats($user_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slot Machine - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/game.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .slot-machine {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            margin-bottom: 30px;
        }
        .reels-container {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 30px 0;
        }
        .reel {
            width: 120px;
            height: 120px;
            background: #0f3460;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            border: 3px solid #e94560;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s;
        }
        .reel.spinning {
            animation: spin 0.5s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotateX(0deg); }
            100% { transform: rotateX(360deg); }
        }
        .bet-controls {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            margin: 20px 0;
        }
        .bet-button {
            width: 100%;
            margin: 5px 0;
            font-size: 1.1rem;
        }
        .balance-card {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .jackpot {
            background: linear-gradient(135deg, #ffd700, #ff9800);
            color: black;
            text-align: center;
            padding: 10px;
            border-radius: 10px;
            margin: 20px 0;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .win-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        .win-content {
            text-align: center;
            color: white;
        }
        .win-content h1 {
            font-size: 4rem;
            color: #ffd700;
            animation: bounce 1s infinite;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Slot Machine Content -->
    <div class="container mt-4">
        <!-- Balance and Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="balance-card">
                    <h3><i class="fas fa-poker-chip"></i> CHIP ANDA</h3>
                    <h1 class="display-4"><?php echo number_format($user_data['saldo_chip'], 0, ',', '.'); ?></h1>
                    <p class="mb-0">Min bet: <?php echo number_format(MIN_BET, 0, ',', '.'); ?> | Max bet: <?php echo number_format(MAX_BET, 0, ',', '.'); ?></p>
                </div>
            </div>
            <div class="col-md-8">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-dark text-white h-100">
                            <div class="card-body">
                                <h5><i class="fas fa-chart-line"></i> STATISTIK</h5>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="mb-1">Total Spin</p>
                                        <h4><?php echo $stats['total_spins']; ?></h4>
                                    </div>
                                    <div class="col-6">
                                        <p class="mb-1">Win Rate</p>
                                        <h4>
                                            <?php 
                                            $total = $stats['total_wins'] + $stats['total_losses'];
                                            echo $total > 0 ? number_format(($stats['total_wins'] / $total) * 100, 1) : '0.0'; 
                                            ?>%
                                        </h4>
                                    </div>
                                    <div class="col-6">
                                        <p class="mb-1">Total Menang</p>
                                        <h4 class="text-success"><?php echo number_format($stats['total_wins'], 0, ',', '.'); ?></h4>
                                    </div>
                                    <div class="col-6">
                                        <p class="mb-1">Total Kalah</p>
                                        <h4 class="text-danger"><?php echo number_format($stats['total_losses'], 0, ',', '.'); ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body">
                                <h5><i class="fas fa-fire"></i> RATING KECANDUAN</h5>
                                <div class="progress mt-3" style="height: 30px;">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                         role="progressbar" 
                                         style="width: <?php echo min($user_data['rating_kecanduan'], 100); ?>%">
                                        <?php echo number_format($user_data['rating_kecanduan'], 1); ?>%
                                    </div>
                                </div>
                                <p class="mt-2 mb-0">
                                    <?php 
                                    if ($user_data['rating_kecanduan'] < 30) {
                                        echo "💚 Bermain dengan santai";
                                    } elseif ($user_data['rating_kecanduan'] < 70) {
                                        echo "💛 Bermain dengan semangat";
                                    } else {
                                        echo "❤️ Bermain dengan gairah tinggi!";
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jackpot Display -->
        <div class="jackpot">
            <h2><i class="fas fa-trophy"></i> JACKPOT: 10x MULTIPLIER!</h2>
            <p class="mb-0">Dapatkan 3 simbol yang sama untuk memenangkan JACKPOT!</p>
        </div>

        <?php echo $message; ?>

        <!-- Slot Machine -->
        <div class="slot-machine">
            <h2 class="text-center text-white mb-4"><i class="fas fa-dice"></i> SLOT MACHINE</h2>
            
            <!-- Reels Display -->
            <div class="reels-container" id="reelsContainer">
                <?php if ($result): ?>
                    <?php foreach ($result['reels'] as $index => $symbol): ?>
                        <div class="reel" id="reel<?php echo $index + 1; ?>">
                            <?php echo $symbol; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="reel" id="reel1">🍒</div>
                    <div class="reel" id="reel2">⭐</div>
                    <div class="reel" id="reel3">🔔</div>
                <?php endif; ?>
            </div>

            <!-- Bet Controls -->
            <form method="POST" id="slotForm">
                <div class="bet-controls">
                    <h4 class="text-white mb-3">PILIH TARUHAN:</h4>
                    <div class="row">
                        <?php 
                        $bet_amounts = [100, 500, 1000, 5000, 10000, 50000, 100000];
                        foreach ($bet_amounts as $amount): 
                            $disabled = $amount > $user_data['saldo_chip'] ? 'disabled' : '';
                        ?>
                            <div class="col-md-3 col-6 mb-2">
                                <button type="button" class="btn btn-lg bet-button 
                                    <?php echo $amount <= $user_data['saldo_chip'] ? 'btn-warning' : 'btn-secondary'; ?>"
                                    data-bet="<?php echo $amount; ?>"
                                    <?php echo $disabled; ?>>
                                    <?php echo number_format($amount, 0, ',', '.'); ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Custom Bet -->
                    <div class="row mt-4">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text bg-dark text-white">
                                    <i class="fas fa-coins"></i>
                                </span>
                                <input type="number" 
                                       class="form-control form-control-lg" 
                                       id="customBet" 
                                       name="bet" 
                                       value="<?php echo MIN_BET; ?>"
                                       min="<?php echo MIN_BET; ?>" 
                                       max="<?php echo min(MAX_BET, $user_data['saldo_chip']); ?>"
                                       required>
                                <span class="input-group-text bg-dark text-white">Chips</span>
                            </div>
                            <div class="form-text text-white">
                                Min: <?php echo number_format(MIN_BET, 0, ',', '.'); ?> | 
                                Max: <?php echo number_format(min(MAX_BET, $user_data['saldo_chip']), 0, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-danger btn-lg w-100 h-100" id="spinButton">
                                <i class="fas fa-redo"></i> SPIN!
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Quick Actions -->
            <div class="row mt-4">
                <div class="col-md-6">
                    <a href="shop.php" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-shopping-cart"></i> BELI CHIP
                    </a>
                </div>
                <div class="col-md-6">
                    <a href="dashboard.php" class="btn btn-info btn-lg w-100">
                        <i class="fas fa-home"></i> DASHBOARD
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Games -->
        <div class="card mt-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-history"></i> Permainan Terakhir</h5>
            </div>
            <div class="card-body">
                <?php
                $recent_games = $gameManager->getRecentGames($user_id, 10);
                if (empty($recent_games)): ?>
                    <p class="text-muted">Belum ada permainan</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Hasil</th>
                                    <th>Taruhan</th>
                                    <th>Menang</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_games as $game): ?>
                                    <tr>
                                        <td><?php echo date('H:i:s', strtotime($game['created_at'])); ?></td>
                                        <td>
                                            <?php 
                                            $reels = json_decode($game['reels'], true);
                                            if (is_array($reels)) {
                                                echo implode(' ', $reels);
                                            } else {
                                                echo '🍒 ⭐ 🔔';
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo number_format($game['bet_amount'], 0, ',', '.'); ?></td>
                                        <td class="<?php echo $game['win_amount'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo $game['win_amount'] > 0 ? '+' . number_format($game['win_amount'], 0, ',', '.') : '0'; ?>
                                        </td>
                                        <td>
                                            <?php if ($game['win_amount'] > 0): ?>
                                                <span class="badge bg-success">WIN</span>
                                                <?php if ($game['win_amount'] >= $game['bet_amount'] * 10): ?>
                                                    <span class="badge bg-warning">JACKPOT!</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-danger">LOSE</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Win Animation -->
    <?php if ($result && $result['type'] == 'jackpot'): ?>
    <div class="win-animation" id="winAnimation" style="display: flex;">
        <div class="win-content">
            <h1>🎉 JACKPOT! 🎉</h1>
            <h2>ANDA MEMENANGKAN</h2>
            <h1 class="display-1 text-warning"><?php echo number_format($win_amount, 0, ',', '.'); ?> CHIPS!</h1>
            <p>Multiplier: 10x</p>
            <button class="btn btn-warning btn-lg mt-3" onclick="document.getElementById('winAnimation').style.display='none'">
                LANJUTKAN BERMAIN
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/game.js"></script>
    <script>
        // Set bet amount from buttons
        document.querySelectorAll('.bet-button').forEach(button => {
            button.addEventListener('click', function() {
                if (!this.disabled) {
                    document.getElementById('customBet').value = this.dataset.bet;
                }
            });
        });

        // Spin button animation
        const spinButton = document.getElementById('spinButton');
        const slotForm = document.getElementById('slotForm');
        const reels = document.querySelectorAll('.reel');

        slotForm.addEventListener('submit', function(e) {
            const bet = document.getElementById('customBet').value;
            const maxBet = <?php echo min(MAX_BET, $user_data['saldo_chip']); ?>;
            
            if (bet < <?php echo MIN_BET; ?> || bet > maxBet) {
                e.preventDefault();
                alert(`Taruhan harus antara <?php echo number_format(MIN_BET, 0, ',', '.'); ?> dan ${maxBet.toLocaleString('id-ID')}`);
                return;
            }
            
            if (bet > <?php echo $user_data['saldo_chip']; ?>) {
                e.preventDefault();
                alert('Chip tidak cukup!');
                return;
            }
            
            // Add spinning animation
            spinButton.disabled = true;
            spinButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> SPINNING...';
            
            reels.forEach(reel => {
                reel.classList.add('spinning');
            });
            
            setTimeout(() => {
                reels.forEach(reel => {
                    reel.classList.remove('spinning');
                });
            }, 1000);
        });

        // Auto-select last bet if exists
        const lastBet = <?php echo isset($_POST['bet']) ? $_POST['bet'] : MIN_BET; ?>;
        if (lastBet) {
            document.getElementById('customBet').value = lastBet;
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>