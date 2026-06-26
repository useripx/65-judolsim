<?php
// check_access.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔐 Checking Access for yogiari1_judol</h2>";

// Test connection with the user
$tests = [
    ['user' => 'yogiari1_judol', 'pass' => '!Makalah316', 'db' => 'yogiari1_judolis'],
    ['user' => 'yogiari1_judol', 'pass' => '!Makalah316', 'db' => ''],
    ['user' => 'yogiari1', 'pass' => 'password_cpanel', 'db' => 'yogiari1_judolis']
];

foreach ($tests as $test) {
    echo "<h3>Testing: {$test['user']}" . ($test['db'] ? " → {$test['db']}" : "") . "</h3>";
    
    try {
        $conn = @new mysqli('localhost', $test['user'], $test['pass'], $test['db']);
        
        if ($conn->connect_error) {
            echo "❌ Connection failed: " . $conn->connect_error . "<br>";
            
            // Try to connect without database first
            if ($test['db']) {
                $conn2 = @new mysqli('localhost', $test['user'], $test['pass']);
                if (!$conn2->connect_error) {
                    echo "✅ Can connect to MySQL server<br>";
                    $conn2->close();
                }
            }
        } else {
            echo "✅ Connection successful!<br>";
            
            // Check privileges
            $result = $conn->query("SHOW GRANTS FOR CURRENT_USER()");
            if ($result) {
                echo "<strong>Privileges:</strong><br>";
                while ($row = $result->fetch_array()) {
                    echo "• " . $row[0] . "<br>";
                }
            }
            
            // Check tables
            if ($test['db']) {
                $result = $conn->query("SHOW TABLES");
                echo "<strong>Tables in {$test['db']}:</strong> " . $result->num_rows . "<br>";
            }
            
            $conn->close();
        }
    } catch (Exception $e) {
        echo "❌ Exception: " . $e->getMessage() . "<br>";
    }
    
    echo "<hr>";
}

echo "<h3>💡 Next Steps:</h3>";
echo "1. If connection fails, password might be wrong<br>";
echo "2. If can connect but no database access, user needs privileges<br>";
echo "3. If no tables exist, need to import database schema<br>";
?>