<?php
/**
 * Voter Registration Page
 */
$pageTitle = 'Register';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(BASE_URL . 'admin/dashboard.php');
    } else {
        redirect(BASE_URL . 'voter/dashboard.php');
    }
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $old = ['name' => $name, 'email' => $email, 'phone' => $phone];

        // Validate name
        if (strlen($name) < 3) {
            $errors[] = 'Full name must be at least 3 characters long.';
        }

        // Validate email
        if (!isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Validate phone
        if (!isValidPhone($phone)) {
            $errors[] = 'Please enter a valid phone number (10-15 digits).';
        }

        // Validate password
        if (!isStrongPassword($password)) {
            $errors[] = 'Password must be at least 8 characters and include uppercase, lowercase, and a number.';
        }

        // Confirm password match
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        // Check email uniqueness
        if (empty($errors)) {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists.';
            }
        }

        // If no errors, create the account
        if (empty($errors)) {
            try {
                $pdo = getDB();
                $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, "voter", "active")');
                $stmt->execute([
                    $name,
                    $email,
                    $phone,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                // Auto-login the new voter
                $userId = $pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'voter';

                setFlash('success', 'Registration successful! Welcome to the Online Voting System.');
                redirect(BASE_URL . 'voter/dashboard.php');
            } catch (PDOException $e) {
                logError('Registration error: ' . $e->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$csrf = generateCSRFToken();
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card auth-card shadow-sm">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-person-plus me-2"></i>Voter Registration</h4>
            </div>
            <div class="card-body p-4">
                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo e($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endforeach; ?>

                <form method="POST" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">

                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo e($old['name']); ?>" required minlength="3" placeholder="Enter your full name">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo e($old['email']); ?>" required placeholder="Enter your email">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo e($old['phone']); ?>" required pattern="\+?[0-9]{10,15}" placeholder="10-15 digit phone number">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required minlength="8" placeholder="Min 8 chars with letters & numbers">
                            <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text">At least 8 characters with uppercase, lowercase, and a number.</div>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" placeholder="Re-enter your password">
                            <button class="btn btn-outline-secondary password-toggle" type="button" data-target="#confirm_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-2"></i>Register
                        </button>
                    </div>
                </form>

                <hr>
                <p class="text-center mb-0">
                    Already have an account? <a href="<?php echo BASE_URL; ?>login.php">Login here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>