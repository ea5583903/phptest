<?php
require_once __DIR__ . '/../includes/auth.php';

// Logout user
logout_user();

// Redirect to login page
redirect('login.php');
