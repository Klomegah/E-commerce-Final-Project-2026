<?php

require_once __DIR__ . '/../classes/CustomerClass.php';

class CustomerController
{
    private const MAX_ATTEMPTS = 5;

    private $customers;

    public function __construct()
    {
        $this->customers = new CustomerClass();
    }

    /** Returns [customer, error]. */
    public function login($email, $password)
    {
        if ($this->customers->recentFailedAttempts($email) >= self::MAX_ATTEMPTS) {
            return [false, 'Too many attempts. Please wait 15 minutes and try again.'];
        }

        $customer = $this->customers->getByEmail($email);
        if (!$customer || !password_verify($password, $customer['customer_pass'])) {
            $this->customers->recordFailedAttempt($email, $_SERVER['REMOTE_ADDR'] ?? '');
            return [false, 'Email or password is incorrect.'];
        }

        if (password_needs_rehash($customer['customer_pass'], PASSWORD_DEFAULT)) {
            $this->customers->updatePasswordHash($customer['customer_id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->customers->clearFailedAttempts($email);
        return [$customer, ''];
    }

    /** Returns [customerId, fieldErrors]. */
    public function register(array $d)
    {
        $errors = [];
        if (!preg_match("/^[\p{L}][\p{L} .'-]{1,99}$/u", $d['name'])) {
            $errors['name'] = 'Please enter your name using letters only.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->customers->getByEmail($d['email'])) {
            $errors['email'] = 'An account with this email already exists. Try signing in.';
        }
        if (!preg_match('/^\+?[0-9 ]{9,16}$/', $d['phone'])) {
            $errors['phone'] = 'Please enter a phone number, e.g. 024 123 4567.';
        }
        if (empty($d['country']) || !in_array($d['country'], ask_countries(), true)) {
            $errors['country'] = 'Please select your country.';
        }
        if (strlen($d['password']) < 8 || !preg_match('/[A-Za-z]/', $d['password']) || !preg_match('/[0-9]/', $d['password'])) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        } elseif (strlen($d['password']) > 72) {
            $errors['password'] = 'Please keep your password under 72 characters.';
        }
        if ($d['password'] !== $d['password_confirm']) {
            $errors['password_confirm'] = 'The two passwords don\'t match.';
        }
        if ($errors) {
            return [0, $errors];
        }
        return [$this->customers->create($d['name'], $d['email'], $d['password'], $d['phone'], null, $d['country']), []];
    }

    public function getById($id)
    {
        return $this->customers->getById($id);
    }
}
