<?php
// config.php - Main configuration file

// ============================================
// DATABASE CONFIGURATION
// ============================================

define('DB_HOST', 'db');          // Use 'db' for Docker, 'localhost' for local
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'projects_work');

// ============================================
// DATABASE CONNECTION FUNCTIONS
// ============================================

// Only define if it doesn't exist yet
if (!function_exists('getDBConnection')) {
    function getDBConnection() {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        return $conn;
    }
}

if (!function_exists('getPDOConnection')) {
    function getPDOConnection() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            return $pdo;
        } catch (PDOException $e) {
            error_log("PDO Connection failed: " . $e->getMessage());
            return null;
        }
    }
}

// ============================================
// GLOBAL CONNECTION OBJECTS
// ============================================

// Create global PDO connection
$db = getPDOConnection();

// Create global MySQLi connection (if needed)
$mysqli = getDBConnection();

// ============================================
// SESSION & TIMEZONE
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Lagos');

// ============================================
// HELPER FUNCTIONS
// ============================================

if (!function_exists('escapeHtml')) {
    function escapeHtml($text) {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date) {
        if (!$date || $date === '0000-00-00') return 'Not specified';
        try {
            return (new DateTime($date))->format('F j, Y');
        } catch (Exception $e) {
            return $date;
        }
    }
}

if (!function_exists('getStatusColor')) {
    function getStatusColor($status) {
        $colors = [
            'planned' => '#3498db',
            'ongoing' => '#f39c12',
            'completed' => '#2ecc71',
            'delayed' => '#e74c3c'
        ];
        return $colors[$status] ?? '#95a5a6';
    }
}
?>