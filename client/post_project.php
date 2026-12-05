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
$errors = [];
$skills = [];
$selectedSkillIds = [];
$projectTitle = '';
$description = '';
$budgetAmount = '';
$deadlineDate = '';

if ($pdo === null) {
    $errors[] = 'Database connection is unavailable.';
} else {
    $skillStatement = $pdo->prepare(
        'SELECT `Skill_ID`, `Skill_Name`, `AI_Category`
         FROM `AI_SKILL`
         ORDER BY `AI_Category`, `Skill_Name`'
    );
    $skillStatement->execute();
    $skills = $skillStatement->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $projectTitle = trim($_POST['project_title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $budgetAmount = trim($_POST['budget_amount'] ?? '');
        $deadlineDate = trim($_POST['deadline_date'] ?? '');
        $submittedSkillIds = $_POST['skill_ids'] ?? [];

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['client_csrf_token'], (string) $_POST['csrf_token'])) {
            $errors[] = 'Your form session has expired. Please try again.';
        }
        if ($projectTitle === '' || strlen($projectTitle) > 180) {
            $errors[] = 'Enter a project title of no more than 180 characters.';
        }
        if (!is_numeric($budgetAmount) || (float) $budgetAmount < 0 || (float) $budgetAmount > 99999999.99) {
            $errors[] = 'Enter a valid budget amount between 0 and 99,999,999.99.';
        }
        $date = DateTime::createFromFormat('!Y-m-d', $deadlineDate);
        if ($date === false || $date->format('Y-m-d') !== $deadlineDate) {
            $errors[] = 'Enter a valid project deadline.';
        }
        if (!is_array($submittedSkillIds)) {
            $errors[] = 'Select one or more required skills.';
        } else {
            foreach ($submittedSkillIds as $submittedSkillId) {
                $skillId = filter_var($submittedSkillId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($skillId === false) {
                    $errors[] = 'One or more selected skills are invalid.';
                    break;
                }
                $selectedSkillIds[] = (int) $skillId;
            }
            $selectedSkillIds = array_values(array_unique($selectedSkillIds));
            if ($selectedSkillIds === []) {
                $errors[] = 'Select at least one required skill.';
            }
        }

        if ($errors === []) {
            $placeholders = implode(',', array_fill(0, count($selectedSkillIds), '?'));
            $validSkillsStatement = $pdo->prepare(
                'SELECT `Skill_ID` FROM `AI_SKILL` WHERE `Skill_ID` IN (' . $placeholders . ')'
            );
            $validSkillsStatement->execute($selectedSkillIds);
            if (count($validSkillsStatement->fetchAll()) !== count($selectedSkillIds)) {
                $errors[] = 'One or more selected skills are no longer available.';
            }
        }

        if ($errors === []) {
            try {
                $pdo->beginTransaction();
                $projectStatement = $pdo->prepare(
                    'INSERT INTO `PROJECT`
                        (`Client_ID`, `Project_Title`, `Description`, `Budget_Amount`, `Deadline_Date`)
                     VALUES
                        (:client_id, :project_title, :description, :budget_amount, :deadline_date)'
                );
                $projectStatement->execute([
                    'client_id' => $clientId,
                    'project_title' => $projectTitle,
                    'description' => $description !== '' ? $description : null,
                    'budget_amount' => number_format((float) $budgetAmount, 2, '.', ''),
                    'deadline_date' => $deadlineDate,
                ]);
                $projectId = (int) $pdo->lastInsertId();

                $requirementStatement = $pdo->prepare(
                    'INSERT INTO `PROJECT_REQUIREMENT`
                        (`Project_ID`, `Skill_ID`, `Required_Level`, `Is_Mandatory`)
                     VALUES
                        (:project_id, :skill_id, :required_level, :is_mandatory)'
                );
                foreach ($selectedSkillIds as $skillId) {
                    $requirementStatement->execute([
                        'project_id' => $projectId,
                        'skill_id' => $skillId,
                        'required_level' => 'Beginner',
                        'is_mandatory' => 1,
                    ]);
                }

                $pdo->commit();
                $_SESSION['flash_message'] = 'Your project has been posted.';
                $_SESSION['flash_type'] = 'success';
                header('Location: /mintora/client/dashboard.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Client project creation failed: ' . $exception->getMessage());
                $errors[] = 'The project could not be saved. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="mb-4">
            <h1 class="h2 mb-1">Post a project</h1>
            <p class="text-secondary mb-0">Describe the work and choose the AI skills required.</p>
        </div>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>

        <form method="post" action="/mintora/client/post_project.php" class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['client_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label for="project_title" class="form-label">Project title</label>
                    <input type="text" class="form-control" id="project_title" name="project_title" maxlength="180" required
                           value="<?= htmlspecialchars($projectTitle, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="5"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="budget_amount" class="form-label">Budget amount</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" id="budget_amount" name="budget_amount" min="0" max="99999999.99" step="0.01" required
                                   value="<?= htmlspecialchars($budgetAmount, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="deadline_date" class="form-label">Deadline</label>
                        <input type="date" class="form-control" id="deadline_date" name="deadline_date" required
                               value="<?= htmlspecialchars($deadlineDate, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <fieldset class="mb-4">
                    <legend class="form-label fs-6">Required AI skills</legend>
                    <?php if ($skills === []): ?>
                        <p class="text-secondary mb-0">No AI skills are available yet.</p>
                    <?php else: ?>
                        <div class="row g-2">
                            <?php foreach ($skills as $skill): ?>
                                <?php $skillId = (int) $skill['Skill_ID']; ?>
                                <div class="col-md-6">
                                    <div class="form-check border rounded p-3 ps-5 h-100">
                                        <input class="form-check-input" type="checkbox" name="skill_ids[]" id="skill_<?= htmlspecialchars((string) $skillId, ENT_QUOTES, 'UTF-8') ?>"
                                               value="<?= htmlspecialchars((string) $skillId, ENT_QUOTES, 'UTF-8') ?>"
                                               <?= in_array($skillId, $selectedSkillIds, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="skill_<?= htmlspecialchars((string) $skillId, ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="fw-semibold"><?= htmlspecialchars($skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="d-block small text-secondary"><?= htmlspecialchars($skill['AI_Category'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </fieldset>
                <p class="small text-secondary">Selected skills are saved as mandatory requirements at Beginner level.</p>
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-primary">Post project</button>
                    <a class="btn btn-outline-secondary" href="/mintora/client/dashboard.php">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
