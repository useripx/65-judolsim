<?php
/**
 * Authentication Class
 * Handles user authentication and session management
 */

class Auth {
    private $db;
    private $session;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->session = new Session();
        
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check for remember me cookie
        $this->checkRememberMe();
    }
    
    /**
     * Login user
     */
    public function login($user_id, $password, $remember = false) {
        // Find user by user_id or phone number
        $sql = "SELECT * FROM users WHERE (user_id = ? OR no_hp = ?) AND deleted_at IS NULL";
        $user = $this->db->fetchOne($sql, [$user_id, $user_id]);
        
        if (!$user) {
            $this->logLoginAttempt($user_id, false, 'User not found');
            return false;
        }
        
        // Check if account is active
        if ($user['status'] !== 'active') {
            $this->logLoginAttempt($user_id, false, 'Account not active');
            return false;
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->logLoginAttempt($user_id, false, 'Invalid password');
            return false;
        }
        
        // Check for brute force protection
        if ($this->isBruteForce($user_id)) {
            $this->logLoginAttempt($user_id, false, 'Brute force protection');
            return false;
        }
        
        // Update last login
        $this->db->update('users', 
            ['last_login' => date('Y-m-d H:i:s')], 
            'id = ?', 
            [$user['id']]
        );
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_data'] = $user;
        $_SESSION['last_activity'] = time();
        
        // Set remember me cookie if requested
        if ($remember) {
            $this->setRememberMe($user['id']);
        }
        
        // Log successful login
        $this->logLoginAttempt($user_id, true, 'Success');
        
        return true;
    }
    
    /**
     * Register new user
     */
    public function register($nama, $no_hp, $password) {
        // Validate input
        if (empty($nama) || empty($no_hp) || empty($password)) {
            throw new Exception('All fields are required');
        }
        
        if (strlen($password) < 4) {
            throw new Exception('Password must be at least 4 characters');
        }
        
        // Check if phone number already exists
        $existing = $this->db->fetchOne(
            "SELECT id FROM users WHERE no_hp = ? AND deleted_at IS NULL", 
            [$no_hp]
        );
        
        if ($existing) {
            throw new Exception('Phone number already registered');
        }
        
        // Generate user ID
        $user_id = 'USER' . rand(10000, 99999);
        while ($this->db->fetchOne("SELECT id FROM users WHERE user_id = ?", [$user_id])) {
            $user_id = 'USER' . rand(10000, 99999);
        }
        
        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Begin transaction
        $this->db->beginTransaction();
        
        try {
            // Insert user
            $userId = $this->db->insert('users', [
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
                'tanggal_daftar' => date('Y-m-d H:i:s'),
                'last_login' => date('Y-m-d H:i:s'),
                'is_vip' => 0,
                'is_admin' => 0,
                'status' => 'active'
            ]);
            
            // Record registration bonus
            $this->db->insert('purchases', [
                'user_id' => $userId,
                'package_name' => 'Registration Bonus',
                'amount' => 0,
                'chips' => REGISTRATION_BONUS,
                'bonus' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Log registration
            $this->db->insert('admin_logs', [
                'admin_id' => 0,
                'action' => 'user_registered',
                'details' => json_encode([
                    'user_id' => $user_id,
                    'nama' => $nama,
                    'no_hp' => $no_hp
                ]),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->db->commit();
            return $user_id;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw new Exception('Registration failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        // Remove remember me cookie
        $this->clearRememberMe();
        
        // Destroy session
        session_destroy();
        
        return true;
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Check session expiration (30 minutes)
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity']) > 1800) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Get current user data
     */
    public function getUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $user_id = $_SESSION['user_id'];
        return $this->db->fetchOne(
            "SELECT * FROM users WHERE id = ? AND deleted_at IS NULL", 
            [$user_id]
        );
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin() {
        $user = $this->getUser();
        return $user && $user['is_admin'] == 1;
    }
    
    /**
     * Check if user is VIP
     */
    public function isVip() {
        $user = $this->getUser();
        return $user && $user['is_vip'] == 1;
    }
    
    /**
     * Require login (redirect if not logged in)
     */
    public function requireLogin($redirect = 'login.php') {
        if (!$this->isLoggedIn()) {
            $this->session->setFlash('error', 'Please login to continue');
            header("Location: $redirect");
            exit;
        }
    }
    
    /**
     * Require admin (redirect if not admin)
     */
    public function requireAdmin($redirect = 'dashboard.php') {
        $this->requireLogin($redirect);
        
        if (!$this->isAdmin()) {
            $this->session->setFlash('error', 'Access denied');
            header("Location: $redirect");
            exit;
        }
    }
    
    /**
     * Change password
     */
    public function changePassword($user_id, $current_password, $new_password) {
        $user = $this->db->fetchOne(
            "SELECT password_hash FROM users WHERE id = ?", 
            [$user_id]
        );
        
        if (!$user || !password_verify($current_password, $user['password_hash'])) {
            return false;
        }
        
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        return $this->db->update('users', 
            ['password_hash' => $new_hash], 
            'id = ?', 
            [$user_id]
        ) > 0;
    }
    
    /**
     * Reset password (admin function)
     */
    public function resetPassword($user_id, $new_password) {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        return $this->db->update('users', 
            ['password_hash' => $new_hash], 
            'id = ?', 
            [$user_id]
        ) > 0;
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($user_id, $data) {
        $allowed_fields = ['nama', 'no_hp'];
        $update_data = array_intersect_key($data, array_flip($allowed_fields));
        
        if (empty($update_data)) {
            return false;
        }
        
        // Check if phone number is already taken by another user
        if (isset($update_data['no_hp'])) {
            $existing = $this->db->fetchOne(
                "SELECT id FROM users WHERE no_hp = ? AND id != ? AND deleted_at IS NULL", 
                [$update_data['no_hp'], $user_id]
            );
            
            if ($existing) {
                throw new Exception('Phone number already taken by another user');
            }
        }
        
        return $this->db->update('users', $update_data, 'id = ?', [$user_id]) > 0;
    }
    
    /**
     * Set remember me cookie
     */
    private function setRememberMe($user_id) {
        $token = bin2hex(random_bytes(32));
        $selector = bin2hex(random_bytes(16));
        $expires = time() + (30 * 24 * 60 * 60); // 30 days
        
        // Store in database
        $this->db->insert('remember_tokens', [
            'user_id' => $user_id,
            'selector' => $selector,
            'token_hash' => hash('sha256', $token),
            'expires' => date('Y-m-d H:i:s', $expires)
        ]);
        
        // Set cookie
        setcookie('remember_me', $selector . ':' . $token, $expires, '/', '', true, true);
    }
    
    /**
     * Check remember me cookie
     */
    private function checkRememberMe() {
        if (isset($_COOKIE['remember_me']) && !$this->isLoggedIn()) {
            list($selector, $token) = explode(':', $_COOKIE['remember_me']);
            
            $record = $this->db->fetchOne(
                "SELECT * FROM remember_tokens WHERE selector = ? AND expires > ?",
                [$selector, date('Y-m-d H:i:s')]
            );
            
            if ($record && hash_equals($record['token_hash'], hash('sha256', $token))) {
                // Valid token, log user in
                $user = $this->db->fetchOne(
                    "SELECT * FROM users WHERE id = ? AND status = 'active' AND deleted_at IS NULL",
                    [$record['user_id']]
                );
                
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_data'] = $user;
                    $_SESSION['last_activity'] = time();
                    
                    // Update last login
                    $this->db->update('users', 
                        ['last_login' => date('Y-m-d H:i:s')], 
                        'id = ?', 
                        [$user['id']]
                    );
                    
                    // Generate new token
                    $this->setRememberMe($user['id']);
                }
            }
        }
    }
    
    /**
     * Clear remember me cookie
     */
    private function clearRememberMe() {
        if (isset($_COOKIE['remember_me'])) {
            list($selector, $token) = explode(':', $_COOKIE['remember_me']);
            
            // Delete from database
            $this->db->delete('remember_tokens', 'selector = ?', [$selector]);
            
            // Clear cookie
            setcookie('remember_me', '', time() - 3600, '/', '', true, true);
        }
    }
    
    /**
     * Log login attempt
     */
    private function logLoginAttempt($identifier, $success, $reason = '') {
        $this->db->insert('login_attempts', [
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_id' => $success ? $identifier : null,
            'success' => $success ? 1 : 0,
            'reason' => $reason,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Clean old attempts (older than 1 hour)
        $this->db->query(
            "DELETE FROM login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
    }
    
    /**
     * Check for brute force attacks
     */
    private function isBruteForce($identifier) {
        $hourAgo = date('Y-m-d H:i:s', strtotime('-1 hour'));
        
        $failedAttempts = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM login_attempts 
             WHERE ip_address = ? AND success = 0 AND created_at > ?",
            [$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $hourAgo]
        );
        
        return ($failedAttempts['count'] ?? 0) >= 5;
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCsrfToken() {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }
    
    /**
     * Validate CSRF token
     */
    public function validateCsrfToken($token) {
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        
        // Token is valid, generate new one for next request
        unset($_SESSION['csrf_token']);
        return true;
    }
    
    /**
     * Generate API token
     */
    public function generateApiToken($user_id) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $this->db->insert('api_tokens', [
            'user_id' => $user_id,
            'token_hash' => hash('sha256', $token),
            'expires' => $expires,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return $token;
    }
    
    /**
     * Validate API token
     */
    public function validateApiToken($token) {
        $token_hash = hash('sha256', $token);
        
        $record = $this->db->fetchOne(
            "SELECT * FROM api_tokens WHERE token_hash = ? AND expires > ?",
            [$token_hash, date('Y-m-d H:i:s')]
        );
        
        if (!$record) {
            return false;
        }
        
        return $record['user_id'];
    }
    
    /**
     * Get session data
     */
    public function getSessionData() {
        return [
            'user_id' => $_SESSION['user_id'] ?? null,
            'user_data' => $_SESSION['user_data'] ?? null,
            'last_activity' => $_SESSION['last_activity'] ?? null,
            'csrf_token' => $_SESSION['csrf_token'] ?? null
        ];
    }
    
    /**
     * Regenerate session ID
     */
    public function regenerateSession() {
        session_regenerate_id(true);
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Check if user exists
     */
    public function userExists($user_id) {
        $user = $this->db->fetchOne(
            "SELECT id FROM users WHERE user_id = ? AND deleted_at IS NULL", 
            [$user_id]
        );
        return $user !== null;
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($user_id) {
        return $this->db->fetchOne(
            "SELECT * FROM users WHERE id = ? AND deleted_at IS NULL", 
            [$user_id]
        );
    }
    
    /**
     * Get user by user ID
     */
    public function getUserByUserId($user_id) {
        return $this->db->fetchOne(
            "SELECT * FROM users WHERE user_id = ? AND deleted_at IS NULL", 
            [$user_id]
        );
    }
    
    /**
     * Get all users (admin only)
     */
    public function getAllUsers($limit = 100, $offset = 0) {
        return $this->db->fetchAll(
            "SELECT * FROM users WHERE deleted_at IS NULL ORDER BY last_login DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }
    
    /**
     * Search users
     */
    public function searchUsers($keyword) {
        return $this->db->fetchAll(
            "SELECT * FROM users 
             WHERE (user_id LIKE ? OR nama LIKE ? OR no_hp LIKE ?) 
             AND deleted_at IS NULL 
             ORDER BY last_login DESC 
             LIMIT 50",
            ["%$keyword%", "%$keyword%", "%$keyword%"]
        );
    }
    
    /**
     * Update user status (admin only)
     */
    public function updateUserStatus($user_id, $status) {
        $allowed_statuses = ['active', 'suspended', 'banned'];
        
        if (!in_array($status, $allowed_statuses)) {
            throw new Exception('Invalid status');
        }
        
        return $this->db->update('users', 
            ['status' => $status], 
            'id = ?', 
            [$user_id]
        ) > 0;
    }
    
    /**
     * Delete user (soft delete)
     */
    public function deleteUser($user_id) {
        return $this->db->update('users', 
            ['deleted_at' => date('Y-m-d H:i:s')], 
            'id = ?', 
            [$user_id]
        ) > 0;
    }
}
?>