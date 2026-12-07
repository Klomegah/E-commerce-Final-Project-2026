<?php
$menuId = $menuId ?? 'site-menu';
$navActive = $navActive ?? '';
$menuOnPhoto = !empty($menuOnPhoto);

$item = function ($key, $label, $href) {
    return ['key' => $key, 'label' => $label, 'href' => $href];
};

$before = [
    $item('portfolio', 'Portfolio', BASE_URL . 'views/portfolio.php'),
    $item('behind', 'Behind The Image', BASE_URL . 'views/behind.php'),
    $item('exhibitions', 'Exhibitions', BASE_URL . 'views/exhibitions.php'),
    $item('awards', 'Awards', BASE_URL . 'views/awards.php'),
    $item('now', 'Narrating Our Waka (NOW)', BASE_URL . 'views/now.php'),
];
$shopChildren = [
    $item('prints', 'Prints', BASE_URL . 'views/shop.php'),
    $item('presets', 'Presets', BASE_URL . 'views/presets.php'),
];
$after = [
    $item('services', 'Services', BASE_URL . 'views/services.php'),
    $item('about', 'About', BASE_URL . 'views/about.php'),
];
$tail = [];
if (is_admin()) {
    $tail[] = $item('admin', 'Admin', BASE_URL . 'views/admin/index.php');
} else {
    if ($menuOnPhoto) {
        $tail[] = $item('cart', 'Cart', BASE_URL . 'views/cart.php');
    }
    $tail[] = $item(
        'account',
        is_logged_in() ? 'Account' : 'Sign in',
        BASE_URL . (is_logged_in() ? 'views/account.php' : 'views/login.php')
    );
}

$renderLink = function (array $link) use ($navActive) {
    $current = $navActive === $link['key'] ? ' aria-current="page"' : '';
    return '<a href="' . e($link['href']) . '"' . $current . '>' . e($link['label']) . '</a>';
};
?>
<div class="nav-menu<?= $menuOnPhoto ? ' nav-menu-on-photo' : '' ?>" id="<?= e($menuId) ?>" data-menu hidden>
    <div class="nav-menu-panel" role="dialog" aria-modal="true" aria-label="Menu">
        <button type="button" class="nav-menu-close" data-menu-close>Close</button>
        <nav class="nav-menu-links" aria-label="Main">
            <?php foreach ($before as $link): ?>
                <?= $renderLink($link) ?>
            <?php endforeach; ?>
            <div class="nav-menu-group">
                <p class="nav-menu-label">Shop</p>
                <div class="nav-menu-sub">
                    <?php foreach ($shopChildren as $link): ?>
                        <?= $renderLink($link) ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php foreach (array_merge($after, $tail) as $link): ?>
                <?= $renderLink($link) ?>
            <?php endforeach; ?>
        </nav>
    </div>
</div>
