<?php
/**
 * Admin - Edit Voter
 */
requireAdmin();
$pageTitle = 'Edit Voter';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Get voter ID
$voterId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($voterId <= 0) {
    setFlash('error', 'Invalid voter.');
    redirect(BASE_URL . 'admin/voters.php');
}

// Get voter
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'voter'");
$stmt->execute([$voterId]);
$voter = $stmt->fetch();
if (!$voter) {
    setFlash('error', 'Voter not found.');
    redirect(BASE_URL . 'admin/voters.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $status = $_POST['status'] ?? 'active';

            if (strlen($name) < 3) {
                $errors[] = 'Name must be at least 3 characters.';
            }
            if (!isValidEmail($email)) {
                $errors[] = 'Please enter a valid email.';
            }
            if (!isValidPhone($phone)) {
                $errors[] = 'Please enter a valid phone number.';
            }
            if (!in_array($status, ['active', 'inactive'])) {
                $errors[] = 'Invalid status.';
            }

            // Check email uniqueness (exclude current user)
            if (empty($errors)) {
                $check = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
                $check->execute([$email, $voterId]);
                if ($check->fetch()) {
                    $errors[] = 'Another account with this email already exists.';
                }
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, status = ? WHERE id = ?');
                    $stmt->execute([$name, $email, $phone, $status, $voterId]);
                    $voter['name'] = $name;
                    $voter['email'] = $email;
                    $voter['phone'] = $phone;
                    $voter['status'] = $status;
                    $success = 'Voter updated successfully.';
                } catch (PDOException $e) {
                    logError('Edit voter error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        } elseif ($action === 'reset_password') {
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (!isStrongPassword($new_password)) {
                $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, and numbers.';
            }
            if ($new_password !== $confirm_password) {
                $errors[] = 'Passwords do not match.';
            }

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                    $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $voterId]);
                    $success = 'Password reset successfully.';
                } catch (PDOException $e) {
                    logError('Password reset error: ' . $e->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
}

// Get vote count for this voter
$voteStmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM votes WHERE voter_id = ?');
$voteStmt->execute([$voterId]);
$voteCount = $voteStmt->fetch()['cnt'];

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-pencil me-2"></i>Edit Voter</h2>

<div class="row justify-content-center">
    <div class="col-lg-8">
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

        <!-- Voter info summary -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-person me-2"></i>Voter Information
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="text-center mb-3">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px; font-size: 1.5rem;">
                                <?php echo e(strtoupper(substr($voter['name'], 0, 1))); ?>
                            </div>
                            <h6 class="mb-0"><?php echo e($voter['name']); ?></h6>
                            <span class="badge bg-<?php echo $voter['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo e(ucfirst($voter['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-sm-6 mb-2">
                                <small class="text-muted d-block">Email</small>
                                <strong><?php echo e($voter['email']); ?></strong>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <small class="text-muted d-block">Phone</small>
                                <strong><?php echo e($voter['phone']); ?></strong>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <small class="text-muted d-block">Votes Cast</small>
                                <strong><?php echo $voteCount; ?></strong>
                            </div>
                            <div class="col-sm-6 mb-2">
                                <small class="text-muted d-block">Registered</small>
                                <strong><?php echo formatDate($voter['created_at']); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit form -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-pencil-square me-2"></i>Edit Details
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                    <input type="hidden" name="action" value="update">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo e($voter['name']); ?>" required minlength="3">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo e($voter['email']); ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo e($voter['phone']); ?>" required pattern="\+?[0-9]{10,15}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?php echo $voter['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $voter['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                        <a href="<?php echo BASE_URL; ?>admin/voters.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Back to Voters
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reset password -->
        <div class="card shadow-sm">
            <div class="card-header bg-warning">
                <i class="bi bi-key me-2"></i>Reset Password
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                    <input type="hidden" name="action" value="reset_password">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="new_password" name="new_password" required minlength="8">
                                <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#new_password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                                <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#confirm_password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-key me-2"></i>Reset Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>