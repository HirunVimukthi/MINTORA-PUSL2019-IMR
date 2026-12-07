<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$domains = [
    [
        'name' => 'Machine Learning',
        'description' => 'Build predictive models, recommendation engines, and decision systems that turn data into action.',
        'icon' => 'cpu',
    ],
    [
        'name' => 'Deep Learning',
        'description' => 'Create and fine-tune neural networks for complex recognition, forecasting, and automation.',
        'icon' => 'diagram-3',
    ],
    [
        'name' => 'Natural Language Processing',
        'description' => 'Make language useful with chatbots, search, translation, summarization, and text analytics.',
        'icon' => 'chat-square-text',
    ],
    [
        'name' => 'Computer Vision',
        'description' => 'Extract insight from images and video with detection, classification, and visual inspection.',
        'icon' => 'eye',
    ],
    [
        'name' => 'Generative AI',
        'description' => 'Ship practical generative workflows for content, code, copilots, and retrieval-augmented apps.',
        'icon' => 'stars',
    ],
    [
        'name' => 'Data Analytics',
        'description' => 'Transform raw information into reliable dashboards, experiments, and business-ready insight.',
        'icon' => 'bar-chart-line',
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
$domainUrl = $isLoggedIn ? $dashboardUrl : '/mintora/auth/login.php';
if ($userRole === 'Freelancer') {
    $domainUrl = '/mintora/freelancer/browse_projects.php';
} elseif ($userRole === 'Client') {
    $domainUrl = '/mintora/client/post_project.php';
} elseif ($userRole === 'Admin') {
    $domainUrl = '/mintora/admin/dashboard.php';
} elseif ($userRole === 'Manager') {
    $domainUrl = '/mintora/manager/dashboard.php';
}
$quickActionsByRole = [
    'Admin' => [
        ['Manage Users', '/mintora/admin/manage_users.php', 'people'],
        ['Review Disputes', '/mintora/admin/disputes.php', 'exclamation-triangle'],
    ],
    'Freelancer' => [
        ['Browse Projects', '/mintora/freelancer/browse_projects.php', 'search'],
        ['My Proposals', '/mintora/freelancer/my_proposals.php', 'file-earmark-text'],
    ],
    'Client' => [
        ['Post a Project', '/mintora/client/post_project.php', 'plus-square'],
        ['Manage Proposals', '/mintora/client/manage_proposals.php', 'people'],
    ],
    'Manager' => [
        ['Revenue Reports', '/mintora/manager/reports.php', 'bar-chart-line'],
    ],
];
$quickActions = $isLoggedIn
    ? ($quickActionsByRole[$userRole] ?? [])
    : [
        ['Sign In', '/mintora/auth/login.php', 'box-arrow-in-right'],
        ['Create Account', '/mintora/auth/register.php', 'person-plus'],
    ];
?>

<style>
    .mintora-hero h1,
    .mintora-hero h2 {
        color: #FFFFFF;
    }
    .mintora-hero p {
        color: rgba(255, 255, 255, 0.84);
    }
    .domain-pill {
        color: #FFFFFF;
        background: rgba(255,255,255,0.14);
        border: 1px solid rgba(255,255,255,0.28);
        backdrop-filter: blur(8px);
    }
    .domain-icon {
        width: 2.75rem;
        height: 2.75rem;
        color: #4338ca;
        background: #eef2ff;
        font-size: 1.25rem;
    }
</style>

<section class="mintora-hero text-white rounded-4 shadow-lg p-4 p-md-5 mb-4">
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
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 py-3 px-4">
        <div>
            <?php if ($isLoggedIn): ?>
                <p class="small text-uppercase fw-semibold text-primary mb-1">Quick actions</p>
                <h2 class="h5 mb-0">Welcome, <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></h2>
            <?php else: ?>
                <p class="small text-uppercase fw-semibold text-primary mb-1">Quick actions</p>
                <h2 class="h5 mb-0">Find your next opportunity with MINTORA</h2>
            <?php endif; ?>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($quickActions as [$actionLabel, $actionUrl, $actionIcon]): ?>
                <a href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary">
                    <i class="bi bi-<?= htmlspecialchars($actionIcon, ENT_QUOTES, 'UTF-8') ?> me-1" aria-hidden="true"></i><?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="row row-cols-2 row-cols-lg-4 g-3 mb-5" aria-label="Live platform statistics">
    <?php foreach ([
        'open_projects' => ['Open Projects', 'folder2-open', 'blue'],
        'ai_freelancers' => ['AI Freelancers', 'people-fill', 'indigo'],
        'ai_services' => ['AI Services', 'briefcase-fill', 'green'],
        'ai_skills' => ['AI Skills', 'lightbulb-fill', 'amber'],
    ] as $statKey => [$statLabel, $statIcon, $statTone]): ?>
        <div class="col">
            <div class="card kpi-card h-100">
                <div class="card-body">
                    <div class="kpi-icon kpi-icon-<?= htmlspecialchars($statTone, ENT_QUOTES, 'UTF-8') ?> mb-3">
                        <i class="bi bi-<?= htmlspecialchars($statIcon, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    </div>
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
            <article class="card card-hover h-100 position-relative">
                <div class="card-body p-4">
                    <span class="domain-icon rounded-3 d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="bi bi-<?= htmlspecialchars($domain['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    </span>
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
