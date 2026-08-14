<?php
/**
 * Admin - Manage Voters
 */
requireAdmin();
$pageTitle = 'Manage Voters';
$sidebarRole = 'admin';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Handle status toggle action
if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $voterId = (int)$_GET['id'];

    if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
        setFlash('error', 'Invalid security token.');
    } else {
        try {
            if ($action === 'activate') {
                $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'voter'");
                $stmt->execute([$voterId]);
                setFlash('success', 'Voter activated successfully.');
            } elseif ($action === 'deactivate') {
                $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ? AND role = 'voter'");
                $stmt->execute([$voterId]);
                setFlash('success', 'Voter deactivated successfully.');
            } elseif ($action === 'delete') {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'voter'");
                $stmt->execute([$voterId]);
                setFlash('success', 'Voter deleted successfully.');
            }
        } catch (PDOException $e) {
            logError('Voter management error: ' . $e->getMessage());
            setFlash('error', 'Something went wrong. Please try again.');
        }
    }
    redirect(BASE_URL . 'admin/voters.php');
}

// Search
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? 'all';

// Pagination
$limit = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Build query with filters
$where = ["role = 'voter'"];
$params = [];
if ($search !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($status !== 'all') {
    $where[] = 'status = ?';
    $params[] = $status;
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

// Count total for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM users $whereClause");
$countStmt->execute($params);
$totalVoters = $countStmt->fetch()['cnt'];
$totalPages = max(1, ceil($totalVoters / $limit));

// Get voters with pagination
$stmt = $pdo->prepare("SELECT * FROM users $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$voters = $stmt->fetchAll();

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-people me-2"></i>Manage Voters</h2>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="GET" class="d-flex flex-wrap gap-2">
        <div class="input-group" style="max-width: 300px;">
            <input type="text" class="form-control" name="search" value="<?php echo e($search); ?>" placeholder="Search name, email, phone...">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-search"></i>
            </button>
        </div>
        <select name="status" class="form-select" style="max-width: 150px;" onchange="this.form.submit()">
            <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </form>
    <a href="<?php echo BASE_URL; ?>admin/add-voter.php" class="btn btn-success">
        <i class="bi bi-person-plus me-2"></i>Add New Voter
    </a>
</div>

<?php if (empty($voters)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No voters found.
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($voters as $index => $voter): ?>
                            <tr>
                                <td><?php echo $offset + $index + 1; ?></td>
                                <td><strong><?php echo e($voter['name']); ?></strong></td>
                                <td><?php echo e($voter['email']); ?></td>
                                <td><?php echo e($voter['phone']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $voter['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo e(ucfirst($voter['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($voter['created_at']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo BASE_URL; ?>admin/edit-voter.php?id=<?php echo $voter['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if ($voter['status'] === 'active'): ?>
                                            <a href="<?php echo BASE_URL; ?>admin/voters.php?action=deactivate&id=<?php echo $voter['id']; ?>&csrf_token=<?php echo $csrf; ?>"
                                               class="btn btn-outline-warning" title="Deactivate"
                                               data-confirm="Deactivate this voter?">
                                                <i class="bi bi-slash-circle"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?php echo BASE_URL; ?>admin/voters.php?action=activate&id=<?php echo $voter['id']; ?>&csrf_token=<?php echo $csrf; ?>"
                                               class="btn btn-outline-success" title="Activate"
                                               data-confirm="Activate this voter?">
                                                <i class="bi bi-check-circle"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo BASE_URL; ?>admin/voters.php?action=delete&id=<?php echo $voter['id']; ?>&csrf_token=<?php echo $csrf; ?>"
                                           class="btn btn-outline-danger" title="Delete"
                                           data-confirm="Permanently delete this voter? This will also remove their votes.">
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

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>