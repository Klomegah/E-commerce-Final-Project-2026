<?php
/* Expects $galleryPrints, optionally based on the current shop query. */
$rail = array_values($galleryPrints ?? []);
if (!$rail) {
    return;
}

$items = array_map(function (array $p, int $i) use ($model) {
    $left = max(0, (int) ($p['edition_size'] ?? 0) - (int) ($p['editions_sold'] ?? 0));
    $variants = $model->getVariants((int) $p['print_id']);
    usort($variants, function (array $a, array $b) {
        $softA = ($a['medium'] ?? '') === 'softcopy' ? 1 : 0;
        $softB = ($b['medium'] ?? '') === 'softcopy' ? 1 : 0;
        if ($softA !== $softB) {
            return $softA <=> $softB;
        }
        return ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0));
    });
    $preferred = $variants[0] ?? null;
    $details = array_values(array_filter([
        !empty($p['code']) ? $p['code'] : null,
        !empty($p['location']) ? $p['location'] : null,
        !empty($p['year_taken']) ? (string) $p['year_taken'] : null,
        $preferred ? trim(($preferred['size_label'] ?? '') . ' · ' . (ask_print_mediums()[$preferred['medium']] ?? ($preferred['medium'] ?? ''))) : null,
        ($p['edition_type'] ?? 'open') === 'limited'
            ? ($left > 0 ? 'Limited edition, ' . $left . ' left' : 'Limited edition, sold out')
            : 'Open edition',
    ]));
    $orientation = $p['orientation'] ?? 'portrait';
    $aspect = $orientation === 'landscape' ? 1.5 : ($orientation === 'square' ? 1 : 0.8);
    return [
        'id' => 'print-' . (int) $p['print_id'],
        'title' => (string) $p['title'],
        'artist' => !empty($p['location']) ? (string) $p['location'] : 'AskPhotos',
        'year' => !empty($p['year_taken']) ? (string) $p['year_taken'] : '',
        'image' => print_image_url($p['image'] ?? ''),
        'aspect' => $aspect,
        'frame' => $i % 3 === 1 ? 'oak' : ($i % 3 === 2 ? 'white' : 'black'),
        'mat' => $orientation !== 'landscape',
        'drop' => [0.04, 0.12, -0.02, 0.16, 0.06, 0, 0.1, 0.03][$i % 8],
        'tag' => 'from ' . money($p['from_price'] ?? 0),
        'details' => $details,
        'href' => BASE_URL . 'views/print.php?slug=' . urlencode((string) $p['slug']),
        'variantId' => $preferred ? (int) $preferred['variant_id'] : 0,
    ];
}, $rail, array_keys($rail));

$payload = [
    'items' => $items,
    'eyebrow' => 'Gallery',
    'browseHref' => BASE_URL . 'views/shop.php',
];
?>
<div class="shop-react-gallery-shell">
    <div id="shop-react-gallery-root" data-shop-react-gallery></div>
    <script type="application/json" id="shop-react-gallery-data"><?= json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</div>
