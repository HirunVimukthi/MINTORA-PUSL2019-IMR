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

$roles = ['Freelancer', 'Client', 'Admin', 'Manager'];
$roleFilter = '';
if (isset($_GET['role']) && is_string($_GET['role']) && in_array($_GET['role'], $roles, true)) {
    $roleFilter = $_GET['role'];
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedRole = $_POST['role_filter'] ?? '';
    if (is_string($postedRole) && in_array($postedRole, $roles, true)) {
        $roleFilter = $postedRole;
    } else {
        $roleFilter = '';
    }

    $postedToken = $_POST['csrf_token'] ?? '';
    $rawUserId = $_POST['user_id'] ?? '';

    if (!is_string($postedToken) || !hash_equals($_SESSION['admin_csrf_token'], $postedToken)) {
        $_SESSION['flash_message'] = 'Your session token was invalid. Please try again.';
        $_SESSION['flash_type'] = 'danger';
    } elseif (!is_string($rawUserId) || !ctype_digit($rawUserId) || (int) $rawUserId < 1) {
        $_SESSION['flash_message'] = 'Please select a valid user.';
        $_SESSION['flash_type'] = 'danger';
    } elseif ($pdo === null) {
        $_SESSION['flash_message'] = 'Database connection is currently unavailable.';
        $_SESSION['flash_type'] = 'danger';
    } else {
        try {
            $userId = (int) $rawUserId;
            $findUser = $pdo->prepare('SELECT `Account_Status` FROM `USER` WHERE `User_ID` = :user_id LIMIT 1');
            $findUser->execute(['user_id' => $userId]);
            $currentStatus = $findUser->fetchColumn();

            if ($currentStatus === false) {
                $_SESSION['flash_message'] = 'User not found.';
                $_SESSION['flash_type'] = 'warning';
            } else {
                $nextStatus = $currentStatus === 'Active' ? 'Suspended' : 'Active';
                if ($userId === (int) $_SESSION['user_id'] && $nextStatus === 'Suspended') {
                    $_SESSION['flash_message'] = 'You cannot suspend your own admin account.';
                    $_SESSION['flash_type'] = 'danger';
                } else {
                    $updateUser = $pdo->prepare(
                        'UPDATE `USER`
                         SET `Account_Status` = :new_status
                         WHERE `User_ID` = :user_id AND `Account_Status` = :current_status'
                    );
                    $updateUser->execute([
                        'new_status' => $nextStatus,
                        'user_id' => $userId,
                        'current_status' => $currentStatus,
                    ]);
                    $_SESSION['flash_message'] = $updateUser->rowCount() === 1
                        ? 'User account status updated.'
                        : 'The account status changed before your update. Refresh and try again.';
                    $_SESSION['flash_type'] = $updateUser->rowCount() === 1 ? 'success' : 'warning';
                }
            }
        } catch (PDOException $exception) {
            $_SESSION['flash_message'] = 'Unable to update the user account status.';
            $_SESSION['flash_type'] = 'danger';
        }
    }

    $redirect = '/mintora/admin/manage_users.php';
    if ($roleFilter !== '') {
        $redirect .= '?' . http_build_query(['role' => $roleFilter]);
    }
    header('Location: ' . $redirect);
    exit;
}

$users = [];
$dataError = '';
if ($pdo === null) {
    $dataError = 'Database connection is currently unavailable.';
} else {
    try {
        $sql = 'SELECT `User_ID`, `Full_Name`, `Email`, `User_Role`, `Account_Status`, `Created_At` FROM `USER`';
        $parameters = [];
        if ($roleFilter !== '') {
            $sql .= ' WHERE `User_Role` = :role';
            $parameters['role'] = $roleFilter;
        }
        $sql .= ' ORDER BY `Created_At` DESC, `User_ID` DESC';
        $usersStatement = $pdo->prepare($sql);
        $usersStatement->execute($parameters);
        $users = $usersStatement->fetchAll();
    } catch (PDOException $exception) {
        $dataError = 'Unable to load user accounts.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <p class="small text-uppercase fw-semibold text-primary mb-1">Administration</p>
        <h1 class="h2 fw-bold mb-1">Manage users</h1>
        <p class="text-secondary mb-0">Review account roles and active status.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/mintora/admin/dashboard.php"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to dashboard</a>
</section>

<?php if ($dataError !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($dataError, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="/mintora/admin/manage_users.php" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label for="role" class="form-label">Filter by role</label>
                <select id="role" name="role" class="form-select">
                    <option value="">All roles</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $roleFilter === $role ? 'selected' : '' ?>>
                            <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Apply filter</button>
        </form>
    </div>
</section>

<section class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col">Joined</th>
                    <th scope="col" class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <div class="py-2">
                                <i class="bi bi-people fs-3 text-secondary" aria-hidden="true"></i>
                                <p class="fw-semibold mb-1">No users found</p>
                                <p class="small text-secondary mb-0">Try changing the role filter to see more accounts.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $isSelf = (int) $user['User_ID'] === (int) $_SESSION['user_id'];
                        $isActive = $user['Account_Status'] === 'Active';
                        $badgeClass = match ($user['Account_Status']) {
                            'Active' => 'text-bg-success',
                            'Suspended' => 'text-bg-danger',
                            default => 'text-bg-secondary',
                        };
                        $roleBadgeClass = match ($user['User_Role']) {
                            'Admin' => 'badge-soft-primary',
                            'Manager' => 'badge-soft-indigo',
                            'Freelancer' => 'badge-soft-success',
                            'Client' => 'badge-soft-secondary',
                            default => 'badge-soft-secondary',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars((string) $user['Full_Name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $user['Email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= htmlspecialchars($roleBadgeClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $user['User_Role'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="badge <?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $user['Account_Status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-nowrap text-muted small"><?= htmlspecialchars(date('M d, Y', (int) strtotime((string) $user['Created_At'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                <form method="post" action="/mintora/admin/manage_users.php" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="user_id" value="<?= htmlspecialchars((string) $user['User_ID'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="role_filter" value="<?= htmlspecialchars($roleFilter, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                        <?= $isSelf && $isActive ? 'disabled title="You cannot suspend your own account"' : '' ?>>
                                        <?= $isActive ? 'Suspend' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>