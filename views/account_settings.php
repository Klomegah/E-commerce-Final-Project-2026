<?php
/*
 * AI Contribution: 45%
 * Independent Contribution: 55%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare edit-account, change-password, and delete-account screens onto one page.
 *
 * Independent thought and direction:
 * - The CrownCare account actions were repurposed and kept: edit your details, change your password, and delete the account with your current password.
 * - Changing country here switches the prices. I wanted that because the country chosen at sign-up sets the currency.
 * - Marketing emails are an on/off choice. Delete asks for the password again, which I took from Information Security.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_customer();
$me = (new CustomerController())->getById(get_customer_id());
if (!$me) {
    ask_not_found();
}
$pageTitle = 'Account settings';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'My account', 'url' => BASE_URL . 'views/account.php'],
    ['label' => 'Settings', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head account-head">
    <div>
        <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
        <h1>Account settings</h1>
    </div>
</section>

<section class="wrap section-tight">
    <h2 class="h3">Profile</h2>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/account_action.php" method="post" data-ajax-form data-profile-form>
        <?= ask_csrf_field() ?>
        <input type="hidden" name="op" value="profile">
        <label>Full name<input name="name" required minlength="2" maxlength="100" autocomplete="name" value="<?= e(ask_old('name', $me['customer_name'])) ?>"></label>
        <label>Email<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e(ask_old('email', $me['customer_email'])) ?>"></label>
        <div class="form-2">
            <label>Phone<input type="tel" name="phone" required autocomplete="tel" value="<?= e(ask_old('phone', $me['customer_phone'])) ?>"></label>
            <label>Country
                <select name="country" required autocomplete="country-name">
                    <option value="">Select country</option>
                    <?php foreach (ask_countries() as $c): ?>
                        <option value="<?= e($c) ?>" <?= ask_old('country', $me['customer_country'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button></div>
    </form>
</section>

<section class="wrap section-tight">
    <h2 class="h3">Email updates</h2>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/account_action.php" method="post" data-ajax-form>
        <?= ask_csrf_field() ?>
        <input type="hidden" name="op" value="marketing">
        <label class="check">
            <input type="checkbox" name="marketing_opt_in" value="1" <?= !empty($me['marketing_opt_in']) ? 'checked' : '' ?>>
            Email me about new prints and occasional offers
        </label>
        <div class="form-actions"><button class="btn btn-outline" type="submit">Save preference</button></div>
    </form>
</section>

<section class="wrap section-tight">
    <h2 class="h3">Password</h2>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/account_action.php" method="post" data-ajax-form data-password-form data-account-email="<?= e($me['customer_email']) ?>" data-account-name="<?= e($me['customer_name']) ?>">
        <?= ask_csrf_field() ?>
        <input type="hidden" name="op" value="password">
        <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>New password
            <input type="password" name="password" required minlength="10" autocomplete="new-password" data-password>
            <span class="hint" data-password-rules>At least 10 characters, with an uppercase letter, a lowercase letter, and a number.</span>
        </label>
        <label>Confirm new password<input type="password" name="password_confirm" required autocomplete="new-password" data-password-confirm></label>
        <div class="form-actions"><button class="btn btn-outline" type="submit">Update password</button></div>
    </form>
</section>

<section class="wrap section-tight">
    <h2 class="h3">Delete account</h2>
    <div class="panel form-stack">
        <div class="form-actions"><button type="button" class="btn btn-danger" data-delete-account>Delete my account</button></div>
        <form id="delete-account-form" action="<?= BASE_URL ?>actions/account_action.php" method="post" hidden>
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="delete">
            <input type="hidden" name="password" value="" data-delete-password>
        </form>
    </div>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
