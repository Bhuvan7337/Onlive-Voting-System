<?php
/**
 * Admin - Edit Election
 */
requireAdmin();
$pageTitle = 'Edit Election';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Get election ID
$electionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($electionId <= 0) {
    setFlash('error', 'Invalid election.');
    redirect(BASE_URL . 'admin/elections.php');
}

// Get election
$election = getElectionById($electionId);
if (!$election) {
    setFlash('error', 'Election not found.');
    redirect(BASE_URL . 'admin/elections.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date = trim($_POST['end_date'] ?? '');

        if (strlen($title) < 3) {
            $errors[] = 'Election title must be at least 3 characters.';
        }
        if (empty($start_date) || !strtotime($start_date)) {
            $errors[] = 'Please enter a valid start date.';
        }
        if (empty($end_date) || !strtotime($end_date)) {
            $errors[] = 'Please enter a valid end date.';
        }
        if (!empty($start_date) && !empty($end_date) && strtotime($end_date) <= strtotime($start_date)) {
            $errors[] = 'End date must be after the start date.';
        }

        if (empty($errors)) {
            try {
                $status = getElectionStatus($start_date, $end_date);
                $stmt = $pdo->prepare('UPDATE elections SET title = ?, description = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?');
                $stmt->execute([$title, $description, $start_date, $end_date, $status, $electionId]);
                $election = getElectionById($electionId);
                $success = 'Election updated successfully.';
            } catch (PDOException $e) {
                logError('Edit election error: ' . $e->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$csrf = generateCSRFToken();

// Format dates for datetime-local input (YYYY-MM-DDTHH:MM)
$startLocal = date('Y-m-d\TH:i', strtotime($election['start_date']));
$endLocal = date('Y-m-d\TH:i', strtotime($election['end_date']));
?>

<h2 class="mb-4"><i class="bi bi-pencil me-2"></i>Edit Election</h2>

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

        <!-- Current status -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-4">
                    <div>
                        <strong>Current Status:</strong> <?php echo statusBadge($election['status']); ?>
                    </div>
                    <div>
                        <strong>Total Votes:</strong> <span class="badge bg-info text-dark"><?php echo getTotalVotes($electionId); ?></span>
                    </div>
                    <div>
                        <strong>Results:</strong>
                        <?php if ($election['results_published']): ?>
                            <span class="badge bg-success"><i class="bi bi-eye me-1"></i>Published</span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><i class="bi bi-eye-slash me-1"></i>Hidden</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-pencil-square me-2"></i>Edit Details
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Election Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo e($election['title']); ?>" required minlength="3">
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo e($election['description']); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="start_date" name="start_date" value="<?php echo $startLocal; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">End Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="end_date" name="end_date" value="<?php echo $endLocal; ?>" required>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                        <a href="<?php echo BASE_URL; ?>admin/elections.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Back to Elections
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>