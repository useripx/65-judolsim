<?php
class GameManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function getUserById($user_id) {
        return User::getById($user_id);
    }
    
    public function getUserStats($user_id) {
        return User::getStats($user_id);
    }
    
    public function processDeposit($user_id, $amount, $method) {
        $this->db->beginTransaction();
        
        try {
            // Update user balance
            User::updateBalance($user_id, $amount, 0);
            
            // Update deposit stats
            User::updateStats($user_id, $amount, 0, 0, 0, 0);
            
            // Record deposit
            $this->db->insert('deposits', [
                'user_id' => $user_id,
                'amount' => $amount,
                'method' => $method,
                'status' => 'completed',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Deposit error: " . $e->getMessage());
            return false;
        }
    }
    
    public function purchaseChips($user_id, $amount, $chips, $bonus, $package_name) {
        $this->db->beginTransaction();
        
        try {
            // Deduct cash
            User::updateBalance($user_id, -$amount, 0);
            
            // Add chips (including bonus)
            User::updateBalance($user_id, 0, $chips + $bonus);
            
            // Record purchase
            $this->db->insert('purchases', [
                'user_id' => $user_id,
                'package_name' => $package_name,
                'amount' => $amount,
                'chips' => $chips,
                'bonus' => $bonus,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Update addiction rating
            User::updateAddictionRating($user_id);
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Purchase error: " . $e->getMessage());
            return false;
        }
    }
    
    public function addChips($user_id, $chips) {
        return User::updateBalance($user_id, 0, $chips);
    }
    
    public function deductChips($user_id, $chips) {
        return User::updateBalance($user_id, 0, -$chips);
    }
    
    public function recordWin($user_id, $win_amount, $bet_amount) {
        return User::updateStats($user_id, 0, 0, $win_amount, 0, 1);
    }
    
    public function recordLoss($user_id, $loss_amount) {
        return User::updateStats($user_id, 0, 0, 0, $loss_amount, 1);
    }
    
    public function recordSpin($user_id, $bet_amount, $win_amount, $reels) {
        return $this->db->insert('game_history', [
            'user_id' => $user_id,
            'bet_amount' => $bet_amount,
            'win_amount' => $win_amount,
            'reels' => $reels,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function updateAddictionRating($user_id) {
        return User::updateAddictionRating($user_id);
    }
    
    public function getRecentDeposits($user_id, $limit = 10) {
        return $this->db->fetchAll("
            SELECT * FROM deposits 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ", [$user_id, $limit]);
    }
    
    public function getDepositCount($user_id) {
        $result = $this->db->fetchOne("
            SELECT COUNT(*) as count FROM deposits 
            WHERE user_id = ? 
            AND status = 'completed'
        ", [$user_id]);
        
        return $result['count'] ?? 0;
    }
    
    public function getRecentPurchases($user_id, $limit = 10) {
        return $this->db->fetchAll("
            SELECT * FROM purchases 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ", [$user_id, $limit]);
    }
    
    public function getRecentGames($user_id, $limit = 10) {
        return $this->db->fetchAll("
            SELECT * FROM game_history 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ", [$user_id, $limit]);
    }
    
    public function getGameHistory($user_id, $start_date = null, $end_date = null, $limit = 50) {
        $sql = "SELECT * FROM game_history WHERE user_id = ?";
        $params = [$user_id];
        
        if ($start_date) {
            $sql .= " AND created_at >= ?";
            $params[] = $start_date;
        }
        
        if ($end_date) {
            $sql .= " AND created_at <= ?";
            $params[] = $end_date;
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getDailyStats($user_id) {
        $today = date('Y-m-d');
        
        return $this->db->fetchOne("
            SELECT 
                COUNT(*) as games_today,
                SUM(bet_amount) as total_bet_today,
                SUM(win_amount) as total_win_today,
                SUM(CASE WHEN win_amount > 0 THEN 1 ELSE 0 END) as wins_today,
                SUM(CASE WHEN win_amount = 0 THEN 1 ELSE 0 END) as losses_today
            FROM game_history 
            WHERE user_id = ? 
            AND DATE(created_at) = ?
        ", [$user_id, $today]);
    }
    
    public function getLeaderboard($limit = 20) {
        return $this->db->fetchAll("
            SELECT 
                u.user_id,
                u.nama,
                u.saldo_chip,
                u.jumlah_spin,
                u.total_menang,
                RANK() OVER (ORDER BY u.saldo_chip DESC) as rank
            FROM users u
            WHERE u.deleted_at IS NULL
            ORDER BY u.saldo_chip DESC
            LIMIT ?
        ", [$limit]);
    }
    
    public function getSystemStats() {
        return $this->db->fetchOne("
            SELECT 
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL) as total_users,
                (SELECT SUM(saldo_cash) FROM users) as total_cash,
                (SELECT SUM(saldo_chip) FROM users) as total_chips,
                (SELECT SUM(total_deposit) FROM users) as total_deposits,
                (SELECT COUNT(*) FROM game_history WHERE DATE(created_at) = CURDATE()) as games_today,
                (SELECT SUM(amount) FROM deposits WHERE DATE(created_at) = CURDATE() AND status = 'completed') as deposits_today
        ");
    }
    
    public function getPackageStats() {
        return $this->db->fetchAll("
            SELECT 
                package_name,
                COUNT(*) as total_sales,
                SUM(amount) as total_revenue,
                SUM(chips + bonus) as total_chips_sold
            FROM purchases 
            WHERE package_name != 'Registration Bonus'
            GROUP BY package_name
            ORDER BY total_revenue DESC
        ");
    }
}
?>