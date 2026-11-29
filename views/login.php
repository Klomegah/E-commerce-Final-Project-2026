<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect(ask_home_for_role());
}
$pageTitle = 'Sign in';
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/login_action.php" method="post" data-ajax-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Sign in</h1>
        <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e(ask_old('email')) ?>"></label>
        <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
        <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/register.php">Create an account</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
