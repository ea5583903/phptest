<?php
// Database Helper Functions

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Get user by ID
 * @param int $user_id
 * @return array|false
 */
function get_user_by_id($user_id) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get user failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user by username
 * @param string $username
 * @return array|false
 */
function get_user_by_username($username) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get user failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get user accounts
 * @param int $user_id
 * @return array
 */
function get_user_accounts($user_id) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ? ORDER BY created_at ASC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get accounts failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Get account by account number
 * @param string $account_number
 * @return array|false
 */
function get_account_by_number($account_number) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE account_number = ?");
        $stmt->execute([$account_number]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get account failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get account by ID
 * @param int $account_id
 * @return array|false
 */
function get_account_by_id($account_id) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE id = ?");
        $stmt->execute([$account_id]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get account failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Generate unique account number
 * @return string
 */
function generate_account_number() {
    $pdo = get_db();

    do {
        // Generate 10-digit account number
        $account_number = str_pad(mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);

        // Check if it exists
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE account_number = ?");
        $stmt->execute([$account_number]);
        $exists = $stmt->fetch();
    } while ($exists);

    return $account_number;
}

/**
 * Create account for user
 * @param int $user_id
 * @param string $account_type
 * @param float $initial_balance
 * @return int|false Account ID or false
 */
function create_account($user_id, $account_type = 'checking', $initial_balance = INITIAL_BALANCE) {
    $pdo = get_db();
    $account_number = generate_account_number();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO accounts (user_id, account_number, account_type, balance)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $account_number, $account_type, $initial_balance]);

        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Create account failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Update account balance
 * @param int $account_id
 * @param float $new_balance
 * @return bool
 */
function update_account_balance($account_id, $new_balance) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("
            UPDATE accounts
            SET balance = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$new_balance, $account_id]);
        return true;
    } catch (PDOException $e) {
        error_log("Update balance failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Create transaction record
 * @param int|null $from_account_id
 * @param int|null $to_account_id
 * @param float $amount
 * @param string $type
 * @param string $description
 * @return int|false Transaction ID or false
 */
function create_transaction($from_account_id, $to_account_id, $amount, $type, $description = '') {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO transactions (from_account_id, to_account_id, amount, transaction_type, description)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$from_account_id, $to_account_id, $amount, $type, $description]);

        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Create transaction failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Execute money transfer
 * @param int $from_account_id
 * @param string $to_account_number
 * @param float $amount
 * @param string $description
 * @return array Result with success/error
 */
function execute_transfer($from_account_id, $to_account_number, $amount, $description = '') {
    $pdo = get_db();

    // Validate amount
    if ($amount <= 0) {
        return ['success' => false, 'error' => 'Amount must be greater than zero'];
    }

    if ($amount < MIN_TRANSFER_AMOUNT) {
        return ['success' => false, 'error' => 'Amount is below minimum transfer limit'];
    }

    if ($amount > MAX_TRANSFER_AMOUNT) {
        return ['success' => false, 'error' => 'Amount exceeds maximum transfer limit'];
    }

    // Get source account
    $from_account = get_account_by_id($from_account_id);
    if (!$from_account) {
        return ['success' => false, 'error' => 'Source account not found'];
    }

    // Get destination account
    $to_account = get_account_by_number($to_account_number);
    if (!$to_account) {
        return ['success' => false, 'error' => 'Recipient account not found'];
    }

    // Check if same account
    if ($from_account['id'] === $to_account['id']) {
        return ['success' => false, 'error' => 'Cannot transfer to the same account'];
    }

    // Check sufficient balance
    if ($from_account['balance'] < $amount) {
        return ['success' => false, 'error' => 'Insufficient funds'];
    }

    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Deduct from sender
        $new_from_balance = $from_account['balance'] - $amount;
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$new_from_balance, $from_account['id']]);

        // Add to recipient
        $new_to_balance = $to_account['balance'] + $amount;
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$new_to_balance, $to_account['id']]);

        // Record transaction
        $stmt = $pdo->prepare("
            INSERT INTO transactions (from_account_id, to_account_id, amount, transaction_type, description)
            VALUES (?, ?, ?, 'transfer', ?)
        ");
        $stmt->execute([$from_account['id'], $to_account['id'], $amount, $description]);

        // Commit transaction
        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Transfer completed successfully',
            'new_balance' => $new_from_balance
        ];

    } catch (PDOException $e) {
        // Rollback on error
        $pdo->rollBack();
        error_log("Transfer failed: " . $e->getMessage());
        return ['success' => false, 'error' => 'Transfer failed. Please try again.'];
    }
}

/**
 * Get transaction history for user
 * @param int $user_id
 * @param int $limit
 * @param int $offset
 * @return array
 */
function get_transaction_history($user_id, $limit = 50, $offset = 0) {
    $pdo = get_db();

    try {
        // Get user's account IDs
        $accounts = get_user_accounts($user_id);
        if (empty($accounts)) {
            return [];
        }

        $account_ids = array_column($accounts, 'id');
        $placeholders = str_repeat('?,', count($account_ids) - 1) . '?';

        $stmt = $pdo->prepare("
            SELECT
                t.*,
                fa.account_number as from_account_number,
                ta.account_number as to_account_number
            FROM transactions t
            LEFT JOIN accounts fa ON t.from_account_id = fa.id
            LEFT JOIN accounts ta ON t.to_account_id = ta.id
            WHERE t.from_account_id IN ($placeholders) OR t.to_account_id IN ($placeholders)
            ORDER BY t.created_at DESC
            LIMIT ? OFFSET ?
        ");

        $params = array_merge($account_ids, $account_ids, [$limit, $offset]);
        $stmt->execute($params);

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get transactions failed: " . $e->getMessage());
        return [];
    }
}

/**
 * Check if account belongs to user
 * @param int $account_id
 * @param int $user_id
 * @return bool
 */
function verify_account_ownership($account_id, $user_id) {
    $pdo = get_db();

    try {
        $stmt = $pdo->prepare("SELECT id FROM accounts WHERE id = ? AND user_id = ?");
        $stmt->execute([$account_id, $user_id]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Verify ownership failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Get total balance for user
 * @param int $user_id
 * @return float
 */
function get_total_balance($user_id) {
    $accounts = get_user_accounts($user_id);
    $total = 0;

    foreach ($accounts as $account) {
        $total += $account['balance'];
    }

    return $total;
}
