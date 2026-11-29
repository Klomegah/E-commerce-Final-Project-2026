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
        $optIn = !empty($d['marketing_opt_in']);
        return [
            $this->customers->create(
                $d['name'],
                $d['email'],
                $d['password'],
                $d['phone'],
                null,
                $d['country'],
                $optIn
            ),
            [],
        ];
    }

    public function getById($id)
    {
        return $this->customers->getById($id);
    }

    public function setMarketingOptIn($id, $optIn)
    {
        return $this->customers->setMarketingOptIn($id, $optIn);
    }

    /** Returns [ok, fieldErrors]. */
    public function updateProfile($id, array $d)
    {
        $errors = [];
        if (!preg_match("/^[\p{L}][\p{L} .'-]{1,99}$/u", $d['name'] ?? '')) {
            $errors['name'] = 'Please enter your name using letters only.';
        }
        if (!preg_match('/^\+?[0-9 ]{9,16}$/', $d['phone'] ?? '')) {
            $errors['phone'] = 'Please enter a phone number, e.g. 024 123 4567.';
        }
        if (empty($d['country']) || !in_array($d['country'], ask_countries(), true)) {
            $errors['country'] = 'Please select your country.';
        }
        $email = strtolower(trim((string) ($d['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->customers->emailTakenByOther($email, $id)) {
            $errors['email'] = 'That email is already used by another account.';
        }
        if ($errors) {
            return [false, $errors];
        }
        $this->customers->updateProfile($id, $d['name'], $d['phone'], $d['country']);
        $this->customers->updateEmail($id, $email);
        return [true, []];
    }

    /** Returns [ok, fieldErrors]. Requires current password. */
    public function changePassword($id, $current, $password, $passwordConfirm)
    {
        $errors = [];
        if (!$this->customers->verifyPassword($id, $current)) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Please keep your password under 72 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'The two passwords don\'t match.';
        }
        if ($errors) {
            return [false, $errors];
        }
        $this->customers->updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
        return [true, []];
    }

    /** Returns [ok, error]. */
    public function deleteWithPassword($id, $password)
    {
        if (!$this->customers->verifyPassword($id, $password)) {
            return [false, 'That password is incorrect.'];
        }
        if (!$this->customers->deleteAccount($id)) {
            return [false, 'Could not delete the account. Please try again.'];
        }
        return [true, ''];
    }

    /**
     * Always returns success-style outcome to the caller; email is only sent if the account exists.
     * Returns [sentToEmailOrEmpty, error].
     */
    public function requestPasswordReset($email)
    {
        $email = strtolower(trim((string) $email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['', 'Please enter a valid email address.'];
        }
        $customer = $this->customers->getByEmail($email);
        if ($customer) {
            $token = $this->customers->createPasswordReset((int) $customer['customer_id'], 60);
            $link = absolute_url('views/reset_password.php?token=' . urlencode($token));
            $body = "Hi {$customer['customer_name']},\n\n"
                . "We received a request to reset your AskPhotos password.\n\n"
                . "Open this link within 60 minutes:\n{$link}\n\n"
                . "If you did not ask for this, you can ignore this email.\n\n"
                . ASK_SITE_NAME;
            ask_send_mail($customer['customer_email'], 'Reset your password', $body);
        }
        return [$email, ''];
    }

    /** Returns [ok, fieldErrors]. */
    public function resetPasswordWithToken($token, $password, $passwordConfirm)
    {
        $errors = [];
        $row = $this->customers->findValidPasswordReset($token);
        if (!$row) {
            return [false, ['_' => 'This reset link is invalid or has expired. Request a new one.']];
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Please keep your password under 72 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'The two passwords don\'t match.';
        }
        if ($errors) {
            return [false, $errors];
        }
        if (!$this->customers->consumePasswordReset((int) $row['reset_id'], (int) $row['customer_id'], $password)) {
            return [false, ['_' => 'This reset link is invalid or has expired. Request a new one.']];
        }
        $this->customers->clearFailedAttempts($row['customer_email']);
        return [true, []];
    }
}
