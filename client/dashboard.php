<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'Client') {
    header('Location: /mintora/auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$clientId = (int) $_SESSION['user_id'];
$projects = [];
$projectCount = 0;
$openProjectCount = 0;
$totalBudget = 0;
$errorMessage = '';

if ($pdo === null) {
    $errorMessage = 'Database connection is unavailable.';
} else {
    $kpiStatement = $pdo->prepare(
        'SELECT COUNT(*) AS `Project_Count`,
                COALESCE(SUM(CASE WHEN `Project_Status` = :open_status THEN 1 ELSE 0 END), 0) AS `Open_Count`,
                COALESCE(SUM(`Budget_Amount`), 0) AS `Total_Budget`
         FROM `PROJECT`
         WHERE `Client_ID` = :client_id'
    );
    $kpiStatement->execute([
        'open_status' => 'Open',
        'client_id' => $clientId,
    ]);
    $kpis = $kpiStatement->fetch();
    $projectCount = (int) $kpis['Project_Count'];
    $openProjectCount = (int) $kpis['Open_Count'];
    $totalBudget = (float) $kpis['Total_Budget'];

    $projectStatement = $pdo->prepare(
        'SELECT p.`Project_ID`, p.`Project_Title`, p.`Budget_Amount`, p.`Deadline_Date`,
                p.`Project_Status`, p.`Posted_At`, COUNT(pr.`Proposal_ID`) AS `Proposal_Count`
         FROM `PROJECT` p
         LEFT JOIN `PROPOSAL` pr ON pr.`Project_ID` = p.`Project_ID`
         WHERE p.`Client_ID` = :client_id
         GROUP BY p.`Project_ID`, p.`Project_Title`, p.`Budget_Amount`,
                  p.`Deadline_Date`, p.`Project_Status`, p.`Posted_At`
         ORDER BY p.`Posted_At` DESC, p.`Project_ID` DESC'
    );
    $projectStatement->execute(['client_id' => $clientId]);
    $projects = $projectStatement->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Client dashboard</h1>
        <p class="text-secondary mb-0">Track your projects, budgets, and incoming proposals.</p>
    </div>
    <a class="btn btn-primary" href="/mintora/client/post_project.php">Post a project</a>
</div>

<?php if ($errorMessage !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small text-uppercase fw-semibold">Total projects</div>
                    <div class="display-6 fw-bold"><?= htmlspecialchars((string) $projectCount, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small text-uppercase fw-semibold">Open projects</div>
                    <div class="display-6 fw-bold"><?= htmlspecialchars((string) $openProjectCount, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small text-uppercase fw-semibold">Total budget</div>
                    <div class="display-6 fw-bold">$<?= htmlspecialchars(number_format($totalBudget, 2), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h2 class="h5 mb-0">Your projects</h2>
            <a class="btn btn-outline-primary btn-sm" href="/mintora/client/manage_proposals.php">Manage proposals</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Project</th>
                        <th scope="col">Budget</th>
                        <th scope="col">Deadline</th>
                        <th scope="col">Proposals</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($projects === []): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">You have not posted any projects yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($projects as $project): ?>
                            <?php
                            $statusClasses = [
                                'Open' => 'text-bg-success',
                                'In Progress' => 'text-bg-primary',
                                'Completed' => 'text-bg-secondary',
                                'Cancelled' => 'text-bg-danger',
                            ];
                            $statusClass = $statusClasses[$project['Project_Status']] ?? 'text-bg-secondary';
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($project['Project_Title'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <small class="text-secondary">Posted <?= htmlspecialchars($project['Posted_At'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td>$<?= htmlspecialchars(number_format((float) $project['Budget_Amount'], 2), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($project['Deadline_Date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $project['Proposal_Count'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge <?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($project['Project_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
