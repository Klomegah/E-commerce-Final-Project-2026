<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

$controller = new CustomerController();
[$id, $errors] = $controller->register([
    'name' => trim($_POST['name'] ?? ''),
    'email' => trim($_POST['email'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'country' => trim($_POST['country'] ?? ''),
    'password' => (string) ($_POST['password'] ?? ''),
    'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
]);

if (!$id) {
    ask_form_error('', $errors);
}

ask_sign_in($controller->getById($id));
(new CartController())->mergeGuestCart($id);
ask_form_success(BASE_URL . 'index.php', 'Your account is ready.');
