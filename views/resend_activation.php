<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - A form to send the activation link again, keeping the email the person just typed.
 *
 * Independent thought and direction:
 * - I added this after sign-in refused an account that had never received the first email.
 * - The sender is the studio address I configured, Gmail on my machine and Brevo on Railway.
 */
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect(ask_home_for_role());
}
$authNotice = ask_take_notice();
$pageTitle = 'Activate your account';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Sign in', 'url' => BASE_URL . 'views/login.php'],
    ['label' => 'Activate', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/resend_activation_action.php" method="post" data-ajax-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Activate your account</h1>
        <?php if ($authNotice): ?>
            <p class="auth-notice auth-notice-<?= e($authNotice['type']) ?>" role="status"><?= e($authNotice['message']) ?></p>
        <?php endif; ?>
        <p class="muted">Open the link we emailed you. If it expired or never arrived, send a new one.</p>
        <label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e(ask_old('email')) ?>"></label>
        <button class="btn btn-primary btn-block" type="submit">Send activation link</button>
        <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/login.php">Back to sign in</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
