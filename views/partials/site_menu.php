<?php
require_once __DIR__ . '/nav_links.php';
$menuId = $menuId ?? 'site-menu';

$sheetLink = function (array $link) use ($askNavCurrent) {
    $current = $askNavCurrent($link) ? ' aria-current="page"' : '';
    return '<a href="' . e($link['href']) . '"' . $current . '>' . e($link['label']) . '</a>';
};
?>
<div class="nav-menu" id="<?= e($menuId) ?>" data-menu hidden>
    <div class="nav-menu-panel" role="dialog" aria-modal="true" aria-label="Menu">
        <button type="button" class="nav-menu-close" data-menu-close>Close</button>
        <nav class="nav-menu-links" aria-label="Main">
            <div class="nav-menu-group">
                <p class="nav-menu-label">Work</p>
                <div class="nav-menu-sub">
                    <?php foreach ($askWork as $link): ?>
                        <?= $sheetLink($link) ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="nav-menu-group">
                <p class="nav-menu-label">Shop</p>
                <div class="nav-menu-sub">
                    <?php foreach ($askShop as $link): ?>
                        <?= $sheetLink($link) ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php foreach ($askPlain as $link): ?>
                <?= $sheetLink($link) ?>
            <?php endforeach; ?>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>views/admin/index.php">Admin</a>
            <?php endif; ?>
        </nav>
    </div>
</div>
