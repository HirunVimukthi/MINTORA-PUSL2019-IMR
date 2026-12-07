<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$domains = [
    [
        'name' => 'Machine Learning',
        'description' => 'Build predictive models, recommendation engines, and decision systems that turn data into action.',
        'icon' => 'M12 3v4m0 10v4M3 12h4m10 0h4M5.64 5.64l2.83 2.83m7.06 7.06 2.83 2.83m0-12.72-2.83 2.83m-7.06 7.06-2.83 2.83M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z',
    ],
    [
        'name' => 'Deep Learning',
        'description' => 'Create and fine-tune neural networks for complex recognition, forecasting, and automation.',
        'icon' => 'M12 3 4 7l8 4 8-4-8-4Zm-8 9 8 4 8-4M4 17l8 4 8-4',
    ],
    [
        'name' => 'Natural Language Processing',
        'description' => 'Make language useful with chatbots, search, translation, summarization, and text analytics.',
        'icon' => 'M4 5h16v11H9l-5 4V5Zm4 4h8m-8 4h5',
    ],
    [
        'name' => 'Computer Vision',
        'description' => 'Extract insight from images and video with detection, classification, and visual inspection.',
        'icon' => 'M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Zm9.5-3a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z',
    ],
    [
        'name' => 'Generative AI',
        'description' => 'Ship practical generative workflows for content, code, copilots, and retrieval-augmented apps.',
        'icon' => 'm12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Zm7 12 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z',
    ],
    [
        'name' => 'Data Analytics',
        'description' => 'Transform raw information into reliable dashboards, experiments, and business-ready insight.',
        'icon' => 'M4 19V9m5 10V5m5 14v-7m5 7V3M2 19h20',
    ],
];

$domainNames = array_column($domains, 'name');
$statistics = [
    'open_projects' => 0,
    'ai_freelancers' => 0,
    'ai_services' => 0,
    'ai_skills' => 0,
];
$domainCounts = array_fill_keys($domainNames, 0);

