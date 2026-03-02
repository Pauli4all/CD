<?php
// simple_security.php
session_start();

// Your secret string
$SECRET_STRING = '360a-ec54-438b-a55d-o02n111995';

// Function to generate a secure token
function generateToken() {
    global $SECRET_STRING;
    return md5($SECRET_STRING . session_id() . time());
}

// Function to validate token
function validateToken($token) {
    if (empty($_SESSION['security_token'])) {
        return false;
    }
    return $token === $_SESSION['security_token'];
}

// Function to set security token in session
function setSecurityToken() {
    $_SESSION['security_token'] = generateToken();
}

// Function to get current token
function getSecurityToken() {
    if (empty($_SESSION['security_token'])) {
        setSecurityToken();
    }
    return $_SESSION['security_token'];
}
?>