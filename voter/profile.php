<?php
/**
 * Voter Profile Page
 */
requireVoter();
$pageTitle = 'My Profile';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];
$pdo = getDB();

// Get voter info
$voter = getUserById($voterId);

// Handle profile update
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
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
                    $stmt->execute([$name, $phone, $voterId]);
                    $_SESSION['user_name'] = $name;
                    $voter['name'] = $name;
                    $voter['phone'] = $phone;
                    $success = 'Profile updated successfully.';
                } catch (PDOException $e) {
                    logError('Profile update error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        } elseif ($action === 'change_password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            // Verify current password
            if (!password_verify($current, $voter['password'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (!isStrongPassword($new)) {
                $errors[] = 'New password must be at least 8 characters with uppercase, lowercase, and numbers.';
            } elseif ($new !== $confirm) {
                $errors[] = 'New passwords do not match.';
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                    $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $voterId]);
                    $success = 'Password changed successfully.';
                } catch (PDOException $e) {
                    logError('Password change error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-person me-2"></i>My Profile</h2>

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
    <!-- Profile Info Card -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-person-badge me-2"></i>Personal Information
            </div>
            <div class="card-body p-4">
                <div class="mb-4">
                    <div class="text-center mb-3">
                        <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;">
                            <?php echo e(strtoupper(substr($voter['name'], 0, 1))); ?>
                        </div>
                    </div>
                    <h5 class="text-center mb-0"><?php echo e($voter['name']); ?></h5>
                    <p class="text-center text-muted mb-0">
                        <span class="badge bg-info text-dark"><i class="bi bi-person me-1"></i>Voter</span>
                    </p>
                </div>

                <ul class="list-group list-group-flush mb-4">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted"><i class="bi bi-envelope me-2"></i>Email</span>
                        <strong><?php echo e($voter['email']); ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted"><i class="bi bi-telephone me-2"></i>Phone</span>
                        <strong><?php echo e($voter['phone']); ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted"><i class="bi bi-calendar me-2"></i>Registered On</span>
                        <strong><?php echo formatDate($voter['created_at']); ?></strong>
                    </li>
                </ul>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo e($voter['name']); ?>" required minlength="3">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo e($voter['phone']); ?>" required pattern="\+?[0-9]{10,15}">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Update Profile
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Password Card -->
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
                        <div class="form-text">At least 8 characters with uppercase, lowercase, and numbers.</div>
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
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>