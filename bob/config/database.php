<?php
// Database Configuration and Connection

require_once __DIR__ . '/config.php';

// Database file path
$db_path = DATABASE_PATH . '/bank.db';

try {
    // Create PDO instance for SQLite
    $pdo = new PDO("sqlite:$db_path");

    // Set error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Enable foreign key constraints
    $pdo->exec('PRAGMA foreign_keys = ON;');

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Get database connection
 * @return PDO
 */
function get_db() {
    global $pdo;
    return $pdo;
}

/**
 * Initialize database from schema file
 * @return bool
 */
function init_database() {
    global $pdo;

    $schema_file = DATABASE_PATH . '/schema.sql';

    if (!file_exists($schema_file)) {
        return false;
    }

    try {
        $schema = file_get_contents($schema_file);
        $pdo->exec($schema);
        return true;
    } catch (PDOException $e) {
        error_log("Database initialization failed: " . $e->getMessage());
        return false;
    }
}

// Initialize database if it doesn't exist
if (!file_exists($db_path)) {
    init_database();
}
