<?php
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
require_guest();

$error = '';
$success = '';

if (is_post()) {
    // Verify CSRF token
    if (!verify_csrf_token(get_post('csrf_token'))) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = sanitize_input(get_post('username'));
        $email = sanitize_input(get_post('email'));
        $password = get_post('password');
        $confirm_password = get_post('confirm_password');
        $full_name = sanitize_input(get_post('full_name'));

        // Validate passwords match
        if ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } else {
            // Attempt registration
            $result = register_user($username, $email, $password, $full_name);

            if ($result['success']) {
                $success = $result['message'];
                // Redirect to login after 2 seconds
                header("refresh:2;url=login.php");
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
    <title>Register - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-card">
            <h1><?php echo APP_NAME; ?></h1>
            <h2>Create Account</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <p>Redirecting to login...</p>
                </div>
            <?php else: ?>
                <form method="POST" action="register.php" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            required
                            pattern="[a-zA-Z0-9_]{3,50}"
                            title="3-50 characters, letters, numbers, and underscores only"
                            value="<?php echo htmlspecialchars(get_post('username')); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            required
                            value="<?php echo htmlspecialchars(get_post('email')); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            required
                            value="<?php echo htmlspecialchars(get_post('full_name')); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                        >
                        <small>Min <?php echo PASSWORD_MIN_LENGTH; ?> characters, include uppercase, lowercase, and numbers</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Register</button>
                </form>

                <p class="auth-link">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
