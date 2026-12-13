<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - One print in the shop grid: the photograph, the name, the price, and save.
 *
 * Independent thought and direction:
 * - I removed the signed-and-numbered line from the card. The photograph and the price are enough.
 * - Save is the wishlist. I added that after checking it is a normal thing to offer, including as a gift list.
 * - The photograph still has to be there after a reload. Shop images were missing when I opened the live site.
 */
/* Expects $p (a print row with from_price). Optional $wishIds = [print_id, ...]. */
$wishIds = $wishIds ?? [];
$onWish = in_array((int) $p['print_id'], $wishIds, true);
$heartSvg = '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
?>
<article class="print-card-wrap">
    <a class="print-card" href="<?= BASE_URL ?>views/print.php?slug=<?= urlencode($p['slug']) ?>">
        <div class="print-frame"><?= print_visual($p) ?></div>
        <div class="print-meta">
            <span class="print-title"><?= e($p['title']) ?></span>
            <span class="print-price">from <span data-money-ghs="<?= money_ghs($p['from_price']) ?>"><?= money($p['from_price']) ?></span></span>
        </div>
        <div class="print-sub">
            <span class="label"><?= e($p['code']) ?></span>
            <?php if ($p['edition_type'] === 'limited'): ?>
                <?php $left = (int) $p['edition_size'] - (int) $p['editions_sold']; ?>
                <span class="badge <?= $left <= 0 ? 'badge-dark' : '' ?>">
                    <?= $left <= 0 ? 'Sold out' : 'Limited · ' . $left . ' of ' . (int) $p['edition_size'] . ' left' ?>
                </span>
            <?php endif; ?>
        </div>
    </a>
    <?php if (!is_admin()): ?>
        <form class="wish-heart-form" action="<?= BASE_URL ?>actions/wishlist_action.php" method="post" data-wishlist-heart data-ajax-form>
            <?= ask_csrf_field() ?>
            <input type="hidden" name="op" value="<?= $onWish ? 'remove' : 'add' ?>" data-wish-op>
            <input type="hidden" name="print_id" value="<?= (int) $p['print_id'] ?>">
            <button type="submit" class="wish-heart<?= $onWish ? ' is-on' : '' ?>" aria-label="<?= $onWish ? 'Remove from wishlist' : 'Save to wishlist' ?>" title="<?= $onWish ? 'Saved' : 'Save' ?>">
                <?= $heartSvg ?>
            </button>
        </form>
    <?php endif; ?>
</article>
