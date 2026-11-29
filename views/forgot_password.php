<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect(ask_home_for_role());
}
$pageTitle = 'Forgot password';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Sign in', 'url' => BASE_URL . 'views/login.php'],
    ['label' => 'Forgot password', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/forgot_password_action.php" method="post" data-ajax-form data-forgot-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Forgot password</h1>
        <p class="muted">Enter the email for your account. If it matches, we’ll send a reset link.</p>
        <label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e(ask_old('email')) ?>"></label>
        <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
        <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/login.php">Back to sign in</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
