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
function formatReportLkr(float $amount): string
{
    return 'LKR ' . number_format($amount, 2);
}

$monthNames = [
    0 => 'All Months',
    1 => 'January',
    2 => 'February',
    3 => 'March',
    4 => 'April',
    5 => 'May',
    6 => 'June',
    7 => 'July',
    8 => 'August',
    9 => 'September',
    10 => 'October',
    11 => 'November',
    12 => 'December',
];

$availableYears = [2025, 2026, (int) date('Y')];
$defaultYear = 2025;
$managerProfile = null;
$reportRows = [];
$categoryDemand = [];
$dataError = '';
$filterNotice = '';

if ($pdo !== null) {
    try {
        $yearStmt = $pdo->query(
            "SELECT DISTINCT YEAR(`Paid_At`) AS `Payment_Year`
             FROM `PAYMENT`
             WHERE `Payment_Status` = 'Completed'
             ORDER BY `Payment_Year` DESC"
        );
        $dbYears = array_map('intval', $yearStmt->fetchAll(PDO::FETCH_COLUMN));
        if (!empty($dbYears)) {
            $defaultYear = $dbYears[0];
            $availableYears = array_values(array_unique(array_merge($dbYears, $availableYears)));
        }
    } catch (PDOException $exception) {
        // Fallback to preset year list when payment year lookup fails.
    }
}

rsort($availableYears);
$availableYears = array_values(array_unique($availableYears));

$selectedYear = $defaultYear;
$selectedMonth = 0;

if (isset($_GET['year'])) {
    $rawYear = trim((string) $_GET['year']);
    if ($rawYear !== '' && ctype_digit($rawYear)) {
        $parsedYear = (int) $rawYear;
        if ($parsedYear >= 2000 && $parsedYear <= 2100) {
            $selectedYear = $parsedYear;
            if (!in_array($selectedYear, $availableYears, true)) {
                $availableYears[] = $selectedYear;
                rsort($availableYears);
            }
        } else {
            $filterNotice = 'Invalid year parameter supplied; reverted to default year.';
        }
    } else {
        $filterNotice = 'Invalid year parameter supplied; reverted to default year.';
    }
}

if (isset($_GET['month'])) {
    $rawMonth = trim((string) $_GET['month']);
    if ($rawMonth !== '' && ctype_digit($rawMonth)) {
        $parsedMonth = (int) $rawMonth;
        if ($parsedMonth >= 0 && $parsedMonth <= 12) {
            $selectedMonth = $parsedMonth;
        } else {
            $filterNotice = trim($filterNotice . ' Invalid month parameter supplied; reverted to All Months.');
        }
    } else {
        $filterNotice = trim($filterNotice . ' Invalid month parameter supplied; reverted to All Months.');
    }
}

$totalTransactions = 0;
$totalGrossRevenue = 0.0;
$totalPlatformCommission = 0.0;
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

        $spStmt = $pdo->prepare('CALL sp_monthly_revenue_report(?, ?)');
        $spStmt->execute([$selectedYear, $selectedMonth]);
        $reportRows = $spStmt->fetchAll();
        while ($spStmt->nextRowset()) {
            // Drain extra MySQL stored procedure status result sets cleanly.
        }
        $spStmt->closeCursor();

        foreach ($reportRows as $row) {
            $totalTransactions += (int) $row['Transaction_Count'];
            $totalGrossRevenue += (float) $row['Gross_Revenue'];
            $totalPlatformCommission += (float) $row['Platform_Commission'];
            $totalNetPayout += (float) $row['Net_Freelancer_Payout'];
        }

        $demandStmt = $pdo->query(
            'SELECT `Skill_ID`, `Skill_Name`, `AI_Category`, `Project_Demand`, `Avg_Project_Budget`
             FROM `vw_category_demand`
             ORDER BY `Project_Demand` DESC, `Avg_Project_Budget` DESC, `Skill_Name` ASC'
        );
        $categoryDemand = $demandStmt->fetchAll();
    } catch (PDOException $exception) {
        $dataError = 'Unable to execute financial report query. Please ensure stored procedure sp_monthly_revenue_report is installed.';
    }
}

$selectedMonthLabel = $monthNames[$selectedMonth] ?? 'All Months';
$generatedAt = date('Y-m-d H:i:s');
?>

