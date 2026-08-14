<?php
/**
 * Installation Script
 * 
 * Creates the database tables (if not already created via SQL import)
 * and populates sample data with properly hashed passwords.
 * 
 * IMPORTANT: Delete or rename this file after installation for security.
 */

require_once __DIR__ . '/includes/functions.php';
startSecureSession();

// Only allow installation if no users exist yet (prevents accidental re-runs)
$pdo = getDB();
$check = $pdo->query('SELECT COUNT(*) as cnt FROM users')->fetch();
$usersExist = (int)$check['cnt'] > 0;

$messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $messages[] = ['type' => 'error', 'text' => 'Invalid security token. Please try again.'];
    } elseif ($usersExist) {
        $messages[] = ['type' => 'error', 'text' => 'System is already installed. Users already exist. Delete install.php for security.'];
    } else {
        try {
            // Ensure upload directory exists
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0777, true);
            }

            // Insert default admin
            $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                'System Administrator',
                'admin@votingsystem.com',
                '9876543210',
                password_hash('Admin@123', PASSWORD_DEFAULT),
                'admin',
                'active'
            ]);

            // Insert sample voters
            $voters = [
                ['Rahul Sharma', 'rahul@example.com', '9812345670'],
                ['Priya Patel', 'priya@example.com', '9812345671'],
                ['Amit Verma', 'amit@example.com', '9812345672'],
                ['Sneha Reddy', 'sneha@example.com', '9812345673'],
            ];
            $voterIds = [];
            foreach ($voters as $voter) {
                $stmt->execute([$voter[0], $voter[1], $voter[2], password_hash('Voter@123', PASSWORD_DEFAULT), 'voter', 'active']);
                $voterIds[] = $pdo->lastInsertId();
            }

            // Insert sample elections
            $stmt = $pdo->prepare('INSERT INTO elections (title, description, start_date, end_date, status, results_published) VALUES (?, ?, ?, ?, ?, ?)');
            $now = date('Y-m-d H:i:s');
            $past = date('Y-m-d H:i:s', strtotime('-1 month'));
            $future = date('Y-m-d H:i:s', strtotime('+2 months'));
            $farFuture = date('Y-m-d H:i:s', strtotime('+6 months'));

            $stmt->execute(['General Election 2026', 'National general election to elect representatives for the parliament. Cast your vote for a better future.', $past, $future, 'active', 0]);
            $election1 = $pdo->lastInsertId();
            $stmt->execute(['State Assembly Election 2026', 'State assembly election for local constituency representatives.', $past, $farFuture, 'active', 0]);
            $election2 = $pdo->lastInsertId();
            $stmt->execute(['Student Council Election 2026', 'Election for the student council president and representatives.', $past, $farFuture, 'active', 0]);
            $election3 = $pdo->lastInsertId();

            // Insert sample candidates
            $stmt = $pdo->prepare('INSERT INTO candidates (election_id, name, party, symbol, description) VALUES (?, ?, ?, ?, ?)');
            $candidateIds = [];
            $candidates = [
                [$election1, 'Arjun Mehta', 'National Progressive Party', 'Lotus', 'Experienced leader with 15 years in public service. Focus on education and infrastructure.'],
                [$election1, 'Kavita Singh', 'United Democratic Front', 'Hand', 'Social worker and activist. Committed to healthcare and women empowerment.'],
                [$election1, 'Vikram Joshi', 'People\'s Alliance', 'Bicycle', 'Business leader focused on economic growth and employment generation.'],
                [$election2, 'Ramesh Kumar', 'National Progressive Party', 'Lotus', 'Local leader dedicated to rural development and agriculture.'],
                [$election2, 'Sunita Devi', 'United Democratic Front', 'Hand', 'Teacher and community organizer. Focus on education and youth development.'],
                [$election3, 'Ananya Iyer', 'Student Unity', 'Book', 'Student leader advocating for better campus facilities and scholarships.'],
                [$election3, 'Rohan Das', 'Campus Voice', 'Pen', 'Tech enthusiast focused on digital infrastructure and innovation labs.'],
            ];
            foreach ($candidates as $cand) {
                $stmt->execute($cand);
                $candidateIds[] = $pdo->lastInsertId();
            }

            // Insert sample votes (prevent duplicate: election_id + voter_id)
            $stmt = $pdo->prepare('INSERT INTO votes (election_id, voter_id, candidate_id) VALUES (?, ?, ?)');
            $votes = [
                [$election1, $voterIds[0], $candidateIds[0]],
                [$election1, $voterIds[1], $candidateIds[0]],
                [$election1, $voterIds[2], $candidateIds[1]],
                [$election1, $voterIds[3], $candidateIds[2]],
                [$election2, $voterIds[0], $candidateIds[3]],
                [$election2, $voterIds[1], $candidateIds[4]],
                [$election2, $voterIds[2], $candidateIds[3]],
                [$election3, $voterIds[0], $candidateIds[5]],
                [$election3, $voterIds[1], $candidateIds[6]],
            ];
            foreach ($votes as $vote) {
                try {
                    $stmt->execute($vote);
                } catch (PDOException $e) {
                    // Skip duplicates (shouldn't happen with our data)
                }
            }

            $messages[] = ['type' => 'success', 'text' => 'System installed successfully with sample data!'];
            $usersExist = true;
        } catch (PDOException $e) {
            logError('Install error: ' . $e->getMessage());
            $messages[] = ['type' => 'error', 'text' => 'Installation failed. Please make sure the database "online_voting_system" exists and is empty.'];
        }
    }
}

$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install - Online Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card mt-5 shadow-sm auth-card">
                    <div class="card-header bg-primary text-white text-center py-3">
                        <h4 class="mb-0"><i class="bi bi-download me-2"></i>Installation</h4>
                    </div>
                    <div class="card-body p-4">
                        <?php foreach ($messages as $msg): ?>
                            <div class="alert alert-<?php echo $msg['type'] === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
                                <?php echo htmlspecialchars($msg['text']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!$usersExist): ?>
                            <p class="text-muted">
                                This script will create sample data including:
                            </p>
                            <ul class="text-muted">
                                <li>1 Admin account (<strong>admin@votingsystem.com</strong> / <strong>Admin@123</strong>)</li>
                                <li>4 Voter accounts (<strong>Password: Voter@123</strong>)</li>
                                <li>3 Elections with candidates</li>
                                <li>Sample votes for results demonstration</li>
                            </ul>
                            <form method="POST">
                                <?php echo csrfField(); ?>
                                <button type="submit" name="install" value="1" class="btn btn-primary w-100">
                                    <i class="bi bi-check-circle me-2"></i>Install System
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                The system has already been installed. You can now:
                                <ul class="mt-2 mb-0">
                                    <li><a href="<?php echo BASE_URL; ?>admin/login.php">Login as Admin</a></li>
                                    <li><a href="<?php echo BASE_URL; ?>voter/login.php">Login as Voter</a></li>
                                </ul>
                            </div>
                            <div class="alert alert-warning">
                                <i class="bi bi-shield-exclamation me-2"></i>
                                <strong>Security:</strong> For production, delete the <code>install.php</code> file.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>