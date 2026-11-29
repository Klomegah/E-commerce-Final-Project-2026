<?php
$portfolioTab = $portfolioTab ?? 'images';
?>
<nav class="chip-row shop-tabs" aria-label="Portfolio">
    <a class="chip <?= $portfolioTab === 'images' ? 'active' : '' ?>" href="<?= BASE_URL ?>views/portfolio.php">Images</a>
    <a class="chip <?= $portfolioTab === 'behind' ? 'active' : '' ?>" href="<?= BASE_URL ?>views/behind.php">Behind The Image</a>
    <a class="chip <?= $portfolioTab === 'exhibitions' ? 'active' : '' ?>" href="<?= BASE_URL ?>views/exhibitions.php">Exhibition</a>
    <a class="chip <?= $portfolioTab === 'awards' ? 'active' : '' ?>" href="<?= BASE_URL ?>views/awards.php">Awards</a>
</nav>
