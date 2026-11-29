<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PrintClass.php';

require_admin();

$prints = new PrintClass();
$id = (int) ($_POST['collection_id'] ?? 0);
$scope = ($_POST['scope'] ?? '') === 'shop' ? 'shop' : 'portfolio';
$back = BASE_URL . 'views/admin/' . ($scope === 'shop' ? 'shop_categories.php' : 'collections.php');

if (($_POST['op'] ?? '') === 'delete') {
    $prints->deleteCollection($id);
    ask_form_success($back, 'Category deleted.');
}

$name = trim($_POST['name'] ?? '');
if ($name === '') {
    ask_form_error('Enter a name.', [], $back . ($id ? '?edit=' . $id : ''));
}

$forShop = !empty($_POST['for_shop']);
$forPortfolio = !empty($_POST['for_portfolio']);
if (!$forShop && !$forPortfolio) {
    if ($scope === 'shop') {
        $forShop = true;
    } else {
        $forPortfolio = true;
    }
}

$prints->saveCollection($id, $name, trim($_POST['description'] ?? ''), $forShop, $forPortfolio);
ask_form_success($back, 'Saved.');
