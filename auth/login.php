<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/header.php';

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errorMessage = 'Email and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif ($pdo === null) {
        $errorMessage = 'Database connection is unavailable.';
    } else {
        $statement = $pdo->prepare(
            'SELECT `User_ID`, `Full_Name`, `Email`, `Password_Hash`, `User_Role`, `Account_Status`
             FROM `USER`
             WHERE `Email` = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['Password_Hash'])) {
            $errorMessage = 'Invalid email or password.';
        } elseif ($user['Account_Status'] !== 'Active') {
            $errorMessage = 'Your account is not active.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['User_ID'];
            $_SESSION['full_name'] = $user['Full_Name'];
            $_SESSION['user_role'] = $user['User_Role'];
            header('Location: /mintora/index.php');
            exit;
        }
    }
}
?>

<div class="row justify-content-center auth-layout">
    <div class="col-12 col-xl-10">
        <div class="card auth-card border-0 shadow-lg">
            <div class="row g-0">
                <section class="col-lg-5 auth-brand-panel">
                    <div class="auth-brand-content">
                        <img src="/mintora/assets/img/mintora-logo.png" alt="MINTORA" class="auth-brand-logo mb-4">
                        <p class="text-uppercase small fw-semibold auth-brand-eyebrow">AI talent marketplace</p>
                        <h2 class="h3 text-white mb-3">Ideas to impact, powered by AI.</h2>
                        <p class="auth-brand-intro mb-4">A trusted space to connect AI talent, clients, and teams.</p>
                        <ul class="auth-highlight-list">
                            <li><i class="bi bi-stars" aria-hidden="true"></i><span>Discover work across six AI domains.</span></li>
                            <li><i class="bi bi-wallet2" aria-hidden="true"></i><span>Track automated commissions and payments.</span></li>
                            <li><i class="bi bi-people" aria-hidden="true"></i><span>Purpose-built Client, Freelancer, Manager, and Admin portals.</span></li>
                        </ul>
                    </div>
                </section>
                <section class="col-lg-7 auth-form-panel">
                    <div class="auth-form-content">
                        <h1 class="h3 mb-2">Sign in to MINTORA</h1>
                        <p class="text-secondary mb-4">Welcome back. Enter your details to continue.</p>
                        <?php if ($errorMessage !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                        <form method="post" action="/mintora/auth/login.php">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button type="button" class="btn btn-outline-secondary auth-password-toggle"
                                            data-password-toggle="password" aria-label="Show password" title="Show password">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                        <p class="text-center mt-3 mb-0">
                            New to MINTORA?
                            <a href="/mintora/auth/register.php">Create an account</a>
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const passwordInput = document.getElementById(toggle.dataset.passwordToggle);
        const icon = toggle.querySelector('i');

        toggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            toggle.setAttribute('title', showPassword ? 'Hide password' : 'Show password');
            icon.classList.toggle('bi-eye', !showPassword);
            icon.classList.toggle('bi-eye-slash', showPassword);
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
