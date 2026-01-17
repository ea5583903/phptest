<?php
// FakeBank Configuration File

// Application Settings
define('APP_NAME', 'FakeBank');
define('APP_VERSION', '1.0.0');

// Session Settings
define('SESSION_LIFETIME', 1800); // 30 minutes in seconds
define('SESSION_NAME', 'FAKEBANK_SESSION');

// Banking Settings
define('INITIAL_BALANCE', 1000.00);
define('CURRENCY', 'USD');
define('CURRENCY_SYMBOL', '$');
define('MIN_TRANSFER_AMOUNT', 0.01);
define('MAX_TRANSFER_AMOUNT', 10000.00);

// Security Settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes in seconds
define('PASSWORD_MIN_LENGTH', 8);

// Timezone
date_default_timezone_set('America/New_York');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Path Constants
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('DATABASE_PATH', ROOT_PATH . '/database');
