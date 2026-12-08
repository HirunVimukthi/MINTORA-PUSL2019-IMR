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
$rawSelectedSkillId = $_GET['skill_id'] ?? '';
$selectedSkillId = is_scalar($rawSelectedSkillId)
    ? filter_var((string) $rawSelectedSkillId, FILTER_VALIDATE_INT)
    : false;
if ($selectedSkillId === false || $selectedSkillId < 1) {
    $selectedSkillId = null;
}
$skills = [];
$projects = [];
$notice = '';
$errorMessage = '';
$postedProjectId = null;
$postedBid = '';
$postedDays = '';
$postedCoverLetter = '';

if (!isset($_SESSION['freelancer_csrf_token'])) {
    $_SESSION['freelancer_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $rawProjectId = $_POST['project_id'] ?? null;
    $postedProjectId = is_scalar($rawProjectId)
        ? filter_var((string) $rawProjectId, FILTER_VALIDATE_INT)
        : false;
    $postedBid = is_string($_POST['bid_amount'] ?? null) ? trim($_POST['bid_amount']) : '';
    $postedDays = is_string($_POST['estimated_days'] ?? null) ? trim($_POST['estimated_days']) : '';
    $postedCoverLetter = is_string($_POST['cover_letter'] ?? null) ? trim($_POST['cover_letter']) : '';

    if (!is_string($postedToken) || !hash_equals($_SESSION['freelancer_csrf_token'], $postedToken)) {
        $errorMessage = 'Your form session has expired. Please try again.';
    } elseif ($pdo === null) {
        $errorMessage = 'Database connection is unavailable.';
    } elseif ($postedProjectId === false || $postedProjectId < 1) {
        $errorMessage = 'Please select a valid project.';
    } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $postedBid)) {
        $errorMessage = 'Enter a bid amount between 0 and 99,999,999.99 with at most two decimal places.';
    } elseif (!ctype_digit($postedDays) || (int) $postedDays < 1 || (int) $postedDays > 4294967295) {
        $errorMessage = 'Estimated days must be a positive whole number.';
    } else {
        try {
            $openProjectQuery = $pdo->prepare(
                'SELECT `Project_ID` FROM `PROJECT`
                 WHERE `Project_ID` = ? AND `Project_Status` = ?'
            );
            $openProjectQuery->execute([$postedProjectId, 'Open']);

            if (!$openProjectQuery->fetch()) {
                $errorMessage = 'That project is no longer open for proposals.';
            } else {
                $existingProposalQuery = $pdo->prepare(
                    'SELECT `Proposal_ID` FROM `PROPOSAL`
                     WHERE `Project_ID` = ? AND `Freelancer_ID` = ?'
                );
                $existingProposalQuery->execute([$postedProjectId, $freelancerId]);

                if ($existingProposalQuery->fetch()) {
                    $errorMessage = 'You have already submitted a proposal for this project.';
                } else {
                    $insertProposal = $pdo->prepare(
                        'INSERT INTO `PROPOSAL`
                            (`Project_ID`, `Freelancer_ID`, `Bid_Amount`, `Estimated_Days`, `Cover_Letter`)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $insertProposal->execute([
                        $postedProjectId,
                        $freelancerId,
                        $postedBid,
                        (int) $postedDays,
                        $postedCoverLetter === '' ? null : $postedCoverLetter,
                    ]);
                    $notice = 'Your proposal has been submitted.';
                    $postedProjectId = null;
                    $postedBid = '';
                    $postedDays = '';
                    $postedCoverLetter = '';
                }
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            if ($exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062) {
                $errorMessage = 'You have already submitted a proposal for this project.';
            } else {
                $errorMessage = 'Unable to submit your proposal right now.';
            }
        }
    }
}

if ($pdo === null) {
    $errorMessage = 'Database connection is unavailable.';
} else {
    try {
        $skillsQuery = $pdo->prepare(
            'SELECT `Skill_ID`, `Skill_Name`, `AI_Category`
             FROM `AI_SKILL`
             ORDER BY `Skill_Name`'
        );
        $skillsQuery->execute();
        $skills = $skillsQuery->fetchAll();

        $projectSql =
            'SELECT p.`Project_ID`, p.`Project_Title`, p.`Description`, p.`Budget_Amount`,
                    p.`Deadline_Date`, p.`Posted_At`, u.`Full_Name` AS `Client_Name`,
                    (SELECT GROUP_CONCAT(s.`Skill_Name` ORDER BY s.`Skill_Name` SEPARATOR \', \')
                     FROM `PROJECT_REQUIREMENT` AS pr
                     INNER JOIN `AI_SKILL` AS s ON s.`Skill_ID` = pr.`Skill_ID`
                     WHERE pr.`Project_ID` = p.`Project_ID`) AS `Required_Skills`,
                    EXISTS (
                        SELECT 1 FROM `PROPOSAL` AS existing
                        WHERE existing.`Project_ID` = p.`Project_ID`
                          AND existing.`Freelancer_ID` = ?
                    ) AS `Has_Proposal`
             FROM `PROJECT` AS p
             INNER JOIN `CLIENT` AS c ON c.`Client_ID` = p.`Client_ID`
             INNER JOIN `USER` AS u ON u.`User_ID` = c.`Client_ID`
             WHERE p.`Project_Status` = ?';
        $projectParameters = [$freelancerId, 'Open'];

        if ($selectedSkillId !== null) {
            $projectSql .=
                ' AND EXISTS (
                    SELECT 1 FROM `PROJECT_REQUIREMENT` AS filtered
                    WHERE filtered.`Project_ID` = p.`Project_ID`
                      AND filtered.`Skill_ID` = ?
                )';
            $projectParameters[] = $selectedSkillId;
        }

        $projectSql .= ' ORDER BY p.`Posted_At` DESC, p.`Project_ID` DESC';
        $projectsQuery = $pdo->prepare($projectSql);
        $projectsQuery->execute($projectParameters);
        $projects = $projectsQuery->fetchAll();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $errorMessage = 'Unable to load open projects right now.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">Browse Projects</h1>
    <p class="text-secondary mb-0">Find open projects that match your AI skills.</p>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-success" role="alert"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($errorMessage !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="get" action="browse_projects.php" class="card card-body border-0 shadow-sm mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-9">
            <label for="skill_id" class="form-label">Filter by AI skill</label>
            <select class="form-select" id="skill_id" name="skill_id">
                <option value="">All skills</option>
                <?php foreach ($skills as $skill): ?>
                    <option value="<?= htmlspecialchars((string) $skill['Skill_ID'], ENT_QUOTES, 'UTF-8') ?>"
                        <?= $selectedSkillId === (int) $skill['Skill_ID'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($skill['AI_Category'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-outline-primary w-100">Apply filter</button>
        </div>
    </div>
</form>

<?php if (!$projects): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <h2 class="h5">No open projects found</h2>
            <p class="text-secondary mb-0">Try another skill filter or check back later.</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($projects as $project): ?>
            <div class="col-12">
                <article class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                            <div>
                                <h2 class="h4 mb-1"><?= htmlspecialchars($project['Project_Title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="text-secondary mb-2">
                                    Posted by <?= htmlspecialchars($project['Client_Name'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                            <div class="text-md-end">
                                <div class="fw-semibold">Budget: $<?= htmlspecialchars((string) $project['Budget_Amount'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-secondary">Deadline: <?= htmlspecialchars($project['Deadline_Date'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <p><?= nl2br(htmlspecialchars($project['Description'] ?? 'No project description provided.', ENT_QUOTES, 'UTF-8')) ?></p>
                        <p class="mb-3">
                            <span class="fw-semibold">Required skills:</span>
                            <?= htmlspecialchars($project['Required_Skills'] ?? 'None specified', ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <?php if ((int) $project['Has_Proposal'] === 1): ?>
                            <div class="alert alert-info mb-0" role="status">You have already submitted a proposal for this project.</div>
                        <?php else: ?>
                            <form method="post" action="browse_projects.php<?= $selectedSkillId === null ? '' : '?skill_id=' . htmlspecialchars((string) $selectedSkillId, ENT_QUOTES, 'UTF-8') ?>"
                                  class="border-top pt-3">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['freelancer_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="project_id" value="<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="row g-3">
                                    <div class="col-sm-4 col-lg-3">
                                        <label for="bid_<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>" class="form-label">Your bid ($)</label>
                                        <input class="form-control" type="number" id="bid_<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>"
                                               name="bid_amount" min="0" max="99999999.99" step="0.01"
                                               value="<?= htmlspecialchars($postedProjectId === (int) $project['Project_ID'] ? $postedBid : '', ENT_QUOTES, 'UTF-8') ?>" required>
                                    </div>
                                    <div class="col-sm-4 col-lg-3">
                                        <label for="days_<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>" class="form-label">Estimated days</label>
                                        <input class="form-control" type="number" id="days_<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>"
                                               name="estimated_days" min="1" step="1"
                                               value="<?= htmlspecialchars($postedProjectId === (int) $project['Project_ID'] ? $postedDays : '', ENT_QUOTES, 'UTF-8') ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <label for="cover_<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>" class="form-label">Cover letter <span class="text-secondary">(optional)</span></label>
                                        <textarea class="form-control" id="cover_<?= htmlspecialchars((string) $project['Project_ID'], ENT_QUOTES, 'UTF-8') ?>"
                                                  name="cover_letter" rows="3"><?= htmlspecialchars($postedProjectId === (int) $project['Project_ID'] ? $postedCoverLetter : '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Submit proposal</button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
