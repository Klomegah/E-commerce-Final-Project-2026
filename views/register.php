<?php
require_once __DIR__ . '/../core/core.php';
if (is_logged_in()) {
    redirect(ask_home_for_role());
}
$pageTitle = 'Create account';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Create account', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/register_action.php" method="post" data-ajax-form data-register-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Create an account</h1>
        <label>Full name<input name="name" required minlength="2" maxlength="100" autocomplete="name" value="<?= e(ask_old('name')) ?>"></label>
        <label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e(ask_old('email')) ?>"></label>
        <div class="form-2">
            <label>Phone<input type="tel" name="phone" required placeholder="024 123 4567" autocomplete="tel" value="<?= e(ask_old('phone')) ?>"></label>
            <label>Country
                <select name="country" required autocomplete="country-name">
                    <option value="">Select country</option>
                    <?php foreach (ask_countries() as $c): ?>
                        <option value="<?= e($c) ?>" <?= ask_old('country') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Password
            <input type="password" name="password" required minlength="8" autocomplete="new-password" data-password>
            <span class="hint" data-password-rules>At least 8 characters, with a letter and a number.</span>
        </label>
        <label>Confirm password<input type="password" name="password_confirm" required autocomplete="new-password" data-password-confirm></label>
        <label class="check">
            <input type="checkbox" name="marketing_opt_in" value="1" <?= ask_old('marketing_opt_in') ? 'checked' : 'checked' ?>>
            Email me about new prints, webinars, and occasional offers
        </label>
        <p class="hint">You can turn this off anytime in your account. We never sell your email.</p>
        <button class="btn btn-primary btn-block" type="submit">Create account</button>
        <?php require __DIR__ . '/partials/google_auth_button.php'; ?>
        <p class="hint">Already have one? <a class="text-link" href="<?= BASE_URL ?>views/login.php">Sign in</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
