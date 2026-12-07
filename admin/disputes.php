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

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $rawDisputeId = $_POST['dispute_id'] ?? '';
    $resolutionStatus = $_POST['resolution_status'] ?? '';
    $resolutionNotes = $_POST['resolution_notes'] ?? '';

    if (!is_string($postedToken) || !hash_equals($_SESSION['admin_csrf_token'], $postedToken)) {
        $_SESSION['flash_message'] = 'Your session token was invalid. Please try again.';
        $_SESSION['flash_type'] = 'danger';
    } elseif (!is_string($rawDisputeId) || !ctype_digit($rawDisputeId) || (int) $rawDisputeId < 1) {
        $_SESSION['flash_message'] = 'Please select a valid dispute.';
        $_SESSION['flash_type'] = 'danger';
    } elseif (!is_string($resolutionStatus) || !in_array($resolutionStatus, ['Resolved', 'Closed'], true)) {
        $_SESSION['flash_message'] = 'Select a valid final dispute status.';
        $_SESSION['flash_type'] = 'danger';
    } elseif (!is_string($resolutionNotes) || trim($resolutionNotes) === '') {
        $_SESSION['flash_message'] = 'Resolution notes are required.';
        $_SESSION['flash_type'] = 'danger';
    } elseif ($pdo === null) {
        $_SESSION['flash_message'] = 'Database connection is currently unavailable.';
        $_SESSION['flash_type'] = 'danger';
    } else {
        try {
            $statement = $pdo->prepare('CALL sp_resolve_dispute_case(?, ?, ?, ?)');
            $statement->execute([
                (int) $rawDisputeId,
                (int) $_SESSION['user_id'],
                trim($resolutionNotes),
                $resolutionStatus,
            ]);
            while ($statement->nextRowset()) {
            }
            $statement->closeCursor();
            $_SESSION['flash_message'] = 'Dispute resolution saved.';
            $_SESSION['flash_type'] = 'success';
        } catch (PDOException $exception) {
            $_SESSION['flash_message'] = 'Unable to resolve this dispute. It may already have been handled.';
            $_SESSION['flash_type'] = 'danger';
        }
    }

    header('Location: /mintora/admin/disputes.php');
    exit;
}

$disputes = [];
$dataError = '';
if ($pdo === null) {
    $dataError = 'Database connection is currently unavailable.';
} else {
    try {
        $statement = $pdo->prepare(
            'SELECT d.`Dispute_ID`, d.`Raised_By_User_ID`, d.`Reason`, d.`Dispute_Status`,
                    d.`Resolution_Notes`, d.`Created_At`, d.`Resolved_By_Admin_ID`,
                    pa.`Assignment_ID`, pa.`Assignment_Status`, pa.`Project_ID`,
                    p.`Project_Title`, raised_by.`Full_Name` AS `Raised_By_Name`
             FROM `DISPUTE` d
             INNER JOIN `PROJECT_ASSIGNMENT` pa ON pa.`Assignment_ID` = d.`Assignment_ID`
             LEFT JOIN `PROJECT` p ON p.`Project_ID` = pa.`Project_ID`
             LEFT JOIN `USER` raised_by ON raised_by.`User_ID` = d.`Raised_By_User_ID`
             ORDER BY d.`Created_At` DESC, d.`Dispute_ID` DESC'
        );
        $statement->execute();
        $disputes = $statement->fetchAll();
    } catch (PDOException $exception) {
        $dataError = 'Unable to load disputes.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="small text-uppercase fw-semibold text-primary mb-1">Administration</p>
        <h1 class="h2 fw-bold mb-1">Disputes</h1>
        <p class="text-secondary mb-0">Review assignment details and record final resolutions.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/mintora/admin/dashboard.php"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to dashboard</a>
</section>

<?php if ($dataError !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($dataError, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Dispute</th>
                    <th scope="col">Project / assignment</th>
                    <th scope="col">Raised by</th>
                    <th scope="col">Reason</th>
                    <th scope="col">Status</th>
                    <th scope="col">Created</th>
                    <th scope="col">Resolution</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($disputes === []): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <div class="py-2">
                                <i class="bi bi-inbox fs-3 text-secondary" aria-hidden="true"></i>
                                <p class="fw-semibold mb-1">No disputes to review</p>
                                <p class="small text-secondary mb-0">Newly reported disputes will appear here.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($disputes as $dispute): ?>
                        <?php
                        $awaitingResolution = in_array($dispute['Dispute_Status'], ['Open', 'Under Review'], true);
                        $disputeBadgeClass = match ($dispute['Dispute_Status']) {
                            'Open', 'Under Review' => 'badge-soft-warning',
                            'Resolved' => 'badge-soft-success',
                            'Closed' => 'badge-soft-secondary',
                            default => 'badge-soft-secondary',
                        };
                        $createdAt = (int) strtotime((string) $dispute['Created_At']);
                        ?>
                        <tr>
                            <td>#<?= htmlspecialchars((string) $dispute['Dispute_ID'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars((string) ($dispute['Project_Title'] ?? 'Unavailable project'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="small text-secondary">Assignment #<?= htmlspecialchars((string) $dispute['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $dispute['Assignment_Status'], ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td><?= htmlspecialchars((string) ($dispute['Raised_By_Name'] ?? 'Unknown user'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-break" style="min-width: 14rem; max-width: 22rem; white-space: pre-wrap"><?= htmlspecialchars((string) $dispute['Reason'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= htmlspecialchars($disputeBadgeClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $dispute['Dispute_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-nowrap">
                                <span><?= htmlspecialchars(date('M d, Y', $createdAt), ENT_QUOTES, 'UTF-8') ?></span><br>
                                <span class="small text-muted"><?= htmlspecialchars(date('H:i', $createdAt), ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td style="min-width: 240px">
                                <?php if ($awaitingResolution): ?>
                                    <form method="post" action="/mintora/admin/disputes.php" class="vstack gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="dispute_id" value="<?= htmlspecialchars((string) $dispute['Dispute_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                        <label class="visually-hidden" for="resolution-status-<?= htmlspecialchars((string) $dispute['Dispute_ID'], ENT_QUOTES, 'UTF-8') ?>">Final status</label>
                                        <select class="form-select form-select-sm" id="resolution-status-<?= htmlspecialchars((string) $dispute['Dispute_ID'], ENT_QUOTES, 'UTF-8') ?>" name="resolution_status" required>
                                            <option value="Resolved">Resolved</option>
                                            <option value="Closed">Closed</option>
                                        </select>
                                        <label class="visually-hidden" for="resolution-notes-<?= htmlspecialchars((string) $dispute['Dispute_ID'], ENT_QUOTES, 'UTF-8') ?>">Resolution notes</label>
                                        <textarea class="form-control form-control-sm" id="resolution-notes-<?= htmlspecialchars((string) $dispute['Dispute_ID'], ENT_QUOTES, 'UTF-8') ?>" name="resolution_notes" rows="2" maxlength="5000" placeholder="Resolution notes" required></textarea>
                                        <button type="submit" class="btn btn-sm btn-primary">Save resolution</button>
                                    </form>
                                <?php elseif (!empty($dispute['Resolution_Notes'])): ?>
                                    <span><?= htmlspecialchars((string) $dispute['Resolution_Notes'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="text-secondary">No resolution notes</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>