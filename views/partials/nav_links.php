<?php
$askLink = function ($key, $label, $href, $note = '') {
    return ['key' => $key, 'label' => $label, 'href' => $href, 'note' => $note];
};

$askWork = [
    $askLink('portfolio', 'Images', BASE_URL . 'views/portfolio.php'),
    $askLink('behind', 'Behind the image', BASE_URL . 'views/behind.php'),
    $askLink('exhibitions', 'Exhibitions', BASE_URL . 'views/exhibitions.php'),
    $askLink('awards', 'Awards', BASE_URL . 'views/awards.php'),
    $askLink('now', 'Narrating Our Waka (NOW)', BASE_URL . 'views/now.php'),
];
$askShop = [
    $askLink('prints', 'Prints', BASE_URL . 'views/shop.php'),
    $askLink('presets', 'Presets', BASE_URL . 'views/presets.php'),
];
$askPlain = [
    $askLink('services', 'Services', BASE_URL . 'views/services.php', ''),
    $askLink('about', 'About', BASE_URL . 'views/about.php', ''),
];

$askNavCurrent = function (array $link) use ($navActive) {
    return ($navActive ?? '') === $link['key'];
};
$askGroupCurrent = function (array $links) use ($askNavCurrent) {
    foreach ($links as $link) {
        if ($askNavCurrent($link)) {
            return true;
        }
    }
    return false;
};
