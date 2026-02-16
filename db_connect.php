<?php
// db_connect.php
try {
    $host = '127.0.0.1';
    $port = '3306'; // Default MySQL/MariaDB port
    $dbname = 'saththar_feeds_db';
    $username = 'root'; // XAMPP default
    $password = ''; // XAMPP default (empty)

    // Initialize PDO with UTF-8 and error handling
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    error_log("Database connection successful: $host:$port, $dbname, script: " . ($_SERVER['SCRIPT_NAME'] ?? 'unknown'));

    // Test query to verify database existence
    $pdo->query("SELECT 1 FROM users LIMIT 1");
} catch (PDOException $e) {
    $errorMessage = "Database connection failed in " . ($_SERVER['SCRIPT_NAME'] ?? 'unknown') . ": " . $e->getMessage();
    error_log($errorMessage);

    // Set session error if session is active
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['db_error'] = $errorMessage;
    }

    $pdo = null;

    // Return JSON error for AJAX requests
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
        exit;
    }

    // For non-AJAX requests, throw exception to display error
    throw new PDOException($e->getMessage(), (int)$e->getCode());
}

// Compatibility for legacy code expecting $conn
$conn = &$pdo; // Alias $pdo to $conn for backward compatibility

// Security note: For production, set a strong password for the database user and update $username/$password.
?>