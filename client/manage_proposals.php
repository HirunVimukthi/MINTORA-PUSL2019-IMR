<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'Client') {
    header('Location: /mintora/auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['client_csrf_token'])) {
    $_SESSION['client_csrf_token'] = bin2hex(random_bytes(32));
}

$clientId = (int) $_SESSION['user_id'];
$errorMessage = '';
$proposals = [];
$assignments = [];

if ($pdo === null) {
    $errorMessage = 'Database connection is unavailable.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['client_csrf_token'], (string) $_POST['csrf_token'])) {
        $errorMessage = 'Your form session has expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($recordId === false) {
            $errorMessage = 'The requested record is invalid.';
        } elseif ($action === 'accept_proposal') {
            $ownershipStatement = $pdo->prepare(
                'SELECT pr.`Proposal_ID`
                 FROM `PROPOSAL` pr
                 INNER JOIN `PROJECT` p ON p.`Project_ID` = pr.`Project_ID`
                 WHERE pr.`Proposal_ID` = :proposal_id AND p.`Client_ID` = :client_id
                   AND pr.`Proposal_Status` = :proposal_status AND p.`Project_Status` = :project_status'
            );
            $ownershipStatement->execute([
                'proposal_id' => $recordId,
                'client_id' => $clientId,
                'proposal_status' => 'Pending',
                'project_status' => 'Open',
            ]);
            if (!$ownershipStatement->fetch()) {
                $errorMessage = 'This proposal is no longer available to accept.';
            } else {
                try {
                    $acceptStatement = $pdo->prepare('CALL sp_accept_proposal_and_assign_project(?)');
                    $acceptStatement->execute([$recordId]);
                    $acceptStatement->closeCursor();
                    $_SESSION['flash_message'] = 'The proposal was accepted and the project was assigned.';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: /mintora/client/manage_proposals.php');
                    exit;
                } catch (PDOException $exception) {
                    error_log('Client proposal acceptance failed: ' . $exception->getMessage());
                    $errorMessage = 'The proposal could not be accepted. It may have already been handled.';
                }
            }
        } elseif ($action === 'record_payment') {
            $amountPaid = trim($_POST['amount_paid'] ?? '');
            $paymentMethod = $_POST['payment_method'] ?? '';
            $paymentMethods = ['Credit Card', 'Bank Transfer', 'PayPal', 'Online Gateway'];

            if (!is_numeric($amountPaid) || (float) $amountPaid <= 0 || (float) $amountPaid > 99999999.99) {
                $errorMessage = 'Enter a valid payment amount greater than zero.';
            } elseif (!in_array($paymentMethod, $paymentMethods, true)) {
                $errorMessage = 'Select a valid payment method.';
            } else {
                $assignmentStatement = $pdo->prepare(
                    'SELECT a.`Assignment_ID`
                     FROM `PROJECT_ASSIGNMENT` a
                     INNER JOIN `PROJECT` p ON p.`Project_ID` = a.`Project_ID`
                     WHERE a.`Assignment_ID` = :assignment_id
                       AND a.`Assignment_Status` = :assignment_status
                       AND p.`Client_ID` = :client_id'
                );
                $assignmentStatement->execute([
                    'assignment_id' => $recordId,
                    'assignment_status' => 'Active',
                    'client_id' => $clientId,
                ]);
                if (!$assignmentStatement->fetch()) {
                    $errorMessage = 'This active assignment does not belong to your account.';
                } else {
                    try {
                        $paymentStatement = $pdo->prepare(
                            'INSERT INTO `PAYMENT` (`Assignment_ID`, `Amount_Paid`, `Payment_Method`)
                             VALUES (:assignment_id, :amount_paid, :payment_method)'
                        );
                        $paymentStatement->execute([
                            'assignment_id' => $recordId,
                            'amount_paid' => number_format((float) $amountPaid, 2, '.', ''),
                            'payment_method' => $paymentMethod,
                        ]);
                        $_SESSION['flash_message'] = 'The payment record has been saved.';
                        $_SESSION['flash_type'] = 'success';
                        header('Location: /mintora/client/manage_proposals.php');
                        exit;
                    } catch (PDOException $exception) {
                        error_log('Client payment recording failed: ' . $exception->getMessage());
                        $errorMessage = 'The payment could not be saved. Please try again.';
                    }
                }
            }
        } elseif ($action === 'submit_review') {
            $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
            $comment = trim($_POST['comment'] ?? '');

            if ($rating === false || $rating < 1 || $rating > 5) {
                $errorMessage = 'Choose a rating from 1 to 5.';
            } elseif (strlen($comment) > 5000) {
                $errorMessage = 'The review comment must be no more than 5,000 characters.';
            } else {
                $assignmentStatement = $pdo->prepare(
                    'SELECT a.`Assignment_ID`, a.`Freelancer_ID`
                     FROM `PROJECT_ASSIGNMENT` a
                     INNER JOIN `PROJECT` p ON p.`Project_ID` = a.`Project_ID`
                     WHERE a.`Assignment_ID` = :assignment_id
                       AND a.`Assignment_Status` = :assignment_status
                       AND p.`Client_ID` = :client_id'
                );
                $assignmentStatement->execute([
                    'assignment_id' => $recordId,
                    'assignment_status' => 'Active',
                    'client_id' => $clientId,
                ]);
                $assignment = $assignmentStatement->fetch();

                if (!$assignment) {
                    $errorMessage = 'This active assignment does not belong to your account.';
                } else {
                    $existingReviewStatement = $pdo->prepare(
                        'SELECT `Review_ID` FROM `REVIEW`
                         WHERE `Assignment_ID` = :assignment_id AND `Reviewer_ID` = :reviewer_id'
                    );
                    $existingReviewStatement->execute([
                        'assignment_id' => $recordId,
                        'reviewer_id' => $clientId,
                    ]);
                    if ($existingReviewStatement->fetch()) {
                        $errorMessage = 'You have already reviewed this assignment.';
                    } else {
                        try {
                            $reviewStatement = $pdo->prepare(
                                'INSERT INTO `REVIEW`
                                    (`Assignment_ID`, `Reviewer_ID`, `Reviewee_ID`, `Rating`, `Comment`)
                                 VALUES
                                    (:assignment_id, :reviewer_id, :reviewee_id, :rating, :comment)'
                            );
                            $reviewStatement->execute([
                                'assignment_id' => $recordId,
                                'reviewer_id' => $clientId,
                                'reviewee_id' => (int) $assignment['Freelancer_ID'],
                                'rating' => $rating,
                                'comment' => $comment !== '' ? $comment : null,
                            ]);
                            $_SESSION['flash_message'] = 'Your review has been submitted.';
                            $_SESSION['flash_type'] = 'success';
                            header('Location: /mintora/client/manage_proposals.php');
                            exit;
                        } catch (PDOException $exception) {
                            error_log('Client review submission failed: ' . $exception->getMessage());
                            $errorMessage = 'The review could not be saved. You may already have reviewed this assignment.';
                        }
                    }
                }
            }
        } else {
            $errorMessage = 'The requested action is invalid.';
        }
    }
}

