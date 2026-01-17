<?php
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
require_guest();

$error = '';

if (is_post()) {
    // Verify CSRF token
    if (!verify_csrf_token(get_post('csrf_token'))) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = sanitize_input(get_post('username'));
        $password = get_post('password');

        // Attempt authentication
        $result = authenticate_user($username, $password);

        if ($result['success']) {
            // Redirect to dashboard
            redirect('dashboard.php');
        } else {
            $error = $result['error'];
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
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-card">
            <h1><?php echo APP_NAME; ?></h1>
            <h2>Login to Your Account</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        required
                        autofocus
                        value="<?php echo htmlspecialchars(get_post('username')); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>

            <p class="auth-link">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
