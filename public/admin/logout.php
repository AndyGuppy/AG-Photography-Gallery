<?php
/**
 * Admin Logout Page
 * 
 * Handles user logout and session destruction.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use ImageGalleryCMS\Auth\AuthenticationSystem;

$auth = new AuthenticationSystem();

// Perform logout
$auth->logout();

// Redirect to public home page
header('Location: ../index.php');
exit;
