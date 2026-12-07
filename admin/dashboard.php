<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'Admin') {
    $_SESSION['flash_message'] = 'Access denied. Please sign in with an Admin account.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: /mintora/auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$totalUsers = 0;
$suspendedUsers = 0;
$totalProjects = 0;
$openDisputes = 0;
$recentDisputes = [];
$dataError = '';

if ($pdo === null) {
    $dataError = 'Database connection is currently unavailable.';
} else {
    try {
        $countQueries = [
            'users' => 'SELECT COUNT(*) FROM `USER`',
            'suspended' => "SELECT COUNT(*) FROM `USER` WHERE `Account_Status` = 'Suspended'",
            'projects' => 'SELECT COUNT(*) FROM `PROJECT`',
            'disputes' => "SELECT COUNT(*) FROM `DISPUTE` WHERE `Dispute_Status` IN ('Open', 'Under Review')",
        ];

        $counts = [];
        foreach ($countQueries as $key => $sql) {
            $statement = $pdo->prepare($sql);
            $statement->execute();
            $counts[$key] = (int) $statement->fetchColumn();
        }
        $totalUsers = $counts['users'];
        $suspendedUsers = $counts['suspended'];
        $totalProjects = $counts['projects'];
        $openDisputes = $counts['disputes'];

        $disputesStatement = $pdo->prepare(
            'SELECT d.`Dispute_ID`, d.`Reason`, d.`Dispute_Status`, d.`Created_At`,
                    p.`Project_Title`, raised_by.`Full_Name` AS `Raised_By_Name`
             FROM `DISPUTE` d
             INNER JOIN `PROJECT_ASSIGNMENT` pa ON pa.`Assignment_ID` = d.`Assignment_ID`
             LEFT JOIN `PROJECT` p ON p.`Project_ID` = pa.`Project_ID`
             LEFT JOIN `USER` raised_by ON raised_by.`User_ID` = d.`Raised_By_User_ID`
             ORDER BY d.`Created_At` DESC, d.`Dispute_ID` DESC
             LIMIT 8'
        );
        $disputesStatement->execute();
        $recentDisputes = $disputesStatement->fetchAll();
    } catch (PDOException $exception) {
        $dataError = 'Unable to load platform moderation data.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="small text-uppercase fw-semibold text-primary mb-1">Administration</p>
        <h1 class="h2 fw-bold mb-1">Moderation dashboard</h1>
        <p class="text-secondary mb-0">Platform accounts, projects, and disputes at a glance.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="/mintora/admin/manage_users.php">Manage users</a>
        <a class="btn btn-primary" href="/mintora/admin/disputes.php">Review disputes</a>
    </div>
</section>

<?php if ($dataError !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($dataError, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="row g-3 mb-4" aria-label="Platform moderation KPIs">
    <?php foreach ([
        ['Total users', $totalUsers, 'primary', 'blue', 'people-fill'],
        ['Suspended users', $suspendedUsers, 'danger', 'red', 'person-x-fill'],
        ['Total projects', $totalProjects, 'success', 'green', 'folder2-open'],
        ['Open disputes', $openDisputes, 'warning', 'amber', 'exclamation-triangle-fill'],
    ] as [$label, $value, $color, $tone, $icon]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-card h-100">
                <div class="card-body">
                    <div class="kpi-icon kpi-icon-<?= htmlspecialchars($tone, ENT_QUOTES, 'UTF-8') ?> mb-3">
                        <i class="bi bi-<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    </div>
                    <p class="small text-uppercase fw-semibold text-secondary mb-2"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="h2 fw-bold text-<?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?> mb-0"><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="h5 mb-0">Recent disputes</h2>
        <a href="/mintora/admin/disputes.php" class="btn btn-outline-secondary btn-sm">View all<i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Project</th>
                    <th scope="col">Raised by</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Status</th>
                    <th scope="col">Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentDisputes === []): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4">
                            <div class="py-2">
                                <i class="bi bi-inbox fs-3 text-secondary" aria-hidden="true"></i>
                                <p class="fw-semibold mb-1">No recent disputes</p>
                                <p class="small text-secondary mb-0">New reports will appear here when they need review.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentDisputes as $dispute): ?>
                        <?php
                        $disputeBadgeClass = match ($dispute['Dispute_Status']) {
                            'Open', 'Under Review' => 'badge-soft-warning',
                            'Resolved' => 'badge-soft-success',
                            'Closed' => 'badge-soft-secondary',
                            default => 'badge-soft-secondary',
                        };
                        $createdAt = (int) strtotime((string) $dispute['Created_At']);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($dispute['Project_Title'] ?? 'Unavailable project'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($dispute['Raised_By_Name'] ?? 'Unknown user'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $dispute['Reason'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= htmlspecialchars($disputeBadgeClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $dispute['Dispute_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-nowrap">
                                <span><?= htmlspecialchars(date('M d, Y', $createdAt), ENT_QUOTES, 'UTF-8') ?></span><br>
                                <span class="small text-muted"><?= htmlspecialchars(date('H:i', $createdAt), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>