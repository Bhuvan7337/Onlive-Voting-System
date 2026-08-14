<?php
/**
 * Vote Confirmation Page - Shows selected candidate and asks for confirmation
 */
requireVoter();
$pageTitle = 'Confirm Your Vote';
$sidebarRole = 'voter';
require_once __DIR__ . '/../includes/dashboard-header.php';

$voterId = $_SESSION['user_id'];
$pdo = getDB();

// This page accepts both GET (from vote.php form) and POST
// The vote.php form posts here with the selected candidate
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $electionId = isset($_GET['election_id']) ? (int)$_GET['election_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
    $candidateId = isset($_GET['candidate_id']) ? (int)$_GET['candidate_id'] : 0;
} else {
    $electionId = isset($_POST['election_id']) ? (int)$_POST['election_id'] : 0;
    $candidateId = isset($_POST['candidate_id']) ? (int)$_POST['candidate_id'] : 0;
}

// Validate IDs
if ($electionId <= 0 || $candidateId <= 0) {
    setFlash('error', 'Invalid vote request. Please select a candidate first.');
    redirect(BASE_URL . 'voter/elections.php');
}

// Verify CSRF token
if (!verifyCSRFToken($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '')) {
    setFlash('error', 'Invalid security token. Please try again.');
    redirect(BASE_URL . 'voter/vote.php?id=' . $electionId);
}

// Get election
$election = getElectionById($electionId);
if (!$election) {
    setFlash('error', 'Election not found.');
    redirect(BASE_URL . 'voter/elections.php');
}

// Check election status
$status = getElectionStatus($election['start_date'], $election['end_date']);
if ($status !== 'active') {
    setFlash($status === 'upcoming' ? 'warning' : 'error', 
        $status === 'upcoming' ? 'Voting has not started yet.' : 'This election has ended.');
    redirect(BASE_URL . 'voter/elections.php');
}

// Check if voter already voted
if (hasVoted($electionId, $voterId)) {
    setFlash('warning', 'You have already voted in this election.');
    redirect(BASE_URL . 'voter/election-details.php?id=' . $electionId);
}

// Get candidate and verify it belongs to this election
$stmt = $pdo->prepare('SELECT * FROM candidates WHERE id = ? AND election_id = ?');
$stmt->execute([$candidateId, $electionId]);
$candidate = $stmt->fetch();

if (!$candidate) {
    setFlash('error', 'Candidate not found for this election.');
    redirect(BASE_URL . 'voter/vote.php?id=' . $electionId);
}

// If the voter confirms (POST with confirm=true), process the vote
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
    try {
        // Insert the vote - the UNIQUE constraint (election_id, voter_id) prevents duplicates
        $pdo->beginTransaction();

        // Double-check no existing vote (defense in depth)
        $checkStmt = $pdo->prepare('SELECT id FROM votes WHERE election_id = ? AND voter_id = ?');
        $checkStmt->execute([$electionId, $voterId]);
        if ($checkStmt->fetch()) {
            $pdo->rollBack();
            setFlash('warning', 'You have already voted in this election. Duplicate votes are not allowed.');
            redirect(BASE_URL . 'voter/election-details.php?id=' . $electionId);
        }

        $insertStmt = $pdo->prepare('INSERT INTO votes (election_id, voter_id, candidate_id) VALUES (?, ?, ?)');
        $insertStmt->execute([$electionId, $voterId, $candidateId]);
        $pdo->commit();

        setFlash('success', 'Your vote has been successfully recorded.');
        redirect(BASE_URL . 'voter/vote-success.php?election_id=' . $electionId);
    } catch (PDOException $e) {
        $pdo->rollBack();
        // Check if it's a duplicate unique constraint violation
        if ($e->getCode() == 23000) {
            logError('Duplicate vote attempt prevented: election ' . $electionId . ', voter ' . $voterId);
            setFlash('warning', 'You have already voted in this election. Duplicate votes are not allowed.');
        } else {
            logError('Vote submission error: ' . $e->getMessage());
            setFlash('error', 'Something went wrong while recording your vote. Please try again.');
        }
        redirect(BASE_URL . 'voter/elections.php');
    }
}

$csrf = generateCSRFToken();
?>

<h2 class="mb-4"><i class="bi bi-check2-circle me-2"></i>Confirm Your Vote</h2>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Please confirm:</strong> Once your vote is cast, it cannot be changed or undone.
                </div>

                <!-- Election summary -->
                <div class="text-center mb-4">
                    <h5 class="mb-1">Election: <?php echo e($election['title']); ?></h5>
                    <p class="text-muted mb-0">
                        <i class="bi bi-calendar me-1"></i>
                        <?php echo formatDate($election['start_date']); ?> - <?php echo formatDate($election['end_date']); ?>
                    </p>
                </div>

                <!-- Selected candidate -->
                <div class="vote-confirm mb-4">
                    <div class="mb-3">
                        <img src="<?php echo candidatePhoto($candidate['photo']); ?>" 
                             alt="<?php echo e($candidate['name']); ?>" 
                             class="candidate-photo">
                    </div>
                    <h4 class="mb-1"><?php echo e($candidate['name']); ?></h4>
                    <p class="text-muted mb-0">
                        <span class="badge bg-secondary"><?php echo e($candidate['party']); ?></span>
                        <?php if ($candidate['symbol']): ?>
                            <span class="badge bg-light text-dark"><i class="bi bi-bullseye me-1"></i><?php echo e($candidate['symbol']); ?></span>
                        <?php endif; ?>
                    </p>
                </div>

                <p class="text-center fs-5 mb-4">
                    Are you sure you want to vote for <strong><?php echo e($candidate['name']); ?></strong>?
                </p>

                <div class="text-center d-flex justify-content-center gap-3">
                    <a href="<?php echo BASE_URL; ?>voter/vote.php?id=<?php echo $electionId; ?>" class="btn btn-outline-secondary btn-lg">
                        <i class="bi bi-arrow-left me-2"></i>Go Back
                    </a>
                    <form method="POST" action="<?php echo BASE_URL; ?>voter/vote-confirmation.php" 
                          onsubmit="return confirm('Final confirmation: Are you absolutely sure you want to vote for <?php echo addslashes($candidate['name']); ?>?');">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                        <input type="hidden" name="election_id" value="<?php echo $electionId; ?>">
                        <input type="hidden" name="candidate_id" value="<?php echo $candidateId; ?>">
                        <input type="hidden" name="confirm" value="yes">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check2-square me-2"></i>Confirm & Cast Vote
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard-footer.php'; ?>