<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect(ask_home_for_role());
}
$next = (string) ($_GET['next'] ?? '');
if ($next !== '' && strpos($next, BASE_URL) === 0) {
    $_SESSION['redirect_after_login'] = $next;
}
// Keep activation / register feedback on the page — the corner popup disappears too quickly to read.
$authNotice = ask_take_notice();
$pendingLogin = $_SESSION['pending_login'] ?? null;
$loginEmail = ask_old('email', is_array($pendingLogin) ? (string) ($pendingLogin['email'] ?? '') : '');
$loginPassword = is_array($pendingLogin) ? (string) ($pendingLogin['password'] ?? '') : '';
$pageTitle = 'Sign in';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Sign in', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/login_action.php" method="post" data-ajax-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Sign in</h1>
        <?php if ($authNotice): ?>
            <p class="auth-notice auth-notice-<?= e($authNotice['type']) ?>" role="status"><?= e($authNotice['message']) ?></p>
        <?php endif; ?>
        <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e($loginEmail) ?>"></label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password" value="<?= e($loginPassword) ?>">
            <span class="hint"><a class="text-link" href="<?= BASE_URL ?>views/forgot_password.php">Forgot password?</a></span>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        <?php require __DIR__ . '/partials/google_auth_button.php'; ?>
        <p class="hint">Don't have an account? <a class="text-link" href="<?= BASE_URL ?>views/register.php">Create an account</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
