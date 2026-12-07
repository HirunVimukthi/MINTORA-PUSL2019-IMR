<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'Manager') {
    $_SESSION['flash_message'] = 'Access denied. Please sign in with a Manager account.';
    $_SESSION['flash_type'] = 'danger';
    header('Location: /mintora/auth/login.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

/**
 * Format numeric monetary amounts consistently.
 */
function formatLkr(float $amount): string
{
    return 'LKR ' . number_format($amount, 2);
}

$managerProfile = null;
$revenueRows = [];
$topFreelancers = [];
$categoryDemand = [];
$dataError = '';

$totalTransactions = 0;
$totalGrossRevenue = 0.0;
$totalPlatformFee = 0.0;
$totalNetPayout = 0.0;

if ($pdo === null) {
    $dataError = 'Database connection is currently unavailable. Please verify local MySQL service status.';
} else {
    try {
        $managerStmt = $pdo->prepare(
            'SELECT `Division`, `Report_Scope`
             FROM `MANAGER`
             WHERE `Manager_ID` = :manager_id
             LIMIT 1'
        );
        $managerStmt->execute(['manager_id' => (int) $_SESSION['user_id']]);
        $managerProfile = $managerStmt->fetch() ?: null;

        $revenueStmt = $pdo->query(
            'SELECT `Revenue_Month`, `Revenue_Year`, `Revenue_Month_Num`, `Payment_Method`,
                    `Completed_Transactions`, `Gross_Revenue`, `Total_Platform_Fee`, `Total_Net_Payout`
             FROM `vw_platform_revenue`
             ORDER BY `Revenue_Month` DESC, `Gross_Revenue` DESC'
        );
        $revenueRows = $revenueStmt->fetchAll();

        foreach ($revenueRows as $row) {
            $totalTransactions += (int) $row['Completed_Transactions'];
            $totalGrossRevenue += (float) $row['Gross_Revenue'];
            $totalPlatformFee += (float) $row['Total_Platform_Fee'];
            $totalNetPayout += (float) $row['Total_Net_Payout'];
        }

        $freelancerStmt = $pdo->query(
            'SELECT `Freelancer_ID`, `Freelancer_Name`, `Account_Status`, `Avg_Rating`,
                    `Completed_Projects`, `Total_Net_Earnings`, `Performance_Rank`
             FROM `vw_top_freelancers`
             ORDER BY `Completed_Projects` DESC, `Total_Net_Earnings` DESC, `Avg_Rating` DESC, `Freelancer_Name` ASC'
        );
        $topFreelancers = $freelancerStmt->fetchAll();

        $demandStmt = $pdo->query(
            'SELECT `Skill_ID`, `Skill_Name`, `AI_Category`, `Project_Demand`,
                    `Avg_Project_Budget`, `Total_Project_Budget`
             FROM `vw_category_demand`
             ORDER BY `Project_Demand` DESC, `Avg_Project_Budget` DESC, `Skill_Name` ASC'
        );
        $categoryDemand = $demandStmt->fetchAll();
    } catch (PDOException $exception) {
        $dataError = 'Unable to load analytics data from the database. Please ensure Wave 1 SQL views are installed.';
    }
}

$avgTransactionValue = $totalTransactions > 0 ? ($totalGrossRevenue / $totalTransactions) : 0.0;
$commissionRatePct = $totalGrossRevenue > 0 ? (($totalPlatformFee / $totalGrossRevenue) * 100) : 0.0;
$payoutSharePct = $totalGrossRevenue > 0 ? (($totalNetPayout / $totalGrossRevenue) * 100) : 0.0;

$maxDemand = 0;
foreach ($categoryDemand as $skillRow) {
    $demandVal = (int) $skillRow['Project_Demand'];
    if ($demandVal > $maxDemand) {
        $maxDemand = $demandVal;
    }
}

$categoryColors = [
    'Machine Learning' => 'bg-primary',
    'Data Analytics' => 'bg-info',
    'Natural Language Processing' => 'bg-indigo',
    'Computer Vision' => 'bg-success',
    'Deep Learning' => 'bg-warning',
    'Generative AI' => 'bg-danger',
];
?>

<style>
    .mgr-card {
        border: 1px solid rgba(17, 24, 39, 0.06);
        border-radius: 0.85rem;
        box-shadow: 0 4px 18px rgba(17, 24, 39, 0.05);
        background-color: #ffffff;
    }
    .kpi-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .bg-indigo {
        background-color: #4338ca !important;
        color: #ffffff !important;
    }
    .demand-track {
        height: 10px;
        border-radius: 999px;
        background-color: #e9eef6;
        overflow: hidden;
    }
    .demand-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.3s ease;
    }
    .table-mgr thead th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #4b5563;
        background-color: #f8fafc;
        border-bottom-width: 1px;
    }
