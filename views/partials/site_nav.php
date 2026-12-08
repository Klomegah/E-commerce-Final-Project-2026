<?php
require_once __DIR__ . '/nav_links.php';

$renderDrop = function (array $links) use ($askNavCurrent) {
    foreach ($links as $link) {
        $current = $askNavCurrent($link) ? ' aria-current="page"' : '';
        echo '<a href="' . e($link['href']) . '"' . $current . '>' . e($link['label']) . '</a>';
    }
};
?>
<nav class="site-nav" aria-label="Main">
    <div class="nav-item<?= $askGroupCurrent($askWork) ? ' is-here' : '' ?>">
        <a class="nav-link" href="<?= e($askWork[0]['href']) ?>">Work</a>
        <div class="nav-panel" role="group" aria-label="Work">
            <?php $renderDrop($askWork); ?>
        </div>
    </div>
    <div class="nav-item<?= $askGroupCurrent($askShop) ? ' is-here' : '' ?>">
        <a class="nav-link" href="<?= e($askShop[0]['href']) ?>">Shop</a>
        <div class="nav-panel" role="group" aria-label="Shop">
            <?php $renderDrop($askShop); ?>
        </div>
    </div>
    <?php foreach ($askPlain as $link): ?>
        <a class="nav-link" href="<?= e($link['href']) ?>"<?= $askNavCurrent($link) ? ' aria-current="page"' : '' ?>><?= e($link['label']) ?></a>
    <?php endforeach; ?>
</nav>
