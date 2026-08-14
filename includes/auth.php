<?php
/**
 * Authentication helpers
 * 
 * Provides login, logout, and session management functions.
 * Include this file in pages that need authentication.
 */

require_once __DIR__ . '/functions.php';
startSecureSession();

/**
 * Attempt to log in a user
 * 
 * @param string $email
 * @param string $password
 * @param string $role Expected role ('admin' or 'voter')
 * @return bool True if login is successful
 */
function attemptLogin($email, $password, $role) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND role = ?');
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] !== 'active') {
            setFlash('error', 'Your account has been deactivated. Please contact the administrator.');
            return false;
        }
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        return true;
    }

    return false;
}

/**
 * Log out the current user
 */
function logoutUser() {
    // Unset all session variables
    $_SESSION = [];

    // Destroy the session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Destroy the session
    session_destroy();
}