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
$profile = null;
$skills = [];
$availableSkills = [];
$completedCount = 0;
$netEarnings = '0.00';
$notice = '';
$errorMessage = '';

if (!isset($_SESSION['freelancer_csrf_token'])) {
    $_SESSION['freelancer_csrf_token'] = bin2hex(random_bytes(32));
}

$postedToken = $_POST['csrf_token'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (!is_string($postedToken) || !hash_equals($_SESSION['freelancer_csrf_token'], $postedToken))) {
    $errorMessage = 'Your form session has expired. Please try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo !== null) {
    $action = $_POST['skill_action'] ?? '';
    $rawSkillId = $_POST['skill_id'] ?? null;
    $skillId = is_scalar($rawSkillId)
        ? filter_var((string) $rawSkillId, FILTER_VALIDATE_INT)
        : false;

    if ($skillId === false || $skillId < 1) {
        $errorMessage = 'Please select a valid AI skill.';
    } elseif ($action === 'add') {
        $proficiency = $_POST['proficiency_level'] ?? '';
        $validProficiencies = ['Beginner', 'Intermediate', 'Advanced', 'Expert'];
        $rawYearsUsed = $_POST['years_used'] ?? null;
        $yearsUsed = is_scalar($rawYearsUsed)
            ? filter_var((string) $rawYearsUsed, FILTER_VALIDATE_INT)
            : false;

        if (!in_array($proficiency, $validProficiencies, true)) {
            $errorMessage = 'Please select a valid proficiency level.';
        } elseif ($yearsUsed === false || $yearsUsed < 0) {
            $errorMessage = 'Years used must be a non-negative whole number.';
        } else {
            try {
                $existingSkill = $pdo->prepare(
                    'SELECT `Skill_ID` FROM `FREELANCER_SKILL`
                     WHERE `Freelancer_ID` = ? AND `Skill_ID` = ?'
                );
                $existingSkill->execute([$freelancerId, $skillId]);

                if ($existingSkill->fetch()) {
                    $errorMessage = 'That skill is already in your profile.';
                } else {
                    $addSkill = $pdo->prepare(
                        'INSERT INTO `FREELANCER_SKILL`
                            (`Freelancer_ID`, `Skill_ID`, `Proficiency_Level`, `Years_Used`)
                         VALUES (?, ?, ?, ?)'
                    );
                    $addSkill->execute([$freelancerId, $skillId, $proficiency, $yearsUsed]);
                    $notice = 'AI skill added to your profile.';
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $errorMessage = 'Unable to update your skills right now.';
            }
        }
    } elseif ($action === 'remove') {
        try {
            $removeSkill = $pdo->prepare(
                'DELETE FROM `FREELANCER_SKILL`
                 WHERE `Freelancer_ID` = ? AND `Skill_ID` = ?'
            );
            $removeSkill->execute([$freelancerId, $skillId]);
            $notice = $removeSkill->rowCount() > 0
                ? 'AI skill removed from your profile.'
                : 'That skill is not in your profile.';
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errorMessage = 'Unable to update your skills right now.';
        }
    } else {
        $errorMessage = 'Invalid skill action.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errorMessage = 'Database connection is unavailable.';
}

if ($pdo === null) {
    $errorMessage = 'Database connection is unavailable.';
} else {
    try {
        $profileQuery = $pdo->prepare(
            'SELECT u.`Full_Name`, u.`Email`, u.`Phone`, f.`Bio`, f.`Hourly_Rate`,
                    f.`Experience_Years`, f.`Portfolio_URL`, f.`Avg_Rating`
             FROM `USER` AS u
             INNER JOIN `FREELANCER` AS f ON f.`Freelancer_ID` = u.`User_ID`
             WHERE u.`User_ID` = ?'
        );
        $profileQuery->execute([$freelancerId]);
        $profile = $profileQuery->fetch();

        $kpiQuery = $pdo->prepare(
            'SELECT fn_get_freelancer_completed_count(?) AS `Completed_Count`,
                    fn_calculate_net_earnings(?) AS `Net_Earnings`'
        );
        $kpiQuery->execute([$freelancerId, $freelancerId]);
        $kpis = $kpiQuery->fetch();
        if ($kpis) {
            $completedCount = (int) $kpis['Completed_Count'];
            $netEarnings = (string) $kpis['Net_Earnings'];
        }

        $skillsQuery = $pdo->prepare(
            'SELECT s.`Skill_ID`, s.`Skill_Name`, s.`AI_Category`,
                    fs.`Proficiency_Level`, fs.`Years_Used`
             FROM `FREELANCER_SKILL` AS fs
             INNER JOIN `AI_SKILL` AS s ON s.`Skill_ID` = fs.`Skill_ID`
             WHERE fs.`Freelancer_ID` = ?
             ORDER BY s.`Skill_Name`'
        );
        $skillsQuery->execute([$freelancerId]);
        $skills = $skillsQuery->fetchAll();

        $availableSkillsQuery = $pdo->prepare(
            'SELECT s.`Skill_ID`, s.`Skill_Name`
             FROM `AI_SKILL` AS s
             LEFT JOIN `FREELANCER_SKILL` AS fs
                ON fs.`Skill_ID` = s.`Skill_ID` AND fs.`Freelancer_ID` = ?
             WHERE fs.`Skill_ID` IS NULL
             ORDER BY s.`Skill_Name`'
        );
        $availableSkillsQuery->execute([$freelancerId]);
        $availableSkills = $availableSkillsQuery->fetchAll();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $errorMessage = 'Unable to load your freelancer dashboard right now.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Freelancer Dashboard</h1>
        <p class="text-secondary mb-0">Your profile, performance, and AI skills.</p>
    </div>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-success" role="alert"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($errorMessage !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($profile): ?>
    <section class="card border-0 shadow-sm mb-4" aria-labelledby="profile-heading">
        <div class="card-body p-4">
            <h2 class="h4" id="profile-heading"><?= htmlspecialchars($profile['Full_Name'], ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <span class="text-secondary">Email</span>
                    <div><?= htmlspecialchars($profile['Email'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-6">
                    <span class="text-secondary">Phone</span>
                    <div><?= htmlspecialchars($profile['Phone'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-6">
                    <span class="text-secondary">Hourly rate</span>
                    <div><?= $profile['Hourly_Rate'] === null ? 'Not set' : '$' . htmlspecialchars((string) $profile['Hourly_Rate'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-6">
                    <span class="text-secondary">Experience</span>
                    <div><?= htmlspecialchars((string) $profile['Experience_Years'], ENT_QUOTES, 'UTF-8') ?> years</div>
                </div>
                <div class="col-md-6">
                    <span class="text-secondary">Average rating</span>
                    <div><?= htmlspecialchars((string) $profile['Avg_Rating'], ENT_QUOTES, 'UTF-8') ?> / 5</div>
                </div>
                <div class="col-md-6">
                    <span class="text-secondary">Portfolio</span>
                    <div>
                        <?php if (!empty($profile['Portfolio_URL'])): ?>
                        <?php
                        $portfolioUrl = (string) $profile['Portfolio_URL'];
                        $portfolioScheme = strtolower((string) parse_url($portfolioUrl, PHP_URL_SCHEME));
                        ?>
                        <?php if (in_array($portfolioScheme, ['http', 'https'], true)): ?>
                            <a href="<?= htmlspecialchars($portfolioUrl, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($portfolioUrl, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <?= htmlspecialchars($portfolioUrl, ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                        <?php else: ?>
                            Not provided
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-12">
                    <span class="text-secondary">Bio</span>
                    <p class="mb-0"><?= nl2br(htmlspecialchars($profile['Bio'] ?? 'No bio added yet.', ENT_QUOTES, 'UTF-8')) ?></p>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary">Completed projects</div>
                    <div class="display-6 fw-semibold"><?= htmlspecialchars((string) $completedCount, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary">Net earnings</div>
                    <div class="display-6 fw-semibold">$<?= htmlspecialchars($netEarnings, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
    </div>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="skills-heading">
        <div class="card-body p-4">
            <h2 class="h4 mb-3" id="skills-heading">Your AI skills</h2>
            <?php if ($skills): ?>
                <div class="table-responsive mb-4">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr>
                            <th scope="col">Skill</th>
                            <th scope="col">Category</th>
                            <th scope="col">Proficiency</th>
                            <th scope="col">Years used</th>
                            <th scope="col"><span class="visually-hidden">Action</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($skills as $skill): ?>
                            <tr>
                                <td><?= htmlspecialchars($skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($skill['AI_Category'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($skill['Proficiency_Level'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) $skill['Years_Used'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <form method="post" action="dashboard.php">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['freelancer_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="skill_action" value="remove">
                                        <input type="hidden" name="skill_id" value="<?= htmlspecialchars((string) $skill['Skill_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-secondary">Add your AI skills to help clients find your profile.</p>
            <?php endif; ?>

            <?php if ($availableSkills): ?>
                <form method="post" action="dashboard.php" class="row g-3 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['freelancer_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="skill_action" value="add">
                    <div class="col-md-4">
                        <label for="skill_id" class="form-label">AI skill</label>
                        <select class="form-select" id="skill_id" name="skill_id" required>
                            <option value="">Choose a skill</option>
                            <?php foreach ($availableSkills as $skill): ?>
                                <option value="<?= htmlspecialchars((string) $skill['Skill_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="proficiency_level" class="form-label">Proficiency</label>
                        <select class="form-select" id="proficiency_level" name="proficiency_level" required>
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                            <option value="Expert">Expert</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="years_used" class="form-label">Years used</label>
                        <input class="form-control" type="number" id="years_used" name="years_used" min="0" step="1" value="0" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Add skill</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="text-secondary mb-0">All available AI skills are already in your profile.</p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
