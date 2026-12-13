<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare single-product page: the photograph, the size and medium, and add to cart.
 *
 * Independent thought and direction:
 * - The CrownCare single-product page was repurposed and kept. The price is size plus medium, because one price per print stopped matching how the studio sells.
 * - I asked why a print needed a code, had it explained, and kept the edition number. I removed the signed-and-numbered line.
 * - A link on the print is a real URL. I removed the forced choice of portfolio, shop, or exhibition.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/MediumClass.php';
require_once __DIR__ . '/../classes/WishlistClass.php';

$model = new PrintClass();
$print = $model->getBySlug((string) ($_GET['slug'] ?? ''));
if (!$print) {
    ask_not_found();
}
$wishIds = (new WishlistClass())->idsForViewer();
$onWishlist = in_array((int) $print['print_id'], $wishIds, true);
$variants = $model->getVariants($print['print_id']);
$related = $model->getRelated($print['print_id']);
$left = $print['edition_type'] === 'limited' ? (int) $print['edition_size'] - (int) $print['editions_sold'] : null;
$soldOut = $left !== null && $left <= 0;

$variantData = array_map(static function ($v) {
    return [
        'id' => (int) $v['variant_id'],
        'size' => $v['size_label'],
        'medium' => $v['medium'],
        'price' => ask_convert_from_ghs((float) $v['price']),
        'price_ghs' => (float) $v['price'],
    ];
}, $variants);

