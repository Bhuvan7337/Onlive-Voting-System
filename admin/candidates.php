<?php
/**
 * Admin - Manage Candidates
 */
requireAdmin();
$pageTitle = 'Manage Candidates';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Get election filter (optional)
$electionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;

// Get all elections for filter dropdown
$elections = $pdo->query('SELECT id, title FROM elections ORDER BY title')->fetchAll();

// Build query
$query = "SELECT c.*, e.title as election_title,
                 (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) as vote_count
          FROM candidates c
          JOIN elections e ON e.id = c.election_id";
$params = [];
if ($electionId > 0) {
    $query .= " WHERE c.election_id = ?";
    $params[] = $electionId;
}
$query .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$candidates = $stmt->fetchAll();

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid security token.');
    } else {
        $candidateId = (int)$_GET['id'];
        try {
            // Get photo filename before delete to remove file
            $cand = getCandidateById($candidateId);
            if ($cand && $cand['photo'] && file_exists(UPLOAD_DIR . $cand['photo'])) {
                unlink(UPLOAD_DIR . $cand['photo']);
            }
            $stmt = $pdo->prepare('DELETE FROM candidates WHERE id = ?');
            $stmt->execute([$candidateId]);
            setFlash('success', 'Candidate deleted successfully.');
        } catch (PDOException $e) {
            logError('Delete candidate error: ' . $e->getMessage());
            setFlash('error', 'Something went wrong. Please try again.');
        }
    }
    redirect(BASE_URL . 'admin/candidates.php' . ($electionId > 0 ? '?election_id=' . $electionId : ''));
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-person-badge me-2"></i>Manage Candidates</h2>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex gap-2 align-items-center">
        <select name="election_id" class="form-select" style="max-width: 300px;" onchange="this.form.submit()">
            <option value="0">All Elections</option>
            <?php foreach ($elections as $election): ?>
                <option value="<?php echo $election['id']; ?>" <?php echo $electionId == $election['id'] ? 'selected' : ''; ?>>
                    <?php echo e($election['title']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($electionId > 0): ?>
            <a href="<?php echo BASE_URL; ?>admin/candidates.php" class="btn btn-outline-secondary btn-sm">Clear Filter</a>
        <?php endif; ?>
    </form>
    <a href="<?php echo BASE_URL; ?>admin/add-candidate.php<?php echo $electionId > 0 ? '?election_id=' . $electionId : ''; ?>" class="btn btn-success">
        <i class="bi bi-person-plus me-2"></i>Add Candidate
    </a>
</div>

<?php if (empty($candidates)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No candidates found.
        <?php if (empty($elections)): ?>
            Please <a href="<?php echo BASE_URL; ?>admin/add-election.php">create an election</a> first.
        <?php else: ?>
            Click "Add Candidate" to add one.
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Party</th>
                            <th>Symbol</th>
                            <th>Election</th>
                            <th>Votes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($candidates as $index => $candidate): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <img src="<?php echo candidatePhoto($candidate['photo']); ?>" 
                                         alt="<?php echo e($candidate['name']); ?>" 
                                         style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%;">
                                </td>
                                <td>
                                    <strong><?php echo e($candidate['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo e(substr($candidate['description'] ?? '', 0, 50)); ?></small>
                                </td>
                                <td><?php echo e($candidate['party']); ?></td>
                                <td>
                                    <?php if ($candidate['symbol']): ?>
                                        <span class="badge bg-light text-dark"><i class="bi bi-bullseye me-1"></i><?php echo e($candidate['symbol']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info text-dark"><?php echo e($candidate['election_title']); ?></span>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo $candidate['vote_count']; ?></span></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>admin/edit-candidate.php?id=<?php echo $candidate['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>admin/candidates.php?action=delete&id=<?php echo $candidate['id']; ?>&csrf_token=<?php echo $csrf; ?>" 
                                           class="btn btn-outline-danger" title="Delete"
                                           data-confirm="Delete this candidate? Their votes will also be removed.">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>