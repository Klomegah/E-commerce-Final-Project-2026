<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare shop grid for prints, with presets linked from the same shop.
 *
 * Independent thought and direction:
 * - The CrownCare catalogue was repurposed and kept as the shop. I took collections out. A print is just a print.
 * - Presets stay under the shop. I put them back there after a menu change had split them out.
 * - I removed the line about prints being signed and numbered. Uploading a print is what puts it on this grid.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/WishlistClass.php';

$model = new PrintClass();
$edition = (string) ($_GET['edition'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'newest');
$search = trim((string) ($_GET['q'] ?? ''));
$prints = $model->getShopPrints($edition, $sort, $search);
$wishIds = (new WishlistClass())->idsForViewer();

$pageTitle = $edition === 'limited' ? 'Limited editions' : 'Prints';
$navActive = 'prints';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Prints', 'url' => $edition ? BASE_URL . 'views/shop.php' : null],
];
if ($edition === 'limited') {
    $breadcrumbs[] = ['label' => 'Limited editions', 'url' => null];
}
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head" data-shop-head>
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php if ($edition === 'limited'): ?>
        <h1>Limited editions</h1>
    <?php else: ?>
        <h1>Prints</h1>
    <?php endif; ?>
    <nav class="chip-row shop-tabs" aria-label="Shop">
        <a class="chip active" href="<?= BASE_URL ?>views/shop.php">Prints</a>
        <a class="chip" href="<?= BASE_URL ?>views/presets.php">Presets &amp; recipes</a>
    </nav>
</section>

<section class="wrap shop-bar">
    <form class="shop-filters" method="get" data-shop-filters>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search by title" data-shop-search autocomplete="off">
        <select name="edition" onchange="this.form.requestSubmit()">
            <option value="">All editions</option>
            <option value="open" <?= $edition === 'open' ? 'selected' : '' ?>>Open edition</option>
            <option value="limited" <?= $edition === 'limited' ? 'selected' : '' ?>>Limited edition</option>
        </select>
        <select name="sort" onchange="this.form.requestSubmit()">
            <option value="newest">Newest</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        </select>
        <noscript><button class="btn btn-outline btn-sm" type="submit">Apply</button></noscript>
    </form>
</section>

<section class="wrap section-tight" data-shop-results aria-live="polite">
    <?php if (!$prints): ?>
        <div class="empty">
            <p>No prints match that search.</p>
            <a class="text-link" href="<?= BASE_URL ?>views/shop.php">See all prints</a>
        </div>
    <?php else: ?>
        <div class="print-grid masonry">
            <?php foreach ($prints as $p): ?>
                <?php require __DIR__ . '/partials/print_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/layout/footer.php'; ?>
