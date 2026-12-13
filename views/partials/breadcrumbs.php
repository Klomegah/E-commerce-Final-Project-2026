<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The short trail on shop, print, cart, and checkout.
 *
 * Independent thought and direction:
 * - I asked the pages to talk less. The trail is Home, then the section, and it stops there.
 * - Checkout still shows Cart in the trail. That path back to the bag comes from CrownCare, and I kept it.
 */
 if (!empty($breadcrumbs) && is_array($breadcrumbs)): ?>
<nav class="crumbs" data-crumbs aria-label="Breadcrumb">
    <?php foreach ($breadcrumbs as $i => $crumb): ?>
        <?php if ($i > 0): ?><span class="crumb-sep" aria-hidden="true">/</span><?php endif; ?>
        <?php if (!empty($crumb['url'])): ?>
            <a href="<?= e($crumb['url']) ?>" title="<?= e($crumb['label']) ?>"><?= e($crumb['label']) ?></a>
        <?php else: ?>
            <span aria-current="page" title="<?= e($crumb['label']) ?>"><?= e($crumb['label']) ?></span>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
