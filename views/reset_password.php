<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare reset page: the token from the email, the new password, and the confirmation.
 *
 * Independent thought and direction:
 * - The CrownCare reset flow was repurposed and kept. You set a new password from the link in the email.
 * - I tried it on the live site. The mail did not arrive, so I deleted that test customer and moved sending onto Brevo.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/CustomerClass.php';

if (is_logged_in()) {
    redirect(ask_home_for_role());
}

$token = trim((string) ($_GET['token'] ?? ask_old('token')));
$resetRow = $token !== '' ? (new CustomerClass())->findValidPasswordReset($token) : false;

$pageTitle = 'Reset password';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Sign in', 'url' => BASE_URL . 'views/login.php'],
    ['label' => 'Reset password', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php if (!$resetRow): ?>
        <div class="panel form-stack">
            <h1 class="h2">Link expired</h1>
            <p class="muted">This reset link is invalid or has expired.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>views/forgot_password.php">Request a new link</a>
            <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/login.php">Back to sign in</a></p>
        </div>
    <?php else: ?>
        <form class="panel form-stack" action="<?= BASE_URL ?>actions/reset_password_action.php" method="post" data-ajax-form data-reset-form data-account-email="<?= e($resetRow['customer_email']) ?>" data-account-name="<?= e($resetRow['customer_name']) ?>">
            <?= ask_csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <h1 class="h2">Choose a new password</h1>
            <p class="muted">For <?= e($resetRow['customer_email']) ?></p>
            <label>New password
                <input type="password" name="password" required minlength="10" autocomplete="new-password" data-password>
                <span class="hint" data-password-rules>At least 10 characters, with an uppercase letter, a lowercase letter, and a number.</span>
            </label>
            <label>Confirm password<input type="password" name="password_confirm" required autocomplete="new-password" data-password-confirm></label>
            <button class="btn btn-primary btn-block" type="submit">Save new password</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
