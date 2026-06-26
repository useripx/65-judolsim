<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';
require_once 'includes/Database.php';
require_once 'includes/User.php';
require_once 'includes/GameManager.php';

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$db = Database::getInstance();
$gameManager = new GameManager();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];
$path = $_GET['path'] ?? '';
$endpoints = explode('/', $path);
$action = $endpoints[0] ?? '';

// Verify API key for sensitive operations
function verifyApiKey() {
    $headers = getallheaders();
    $api_key = $headers['X-API-Key'] ?? $_GET['api_key'] ?? '';
    
    // In production, validate against database
    $valid_keys = ['CASINO_API_2024', 'ADMIN_API_KEY'];
    
    return in_array($api_key, $valid_keys);
}

// Authentication middleware
function requireAuth() {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit();
    }
}

// Main API router
switch ($action) {
    case 'user':
        requireAuth();
        handleUserApi($method, $endpoints);
        break;
    
    case 'game':
        requireAuth();
        handleGameApi($method, $endpoints);
        break;
    
    case 'admin':
        if (!verifyApiKey()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid API key']);
            exit();
        }
        handleAdminApi($method, $endpoints);
        break;
    
    case 'public':
        handlePublicApi($method, $endpoints);
        break;
    
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}

// User API endpoints
function handleUserApi($method, $endpoints) {
    global $db, $gameManager;
    
    $user_id = $_SESSION['user_id'] ?? null;
    
    switch ($method) {
        case 'GET':
            if (count($endpoints) > 1 && $endpoints[1] === 'profile') {
                // Get user profile
                $user = User::getById($user_id);
                echo json_encode([
                    'success' => true,
                    'data' => $user
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'stats') {
                // Get user stats
                $stats = $gameManager->getUserStats($user_id);
                $daily = $gameManager->getDailyStats($user_id);
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'stats' => $stats,
                        'daily' => $daily
                    ]
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'history') {
                // Get game history
                $type = $_GET['type'] ?? 'games';
                $limit = min($_GET['limit'] ?? 50, 100);
                $page = max($_GET['page'] ?? 1, 1);
                $offset = ($page - 1) * $limit;
                
                switch ($type) {
                    case 'deposits':
                        $history = $db->fetchAll("
                            SELECT * FROM deposits 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC 
                            LIMIT ? OFFSET ?
                        ", [$user_id, $limit, $offset]);
                        break;
                    
                    case 'purchases':
                        $history = $db->fetchAll("
                            SELECT * FROM purchases 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC 
                            LIMIT ? OFFSET ?
                        ", [$user_id, $limit, $offset]);
                        break;
                    
                    case 'games':
                    default:
                        $history = $db->fetchAll("
                            SELECT * FROM game_history 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC 
                            LIMIT ? OFFSET ?
                        ", [$user_id, $limit, $offset]);
                        break;
                }
                
                echo json_encode([
                    'success' => true,
                    'data' => $history,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => count($history)
                    ]
                ]);
            }
            break;
        
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (count($endpoints) > 1 && $endpoints[1] === 'deposit') {
                // Process deposit
                $amount = intval($data['amount'] ?? 0);
                $method = $data['method'] ?? 'GOPAY';
                
                if ($amount < MIN_DEPOSIT) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Minimum deposit Rp ' . number_format(MIN_DEPOSIT, 0, ',', '.')
                    ]);
                    exit();
                }
                
                if ($amount > MAX_DEPOSIT) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Maximum deposit Rp ' . number_format(MAX_DEPOSIT, 0, ',', '.')
                    ]);
                    exit();
                }
                
                if ($gameManager->processDeposit($user_id, $amount, $method)) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Deposit berhasil',
                        'amount' => $amount
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Deposit gagal'
                    ]);
                }
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'purchase') {
                // Purchase chips
                $package = $data['package'] ?? '';
                
                $packages = [
                    'BRONZE' => ['price' => 10000, 'chips' => 10000, 'bonus' => 0, 'name' => 'Paket Bronze'],
                    'SILVER' => ['price' => 50000, 'chips' => 55000, 'bonus' => 5000, 'name' => 'Paket Silver'],
                    'GOLD' => ['price' => 100000, 'chips' => 120000, 'bonus' => 20000, 'name' => 'Paket Gold'],
                    'PLATINUM' => ['price' => 500000, 'chips' => 650000, 'bonus' => 150000, 'name' => 'Paket Platinum'],
                    'DIAMOND' => ['price' => 1000000, 'chips' => 1500000, 'bonus' => 500000, 'name' => 'Paket Diamond']
                ];
                
                if (!isset($packages[$package])) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Paket tidak valid'
                    ]);
                    exit();
                }
                
                $pkg = $packages[$package];
                $user = User::getById($user_id);
                
                if ($user['saldo_cash'] < $pkg['price']) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Saldo tidak cukup'
                    ]);
                    exit();
                }
                
                if ($gameManager->purchaseChips($user_id, $pkg['price'], $pkg['chips'], $pkg['bonus'], $pkg['name'])) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Pembelian berhasil',
                        'chips' => $pkg['chips'] + $pkg['bonus']
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Pembelian gagal'
                    ]);
                }
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'spin') {
                // Play slot game
                $bet = intval($data['bet'] ?? 0);
                
                if ($bet < MIN_BET) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Minimum bet ' . MIN_BET . ' chips'
                    ]);
                    exit();
                }
                
                if ($bet > MAX_BET) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Maximum bet ' . MAX_BET . ' chips'
                    ]);
                    exit();
                }
                
                $user = User::getById($user_id);
                if ($user['saldo_chip'] < $bet) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Chip tidak cukup'
                    ]);
                    exit();
                }
                
                // Generate random result
                $symbols = ['🍒', '⭐', '🔔', '7️⃣', '💎'];
                $reels = [
                    $symbols[array_rand($symbols)],
                    $symbols[array_rand($symbols)],
                    $symbols[array_rand($symbols)]
                ];
                
                // Calculate win
                $win_multiplier = 0;
                if ($reels[0] == $reels[1] && $reels[1] == $reels[2]) {
                    $win_multiplier = 10;
                } elseif ($reels[0] == $reels[1] || $reels[1] == $reels[2]) {
                    $win_multiplier = 3;
                }
                
                $win_amount = $bet * $win_multiplier;
                
                // Update database
                if ($win_amount > 0) {
                    $gameManager->addChips($user_id, $win_amount);
                    $gameManager->recordWin($user_id, $win_amount, $bet);
                } else {
                    $gameManager->deductChips($user_id, $bet);
                    $gameManager->recordLoss($user_id, $bet);
                }
                
                $gameManager->recordSpin($user_id, $bet, $win_amount, json_encode($reels));
                $gameManager->updateAddictionRating($user_id);
                
                echo json_encode([
                    'success' => true,
                    'result' => [
                        'reels' => $reels,
                        'bet' => $bet,
                        'win_amount' => $win_amount,
                        'multiplier' => $win_multiplier,
                        'type' => $win_multiplier > 0 ? ($win_multiplier == 10 ? 'jackpot' : 'win') : 'loss'
                    ],
                    'new_balance' => User::getById($user_id)['saldo_chip']
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'update_profile') {
                // Update profile
                $update_data = [];
                if (isset($data['nama'])) $update_data['nama'] = $data['nama'];
                if (isset($data['no_hp'])) $update_data['no_hp'] = $data['no_hp'];
                
                if (User::updateProfile($user_id, $update_data)) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'Profile updated'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Update failed'
                    ]);
                }
            }
            break;
        
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}

