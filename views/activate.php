<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

if (is_logged_in()) {
    redirect(ask_home_for_role());
}

$pendingId = (int) ($_SESSION['pending_activation_id'] ?? 0);
$pending = $pendingId > 0 ? (new CustomerController())->getById($pendingId) : null;
if (!$pending || !empty($pending['activated_at']) || (int) ($pending['user_role'] ?? 0) !== ROLE_CUSTOMER) {
    unset($_SESSION['pending_activation_id']);
    $_SESSION['error'] = 'Create an account first, then activate it here.';
    redirect(BASE_URL . 'views/register.php');
}

$authNotice = ask_take_notice();
$pageTitle = 'Activate your account';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Sign in', 'url' => BASE_URL . 'views/login.php'],
    ['label' => 'Activate', 'url' => null],
];
require __DIR__ . '/layout/header.php';
$captchaSrc = BASE_URL . 'actions/captcha_image_action.php';
?>
<section class="wrap narrow section">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <form class="panel form-stack" action="<?= BASE_URL ?>actions/activate_action.php" method="post" data-ajax-form data-activate-form>
        <?= ask_csrf_field() ?>
        <h1 class="h2">Activate your account</h1>
        <?php if ($authNotice): ?>
            <p class="auth-notice auth-notice-<?= e($authNotice['type']) ?>" role="status"><?= e($authNotice['message']) ?></p>
        <?php endif; ?>
        <p class="muted">Type the characters you see, then activate.</p>
        <div class="captcha-row">
            <img class="captcha-image" src="<?= e($captchaSrc) ?>?t=<?= time() ?>" width="230" height="72" alt="Activation code image" data-captcha-img>
            <button type="button" class="btn btn-outline btn-sm" data-captcha-refresh>New code</button>
        </div>
        <label>Code from the image
            <input name="captcha" required maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" value="">
        </label>
        <button class="btn btn-primary btn-block" type="submit">Activate your account</button>
        <p class="hint"><a class="text-link" href="<?= BASE_URL ?>views/login.php">Back to sign in</a></p>
    </form>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
