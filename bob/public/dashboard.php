<?php
require_once __DIR__ . '/../includes/auth.php';

// Require authentication
require_auth();

$user = get_logged_in_user();
$accounts = get_user_accounts($_SESSION['user_id']);
$recent_transactions = get_transaction_history($_SESSION['user_id'], 5);
$total_balance = get_total_balance($_SESSION['user_id']);

// Get flash messages
$flash_messages = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-brand"><?php echo APP_NAME; ?></h1>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="transfer.php">Transfer</a>
                <a href="history.php">History</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h2>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</h2>
            <p class="text-muted">Manage your accounts and transactions</p>
        </div>

        <?php foreach ($flash_messages as $flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endforeach; ?>

        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-label">Total Balance</div>
                <div class="stat-value"><?php echo format_currency($total_balance); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Accounts</div>
                <div class="stat-value"><?php echo count($accounts); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Recent Transactions</div>
                <div class="stat-value"><?php echo count($recent_transactions); ?></div>
            </div>
        </div>

        <div class="section">
            <h3>Your Accounts</h3>
            <div class="accounts-grid">
                <?php foreach ($accounts as $account): ?>
                    <div class="account-card">
                        <div class="account-header">
                            <span class="account-type"><?php echo ucfirst($account['account_type']); ?> Account</span>
                        </div>
                        <div class="account-number">
                            <?php echo htmlspecialchars($account['account_number']); ?>
                        </div>
                        <div class="account-balance">
                            <?php echo format_currency($account['balance']); ?>
                        </div>
                        <div class="account-footer">
                            <small class="text-muted">
                                Opened: <?php echo format_datetime($account['created_at'], 'M d, Y'); ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($recent_transactions)): ?>
            <div class="section">
                <h3>Recent Transactions</h3>
                <div class="transactions-list">
                    <?php
                    $user_account_ids = array_column($accounts, 'id');
                    foreach ($recent_transactions as $transaction):
                        $is_incoming = in_array($transaction['to_account_id'], $user_account_ids);
                        $is_outgoing = in_array($transaction['from_account_id'], $user_account_ids);
                        $type_class = $is_incoming ? 'incoming' : 'outgoing';
                        $sign = $is_incoming ? '+' : '-';
                    ?>
                        <div class="transaction-item <?php echo $type_class; ?>">
                            <div class="transaction-info">
                                <div class="transaction-type">
                                    <?php if ($is_incoming): ?>
                                        Received from <?php echo htmlspecialchars($transaction['from_account_number']); ?>
                                    <?php else: ?>
                                        Sent to <?php echo htmlspecialchars($transaction['to_account_number']); ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($transaction['description']): ?>
                                    <div class="transaction-description">
                                        <?php echo htmlspecialchars($transaction['description']); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="transaction-date">
                                    <?php echo format_datetime($transaction['created_at']); ?>
                                </div>
                            </div>
                            <div class="transaction-amount <?php echo $type_class; ?>">
                                <?php echo $sign . format_currency($transaction['amount']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="history.php" class="btn btn-secondary">View All Transactions</a>
            </div>
        <?php endif; ?>

        <div class="quick-actions">
            <a href="transfer.php" class="btn btn-primary btn-large">Transfer Money</a>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
