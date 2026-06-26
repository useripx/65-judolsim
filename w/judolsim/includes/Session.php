<?php
/**
 * Session Management Class
 * Handles session operations with enhanced security
 */

class Session {
    private $sessionStarted = false;
    
    public function __construct() {
        if (!$this->sessionStarted) {
            $this->start();
        }
    }
    
    /**
     * Start session with security headers
     */
    public function start() {
        if ($this->sessionStarted) {
            return true;
        }
        
        // Session configuration
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.use_strict_mode', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_lifetime', 0); // Until browser closes
        ini_set('session.gc_maxlifetime', 1800); // 30 minutes
        
        // Start session
        session_start();
        $this->sessionStarted = true;
        
        // Regenerate session ID periodically
        $this->regenerate();
        
        return true;
    }
    
    /**
     * Set session value
     */
    public function set($key, $value) {
        $_SESSION[$key] = $value;
        return $this;
    }
    
    /**
     * Get session value
     */
    public function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Check if session key exists
     */
    public function has($key) {
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove session key
     */
    public function remove($key) {
        if ($this->has($key)) {
            unset($_SESSION[$key]);
        }
        return $this;
    }
    
    /**
     * Clear all session data
     */
    public function clear() {
        session_unset();
        return $this;
    }
    
    /**
     * Destroy session
     */
    public function destroy() {
        if ($this->sessionStarted) {
            session_destroy();
            $this->sessionStarted = false;
        }
        return $this;
    }
    
    /**
     * Regenerate session ID
     */
    public function regenerate() {
        if (!$this->sessionStarted) {
            return $this;
        }
        
        // Regenerate every 5 minutes
        if (!isset($_SESSION['last_regeneration']) || 
            time() - $_SESSION['last_regeneration'] > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
        
        return $this;
    }
    
    /**
     * Flash message (one-time message)
     */
    public function flash($key, $value = null) {
        if ($value === null) {
            $value = $this->get($key);
            $this->remove($key);
            return $value;
        }
        
        $this->set($key, $value);
        return $this;
    }
    
    /**
     * Set flash message by type
     */
    public function setFlash($type, $message) {
        return $this->set('flash_' . $type, $message);
    }
    
    /**
     * Get flash message by type
     */
    public function getFlash($type) {
        return $this->flash('flash_' . $type);
    }
    
    /**
     * Check if flash message exists
     */
    public function hasFlash($type) {
        return $this->has('flash_' . $type);
    }
    
    /**
     * Set form errors
     */
    public function setErrors($errors) {
        return $this->set('form_errors', $errors);
    }
    
    /**
     * Get form errors
     */
    public function getErrors() {
        return $this->flash('form_errors', []);
    }
    
    /**
     * Check if form has errors
     */
    public function hasErrors() {
        return $this->has('form_errors');
    }
    
    /**
     * Add form error
     */
    public function addError($field, $message) {
        $errors = $this->get('form_errors', []);
        $errors[$field] = $message;
        return $this->set('form_errors', $errors);
    }
    
    /**
     * Get error for specific field
     */
    public function getError($field) {
        $errors = $this->get('form_errors', []);
        return $errors[$field] ?? null;
    }
    
    /**
     * Set old form input
     */
    public function setOldInput($data) {
        return $this->set('old_input', $data);
    }
    
    /**
     * Get old form input
     */
    public function getOldInput($key = null, $default = null) {
        $old = $this->get('old_input', []);
        
        if ($key === null) {
            return $old;
        }
        
        return $old[$key] ?? $default;
    }
    
    /**
     * Clear old input
     */
    public function clearOldInput() {
        return $this->remove('old_input');
    }
    
    /**
     * Set validation rules
     */
    public function setValidationRules($rules) {
        return $this->set('validation_rules', $rules);
    }
    
    /**
     * Get validation rules
     */
    public function getValidationRules() {
        return $this->get('validation_rules', []);
    }
    
    /**
     * Check if user has role/permission
     */
    public function hasPermission($permission) {
        $user = $this->get('user_data');
        
        if (!$user) {
            return false;
        }
        
        // Check admin permissions
        if ($user['is_admin'] == 1) {
            return true;
        }
        
        // Check VIP permissions
        if ($permission === 'vip' && $user['is_vip'] == 1) {
            return true;
        }
        
        // Add more permission checks as needed
        return false;
    }
    
    /**
     * Get session ID
     */
    public function getId() {
        return session_id();
    }
    
    /**
     * Get session name
     */
    public function getName() {
        return session_name();
    }
    
    /**
     * Get session status
     */
    public function getStatus() {
        return session_status();
    }
    
    /**
     * Set session cookie parameters
     */
    public function setCookieParams($lifetime, $path, $domain, $secure, $httponly) {
        session_set_cookie_params($lifetime, $path, $domain, $secure, $httponly);
        return $this;
    }
    
    /**
     * Get session cookie parameters
     */
    public function getCookieParams() {
        return session_get_cookie_params();
    }
    
    /**
     * Save session and close
     */
    public function save() {
        session_write_close();
        $this->sessionStarted = false;
        return $this;
    }
    
    /**
     * Set CSRF token
     */
    public function setCsrfToken() {
        if (!$this->has('csrf_token')) {
            $token = bin2hex(random_bytes(32));
            $this->set('csrf_token', $token);
        }
        return $this->get('csrf_token');
    }
    
    /**
     * Get CSRF token
     */
    public function getCsrfToken() {
        return $this->get('csrf_token');
    }
    
    /**
     * Validate CSRF token
     */
    public function validateCsrfToken($token) {
        $sessionToken = $this->get('csrf_token');
        
        if (!$sessionToken || !$token || !hash_equals($sessionToken, $token)) {
            return false;
        }
        
        // Generate new token for next request
        $this->remove('csrf_token');
        return true;
    }
    
    /**
     * Set session variable with expiration
     */
    public function setWithExpiration($key, $value, $seconds) {
        $_SESSION[$key] = [
            'value' => $value,
            'expires' => time() + $seconds
        ];
        return $this;
    }
    
    /**
     * Get session variable with expiration
     */
    public function getWithExpiration($key, $default = null) {
        if (!$this->has($key)) {
            return $default;
        }
        
        $data = $this->get($key);
        
        if (!isset($data['value'], $data['expires']) || $data['expires'] < time()) {
            $this->remove($key);
            return $default;
        }
        
        return $data['value'];
    }
    
    /**
     * Set user activity timestamp
     */
    public function setActivity() {
        return $this->set('last_activity', time());
    }
    
    /**
     * Check if session has expired
     */
    public function isExpired($timeout = 1800) {
        $lastActivity = $this->get('last_activity');
        
        if (!$lastActivity) {
            return true;
        }
        
        return (time() - $lastActivity) > $timeout;
    }
    
    /**
     * Get all session data (for debugging)
     */
    public function getAll() {
        return $_SESSION;
    }
    
    /**
     * Count session variables
     */
    public function count() {
        return count($_SESSION);
    }
    
    /**
     * Get session size in bytes (approximate)
     */
    public function getSize() {
        return strlen(serialize($_SESSION));
    }
    
    /**
     * Garbage collection (clean expired sessions)
     */
    public function gc() {
        // This would be handled by PHP's session garbage collector
        // Custom implementation if needed
        return $this;
    }
    
    /**
     * Session hijacking detection
     */
    public function detectHijacking() {
        $fingerprint = $this->getFingerprint();
        $sessionFingerprint = $this->get('session_fingerprint');
        
        if (!$sessionFingerprint) {
            $this->set('session_fingerprint', $fingerprint);
            return false;
        }
        
        if ($sessionFingerprint !== $fingerprint) {
            $this->destroy();
            return true;
        }
        
        return false;
    }
    
    /**
     * Generate session fingerprint
     */
    private function getFingerprint() {
        $components = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '',
            // Add more components as needed
        ];
        
        return hash('sha256', implode('|', $components));
    }
    
    /**
     * Set multiple session variables
     */
    public function setMultiple(array $data) {
        foreach ($data as $key => $value) {
            $this->set($key, $value);
        }
        return $this;
    }
    
    /**
     * Get multiple session variables
     */
    public function getMultiple(array $keys) {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key);
        }
        return $result;
    }
    
    /**
     * Remove multiple session variables
     */
    public function removeMultiple(array $keys) {
        foreach ($keys as $key) {
            $this->remove($key);
        }
        return $this;
    }
}
?>