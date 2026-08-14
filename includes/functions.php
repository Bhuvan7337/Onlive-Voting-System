<?php
/**
 * Core Helper Functions
 * 
 * Contains reusable functions for security, validation,
 * flash messages, and common operations.
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Start a secure session
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Generate a CSRF token and store it in the session
 * 
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a CSRF token
 * 
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output a hidden CSRF token field
 */
function csrfField() {
    echo '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

/**
 * Sanitize output to prevent XSS
 * 
 * @param string $data
 * @return string
 */
function e($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

/**
 * Set a flash message
 * 
 * @param string $type success|error|warning|info
 * @param string $message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear the flash message
 * 
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display a flash message as a Bootstrap alert
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'];
        $message = $flash['message'];
        $alertClass = 'alert-success';
        if ($type === 'error') $alertClass = 'alert-danger';
        if ($type === 'warning') $alertClass = 'alert-warning';
        if ($type === 'info') $alertClass = 'alert-info';
        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">'
            . e($message)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
}

/**
 * Redirect to a URL
 * 
 * @param string $url
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Check if the current user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if the current user is an admin
 * 
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Check if the current user is a voter
 * 
 * @return bool
 */
function isVoter() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'voter';
}

/**
 * Require admin authentication - redirect if not admin
 */
function requireAdmin() {
    startSecureSession();
    if (!isLoggedIn()) {
        redirect(BASE_URL . 'admin/login.php');
    }
    if (!isAdmin()) {
        // A logged-in voter trying to access admin pages -> send to their dashboard
        redirect(BASE_URL . 'voter/dashboard.php');
    }
}

/**
 * Require voter authentication - redirect if not voter
 */
function requireVoter() {
    startSecureSession();
    if (!isLoggedIn()) {
        redirect(BASE_URL . 'voter/login.php');
    }
    if (!isVoter()) {
        // A logged-in admin trying to access voter pages -> send to their dashboard
        redirect(BASE_URL . 'admin/dashboard.php');
    }
}

/**
 * Validate email format
 * 
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (10-15 digits, optional + prefix)
 * 
 * @param string $phone
 * @return bool
 */
function isValidPhone($phone) {
    return preg_match('/^\+?[0-9]{10,15}$/', $phone) === 1;
}

/**
 * Check password strength
 * Minimum 8 chars, at least one uppercase, one lowercase, one digit
 * 
 * @param string $password
 * @return bool
 */
function isStrongPassword($password) {
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

/**
 * Get election status based on dates
 * 
 * @param string $startDate
 * @param string $endDate
 * @return string upcoming|active|completed
 */
function getElectionStatus($startDate, $endDate) {
    $now = date('Y-m-d H:i:s');
    if ($now < $startDate) return 'upcoming';
    if ($now > $endDate) return 'completed';
    return 'active';
}

/**
 * Format a date for display
 * 
 * @param string $date
 * @return string
 */
function formatDate($date) {
    return date('d M Y, h:i A', strtotime($date));
}

/**
 * Get a status badge HTML
 * 
 * @param string $status
 * @return string
 */
function statusBadge($status) {
    $map = [
        'active' => 'success',
        'upcoming' => 'warning',
        'completed' => 'secondary',
        'inactive' => 'danger',
    ];
    $color = isset($map[$status]) ? $map[$status] : 'secondary';
    return '<span class="badge bg-' . $color . '">' . e(ucfirst($status)) . '</span>';
}

/**
 * Check if a voter has already voted in an election
 * 
 * @param int $electionId
 * @param int $voterId
 * @return bool
 */
function hasVoted($electionId, $voterId) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id FROM votes WHERE election_id = ? AND voter_id = ?');
    $stmt->execute([$electionId, $voterId]);
    return $stmt->fetch() !== false;
}

/**
 * Get total votes for an election
 * 
 * @param int $electionId
 * @return int
 */
function getTotalVotes($electionId) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM votes WHERE election_id = ?');
    $stmt->execute([$electionId]);
    return (int)$stmt->fetch()['total'];
}

/**
 * Get the winner of an election
 * 
 * @param int $electionId
 * @return array|null
 */
function getElectionWinner($electionId) {
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT c.id, c.name, c.party, COUNT(v.id) as votes
         FROM candidates c
         LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = c.election_id
         WHERE c.election_id = ?
         GROUP BY c.id
         ORDER BY votes DESC
         LIMIT 1'
    );
    $stmt->execute([$electionId]);
    $winner = $stmt->fetch();
    return $winner ?: null;
}

/**
 * Get the candidate a voter voted for in an election
 * 
 * @param int $electionId
 * @param int $voterId
 * @return array|null
 */
function getVoterChoice($electionId, $voterId) {
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'SELECT c.id, c.name, c.party, c.photo, v.voted_at
         FROM votes v
         JOIN candidates c ON c.id = v.candidate_id
         WHERE v.election_id = ? AND v.voter_id = ?'
    );
    $stmt->execute([$electionId, $voterId]);
    return $stmt->fetch() ?: null;
}

/**
 * Get a user by ID
 * 
 * @param int $id
 * @return array|null
 */
function getUserById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get an election by ID
 * 
 * @param int $id
 * @return array|null
 */
function getElectionById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM elections WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get candidates for an election
 * 
 * @param int $electionId
 * @return array
 */
function getCandidatesByElection($electionId) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM candidates WHERE election_id = ? ORDER BY name ASC');
    $stmt->execute([$electionId]);
    return $stmt->fetchAll();
}

/**
 * Get a candidate by ID
 * 
 * @param int $id
 * @return array|null
 */
function getCandidateById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM candidates WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get candidate photo URL or a default placeholder
 * 
 * @param string|null $photo
 * @return string
 */
function candidatePhoto($photo) {
    if ($photo && file_exists(__DIR__ . '/../uploads/candidates/' . $photo)) {
        return BASE_URL . 'uploads/candidates/' . $photo;
    }
    return BASE_URL . 'assets/images/default-candidate.svg';
}

/**
 * Get the number of votes for a specific candidate
 * 
 * @param int $candidateId
 * @return int
 */
function getCandidateVotes($candidateId) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM votes WHERE candidate_id = ?');
    $stmt->execute([$candidateId]);
    return (int)$stmt->fetch()['total'];
}

/**
 * Log an error safely
 * 
 * @param string $message
 */
function logError($message) {
    error_log('[OnlineVotingSystem] ' . $message);
}