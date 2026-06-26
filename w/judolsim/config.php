<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'judolsim_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site Configuration
define('SITE_NAME', 'JudolSim Casino');
define('SITE_URL', 'https://yogiario.my.id/judolsim');
define('ADMIN_EMAIL', 'admin@yogiario.my.id');

// Game Settings
define('MIN_DEPOSIT', 10000);
define('MAX_DEPOSIT', 10000000);
define('MIN_BET', 100);
define('MAX_BET', 100000000);
define('REGISTRATION_BONUS', 1000);
define('WELCOME_BONUS', 5000);

// Session Settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error Reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Autoload classes
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/includes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>