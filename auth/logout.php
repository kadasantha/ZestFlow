<?php
/**
 * ZestFlow - User Logout Script
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

logout_user();

// Flash message for user confirmation
session_start();
set_flash_message('info', 'You have been successfully signed out.');
redirect('/auth/login.php');
