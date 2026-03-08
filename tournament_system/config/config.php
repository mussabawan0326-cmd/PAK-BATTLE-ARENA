<?php
/**
 * PAK BATTLE ARENA - Configuration File
 * PostgreSQL Connection (Supabase)
 */
// Supabase PostgreSQL Configuration
// UPDATE THESE WITH YOUR CORRECT SUPABASE DETAILS FROM DASHBOARD
$host = "db.YOUR_PROJECT_REF.supabase.co";  // Replace with your project ref
$port = "5432";
$dbname = "postgres";
$user = "postgres";
$pass = "YOUR_PASSWORD_HERE";  // Replace with your database password

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // PostgreSQL Connection using PDO
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;user=$user;password=$pass";
    $conn = new PDO($dsn);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}

// Global Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load Database Settings
require_once __DIR__ . "/../includes/db_settings.php";
DBSettings::load();

/**
 * CSRF Protection Functions
 */
function csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitization Functions (PostgreSQL safe)
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function sanitize_sql($data) {
    global $conn;
    $data = trim($data);
    $data = str_replace("'", "''", $data); // PostgreSQL escape
    return $data;
}

/**
 * Validation Functions
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_phone($phone) {
    return preg_match('/^03[0-9]{9}$/', $phone);
}

function validate_ff_uid($uid) {
    return preg_match('/^[0-9]{7,10}$/', $uid);
}

/**
 * Flash Messages
 */
function set_flash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash($type) {
    if (isset($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}

/**
 * PostgreSQL Helper Functions
 */
function pg_query($sql, $params = []) {
    global $conn;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function pg_insert($table, $data) {
    global $conn;
    $columns = implode(", ", array_keys($data));
    $placeholders = ":" . implode(", :", array_keys($data));
    $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt = $conn->prepare($sql);
    return $stmt->execute($data);
}

function pg_update($table, $data, $where, $whereParams = []) {
    global $conn;
    $set = [];
    foreach (array_keys($data) as $key) {
        $set[] = "$key = :$key";
    }
    $setStr = implode(", ", $set);
    $sql = "UPDATE $table SET $setStr WHERE $where";
    $stmt = $conn->prepare($sql);
    return $stmt->execute(array_merge($data, $whereParams));
}

function pg_delete($table, $where, $params = []) {
    global $conn;
    $sql = "DELETE FROM $table WHERE $where";
    $stmt = $conn->prepare($sql);
    return $stmt->execute($params);
}

function pg_last_insert_id() {
    global $conn;
    return $conn->lastInsertId();
}

function pg_num_rows($result) {
    return $result->rowCount();
}

function pg_fetch_assoc($result) {
    return $result->fetch();
}

function pg_fetch_all($result) {
    return $result->fetchAll();
}
?>

