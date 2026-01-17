<?php
// Authentication Functions

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/helpers.php';

/**
 * Register new user
 * @param string $username
 * @param string $email
 * @param string $password
 * @param string $full_name
 * @return array Result with success/error
 */
function register_user($username, $email, $password, $full_name) {
    $pdo = get_db();

    // Validate inputs
    if (!validate_username($username)) {
        return ['success' => false, 'error' => 'Invalid username format. Use 3-50 alphanumeric characters and underscores only.'];
    }

    if (!validate_email($email)) {
        return ['success' => false, 'error' => 'Invalid email address'];
    }

    $password_check = validate_password($password);
    if (!$password_check['valid']) {
        return ['success' => false, 'error' => implode(', ', $password_check['errors'])];
    }

    if (empty($full_name)) {
        return ['success' => false, 'error' => 'Full name is required'];
    }

    // Check if username exists
    if (get_user_by_username($username)) {
        return ['success' => false, 'error' => 'Username already exists'];
    }

    // Check if email exists
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'error' => 'Email already registered'];
        }
    } catch (PDOException $e) {
        error_log("Email check failed: " . $e->getMessage());
        return ['success' => false, 'error' => 'Registration failed'];
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_ARGON2ID);

    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Create user
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$username, $email, $password_hash, $full_name]);
        $user_id = $pdo->lastInsertId();

        // Create default checking account with initial balance
        $account_id = create_account($user_id, 'checking', INITIAL_BALANCE);

        if (!$account_id) {
            throw new Exception("Failed to create account");
        }

        // Commit transaction
        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Registration successful! You can now log in.',
            'user_id' => $user_id
        ];

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Registration failed: " . $e->getMessage());
        return ['success' => false, 'error' => 'Registration failed. Please try again.'];
    }
}

/**
 * Authenticate user
 * @param string $username
 * @param string $password
 * @return array Result with success/error
 */
function authenticate_user($username, $password) {
    // Get user
    $user = get_user_by_username($username);

    if (!$user) {
        return ['success' => false, 'error' => 'Invalid username or password'];
    }

    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'Invalid username or password'];
    }

    // Create session token
    $token = create_db_session($user['id']);

    if (!$token) {
        return ['success' => false, 'error' => 'Login failed. Please try again.'];
    }

    // Store token in PHP session
    $_SESSION['session_token'] = $token;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];

    // Regenerate session ID for security
    session_regenerate_id(true);

    return [
        'success' => true,
        'message' => 'Login successful!',
        'user' => $user
    ];
}

/**
 * Check if user is logged in
 * @return bool
 */
function is_logged_in() {
    if (!isset($_SESSION['session_token']) || !isset($_SESSION['user_id'])) {
        return false;
    }

    // Validate session token
    $session = validate_session_token($_SESSION['session_token']);

    if (!$session) {
        // Invalid or expired session
        logout_user();
        return false;
    }

    // Refresh session expiry
    refresh_session($_SESSION['session_token']);

    return true;
}

/**
 * Get current logged in user
 * @return array|null
 */
function get_logged_in_user() {
    if (!is_logged_in()) {
        return null;
    }

    return get_user_by_id($_SESSION['user_id']);
}

/**
 * Logout user
 */
function logout_user() {
    if (isset($_SESSION['session_token'])) {
        destroy_session($_SESSION['session_token']);
    }

    // Clear session data
    $_SESSION = [];

    // Destroy session cookie
    if (isset($_COOKIE[SESSION_NAME])) {
        setcookie(SESSION_NAME, '', time() - 3600, '/');
    }

    // Destroy session
    session_destroy();
}

/**
 * Require authentication (redirect if not logged in)
 * @param string $redirect_to
 */
function require_auth($redirect_to = 'login.php') {
    if (!is_logged_in()) {
        redirect($redirect_to);
    }
}

/**
 * Require guest (redirect if logged in)
 * @param string $redirect_to
 */
function require_guest($redirect_to = 'dashboard.php') {
    if (is_logged_in()) {
        redirect($redirect_to);
    }
}
