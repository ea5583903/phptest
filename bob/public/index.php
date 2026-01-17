<?php
require_once __DIR__ . '/../includes/auth.php';

// Redirect based on login status
if (is_logged_in()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
