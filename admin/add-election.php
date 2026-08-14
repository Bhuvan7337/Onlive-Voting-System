<?php
/**
 * Admin - Add New Election
 */
requireAdmin();
$pageTitle = 'Add Election';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();
$errors = [];
$old = ['title' => '', 'description' => '', 'start_date' => '', 'end_date' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date = trim($_POST['end_date'] ?? '');

        $old = ['title' => $title, 'description' => $description, 'start_date' => $start_date, 'end_date' => $end_date];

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
                // Determine status based on dates
                $status = getElectionStatus($start_date, $end_date);
                $stmt = $pdo->prepare('INSERT INTO elections (title, description, start_date, end_date, status, results_published) VALUES (?, ?, ?, ?, ?, 0)');
                $stmt->execute([$title, $description, $start_date, $end_date, $status]);
                $electionId = $pdo->lastInsertId();
                setFlash('success', 'Election created successfully.');
                redirect(BASE_URL . 'admin/edit-election.php?id=' . $electionId);
            } catch (PDOException $e) {
                logError('Add election error: ' . $e->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-plus-circle me-2"></i>Add New Election</h2>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-calendar-plus me-2"></i>Election Details
            </div>
            <div class="card-body p-4">
                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo e($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endforeach; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Election Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo e($old['title']); ?>" required minlength="3">
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo e($old['description']); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label">Start Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="start_date" name="start_date" value="<?php echo e($old['start_date']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label">End Date & Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="end_date" name="end_date" value="<?php echo e($old['end_date']); ?>" required>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Create Election
                        </button>
                        <a href="<?php echo BASE_URL; ?>admin/elections.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>