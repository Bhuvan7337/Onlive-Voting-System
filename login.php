<?php
/**
 * Public Login Page - Routes to voter or admin login
 */
$pageTitle = 'Login';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(BASE_URL . 'admin/dashboard.php');
    } else {
        redirect(BASE_URL . 'voter/dashboard.php');
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card auth-card shadow-sm">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>Login</h4>
            </div>
            <div class="card-body p-4">
                <?php displayFlash(); ?>
                <p class="text-muted mb-4">Choose your login type to continue:</p>
                <div class="d-grid gap-3">
                    <a href="<?php echo BASE_URL; ?>voter/login.php" class="btn btn-outline-primary btn-lg">
                        <i class="bi bi-person me-2"></i>Voter Login
                    </a>
                    <a href="<?php echo BASE_URL; ?>admin/login.php" class="btn btn-outline-secondary btn-lg">
                        <i class="bi bi-shield-lock me-2"></i>Admin Login
                    </a>
                </div>
                <hr>
                <p class="text-center mb-0">
                    Don't have an account? <a href="<?php echo BASE_URL; ?>register.php">Register here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>