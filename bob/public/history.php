<?php
require_once __DIR__ . '/../includes/auth.php';

// Require authentication
require_auth();

$user = get_logged_in_user();
$accounts = get_user_accounts($_SESSION['user_id']);
$user_account_ids = array_column($accounts, 'id');

// Pagination
$page = max(1, (int)get_get('page', 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get transactions
$transactions = get_transaction_history($_SESSION['user_id'], $per_page, $offset);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-brand"><?php echo APP_NAME; ?></h1>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="transfer.php">Transfer</a>
                <a href="history.php" class="active">History</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h2>Transaction History</h2>
            <p class="text-muted">View all your past transactions</p>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="empty-state">
                <p>No transactions found</p>
                <a href="transfer.php" class="btn btn-primary">Make Your First Transfer</a>
            </div>
        <?php else: ?>
            <div class="transactions-table">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>From/To</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction):
                            $is_incoming = in_array($transaction['to_account_id'], $user_account_ids);
                            $is_outgoing = in_array($transaction['from_account_id'], $user_account_ids);
                            $type_class = $is_incoming ? 'incoming' : 'outgoing';
                            $sign = $is_incoming ? '+' : '-';
                        ?>
                            <tr class="transaction-row <?php echo $type_class; ?>">
                                <td><?php echo format_datetime($transaction['created_at']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $type_class; ?>">
                                        <?php echo $is_incoming ? 'Received' : 'Sent'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($is_incoming): ?>
                                        From: <?php echo htmlspecialchars($transaction['from_account_number']); ?>
                                    <?php else: ?>
                                        To: <?php echo htmlspecialchars($transaction['to_account_number']); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    echo $transaction['description']
                                        ? htmlspecialchars($transaction['description'])
                                        : '<span class="text-muted">No description</span>';
                                    ?>
                                </td>
                                <td class="amount <?php echo $type_class; ?>">
                                    <strong><?php echo $sign . format_currency($transaction['amount']); ?></strong>
                                </td>
                                <td>
                                    <span class="status-<?php echo $transaction['status']; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (count($transactions) === $per_page): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="btn btn-secondary">Previous</a>
                    <?php endif; ?>
                    <span class="page-info">Page <?php echo $page; ?></span>
                    <a href="?page=<?php echo $page + 1; ?>" class="btn btn-secondary">Next</a>
                </div>
            <?php elseif ($page > 1): ?>
                <div class="pagination">
                    <a href="?page=<?php echo $page - 1; ?>" class="btn btn-secondary">Previous</a>
                    <span class="page-info">Page <?php echo $page; ?></span>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="quick-actions">
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
