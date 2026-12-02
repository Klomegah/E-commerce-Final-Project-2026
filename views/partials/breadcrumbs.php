<?php if (!empty($breadcrumbs) && is_array($breadcrumbs)): ?>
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
