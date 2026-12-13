<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The menu button and the panel it opens.
 *
 * Independent thought and direction:
 * - I asked for the navigation tucked under the menu control rather than a row of tabs across the top.
 * - Choosing a section was jumping the page. The menu has to land on the section, not above it.
 */
require_once __DIR__ . '/nav_links.php';

$renderDrop = function (array $links) use ($askNavCurrent) {
    foreach ($links as $link) {
        $current = $askNavCurrent($link) ? ' aria-current="page"' : '';
        echo '<a href="' . e($link['href']) . '"' . $current . '>' . e($link['label']) . '</a>';
    }
};
?>
<nav class="site-nav" aria-label="Main">
    <div class="nav-item<?= $askGroupCurrent($askWork) ? ' is-here' : '' ?>" data-nav-item>
        <button
            type="button"
            class="nav-link"
            data-nav-trigger
            aria-expanded="false"
            aria-controls="ask-nav-work"
        >Work</button>
        <div class="nav-panel" id="ask-nav-work" data-nav-panel hidden role="group" aria-label="Work">
            <?php $renderDrop($askWork); ?>
        </div>
    </div>
    <div class="nav-item<?= $askGroupCurrent($askShop) ? ' is-here' : '' ?>" data-nav-item>
        <button
            type="button"
            class="nav-link"
            data-nav-trigger
            aria-expanded="false"
            aria-controls="ask-nav-shop"
        >Shop</button>
        <div class="nav-panel" id="ask-nav-shop" data-nav-panel hidden role="group" aria-label="Shop">
            <?php $renderDrop($askShop); ?>
        </div>
    </div>
    <?php foreach ($askPlain as $link): ?>
        <a class="nav-link" href="<?= e($link['href']) ?>"<?= $askNavCurrent($link) ? ' aria-current="page"' : '' ?>><?= e($link['label']) ?></a>
    <?php endforeach; ?>
</nav>