$pageTitle = $print['title'];
$navActive = 'prints';
$breadcrumbs = [
    ['label' => 'Home', 'url' => BASE_URL . 'index.php'],
    ['label' => 'Prints', 'url' => BASE_URL . 'views/shop.php'],
    ['label' => $print['title'], 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>
<section class="wrap" style="padding-top: clamp(28px, 4vw, 40px)">
    <?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
</section>
<section class="wrap print-page">
    <div class="print-stage" data-stage>
        <div class="stage-wall" data-stage-wall>
            <div class="stage-zoom" data-stage-zoom>
                <div class="stage-frame" data-stage-frame><?= print_visual($print) ?></div>
            </div>
        </div>
        <div class="stage-bar">
            <p class="label stage-caption" data-stage-caption></p>
            <div class="zoom-controls" aria-label="Zoom">
                <button type="button" class="zoom-btn" data-zoom-out aria-label="Zoom out">−</button>
                <button type="button" class="zoom-btn" data-zoom-reset aria-label="Reset zoom">100%</button>
                <button type="button" class="zoom-btn" data-zoom-in aria-label="Zoom in">+</button>
            </div>
        </div>
    </div>

    <div class="print-panel panel">
        <p class="label"><?= e($print['code']) ?></p>
        <h1><?= e($print['title']) ?></h1>
        <?php if (!empty($print['location'])): ?>
            <p class="muted"><?= e($print['location']) ?></p>
        <?php endif; ?>
        <?php if ($print['story']): ?>
            <div class="story">
                <p><?= nl2br(e($print['story'])) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($print['edition_type'] === 'limited'): ?>
            <p class="edition-line">
                <span class="badge <?= $soldOut ? 'badge-dark' : '' ?>"><?= $soldOut ? 'Sold out' : 'Limited edition of ' . (int) $print['edition_size'] ?></span>
                <?php if (!$soldOut): ?><span class="muted"><?= $left ?> left</span><?php endif; ?>
            </p>
        <?php else: ?>
            <p class="edition-line"><span class="badge badge-outline">Open edition</span></p>
        <?php endif; ?>

        <form class="variant-form" action="<?= BASE_URL ?>actions/cart_action.php" method="post" data-cart-form
              data-variants='<?= e(json_encode($variantData)) ?>'>
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="add">
            <input type="hidden" name="variant_id" data-variant-id>
            <input type="hidden" name="frame" value="none">

            <fieldset>
                <legend class="label">Medium</legend>
                <div class="option-row" data-medium-options>
                    <?php
                    $shownMediums = [];
                    $variantMediums = array_column($variants, 'medium');
                    foreach (ask_print_mediums() as $key => $label):
                        if (!in_array($key, $variantMediums, true)) {
                            continue;
                        }
                        $shownMediums[$key] = true;
                    ?>
                        <label class="option"><input type="radio" name="medium" value="<?= e($key) ?>"><span><?= e($label) ?></span></label>
                    <?php endforeach; ?>
                    <?php foreach ($variants as $mediumRow):
                        if (isset($shownMediums[$mediumRow['medium']])) {
                            continue;
                        }
                        $shownMediums[$mediumRow['medium']] = true;
                    ?>
                        <label class="option"><input type="radio" name="medium" value="<?= e($mediumRow['medium']) ?>"><span><?= e(ucfirst($mediumRow['medium'])) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset data-size-field>
                <legend class="label">Size</legend>
                <div class="option-row" data-size-options>
                    <?php
                    $sizeMedium = null;
                    foreach (ask_print_mediums() as $sizeKey => $sizeLabel) {
                        if (in_array($sizeKey, array_column($variants, 'medium'), true)) {
                            $sizeMedium = $sizeKey;
                            break;
                        }
                    }
                    $sizeShown = [];
                    foreach ($variants as $sizeRow) {
                        if ($sizeMedium && $sizeRow['medium'] !== $sizeMedium) {
                            continue;
                        }
                        if (isset($sizeShown[$sizeRow['size_label']])) {
                            continue;
                        }
                        $sizeShown[$sizeRow['size_label']] = true;
                    ?>
                        <label class="option"><input type="radio" name="size" value="<?= e($sizeRow['size_label']) ?>"><span><?= e($sizeRow['size_label']) ?></span></label>
                    <?php } ?>
                </div>
            </fieldset>

            <fieldset data-frame-field>
                <legend class="label">Frame</legend>
                <div class="option-row">
                    <?php foreach (PRINT_FRAMES as $key => $label): ?>
                        <label class="option"><input type="radio" name="preview_frame" value="<?= $key ?>"><span><?= e($label) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="price-row">
                <span class="price" data-price>-</span>
                <span class="hint" data-price-note></span>
            </div>

            <?php if (is_admin()): ?>
                <p class="notice">Buying is off · <a class="text-link" href="<?= BASE_URL ?>views/admin/print_form.php?id=<?= (int) $print['print_id'] ?>">Edit</a></p>
            <?php else: ?>
            <div class="buy-stack">
                <label class="qty-field">
                    <span class="label">Quantity <span class="muted" data-qty-in-cart hidden></span></span>
                    <div class="qty-stepper" data-qty-stepper>
                        <button type="button" data-qty-minus aria-label="Decrease quantity">−</button>
                        <input type="number" name="qty" value="1" min="1" max="<?= $left !== null ? max(1, $left) : 10 ?>" aria-label="Quantity" class="qty-input">
                        <button type="button" data-qty-plus aria-label="Increase quantity">+</button>
                    </div>
                </label>
                <button class="btn btn-outline btn-block" type="submit" name="intent" value="add" <?= $soldOut || !$variants ? 'disabled' : '' ?>>
                    <?= $soldOut ? 'Sold out' : 'Add to cart' ?>
                </button>
                <button class="btn btn-primary btn-block" type="submit" name="intent" value="buy_now" data-buy-now <?= $soldOut || !$variants ? 'disabled' : '' ?>>
                    Buy it now
                </button>
            </div>
            <?php endif; ?>
        </form>
        <?php if (!is_admin()): ?>
            <form action="<?= BASE_URL ?>actions/wishlist_action.php" method="post" data-wishlist-heart data-ajax-form>
                <?= ask_csrf_field() ?>
                <input type="hidden" name="op" value="<?= $onWishlist ? 'remove' : 'add' ?>" data-wish-op>
                <input type="hidden" name="print_id" value="<?= (int) $print['print_id'] ?>">
                <button type="submit" class="wish-heart-inline<?= $onWishlist ? ' is-on' : '' ?>" aria-label="<?= $onWishlist ? 'Remove from wishlist' : 'Save to wishlist' ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    <span data-wish-label><?= $onWishlist ? 'Saved' : 'Save to wishlist' ?></span>
                </button>
            </form>
        <?php endif; ?>

    </div>
</section>

<?php if ($related): ?>
<section class="wrap section">
    <div class="section-head"><h2>More from the shop</h2></div>
    <div class="print-grid">
        <?php foreach ($related as $p): ?>
            <?php require __DIR__ . '/partials/print_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
