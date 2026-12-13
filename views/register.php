<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare register page and added country, the terms checkbox, and the marketing choice.
 *
 * Independent thought and direction:
 * - Register, then activate, then log in. That order is from the lecturer's brief and from the CrownCare register page.
 * - Country is on this form because I wanted prices to follow the country chosen at sign-up.
 * - The person stays signed out until they open the email. I checked that after the first mail did not arrive.
 */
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
            <label>Phone<input type="tel" name="phone" required autocomplete="tel" value="<?= e(ask_old('phone')) ?>"></label>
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
            <input type="password" name="password" required minlength="10" autocomplete="new-password" data-password>
            <span class="hint" data-password-rules>At least 10 characters, with an uppercase letter, a lowercase letter, and a number.</span>
        </label>
        <label>Confirm password<input type="password" name="password_confirm" required autocomplete="new-password" data-password-confirm></label>
        <label class="check">
            <input type="checkbox" name="agree_terms" value="1" required <?= ask_old('agree_terms') ? 'checked' : '' ?>>
            I agree to the <a class="text-link" href="<?= BASE_URL ?>views/terms.php" target="_blank" rel="noopener">terms</a>
            and <a class="text-link" href="<?= BASE_URL ?>views/privacy.php" target="_blank" rel="noopener">privacy policy</a>
        </label>
        <label class="check">
            <input type="checkbox" name="marketing_opt_in" value="1" <?= ask_old('marketing_opt_in') ? 'checked' : '' ?>>
            Email me about new prints and occasional offers
        </label>
        <button class="btn btn-primary btn-block" type="submit">Create account</button>
        <?php require __DIR__ . '/partials/google_auth_button.php'; ?>
        <p class="hint">Already have one? <a class="text-link" href="<?= BASE_URL ?>views/login.php">Sign in</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
