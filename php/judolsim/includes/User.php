<?php
class User {
    private $db;
    private $user_id;
    private $nama;
    private $no_hp;
    private $password_hash;
    private $saldo_cash;
    private $saldo_chip;
    private $total_deposit;
    private $total_withdraw;
    private $total_kalah;
    private $total_menang;
    private $jumlah_spin;
    private $rating_kecanduan;
    private $tanggal_daftar;
    private $last_login;
    private $is_vip;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public static function register($nama, $no_hp, $password) {
        $db = Database::getInstance();
        
        // Generate user ID
        $user_id = 'USER' . rand(10000, 99999);
        
        // Check if user_id already exists
        while ($db->fetchOne("SELECT id FROM users WHERE user_id = ?", [$user_id])) {
            $user_id = 'USER' . rand(10000, 99999);
        }
        
        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert user
        $userId = $db->insert('users', [
            'user_id' => $user_id,
            'nama' => $nama,
            'no_hp' => $no_hp,
            'password_hash' => $password_hash,
            'saldo_cash' => 0,
            'saldo_chip' => REGISTRATION_BONUS,
            'total_deposit' => 0,
            'total_withdraw' => 0,
            'total_kalah' => 0,
            'total_menang' => 0,
            'jumlah_spin' => 0,
            'rating_kecanduan' => 0,
            'is_vip' => 0,
            'tanggal_daftar' => date('Y-m-d H:i:s'),
            'last_login' => date('Y-m-d H:i:s')
        ]);
        
        if ($userId) {
            // Record registration bonus
            $db->insert('purchases', [
                'user_id' => $userId,
                'package_name' => 'Registration Bonus',
                'amount' => 0,
                'chips' => REGISTRATION_BONUS,
                'bonus' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            return $user_id;
        }
        
        return false;
    }
    
    public static function login($user_id, $password) {
        $db = Database::getInstance();
        
        // Find user by user_id or phone
        $user = $db->fetchOne("
            SELECT * FROM users 
            WHERE (user_id = ? OR no_hp = ?) 
            AND deleted_at IS NULL
        ", [$user_id, $user_id]);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $db->update('users', 
                ['last_login' => date('Y-m-d H:i:s')], 
                'id = ?', 
                [$user['id']]
            );
            
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_data'] = $user;
            
            return true;
        }
        
        return false;
    }
    
    public static function getById($user_id) {
        $db = Database::getInstance();
        return $db->fetchOne("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL", [$user_id]);
    }
    
    public static function getByUserId($user_id) {
        $db = Database::getInstance();
        return $db->fetchOne("SELECT * FROM users WHERE user_id = ? AND deleted_at IS NULL", [$user_id]);
    }
    
    public static function updateBalance($user_id, $cash_change = 0, $chip_change = 0) {
        $db = Database::getInstance();
        
        $sql = "UPDATE users SET 
                saldo_cash = saldo_cash + ?,
                saldo_chip = saldo_chip + ?
                WHERE id = ?";
        
        return $db->query($sql, [$cash_change, $chip_change, $user_id]);
    }
    
    public static function updateStats($user_id, $deposit = 0, $withdraw = 0, $win = 0, $loss = 0, $spins = 0) {
        $db = Database::getInstance();
        
        $sql = "UPDATE users SET 
                total_deposit = total_deposit + ?,
                total_withdraw = total_withdraw + ?,
                total_menang = total_menang + ?,
                total_kalah = total_kalah + ?,
                jumlah_spin = jumlah_spin + ?
                WHERE id = ?";
        
        return $db->query($sql, [$deposit, $withdraw, $win, $loss, $spins, $user_id]);
    }
    
    public static function updateAddictionRating($user_id) {
        $db = Database::getInstance();
        
        // Calculate addiction rating based on activity
        $user = self::getById($user_id);
        
        $rating = 0;
        $rating += $user['total_deposit'] / 10000; // 1 point per 10k deposit
        $rating += $user['jumlah_spin'] * 0.5; // 0.5 point per spin
        $rating = min(100, $rating); // Cap at 100
        
        $db->update('users', 
            ['rating_kecanduan' => $rating], 
            'id = ?', 
            [$user_id]
        );
        
        return $rating;
    }
    
    public static function getStats($user_id) {
        $db = Database::getInstance();
        
        return $db->fetchOne("
            SELECT 
                jumlah_spin as total_spins,
                total_menang as total_wins,
                total_kalah as total_losses,
                total_deposit,
                total_withdraw
            FROM users 
            WHERE id = ?
        ", [$user_id]);
    }
    
    public static function search($keyword) {
        $db = Database::getInstance();
        
        return $db->fetchAll("
            SELECT id, user_id, nama, no_hp, saldo_cash, saldo_chip, last_login
            FROM users 
            WHERE (user_id LIKE ? OR nama LIKE ? OR no_hp LIKE ?)
            AND deleted_at IS NULL
            ORDER BY last_login DESC
            LIMIT 50
        ", ["%$keyword%", "%$keyword%", "%$keyword%"]);
    }
    
    public static function getAll($limit = 100, $offset = 0) {
        $db = Database::getInstance();
        
        return $db->fetchAll("
            SELECT id, user_id, nama, no_hp, saldo_cash, saldo_chip, 
                   total_deposit, total_withdraw, jumlah_spin, rating_kecanduan,
                   tanggal_daftar, last_login, is_vip
            FROM users 
            WHERE deleted_at IS NULL
            ORDER BY last_login DESC
            LIMIT ? OFFSET ?
        ", [$limit, $offset]);
    }
    
    public static function getTopPlayers($limit = 10) {
        $db = Database::getInstance();
        
        return $db->fetchAll("
            SELECT user_id, nama, saldo_chip, jumlah_spin, total_menang
            FROM users 
            WHERE deleted_at IS NULL
            ORDER BY saldo_chip DESC
            LIMIT ?
        ", [$limit]);
    }
    
    public static function changePassword($user_id, $current_password, $new_password) {
        $db = Database::getInstance();
        
        $user = self::getById($user_id);
        
        if ($user && password_verify($current_password, $user['password_hash'])) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            return $db->update('users', 
                ['password_hash' => $new_hash], 
                'id = ?', 
                [$user_id]
            ) > 0;
        }
        
        return false;
    }
    
    public static function updateProfile($user_id, $data) {
        $db = Database::getInstance();
        
        $allowed_fields = ['nama', 'no_hp'];
        $update_data = array_intersect_key($data, array_flip($allowed_fields));
        
        if (!empty($update_data)) {
            return $db->update('users', $update_data, 'id = ?', [$user_id]) > 0;
        }
        
        return false;
    }
    
    public static function exists($user_id) {
        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT id FROM users WHERE user_id = ?", [$user_id]);
        return $user !== null;
    }
    
    public static function count() {
        $db = Database::getInstance();
        $result = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL");
        return $result['count'];
    }
    
    public static function getActiveUsers($days = 7) {
        $db = Database::getInstance();
        
        $date = date('Y-m-d H:i:s', strtotime("-$days days"));
        
        return $db->fetchOne("
            SELECT COUNT(*) as count 
            FROM users 
            WHERE last_login >= ? 
            AND deleted_at IS NULL
        ", [$date]);
    }
}
?>