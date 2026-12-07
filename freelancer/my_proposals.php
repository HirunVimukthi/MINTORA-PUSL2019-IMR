<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (($_SESSION['user_role'] ?? '') !== 'Freelancer' || !isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$freelancerId = (int) $_SESSION['user_id'];
$proposals = [];
$assignments = [];
$errorMessage = '';

if ($pdo === null) {
    $errorMessage = 'Database connection is unavailable.';
} else {
    try {
        $proposalsQuery = $pdo->prepare(
            'SELECT pr.`Proposal_ID`, pr.`Bid_Amount`, pr.`Estimated_Days`, pr.`Cover_Letter`,
                    pr.`Proposal_Status`, pr.`Submitted_At`, p.`Project_ID`, p.`Project_Title`,
                    p.`Project_Status`, u.`Full_Name` AS `Client_Name`
             FROM `PROPOSAL` AS pr
             INNER JOIN `PROJECT` AS p ON p.`Project_ID` = pr.`Project_ID`
             INNER JOIN `CLIENT` AS c ON c.`Client_ID` = p.`Client_ID`
             INNER JOIN `USER` AS u ON u.`User_ID` = c.`Client_ID`
             WHERE pr.`Freelancer_ID` = ?
             ORDER BY pr.`Submitted_At` DESC, pr.`Proposal_ID` DESC'
        );
        $proposalsQuery->execute([$freelancerId]);
        $proposals = $proposalsQuery->fetchAll();

        $assignmentsQuery = $pdo->prepare(
            'SELECT a.`Assignment_ID`, a.`Agreed_Amount`, a.`Start_Date`, a.`Completion_Date`,
                    a.`Assignment_Status`, p.`Project_Title`, p.`Project_ID`
             FROM `PROJECT_ASSIGNMENT` AS a
             INNER JOIN `PROJECT` AS p ON p.`Project_ID` = a.`Project_ID`
             WHERE a.`Freelancer_ID` = ?
             ORDER BY a.`Start_Date` DESC, a.`Assignment_ID` DESC'
        );
        $assignmentsQuery->execute([$freelancerId]);
        $assignments = $assignmentsQuery->fetchAll();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $errorMessage = 'Unable to load your proposals right now.';
    }
}

$proposalBadgeClasses = [
    'Pending' => 'text-bg-warning',
    'Accepted' => 'text-bg-success',
    'Rejected' => 'text-bg-danger',
    'Withdrawn' => 'text-bg-secondary',
];
$assignmentBadgeClasses = [
    'Active' => 'text-bg-primary',
    'Completed' => 'text-bg-success',
    'Disputed' => 'text-bg-danger',
    'Terminated' => 'text-bg-secondary',
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">My Proposals</h1>
    <p class="text-secondary mb-0">Track your submitted bids and project assignments.</p>
</div>

<?php if ($errorMessage !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="card border-0 shadow-sm mb-4" aria-labelledby="proposals-heading">
    <div class="card-body p-4">
        <h2 class="h4 mb-3" id="proposals-heading">Submitted proposals</h2>
        <?php if (!$proposals): ?>
            <p class="text-secondary mb-0">You have not submitted any proposals yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th scope="col">Project</th>
                        <th scope="col">Client</th>
                        <th scope="col">Your bid</th>
                        <th scope="col">Estimated days</th>
                        <th scope="col">Status</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Cover letter</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($proposals as $proposal): ?>
                        <?php $proposalStatus = (string) $proposal['Proposal_Status']; ?>
                        <tr>
                            <td>
                                <a href="browse_projects.php"><?= htmlspecialchars($proposal['Project_Title'], ENT_QUOTES, 'UTF-8') ?></a>
                            </td>
                            <td><?= htmlspecialchars($proposal['Client_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>$<?= htmlspecialchars((string) $proposal['Bid_Amount'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $proposal['Estimated_Days'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= htmlspecialchars($proposalBadgeClasses[$proposalStatus] ?? 'text-bg-secondary', ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($proposalStatus, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($proposal['Submitted_At'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= nl2br(htmlspecialchars($proposal['Cover_Letter'] ?? '—', ENT_QUOTES, 'UTF-8')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="card border-0 shadow-sm" aria-labelledby="assignments-heading">
    <div class="card-body p-4">
        <h2 class="h4 mb-3" id="assignments-heading">Project assignments</h2>
        <?php if (!$assignments): ?>
            <p class="text-secondary mb-0">You do not have any project assignments yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th scope="col">Project</th>
                        <th scope="col">Agreed amount</th>
                        <th scope="col">Start date</th>
                        <th scope="col">Completion date</th>
                        <th scope="col">Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <?php $assignmentStatus = (string) $assignment['Assignment_Status']; ?>
                        <tr>
                            <td><?= htmlspecialchars($assignment['Project_Title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>$<?= htmlspecialchars((string) $assignment['Agreed_Amount'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($assignment['Start_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($assignment['Completion_Date'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="badge <?= htmlspecialchars($assignmentBadgeClasses[$assignmentStatus] ?? 'text-bg-secondary', ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($assignmentStatus, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