// Game API endpoints
function handleGameApi($method, $endpoints) {
    global $gameManager;
    
    switch ($method) {
        case 'GET':
            if (count($endpoints) > 1 && $endpoints[1] === 'leaderboard') {
                $limit = min($_GET['limit'] ?? 20, 100);
                $leaderboard = $gameManager->getLeaderboard($limit);
                echo json_encode([
                    'success' => true,
                    'data' => $leaderboard
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'top_winners') {
                $limit = min($_GET['limit'] ?? 10, 50);
                $top = $gameManager->getTopPlayers($limit);
                echo json_encode([
                    'success' => true,
                    'data' => $top
                ]);
            }
            break;
        
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}

// Admin API endpoints
function handleAdminApi($method, $endpoints) {
    global $db, $gameManager;
    
    switch ($method) {
        case 'GET':
            if (count($endpoints) > 1 && $endpoints[1] === 'stats') {
                $stats = $gameManager->getSystemStats();
                $package_stats = $gameManager->getPackageStats();
                
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'system' => $stats,
                        'packages' => $package_stats
                    ]
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'users') {
                $limit = min($_GET['limit'] ?? 50, 200);
                $page = max($_GET['page'] ?? 1, 1);
                $offset = ($page - 1) * $limit;
                
                $users = User::getAll($limit, $offset);
                $total = User::count();
                
                echo json_encode([
                    'success' => true,
                    'data' => $users,
                    'pagination' => [
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => ceil($total / $limit)
                    ]
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'user') {
                $user_id = $_GET['id'] ?? $endpoints[2] ?? '';
                
                if (empty($user_id)) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'User ID required'
                    ]);
                    exit();
                }
                
                $user = User::getByUserId($user_id);
                if ($user) {
                    $history = $gameManager->getGameHistory($user['id'], null, null, 100);
                    
                    echo json_encode([
                        'success' => true,
                        'data' => [
                            'user' => $user,
                            'history' => $history
                        ]
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'error' => 'User not found'
                    ]);
                }
            }
            break;
        
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (count($endpoints) > 1 && $endpoints[1] === 'adjust_balance') {
                $user_id = $data['user_id'] ?? '';
                $cash = intval($data['cash'] ?? 0);
                $chips = intval($data['chips'] ?? 0);
                $reason = $data['reason'] ?? 'Admin adjustment';
                
                if (empty($user_id)) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'User ID required'
                    ]);
                    exit();
                }
                
                $user = User::getByUserId($user_id);
                if (!$user) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'User not found'
                    ]);
                    exit();
                }
                
                if (User::updateBalance($user['id'], $cash, $chips)) {
                    // Log the adjustment
                    $db->insert('admin_logs', [
                        'admin_id' => 1, // In real app, get from session
                        'action' => 'adjust_balance',
                        'details' => json_encode([
                            'user_id' => $user_id,
                            'cash' => $cash,
                            'chips' => $chips,
                            'reason' => $reason
                        ]),
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'Balance adjusted'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Adjustment failed'
                    ]);
                }
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'send_notification') {
                $title = $data['title'] ?? 'Notification';
                $message = $data['message'] ?? '';
                $user_id = $data['user_id'] ?? null; // null = broadcast to all
                
                // In a real app, you would send push notifications here
                // For now, just log it
                $db->insert('notifications', [
                    'user_id' => $user_id,
                    'title' => $title,
                    'message' => $message,
                    'read' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Notification sent'
                ]);
            }
            break;
        
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}

// Public API endpoints (no auth required)
function handlePublicApi($method, $endpoints) {
    switch ($method) {
        case 'GET':
            if (count($endpoints) > 1 && $endpoints[1] === 'status') {
                echo json_encode([
                    'success' => true,
                    'status' => 'online',
                    'timestamp' => time(),
                    'server_time' => date('Y-m-d H:i:s'),
                    'version' => '1.0.0'
                ]);
            } elseif (count($endpoints) > 1 && $endpoints[1] === 'register') {
                // Public registration endpoint
                $nama = $_GET['nama'] ?? '';
                $no_hp = $_GET['no_hp'] ?? '';
                $password = $_GET['password'] ?? '';
                
                if (empty($nama) || empty($no_hp) || empty($password)) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'All fields are required'
                    ]);
                    exit();
                }
                
                if (strlen($password) < 4) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Password must be at least 4 characters'
                    ]);
                    exit();
                }
                
                $user_id = User::register($nama, $no_hp, $password);
                if ($user_id) {
                    echo json_encode([
                        'success' => true,
                        'user_id' => $user_id,
                        'message' => 'Registration successful'
                    ]);
                } else {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Registration failed'
                    ]);
                }
            }
            break;
        
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
}
?>