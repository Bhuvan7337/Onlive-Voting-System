<?php
/**
 * Admin - Add New Candidate
 */
requireAdmin();
$pageTitle = 'Add Candidate';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Get elections for dropdown
$elections = $pdo->query('SELECT id, title FROM elections ORDER BY title')->fetchAll();

// Pre-select election if passed
$preElectionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

$errors = [];
$old = ['election_id' => $preElectionId, 'name' => '', 'party' => '', 'symbol' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $electionId = (int)($_POST['election_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $party = trim($_POST['party'] ?? '');
        $symbol = trim($_POST['symbol'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $old = ['election_id' => $electionId, 'name' => $name, 'party' => $party, 'symbol' => $symbol, 'description' => $description];

        // Validate
        if ($electionId <= 0) {
            $errors[] = 'Please select an election.';
        }
        if (strlen($name) < 2) {
            $errors[] = 'Candidate name must be at least 2 characters.';
        }
        if (strlen($party) < 2) {
            $errors[] = 'Party name must be at least 2 characters.';
        }

        // Handle photo upload
        $photoFilename = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['photo'];

            // Check for upload errors
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Photo upload failed. Please try again.';
            } else {
                // Validate file type
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                if (!in_array($mimeType, $allowedTypes)) {
                    $errors[] = 'Invalid file type. Only JPG, JPEG, PNG, and WEBP are allowed.';
                } elseif ($file['size'] > 2 * 1024 * 1024) { // 2MB max
                    $errors[] = 'Photo size must be 2MB or less.';
                } else {
                    // Generate safe filename
                    $extension = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ][$mimeType];
                    $photoFilename = 'cand_' . $electionId . '_' . uniqid() . '.' . $extension;

                    // Ensure upload directory exists
                    if (!is_dir(UPLOAD_DIR)) {
                        mkdir(UPLOAD_DIR, 0777, true);
                    }

                    // Move file
                    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $photoFilename)) {
                        $errors[] = 'Failed to save the photo. Please try again.';
                        $photoFilename = null;
                    }
                }
            }
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare('INSERT INTO candidates (election_id, name, party, symbol, photo, description) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$electionId, $name, $party, $symbol ?: null, $photoFilename, $description ?: null]);
                setFlash('success', 'Candidate added successfully.');
                redirect(BASE_URL . 'admin/candidates.php?election_id=' . $electionId);
            } catch (PDOException $e) {
                // Clean up uploaded file if DB insert fails
                if ($photoFilename && file_exists(UPLOAD_DIR . $photoFilename)) {
                    unlink(UPLOAD_DIR . $photoFilename);
                }
                logError('Add candidate error: ' . $e->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        } else {
            // Clean up uploaded file if validation fails
            if ($photoFilename && file_exists(UPLOAD_DIR . $photoFilename)) {
                unlink(UPLOAD_DIR . $photoFilename);
            }
        }
    }
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-person-plus me-2"></i>Add New Candidate</h2>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-person-badge me-2"></i>Candidate Details
            </div>
            <div class="card-body p-4">
                <?php foreach ($errors as $error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo e($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endforeach; ?>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">

                    <div class="mb-3">
                        <label for="election_id" class="form-label">Election <span class="text-danger">*</span></label>
                        <select class="form-select" id="election_id" name="election_id" required>
                            <option value="">Select Election</option>
                            <?php foreach ($elections as $election): ?>
                                <option value="<?php echo $election['id']; ?>" <?php echo $old['election_id'] == $election['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($election['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Candidate Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo e($old['name']); ?>" required minlength="2">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="party" class="form-label">Party / Organization <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="party" name="party" value="<?php echo e($old['party']); ?>" required minlength="2">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="symbol" class="form-label">Symbol</label>
                            <input type="text" class="form-control" id="symbol" name="symbol" value="<?php echo e($old['symbol']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="photo" class="form-label">Photo (JPG, PNG, WEBP - max 2MB)</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo e($old['description']); ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Add Candidate
                        </button>
                        <a href="<?php echo BASE_URL; ?>admin/candidates.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>