<style>
    .mgr-card {
        border: 1px solid rgba(17, 24, 39, 0.06);
        border-radius: 0.85rem;
        box-shadow: 0 4px 18px rgba(17, 24, 39, 0.05);
        background-color: #ffffff;
    }
    .table-mgr thead th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #4b5563;
        background-color: #f8fafc;
        border-bottom-width: 1px;
    }
    @media print {
        body {
            background: #ffffff !important;
            color: #111827 !important;
        }
        .navbar,
        footer,
        .no-print,
        .alert-dismissible {
            display: none !important;
        }
        main.container {
            max-width: 100% !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .mgr-card {
            box-shadow: none !important;
            border: 1px solid #d1d5db !important;
            break-inside: avoid;
        }
    }
</style>

<!-- Print-Only Executive Document Header -->
<section class="d-none d-print-block border-bottom pb-3 mb-4">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <div class="small text-uppercase fw-bold text-secondary">MINTORA AI Freelancing Platform</div>
            <h1 class="h3 fw-bold mb-1">Financial Revenue &amp; AI Skill Demand Report</h1>
            <p class="mb-0 text-secondary">
                Period: <strong><?= $selectedYear ?></strong> &mdash;
                <strong><?= htmlspecialchars($selectedMonthLabel, ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
        </div>
        <div class="text-end small text-secondary">
            <div>Generated: <?= htmlspecialchars($generatedAt, ENT_QUOTES, 'UTF-8') ?></div>
            <div>Prepared by: <?= htmlspecialchars((string) ($_SESSION['full_name'] ?? 'Manager'), ENT_QUOTES, 'UTF-8') ?></div>
            <?php if ($managerProfile !== null && !empty($managerProfile['Division'])): ?>
                <div>Division: <?= htmlspecialchars((string) $managerProfile['Division'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Screen Header -->
<section class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <div class="small text-uppercase fw-semibold text-primary mb-1">Manager Analytics &amp; Reporting</div>
        <h1 class="h2 fw-bold mb-1">Monthly Financial Reports</h1>
        <p class="text-secondary mb-0">
            Powered by <code>sp_monthly_revenue_report(<?= $selectedYear ?>, <?= $selectedMonth ?>)</code> and <code>vw_category_demand</code>.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="/mintora/manager/dashboard.php" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
            </svg>
            Dashboard
        </a>
        <button type="button" onclick="window.print()" class="btn btn-dark d-inline-flex align-items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                <path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/>
            </svg>
            Print Report
        </button>
    </div>
</section>

<!-- GET Filter Form -->
<section class="card mgr-card mb-4 no-print">
    <div class="card-body p-4">
        <form method="get" action="/mintora/manager/reports.php" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-4 col-lg-3">
                <label for="year" class="form-label fw-semibold">Report Year</label>
                <select id="year" name="year" class="form-select">
                    <?php foreach ($availableYears as $yearOption): ?>
                        <option value="<?= $yearOption ?>" <?= $selectedYear === $yearOption ? 'selected' : '' ?>>
                            <?= $yearOption ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <label for="month" class="form-label fw-semibold">Report Month</label>
                <select id="month" name="month" class="form-select">
                    <?php foreach ($monthNames as $monthValue => $monthLabel): ?>
                        <option value="<?= $monthValue ?>" <?= $selectedMonth === $monthValue ? 'selected' : '' ?>>
                            <?= htmlspecialchars($monthLabel, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-6 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary px-4">Apply Filter</button>
                <a href="/mintora/manager/reports.php" class="btn btn-outline-secondary">Reset Filter</a>
            </div>
        </form>
    </div>
</section>

<?php if ($filterNotice !== ''): ?>
    <div class="alert alert-warning mb-4 no-print" role="alert">
        <?= htmlspecialchars($filterNotice, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if ($dataError !== ''): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <?= htmlspecialchars($dataError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- Filtered Financial Summary KPIs -->
<section class="row g-3 mb-4" aria-label="Filtered financial summary">
    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <p class="text-secondary small fw-semibold text-uppercase mb-1">Transaction Count</p>
                <h2 class="h3 fw-bold mb-1"><?= number_format($totalTransactions) ?></h2>
                <p class="small text-secondary mb-0">
                    <?= $selectedYear ?> &middot; <?= htmlspecialchars($selectedMonthLabel, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <p class="text-secondary small fw-semibold text-uppercase mb-1">Gross Revenue</p>
                <h2 class="h3 fw-bold mb-1 text-dark"><?= htmlspecialchars(formatReportLkr($totalGrossRevenue), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="small text-secondary mb-0">Completed payments volume</p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <p class="text-secondary small fw-semibold text-uppercase mb-1">10% Platform Commission</p>
                <h2 class="h3 fw-bold mb-1 text-success"><?= htmlspecialchars(formatReportLkr($totalPlatformCommission), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="small text-secondary mb-0">Platform fee revenue</p>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card mgr-card h-100">
            <div class="card-body p-4">
                <p class="text-secondary small fw-semibold text-uppercase mb-1">Net Freelancer Payout</p>
                <h2 class="h3 fw-bold mb-1 text-dark"><?= htmlspecialchars(formatReportLkr($totalNetPayout), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="small text-secondary mb-0">90% net freelancer share</p>
            </div>
        </div>
    </div>
</section>

<!-- Monthly Financial Breakdown Table -->
<section class="card mgr-card mb-4">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h5 fw-bold mb-0">Monthly Revenue Breakdown</h2>
            <p class="small text-secondary mb-0">
                Showing completed transactions for <strong><?= $selectedYear ?></strong>
                (<?= htmlspecialchars($selectedMonthLabel, ENT_QUOTES, 'UTF-8') ?>)
            </p>
        </div>
        <span class="badge text-bg-light border text-dark"><?= count($reportRows) ?> <?= count($reportRows) === 1 ? 'Month' : 'Months' ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($reportRows)): ?>
            <div class="p-4">
                <div class="alert alert-info mb-0" role="status">
                    No completed payment records found for <strong><?= $selectedYear ?></strong>
                    (<strong><?= htmlspecialchars($selectedMonthLabel, ENT_QUOTES, 'UTF-8') ?></strong>).
                    Try selecting another period or click <strong>Reset Filter</strong>.
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-mgr">
                    <thead>
                        <tr>
                            <th class="ps-4">Year</th>
                            <th>Month</th>
                            <th class="text-end">Transaction Count</th>
                            <th class="text-end">Gross Revenue</th>
                            <th class="text-end">10% Platform Commission</th>
                            <th class="text-end pe-4">Net Freelancer Payout</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportRows as $row): ?>
                            <tr>
                                <td class="ps-4"><?= (int) $row['Report_Year'] ?></td>
                                <td class="fw-semibold">
                                    <?= htmlspecialchars((string) $row['Month_Name'], ENT_QUOTES, 'UTF-8') ?>
                                    <span class="text-secondary small">(<?= str_pad((string) ((int) $row['Report_Month']), 2, '0', STR_PAD_LEFT) ?>)</span>
                                </td>
                                <td class="text-end"><?= number_format((int) $row['Transaction_Count']) ?></td>
                                <td class="text-end fw-semibold"><?= htmlspecialchars(formatReportLkr((float) $row['Gross_Revenue']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end text-success fw-semibold"><?= htmlspecialchars(formatReportLkr((float) $row['Platform_Commission']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end pe-4 fw-semibold"><?= htmlspecialchars(formatReportLkr((float) $row['Net_Freelancer_Payout']), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td class="ps-4" colspan="2">Total for Selected Period</td>
                            <td class="text-end"><?= number_format($totalTransactions) ?></td>
                            <td class="text-end"><?= htmlspecialchars(formatReportLkr($totalGrossRevenue), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end text-success"><?= htmlspecialchars(formatReportLkr($totalPlatformCommission), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end pe-4"><?= htmlspecialchars(formatReportLkr($totalNetPayout), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- AI Skill Demand Summary -->
<section class="card mgr-card">
    <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h5 fw-bold mb-0">AI Skill Demand Summary</h2>
            <p class="small text-secondary mb-0">Marketplace demand and average budget across AI specialties from <code>vw_category_demand</code></p>
        </div>
        <span class="badge text-bg-light border text-dark"><?= count($categoryDemand) ?> Skills</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($categoryDemand)): ?>
            <div class="p-4">
                <div class="alert alert-light border text-secondary mb-0">
                    No AI skill demand records are available.
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-mgr">
                    <thead>
                        <tr>
                            <th class="ps-4">AI Skill</th>
                            <th>AI Category</th>
                            <th class="text-end">Project Demand</th>
                            <th class="text-end pe-4">Average Project Budget</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categoryDemand as $skill): ?>
                            <tr>
                                <td class="ps-4 fw-semibold text-dark"><?= htmlspecialchars((string) $skill['Skill_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge text-bg-light border text-dark">
                                        <?= htmlspecialchars((string) $skill['AI_Category'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="text-end fw-semibold"><?= number_format((int) $skill['Project_Demand']) ?></td>
                                <td class="text-end pe-4"><?= htmlspecialchars(formatReportLkr((float) $skill['Avg_Project_Budget']), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
