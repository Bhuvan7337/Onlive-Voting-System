<?php
/**
 * Logout Page - Destroys session and redirects to home
 */
require_once __DIR__ . '/includes/auth.php';

logoutUser();

// Start a fresh session to store the success message
startSecureSession();
setFlash('info', 'You have been logged out successfully.');
redirect(BASE_URL . 'index.php');