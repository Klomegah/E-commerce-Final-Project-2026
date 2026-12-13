<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare sign-in page: email, password, the error highlight, and the link to reset.
 *
 * Independent thought and direction:
 * - The CrownCare login page was repurposed and kept. If you have not opened the activation email yet, you get sent to resend the link instead of being signed in.
 * - I tested this on localhost and on the live site, including the morning the activation mail never arrived.
 * - Google sign-in sits on this page because I created the OAuth client. The keys stay in google_config.php.
 */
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
unset($_SESSION['pending_login']);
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
        <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e(ask_old('email')) ?>"></label>
        <label>Password
            <input type="password" name="password" required autocomplete="current-password">
            <span class="hint"><a class="text-link" href="<?= BASE_URL ?>views/forgot_password.php">Forgot password?</a></span>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        <?php require __DIR__ . '/partials/google_auth_button.php'; ?>
        <p class="hint">Don't have an account? <a class="text-link" href="<?= BASE_URL ?>views/register.php">Create an account</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
