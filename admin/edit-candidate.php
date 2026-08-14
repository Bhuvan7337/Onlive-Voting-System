<?php
/**
 * Admin - Edit Candidate
 */
requireAdmin();
$pageTitle = 'Edit Candidate';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Get candidate ID
$candidateId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($candidateId <= 0) {
    setFlash('error', 'Invalid candidate.');
    redirect(BASE_URL . 'admin/candidates.php');
}

// Get candidate
$candidate = getCandidateById($candidateId);
if (!$candidate) {
    setFlash('error', 'Candidate not found.');
    redirect(BASE_URL . 'admin/candidates.php');
}

// Get elections for dropdown
$elections = $pdo->query('SELECT id, title FROM elections ORDER BY title')->fetchAll();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $electionId = (int)($_POST['election_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $party = trim($_POST['party'] ?? '');
        $symbol = trim($_POST['symbol'] ?? '');
        $description = trim($_POST['description'] ?? '');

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
        $photoFilename = $candidate['photo'];
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['photo'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Photo upload failed. Please try again.';
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                if (!in_array($mimeType, $allowedTypes)) {
                    $errors[] = 'Invalid file type. Only JPG, JPEG, PNG, and WEBP are allowed.';
                } elseif ($file['size'] > 2 * 1024 * 1024) {
                    $errors[] = 'Photo size must be 2MB or less.';
                } else {
                    $extension = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ][$mimeType];
                    $newPhotoFilename = 'cand_' . $electionId . '_' . uniqid() . '.' . $extension;

                    if (!is_dir(UPLOAD_DIR)) {
                        mkdir(UPLOAD_DIR, 0777, true);
                    }

                    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newPhotoFilename)) {
                        // Delete old photo if it exists and is not the default
                        if ($candidate['photo'] && file_exists(UPLOAD_DIR . $candidate['photo'])) {
                            unlink(UPLOAD_DIR . $candidate['photo']);
                        }
                        $photoFilename = $newPhotoFilename;
                    } else {
                        $errors[] = 'Failed to save the photo. Please try again.';
                    }
                }
            }
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare('UPDATE candidates SET election_id = ?, name = ?, party = ?, symbol = ?, photo = ?, description = ? WHERE id = ?');
                $stmt->execute([$electionId, $name, $party, $symbol ?: null, $photoFilename, $description ?: null, $candidateId]);
                $candidate = getCandidateById($candidateId);
                $success = 'Candidate updated successfully.';
            } catch (PDOException $e) {
                // If new photo was uploaded but DB update failed, remove the new file
                if (isset($newPhotoFilename) && file_exists(UPLOAD_DIR . $newPhotoFilename)) {
                    unlink(UPLOAD_DIR . $newPhotoFilename);
                }
                logError('Edit candidate error: ' . $e->getMessage());
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-pencil me-2"></i>Edit Candidate</h2>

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

        <!-- Current photo preview -->
        <div class="card shadow-sm mb-4">
            <div class="card-body text-center">
                <img src="<?php echo candidatePhoto($candidate['photo']); ?>" 
                     alt="<?php echo e($candidate['name']); ?>" 
                     class="candidate-photo mb-3">
                <h5 class="mb-0"><?php echo e($candidate['name']); ?></h5>
                <span class="badge bg-secondary"><?php echo e($candidate['party']); ?></span>
                <div class="mt-2">
                    <strong>Current votes:</strong> 
                    <span class="badge bg-info text-dark"><?php echo getCandidateVotes($candidateId); ?></span>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-pencil-square me-2"></i>Edit Details
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">

                    <div class="mb-3">
                        <label for="election_id" class="form-label">Election <span class="text-danger">*</span></label>
                        <select class="form-select" id="election_id" name="election_id" required>
                            <option value="">Select Election</option>
                            <?php foreach ($elections as $election): ?>
                                <option value="<?php echo $election['id']; ?>" <?php echo $candidate['election_id'] == $election['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($election['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Candidate Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo e($candidate['name']); ?>" required minlength="2">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="party" class="form-label">Party / Organization <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="party" name="party" value="<?php echo e($candidate['party']); ?>" required minlength="2">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="symbol" class="form-label">Symbol</label>
                            <input type="text" class="form-control" id="symbol" name="symbol" value="<?php echo e($candidate['symbol']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="photo" class="form-label">New Photo (Optional)</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <div class="form-text">Leave empty to keep the current photo.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo e($candidate['description']); ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i>Save Changes
                        </button>
                        <a href="<?php echo BASE_URL; ?>admin/candidates.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Back to Candidates
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>