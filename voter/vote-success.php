<?php
/**
 * Vote Success Page - Confirmation after successful vote
 */
requireVoter();
$pageTitle = 'Vote Recorded';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];

// Get election ID
$electionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : 0;
if ($electionId <= 0) {
    setFlash('error', 'Invalid request.');
    redirect(BASE_URL . 'voter/elections.php');
}

// Get election
$election = getElectionById($electionId);
if (!$election) {
    setFlash('error', 'Election not found.');
    redirect(BASE_URL . 'voter/elections.php');
}

// Verify the voter actually voted in this election
$vote = getVoterChoice($electionId, $voterId);
if (!$vote) {
    setFlash('error', 'No vote was found for this election.');
    redirect(BASE_URL . 'voter/elections.php');
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-5 text-center">
                <!-- Success checkmark -->
                <div class="checkmark mb-4">
                    <i class="bi bi-check-circle-fill text-success"></i>
                </div>

                <h3 class="mb-3">Your vote has been successfully recorded!</h3>
                <p class="text-muted mb-4">
                    Thank you for participating in the <strong><?php echo e($election['title']); ?></strong> election.
                </p>

                <!-- Voting summary -->
                <div class="card bg-light mb-4">
                    <div class="card-body">
                        <h6 class="mb-3 text-primary"><i class="bi bi-person-check me-2"></i>Your Voting Summary</h6>
                        <div class="row text-start">
                            <div class="col-md-6 mb-2">
                                <small class="text-muted d-block">Election</small>
                                <strong><?php echo e($election['title']); ?></strong>
                            </div>
                            <div class="col-md-6 mb-2">
                                <small class="text-muted d-block">Vote Cast</small>
                                <strong><?php echo formatDate($vote['voted_at']); ?></strong>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted d-block">Voted For</small>
                                <strong><?php echo e($vote['name']); ?></strong>
                                <span class="badge bg-secondary ms-1"><?php echo e($vote['party']); ?></span>
                            </div>
                            <div class="col-md-6">
                                <small class="text-muted d-block">Vote ID</small>
                                <strong>#<?php echo $electionId; ?>-<?php echo $voterId; ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-success text-center">
                    <i class="bi bi-shield-lock me-2"></i>
                    Your vote has been securely recorded. You cannot vote again in this election.
                </div>

                <div class="d-flex justify-content-center gap-3 mt-4">
                    <a href="<?php echo BASE_URL; ?>voter/election-details.php?id=<?php echo $electionId; ?>" class="btn btn-primary">
                        <i class="bi bi-eye me-2"></i>View Election Details
                    </a>
                    <a href="<?php echo BASE_URL; ?>voter/dashboard.php" class="btn btn-outline-primary">
                        <i class="bi bi-speedometer2 me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>