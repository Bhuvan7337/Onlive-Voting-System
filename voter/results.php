<?php
/**
 * Voter Results Page - Show published results
 */
requireVoter();
$pageTitle = 'Election Results';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$pdo = getDB();

// Optional election filter
$electionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get all elections
$stmt = $pdo->query('SELECT * FROM elections ORDER BY start_date DESC');
$elections = $stmt->fetchAll();

// If no specific election selected, use the first one
if ($electionId <= 0 && !empty($elections)) {
    $electionId = $elections[0]['id'];
}

// Get selected election
$election = null;
if ($electionId > 0) {
    foreach ($elections as $e) {
        if ($e['id'] == $electionId) {
            $election = $e;
            break;
        }
    }
}
?>

<h2 class="mb-4"><i class="bi bi-bar-chart me-2"></i>Election Results</h2>

<!-- Election selector -->
<?php if (count($elections) > 1): ?>
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row align-items-center g-3">
            <div class="col-md-8">
                <select class="form-select" name="id" onchange="this.form.submit()">
                    <?php foreach ($elections as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $e['id'] == $electionId ? 'selected' : ''; ?>>
                            <?php echo e($e['title']); ?> (<?php echo e(ucfirst($e['status'])); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-filter me-2"></i>View Results
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (!$election): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>No elections available to view results.
    </div>
<?php else: ?>
    <?php if (!$election['results_published']): ?>
        <div class="alert alert-warning">
            <i class="bi bi-lock me-2"></i>
            Results for this election have not been published yet. Please check back later.
        </div>
    <?php else: ?>
        <?php
        // Calculate results
        $candidates = getCandidatesByElection($election['id']);
        $totalVotes = getTotalVotes($election['id']);
        $winner = getElectionWinner($election['id']);

        // Calculate each candidate's results
        $results = [];
        foreach ($candidates as $candidate) {
            $votes = getCandidateVotes($candidate['id']);
            $percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0;
            $results[] = [
                'candidate' => $candidate,
                'votes' => $votes,
                'percentage' => $percentage,
            ];
        }

        // Sort by votes descending
        usort($results, function($a, $b) {
            return $b['votes'] - $a['votes'];
        });
        ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title"><?php echo e($election['title']); ?></h5>
                <p class="text-muted"><?php echo e($election['description'] ?? ''); ?></p>
                <div class="row">
                    <div class="col-md-4">
                        <strong>Total Votes:</strong> <span class="badge bg-info text-dark"><?php echo $totalVotes; ?></span>
                    </div>
                    <div class="col-md-4">
                        <strong>Status:</strong> <?php echo statusBadge($election['status']); ?>
                    </div>
                    <div class="col-md-4">
                        <strong>Winner:</strong>
                        <?php if ($totalVotes > 0 && $winner): ?>
                            <span class="badge bg-success">
                                <i class="bi bi-trophy me-1"></i><?php echo e($winner['name']); ?>
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary">No winner yet</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Results table -->
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-trophy me-2"></i>Results Ranking
            </div>
            <div class="card-body">
                <?php if (empty($results)): ?>
                    <p class="text-muted mb-0">No candidates in this election.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Candidate</th>
                                    <th>Party</th>
                                    <th>Votes</th>
                                    <th class="w-50">Percentage</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $index => $result): 
                                    $isWinner = $totalVotes > 0 && $winner && $result['candidate']['id'] == $winner['id'];
                                ?>
                                <tr class="<?php echo $isWinner ? 'table-success' : ''; ?>">
                                    <td>
                                        <?php echo $index + 1; ?>
                                        <?php if ($isWinner): ?>
                                            <i class="bi bi-trophy-fill text-warning ms-1"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo candidatePhoto($result['candidate']['photo']); ?>" 
                                                 alt="<?php echo e($result['candidate']['name']); ?>" 
                                                 class="candidate-photo me-3" style="width: 40px; height: 40px;">
                                            <div>
                                                <strong><?php echo e($result['candidate']['name']); ?></strong>
                                                <?php if ($result['candidate']['symbol']): ?>
                                                    <small class="text-muted d-block"><i class="bi bi-bullseye me-1"></i><?php echo e($result['candidate']['symbol']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo e($result['candidate']['party']); ?></td>
                                    <td><strong><?php echo $result['votes']; ?></strong></td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar <?php echo $isWinner ? 'bg-success' : ''; ?>" 
                                                 role="progressbar" 
                                                 style="width: <?php echo $result['percentage']; ?>%">
                                                <?php echo $result['percentage']; ?>%
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($isWinner): ?>
                                            <span class="badge bg-success"><i class="bi bi-trophy me-1"></i>Winner</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark"><?php echo $index + 1 == 2 ? 'Runner Up' : ''; ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>