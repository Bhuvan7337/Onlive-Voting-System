<?php
/**
 * Admin - Manage Elections
 */
requireAdmin();
$pageTitle = 'Manage Elections';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Handle actions
if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $electionId = (int)$_GET['id'];

    if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid security token.');
    } else {
        try {
            switch ($action) {
                case 'delete':
                    $stmt = $pdo->prepare('DELETE FROM elections WHERE id = ?');
                    $stmt->execute([$electionId]);
                    setFlash('success', 'Election deleted successfully.');
                    break;
                case 'publish':
                    $stmt = $pdo->prepare('UPDATE elections SET results_published = 1, status = "completed" WHERE id = ?');
                    $stmt->execute([$electionId]);
                    setFlash('success', 'Results published successfully.');
                    break;
                case 'hide':
                    $stmt = $pdo->prepare('UPDATE elections SET results_published = 0 WHERE id = ?');
                    $stmt->execute([$electionId]);
                    setFlash('success', 'Results hidden successfully.');
                    break;
                case 'start':
                    $stmt = $pdo->prepare('UPDATE elections SET status = "active" WHERE id = ?');
                    $stmt->execute([$electionId]);
                    setFlash('success', 'Election started successfully.');
                    break;
                case 'end':
                    $stmt = $pdo->prepare('UPDATE elections SET status = "completed" WHERE id = ?');
                    $stmt->execute([$electionId]);
                    setFlash('success', 'Election ended successfully.');
                    break;
            }
        } catch (PDOException $e) {
            logError('Election action error: ' . $e->getMessage());
            setFlash('error', 'Something went wrong. Please try again.');
        }
    }
    redirect(BASE_URL . 'admin/elections.php');
}

// Get all elections with stats
$stmt = $pdo->query("
    SELECT e.*, 
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT v.id) as vote_count
    FROM elections e
    LEFT JOIN candidates c ON c.election_id = e.id
    LEFT JOIN votes v ON v.election_id = e.id
    GROUP BY e.id
    ORDER BY e.created_at DESC
");
$elections = $stmt->fetchAll();

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-calendar-event me-2"></i>Manage Elections</h2>

<div class="d-flex justify-content-end mb-4">
    <a href="<?php echo BASE_URL; ?>admin/add-election.php" class="btn btn-success">
        <i class="bi bi-plus-circle me-2"></i>Add New Election
    </a>
</div>

<?php if (empty($elections)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No elections found. Click "Add New Election" to create one.
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Election</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Candidates</th>
                            <th>Votes</th>
                            <th>Results</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($elections as $index => $election): 
                            $status = getElectionStatus($election['start_date'], $election['end_date']);
                            $resultsPublished = (bool)$election['results_published'];
                        ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td>
                                <strong><?php echo e($election['title']); ?></strong><br>
                                <small class="text-muted"><?php echo e(substr($election['description'] ?? '', 0, 50)); ?></small>
                            </td>
                            <td><?php echo formatDate($election['start_date']); ?></td>
                            <td><?php echo formatDate($election['end_date']); ?></td>
                            <td><?php echo statusBadge($status); ?></td>
                            <td><span class="badge bg-info text-dark"><?php echo $election['candidate_count']; ?></span></td>
                            <td><span class="badge bg-secondary"><?php echo $election['vote_count']; ?></span></td>
                            <td>
                                <?php if ($resultsPublished): ?>
                                    <span class="badge bg-success"><i class="bi bi-eye me-1"></i>Published</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-eye-slash me-1"></i>Hidden</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>admin/edit-election.php?id=<?php echo $election['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/candidates.php?election_id=<?php echo $election['id']; ?>" class="btn btn-outline-info" title="Candidates">
                                        <i class="bi bi-person-badge"></i>
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/results.php?id=<?php echo $election['id']; ?>" class="btn btn-outline-warning" title="Results">
                                        <i class="bi bi-bar-chart"></i>
                                    </a>
                                    
                                    <?php if ($status === 'upcoming'): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/elections.php?action=start&id=<?php echo $election['id']; ?>&csrf_token=<?php echo $csrf; ?>" 
                                           class="btn btn-outline-success" title="Start Election"
                                           data-confirm="Start this election now?">
                                            <i class="bi bi-play"></i>
                                        </a>
                                    <?php elseif ($status === 'active'): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/elections.php?action=end&id=<?php echo $election['id']; ?>&csrf_token=<?php echo $csrf; ?>" 
                                           class="btn btn-outline-secondary" title="End Election"
                                           data-confirm="End this election? You can still publish results.">
                                            <i class="bi bi-stop"></i>
                                        </a>
                                    <?php endif; ?>

                                    <?php if (!$resultsPublished && $status === 'completed'): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/elections.php?action=publish&id=<?php echo $election['id']; ?>&csrf_token=<?php echo $csrf; ?>" 
                                           class="btn btn-outline-success" title="Publish Results"
                                           data-confirm="Publish results for this election?">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php elseif ($resultsPublished): ?>
                                        <a href="<?php echo BASE_URL; ?>admin/elections.php?action=hide&id=<?php echo $election['id']; ?>&csrf_token=<?php echo $csrf; ?>" 
                                           class="btn btn-outline-warning" title="Hide Results"
                                           data-confirm="Hide results for this election?">
                                            <i class="bi bi-eye-slash"></i>
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?php echo BASE_URL; ?>admin/elections.php?action=delete&id=<?php echo $election['id']; ?>&csrf_token=<?php echo $csrf; ?>" 
                                       class="btn btn-outline-danger" title="Delete"
                                       data-confirm="Permanently delete this election and all its data?">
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