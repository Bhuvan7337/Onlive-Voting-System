<?php
/**
 * Admin - Settings Page
 * Allows admin to change their password
 */
requireAdmin();
$pageTitle = 'Settings';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();
$adminId = $_SESSION['user_id'];
$admin = getUserById($adminId);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'change_password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (!password_verify($current, $admin['password'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (!isStrongPassword($new)) {
                $errors[] = 'New password must be at least 8 characters with uppercase, lowercase, and numbers.';
            } elseif ($new !== $confirm) {
                $errors[] = 'New passwords do not match.';
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                    $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $adminId]);
                    $success = 'Password changed successfully.';
                } catch (PDOException $e) {
                    logError('Admin password change error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        } elseif ($action === 'update_profile') {
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            if (strlen($name) < 3) {
                $errors[] = 'Name must be at least 3 characters.';
            }
            if (!isValidPhone($phone)) {
                $errors[] = 'Please enter a valid phone number.';
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
                    $stmt->execute([$name, $phone, $adminId]);
                    $_SESSION['user_name'] = $name;
                    $admin['name'] = $name;
                    $admin['phone'] = $phone;
                    $success = 'Profile updated successfully.';
                } catch (PDOException $e) {
                    logError('Admin profile update error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-gear me-2"></i>Settings</h2>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?php echo e($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endforeach; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i><?php echo e($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Profile Info -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-person-badge me-2"></i>Admin Profile
            </div>
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 80px; height: 80px; font-size: 2rem;">
                        <?php echo e(strtoupper(substr($admin['name'], 0, 1))); ?>
                    </div>
                    <h5 class="mb-0"><?php echo e($admin['name']); ?></h5>
                    <span class="badge bg-danger"><i class="bi bi-shield-lock me-1"></i>Administrator</span>
                </div>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo e($admin['name']); ?>" required minlength="3">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" value="<?php echo e($admin['email']); ?>" disabled>
                        <div class="form-text">Email cannot be changed.</div>
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo e($admin['phone']); ?>" required pattern="\+?[0-9]{10,15}">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-key me-2"></i>Change Password
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                            <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#current_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
                            <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#new_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text">Min 8 characters with uppercase, lowercase, and numbers.</div>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                            <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#confirm_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-2"></i>Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Security Info -->
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-shield-check me-2"></i>Security Information
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <h6><i class="bi bi-check-circle-fill text-success me-2"></i>Security Features</h6>
                        <ul class="text-muted small">
                            <li>Passwords hashed with bcrypt</li>
                            <li>SQL injection protection (PDO)</li>
                            <li>CSRF token verification</li>
                            <li>XSS output escaping</li>
                            <li>Session security hardening</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6><i class="bi bi-info-circle-fill text-primary me-2"></i>System Info</h6>
                        <ul class="text-muted small">
                            <li>PHP Version: <?php echo PHP_VERSION; ?></li>
                            <li>Database: MySQL</li>
                            <li>Total Admins: <?php echo $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'admin'")->fetch()['cnt']; ?></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Default Credentials</h6>
                        <p class="text-muted small mb-0">
                            Default admin credentials are set during installation.
                            <strong>Change the default password immediately after first login.</strong>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>