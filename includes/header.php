<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$loggedIn = isset($_SESSION['user_id']);
$fullName = $loggedIn ? ($_SESSION['full_name'] ?? 'User') : '';
$userRole = $loggedIn ? ($_SESSION['user_role'] ?? '') : '';
$currentPage = $_SERVER['PHP_SELF'] ?? '';

// Role-specific navigation links are kept in one place for consistent rendering.
$roleLinks = [
    'Freelancer' => [
        'Dashboard' => '/mintora/freelancer/dashboard.php',
        'Browse Projects' => '/mintora/freelancer/browse_projects.php',
        'My Proposals' => '/mintora/freelancer/my_proposals.php',
    ],
    'Client' => [
        'Dashboard' => '/mintora/client/dashboard.php',
        'Post Project' => '/mintora/client/post_project.php',
        'Manage Proposals' => '/mintora/client/manage_proposals.php',
    ],
    'Admin' => [
        'Dashboard' => '/mintora/admin/dashboard.php',
        'Manage Users' => '/mintora/admin/manage_users.php',
        'Disputes' => '/mintora/admin/disputes.php',
    ],
    'Manager' => [
        'Dashboard' => '/mintora/manager/dashboard.php',
        'Analytics & Reports' => '/mintora/manager/reports.php',
    ],
];

$visibleLinks = $loggedIn ? ($roleLinks[$userRole] ?? []) : [];
$navIcons = [
    'Dashboard' => 'bi-speedometer2',
    'Browse Projects' => 'bi-search',
    'My Proposals' => 'bi-file-earmark-text',
    'Post Project' => 'bi-plus-square',
    'Manage Proposals' => 'bi-people',
    'Manage Users' => 'bi-people',
    'Disputes' => 'bi-exclamation-triangle',
    'Analytics & Reports' => 'bi-bar-chart-line',
];
$isActive = static function (string $path) use ($currentPage): bool {
    return str_replace('\\', '/', $currentPage) === str_replace('\\', '/', $path)
        || substr(str_replace('\\', '/', $currentPage), -strlen($path)) === $path;
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MINTORA</title>
    <link rel="icon" type="image/png" href="/mintora/assets/img/mintora-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/mintora/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-mintora shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-inline-flex align-items-center gap-2" href="/mintora/index.php">
            <img src="/mintora/assets/img/mintora-logo.png" alt="MINTORA" height="32" class="rounded-2">
            MINTORA
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('/mintora/index.php') ? ' active' : '' ?>"
                       <?= $isActive('/mintora/index.php') ? 'aria-current="page"' : '' ?>
                       href="/mintora/index.php"><i class="bi bi-house me-1" aria-hidden="true"></i>Home</a>
                </li>
                <?php foreach ($visibleLinks as $label => $path): ?>
                    <?php $navIcon = $navIcons[$label] ?? 'bi-circle'; ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $isActive($path) ? ' active' : '' ?>"
                           <?= $isActive($path) ? 'aria-current="page"' : '' ?>
                           href="<?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?>"><i class="bi <?= htmlspecialchars($navIcon, ENT_QUOTES, 'UTF-8') ?> me-1" aria-hidden="true"></i><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="ms-auto d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <?php if ($loggedIn): ?>
                    <span class="text-white fw-semibold"><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white border border-white border-opacity-25"><?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?></span>
                    <a class="btn btn-outline-light btn-sm" href="/mintora/auth/logout.php"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Logout</a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm" href="/mintora/auth/login.php"><i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Login</a>
                    <a class="btn btn-primary btn-sm" href="/mintora/auth/register.php"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="mintora-main py-4">
    <div class="container">
    <?php if (!empty($_SESSION['flash_message'])): ?>
        <?php
        $flashType = $_SESSION['flash_type'] ?? 'info';
        $allowedTypes = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'];
        if (!in_array($flashType, $allowedTypes, true)) {
            $flashType = 'info';
        }
        ?>
        <div class="alert alert-<?= htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['flash_message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        ?>
    <?php endif; ?>