if ($pdo !== null) {
    try {
        $statisticsQuery = $pdo->query(
            'SELECT
                (SELECT COUNT(*) FROM `PROJECT` WHERE `Project_Status` = \'Open\') AS `Open_Projects`,
                (SELECT COUNT(*) FROM `FREELANCER` AS f
                 INNER JOIN `USER` AS u ON u.`User_ID` = f.`Freelancer_ID`
                 WHERE u.`Account_Status` = \'Active\') AS `AI_Freelancers`,
                (SELECT COUNT(*) FROM `AI_SERVICE` WHERE `Is_Active` = 1) AS `AI_Services`,
                (SELECT COUNT(*) FROM `AI_SKILL`) AS `AI_Skills`'
        );
        $statisticsRow = $statisticsQuery->fetch();
        if (is_array($statisticsRow)) {
            $statistics = [
                'open_projects' => (int) $statisticsRow['Open_Projects'],
                'ai_freelancers' => (int) $statisticsRow['AI_Freelancers'],
                'ai_services' => (int) $statisticsRow['AI_Services'],
                'ai_skills' => (int) $statisticsRow['AI_Skills'],
            ];
        }

        $domainCountQuery = $pdo->query(
            'SELECT `AI_Category`, COUNT(*) AS `Skill_Count`
             FROM `AI_SKILL`
             GROUP BY `AI_Category`'
        );
        foreach ($domainCountQuery->fetchAll() as $domainCountRow) {
            if (isset($domainCounts[$domainCountRow['AI_Category']])) {
                $domainCounts[$domainCountRow['AI_Category']] = (int) $domainCountRow['Skill_Count'];
            }
        }
    } catch (PDOException $exception) {
        error_log('Homepage statistics query failed: ' . $exception->getMessage());
        $statistics = array_fill_keys(array_keys($statistics), 0);
        $domainCounts = array_fill_keys($domainNames, 0);
    }
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $isLoggedIn ? (string) ($_SESSION['user_role'] ?? '') : '';
$fullName = $isLoggedIn ? (string) ($_SESSION['full_name'] ?? 'User') : '';
$dashboardUrls = [
    'Freelancer' => '/mintora/freelancer/dashboard.php',
    'Client' => '/mintora/client/dashboard.php',
    'Admin' => '/mintora/admin/dashboard.php',
    'Manager' => '/mintora/manager/dashboard.php',
];
$dashboardUrl = $dashboardUrls[$userRole] ?? '/mintora/index.php';
$domainUrl = '/mintora/auth/register.php';
if ($userRole === 'Freelancer') {
    $domainUrl = '/mintora/freelancer/browse_projects.php';
} elseif ($userRole === 'Client') {
    $domainUrl = '/mintora/client/post_project.php';
} elseif ($userRole === 'Admin') {
    $domainUrl = '/mintora/admin/dashboard.php';
} elseif ($userRole === 'Manager') {
    $domainUrl = '/mintora/manager/dashboard.php';
}
?>

<style>
    .hero-panel {
        background:
            radial-gradient(ellipse at 10% 5%, rgba(99, 102, 241, 0.35), transparent 42%),
            linear-gradient(135deg, #111827 0%, #312e81 58%, #4338ca 100%);
    }
    .domain-pill {
        color: #FFFFFF;
        background: rgba(255,255,255,0.14);
        border: 1px solid rgba(255,255,255,0.24);
        backdrop-filter: blur(8px);
    }
    .domain-card {
        transition: transform 180ms ease, box-shadow 180ms ease;
    }
    .domain-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 1rem 2rem rgba(17, 24, 39, 0.12) !important;
    }
    .domain-icon {
        width: 2.75rem;
        height: 2.75rem;
        color: #4338ca;
        background: #eef2ff;
    }
</style>

<section class="hero-panel text-white rounded-4 shadow-lg p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge rounded-pill text-bg-light text-primary mb-3">AI Projects &amp; Services Marketplace</span>
            <h1 class="display-5 fw-bold mb-3">Build the future with MINTORA</h1>
            <p class="lead mb-4">
                Connect with skilled AI professionals or discover clients, proposals, and services across the
                complete artificial intelligence ecosystem.
            </p>
            <?php if ($isLoggedIn): ?>
                <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-lg me-2 mb-2">Go to Dashboard</a>
                <?php if ($userRole === 'Freelancer'): ?>
                    <a href="/mintora/freelancer/browse_projects.php" class="btn btn-outline-light btn-lg mb-2">Browse Projects</a>
                <?php elseif ($userRole === 'Client'): ?>
                    <a href="/mintora/client/post_project.php" class="btn btn-outline-light btn-lg mb-2">Post a Project</a>
                <?php else: ?>
                    <a href="#domains" class="btn btn-outline-light btn-lg mb-2">Explore AI Domains</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/mintora/auth/login.php" class="btn btn-primary btn-lg me-2 mb-2">Sign In</a>
                <a href="/mintora/auth/register.php" class="btn btn-outline-light btn-lg mb-2">Create Account</a>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="rounded-4 p-4" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.2);">
                <h2 class="h5">Six AI domains</h2>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <?php foreach ($domains as $domain): ?>
                        <span class="badge rounded-pill domain-pill"><?= htmlspecialchars($domain['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 p-4">
        <div>
            <?php if ($isLoggedIn): ?>
                <h2 class="h4 mb-1">Welcome, <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="text-secondary mb-0">Signed in as <strong><?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?></strong></p>
            <?php else: ?>
                <h2 class="h4 mb-1">Welcome to MINTORA</h2>
                <p class="text-secondary mb-0">Find your next opportunity in the AI ecosystem.</p>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($isLoggedIn): ?>
                <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">Go to Dashboard</a>
                <?php if ($userRole === 'Freelancer'): ?>
                    <a href="/mintora/freelancer/browse_projects.php" class="btn btn-outline-primary">Browse Projects</a>
                <?php elseif ($userRole === 'Client'): ?>
                    <a href="/mintora/client/post_project.php" class="btn btn-outline-primary">Post a Project</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="/mintora/auth/login.php" class="btn btn-primary">Sign In</a>
                <a href="/mintora/auth/register.php" class="btn btn-outline-primary">Create Account</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="row row-cols-2 row-cols-lg-4 g-3 mb-5" aria-label="Live platform statistics">
    <?php foreach ([
        'open_projects' => 'Open Projects',
        'ai_freelancers' => 'AI Freelancers',
        'ai_services' => 'AI Services',
        'ai_skills' => 'AI Skills',
    ] as $statKey => $statLabel): ?>
        <div class="col">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-secondary small fw-semibold text-uppercase mb-2"><?= htmlspecialchars($statLabel, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="h2 fw-bold mb-0"><?= htmlspecialchars(number_format($statistics[$statKey]), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-3">
    <div>
        <h2 class="h3 fw-bold mb-1">Explore AI domains</h2>
        <p class="text-secondary mb-0">Find the expertise and opportunities to move your next idea forward.</p>
    </div>
</div>
<section class="row g-3 mb-4" id="domains" aria-label="Artificial intelligence domains">
    <?php foreach ($domains as $domain): ?>
        <div class="col-sm-6 col-lg-4">
            <article class="card domain-card h-100 border-0 shadow-sm position-relative">
                <div class="card-body p-4">
                    <div class="domain-icon rounded-3 d-inline-flex align-items-center justify-content-center mb-3">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor"
                             stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="<?= htmlspecialchars($domain['icon'], ENT_QUOTES, 'UTF-8') ?>"></path>
                        </svg>
                    </div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <h3 class="h5 fw-bold mb-0"><?= htmlspecialchars($domain['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <span class="badge rounded-pill text-bg-light text-primary">
                            <?= htmlspecialchars(number_format($domainCounts[$domain['name']]), ENT_QUOTES, 'UTF-8') ?>
                            <?= htmlspecialchars($domainCounts[$domain['name']] === 1 ? 'skill' : 'skills', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <p class="text-secondary mb-0"><?= htmlspecialchars($domain['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="<?= htmlspecialchars($domainUrl, ENT_QUOTES, 'UTF-8') ?>" class="stretched-link"
                       aria-label="<?= htmlspecialchars('Explore ' . $domain['name'], ENT_QUOTES, 'UTF-8') ?>"></a>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
