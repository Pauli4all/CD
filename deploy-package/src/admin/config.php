<?php
// admin/config.php - Admin configuration

// ============================================
// INCLUDE MAIN CONFIG
// ============================================

// Include the main configuration file
require_once __DIR__ . '/../config.php';

// ============================================
// ADMIN-SPECIFIC SETTINGS
// ============================================

define('ADMIN_SESSION_TIMEOUT', 3600); // 1 hour
define('ADMIN_LOGIN_PAGE', 'login.php');
define('ADMIN_DASHBOARD', 'dashboard.php');

// ============================================
// ADMIN-SPECIFIC FUNCTIONS
// ============================================

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Require admin login
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . ADMIN_LOGIN_PAGE);
        exit;
    }
}

// Get current admin user
function getCurrentAdmin() {
    return $_SESSION['admin_user'] ?? null;
}

// Set admin session
function setAdminSession($userData) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user'] = $userData;
    $_SESSION['admin_login_time'] = time();
}

// Check if session has expired
function isAdminSessionValid() {
    if (!isset($_SESSION['admin_login_time'])) {
        return false;
    }
    return (time() - $_SESSION['admin_login_time']) < ADMIN_SESSION_TIMEOUT;
}

// Logout admin
function adminLogout() {
    $_SESSION['admin_logged_in'] = false;
    unset($_SESSION['admin_user']);
    unset($_SESSION['admin_login_time']);
    session_destroy();
}

// ============================================
// ADMIN DATABASE CONNECTION (Optional)
// ============================================

// Use the same database connection from main config
// No need to create a new connection

// If you need a separate admin connection:
function getAdminDBConnection() {
    return getDBConnection(); // Reuse the main connection
}

function getAdminPDO() {
    global $db;
    return $db; // Use the global PDO connection
}

// ============================================
// ADMIN INITIALIZATION
// ============================================

// Start session if not already started (handled in main config)
// Check session validity for admin pages
if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
    requireAdminLogin();
}
?>