if ($pdo !== null) {
    $proposalStatement = $pdo->prepare(
        'SELECT pr.`Proposal_ID`, pr.`Bid_Amount`, pr.`Estimated_Days`, pr.`Cover_Letter`,
                pr.`Proposal_Status`, pr.`Submitted_At`, p.`Project_ID`, p.`Project_Title`,
                p.`Project_Status`, u.`Full_Name` AS `Freelancer_Name`
         FROM `PROPOSAL` pr
         INNER JOIN `PROJECT` p ON p.`Project_ID` = pr.`Project_ID`
         INNER JOIN `USER` u ON u.`User_ID` = pr.`Freelancer_ID`
         WHERE p.`Client_ID` = :client_id
         ORDER BY pr.`Submitted_At` DESC, pr.`Proposal_ID` DESC'
    );
    $proposalStatement->execute(['client_id' => $clientId]);
    $proposals = $proposalStatement->fetchAll();

    $assignmentListStatement = $pdo->prepare(
        'SELECT a.`Assignment_ID`, a.`Agreed_Amount`, a.`Start_Date`, a.`Assignment_Status`,
                p.`Project_Title`, u.`Full_Name` AS `Freelancer_Name`,
                (SELECT COUNT(*) FROM `REVIEW` r
                 WHERE r.`Assignment_ID` = a.`Assignment_ID` AND r.`Reviewer_ID` = :reviewer_id) AS `Has_Review`
         FROM `PROJECT_ASSIGNMENT` a
         INNER JOIN `PROJECT` p ON p.`Project_ID` = a.`Project_ID`
         INNER JOIN `USER` u ON u.`User_ID` = a.`Freelancer_ID`
         WHERE p.`Client_ID` = :client_id AND a.`Assignment_Status` = :assignment_status
         ORDER BY a.`Start_Date` DESC, a.`Assignment_ID` DESC'
    );
    $assignmentListStatement->execute([
        'reviewer_id' => $clientId,
        'client_id' => $clientId,
        'assignment_status' => 'Active',
    ]);
    $assignments = $assignmentListStatement->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">Manage proposals</h1>
    <p class="text-secondary mb-0">Review offers for your projects and manage active assignments.</p>
</div>

<?php if ($errorMessage !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">Proposals received</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Project</th>
                    <th scope="col">Freelancer</th>
                    <th scope="col">Bid</th>
                    <th scope="col">Delivery</th>
                    <th scope="col">Status</th>
                    <th scope="col">Proposal</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($proposals === []): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-4">No proposals have been received yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($proposals as $proposal): ?>
                        <?php
                        $proposalStatusClasses = [
                            'Pending' => 'text-bg-warning',
                            'Accepted' => 'text-bg-success',
                            'Rejected' => 'text-bg-secondary',
                            'Withdrawn' => 'text-bg-light',
                        ];
                        $proposalStatusClass = $proposalStatusClasses[$proposal['Proposal_Status']] ?? 'text-bg-secondary';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($proposal['Project_Title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-secondary"><?= htmlspecialchars($proposal['Project_Status'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td><?= htmlspecialchars($proposal['Freelancer_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>$<?= htmlspecialchars(number_format((float) $proposal['Bid_Amount'], 2), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $proposal['Estimated_Days'], ENT_QUOTES, 'UTF-8') ?> days</td>
                            <td><span class="badge <?= htmlspecialchars($proposalStatusClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($proposal['Proposal_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <div><?= htmlspecialchars($proposal['Submitted_At'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($proposal['Cover_Letter'] !== null && $proposal['Cover_Letter'] !== ''): ?>
                                    <details class="small mt-1">
                                        <summary>Cover letter</summary>
                                        <p class="mt-1 mb-0 text-break"><?= nl2br(htmlspecialchars($proposal['Cover_Letter'], ENT_QUOTES, 'UTF-8')) ?></p>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($proposal['Proposal_Status'] === 'Pending' && $proposal['Project_Status'] === 'Open'): ?>
                                    <form method="post" action="/mintora/client/manage_proposals.php" onsubmit="return confirm('Accept this proposal and assign the project?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['client_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="accept_proposal">
                                        <input type="hidden" name="record_id" value="<?= htmlspecialchars((string) $proposal['Proposal_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-success btn-sm">Accept proposal</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-secondary small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section>
    <div class="mb-3">
        <h2 class="h4 mb-1">Active assignments</h2>
        <p class="text-secondary mb-0">Record payments or leave a review for your freelancer.</p>
    </div>
    <?php if ($assignments === []): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-secondary py-4">You have no active assignments.</div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($assignments as $assignment): ?>
                <div class="col-12">
                    <article class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
                                <div>
                                    <h3 class="h5 mb-1"><?= htmlspecialchars($assignment['Project_Title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <div class="text-secondary">Freelancer: <?= htmlspecialchars($assignment['Freelancer_Name'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                                <div class="text-md-end">
                                    <span class="badge text-bg-primary"><?= htmlspecialchars($assignment['Assignment_Status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="small text-secondary mt-1">Agreed: $<?= htmlspecialchars(number_format((float) $assignment['Agreed_Amount'], 2), ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>

                            <div class="row g-4">
                                <div class="col-lg-6">
                                    <h4 class="h6">Record a payment</h4>
                                    <form method="post" action="/mintora/client/manage_proposals.php" class="row g-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['client_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="record_payment">
                                        <input type="hidden" name="record_id" value="<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="col-sm-5">
                                            <label class="visually-hidden" for="amount_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>">Payment amount</label>
                                            <input type="number" class="form-control" id="amount_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>" name="amount_paid" min="0.01" max="99999999.99" step="0.01" placeholder="Amount" required>
                                        </div>
                                        <div class="col-sm-5">
                                            <label class="visually-hidden" for="method_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>">Payment method</label>
                                            <select class="form-select" id="method_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>" name="payment_method" required>
                                                <option value="">Payment method</option>
                                                <option value="Credit Card">Credit Card</option>
                                                <option value="Bank Transfer">Bank Transfer</option>
                                                <option value="PayPal">PayPal</option>
                                                <option value="Online Gateway">Online Gateway</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-2 d-grid">
                                            <button type="submit" class="btn btn-outline-primary">Record</button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-lg-6">
                                    <h4 class="h6">Submit a review</h4>
                                    <?php if ((int) $assignment['Has_Review'] > 0): ?>
                                        <p class="text-secondary mb-0">You have already reviewed this assignment.</p>
                                    <?php else: ?>
                                        <form method="post" action="/mintora/client/manage_proposals.php">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['client_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="submit_review">
                                            <input type="hidden" name="record_id" value="<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="row g-2">
                                                <div class="col-sm-4">
                                                    <label class="visually-hidden" for="rating_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>">Rating</label>
                                                    <select class="form-select" id="rating_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>" name="rating" required>
                                                        <option value="">Rating</option>
                                                        <option value="5">5 - Excellent</option>
                                                        <option value="4">4 - Good</option>
                                                        <option value="3">3 - Average</option>
                                                        <option value="2">2 - Fair</option>
                                                        <option value="1">1 - Poor</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-8">
                                                    <label class="visually-hidden" for="comment_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>">Review comment</label>
                                                    <input type="text" class="form-control" id="comment_<?= htmlspecialchars((string) $assignment['Assignment_ID'], ENT_QUOTES, 'UTF-8') ?>" name="comment" maxlength="5000" placeholder="Optional comment">
                                                </div>
                                                <div class="col-12">
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Submit review</button>
                                                </div>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
