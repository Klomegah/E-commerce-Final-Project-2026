<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/WishlistClass.php';

$model = new PrintClass();
$extraStyles = array_merge($extraStyles ?? [], [asset_url('css/react-shop-gallery.css')]);
$extraScripts = array_merge($extraScripts ?? [], [asset_url('js/react-shop-gallery.js')]);
$collections = $model->getCollections('shop');
$current = isset($_GET['collection']) ? $model->getCollectionBySlug((string) $_GET['collection'], 'shop') : false;
$edition = (string) ($_GET['edition'] ?? '');
$sort = (string) ($_GET['sort'] ?? 'newest');
$search = trim((string) ($_GET['q'] ?? ''));
$prints = $model->getShopPrints($current ? (int) $current['collection_id'] : 0, $edition, $sort, $search);
$galleryPrints = array_slice($model->getFeatured(12), 0, 8);
if (!$galleryPrints) {
    $galleryPrints = array_slice($prints, 0, 8);
}
$wishIds = is_customer() ? (new WishlistClass())->idsForCustomer(get_customer_id()) : [];

$pageTitle = $current ? $current['name'] : ($edition === 'limited' ? 'Limited editions' : 'Prints');
$navActive = 'shop';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Shop', 'url' => $current || $edition ? BASE_URL . 'views/shop.php' : null],
];
if ($current) {
    $breadcrumbs[] = ['label' => $current['name'], 'url' => null];
} elseif ($edition === 'limited') {
    $breadcrumbs[] = ['label' => 'Limited editions', 'url' => null];
}
$query = function (array $change) {
    return BASE_URL . 'views/shop.php?' . http_build_query(array_filter(array_merge($_GET, $change), 'strlen'));
};
require __DIR__ . '/layout/header.php';
?>
<section class="wrap page-head">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
    <?php if ($current): ?>
        <h1><?= e($current['name']) ?></h1>
        <?php if ($current['description']): ?><p class="lede"><?= e($current['description']) ?></p><?php endif; ?>
    <?php elseif ($edition === 'limited'): ?>
        <h1>Limited editions</h1>
    <?php endif; ?>
    <nav class="chip-row shop-tabs" aria-label="Shop">
        <a class="chip active" href="<?= BASE_URL ?>views/shop.php">Prints</a>
        <a class="chip" href="<?= BASE_URL ?>views/presets.php">Presets &amp; recipes</a>
    </nav>
</section>

<?php if ($galleryPrints): ?>
<section class="wrap section-tight">
    <?php require __DIR__ . '/partials/print_shop_gallery.php'; ?>
</section>
<?php endif; ?>

<section class="wrap shop-bar">
    <nav class="chip-row" aria-label="Collections">
        <a class="chip <?= !$current ? 'active' : '' ?>" href="<?= e($query(['collection' => ''])) ?>">All</a>
        <?php foreach ($collections as $c): ?>
            <a class="chip <?= $current && $current['collection_id'] == $c['collection_id'] ? 'active' : '' ?>"
               href="<?= e($query(['collection' => $c['slug']])) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="shop-filters" method="get">
        <?php if ($current): ?><input type="hidden" name="collection" value="<?= e($current['slug']) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search by title">
        <select name="edition" onchange="this.form.submit()">
            <option value="">All editions</option>
            <option value="open" <?= $edition === 'open' ? 'selected' : '' ?>>Open edition</option>
            <option value="limited" <?= $edition === 'limited' ? 'selected' : '' ?>>Limited edition</option>
        </select>
        <select name="sort" onchange="this.form.submit()">
            <option value="newest">Newest</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        </select>
    </form>
</section>

<section class="wrap section-tight">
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
