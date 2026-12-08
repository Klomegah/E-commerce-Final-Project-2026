<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect(ask_home_for_role());
}
$pageTitle = 'Resend activation';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Sign in', 'url' => BASE_URL . 'views/login.php'],
    ['label' => 'Resend activation', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/resend_activation_action.php" method="post" data-ajax-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Resend activation</h1>
        <p class="muted">Enter the email you used to register. We will send a new activation link if the account is still waiting.</p>
        <label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e(ask_old('email')) ?>"></label>
        <button class="btn btn-primary btn-block" type="submit">Send activation link</button>
        <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/login.php">Back to sign in</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