</style>

<section class="mintora-hero text-white rounded-4 shadow-sm p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-white text-dark fw-semibold">Manager Analytics Module</span>
                <?php if ($managerProfile !== null && !empty($managerProfile['Division'])): ?>
                    <span class="badge bg-white bg-opacity-25 text-white border border-white border-opacity-25">
                        <?= htmlspecialchars((string) $managerProfile['Division'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="h2 fw-bold mb-2">Executive Platform Overview</h1>
            <p class="mb-0 text-white text-opacity-75">
                Welcome back, <?= htmlspecialchars((string) ($_SESSION['full_name'] ?? 'Manager'), ENT_QUOTES, 'UTF-8') ?>.
                <?php if ($managerProfile !== null && !empty($managerProfile['Report_Scope'])): ?>
                    <?= htmlspecialchars((string) $managerProfile['Report_Scope'], ENT_QUOTES, 'UTF-8') ?>
                <?php else: ?>
                    Monitor completed transaction revenue, 10% platform commissions, freelancer delivery rankings, and AI skill demand.
                <?php endif; ?>
            </p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="/mintora/manager/reports.php" class="btn btn-light text-dark fw-semibold px-4 py-2 d-inline-flex align-items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h11A1.5 1.5 0 0 1 15 2.5v11a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 1 13.5v-11zM2.5 2a.5.5 0 0 0-.5.5v11a.5.5 0 0 0 .5.5h11a.5.5 0 0 0 .5-.5v-11a.5.5 0 0 0-.5-.5h-11z"/>
                    <path d="M4 11.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5v-1zm3-3a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v4a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5v-4zm3-3a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5v-7z"/>
                </svg>
                Open Financial Reports
            </a>
        </div>
    </div>
</section>

<?php if ($dataError !== ''): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
        </svg>
        <span><?= htmlspecialchars($dataError, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>

<!-- Executive KPI Cards -->
<section class="row g-3 mb-4" aria-label="Executive financial KPIs">
    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold text-uppercase mb-1">Gross Volume</p>
                        <h2 class="h3 fw-bold mb-0 text-dark"><?= htmlspecialchars(formatLkr($totalGrossRevenue), ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <span class="kpi-icon-box bg-primary bg-opacity-10 text-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M1.5 2A1.5 1.5 0 0 0 0 3.5v2h6a.5.5 0 0 1 .5.5c0 .253.08.644.306.958.207.288.557.542 1.194.542.637 0 .987-.254 1.194-.542.226-.314.306-.705.306-.958a.5.5 0 0 1 .5-.5h6v-2A1.5 1.5 0 0 0 14.5 2h-13z"/>
                            <path d="M16 6.5h-5.551a2.678 2.678 0 0 1-.443 1.042C9.613 8.088 8.963 8.5 8 8.5c-.963 0-1.613-.412-2.006-.958A2.679 2.679 0 0 1 5.551 6.5H0v6A1.5 1.5 0 0 0 1.5 14h13a1.5 1.5 0 0 0 1.5-1.5v-6z"/>
                        </svg>
                    </span>
                </div>
                <p class="small text-secondary mb-0">
                    Avg. <?= htmlspecialchars(formatLkr($avgTransactionValue), ENT_QUOTES, 'UTF-8') ?> per completed payment
                </p>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold text-uppercase mb-1">Platform Commission</p>
                        <h2 class="h3 fw-bold mb-0 text-success"><?= htmlspecialchars(formatLkr($totalPlatformFee), ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <span class="kpi-icon-box bg-success bg-opacity-10 text-success">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M0 0h1v15h15v1H0V0Zm14.817 3.113a.5.5 0 0 1 .07.704l-4.5 5.5a.5.5 0 0 1-.74.037L7.06 6.767l-3.656 5.027a.5.5 0 0 1-.808-.588l4-5.5a.5.5 0 0 1 .758-.06l2.609 2.61 4.15-5.073a.5.5 0 0 1 .704-.07Z"/>
                        </svg>
                    </span>
                </div>
                <p class="small text-secondary mb-0">
                    <?= number_format($commissionRatePct, 1) ?>% fee share on completed volume
                </p>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold text-uppercase mb-1">Net Freelancer Payout</p>
                        <h2 class="h3 fw-bold mb-0 text-dark"><?= htmlspecialchars(formatLkr($totalNetPayout), ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <span class="kpi-icon-box bg-info bg-opacity-10 text-info">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M1 3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1H1zm7 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>
                            <path d="M0 5a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1V5zm3 0a2 2 0 0 1-2 2v4a2 2 0 0 1 2 2h10a2 2 0 0 1 2-2V7a2 2 0 0 1-2-2H3z"/>
                        </svg>
                    </span>
                </div>
                <p class="small text-secondary mb-0">
                    <?= number_format($payoutSharePct, 1) ?>% disbursed to AI talent
                </p>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <p class="text-secondary small fw-semibold text-uppercase mb-1">Completed Transactions</p>
                        <h2 class="h3 fw-bold mb-0 text-dark"><?= number_format($totalTransactions) ?></h2>
                    </div>
                    <span class="kpi-icon-box bg-warning bg-opacity-10 text-warning">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
                        </svg>
                    </span>
                </div>
                <p class="small text-secondary mb-0">
                    Settled payments from <?= count($revenueRows) ?> method-month cohorts
                </p>
            </div>
        </div>
    </div>
</section>

<!-- AI Skill Category Demand & Revenue Breakdown -->
<section class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card mgr-card h-100">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h5 fw-bold mb-0">AI Skill Category Demand</h2>
                    <p class="small text-secondary mb-0">Project demand and average budgets from <code>vw_category_demand</code></p>
                </div>
                <span class="badge text-bg-light border text-dark"><?= count($categoryDemand) ?> Skills</span>
            </div>
            <div class="card-body p-4">
                <?php if (empty($categoryDemand)): ?>
                    <div class="alert alert-light border text-secondary mb-0">
                        No AI skill demand records are currently available.
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($categoryDemand as $skill): ?>
                            <?php
                            $demandCount = (int) $skill['Project_Demand'];
                            $avgBudget = (float) $skill['Avg_Project_Budget'];
                            $barWidth = $maxDemand > 0 ? round(($demandCount / $maxDemand) * 100, 1) : 0;
                            $barClass = $categoryColors[$skill['AI_Category']] ?? 'bg-primary';
                            ?>
                            <div>
                                <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1">
                                    <div class="text-truncate">
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars((string) $skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="badge rounded-pill text-bg-light border text-secondary ms-1">
                                            <?= htmlspecialchars((string) $skill['AI_Category'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                    <div class="text-nowrap small">
                                        <span class="fw-semibold text-dark"><?= $demandCount ?> <?= $demandCount === 1 ? 'project' : 'projects' ?></span>
                                        <span class="text-secondary ms-2">Avg <?= htmlspecialchars(formatLkr($avgBudget), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </div>
                                <div class="demand-track" role="progressbar"
                                     aria-label="<?= htmlspecialchars((string) $skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?>"
                                     aria-valuenow="<?= $demandCount ?>" aria-valuemin="0" aria-valuemax="<?= max(1, $maxDemand) ?>">
                                    <div class="demand-fill <?= htmlspecialchars($barClass, ENT_QUOTES, 'UTF-8') ?>"
                                         style="width: <?= $barWidth ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mgr-card h-100">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h5 fw-bold mb-0">Revenue by Month &amp; Method</h2>
                    <p class="small text-secondary mb-0">Completed payment breakdown from <code>vw_platform_revenue</code></p>
                </div>
                <a href="/mintora/manager/reports.php" class="btn btn-sm btn-outline-primary">Filter by Date</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($revenueRows)): ?>
                    <div class="p-4">
                        <div class="alert alert-light border text-secondary mb-0">
                            No completed platform revenue transactions have been recorded yet.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0 table-mgr small">
                            <thead>
                                <tr>
                                    <th class="ps-4 text-nowrap">Month</th>
                                    <th class="text-nowrap">Method</th>
                                    <th class="text-end text-nowrap">Tx</th>
                                    <th class="text-end text-nowrap">Gross</th>
                                    <th class="text-end text-nowrap">10% Fee</th>
                                    <th class="text-end pe-4 text-nowrap">Net Payout</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($revenueRows as $rev): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold text-nowrap"><?= htmlspecialchars((string) $rev['Revenue_Month'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-nowrap">
                                            <span class="badge text-bg-light border text-dark">
                                                <?= htmlspecialchars((string) $rev['Payment_Method'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap"><?= (int) $rev['Completed_Transactions'] ?></td>
                                        <td class="text-end fw-semibold text-nowrap"><?= htmlspecialchars(formatLkr((float) $rev['Gross_Revenue']), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end text-success text-nowrap"><?= htmlspecialchars(formatLkr((float) $rev['Total_Platform_Fee']), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end pe-4 text-nowrap"><?= htmlspecialchars(formatLkr((float) $rev['Total_Net_Payout']), ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td class="ps-4 text-nowrap" colspan="2">Total Completed</td>
                                    <td class="text-end text-nowrap"><?= number_format($totalTransactions) ?></td>
                                    <td class="text-end text-nowrap"><?= htmlspecialchars(formatLkr($totalGrossRevenue), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-end text-success text-nowrap"><?= htmlspecialchars(formatLkr($totalPlatformFee), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-end pe-4 text-nowrap"><?= htmlspecialchars(formatLkr($totalNetPayout), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Top Freelancers Performance Table -->
<section class="card mgr-card">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h2 class="h5 fw-bold mb-0">Top Freelancers Leaderboard</h2>
            <p class="small text-secondary mb-0">Ranked by completed projects, net earnings, and rating from <code>vw_top_freelancers</code></p>
        </div>
        <span class="badge text-bg-primary"><?= count($topFreelancers) ?> Freelancers</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($topFreelancers)): ?>
            <div class="p-4">
                <div class="alert alert-light border text-secondary mb-0">
                    No freelancer performance records were found.
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-mgr">
                    <thead>
                        <tr>
                            <th class="ps-4">Rank</th>
                            <th>Freelancer Name</th>
                            <th>Status</th>
                            <th class="text-end">Average Rating</th>
                            <th class="text-end">Completed Projects</th>
                            <th class="text-end pe-4">Total Net Earnings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topFreelancers as $freelancer): ?>
                            <?php
                            $rank = (int) $freelancer['Performance_Rank'];
                            $status = (string) $freelancer['Account_Status'];
                            $statusClass = $status === 'Active' ? 'text-bg-success' : ($status === 'Suspended' ? 'text-bg-danger' : 'text-bg-warning');
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge <?= $rank <= 3 ? 'text-bg-primary' : 'text-bg-light border text-dark' ?>">
                                        #<?= $rank ?>
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark">
                                    <?= htmlspecialchars((string) $freelancer['Freelancer_Name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <span class="badge <?= $statusClass ?>">
                                        <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <span class="d-inline-flex align-items-center gap-1 fw-semibold">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="#f59e0b" viewBox="0 0 16 16" aria-hidden="true">
                                            <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z"/>
                                        </svg>
                                        <?= number_format((float) $freelancer['Avg_Rating'], 2) ?> / 5.00
                                    </span>
                                </td>
                                <td class="text-end fw-semibold"><?= (int) $freelancer['Completed_Projects'] ?></td>
                                <td class="text-end pe-4 fw-bold text-dark">
                                    <?= htmlspecialchars(formatLkr((float) $freelancer['Total_Net_Earnings']), ENT_QUOTES, 'UTF-8') ?>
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
