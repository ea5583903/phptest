<?php
require_once __DIR__ . '/../includes/auth.php';

// Require authentication
require_auth();

$user = get_logged_in_user();
$accounts = get_user_accounts($_SESSION['user_id']);
$error = '';
$success = '';

if (is_post()) {
    // Verify CSRF token
    if (!verify_csrf_token(get_post('csrf_token'))) {
        $error = 'Invalid request. Please try again.';
    } else {
        $from_account_id = (int)get_post('from_account_id');
        $to_account_number = sanitize_input(get_post('to_account_number'));
        $amount = (float)get_post('amount');
        $description = sanitize_input(get_post('description'));

        // Verify account ownership
        if (!verify_account_ownership($from_account_id, $_SESSION['user_id'])) {
            $error = 'Invalid account selected';
        } else {
            // Execute transfer
            $result = execute_transfer($from_account_id, $to_account_number, $amount, $description);

            if ($result['success']) {
                set_flash('success', $result['message'] . ' New balance: ' . format_currency($result['new_balance']));
                redirect('dashboard.php');
            } else {
                $error = $result['error'];
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Money - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-brand"><?php echo APP_NAME; ?></h1>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="transfer.php" class="active">Transfer</a>
                <a href="history.php">History</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h2>Transfer Money</h2>
            <p class="text-muted">Send money to another account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="transfer-container">
            <form method="POST" action="transfer.php" class="transfer-form" id="transferForm">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="form-group">
                    <label for="from_account_id">From Account</label>
                    <select id="from_account_id" name="from_account_id" required>
                        <option value="">Select an account</option>
                        <?php foreach ($accounts as $account): ?>
                            <option
                                value="<?php echo $account['id']; ?>"
                                data-balance="<?php echo $account['balance']; ?>"
                                <?php echo (get_post('from_account_id') == $account['id']) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($account['account_number']); ?>
                                - <?php echo format_currency($account['balance']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="to_account_number">To Account Number</label>
                    <input
                        type="text"
                        id="to_account_number"
                        name="to_account_number"
                        required
                        pattern="[0-9]{10}"
                        title="10-digit account number"
                        placeholder="Enter 10-digit account number"
                        value="<?php echo htmlspecialchars(get_post('to_account_number')); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="amount">Amount (<?php echo CURRENCY_SYMBOL; ?>)</label>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        required
                        min="<?php echo MIN_TRANSFER_AMOUNT; ?>"
                        max="<?php echo MAX_TRANSFER_AMOUNT; ?>"
                        step="0.01"
                        placeholder="0.00"
                        value="<?php echo htmlspecialchars(get_post('amount')); ?>"
                    >
                    <small>
                        Min: <?php echo format_currency(MIN_TRANSFER_AMOUNT); ?>,
                        Max: <?php echo format_currency(MAX_TRANSFER_AMOUNT); ?>
                    </small>
                </div>

                <div class="form-group">
                    <label for="description">Description (Optional)</label>
                    <input
                        type="text"
                        id="description"
                        name="description"
                        maxlength="255"
                        placeholder="e.g., Rent payment, Dinner split"
                        value="<?php echo htmlspecialchars(get_post('description')); ?>"
                    >
                </div>

                <div class="transfer-summary" id="transferSummary" style="display: none;">
                    <h4>Transfer Summary</h4>
                    <div class="summary-item">
                        <span>Amount:</span>
                        <strong id="summaryAmount">$0.00</strong>
                    </div>
                    <div class="summary-item">
                        <span>Available Balance:</span>
                        <span id="summaryBalance">$0.00</span>
                    </div>
                    <div class="summary-item">
                        <span>Balance After Transfer:</span>
                        <strong id="summaryNewBalance">$0.00</strong>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-large">Transfer Money</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
