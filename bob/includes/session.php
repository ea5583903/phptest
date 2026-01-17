<?php
// Session Management

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Initialize secure session
 */
function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        // Session configuration for security
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
        ini_set('session.cookie_samesite', 'Strict');

        session_name(SESSION_NAME);
        session_start();

        // Regenerate session ID periodically
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * Create database session for user
 * @param int $user_id
 * @return string Session token
 */
function create_db_session($user_id) {
    $pdo = get_db();
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    try {
        // Clean old sessions for this user
        $stmt = $pdo->prepare("DELETE FROM sessions WHERE user_id = ? AND expires_at < ?");
        $stmt->execute([$user_id, date('Y-m-d H:i:s')]);

        // Create new session
        $stmt = $pdo->prepare("
            INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $token, $ip_address, $user_agent, $expires_at]);

        return $token;
    } catch (PDOException $e) {
        error_log("Session creation failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Validate session token
 * @param string $token
 * @return array|false User session data or false
 */
function validate_session_token($token) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("
            SELECT s.*, u.id as user_id, u.username, u.full_name
            FROM sessions s
            JOIN users u ON s.user_id = u.id
            WHERE s.session_token = ? AND s.expires_at > ?
        ");
        $stmt->execute([$token, date('Y-m-d H:i:s')]);

        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Session validation failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Destroy session
 * @param string $token
 * @return bool
 */
function destroy_session($token) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_token = ?");
        $stmt->execute([$token]);
        return true;
    } catch (PDOException $e) {
        error_log("Session destruction failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Clean expired sessions
 */
function clean_expired_sessions() {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("DELETE FROM sessions WHERE expires_at < ?");
        $stmt->execute([date('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        error_log("Session cleanup failed: " . $e->getMessage());
    }
}

/**
 * Update session expiry
 * @param string $token
 */
function refresh_session($token) {
    $pdo = get_db();
    $expires_at = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

    try {
        $stmt = $pdo->prepare("UPDATE sessions SET expires_at = ? WHERE session_token = ?");
        $stmt->execute([$expires_at, $token]);
    } catch (PDOException $e) {
        error_log("Session refresh failed: " . $e->getMessage());
    }
}

// Initialize session automatically
init_session();

// Clean old sessions occasionally (1% chance)
if (rand(1, 100) === 1) {
    clean_expired_sessions();
}
